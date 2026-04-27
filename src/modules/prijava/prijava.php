<?php
// prijava.php - SVI STILOVI, ODVOJENE KARTICE ZA DOMAĆE I STRANE
ini_set('display_errors', 1);
error_reporting(E_ALL);

// DEFINIRAJ SESSION PRIJE SVEGA
$sessionPath = __DIR__ . '/sessions';
if (!file_exists($sessionPath)) {
    mkdir($sessionPath, 0777, true);
}
session_save_path($sessionPath);
session_start();

// Uključi mail modul i bazu
require_once __DIR__ . '/src/system/mail.php';
$pdo = require_once __DIR__ . '/config/database.php';

// Auto-detekcija URL-a
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];
$script_dir = dirname($_SERVER['SCRIPT_NAME']);
$base_path = rtrim($script_dir, '/');

if ($base_path === '' || $base_path === '/') {
    $api_url = $protocol . $host . '/api/kalendar_public.php';
    $api_klubovi = 'https://manager.archery.hr/api/klubovi_public.php?view=public';
    $api_clanovi = 'https://manager.archery.hr/api/clanovi_aktivni_public.php';
} else {
    $api_url = $protocol . $host . $base_path . '/api/kalendar_public.php';
    $api_klubovi = 'https://manager.archery.hr/api/klubovi_public.php?view=public';
    $api_clanovi = 'https://manager.archery.hr/api/clanovi_aktivni_public.php';
}

// ===== ODREDI KORAK =====
if (!isset($_SESSION['korak'])) {
    $_SESSION['korak'] = 1;
}

// Obrada POST zahtjeva za promjenu koraka
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['akcija']) && $_POST['akcija'] === 'odaberi_natjecanje') {
        $_SESSION['natjecanje_id'] = (int)$_POST['natjecanje_id'];
        $_SESSION['korak'] = 2;
        header('Location: prijava.php');
        exit;
    }
    
    if (isset($_POST['akcija']) && $_POST['akcija'] === 'odaberi_klub_domaci') {
        $_SESSION['tip_prijave'] = 'domaci';
        $_SESSION['klub_id'] = (int)$_POST['klub_id'];
        $_SESSION['email'] = $_POST['email'];
        $_SESSION['jezik'] = 'hr';
        
        // Dohvati naziv kluba
        $response = file_get_contents($api_klubovi);
        $data = json_decode($response, true);
        if ($data['status'] === 'success') {
            foreach ($data['data'] as $klub) {
                if ($klub['id'] == $_SESSION['klub_id']) {
                    $_SESSION['klub_naziv'] = $klub['naziv'];
                    break;
                }
            }
        }
        
        $_SESSION['korak'] = 3;
        header('Location: prijava.php');
        exit;
    }
    
    if (isset($_POST['akcija']) && $_POST['akcija'] === 'odaberi_klub_strani') {
        $_SESSION['tip_prijave'] = 'strani';
        $_SESSION['email'] = $_POST['email'];
        $_SESSION['strani_ime'] = $_POST['first_name'] ?? '';
        $_SESSION['strani_prezime'] = $_POST['last_name'] ?? '';
        $_SESSION['strani_drzava'] = $_POST['country'] ?? '';
        $_SESSION['strani_klub'] = $_POST['club'] ?? '';
        $_SESSION['jezik'] = 'en';
        
        $_SESSION['korak'] = 3;
        header('Location: prijava.php');
        exit;
    }
}

$korak = $_SESSION['korak'] ?? 1;
$jezik = $_SESSION['jezik'] ?? 'hr';

// Dohvati natjecanja za Korak 1
if ($korak == 1) {
    $response = file_get_contents($api_url);
    $data = json_decode($response, true);
    
    $otvorena_natjecanja = [];
    if ($data['status'] === 'success') {
        foreach ($data['natjecanja'] as $godina => $natjecanja) {
            foreach ($natjecanja as $natjecanje) {
                if ($natjecanje['status'] === 'otvorene_prijave') {
                    $otvorena_natjecanja[] = $natjecanje;
                }
            }
        }
    }
}

// Dohvati podatke o odabranom natjecanju
if (isset($_SESSION['natjecanje_id'])) {
    $natjecanje_id = $_SESSION['natjecanje_id'];
    $response = file_get_contents($api_url);
    $data = json_decode($response, true);
    
    foreach ($data['natjecanja'] as $godina => $natjecanja) {
        foreach ($natjecanja as $natjecanje) {
            if ($natjecanje['id'] == $natjecanje_id) {
                $_SESSION['natjecanje_naziv'] = $natjecanje['naziv_turnira'];
                $_SESSION['natjecanje_datum'] = $natjecanje['datum_pocetka'];
                $_SESSION['natjecanje_mjesto'] = $natjecanje['mjesto'];
                break 2;
            }
        }
    }
}

// Dohvati klubove za Korak 2
if ($korak == 2) {
    $response = file_get_contents($api_klubovi);
    $data = json_decode($response, true);
    if ($data['status'] === 'success') {
        $klubovi = $data['data'];
    }
}

// Dohvati članove za Korak 3 (samo za domaće)
if ($korak == 3 && isset($_SESSION['tip_prijave']) && $_SESSION['tip_prijave'] === 'domaci' && isset($_SESSION['klub_id']) && $_SESSION['klub_id'] > 0) {
    $response = file_get_contents($api_clanovi);
    $data = json_decode($response, true);
    
    if ($data['status'] === 'success' && isset($data['data'])) {
        $clanovi_kluba = [];
        foreach ($data['data'] as $clan) {
            if ($clan['klub_id'] == $_SESSION['klub_id']) {
                $clanovi_kluba[] = $clan;
            }
        }
    }
}

