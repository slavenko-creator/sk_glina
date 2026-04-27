<?php
// prijava.php - MODUL
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname($_SERVER['SCRIPT_FILENAME']) . '/lang_helper.php';
require_once __DIR__ . '/src/system/mail.php';
$pdo = require_once __DIR__ . '/config/database.php';

$protocol   = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
$host       = $_SERVER['HTTP_HOST'];
$base_path  = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');

$api_url     = $protocol . $host . $base_path . '/api/kalendar_public.php';
$api_klubovi = 'https://manager.archery.hr/api/klubovi_public.php?view=public';
$api_clanovi = 'https://manager.archery.hr/api/clanovi_aktivni_public.php';

// ===== HELPERI =====
function prijava_json($status, $data = []) {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['status' => $status], $data));
    exit;
}

function prijava_statusLijecnickog($rok) {
    if (!$rok || $rok === '0000-00-00') return 'NEPOZNATO';
    $danas = new DateTime(); $danas->setTime(0,0,0);
    return new DateTime($rok) < $danas ? 'ISTEKLA' : 'VAŽEĆA';
}

// ===== AJAX POST =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['prijava_akcija'])) {
    $akcija = $_POST['prijava_akcija'];

    if ($akcija === 'reset') {
        $keys = ['korak','natjecanje_id','natjecanje_naziv','natjecanje_datum','natjecanje_mjesto',
                 'tip_prijave','klub_id','klub_naziv','email','strani_ime','strani_prezime',
                 'strani_drzava','strani_klub','jezik'];
        foreach ($keys as $k) unset($_SESSION[$k]);
        prijava_json('ok', ['korak' => 1]);
    }

    if ($akcija === 'odaberi_natjecanje') {
        $nat_id   = (int)$_POST['natjecanje_id'];
        $response = @file_get_contents($api_url);
        $data     = json_decode($response, true);
        foreach ($data['natjecanja'] as $godina => $nats) {
            foreach ($nats as $n) {
                if ($n['id'] == $nat_id) {
                    $_SESSION['natjecanje_id']     = $nat_id;
                    $_SESSION['natjecanje_naziv']  = $n['naziv_turnira'];
                    $_SESSION['natjecanje_datum']  = $n['datum_pocetka'];
                    $_SESSION['natjecanje_mjesto'] = $n['mjesto'];
                    $_SESSION['korak'] = 2;
                    prijava_json('ok', ['korak' => 2]);
                }
            }
        }
        prijava_json('error', ['poruka' => 'Natjecanje nije pronađeno / Competition not found']);
    }

    if ($akcija === 'odaberi_klub_domaci') {
        $klub_id = (int)$_POST['klub_id'];
        $email   = trim($_POST['email'] ?? '');
        if (!$klub_id) prijava_json('error', ['poruka' => 'Odaberi klub!']);
        if (!$email)   prijava_json('error', ['poruka' => 'Unesi email!']);

        $response = @file_get_contents($api_klubovi);
        $data = json_decode($response, true);
        $klub_naziv = '';
        if ($data && $data['status'] === 'success') {
            foreach ($data['data'] as $k) {
                if ($k['id'] == $klub_id) { $klub_naziv = $k['naziv']; break; }
            }
        }
        $_SESSION['tip_prijave'] = 'domaci';
        $_SESSION['klub_id']     = $klub_id;
        $_SESSION['klub_naziv']  = $klub_naziv;
        $_SESSION['email']       = $email;
        $_SESSION['jezik']       = 'hr';
        $_SESSION['korak']       = 3;
        prijava_json('ok', ['korak' => 3]);
    }

    if ($akcija === 'odaberi_klub_strani') {
        $_SESSION['tip_prijave']    = 'strani';
        $_SESSION['email']          = trim($_POST['email'] ?? '');
        $_SESSION['strani_ime']     = trim($_POST['first_name'] ?? '');
        $_SESSION['strani_prezime'] = trim($_POST['last_name'] ?? '');
        $_SESSION['strani_drzava']  = trim($_POST['country'] ?? '');
        $_SESSION['strani_klub']    = trim($_POST['club'] ?? '');
        $_SESSION['jezik']          = 'en';
        $_SESSION['korak']          = 3;
        prijava_json('ok', ['korak' => 3]);
    }

    if ($akcija === 'spremi_prijavu') {
        $natjecatelji = json_decode($_POST['natjecatelji'], true);
        $nevaljani    = json_decode($_POST['nevaljani_lijecnicki'], true);
        $nat_id       = $_SESSION['natjecanje_id'];
        $tip          = $_SESSION['tip_prijave'];
        $klub_id      = $_SESSION['klub_id'] ?? 0;
        $klub_naziv   = $_SESSION['klub_naziv'] ?? ($_SESSION['strani_klub'] ?? null);
        $email        = $_SESSION['email'] ?? '';
        $jezik        = $_SESSION['jezik'] ?? 'hr';

        $stmt = $pdo->prepare("SELECT naziv_turnira, organizator, organizator_email FROM natjecanja WHERE id = ?");
        $stmt->execute([$nat_id]);
        $nat_info = $stmt->fetch(PDO::FETCH_ASSOC);

        $duplikati = [];
        foreach ($natjecatelji as $n) {
            $stmt2 = $pdo->prepare("SELECT id FROM prijave_natjecanja WHERE natjecanje_id=? AND klub_id=? AND podaci_natjecatelja LIKE ?");
            $pat = '%"' . addslashes($n['ime']) . '%' . addslashes($n['prezime']) . '%' . addslashes($n['stil']) . '%';
            $stmt2->execute([$nat_id, $klub_id, $pat]);
            if ($stmt2->fetch()) $duplikati[] = $n['ime'] . ' ' . $n['prezime'] . ' (' . $n['stil'] . ')';
        }
        if ($duplikati) {
            $msg = $jezik === 'hr' ? 'Već postoji prijava za: ' : 'Registration already exists for: ';
            prijava_json('error', ['poruka' => $msg . implode(', ', $duplikati)]);
        }

        try {
            $ime_prijavitelja    = $tip === 'strani' ? trim(($_SESSION['strani_ime']??'') . ' ' . ($_SESSION['strani_prezime']??'')) : null;
            $drzava_prijavitelja = $tip === 'strani' ? ($_SESSION['strani_drzava'] ?? null) : null;

            foreach ($natjecatelji as &$n) {
                if (!isset($n['rok_lijecnickog']))    $n['rok_lijecnickog']    = '';
                if (!isset($n['status_lijecnickog'])) $n['status_lijecnickog'] = prijava_statusLijecnickog($n['rok_lijecnickog']);
                if ($tip === 'domaci') { $n['klub_naziv'] = $klub_naziv; $n['klub_id'] = $klub_id; }
                if ($tip === 'strani') {
                    if (!isset($n['datum_rodjenja'])) $n['datum_rodjenja'] = '';
                    if (!isset($n['klub']))   $n['klub']   = $klub_naziv;
                    if (!isset($n['drzava'])) $n['drzava'] = $drzava_prijavitelja;
                }
            }

            $stmt3 = $pdo->prepare("INSERT INTO prijave_natjecanja
                (datum_prijave,natjecanje_id,natjecanje_naziv,tip_prijave,klub_id,klub_naziv,
                 email_prijavitelja,ime_prijavitelja,drzava_prijavitelja,podaci_natjecatelja,nevaljani_lijecnicki,status)
                VALUES (NOW(),?,?,?,?,?,?,?,?,?,?,'primljena')");
            $stmt3->execute([
                $nat_id, $_SESSION['natjecanje_naziv'], $tip, $klub_id, $klub_naziv,
                $email, $ime_prijavitelja, $drzava_prijavitelja,
                json_encode($natjecatelji, JSON_UNESCAPED_UNICODE),
                json_encode($nevaljani, JSON_UNESCAPED_UNICODE)
            ]);

            // Email organizatoru - uvijek hrvatski
            if ($nat_info && !empty($nat_info['organizator_email'])) {
                $subj = "Nova prijava: " . $_SESSION['natjecanje_naziv'];
                $msg  = "NOVA PRIJAVA NA NATJECANJE\n========================================\n\n";
                $msg .= "Natjecanje  : " . $_SESSION['natjecanje_naziv'] . "\n";
                $msg .= "Tip prijave : " . ($tip === 'domaci' ? 'Domaći klub' : 'Strani prijavitelj') . "\n";
                $msg .= "Klub        : " . ($klub_naziv ?? 'Nepoznato') . "\n";
                $msg .= "Kontakt     : " . $email . "\n";
                if ($tip === 'strani' && $drzava_prijavitelja) {
                    $msg .= "Država      : " . $drzava_prijavitelja . "\n";
                    $msg .= "Prijavitelj : " . ($ime_prijavitelja ?? '') . "\n";
                }
                $msg .= "Natjecatelji: " . count($natjecatelji) . "\n\nPOPIS NATJECATELJA:\n----------------------------------------\n\n";
                foreach ($natjecatelji as $i => $n) {
                    $spol_txt = $n['spol'] === 'M' ? 'M' : 'Ž';
                    $msg .= ($i+1) . ". " . $n['ime'] . " " . $n['prezime'] . " (" . $spol_txt . ")\n";
                    $msg .= "   Stil      : " . $n['stil'] . "\n";
                    $msg .= "   Kategorija: " . $n['kategorija'] . "\n";
                    $msg .= "   Licenca   : " . ($n['licenca'] ?: 'nema') . "\n";
                    if (!empty($n['datum_rodjenja'])) $msg .= "   Datum rođ.: " . $n['datum_rodjenja'] . "\n";
                    if (!empty($n['drzava']))         $msg .= "   Država    : " . $n['drzava'] . "\n";
                    $msg .= "   Liječnički: " . $n['status_lijecnickog'];
                    if (!empty($n['rok_lijecnickog']) && $n['rok_lijecnickog'] !== '0000-00-00') {
                        $msg .= " (vrijedi do " . date('d.m.Y', strtotime($n['rok_lijecnickog'])) . ")";
                    }
                    $msg .= "\n\n";
                }
                if (!empty($nevaljani)) {
                    $msg .= "⚠️  ISTEKLI LIJEČNIČKI PREGLEDI (" . count($nevaljani) . "):\n";
                    foreach ($nevaljani as $nv) $msg .= "    - " . $nv['ime'] . " " . $nv['prezime'] . "\n";
                }
                hss_send_mail($nat_info['organizator_email'], $subj, $msg);
            }

            // Email prijavitelju - prema jeziku
            if ($email) {
                if ($jezik === 'hr') {
                    $subj2 = "Potvrda prijave: " . $_SESSION['natjecanje_naziv'];
                    $msg2  = "VAŠA PRIJAVA JE ZAPRIMLJENA\n========================================\n\n";
                    $msg2 .= "Natjecanje  : " . $_SESSION['natjecanje_naziv'] . "\n";
                    $msg2 .= "Klub        : " . ($klub_naziv ?? '') . "\n";
                    $msg2 .= "Prijavljeno : " . count($natjecatelji) . " natjecatelja\n\nPRIJAVLJENI NATJECATELJI:\n----------------------------------------\n\n";
                    foreach ($natjecatelji as $i => $n) {
                        $msg2 .= ($i+1) . ". " . $n['ime'] . " " . $n['prezime'] . " (" . ($n['spol']==='M'?'M':'Ž') . ")\n";
                        $msg2 .= "   Stil      : " . $n['stil'] . "\n";
                        $msg2 .= "   Kategorija: " . $n['kategorija'] . "\n";
                        $msg2 .= "   Licenca   : " . ($n['licenca'] ?: 'nema') . "\n";
                        $msg2 .= "   Liječnički: " . $n['status_lijecnickog'];
                        if (!empty($n['rok_lijecnickog']) && $n['rok_lijecnickog'] !== '0000-00-00') {
                            $msg2 .= " (vrijedi do " . date('d.m.Y', strtotime($n['rok_lijecnickog'])) . ")";
                        }
                        $msg2 .= "\n\n";
                    }
                    if (!empty($nevaljani)) $msg2 .= "⚠️  UPOZORENJE: " . count($nevaljani) . " natjecatelja ima istekli liječnički pregled.\n    Organizator je obaviješten.\n";
                    $msg2 .= "\nHvala na prijavi!\nHrvatski streličarski savez\n";
                } else {
                    $subj2 = "Registration confirmation: " . $_SESSION['natjecanje_naziv'];
                    $msg2  = "YOUR REGISTRATION HAS BEEN RECEIVED\n========================================\n\n";
                    $msg2 .= "Competition : " . $_SESSION['natjecanje_naziv'] . "\n";
                    $msg2 .= "Club        : " . ($klub_naziv ?? '') . "\n";
                    if ($tip === 'strani' && $drzava_prijavitelja) $msg2 .= "Country     : " . $drzava_prijavitelja . "\n";
                    $msg2 .= "Competitors : " . count($natjecatelji) . "\n\nREGISTERED COMPETITORS:\n----------------------------------------\n\n";
                    foreach ($natjecatelji as $i => $n) {
                        $msg2 .= ($i+1) . ". " . $n['ime'] . " " . $n['prezime'] . " (" . ($n['spol']==='M'?'Male':'Female') . ")\n";
                        $msg2 .= "   Style    : " . $n['stil'] . "\n";
                        $msg2 .= "   Category : " . $n['kategorija'] . "\n";
                        $msg2 .= "   License  : " . ($n['licenca'] ?: 'none') . "\n";
                        if (!empty($n['datum_rodjenja'])) $msg2 .= "   DOB      : " . $n['datum_rodjenja'] . "\n";
                        if (!empty($n['drzava']))         $msg2 .= "   Country  : " . $n['drzava'] . "\n";
                        $msg2 .= "\n";
                    }
                    if (!empty($nevaljani)) $msg2 .= "⚠️  NOTE: " . count($nevaljani) . " competitor(s) have expired medical certificates.\n    The organizer has been notified.\n";
                    $msg2 .= "\nThank you for your registration!\nCroatian Archery Federation\n";
                }
                hss_send_mail($email, $subj2, $msg2);
            }

            $_SESSION['korak'] = 4;
            prijava_json('ok', ['korak' => 4]);

        } catch (Exception $e) {
            error_log("Prijava greška: " . $e->getMessage());
            $msg = $jezik === 'hr' ? 'Greška pri spremanju.' : 'Error saving registration.';
            prijava_json('error', ['poruka' => $msg]);
        }
    }

    prijava_json('error', ['poruka' => 'Nepoznata akcija']);
}

