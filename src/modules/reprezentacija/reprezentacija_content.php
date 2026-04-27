<?php
// /var/www/html/hss-web/src/modules/reprezentacija/reprezentacija_content.php
// SAMO SADRŽAJ - za dinamičko učitavanje

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../../news.php';
require_once __DIR__ . '/functions.php';

$config = include 'config.php';
$discipline = $config['discipline'];
$kategorije = $config['kategorije'];
$stilovi = $config['stilovi'];

// Dohvat podataka (isti kao u originalu)
$aktivna_sezona = getAktivnaSezona($pdo);
$sezona_godina = $aktivna_sezona['godina'] ?? date('Y');
$sezona_id = $aktivna_sezona['id'] ?? 0;

$svi_sportasi = getSviSportasi($pdo, $sezona_id);

// ... (svi ostali PHP dijelovi, isti kao u originalu)
// Dohvati uspjehe, dokumente, obavijesti i stožer
$uspjesi = getUspjesi($pdo);
$dokumenti = getDokumenti($pdo);
$obavijesti = getObavijesti($pdo);
$strucni_stozer = getStrucniStozer($pdo, $sezona_id);

// Dohvati sve uspjehe za pojedinačni prikaz (za modal)
$svi_uspjesi = [];
foreach ($svi_sportasi as $s) {
    $svi_uspjesi[$s['id']] = getUspjesiSportasa($pdo, $s['id']);
}
?>

<!-- OVDJE POČINJE SADRŽAJ - bez <html>, <head>, <body> -->
<div class="reprezentacija-modul">
    <!-- Info bar -->
    <div class="info-bar">
        <div class="sezona">
            🏹 Sezona <?= $sezona_godina ?>./<?= $sezona_godina+1 ?>
            <span><?= count($svi_sportasi) ?> sportaša</span>
        </div>
        <div class="stats">
            <div class="stat-item">
                <div class="stat-number"><?= count($sportasi_po_kategorijama['Seniori M'] ?? []) + count($sportasi_po_kategorijama['Seniori Ž'] ?? []) ?></div>
                <div class="stat-label">Seniori</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?= count($sportasi_po_kategorijama['Juniori U21 M'] ?? []) + count($sportasi_po_kategorijama['Juniori U21 Ž'] ?? []) ?></div>
                <div class="stat-label">Juniori</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?= count($sportasi_po_kategorijama['Kadeti U18 M'] ?? []) + count($sportasi_po_kategorijama['Kadeti U18 Ž'] ?? []) ?></div>
                <div class="stat-label">Kadeti</div>
            </div>
        </div>
    </div>
    
    <!-- Ovdje ide ostatak HTML sadržaja iz originalnog modula -->
    <!-- ... -->
    
</div>

<!-- JavaScript za modal - mora biti u globalnom scope-u -->
<script>
// Provjeri da li funkcija već postoji (da se ne duplicira)
if (typeof window.otvoriModal === 'undefined') {
    window.otvoriModal = function(sportas, uspjesi) {
        let modal = document.getElementById('sportasModal');
        let sadrzaj = document.getElementById('modal-sadrzaj');
        
        // Isti kod kao u originalu...
        // (kopirajte cijelu funkciju iz originala)
        
        modal.style.display = 'block';
    };
    
    window.zatvoriModal = function() {
        document.getElementById('sportasModal').style.display = 'none';
    };
    
    window.onclick = function(event) {
        let modal = document.getElementById('sportasModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    };
}
</script>