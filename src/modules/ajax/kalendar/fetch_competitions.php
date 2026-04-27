<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/hss-web/src/modules/kalendar/db_connection.php';

$year = $_POST['year'] ?? null;

if (!$year || !is_numeric($year)) {
    exit;
}

$stmt = $pdo->prepare("
    SELECT naziv, organizator, mjesto, datum
    FROM kalendar_natjecanja
    WHERE YEAR(datum) = :year
    ORDER BY datum ASC
");

$stmt->execute(['year' => $year]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$rows) {
    echo '<p>Nema natjecanja za odabranu godinu.</p>';
    exit;
}

foreach ($rows as $r):
?>
<div class="border rounded p-4 shadow">
    <h3 class="font-bold text-lg mb-2">
        <?= htmlspecialchars($r['naziv']) ?>
    </h3>
    <p><strong>Datum:</strong> <?= date('d.m.Y', strtotime($r['datum'])) ?></p>
    <p><strong>Mjesto:</strong> <?= htmlspecialchars($r['mjesto']) ?></p>
    <p><strong>Organizator:</strong> <?= htmlspecialchars($r['organizator']) ?></p>
</div>
<?php endforeach; ?>