// Helper funkcije
function provjeriDuplikat($natjecatelji, $ime, $prezime, $stil) {
    foreach ($natjecatelji as $index => $n) {
        if (strtolower(trim($n['ime'])) === strtolower(trim($ime)) && 
            strtolower(trim($n['prezime'])) === strtolower(trim($prezime)) && 
            $n['stil'] === $stil) {
            return $index;
        }
    }
    return -1;
}

function formatirajDatum($datum) {
    if (!$datum || $datum === '0000-00-00') return 'Nepoznato';
    return date('d.m.Y', strtotime($datum));
}

function statusLijecnickog($rok) {
    if (!$rok || $rok === '0000-00-00') return 'NEPOZNATO';
    
    $danas = new DateTime();
    $danas->setTime(0,0,0);
    $rokDate = new DateTime($rok);
    
    if ($rokDate < $danas) {
        return 'ISTEKLA';
    } else {
        return 'VAŽEĆA';
    }
}

// Obrada POST zahtjeva za slanje prijave
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['akcija']) && $_POST['akcija'] === 'spremi_prijavu') {
    $natjecatelji = json_decode($_POST['natjecatelji'], true);
    $nevaljani = json_decode($_POST['nevaljani_lijecnicki'], true);
    $natjecanje_id = $_SESSION['natjecanje_id'];
    $tip_prijave = $_SESSION['tip_prijave'];
    $klub_id = $_SESSION['klub_id'] ?? 0;
    $klub_naziv = $_SESSION['klub_naziv'] ?? ($_SESSION['strani_klub'] ?? null);
    $email = $_SESSION['email'] ?? '';
    
    // Spajanje na bazu za podatke o natjecanju
    $stmt = $pdo->prepare("SELECT naziv_turnira, organizator, organizator_email FROM natjecanja WHERE id = ?");
    $stmt->execute([$natjecanje_id]);
    $natjecanje_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // ===== 1. PROVJERA DUPLIKATA U BAZI =====
    $ima_duplikata = false;
    $duplikati_lista = [];
    
    foreach ($natjecatelji as $n) {
        $stmt_check = $pdo->prepare("
            SELECT id FROM prijave_natjecanja 
            WHERE natjecanje_id = ? 
            AND klub_id = ?
            AND podaci_natjecatelja LIKE ?
        ");
        
        $search_pattern = '%"' . addslashes($n['ime']) . '%' . addslashes($n['prezime']) . '%' . addslashes($n['stil']) . '%';
        $stmt_check->execute([$natjecanje_id, $klub_id, $search_pattern]);
        $postoji = $stmt_check->fetch();
        
        if ($postoji) {
            $ima_duplikata = true;
            $duplikati_lista[] = $n['ime'] . ' ' . $n['prezime'] . ' (' . $n['stil'] . ')';
        }
    }
    
    if ($ima_duplikata) {
        $_SESSION['error'] = $jezik === 'hr' 
            ? 'Već postoji prijava za: ' . implode(', ', $duplikati_lista)
            : 'Registration already exists for: ' . implode(', ', $duplikati_lista);
        header('Location: prijava.php');
        exit;
    }
    
    // ===== 2. SPREMANJE U BAZU =====
    try {
        $ime_prijavitelja = null;
        $drzava_prijavitelja = null;
        
        if ($tip_prijave === 'strani') {
            $ime_prijavitelja = ($_SESSION['strani_ime'] ?? '') . ' ' . ($_SESSION['strani_prezime'] ?? '');
            $drzava_prijavitelja = $_SESSION['strani_drzava'] ?? null;
        }
        
        foreach ($natjecatelji as &$n) {
            if (!isset($n['rok_lijecnickog'])) $n['rok_lijecnickog'] = '';
            if (!isset($n['status_lijecnickog'])) {
                $n['status_lijecnickog'] = statusLijecnickog($n['rok_lijecnickog']);
            }
            
            if ($tip_prijave === 'domaci' && $klub_naziv) {
                $n['klub_naziv'] = $klub_naziv;
                $n['klub_id'] = $klub_id;
            }
            
            if ($tip_prijave === 'strani') {
                if (!isset($n['datum_rodjenja'])) $n['datum_rodjenja'] = '';
                if (!isset($n['klub'])) $n['klub'] = $klub_naziv;
                if (!isset($n['drzava'])) $n['drzava'] = $drzava_prijavitelja;
            }
        }
        
        $stmt_insert = $pdo->prepare("
            INSERT INTO prijave_natjecanja 
            (datum_prijave, natjecanje_id, natjecanje_naziv, tip_prijave, klub_id, klub_naziv, 
             email_prijavitelja, ime_prijavitelja, drzava_prijavitelja, podaci_natjecatelja, nevaljani_lijecnicki, status) 
            VALUES 
            (NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'primljena')
        ");
        
        $stmt_insert->execute([
            $natjecanje_id,
            $_SESSION['natjecanje_naziv'],
            $tip_prijave,
            $klub_id,
            $klub_naziv,
            $email,
            $ime_prijavitelja,
            $drzava_prijavitelja,
            json_encode($natjecatelji, JSON_UNESCAPED_UNICODE),
            json_encode($nevaljani, JSON_UNESCAPED_UNICODE)
        ]);
        
        $prijava_id = $pdo->lastInsertId();
        
        // ===== 3. EMAIL ORGANIZATORU =====
        if ($natjecanje_info && !empty($natjecanje_info['organizator_email'])) {
            $to = $natjecanje_info['organizator_email'];
            $subject = "NEW REGISTRATION: " . $_SESSION['natjecanje_naziv'];
            
            $message = "NEW COMPETITION REGISTRATION\n";
            $message .= "========================================\n\n";
            $message .= "Competition: " . $_SESSION['natjecanje_naziv'] . "\n";
            $message .= "Organizer: " . $natjecanje_info['organizator'] . "\n";
            $message .= "Club: " . ($klub_naziv ?? 'Unknown') . " (ID: " . $klub_id . ")\n";
            $message .= "Contact email: " . $email . "\n";
            $message .= "Total competitors: " . count($natjecatelji) . "\n\n";
            
            $message .= "COMPETITOR LIST:\n";
            $message .= "----------------------------------------\n\n";
            
            foreach ($natjecatelji as $index => $n) {
                $status = $n['status_lijecnickog'];
                $date = formatirajDatum($n['rok_lijecnickog']);
                $gender = $n['spol'] === 'M' ? 'Male' : 'Female';
                $country = $n['drzava'] ?? '';
                $club_person = $n['klub'] ?? $n['klub_naziv'] ?? $klub_naziv;
                $birth_date = $n['datum_rodjenja'] ?? '';
                
                $message .= ($index + 1) . ". " . $n['ime'] . " " . $n['prezime'] . " (" . $gender . ")\n";
                if ($birth_date) $message .= "   Date of birth: " . $birth_date . "\n";
                $message .= "   Style: " . $n['stil'] . " | Category: " . $n['kategorija'] . "\n";
                if ($club_person) $message .= "   Club: " . $club_person . "\n";
                if ($country) $message .= "   Country: " . $country . "\n";
                $message .= "   License: " . ($n['licenca'] ?: 'None') . "\n";
                $message .= "   MEDICAL CERTIFICATE: " . $status;
                if ($date !== 'Nepoznato') {
                    $message .= " (valid until " . $date . ")";
                }
                $message .= "\n\n";
            }
            
            if (!empty($nevaljani)) {
                $message .= "⚠️ PROBLEMATIC (" . count($nevaljani) . "):\n";
                foreach ($nevaljani as $n) {
                    $message .= "  - " . $n['ime'] . " " . $n['prezime'] . " (EXPIRED: " . formatirajDatum($n['rok_lijecnickog']) . ")\n";
                }
                $message .= "\n";
            }
            
            hss_send_mail($to, $subject, $message);
        }
        
        // ===== 4. POTVRDA PRIJAVITELJU =====
        if (!empty($email)) {
            $to_prijavitelj = $email;
            $subject_prijavitelj = $jezik === 'hr' 
                ? "Potvrda prijave: " . $_SESSION['natjecanje_naziv']
                : "Registration confirmation: " . $_SESSION['natjecanje_naziv'];
            
            $message_prijavitelj = $jezik === 'hr'
                ? "VAŠA PRIJAVA JE ZAPRIMLJENA\n"
                : "YOUR REGISTRATION HAS BEEN RECEIVED\n";
            $message_prijavitelj .= "========================================\n\n";
            $message_prijavitelj .= ($jezik === 'hr' ? "Natjecanje: " : "Competition: ") . $_SESSION['natjecanje_naziv'] . "\n";
            $message_prijavitelj .= ($jezik === 'hr' ? "Klub: " : "Club: ") . ($klub_naziv ?? 'Unknown') . "\n";
            $message_prijavitelj .= ($jezik === 'hr' ? "Broj prijavljenih: " : "Number of competitors: ") . count($natjecatelji) . "\n\n";
            
            $message_prijavitelj .= $jezik === 'hr' ? "PRIJAVLJENI:\n" : "REGISTERED:\n";
            $message_prijavitelj .= "----------------------------------------\n\n";
            
            foreach ($natjecatelji as $index => $n) {
                $status = $n['status_lijecnickog'];
                $gender = $n['spol'] === 'M' ? 'M' : 'F';
                $country = $n['drzava'] ?? '';
                $club_person = $n['klub'] ?? $n['klub_naziv'] ?? $klub_naziv;
                $birth_date = $n['datum_rodjenja'] ?? '';
                
                $message_prijavitelj .= ($index + 1) . ". " . $n['ime'] . " " . $n['prezime'] . " (" . $gender . ")\n";
                if ($birth_date) $message_prijavitelj .= "   " . ($jezik === 'hr' ? "Datum rođenja: " : "Date of birth: ") . $birth_date . "\n";
                $message_prijavitelj .= "   " . ($jezik === 'hr' ? "Stil: " : "Style: ") . $n['stil'] . " | " . ($jezik === 'hr' ? "Kategorija: " : "Category: ") . $n['kategorija'] . "\n";
                if ($club_person) $message_prijavitelj .= "   " . ($jezik === 'hr' ? "Klub: " : "Club: ") . $club_person . "\n";
                if ($country) $message_prijavitelj .= "   " . ($jezik === 'hr' ? "Država: " : "Country: ") . $country . "\n";
                $message_prijavitelj .= "   " . ($jezik === 'hr' ? "Licenca: " : "License: ") . ($n['licenca'] ?: 'None') . "\n";
                $message_prijavitelj .= "   " . ($jezik === 'hr' ? "LIJEČNIČKI: " : "MEDICAL: ") . $status;
                if ($status === 'ISTEKLA') {
                    $message_prijavitelj .= " ⚠️";
                }
                $message_prijavitelj .= "\n\n";
            }
            
            if (!empty($nevaljani)) {
                $message_prijavitelj .= $jezik === 'hr' 
                    ? "⚠️ Organizator je obaviješten o problemima.\n\n"
                    : "⚠️ Organizer has been notified about issues.\n\n";
            }
            
            hss_send_mail($to_prijavitelj, $subject_prijavitelj, $message_prijavitelj);
        }
        
        // Očisti SESSION nakon uspješnog slanja
        $_SESSION['korak'] = 4;
        $_SESSION['poruka'] = $jezik === 'hr' 
            ? 'Prijava uspješno poslana!' 
            : 'Registration successfully sent!';
        header('Location: prijava.php');
        exit;
        
    } catch (Exception $e) {
        error_log("Greška pri spremanju u bazu: " . $e->getMessage());
        $_SESSION['error'] = $jezik === 'hr'
            ? 'Došlo je do greške pri spremanju prijave.'
            : 'An error occurred while saving the registration.';
        header('Location: prijava.php');
        exit;
    }
}

// Reset (za novu prijavu)
if (isset($_GET['reset'])) {
    session_destroy();
    header('Location: prijava.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="<?php echo $jezik; ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo $jezik === 'hr' ? 'Prijave na natjecanja' : 'Competition Registrations'; ?></title>
    <style>
        .tab-container {
            margin: 20px 0;
        }
        .tabs {
            display: flex;
            gap: 10px;
            border-bottom: 2px solid #002B5C;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .tab {
            padding: 10px 20px;
            background: #f0f0f0;
            border: none;
            cursor: pointer;
            font-size: 16px;
            border-radius: 5px 5px 0 0;
        }
        .tab.active {
            background: #002B5C;
            color: white;
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #002B5C;
        }
        .form-group input, .form-group select {
            width: 300px;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-primary {
            background: #002B5C;
            color: white;
        }
        .btn-primary:hover {
            background: #ffd700;
            color: #002B5C;
        }
        .btn-success {
            background: #28a745;
            color: white;
        }
        .competitor-form {
            border: 1px solid #ccc;
            padding: 20px;
            margin: 20px 0;
            border-radius: 5px;
            background: #f9f9f9;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th {
            background: #002B5C;
            color: white;
            padding: 10px;
            text-align: left;
        }
        td {
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
        .warning {
            background: #fff3cd;
            color: #856404;
            padding: 10px;
            border-left: 4px solid #ffc107;
            margin: 10px 0;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-left: 4px solid #dc3545;
            margin: 10px 0;
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-left: 4px solid #28a745;
            margin: 10px 0;
        }
        .info-box {
            background: #e7f3ff;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
        }
    </style>
</head>
<body>

<?php if ($korak == 1): ?>
    <h1><?php echo $jezik === 'hr' ? 'Otvorene prijave' : 'Open Registrations'; ?></h1>
    
    <?php if (isset($_SESSION['poruka'])): ?>
        <div class="success"><?php echo $_SESSION['poruka']; unset($_SESSION['poruka']); ?></div>
    <?php endif; ?>
    
    <?php if (empty($otvorena_natjecanja)): ?>
        <p><?php echo $jezik === 'hr' ? 'Trenutno nema otvorenih prijava.' : 'No open registrations at the moment.'; ?></p>
    <?php else: ?>
        <form method="post">
            <input type="hidden" name="akcija" value="odaberi_natjecanje">
            <?php foreach ($otvorena_natjecanja as $natjecanje): ?>
                <div style="border:1px solid #ccc; padding:15px; margin:10px 0; border-radius:5px;">
                    <h3><?php echo htmlspecialchars($natjecanje['naziv_turnira']); ?></h3>
                    <p>
                        <?php echo $jezik === 'hr' ? 'Datum:' : 'Date:'; ?> 
                        <?php echo date('d.m.Y', strtotime($natjecanje['datum_pocetka'])); ?><br>
                        <?php echo $jezik === 'hr' ? 'Mjesto:' : 'Location:'; ?> 
                        <?php echo htmlspecialchars($natjecanje['mjesto']); ?>
                    </p>
                    <button type="submit" name="natjecanje_id" value="<?php echo $natjecanje['id']; ?>" class="btn btn-primary">
                        <?php echo $jezik === 'hr' ? 'Odaberi' : 'Select'; ?>
                    </button>
                </div>
            <?php endforeach; ?>
        </form>
    <?php endif; ?>

<?php elseif ($korak == 2): ?>
    <h1><?php echo $jezik === 'hr' ? 'Odabir načina prijave' : 'Select Registration Type'; ?></h1>
    
    <p><strong><?php echo $jezik === 'hr' ? 'Natjecanje:' : 'Competition:'; ?></strong> 
       <?php echo htmlspecialchars($_SESSION['natjecanje_naziv'] ?? ''); ?></p>
    
    <div class="tab-container">
        <div class="tabs">
            <button class="tab active" onclick="otvoriTab('domaci')">
                🇭🇷 <?php echo $jezik === 'hr' ? 'Domaći klub' : 'Domestic Club'; ?>
            </button>
            <button class="tab" onclick="otvoriTab('strani')">
                🌍 <?php echo $jezik === 'hr' ? 'Strani prijavitelj' : 'Foreign Applicant'; ?>
            </button>
        </div>

        <!-- DOMAĆI TAB -->
        <div id="tab-domaci" class="tab-content active">
            <form method="post">
                <input type="hidden" name="akcija" value="odaberi_klub_domaci">
                
                <div class="form-group">
                    <label><?php echo $jezik === 'hr' ? 'Odaberi klub:' : 'Select club:'; ?></label>
                    <select name="klub_id" required>
                        <option value="">-- <?php echo $jezik === 'hr' ? 'Odaberi klub' : 'Select club'; ?> --</option>
                        <?php if (isset($klubovi)): ?>
                            <?php foreach ($klubovi as $klub): ?>
                                <option value="<?php echo $klub['id']; ?>">
                                    <?php echo htmlspecialchars($klub['naziv']); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><?php echo $jezik === 'hr' ? 'Email za potvrdu:' : 'Confirmation email:'; ?></label>
                    <input type="email" name="email" required>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <?php echo $jezik === 'hr' ? 'Nastavi' : 'Continue'; ?>
                </button>
                <a href="?reset=1" style="margin-left:10px;"><?php echo $jezik === 'hr' ? 'Odustani' : 'Cancel'; ?></a>
            </form>
        </div>

        <!-- STRANI TAB (ENGLESKI) -->
        <div id="tab-strani" class="tab-content">
            <form method="post">
                <input type="hidden" name="akcija" value="odaberi_klub_strani">
                
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" required>
                </div>
                
                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" required>
                </div>
                
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label>Country *</label>
                    <input type="text" name="country" required placeholder="e.g. Slovenia, Italy, Austria...">
                </div>
                
                <div class="form-group">
                    <label>Club / Organization</label>
                    <input type="text" name="club" placeholder="Your club name">
                </div>
                
                <button type="submit" class="btn btn-primary">Continue</button>
                <a href="?reset=1" style="margin-left:10px;">Cancel</a>
            </form>
        </div>
    </div>
    
    <script>
    function otvoriTab(tab) {
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        
        if (tab === 'domaci') {
            document.querySelectorAll('.tab')[0].classList.add('active');
            document.getElementById('tab-domaci').classList.add('active');
        } else {
            document.querySelectorAll('.tab')[1].classList.add('active');
            document.getElementById('tab-strani').classList.add('active');
        }
    }
    </script>

<?php elseif ($korak == 3): ?>
    <h1><?php echo $_SESSION['tip_prijave'] === 'domaci' ? 'Unos natjecatelja' : 'Enter Competitors'; ?></h1>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    
    <div class="info-box">
        <p><strong><?php echo $jezik === 'hr' ? 'Natjecanje:' : 'Competition:'; ?></strong> 
           <?php echo htmlspecialchars($_SESSION['natjecanje_naziv'] ?? ''); ?></p>
        
        <?php if ($_SESSION['tip_prijave'] === 'domaci'): ?>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['email'] ?? ''); ?></p>
            <p><strong><?php echo $jezik === 'hr' ? 'Klub:' : 'Club:'; ?></strong> 
               <?php echo htmlspecialchars($_SESSION['klub_naziv'] ?? 'Unknown'); ?> (ID: <?php echo $_SESSION['klub_id']; ?>)</p>
        <?php else: ?>
            <p><strong>Applicant:</strong> <?php echo htmlspecialchars($_SESSION['strani_ime'] ?? '' . ' ' . $_SESSION['strani_prezime'] ?? ''); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['email'] ?? ''); ?></p>
            <p><strong>Country:</strong> <?php echo htmlspecialchars($_SESSION['strani_drzava'] ?? ''); ?></p>
            <p><strong>Club:</strong> <?php echo htmlspecialchars($_SESSION['strani_klub'] ?? ''); ?></p>
        <?php endif; ?>
    </div>
    
    <div class="competitor-form">
        <h3><?php echo $_SESSION['tip_prijave'] === 'domaci' ? 'Dodaj natjecatelja' : 'Add Competitor'; ?></h3>
        
        <?php if ($_SESSION['tip_prijave'] === 'domaci' && !empty($clanovi_kluba)): ?>
        <div class="form-group">
            <label><?php echo $jezik === 'hr' ? 'Brzi odabir iz API-ja:' : 'Quick select from API:'; ?></label>
            <select id="brzi_odabir" onchange="popuniFormu()" style="width:400px;">
                <option value="">-- <?php echo $jezik === 'hr' ? 'Odaberi člana' : 'Select member'; ?> --</option>
                <?php foreach ($clanovi_kluba as $clan): ?>
                    <?php 
                        $rok = isset($clan['rok_lijecnickog']) ? $clan['rok_lijecnickog'] : '';
                        $status = statusLijecnickog($rok);
                        $oznaka = $status === 'ISTEKLA' ? ' ⚠️' : '';
                        $spol_ikona = $clan['spol'] === 'M' ? '♂' : '♀';
                    ?>
                    <option value="<?php echo $clan['id']; ?>"
                        data-ime="<?php echo htmlspecialchars($clan['ime']); ?>"
                        data-prezime="<?php echo htmlspecialchars($clan['prezime']); ?>"
                        data-licenca="<?php echo htmlspecialchars($clan['broj_licence']); ?>"
                        data-rok="<?php echo $rok; ?>"
                        data-spol="<?php echo $clan['spol']; ?>">
                        <?php echo $spol_ikona . ' ' . $clan['ime'] . ' ' . $clan['prezime']; ?> 
                        (lic: <?php echo $clan['broj_licence']; ?>) 
                        - <?php echo $jezik === 'hr' ? 'LIJEČNIČKI' : 'MEDICAL'; ?>: <?php echo $status . $oznaka; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        
        <div class="form-group">
            <label><?php echo $jezik === 'hr' ? 'Ime' : 'First Name'; ?> *</label>
            <input type="text" id="ime">
        </div>
        
        <div class="form-group">
            <label><?php echo $jezik === 'hr' ? 'Prezime' : 'Last Name'; ?> *</label>
            <input type="text" id="prezime">
        </div>
        
        <?php if ($_SESSION['tip_prijave'] === 'domaci'): ?>
            <div class="form-group">
                <label><?php echo $jezik === 'hr' ? 'Spol' : 'Gender'; ?></label>
                <span id="spol_prikaz">-</span>
                <input type="hidden" id="spol" value="">
            </div>
        <?php else: ?>
            <div class="form-group">
                <label>Gender *</label>
                <select id="spol" onchange="prikaziKategorije(this.value)">
                    <option value="">-- Select gender --</option>
                    <option value="M">Male</option>
                    <option value="Ž">Female</option>
                </select>
            </div>
        <?php endif; ?>
        
        <?php if ($_SESSION['tip_prijave'] === 'strani'): ?>
        <div class="form-group">
            <label>Date of Birth *</label>
            <input type="date" id="datum_rodjenja">
        </div>
        <?php endif; ?>
        
        <div class="form-group">
            <label><?php echo $jezik === 'hr' ? 'Stil' : 'Style'; ?> *</label>
            <select id="stil">
                <option value="">-- <?php echo $jezik === 'hr' ? 'Odaberi stil' : 'Select style'; ?> --</option>
                <option value="RECURVE">RECURVE</option>
                <option value="COMPOUND">COMPOUND</option>
                <option value="BAREBOW">BAREBOW</option>
                <option value="LONGBOW">LONGBOW</option>
                <option value="TRADITIONAL">TRADITIONAL</option>
                <option value="HUNTER">HUNTER</option>
            </select>
        </div>
        
        <div class="form-group">
            <label><?php echo $jezik === 'hr' ? 'Kategorija' : 'Category'; ?> *</label>
            <select id="kategorija">
                <option value="">-- <?php echo $jezik === 'hr' ? 'Odaberi kategoriju' : 'Select category'; ?> --</option>
            </select>
        </div>
        
        <?php if ($_SESSION['tip_prijave'] === 'strani'): ?>
        <div class="form-group">
            <label>Club</label>
            <input type="text" id="klub_strani" value="<?php echo htmlspecialchars($_SESSION['strani_klub'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>Country *</label>
            <input type="text" id="drzava" value="<?php echo htmlspecialchars($_SESSION['strani_drzava'] ?? ''); ?>" required>
        </div>
        <?php endif; ?>
        
        <div class="form-group">
            <label><?php echo $jezik === 'hr' ? 'Licenca' : 'License'; ?> <?php echo $_SESSION['tip_prijave'] === 'domaci' ? '*' : ''; ?></label>
            <input type="text" id="licenca">
        </div>
        
        <button onclick="dodajNatjecatelja()" class="btn btn-primary">
            ➕ <?php echo $jezik === 'hr' ? 'Dodaj natjecatelja' : 'Add competitor'; ?>
        </button>
    </div>
    
    <h3><?php echo $jezik === 'hr' ? 'Prijavljeni natjecatelji' : 'Registered competitors'; ?> (<span id="broj_natjecatelja">0</span>)</h3>
    
    <div id="upozorenja" class="warning" style="display:none;"></div>
    
    <table>
        <thead>
            <tr>
                <th><?php echo $jezik === 'hr' ? 'Ime' : 'First name'; ?></th>
                <th><?php echo $jezik === 'hr' ? 'Prezime' : 'Last name'; ?></th>
                <th><?php echo $jezik === 'hr' ? 'Spol' : 'Gender'; ?></th>
                <?php if ($_SESSION['tip_prijave'] === 'strani'): ?>
                <th><?php echo $jezik === 'hr' ? 'Datum rođ.' : 'Birth date'; ?></th>
                <th><?php echo $jezik === 'hr' ? 'Klub' : 'Club'; ?></th>
                <th><?php echo $jezik === 'hr' ? 'Država' : 'Country'; ?></th>
                <?php endif; ?>
                <th><?php echo $jezik === 'hr' ? 'Stil' : 'Style'; ?></th>
                <th><?php echo $jezik === 'hr' ? 'Kategorija' : 'Category'; ?></th>
                <th><?php echo $jezik === 'hr' ? 'Licenca' : 'License'; ?></th>
                <th><?php echo $jezik === 'hr' ? 'Liječnički' : 'Medical'; ?></th>
                <th><?php echo $jezik === 'hr' ? 'Akcija' : 'Action'; ?></th>
            </tr>
        </thead>
        <tbody id="tablica_natjecatelja">
            <tr><td colspan="<?php echo $_SESSION['tip_prijave'] === 'strani' ? 11 : 8; ?>"><?php echo $jezik === 'hr' ? 'Nema prijavljenih' : 'No competitors'; ?></td></tr>
        </tbody>
    </table>
    
    <p style="margin-top:20px;">
        <a href="?reset=1" style="padding:8px 15px; background:#ffc107; color:#333; text-decoration:none; border-radius:4px;">
            ← <?php echo $jezik === 'hr' ? 'Odustani' : 'Cancel'; ?>
        </a>
        <button onclick="posaljiPrijavu()" style="padding:8px 15px; background:#28a745; color:white; border:none; border-radius:4px; margin-left:10px;">
            📨 <?php echo $jezik === 'hr' ? 'Pošalji prijavu' : 'Send registration'; ?>
        </button>
    </p>
    
    <script>
    var natjecatelji = [];
    var editIndex = -1;
    var tipPrijave = '<?php echo $_SESSION['tip_prijave']; ?>';
    var jezik = '<?php echo $jezik; ?>';
    var klubNaziv = '<?php echo addslashes($_SESSION['klub_naziv'] ?? $_SESSION['strani_klub'] ?? ""); ?>';
    var klubId = '<?php echo $_SESSION['klub_id'] ?? 0; ?>';
    
    var kategorije = {
        'M': ['U11M', 'U13M', 'U15M', 'U18M', 'U21M', 'SENIORI', 'U50M'],
        'Ž': ['U11W', 'U13W', 'U15W', 'U18W', 'U21W', 'SENIORKE', 'U50W']
    };
    
    function popuniFormu() {
        if (tipPrijave !== 'domaci') return;
        var select = document.getElementById('brzi_odabir');
        var option = select.options[select.selectedIndex];
        if (!option.value) return;
        
        document.getElementById('ime').value = option.dataset.ime || '';
        document.getElementById('prezime').value = option.dataset.prezime || '';
        document.getElementById('licenca').value = option.dataset.licenca || '';
        
        if (option.dataset.spol) {
            var spol = option.dataset.spol;
            document.getElementById('spol').value = spol;
            document.getElementById('spol_prikaz').innerHTML = spol === 'M' ? 'M (Male)' : 'F (Female)';
            prikaziKategorije(spol);
        }
    }
    
    function prikaziKategorije(spol) {
        var select = document.getElementById('kategorija');
        select.innerHTML = '<option value="">-- ' + (jezik === 'hr' ? 'Odaberi kategoriju' : 'Select category') + ' --</option>';
        if (spol && kategorije[spol]) {
            kategorije[spol].forEach(kat => {
                var option = document.createElement('option');
                option.value = kat;
                option.text = kat;
                select.appendChild(option);
            });
        }
    }
    
    function statusLijecnickog(rok) {
        if (!rok || rok === '0000-00-00') return 'NEPOZNATO';
        return new Date(rok) < new Date() ? 'ISTEKLA' : 'VAŽEĆA';
    }
    
    function formatirajDatum(rok) {
        if (!rok || rok === '0000-00-00') return 'Nepoznato';
        var d = new Date(rok);
        return d.getDate().toString().padStart(2,'0') + '.' + 
               (d.getMonth()+1).toString().padStart(2,'0') + '.' + 
               d.getFullYear() + '.';
    }
    
    function provjeriDuplikat(ime, prezime, stil) {
        for (var i = 0; i < natjecatelji.length; i++) {
            var n = natjecatelji[i];
            if (n.ime.toLowerCase().trim() === ime.toLowerCase().trim() && 
                n.prezime.toLowerCase().trim() === prezime.toLowerCase().trim() && 
                n.stil === stil) return i;
        }
        return -1;
    }
    
    function dodajNatjecatelja() {
        var ime = document.getElementById('ime').value.trim();
        var prezime = document.getElementById('prezime').value.trim();
        var spol = document.getElementById('spol').value;
        var stil = document.getElementById('stil').value;
        var kategorija = document.getElementById('kategorija').value;
        var licenca = document.getElementById('licenca').value.trim();
        
        if (!ime || !prezime || !spol || !stil || !kategorija) {
            alert(jezik === 'hr' ? 'Sva polja su obavezna!' : 'All fields are required!');
            return;
        }
        
        var duplikatIndex = provjeriDuplikat(ime, prezime, stil);
        if (duplikatIndex !== -1 && duplikatIndex !== editIndex) {
            alert('❌ ' + ime + ' ' + prezime + ' ' + (jezik === 'hr' ? 'već prijavljen u stilu' : 'already registered in style') + ' ' + stil);
            return;
        }
        
        <?php if ($_SESSION['tip_prijave'] === 'domaci'): ?>
        if (!licenca) {
            alert(jezik === 'hr' ? 'Broj licence je obavezan!' : 'License number is required!');
            return;
        }
        <?php endif; ?>
        
        var novi = {
            ime: ime, prezime: prezime, spol: spol,
            stil: stil, kategorija: kategorija, licenca: licenca
        };
        
        if (tipPrijave === 'domaci') {
            var option = document.getElementById('brzi_odabir')?.selectedOptions[0];
            novi.rok_lijecnickog = option?.dataset?.rok || '';
            novi.status_lijecnickog = statusLijecnickog(novi.rok_lijecnickog);
            novi.klub_naziv = klubNaziv;
            novi.klub_id = klubId;
        } else {
            var datum = document.getElementById('datum_rodjenja').value;
            var klub = document.getElementById('klub_strani').value.trim();
            var drzava = document.getElementById('drzava').value.trim();
            
            if (!datum || !drzava) {
                alert(jezik === 'hr' ? 'Datum rođenja i država su obavezni!' : 'Date of birth and country are required!');
                return;
            }
            
            novi.datum_rodjenja = datum;
            novi.klub = klub;
            novi.drzava = drzava;
            novi.status_lijecnickog = 'NEPOZNATO';
        }
        
        if (editIndex === -1) {
            natjecatelji.push(novi);
        } else {
            natjecatelji[editIndex] = novi;
            editIndex = -1;
        }
        
        document.getElementById('ime').value = '';
        document.getElementById('prezime').value = '';
        document.getElementById('licenca').value = '';
        document.getElementById('stil').value = '';
        
        if (tipPrijave === 'domaci') {
            document.getElementById('spol').value = '';
            document.getElementById('spol_prikaz').innerHTML = '-';
            document.getElementById('brzi_odabir').value = '';
        } else {
            document.getElementById('spol').value = '';
            document.getElementById('datum_rodjenja').value = '';
        }
        
        document.getElementById('kategorija').innerHTML = '<option value="">-- ' + (jezik === 'hr' ? 'Odaberi kategoriju' : 'Select category') + ' --</option>';
        
        prikaziTablicu();
    }
    
    function prikaziTablicu() {
        var tbody = document.getElementById('tablica_natjecatelja');
        var brojSpan = document.getElementById('broj_natjecatelja');
        var upozorenja = document.getElementById('upozorenja');
        var nevaljani = [];
        
        brojSpan.innerHTML = natjecatelji.length;
        
        if (natjecatelji.length === 0) {
            tbody.innerHTML = '<tr><td colspan="' + (tipPrijave === 'strani' ? 11 : 8) + '">' + 
                (jezik === 'hr' ? 'Nema prijavljenih' : 'No competitors') + '</td></tr>';
            upozorenja.style.display = 'none';
            return;
        }
        
        var html = '';
        for (var i = 0; i < natjecatelji.length; i++) {
            var n = natjecatelji[i];
            var datum = formatirajDatum(n.rok_lijecnickog);
            var spol_ikona = n.spol === 'M' ? '♂' : '♀';
            
            if (n.status_lijecnickog === 'ISTEKLA') {
                nevaljani.push(n.ime + ' ' + n.prezime + ' (' + n.stil + ')');
            }
            
            html += '<tr>';
            html += '<td>' + n.ime + '</td><td>' + n.prezime + '</td><td>' + spol_ikona + ' ' + n.spol + '</td>';
            
            if (tipPrijave === 'strani') {
                html += '<td>' + (n.datum_rodjenja || '-') + '</td>';
                html += '<td>' + (n.klub || '-') + '</td>';
                html += '<td>' + (n.drzava || '-') + '</td>';
            }
            
            html += '<td>' + n.stil + '</td><td>' + n.kategorija + '</td><td>' + (n.licenca || '-') + '</td>';
            html += '<td>' + n.status_lijecnickog + ' ' + (datum !== 'Nepoznato' ? '(' + datum + ')' : '') + '</td>';
            html += '<td><button onclick="urediNatjecatelja(' + i + ')">✏️</button> <button onclick="obrisiNatjecatelja(' + i + ')">🗑️</button></td>';
            html += '</tr>';
        }
        tbody.innerHTML = html;
        
        if (nevaljani.length > 0) {
            upozorenja.innerHTML = '<strong>⚠️ ' + (jezik === 'hr' ? 'UPOZORENJE:' : 'WARNING:') + '</strong> ' + nevaljani.join('<br>');
            upozorenja.style.display = 'block';
        } else {
            upozorenja.style.display = 'none';
        }
    }
    
    function urediNatjecatelja(index) {
        var n = natjecatelji[index];
        document.getElementById('ime').value = n.ime;
        document.getElementById('prezime').value = n.prezime;
        document.getElementById('spol').value = n.spol;
        document.getElementById('stil').value = n.stil;
        document.getElementById('licenca').value = n.licenca || '';
        
        if (tipPrijave === 'domaci') {
            document.getElementById('spol_prikaz').innerHTML = n.spol === 'M' ? 'M (Male)' : 'F (Female)';
        } else {
            document.getElementById('datum_rodjenja').value = n.datum_rodjenja || '';
            document.getElementById('klub_strani').value = n.klub || '';
            document.getElementById('drzava').value = n.drzava || '';
        }
        
        prikaziKategorije(n.spol);
        document.getElementById('kategorija').value = n.kategorija;
        editIndex = index;
    }
    
    function obrisiNatjecatelja(index) {
        if (confirm(jezik === 'hr' ? 'Sigurno?' : 'Are you sure?')) {
            natjecatelji.splice(index, 1);
            prikaziTablicu();
        }
    }
    
    function posaljiPrijavu() {
        if (natjecatelji.length === 0) {
            alert(jezik === 'hr' ? 'Dodajte barem jednog natjecatelja!' : 'Add at least one competitor!');
            return;
        }
        
        for (var i = 0; i < natjecatelji.length; i++) {
            for (var j = i + 1; j < natjecatelji.length; j++) {
                if (natjecatelji[i].ime.toLowerCase() === natjecatelji[j].ime.toLowerCase() &&
                    natjecatelji[i].prezime.toLowerCase() === natjecatelji[j].prezime.toLowerCase() &&
                    natjecatelji[i].stil === natjecatelji[j].stil) {
                    alert(jezik === 'hr' ? 'Duplikat: ' : 'Duplicate: ' + natjecatelji[i].ime + ' ' + natjecatelji[i].prezime);
                    return;
                }
            }
        }
        
        var nevaljani = natjecatelji.filter(n => n.status_lijecnickog === 'ISTEKLA');
        if (nevaljani.length > 0) {
            var poruka = jezik === 'hr' 
                ? 'Ima isteklih liječničkih. Svejedno poslati?' 
                : 'Some medical certificates are expired. Send anyway?';
            if (!confirm(poruka)) return;
        }
        
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        var inputs = {
            akcija: 'spremi_prijavu',
            natjecatelji: JSON.stringify(natjecatelji),
            nevaljani_lijecnicki: JSON.stringify(nevaljani)
        };
        
        for (var key in inputs) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = inputs[key];
            form.appendChild(input);
        }
        
        document.body.appendChild(form);
        form.submit();
    }
    </script>

<?php elseif ($korak == 4): ?>
    <h1><?php echo $jezik === 'hr' ? 'Prijava uspješno poslana!' : 'Registration successfully sent!'; ?></h1>
    <p><?php echo $jezik === 'hr' ? 'Potvrda je poslana na email.' : 'Confirmation has been sent to your email.'; ?></p>
    <p><a href="?reset=1" class="btn btn-primary"><?php echo $jezik === 'hr' ? 'Nova prijava' : 'New registration'; ?></a></p>
<?php endif; ?>

</body>
</html>