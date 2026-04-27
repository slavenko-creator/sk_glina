<?php
session_start();
ini_set('display_errors', 0);
error_reporting(0);

// Admin zaštita
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// DB konekcija iz config
require_once __DIR__ . '/../admin/config.php';

// base_url za JS linkove — koristi se samo za navigaciju
// Na hostingu promijeni u '' ako je na root domeni
$base_url = '/hss-web';

// Dohvat podataka O Savezu
$basic = null;
try {
    $stmt  = $pdo->query("SELECT * FROM about_federation WHERE id = 1 LIMIT 1");
    $basic = $stmt->fetch();
} catch (Exception $e) {
    error_log('o_savezu.php: ' . $e->getMessage());
}

// Dohvat tijela saveza
$bodies = [];
try {
    $bodies = $pdo->query("SELECT * FROM federation_bodies ORDER BY sort_order ASC")->fetchAll();
} catch (Exception $e) {
    error_log('o_savezu.php bodies: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>O Savezu – Admin | HSS</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*, *::before, *::after { box-sizing: border-box; }

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    margin: 0; padding: 0;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
}

/* HEADER */
.mod-header {
    background: rgba(255,255,255,0.97);
    padding: 14px 24px;
    box-shadow: 0 4px 16px rgba(0,0,0,0.1);
    position: sticky; top: 0; z-index: 100;
    display: flex; justify-content: space-between; align-items: center;
    border-bottom: 3px solid #002B5C;
}
.mod-header h1 { margin:0; font-size:1.4rem; color:#002B5C; display:flex; align-items:center; gap:10px; }
.mod-header h1 i { color:#ffd700; }
.mod-header-right { display:flex; align-items:center; gap:12px; }
.mod-user { font-size:0.85rem; color:#64748b; display:flex; align-items:center; gap:6px; }
.mod-user i { color:#ffd700; }

.btn { padding:9px 18px; border:none; border-radius:8px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:7px; font-size:0.875rem; transition:all 0.2s; text-decoration:none; }
.btn-back   { background:#002B5C; color:white; }
.btn-back:hover { background:#ffd700; color:#002B5C; }
.btn-logout { background:#fee2e2; color:#991b1b; }
.btn-logout:hover { background:#ef4444; color:white; }
.btn-primary { background:#002B5C; color:white; }
.btn-primary:hover { background:#ffd700; color:#002B5C; transform:translateY(-1px); }
.btn-success { background:#16a34a; color:white; }
.btn-success:hover { background:#15803d; }
.btn-sm { padding:6px 12px; font-size:0.8rem; }
.btn:disabled { opacity:0.6; cursor:not-allowed; transform:none !important; }

/* CONTAINER */
.mod-container { max-width:1200px; margin:24px auto; padding:0 20px 40px; }

/* PANELS */
.panel {
    background: rgba(255,255,255,0.97);
    border-radius:12px; margin-bottom:22px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.08);
    overflow:hidden;
}
.panel-header {
    background: #f8fafc; padding:16px 22px;
    border-bottom:2px solid #ffd700;
    display:flex; align-items:center; justify-content:space-between;
}
.panel-header h2 { margin:0; color:#002B5C; font-size:1.05rem; display:flex; align-items:center; gap:8px; }
.panel-header h2 i { color:#ffd700; }
.panel-body { padding:22px; }

/* FORM */
.fg { margin-bottom:16px; }
.fg label { display:block; margin-bottom:5px; font-weight:600; font-size:0.85rem; color:#002B5C; }
.fg label i { color:#ffd700; margin-right:5px; }
.fc {
    width:100%; padding:9px 13px;
    border:1px solid #cbd5e1; border-radius:8px;
    font-size:0.875rem; color:#1e293b; background:white;
    transition:border-color 0.2s; font-family:inherit;
}
.fc:focus { outline:none; border-color:#002B5C; box-shadow:0 0 0 3px rgba(0,43,92,0.08); }
.fc:hover { border-color:#94a3b8; }
textarea.fc { min-height:100px; resize:vertical; }

.form-footer { display:flex; align-items:center; gap:16px; margin-top:20px; flex-wrap:wrap; }

/* INLINE MESSAGE */
.inline-msg { font-size:0.85rem; font-weight:600; padding:7px 14px; border-radius:8px; display:none; }
.inline-msg.ok  { background:#dcfce7; color:#166534; display:inline-flex; align-items:center; gap:5px; }
.inline-msg.err { background:#fee2e2; color:#991b1b; display:inline-flex; align-items:center; gap:5px; }

/* TIJELA */
.body-item { border:1px solid #e2e8f0; border-radius:10px; margin-bottom:14px; overflow:hidden; }
.body-item-header { background:#f8fafc; padding:12px 16px; display:flex; align-items:center; gap:10px; border-bottom:1px solid #e2e8f0; }
.body-name-input { flex:1; padding:7px 12px; border:1px solid #cbd5e1; border-radius:6px; font-weight:600; color:#002B5C; font-size:0.9rem; }
.body-name-input:focus { outline:none; border-color:#002B5C; }

/* MEMBERS */
.members-panel { padding:16px; display:none; }
.members-panel.open { display:block; }
.member-item { background:#f8fafc; border-radius:8px; padding:14px; margin-bottom:10px; border-left:3px solid #ffd700; }
.member-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:12px; margin-bottom:10px; }
.member-grid .fg { margin-bottom:0; }
.member-footer { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; }

.chk-wrap { display:flex; align-items:center; gap:7px; font-size:0.875rem; color:#475569; cursor:pointer; }
.chk-wrap input[type="checkbox"] { width:16px; height:16px; cursor:pointer; }

/* ADD MEMBER */
.add-member-box { background:#f0fdf4; border:2px dashed #86efac; border-radius:8px; padding:16px; margin-top:12px; }
.add-member-box h5 { margin:0 0 12px; color:#166534; font-size:0.875rem; }

/* ADD BODY */
.add-body-row { display:flex; gap:10px; align-items:center; margin-bottom:20px; }
.add-body-row .fc { flex:1; }

/* ALERTS */
.alert { padding:12px 16px; border-radius:8px; margin-bottom:16px; display:flex; align-items:center; gap:10px; font-size:0.875rem; }
.alert-info { background:#eff6ff; color:#1e40af; border-left:3px solid #3b82f6; }

/* LOADING SPINNER */
.spin { display:inline-block; width:14px; height:14px; border:2px solid #fff; border-top-color:transparent; border-radius:50%; animation:spin 0.6s linear infinite; }
@keyframes spin { to { transform:rotate(360deg); } }

@media(max-width:768px) {
    .mod-header { flex-direction:column; gap:10px; padding:12px 16px; }
    .mod-header-right { flex-wrap:wrap; justify-content:center; }
    .member-grid { grid-template-columns:1fr; }
    .mod-container { padding:0 12px 30px; }
}
</style>
</head>
<body>

<header class="mod-header">
    <h1><i class="fas fa-info-circle"></i> O klubu – Upravljanje</h1>
    <div class="mod-header-right">
        <span class="mod-user"><i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['username']) ?></span>
        <a href="../admin/dashboard.php" class="btn btn-back"><i class="fas fa-arrow-left"></i> Dashboard</a>
        <button class="btn btn-logout" onclick="confirmLogout()"><i class="fas fa-sign-out-alt"></i> Odjava</button>
    </div>
</header>

<div class="mod-container">

    <!-- OSNOVNI PODACI -->
    <div class="panel">
        <div class="panel-header">
            <h2><i class="fas fa-info-circle"></i> Osnovni podaci o klubu</h2>
        </div>
        <div class="panel-body">
            <div class="fg">
                <label for="naziv_saveza"><i class="fas fa-heading"></i> Naziv klub</label>
                <input type="text" id="naziv_saveza" class="fc"
                       value="<?= htmlspecialchars($basic['naziv_saveza'] ?? 'Hrvatski streličarski savez') ?>">
            </div>
            <div class="fg">
                <label for="opis_saveza"><i class="fas fa-align-left"></i> Kratki opis</label>
                <textarea id="opis_saveza" class="fc"><?= htmlspecialchars($basic['kratki_opis'] ?? '') ?></textarea>
            </div>
            <div class="fg">
                <label for="misija_saveza"><i class="fas fa-bullseye"></i> Misija</label>
                <textarea id="misija_saveza" class="fc"><?= htmlspecialchars($basic['misija'] ?? '') ?></textarea>
            </div>
            <div class="fg">
                <label for="vizija_saveza"><i class="fas fa-eye"></i> Vizija</label>
                <textarea id="vizija_saveza" class="fc"><?= htmlspecialchars($basic['vizija'] ?? '') ?></textarea>
            </div>
            <div class="fg">
                <label for="povijest_saveza"><i class="fas fa-history"></i> Povijest</label>
                <textarea id="povijest_saveza" class="fc" style="min-height:120px;"><?= htmlspecialchars($basic['povijest'] ?? '') ?></textarea>
            </div>
            <div class="fg">
                <label for="ciljevi_saveza"><i class="fas fa-flag"></i> Ciljevi</label>
                <textarea id="ciljevi_saveza" class="fc"><?= htmlspecialchars($basic['ciljevi'] ?? '') ?></textarea>
            </div>
            <div class="fg">
                <label for="kontakt_saveza"><i class="fas fa-address-card"></i> Kontakt podaci</label>
                <textarea id="kontakt_saveza" class="fc"><?= htmlspecialchars($basic['kontakt_podaci'] ?? '') ?></textarea>
            </div>
            <div class="form-footer">
                <button class="btn btn-primary" id="saveBasicBtn" onclick="saveBasic()">
                    <i class="fas fa-save"></i> Spremi promjene
                </button>
                <span class="inline-msg" id="basicMsg"></span>
            </div>
        </div>
    </div>

    <!-- TIJELA SAVEZA -->
    <div class="panel">
        <div class="panel-header">
            <h2><i class="fas fa-sitemap"></i> Tijela kluba</h2>
        </div>
        <div class="panel-body">

            <!-- Dodaj tijelo -->
            <div class="add-body-row">
                <input type="text" id="newBodyName" class="fc" placeholder="Naziv novog tijela (npr. Upravni odbor)">
                <button class="btn btn-success" id="addBodyBtn" onclick="addBody()">
                    <i class="fas fa-plus"></i> Dodaj tijelo
                </button>
            </div>

            <!-- Lista tijela -->
            <?php if (empty($bodies)): ?>
                <div class="alert alert-info"><i class="fas fa-info-circle"></i> Nema dodanih tijela.</div>
            <?php else: ?>
                <?php foreach ($bodies as $body): ?>
                    <?php
                    $members = [];
                    try {
                        $ms = $pdo->prepare("SELECT * FROM federation_members WHERE federation_body_id = ? ORDER BY id ASC");
                        $ms->execute([$body['id']]);
                        $members = $ms->fetchAll();
                    } catch (Exception $e) { error_log('members: ' . $e->getMessage()); }
                    ?>
                    <div class="body-item">
                        <div class="body-item-header">
                            <input type="text" class="body-name-input"
                                   id="bodyName_<?= $body['id'] ?>"
                                   value="<?= htmlspecialchars($body['naziv']) ?>">
                            <button class="btn btn-sm btn-primary" onclick="saveBody(<?= $body['id'] ?>)" id="saveBodyBtn_<?= $body['id'] ?>">
                                <i class="fas fa-save"></i> Spremi
                            </button>
                            <button class="btn btn-sm" style="background:#f1f5f9;color:#002B5C;"
                                    onclick="toggleMembers(<?= $body['id'] ?>)" id="toggleBtn_<?= $body['id'] ?>">
                                <i class="fas fa-users"></i> Članovi (<?= count($members) ?>)
                            </button>
                            <span class="inline-msg" id="bodyMsg_<?= $body['id'] ?>"></span>
                        </div>

                        <div class="members-panel" id="membersPanel_<?= $body['id'] ?>">

                            <?php if (empty($members)): ?>
                                <div class="alert alert-info" style="margin-bottom:12px;">
                                    <i class="fas fa-info-circle"></i> Nema dodanih članova.
                                </div>
                            <?php endif; ?>

                            <?php foreach ($members as $m): ?>
                            <div class="member-item" id="memberItem_<?= $m['id'] ?>">
                                <div class="member-grid">
                                    <div class="fg">
                                        <label>Ime i prezime</label>
                                        <input type="text" class="fc" id="mIme_<?= $m['id'] ?>"
                                               value="<?= htmlspecialchars($m['ime_prezime']) ?>">
                                    </div>
                                    <div class="fg">
                                        <label>Funkcija</label>
                                        <input type="text" class="fc" id="mFun_<?= $m['id'] ?>"
                                               value="<?= htmlspecialchars($m['funkcija']) ?>">
                                    </div>
                                    <div class="fg">
                                        <label>E-mail</label>
                                        <input type="email" class="fc" id="mEmail_<?= $m['id'] ?>"
                                               value="<?= htmlspecialchars($m['email']) ?>">
                                    </div>
                                    <div class="fg">
                                        <label>Telefon</label>
                                        <input type="text" class="fc" id="mTel_<?= $m['id'] ?>"
                                               value="<?= htmlspecialchars($m['telefon']) ?>">
                                    </div>
                                </div>
                                <div class="member-footer">
                                    <label class="chk-wrap">
                                        <input type="checkbox" id="mAkt_<?= $m['id'] ?>" <?= $m['aktivno'] ? 'checked' : '' ?>>
                                        <i class="fas fa-check-circle" style="color:#16a34a;"></i> Aktivno
                                    </label>
                                    <div style="display:flex;gap:8px;align-items:center;">
                                        <button class="btn btn-sm btn-primary"
                                                onclick="saveMember(<?= $m['id'] ?>, <?= $body['id'] ?>)"
                                                id="saveMemberBtn_<?= $m['id'] ?>">
                                            <i class="fas fa-save"></i> Spremi
                                        </button>
                                        <button class="btn btn-sm" style="background:#fee2e2;color:#991b1b;"
                                                onclick="deleteMember(<?= $m['id'] ?>, <?= $body['id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <span class="inline-msg" id="memberMsg_<?= $m['id'] ?>"></span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>

                            <!-- Dodaj člana -->
                            <div class="add-member-box">
                                <h5><i class="fas fa-user-plus"></i> Dodaj novog člana</h5>
                                <div class="member-grid">
                                    <div class="fg">
                                        <label>Ime i prezime *</label>
                                        <input type="text" class="fc" id="nmIme_<?= $body['id'] ?>" placeholder="Ime i prezime">
                                    </div>
                                    <div class="fg">
                                        <label>Funkcija</label>
                                        <input type="text" class="fc" id="nmFun_<?= $body['id'] ?>" placeholder="Funkcija">
                                    </div>
                                    <div class="fg">
                                        <label>E-mail</label>
                                        <input type="email" class="fc" id="nmEmail_<?= $body['id'] ?>" placeholder="E-mail">
                                    </div>
                                    <div class="fg">
                                        <label>Telefon</label>
                                        <input type="text" class="fc" id="nmTel_<?= $body['id'] ?>" placeholder="Telefon">
                                    </div>
                                </div>
                                <div class="member-footer">
                                    <label class="chk-wrap">
                                        <input type="checkbox" id="nmAkt_<?= $body['id'] ?>" checked>
                                        <i class="fas fa-check-circle" style="color:#16a34a;"></i> Aktivno
                                    </label>
                                    <button class="btn btn-success btn-sm"
                                            onclick="addMember(<?= $body['id'] ?>)"
                                            id="addMemberBtn_<?= $body['id'] ?>">
                                        <i class="fas fa-plus"></i> Dodaj člana
                                    </button>
                                </div>
                            </div>

                        </div><!-- /members-panel -->
                    </div><!-- /body-item -->
                <?php endforeach; ?>
            <?php endif; ?>

        </div>
    </div>

</div><!-- /mod-container -->

<script>
(function() {
    var BASE    = '<?= addslashes($base_url) ?>';
    var CSRF    = '<?= addslashes($_SESSION['csrf_token']) ?>';
    var AJAX    = BASE + '/src/modules/ajax/o_savezu_save.php';

    // ── HELPERS ─────────────────────────────────────────────────────────────
    function showMsg(id, ok, txt) {
        var el = document.getElementById(id);
        if (!el) return;
        el.className = 'inline-msg ' + (ok ? 'ok' : 'err');
        el.innerHTML = (ok ? '<i class="fas fa-check"></i> ' : '<i class="fas fa-times"></i> ') + txt;
        el.style.display = 'inline-flex';
        setTimeout(function() { el.style.display = 'none'; }, 3000);
    }

    function setBtn(id, loading, original) {
        var b = document.getElementById(id);
        if (!b) return;
        b.disabled = loading;
        b.innerHTML = loading
            ? '<span class="spin"></span> Spremanje...'
            : original;
    }

    function postAjax(data, onDone) {
        data.csrf_token = CSRF;
        fetch(AJAX, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data),
            credentials: 'same-origin'
        })
        .then(function(r) { return r.json(); })
        .then(onDone)
        .catch(function(e) { onDone({ success: false, message: 'Greška: ' + e.message }); });
    }

    function val(id) {
        var el = document.getElementById(id);
        return el ? el.value.trim() : '';
    }

    function chk(id) {
        var el = document.getElementById(id);
        return el ? (el.checked ? 1 : 0) : 0;
    }

    // ── OSNOVNI PODACI ───────────────────────────────────────────────────────
    window.saveBasic = function() {
        var orig = '<i class="fas fa-save"></i> Spremi promjene';
        setBtn('saveBasicBtn', true, orig);
        postAjax({
            action:          'save_basic',
            naziv_saveza:    val('naziv_saveza'),
            kratki_opis:     val('opis_saveza'),
            misija:          val('misija_saveza'),
            vizija:          val('vizija_saveza'),
            povijest:        val('povijest_saveza'),
            ciljevi:         val('ciljevi_saveza'),
            kontakt_podaci:  val('kontakt_saveza')
        }, function(res) {
            setBtn('saveBasicBtn', false, orig);
            showMsg('basicMsg', res.success, res.message || (res.success ? 'Spremljeno!' : 'Greška'));
        });
    };

    // ── TIJELO: DODAJ ────────────────────────────────────────────────────────
    window.addBody = function() {
        var naziv = val('newBodyName');
        if (!naziv) { alert('Unesite naziv tijela.'); return; }
        var orig = '<i class="fas fa-plus"></i> Dodaj tijelo';
        setBtn('addBodyBtn', true, orig);
        postAjax({ action: 'add_body', naziv: naziv }, function(res) {
            setBtn('addBodyBtn', false, orig);
            if (res.success) { location.reload(); }
            else { alert('Greška: ' + res.message); }
        });
    };

    // ── TIJELO: SPREMI ───────────────────────────────────────────────────────
    window.saveBody = function(id) {
        var orig = '<i class="fas fa-save"></i> Spremi';
        setBtn('saveBodyBtn_' + id, true, orig);
        postAjax({ action: 'edit_body', id: id, naziv: val('bodyName_' + id) }, function(res) {
            setBtn('saveBodyBtn_' + id, false, orig);
            showMsg('bodyMsg_' + id, res.success, res.message || (res.success ? 'Spremljeno!' : 'Greška'));
        });
    };

    // ── ČLAN: TOGGLE PRIKAZ ──────────────────────────────────────────────────
    window.toggleMembers = function(id) {
        var panel = document.getElementById('membersPanel_' + id);
        var btn   = document.getElementById('toggleBtn_' + id);
        if (!panel) return;
        var open = panel.classList.toggle('open');
        if (btn) btn.style.background = open ? '#002B5C' : '';
        if (btn) btn.style.color = open ? 'white' : '';
    };

    // ── ČLAN: SPREMI ─────────────────────────────────────────────────────────
    window.saveMember = function(memberId, bodyId) {
        var orig = '<i class="fas fa-save"></i> Spremi';
        setBtn('saveMemberBtn_' + memberId, true, orig);
        postAjax({
            action:      'edit_member',
            id:          memberId,
            body_id:     bodyId,
            ime_prezime: val('mIme_'   + memberId),
            funkcija:    val('mFun_'   + memberId),
            email:       val('mEmail_' + memberId),
            telefon:     val('mTel_'   + memberId),
            aktivno:     chk('mAkt_'   + memberId)
        }, function(res) {
            setBtn('saveMemberBtn_' + memberId, false, orig);
            showMsg('memberMsg_' + memberId, res.success, res.message || (res.success ? 'Spremljeno!' : 'Greška'));
        });
    };

    // ── ČLAN: DODAJ ──────────────────────────────────────────────────────────
    window.addMember = function(bodyId) {
        var ime = val('nmIme_' + bodyId);
        if (!ime) { alert('Unesite ime i prezime člana.'); return; }
        var orig = '<i class="fas fa-plus"></i> Dodaj člana';
        setBtn('addMemberBtn_' + bodyId, true, orig);
        postAjax({
            action:      'add_member',
            body_id:     bodyId,
            ime_prezime: ime,
            funkcija:    val('nmFun_'   + bodyId),
            email:       val('nmEmail_' + bodyId),
            telefon:     val('nmTel_'   + bodyId),
            aktivno:     chk('nmAkt_'   + bodyId)
        }, function(res) {
            setBtn('addMemberBtn_' + bodyId, false, orig);
            if (res.success) { location.reload(); }
            else { alert('Greška: ' + res.message); }
        });
    };

    // ── ČLAN: BRIŠI ──────────────────────────────────────────────────────────
    window.deleteMember = function(memberId, bodyId) {
        if (!confirm('Obrisati ovog člana?')) return;
        postAjax({ action: 'delete_member', id: memberId, body_id: bodyId }, function(res) {
            if (res.success) {
                var el = document.getElementById('memberItem_' + memberId);
                if (el) el.remove();
            } else { alert('Greška: ' + res.message); }
        });
    };

    // ── LOGOUT ───────────────────────────────────────────────────────────────
    window.confirmLogout = function() {
        if (confirm('Jeste li sigurni da se želite odjaviti?')) {
            window.location.href = '../admin/logout.php';
        }
    };

    // ── KEYBOARD SHORTCUTS ───────────────────────────────────────────────────
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 's') { e.preventDefault(); window.saveBasic(); }
        if (e.ctrlKey && e.key === 'b') { e.preventDefault(); window.location.href = '../admin/dashboard.php'; }
    });

})();
</script>

</body>
</html>