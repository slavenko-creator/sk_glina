<?php
// /var/www/html/hss-web/src/modules/reprezentacija/index.php

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'functions.php';

session_start();
$poruka = $_SESSION['poruka'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['poruka'], $_SESSION['error']);

// ============================================
// MAPIRANJE
// ============================================
$discipline = [
    4 => 'WA720',
    1 => 'WA INDOOR',
    7 => 'FIELD',
    6 => '3D'
];

$aktivna_disciplina_id = $_GET['disciplina_id'] ?? 4;
$aktivna_disciplina = $discipline[$aktivna_disciplina_id];

// ============================================
// FUNKCIJE
// ============================================
function getSezone($pdo) {
    $stmt = $pdo->query("SELECT * FROM sezone ORDER BY godina DESC");
    return $stmt->fetchAll();
}

function getAktivnaSezona($pdo) {
    $stmt = $pdo->query("SELECT * FROM sezone WHERE aktivna = 1 LIMIT 1");
    $sezona = $stmt->fetch();
    return $sezona ?: $pdo->query("SELECT * FROM sezone ORDER BY godina DESC LIMIT 1")->fetch();
}

function getSportasi($pdo, $disciplina_id, $sezona_id) {
    $sql = "
        SELECT s.*, r.kategorija, r.id as reprezentacija_id
        FROM sportasi s
        LEFT JOIN reprezentacija r ON s.id = r.sportas_id 
            AND r.sezona_id = ? AND r.disciplina_id = ?
        WHERE s.status = 'aktivan'
        ORDER BY 
            CASE WHEN r.id IS NOT NULL THEN 0 ELSE 1 END,
            s.prezime, s.ime
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$sezona_id, $disciplina_id]);
    return $stmt->fetchAll();
}

function getUspjesiSportasa($pdo, $sportas_id) {
    $stmt = $pdo->prepare("
        SELECT * FROM uspjesi 
        WHERE sportas_id = ?
        ORDER BY datum DESC 
        LIMIT 2
    ");
    $stmt->execute([$sportas_id]);
    return $stmt->fetchAll();
}

function getStatistika($pdo, $sezona_id) {
    $stats = ['ukupno' => 0, 'WA720' => 0, 'WA INDOOR' => 0, 'FIELD' => 0, '3D' => 0];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM sportasi WHERE status = 'aktivan'");
    $stats['ukupno'] = $stmt->fetch()['total'];
    
    $mapa = [4 => 'WA720', 1 => 'WA INDOOR', 7 => 'FIELD', 6 => '3D'];
    foreach ([4,1,7,6] as $id) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM reprezentacija WHERE sezona_id = ? AND disciplina_id = ?");
        $stmt->execute([$sezona_id, $id]);
        $stats[$mapa[$id]] = $stmt->fetch()['total'];
    }
    
    return $stats;
}

