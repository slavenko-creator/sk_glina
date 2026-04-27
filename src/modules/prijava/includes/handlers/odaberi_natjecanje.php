<?php
// src/modules/prijava/includes/handlers/odaberi_natjecanje.php

$natjecanje_id = (int)$_POST['natjecanje_id'];
$_SESSION['natjecanje_id'] = $natjecanje_id;

// Dohvati podatke o natjecanju
$data = getData(API_KALENDAR);
foreach ($data['natjecanja'] as $godina => $natjecanja) {
    foreach ($natjecanja as $n) {
        if ($n['id'] == $natjecanje_id) {
            $_SESSION['natjecanje_naziv'] = $n['naziv_turnira'];
            $_SESSION['natjecanje_datum'] = $n['datum_pocetka'];
            $_SESSION['natjecanje_mjesto'] = $n['mjesto'];
            break 2;
        }
    }
}

$_SESSION['korak'] = 2;
header('Location: /prijava.php');
exit;