<?php
// src/modules/prijava/views/korak1.php

$data = getData(API_KALENDAR);

// Inicijaliziraj prazan niz
$natjecanja = [];

// Ako su podaci uspješno dohvaćeni
if ($data && isset($data['status']) && $data['status'] === 'success' && isset($data['natjecanja'])) {
    foreach ($data['natjecanja'] as $godina => $lista) {
        foreach ($lista as $n) {
            if (isset($n['status']) && trim($n['status']) === 'otvorene_prijave') {
                $natjecanja[] = $n;
            }
        }
    }
}

// DEBUG - možeš maknuti kad proradi
echo "<div style='background:#f0f0f0; padding:15px; margin:15px; border:1px solid #ccc;'>";
echo "<strong>DEBUG INFO:</strong><br>";
echo "API putanja: " . API_KALENDAR . "<br>";

// Izračunaj puni URL
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$full_url = $protocol . '://' . $host . API_KALENDAR;
echo "Puni URL: " . $full_url . "<br>";

echo "Podaci: " . ($data ? 'OK' : 'NULL') . "<br>";
if ($data) {
    echo "API status: " . ($data['status'] ?? 'nema statusa') . "<br>";
    echo "Ukupno natjecanja u API-ju: " . count($data['natjecanja'] ?? []) . "<br>";
    echo "Pronađeno otvorenih: " . count($natjecanja) . "<br>";
}
echo "</div>";

?>

<h1>Otvorene prijave</h1>

<?php if (empty($natjecanja)): ?>
    <p style="color:red; font-weight:bold;">
        Nema otvorenih prijava
        <?php if ($data): ?>
            (API je vratio <?= count($data['natjecanja'] ?? []) ?> natjecanja, 
            ali nijedno nema status 'otvorene_prijave')
        <?php else: ?>
            (API nije vratio podatke)
        <?php endif; ?>
    </p>
    
    <div style="background:#ffeeee; padding:15px; border:1px solid red; margin-top:20px;">
        <strong>DETALJNI DEBUG:</strong><br>
        
        <?php if (!$data): ?>
            <p style="color:red;">API nije vratio podatke! Provjeri CURL ili file_get_contents dozvole.</p>
        <?php else: ?>
            <p>API status: <strong><?= $data['status'] ?? 'NEMA' ?></strong></p>
            
            <h4>Struktura API odgovora:</h4>
            <pre style="background:#fff; padding:10px; max-height:300px; overflow:auto;">
<?php print_r($data); ?>
            </pre>
            
            <h4>Prvo natjecanje (ako postoji):</h4>
            <pre style="background:#fff; padding:10px;">
<?php 
$prvo = null;
if (isset($data['natjecanja'])) {
    foreach ($data['natjecanja'] as $godina => $lista) {
        if (!empty($lista)) {
            $prvo = $lista[0];
            break;
        }
    }
}
print_r($prvo);
?>
            </pre>
            
            <h4>Status polje iz prvog natjecanja:</h4>
            <p>
                <?php 
                if ($prvo && isset($prvo['status'])) {
                    echo "'" . $prvo['status'] . "'";
                } else {
                    echo "Nema status polja";
                }
                ?>
            </p>
        <?php endif; ?>
    </div>
    
<?php else: ?>
    <p>Pronađeno <strong><?= count($natjecanja) ?></strong> otvorenih prijava.</p>
    
    <form method="post" action="/prijava.php">
        <input type="hidden" name="akcija" value="odaberi_natjecanje">
        
        <?php foreach ($natjecanja as $n): ?>
            <div style="border:1px solid #ccc; padding:15px; margin:10px 0; border-radius:5px;">
                <h3><?= htmlspecialchars($n['naziv_turnira']) ?></h3>
                <p>
                    <strong>Datum:</strong> <?= date('d.m.Y', strtotime($n['datum_pocetka'])) ?><br>
                    <strong>Mjesto:</strong> <?= htmlspecialchars($n['mjesto']) ?><br>
                    <strong>Organizator:</strong> <?= htmlspecialchars($n['organizator'] ?? 'Nepoznato') ?>
                </p>
                <button type="submit" name="natjecanje_id" value="<?= $n['id'] ?>" 
                        style="background:#002B5C; color:white; padding:8px 15px; border:none; border-radius:4px; cursor:pointer;">
                    Odaberi
                </button>
            </div>
        <?php endforeach; ?>
    </form>
<?php endif; ?>