function getDokumenti($pdo) {
    $stmt = $pdo->query("
        SELECT naziv, datum_isteka as rok 
        FROM dokumenti 
        WHERE datum_isteka >= CURDATE() 
        ORDER BY datum_isteka ASC 
        LIMIT 5
    ");
    return $stmt->fetchAll();
}

function getObavijesti($pdo) {
    $stmt = $pdo->query("
        SELECT naslov, datum_objave 
        FROM obavijesti 
        ORDER BY datum_objave DESC 
        LIMIT 3
    ");
    return $stmt->fetchAll();
}

// ============================================
// DOHVAT PODATAKA
// ============================================
$sezone = getSezone($pdo);
$aktivna_sezona = getAktivnaSezona($pdo);
$sezona_id = $aktivna_sezona['id'] ?? 0;
$sezona_godina = $aktivna_sezona['godina'] ?? date('Y');

$statistika = getStatistika($pdo, $sezona_id);
$sportasi = getSportasi($pdo, $aktivna_disciplina_id, $sezona_id);
$dokumenti = getDokumenti($pdo);
$obavijesti = getObavijesti($pdo);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Admin panel - HSS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        body { background: #f5f7fb; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; }
        
        /* Header */
        .header { background: white; border-radius: 12px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        h1 { font-size: 28px; color: #1e293b; margin-bottom: 15px; }
        h1 span { color: #3b82f6; font-size: 16px; font-weight: normal; margin-left: 10px; }
        
        /* Akcije */
        .toolbar { display: flex; gap: 15px; flex-wrap: wrap; align-items: center; }
        select { padding: 10px 15px; border: 1px solid #e2e8f0; border-radius: 8px; background: white; font-size: 14px; }
        .btn { padding: 10px 20px; border: none; border-radius: 8px; font-size: 14px; cursor: pointer; background: #f1f5f9; color: #1e293b; display: inline-flex; align-items: center; gap: 5px; }
        .btn-primary { background: #3b82f6; color: white; }
        .btn-success { background: #10b981; color: white; }
        
        /* Grid kartice */
        .grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 25px; }
        .card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .stat-number { font-size: 32px; font-weight: bold; color: #3b82f6; }
        .stat-label { color: #64748b; font-size: 14px; }
        
        /* Tabovi disciplina */
        .tabs { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .tab { padding: 10px 20px; background: white; border-radius: 30px; text-decoration: none; color: #64748b; border: 1px solid #e2e8f0; }
        .tab.active { background: #3b82f6; color: white; border-color: #3b82f6; }
        
        /* Tablica */
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; }
        th { background: #f8fafc; padding: 15px; text-align: left; font-weight: 600; color: #475569; border-bottom: 2px solid #e2e8f0; }
        td { padding: 15px; border-bottom: 1px solid #e2e8f0; vertical-align: middle; }
        tr:hover td { background: #f8fafc; }
        
        /* Sportaš red */
        .sportas-info { display: flex; align-items: center; gap: 12px; }
        .avatar { width: 40px; height: 40px; background: #e2e8f0; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; color: #475569; }
        .avatar img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; }
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; background: #e2e8f0; }
        .badge-success { background: #10b981; color: white; }
        
        /* Uspjesi */
        .uspjesi { margin-top: 5px; font-size: 12px; color: #64748b; }
        .uspjeh { display: inline-block; margin-right: 10px; }
        
        /* Grid 3 */
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-top: 25px; }
        
        /* Poruke */
        .message { padding: 12px 20px; border-radius: 8px; margin-bottom: 20px; }
        .success { background: #d1fae5; color: #065f46; }
        .error { background: #fee2e2; color: #991b1b; }
        
        /* Kategorije */
        .categories { display: flex; gap: 10px; flex-wrap: wrap; margin: 20px 0; }
        .cat-btn { padding: 8px 16px; background: white; border: 1px solid #e2e8f0; border-radius: 20px; cursor: pointer; }
        .cat-btn:hover { background: #f1f5f9; }
        
        @media (max-width: 768px) {
            .grid-4, .grid-3 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>ADMIN PANEL – HRVATSKI STRELIČARSKI SAVEZ <span>Upravljanje reprezentacijom</span></h1>
            
            <?php if ($poruka): ?><div class="message success">✅ <?= htmlspecialchars($poruka) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="message error">❌ <?= htmlspecialchars($error) ?></div><?php endif; ?>
            
            <div class="toolbar">
                <select onchange="promijeniSezonu(this.value)">
                    <?php foreach ($sezone as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= $s['id'] == $sezona_id ? 'selected' : '' ?>>
                            Sezona <?= $s['godina'] ?> <?= $s['aktivna'] ? '●' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <button class="btn btn-primary" onclick="alert('Nova sezona forma')">➕ Nova sezona</button>
                <button class="btn btn-success" onclick="alert('Dodaj sportaša forma')">➕ Dodaj sportaša</button>
                <button class="btn" onclick="alert('Dodaj dokument')">📄 Dodaj dokument</button>
                <button class="btn" onclick="alert('Objavi obavijest')">📢 Objavi obavijest</button>
            </div>
        </div>
        
        <!-- Statistika -->
        <div class="grid-4">
            <div class="card">
                <div class="stat-number"><?= $statistika['ukupno'] ?></div>
                <div class="stat-label">Ukupno sportaša</div>
            </div>
            <div class="card">
                <div class="stat-number"><?= $statistika['WA720'] ?></div>
                <div class="stat-label">WA720</div>
            </div>
            <div class="card">
                <div class="stat-number"><?= $statistika['WA INDOOR'] ?></div>
                <div class="stat-label">WA INDOOR</div>
            </div>
            <div class="card">
                <div class="stat-number"><?= $statistika['FIELD'] + $statistika['3D'] ?></div>
                <div class="stat-label">FIELD / 3D</div>
            </div>
        </div>
        
        <!-- Tabs za discipline -->
        <div class="tabs">
            <?php foreach ($discipline as $id => $naziv): ?>
                <a href="?disciplina_id=<?= $id ?>" class="tab <?= $id == $aktivna_disciplina_id ? 'active' : '' ?>">
                    🏹 <?= $naziv ?>
                </a>
            <?php endforeach; ?>
        </div>
        
        <!-- Info -->
        <div style="background: #e0f2fe; padding: 10px 15px; border-radius: 8px; margin-bottom: 20px;">
            <strong>Sezona <?= $sezona_godina ?></strong> • Prikazani sportaši za disciplinu: <strong><?= $aktivna_disciplina ?></strong>
        </div>
        
        <!-- Sportaši tablica -->
        <div class="card" style="padding: 0; overflow: hidden;">
            <table>
                <thead>
                    <tr>
                        <th>Sportaš</th>
                        <th>Klub</th>
                        <th>Stil</th>
                        <th>Spol</th>
                        <th>Status</th>
                        <th>Uspjesi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sportasi)): ?>
                        <tr><td colspan="6" style="text-align: center; padding: 40px;">Nema sportaša u ovoj disciplini</td></tr>
                    <?php else: ?>
                        <?php foreach ($sportasi as $s): 
                            $uspjesi = getUspjesiSportasa($pdo, $s['id']);
                            $inicijali = strtoupper(substr($s['ime'], 0, 1) . substr($s['prezime'], 0, 1));
                        ?>
                        <tr>
                            <td>
                                <div class="sportas-info">
                                    <?php if (!empty($s['fotografija'])): ?>
                                        <img src="/hss-web/<?= $s['fotografija'] ?>" class="avatar" onerror="this.style.display='none'">
                                    <?php endif; ?>
                                    <div class="avatar"><?= $inicijali ?></div>
                                    <div>
                                        <strong><?= htmlspecialchars($s['ime'] . ' ' . $s['prezime']) ?></strong>
                                    </div>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($s['klub'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($s['stil'] ?? '-') ?></td>
                            <td><?= $s['spol'] ?></td>
                            <td>
                                <?php if (!empty($s['reprezentacija_id'])): ?>
                                    <span class="badge badge-success">U reprezentaciji</span>
                                    <div><small><?= $s['kategorija'] ?></small></div>
                                <?php else: ?>
                                    <span class="badge">Nije u reprezentaciji</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($uspjesi)): ?>
                                    <?php foreach ($uspjesi as $u): ?>
                                        <div class="uspjeh">
                                            🏆 <?= htmlspecialchars($u['natjecanje']) ?> 
                                            (<?= $u['medalja'] ?>)
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span style="color: #94a3b8;">Nema uspjeha</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Brzi pristup kategorijama -->
        <div style="margin-top: 20px;">
            <h3 style="margin-bottom: 10px;">Brzi pristup kategorijama</h3>
            <div class="categories">
                <span class="cat-btn" onclick="alert('Filtriraj Seniori M')">👤 Seniori M</span>
                <span class="cat-btn" onclick="alert('Filtriraj Seniori Ž')">👩 Seniori Ž</span>
                <span class="cat-btn" onclick="alert('Filtriraj Juniori U21 M')">👤 Juniori U21 M</span>
                <span class="cat-btn" onclick="alert('Filtriraj Juniori U21 Ž')">👩 Juniori U21 Ž</span>
                <span class="cat-btn" onclick="alert('Filtriraj Kadeti U18 M')">👤 Kadeti U18 M</span>
                <span class="cat-btn" onclick="alert('Filtriraj Kadeti U18 Ž')">👩 Kadeti U18 Ž</span>
            </div>
        </div>
        
        <!-- Dokumenti i obavijesti -->
        <div class="grid-3">
            <!-- Dokumenti -->
            <div class="card">
                <h3 style="margin-bottom: 15px;">📄 Dokumenti s rokom</h3>
                <?php if (empty($dokumenti)): ?>
                    <p style="color: #94a3b8;">Nema dokumenata</p>
                <?php else: ?>
                    <?php foreach ($dokumenti as $d): ?>
                        <div style="padding: 8px 0; border-bottom: 1px solid #e2e8f0;">
                            <div><strong><?= htmlspecialchars($d['naziv']) ?></strong></div>
                            <div style="font-size: 12px; color: #ef4444;">
                                Rok: <?= date('d.m.Y.', strtotime($d['rok'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Obavijesti -->
            <div class="card">
                <h3 style="margin-bottom: 15px;">📢 Zadnje obavijesti</h3>
                <?php if (empty($obavijesti)): ?>
                    <p style="color: #94a3b8;">Nema obavijesti</p>
                <?php else: ?>
                    <?php foreach ($obavijesti as $o): ?>
                        <div style="padding: 8px 0; border-bottom: 1px solid #e2e8f0;">
                            <div><strong><?= htmlspecialchars($o['naslov']) ?></strong></div>
                            <div style="font-size: 12px; color: #64748b;">
                                <?= date('d.m.Y.', strtotime($o['datum_objave'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Zadnji uspjesi -->
            <div class="card">
                <h3 style="margin-bottom: 15px;">🏆 Zadnji uspjesi</h3>
                <?php
                $stmt = $pdo->query("
                    SELECT u.*, s.ime, s.prezime 
                    FROM uspjesi u
                    LEFT JOIN sportasi s ON u.sportas_id = s.id
                    ORDER BY u.datum DESC LIMIT 3
                ");
                $zadnji = $stmt->fetchAll();
                ?>
                <?php if (empty($zadnji)): ?>
                    <p style="color: #94a3b8;">Nema uspjeha</p>
                <?php else: ?>
                    <?php foreach ($zadnji as $u): ?>
                        <div style="padding: 8px 0; border-bottom: 1px solid #e2e8f0;">
                            <div><strong><?= htmlspecialchars($u['natjecanje']) ?></strong></div>
                            <div style="display: flex; gap: 10px; font-size: 13px;">
                                <span style="color: #f59e0b;"><?= $u['medalja'] ?></span>
                                <span style="color: #64748b;">
                                    <?= $u['ime'] ?? '' ?> <?= $u['prezime'] ?? '' ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Footer info -->
        <div style="margin-top: 30px; padding: 20px; background: white; border-radius: 12px; font-size: 13px; color: #64748b;">
            <strong>Struktura baze:</strong> sezone, sportasi, reprezentacija, dokumenti, obavijesti, uspjesi
        </div>
    </div>
    
    <script>
        function promijeniSezonu(sezonaId) {
            if(confirm('Promijeni aktivnu sezonu?')) {
                let form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="aktiviraj_sezonu">
                    <input type="hidden" name="sezona_id" value="${sezonaId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>