// ===== GET - prikaz =====
if (!isset($_SESSION['korak'])) $_SESSION['korak'] = 1;
$korak = (int)$_SESSION['korak'];
$jezik = $_SESSION['jezik'] ?? 'hr';
// Za PRIKAZ koristimo $isEn iz lang_helper.php (globalni jezik stranice)
// Za EMAIL koristimo $jezik koji se postavlja u koraku 2
$hr = !$isEn;

$otvorena_natjecanja = [];
$klubovi = [];
$clanovi_kluba = [];

if ($korak == 1) {
    $r = @file_get_contents($api_url);
    if ($r) {
        $d = json_decode($r, true);
        if ($d && $d['status'] === 'success')
            foreach ($d['natjecanja'] as $g => $nats)
                foreach ($nats as $n)
                    if ($n['status'] === 'otvorene_prijave')
                        $otvorena_natjecanja[] = $n;
    }
}

if ($korak == 2) {
    $r = @file_get_contents($api_klubovi);
    if ($r) { $d = json_decode($r, true); if ($d && $d['status'] === 'success') $klubovi = $d['data']; }
}

if ($korak == 3 && ($_SESSION['tip_prijave'] ?? '') === 'domaci' && !empty($_SESSION['klub_id'])) {
    $r = @file_get_contents($api_clanovi);
    if ($r) {
        $d = json_decode($r, true);
        if ($d && $d['status'] === 'success')
            foreach ($d['data'] as $c)
                if ($c['klub_id'] == $_SESSION['klub_id']) $clanovi_kluba[] = $c;
    }
}
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
.prijava-wrap { max-width: 900px; margin: 0 auto; padding: 20px; }

.page-header { background:white; border-radius:12px; padding:30px; margin-bottom:30px; box-shadow:0 4px 6px rgba(0,0,0,0.05); text-align:center; border-bottom:3px solid #ffd700; }
.page-header h1 { font-size:2rem; color:#002B5C; font-weight:700; margin:0 0 6px; }
.page-header h1 i { color:#ffd700; margin-right:10px; }
.page-header p { color:#64748b; font-size:0.95rem; margin:0; }

.stepper { display:flex; align-items:center; background:white; border-radius:12px; padding:20px 30px; margin-bottom:30px; box-shadow:0 4px 6px rgba(0,0,0,0.05); border:1px solid #e2e8f0; }
.step { display:flex; align-items:center; gap:10px; flex:1; }
.step-num { width:34px; height:34px; border-radius:50%; background:#e2e8f0; color:#94a3b8; font-weight:700; font-size:0.85rem; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.step.active .step-num { background:#002B5C; color:white; }
.step.done .step-num { background:#ffd700; color:#002B5C; }
.step-lbl { font-size:0.82rem; color:#94a3b8; font-weight:500; }
.step.active .step-lbl { color:#002B5C; font-weight:600; }
.step.done .step-lbl { color:#64748b; }
.step-line { flex:1; height:2px; background:#e2e8f0; margin:0 8px; }
.step-line.done { background:#ffd700; }

.card { background:white; border-radius:12px; box-shadow:0 4px 6px rgba(0,0,0,0.05); border:1px solid #e2e8f0; overflow:hidden; margin-bottom:20px; }
.card-hdr { padding:18px 22px; background:#f8fafc; border-bottom:1px solid #e2e8f0; }
.card-hdr h2 { font-size:1.1rem; font-weight:600; color:#002B5C; margin:0; display:flex; align-items:center; gap:8px; }
.card-hdr h2 i { color:#ffd700; }
.card-body { padding:22px; }

.nat-card { background:white; border-radius:12px; border:1px solid #e2e8f0; overflow:hidden; margin-bottom:14px; transition:all 0.3s; box-shadow:0 2px 4px rgba(0,0,0,0.04); }
.nat-card:hover { transform:translateY(-3px); box-shadow:0 8px 20px rgba(0,0,0,0.1); border-color:#002B5C; }
.nat-card-hdr { padding:16px 20px; background:#f8fafc; border-bottom:1px solid #e2e8f0; }
.nat-card-title { font-size:1.15rem; font-weight:600; color:#002B5C; margin-bottom:10px; }
.nat-card-meta { display:flex; gap:10px; flex-wrap:wrap; }
.mbadge { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; background:white; border:1px solid #e2e8f0; border-radius:20px; font-size:0.82rem; color:#64748b; }
.mbadge i { color:#ffd700; font-size:0.75rem; }
.nat-card-foot { padding:14px 20px; display:flex; justify-content:flex-end; }

.tabs-wrap { background:white; border-radius:12px; border:1px solid #e2e8f0; overflow:hidden; box-shadow:0 4px 6px rgba(0,0,0,0.05); margin-bottom:20px; }
.tabs-nav { display:flex; background:#f8fafc; border-bottom:2px solid #e2e8f0; }
.tab-btn { flex:1; padding:14px 20px; border:none; background:transparent; color:#64748b; font-size:0.9rem; font-weight:500; cursor:pointer; border-bottom:3px solid transparent; margin-bottom:-2px; transition:all 0.2s; }
.tab-btn:hover { color:#002B5C; background:white; }
.tab-btn.active { color:#002B5C; font-weight:600; background:white; border-bottom-color:#ffd700; }
.tab-pane { display:none; padding:22px; }
.tab-pane.active { display:block; }
.tab-btn-en { border-left:1px solid #e2e8f0; }
.tab-pane-en { background:#fafcff; }

.fg { margin-bottom:16px; }
.fg label { display:block; margin-bottom:5px; font-weight:600; font-size:0.85rem; color:#002B5C; }
.fc { width:100%; max-width:400px; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:0.875rem; color:#1e293b; background:white; outline:none; box-sizing:border-box; transition:border-color 0.2s; }
.fc:focus { border-color:#002B5C; box-shadow:0 0 0 3px rgba(0,43,92,0.08); }
.fc-w { max-width:100%; }

.btn { display:inline-flex; align-items:center; gap:7px; padding:9px 20px; border:none; border-radius:8px; font-size:0.875rem; font-weight:600; cursor:pointer; transition:all 0.2s; text-decoration:none; }
.btn-p { background:#002B5C; color:white; }
.btn-p:hover { background:#ffd700; color:#002B5C; }
.btn-s { background:#16a34a; color:white; }
.btn-s:hover { background:#15803d; }
.btn-w { background:#ffd700; color:#002B5C; }
.btn-w:hover { background:#e6c200; }
.btn-d { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; }
.btn-d:hover { background:#fecaca; }
.btn-sm { padding:5px 10px; font-size:0.8rem; }
.btn-lnk { background:transparent; color:#64748b; padding:9px 14px; }
.btn-lnk:hover { color:#002B5C; }

.alert { padding:12px 16px; border-radius:8px; margin-bottom:16px; display:flex; align-items:flex-start; gap:10px; font-size:0.875rem; }
.alert-ok   { background:#dcfce7; color:#166534; border-left:4px solid #16a34a; }
.alert-warn { background:#fefce8; color:#854d0e; border-left:4px solid #ffd700; }
.alert-err  { background:#fee2e2; color:#991b1b; border-left:4px solid #ef4444; }

.info-sum { background:#f0f6ff; border:1px solid #bfdbfe; border-radius:10px; padding:14px 18px; margin-bottom:20px; display:flex; flex-wrap:wrap; gap:12px 24px; }
.info-si { display:flex; align-items:center; gap:7px; font-size:0.85rem; color:#334155; }
.info-si i { color:#ffd700; }
.info-si strong { color:#002B5C; }

.add-card { background:white; border-radius:12px; border:2px dashed #cbd5e1; overflow:hidden; margin-bottom:20px; }
.add-card:focus-within { border-color:#002B5C; border-style:solid; }

.frow { display:grid; grid-template-columns:repeat(auto-fill, minmax(170px,1fr)); gap:14px; }
.frow .fg { margin-bottom:0; }
.frow .fc { max-width:100%; }

.qs-row { background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 16px; margin-bottom:18px; display:flex; align-items:center; gap:12px; flex-wrap:wrap; }
.qs-row label { font-size:0.82rem; font-weight:600; color:#002B5C; white-space:nowrap; display:flex; align-items:center; gap:5px; margin:0; }
.qs-row label i { color:#ffd700; }
.qs-row select { flex:1; min-width:200px; }

.cnt-badge { display:inline-flex; align-items:center; justify-content:center; background:#ffd700; color:#002B5C; width:24px; height:24px; border-radius:50%; font-weight:700; font-size:0.8rem; }
.tbl-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
thead tr { background:#002B5C; color:white; }
thead th { padding:11px 13px; text-align:left; font-size:0.8rem; font-weight:600; white-space:nowrap; }
tbody td { padding:10px 13px; border-bottom:1px solid #f1f5f9; font-size:0.85rem; color:#334155; vertical-align:middle; }
tbody tr:hover { background:#f8fafc; }
tbody tr:last-child td { border-bottom:none; }
.empty-row td { text-align:center; color:#94a3b8; padding:28px; }

.bdg { display:inline-flex; align-items:center; gap:3px; padding:2px 9px; border-radius:20px; font-size:0.76rem; font-weight:600; }
.bdg-ok  { background:#dcfce7; color:#166534; }
.bdg-exp { background:#fee2e2; color:#991b1b; }
.bdg-unk { background:#f1f5f9; color:#64748b; }
.bdg-cat { background:#ffd700; color:#002B5C; padding:2px 9px; border-radius:20px; font-size:0.76rem; font-weight:600; }

.act-row { display:flex; align-items:center; gap:12px; flex-wrap:wrap; padding:18px 22px; background:#f8fafc; border-top:1px solid #e2e8f0; }
.act-row .sp { flex:1; }

.spol-disp { padding:9px 12px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; font-size:0.875rem; color:#334155; display:inline-flex; align-items:center; gap:5px; }

.succ-pg { text-align:center; padding:50px 20px; }
.succ-ico { width:72px; height:72px; background:#dcfce7; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 20px; font-size:2rem; color:#16a34a; }
.succ-pg h2 { font-size:1.7rem; color:#002B5C; margin-bottom:8px; }
.succ-pg p  { color:#64748b; margin-bottom:24px; }

.empty-st { text-align:center; padding:40px 20px; }
.empty-st i  { font-size:2.5rem; color:#ffd700; margin-bottom:14px; display:block; }
.empty-st h3 { color:#002B5C; font-size:1.2rem; margin-bottom:6px; }
.empty-st p  { color:#64748b; margin:0; }

.en-notice { background:#eff6ff; border:1px solid #bfdbfe; border-left:3px solid #3b82f6; border-radius:8px; padding:10px 14px; font-size:0.82rem; color:#1e40af; margin-bottom:18px; display:flex; align-items:center; gap:8px; }
.en-notice i { color:#3b82f6; flex-shrink:0; }

@media(max-width:640px) {
    .prijava-wrap { padding:12px; }
    .stepper { padding:14px; }
    .step-lbl { display:none; }
    .frow { grid-template-columns:1fr 1fr; }
    .act-row { flex-direction:column; align-items:stretch; }
    .act-row .btn { justify-content:center; }
}
</style>

<div class="prijava-wrap" id="prijava-modul">

<div class="page-header">
    <h1>
        <?php if ($hr): ?>Prijave na natjecanja<?php else: ?>Competition Registrations<?php endif; ?>
    </h1>
    <p>
        <?php if ($hr): ?>Hrvatski streličarski savez – sustav prijava<?php else: ?>Croatian Archery Federation – registration system<?php endif; ?>
    </p>
</div>

<!-- STEPPER -->
<div class="stepper">
<?php
$steps_hr = ['Odabir natjecanja', 'Klub / prijavitelj', 'Natjecatelji', 'Potvrda'];
$steps_en = ['Select event', 'Club / applicant', 'Competitors', 'Confirmation'];
$steps    = $hr ? $steps_hr : $steps_en;
foreach ($steps as $i => $lbl):
    $sn  = $i + 1;
    $cls = $sn < $korak ? 'done' : ($sn == $korak ? 'active' : '');
?>
    <?php if ($i > 0): ?><div class="step-line <?= $sn <= $korak ? 'done' : '' ?>"></div><?php endif; ?>
    <div class="step <?= $cls ?>">
        <div class="step-num">
            <?php if ($sn < $korak): ?><i class="fas fa-check" style="font-size:0.7rem;"></i><?php else: echo $sn; endif; ?>
        </div>
        <span class="step-lbl"><?= $lbl ?></span>
    </div>
<?php endforeach; ?>
</div>

<div id="prijava-content">

<?php if ($korak == 1): ?>

    <div class="en-notice">
        <i class="fas fa-info-circle"></i>
        <span>Foreign applicants: please select a competition below, then choose the <strong>"🌍 Foreign Applicant"</strong> tab.</span>
    </div>

    <?php if (empty($otvorena_natjecanja)): ?>
    <div class="card"><div class="card-body">
        <div class="empty-st">
            <i class="fas fa-calendar-times"></i>
            <h3>Nema otvorenih prijava &nbsp;/&nbsp; No open registrations</h3>
            <p>Trenutno nema natjecanja s otvorenim prijavama.<br>There are no competitions with open registrations at the moment.</p>
        </div>
    </div></div>
    <?php else: ?>
    <div class="card">
        <div class="card-hdr">
            <h2><i class="fas fa-trophy"></i> Dostupna natjecanja &nbsp;/&nbsp; Available competitions</h2>
        </div>
        <div class="card-body">
            <?php foreach ($otvorena_natjecanja as $nat): ?>
            <div class="nat-card">
                <div class="nat-card-hdr">
                    <div class="nat-card-title"><?= htmlspecialchars($nat['naziv_turnira']) ?></div>
                    <div class="nat-card-meta">
                        <span class="mbadge"><i class="far fa-calendar"></i> <?= date('d.m.Y', strtotime($nat['datum_pocetka'])) ?></span>
                        <span class="mbadge"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($nat['mjesto']) ?></span>
                        <span class="bdg bdg-ok"><i class="fas fa-circle" style="font-size:0.45rem;"></i> Prijave otvorene / Registration open</span>
                    </div>
                </div>
                <div class="nat-card-foot">
                    <button class="btn btn-p" onclick="prijavaAkcija('odaberi_natjecanje', {natjecanje_id: <?= $nat['id'] ?>})">
                        <i class="fas fa-arrow-right"></i> Odaberi / Select
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

<?php elseif ($korak == 2): ?>

    <div class="info-sum">
        <div class="info-si"><i class="fas fa-trophy"></i> <strong>Natjecanje / Competition:</strong> <?= htmlspecialchars($_SESSION['natjecanje_naziv'] ?? '') ?></div>
    </div>

    <div class="tabs-wrap">
        <div class="tabs-nav">
            <button class="tab-btn active" onclick="prijavaTab('domaci')">🇭🇷 Domaći klub</button>
            <button class="tab-btn tab-btn-en" onclick="prijavaTab('strani')">🌍 Foreign Applicant</button>
        </div>

        <div id="tab-domaci" class="tab-pane active">
            <div class="fg">
                <label>Odaberi klub *</label>
                <select id="p_klub_id" class="fc fc-w">
                    <option value="">-- Odaberi klub --</option>
                    <?php foreach ($klubovi as $k): ?>
                        <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['naziv']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label>Email za potvrdu *</label>
                <input type="email" id="p_email_d" class="fc fc-w" placeholder="klub@example.hr">
            </div>
            <div style="display:flex;gap:10px;align-items:center;margin-top:8px;">
                <button class="btn btn-p" onclick="prijavaAkcija('odaberi_klub_domaci',{klub_id:document.getElementById('p_klub_id').value,email:document.getElementById('p_email_d').value})">
                    <i class="fas fa-arrow-right"></i> Nastavi
                </button>
                <button class="btn btn-lnk" onclick="prijavaAkcija('reset',{})"><i class="fas fa-times"></i> Odustani</button>
            </div>
        </div>

        <div id="tab-strani" class="tab-pane tab-pane-en">
            <div class="fg" style="margin-bottom:18px;">
                <p style="font-size:0.85rem;color:#475569;line-height:1.6;">
                    Please fill in your details below to register competitors for this event.<br>
                    All fields marked with <strong>*</strong> are required.
                </p>
            </div>
            <div class="frow" style="max-width:560px;">
                <div class="fg"><label>First Name *</label><input type="text" id="p_fname" class="fc" placeholder="e.g. John"></div>
                <div class="fg"><label>Last Name *</label><input type="text" id="p_lname" class="fc" placeholder="e.g. Smith"></div>
                <div class="fg" style="grid-column:1/-1;"><label>Email *</label><input type="email" id="p_email_s" class="fc fc-w" placeholder="your@email.com"></div>
                <div class="fg"><label>Country *</label><input type="text" id="p_country" class="fc" placeholder="e.g. Slovenia"></div>
                <div class="fg"><label>Club / Organization</label><input type="text" id="p_club" class="fc" placeholder="Your club name"></div>
            </div>
            <div style="display:flex;gap:10px;align-items:center;margin-top:8px;">
                <button class="btn btn-p" onclick="prijavaAkcija('odaberi_klub_strani',{first_name:document.getElementById('p_fname').value,last_name:document.getElementById('p_lname').value,email:document.getElementById('p_email_s').value,country:document.getElementById('p_country').value,club:document.getElementById('p_club').value})">
                    <i class="fas fa-arrow-right"></i> Continue
                </button>
                <button class="btn btn-lnk" onclick="prijavaAkcija('reset',{})"><i class="fas fa-times"></i> Cancel</button>
            </div>
        </div>
    </div>

<?php elseif ($korak == 3): ?>

    <div class="info-sum">
        <div class="info-si"><i class="fas fa-trophy"></i> <strong><?= $hr ? 'Natjecanje:' : 'Competition:' ?></strong> <?= htmlspecialchars($_SESSION['natjecanje_naziv'] ?? '') ?></div>
        <?php if (($_SESSION['tip_prijave'] ?? '') === 'domaci'): ?>
            <div class="info-si"><i class="fas fa-shield-alt"></i> <strong>Klub:</strong> <?= htmlspecialchars($_SESSION['klub_naziv'] ?? '') ?></div>
            <div class="info-si"><i class="fas fa-envelope"></i> <strong>Email:</strong> <?= htmlspecialchars($_SESSION['email'] ?? '') ?></div>
        <?php else: ?>
            <div class="info-si"><i class="fas fa-user"></i> <strong>Applicant:</strong> <?= htmlspecialchars(trim(($_SESSION['strani_ime']??'').' '.($_SESSION['strani_prezime']??''))) ?></div>
            <div class="info-si"><i class="fas fa-globe"></i> <strong>Country:</strong> <?= htmlspecialchars($_SESSION['strani_drzava'] ?? '') ?></div>
            <div class="info-si"><i class="fas fa-envelope"></i> <strong>Email:</strong> <?= htmlspecialchars($_SESSION['email'] ?? '') ?></div>
        <?php endif; ?>
    </div>

    <div class="add-card">
        <div class="card-hdr">
            <h2><i class="fas fa-user-plus"></i> <?= $hr ? 'Dodaj natjecatelja' : 'Add Competitor' ?></h2>
        </div>
        <div class="card-body">

            <?php if (($_SESSION['tip_prijave'] ?? '') === 'domaci' && !empty($clanovi_kluba)): ?>
            <div class="qs-row">
                <label><i class="fas fa-bolt"></i> Brzi odabir:</label>
                <select id="brzi_odabir" onchange="popuniFormu()" class="fc">
                    <option value="">-- Odaberi člana --</option>
                    <?php foreach ($clanovi_kluba as $clan):
                        $rok = $clan['rok_lijecnickog'] ?? '';
                        $st  = prijava_statusLijecnickog($rok);
                        $oz  = $st === 'ISTEKLA' ? ' ⚠️' : ' ✓';
                        $si  = $clan['spol'] === 'M' ? '♂' : '♀';
                    ?>
                        <option value="<?= $clan['id'] ?>"
                            data-ime="<?= htmlspecialchars($clan['ime']) ?>"
                            data-prezime="<?= htmlspecialchars($clan['prezime']) ?>"
                            data-licenca="<?= htmlspecialchars($clan['broj_licence']) ?>"
                            data-rok="<?= $rok ?>"
                            data-spol="<?= $clan['spol'] ?>">
                            <?= $si . ' ' . $clan['ime'] . ' ' . $clan['prezime'] ?> (lic: <?= $clan['broj_licence'] ?>) – <?= $st . $oz ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="frow">
                <div class="fg"><label><?= $hr ? 'Ime' : 'First Name' ?> *</label><input type="text" id="ime" class="fc"></div>
                <div class="fg"><label><?= $hr ? 'Prezime' : 'Last Name' ?> *</label><input type="text" id="prezime" class="fc"></div>

                <?php if (($_SESSION['tip_prijave'] ?? '') === 'domaci'): ?>
                <div class="fg">
                    <label><?= $hr ? 'Spol' : 'Gender' ?></label>
                    <div class="spol-disp" id="spol_prikaz">–</div>
                    <input type="hidden" id="spol" value="">
                </div>
                <?php else: ?>
                <div class="fg">
                    <label>Gender *</label>
                    <select id="spol" class="fc" onchange="prikaziKategorije(this.value)">
                        <option value="">-- Select --</option>
                        <option value="M">Male ♂</option>
                        <option value="Ž">Female ♀</option>
                    </select>
                </div>
                <div class="fg"><label>Date of Birth *</label><input type="date" id="datum_rodjenja" class="fc"></div>
                <?php endif; ?>

                <div class="fg">
                    <label><?= $hr ? 'Stil' : 'Style' ?> *</label>
                    <select id="stil" class="fc">
                        <option value="">--</option>
                        <option>RECURVE</option><option>COMPOUND</option><option>BAREBOW</option>
                        <option>LONGBOW</option><option>TRADITIONAL</option><option>HUNTER</option>
                    </select>
                </div>
                <div class="fg">
                    <label><?= $hr ? 'Kategorija' : 'Category' ?> *</label>
                    <select id="kategorija" class="fc"><option value="">--</option></select>
                </div>

                <?php if (($_SESSION['tip_prijave'] ?? '') === 'strani'): ?>
                <div class="fg"><label>Club</label><input type="text" id="klub_strani" class="fc" value="<?= htmlspecialchars($_SESSION['strani_klub'] ?? '') ?>"></div>
                <div class="fg"><label>Country *</label><input type="text" id="drzava" class="fc" value="<?= htmlspecialchars($_SESSION['strani_drzava'] ?? '') ?>"></div>
                <?php endif; ?>

                <div class="fg">
                    <label><?= $hr ? 'Licenca' : 'License' ?><?= ($_SESSION['tip_prijave'] ?? '') === 'domaci' ? ' *' : '' ?></label>
                    <input type="text" id="licenca" class="fc">
                </div>
            </div>

            <div style="margin-top:18px;">
                <button onclick="dodajNatjecatelja()" class="btn btn-p">
                    <i class="fas fa-plus"></i> <?= $hr ? 'Dodaj natjecatelja' : 'Add Competitor' ?>
                </button>
            </div>
        </div>
    </div>

    <div id="upozorenja" class="alert alert-warn" style="display:none;">
        <i class="fas fa-exclamation-triangle"></i>
        <span id="upoz_tekst"></span>
    </div>

    <div class="card">
        <div class="card-hdr">
            <h2>
                <i class="fas fa-list-ul"></i>
                <?= $hr ? 'Prijavljeni natjecatelji' : 'Registered Competitors' ?>
                &nbsp;<span class="cnt-badge" id="br_nat">0</span>
            </h2>
        </div>
        <div class="tbl-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?= $hr ? 'Ime i prezime' : 'Full Name' ?></th>
                        <th><?= $hr ? 'Spol' : 'Gender' ?></th>
                        <?php if (($_SESSION['tip_prijave'] ?? '') === 'strani'): ?>
                            <th>Date of Birth</th><th>Club</th><th>Country</th>
                        <?php endif; ?>
                        <th><?= $hr ? 'Stil' : 'Style' ?></th>
                        <th><?= $hr ? 'Kategorija' : 'Category' ?></th>
                        <th><?= $hr ? 'Licenca' : 'License' ?></th>
                        <th><?= $hr ? 'Liječnički' : 'Medical' ?></th>
                        <th><?= $hr ? 'Akcija' : 'Action' ?></th>
                    </tr>
                </thead>
                <tbody id="tbl_nat">
                    <tr class="empty-row">
                        <td colspan="<?= ($_SESSION['tip_prijave'] ?? '') === 'strani' ? 11 : 8 ?>">
                            <?= $hr ? 'Nema prijavljenih natjecatelja' : 'No competitors added yet' ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="act-row">
            <button onclick="prijavaAkcija('reset',{})" class="btn btn-w">
                <i class="fas fa-times"></i> <?= $hr ? 'Odustani' : 'Cancel' ?>
            </button>
            <div class="sp"></div>
            <button onclick="posaljiPrijavu()" class="btn btn-s">
                <i class="fas fa-paper-plane"></i> <?= $hr ? 'Pošalji prijavu' : 'Send Registration' ?>
            </button>
        </div>
    </div>

<?php elseif ($korak == 4): ?>

    <div class="card">
        <div class="succ-pg">
            <div class="succ-ico"><i class="fas fa-check"></i></div>
            <h2><?= $hr ? 'Prijava uspješno poslana!' : 'Registration Successfully Sent!' ?></h2>
            <p><?= $hr ? 'Potvrda je poslana na vaš email.' : 'A confirmation has been sent to your email address.' ?></p>
            <button onclick="prijavaAkcija('reset',{})" class="btn btn-p">
                <i class="fas fa-plus"></i> <?= $hr ? 'Nova prijava' : 'New Registration' ?>
            </button>
        </div>
    </div>

<?php endif; ?>
</div>
</div>

<script>
(function() {
    var tipPrijave = '<?= addslashes($_SESSION['tip_prijave'] ?? '') ?>';
    var jezik      = '<?= addslashes($jezik) ?>';
    var hr         = (jezik === 'hr');
    var klubNaziv  = '<?= addslashes($_SESSION['klub_naziv'] ?? $_SESSION['strani_klub'] ?? '') ?>';
    var klubId     = <?= (int)($_SESSION['klub_id'] ?? 0) ?>;
    var colCount   = tipPrijave === 'strani' ? 11 : 8;
    var natjecatelji = [];
    var editIndex    = -1;
    var kategorije   = {
        'M': ['U11M','U13M','U15M','U18M','U21M','SENIORI','U50M'],
        'Ž': ['U11W','U13W','U15W','U18W','U21W','SENIORKE','U50W']
    };

    window.prijavaAkcija = function(akcija, podaci) {
        podaci.prijava_akcija = akcija;
        var fd = new FormData();
        Object.keys(podaci).forEach(function(k) { fd.append(k, podaci[k]); });
        fetch('prijava.php', { method:'POST', body:fd, credentials:'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(json) {
                if (json.status === 'ok') {
                    if (typeof window.loadModule === 'function') window.loadModule('prijava.php');
                } else {
                    alert(json.poruka || 'Error');
                }
            })
            .catch(function(err) { console.error('Prijava greška:', err); alert('Connection error'); });
    };

    window.prijavaTab = function(tab) {
        document.querySelectorAll('.tab-btn').forEach(function(b) { b.classList.remove('active'); });
        document.querySelectorAll('.tab-pane').forEach(function(p) { p.classList.remove('active'); });
        if (tab === 'domaci') {
            document.querySelectorAll('.tab-btn')[0].classList.add('active');
            document.getElementById('tab-domaci').classList.add('active');
        } else {
            document.querySelectorAll('.tab-btn')[1].classList.add('active');
            document.getElementById('tab-strani').classList.add('active');
        }
    };

    function popuniFormu() {
        var sel = document.getElementById('brzi_odabir');
        if (!sel) return;
        var opt = sel.options[sel.selectedIndex];
        if (!opt.value) return;
        document.getElementById('ime').value     = opt.dataset.ime     || '';
        document.getElementById('prezime').value = opt.dataset.prezime || '';
        document.getElementById('licenca').value = opt.dataset.licenca || '';
        if (opt.dataset.spol) {
            var spol = opt.dataset.spol;
            document.getElementById('spol').value = spol;
            document.getElementById('spol_prikaz').innerHTML = spol === 'M' ? '♂ Male' : '♀ Female';
            prikaziKategorije(spol);
        }
    }
    window.popuniFormu = popuniFormu;

    function prikaziKategorije(spol) {
        var sel = document.getElementById('kategorija');
        if (!sel) return;
        sel.innerHTML = '<option value="">--</option>';
        if (spol && kategorije[spol]) {
            kategorije[spol].forEach(function(k) {
                var o = document.createElement('option'); o.value = k; o.text = k; sel.appendChild(o);
            });
        }
    }
    window.prikaziKategorije = prikaziKategorije;

    function statusLijecnickog(rok) {
        if (!rok || rok === '0000-00-00') return 'NEPOZNATO';
        return new Date(rok) < new Date() ? 'ISTEKLA' : 'VAŽEĆA';
    }

    function formatirajDatum(rok) {
        if (!rok || rok === '0000-00-00') return hr ? 'Nepoznato' : 'Unknown';
        var d = new Date(rok);
        return d.getDate().toString().padStart(2,'0') + '.' + (d.getMonth()+1).toString().padStart(2,'0') + '.' + d.getFullYear() + '.';
    }

    function provjeriDuplikat(ime, prezime, stil) {
        for (var i = 0; i < natjecatelji.length; i++) {
            if (natjecatelji[i].ime.toLowerCase().trim() === ime.toLowerCase().trim() &&
                natjecatelji[i].prezime.toLowerCase().trim() === prezime.toLowerCase().trim() &&
                natjecatelji[i].stil === stil) return i;
        }
        return -1;
    }

    window.dodajNatjecatelja = function() {
        var ime        = (document.getElementById('ime')        || {value:''}).value.trim();
        var prezime    = (document.getElementById('prezime')    || {value:''}).value.trim();
        var spol       = (document.getElementById('spol')       || {value:''}).value;
        var stil       = (document.getElementById('stil')       || {value:''}).value;
        var kategorija = (document.getElementById('kategorija') || {value:''}).value;
        var licenca    = (document.getElementById('licenca')    || {value:''}).value.trim();

        if (!ime || !prezime || !spol || !stil || !kategorija) {
            alert(hr ? 'Sva polja su obavezna!' : 'All fields are required!'); return;
        }
        var dup = provjeriDuplikat(ime, prezime, stil);
        if (dup !== -1 && dup !== editIndex) {
            alert((hr ? '❌ Već prijavljen: ' : '❌ Already registered: ') + ime + ' ' + prezime + ' – ' + stil); return;
        }
        if (tipPrijave === 'domaci' && !licenca) {
            alert(hr ? 'Broj licence je obavezan!' : 'License number is required!'); return;
        }

        var novi = {ime:ime, prezime:prezime, spol:spol, stil:stil, kategorija:kategorija, licenca:licenca};

        if (tipPrijave === 'domaci') {
            var opt = document.getElementById('brzi_odabir')?.selectedOptions[0];
            novi.rok_lijecnickog    = opt?.dataset?.rok || '';
            novi.status_lijecnickog = statusLijecnickog(novi.rok_lijecnickog);
            novi.klub_naziv = klubNaziv;
            novi.klub_id    = klubId;
        } else {
            var datum  = (document.getElementById('datum_rodjenja') || {value:''}).value;
            var klub   = (document.getElementById('klub_strani')    || {value:''}).value.trim();
            var drzava = (document.getElementById('drzava')         || {value:''}).value.trim();
            if (!datum || !drzava) {
                alert(hr ? 'Datum rođenja i država su obavezni!' : 'Date of birth and country are required!'); return;
            }
            novi.datum_rodjenja     = datum;
            novi.klub               = klub;
            novi.drzava             = drzava;
            novi.status_lijecnickog = 'NEPOZNATO';
        }

        if (editIndex === -1) natjecatelji.push(novi);
        else { natjecatelji[editIndex] = novi; editIndex = -1; }

        document.getElementById('ime').value = '';
        document.getElementById('prezime').value = '';
        document.getElementById('licenca').value = '';
        document.getElementById('stil').value = '';
        document.getElementById('kategorija').innerHTML = '<option value="">--</option>';
        if (tipPrijave === 'domaci') {
            document.getElementById('spol').value = '';
            document.getElementById('spol_prikaz').innerHTML = '–';
            if (document.getElementById('brzi_odabir')) document.getElementById('brzi_odabir').value = '';
        } else {
            document.getElementById('spol').value = '';
            if (document.getElementById('datum_rodjenja')) document.getElementById('datum_rodjenja').value = '';
        }
        prikaziTablicu();
    };

    function prikaziTablicu() {
        var tbody = document.getElementById('tbl_nat');
        var upoz  = document.getElementById('upozorenja');
        if (!tbody) return;
        var nevaljani = [];
        document.getElementById('br_nat').innerHTML = natjecatelji.length;

        if (natjecatelji.length === 0) {
            tbody.innerHTML = '<tr class="empty-row"><td colspan="' + colCount + '">'
                + (hr ? 'Nema prijavljenih natjecatelja' : 'No competitors added yet') + '</td></tr>';
            if (upoz) upoz.style.display = 'none';
            return;
        }

        var html = '';
        for (var i = 0; i < natjecatelji.length; i++) {
            var n = natjecatelji[i];
            if (n.status_lijecnickog === 'ISTEKLA') nevaljani.push(n.ime + ' ' + n.prezime);

            var med = n.status_lijecnickog === 'VAŽEĆA'
                ? '<span class="bdg bdg-ok">✓ ' + formatirajDatum(n.rok_lijecnickog) + '</span>'
                : n.status_lijecnickog === 'ISTEKLA'
                ? '<span class="bdg bdg-exp">✗ ' + formatirajDatum(n.rok_lijecnickog) + '</span>'
                : '<span class="bdg bdg-unk">–</span>';

            html += '<tr>';
            html += '<td style="color:#94a3b8;font-size:0.78rem;">' + (i+1) + '</td>';
            html += '<td><strong>' + n.ime + ' ' + n.prezime + '</strong></td>';
            html += '<td>' + (n.spol === 'M' ? '♂ M' : '♀ F') + '</td>';
            if (tipPrijave === 'strani') {
                html += '<td>' + (n.datum_rodjenja || '–') + '</td>';
                html += '<td>' + (n.klub || '–') + '</td>';
                html += '<td>' + (n.drzava || '–') + '</td>';
            }
            html += '<td>' + n.stil + '</td>';
            html += '<td><span class="bdg-cat">' + n.kategorija + '</span></td>';
            html += '<td><code style="background:#f1f5f9;padding:1px 6px;border-radius:4px;font-size:0.78rem;">' + (n.licenca || '–') + '</code></td>';
            html += '<td>' + med + '</td>';
            html += '<td>'
                + '<button onclick="urediNatjecatelja(' + i + ')" class="btn btn-sm" style="background:#f1f5f9;color:#475569;margin-right:3px;"><i class="fas fa-pen"></i></button>'
                + '<button onclick="obrisiNatjecatelja(' + i + ')" class="btn btn-sm btn-d"><i class="fas fa-trash"></i></button>'
                + '</td>';
            html += '</tr>';
        }
        tbody.innerHTML = html;

        if (nevaljani.length > 0) {
            var warn = hr ? '<strong>UPOZORENJE – istekli liječnički: </strong>' : '<strong>WARNING – expired medical certificates: </strong>';
            document.getElementById('upoz_tekst').innerHTML = warn + nevaljani.join(', ');
            upoz.style.display = 'flex';
        } else {
            if (upoz) upoz.style.display = 'none';
        }
    }

    window.urediNatjecatelja = function(idx) {
        var n = natjecatelji[idx];
        document.getElementById('ime').value     = n.ime;
        document.getElementById('prezime').value = n.prezime;
        document.getElementById('spol').value    = n.spol;
        document.getElementById('stil').value    = n.stil;
        document.getElementById('licenca').value = n.licenca || '';
        if (tipPrijave === 'domaci') {
            document.getElementById('spol_prikaz').innerHTML = n.spol === 'M' ? '♂ Male' : '♀ Female';
        } else {
            if (document.getElementById('datum_rodjenja')) document.getElementById('datum_rodjenja').value = n.datum_rodjenja || '';
            if (document.getElementById('klub_strani'))    document.getElementById('klub_strani').value    = n.klub    || '';
            if (document.getElementById('drzava'))         document.getElementById('drzava').value         = n.drzava  || '';
        }
        prikaziKategorije(n.spol);
        document.getElementById('kategorija').value = n.kategorija;
        editIndex = idx;
        document.getElementById('ime').focus();
        document.getElementById('ime').scrollIntoView({behavior:'smooth', block:'center'});
    };

    window.obrisiNatjecatelja = function(idx) {
        var msg = hr ? 'Obrisati natjecatelja?' : 'Remove this competitor?';
        if (confirm(msg)) {
            natjecatelji.splice(idx, 1);
            if (editIndex === idx) editIndex = -1;
            prikaziTablicu();
        }
    };

    window.posaljiPrijavu = function() {
        if (natjecatelji.length === 0) {
            alert(hr ? 'Dodajte barem jednog natjecatelja!' : 'Please add at least one competitor!'); return;
        }
        for (var i = 0; i < natjecatelji.length; i++) {
            for (var j = i + 1; j < natjecatelji.length; j++) {
                if (natjecatelji[i].ime.toLowerCase() === natjecatelji[j].ime.toLowerCase() &&
                    natjecatelji[i].prezime.toLowerCase() === natjecatelji[j].prezime.toLowerCase() &&
                    natjecatelji[i].stil === natjecatelji[j].stil) {
                    alert((hr ? 'Duplikat: ' : 'Duplicate entry: ') + natjecatelji[i].ime + ' ' + natjecatelji[i].prezime); return;
                }
            }
        }
        var nevaljani = natjecatelji.filter(function(n) { return n.status_lijecnickog === 'ISTEKLA'; });
        if (nevaljani.length > 0) {
            var msg = hr ? 'Ima natjecatelja s isteklim liječničkim. Svejedno poslati?' : 'Some competitors have expired medical certificates. Send anyway?';
            if (!confirm(msg)) return;
        }
        prijavaAkcija('spremi_prijavu', {
            natjecatelji:         JSON.stringify(natjecatelji),
            nevaljani_lijecnicki: JSON.stringify(nevaljani)
        });
    };

    (function() {
        var orig = window.loadModule;
        if (typeof orig === 'function') {
            window.loadModule = function(file) {
                if (file !== 'prijava.php') {
                    var fd = new FormData(); fd.append('prijava_akcija', 'reset');
                    fetch('prijava.php', {method:'POST', body:fd, credentials:'same-origin'}).catch(function(){});
                }
                orig(file);
            };
        }
    })();

})();
</script>