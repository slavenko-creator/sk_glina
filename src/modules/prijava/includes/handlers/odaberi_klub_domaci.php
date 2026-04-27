<?php
// src/modules/prijava/includes/handlers/odaberi_klub_domaci.php

$_SESSION['tip_prijave'] = 'domaci';
$_SESSION['klub_id'] = (int)$_POST['klub_id'];
$_SESSION['email'] = $_POST['email'];
$_SESSION['jezik'] = 'hr';

// Dohvati naziv kluba
$data = getData(API_KLUBOVI);
foreach ($data['data'] as $klub) {
    if ($klub['id'] == $_SESSION['klub_id']) {
        $_SESSION['klub_naziv'] = $klub['naziv'];
        break;
    }
}

$_SESSION['korak'] = 3;
header('Location: /prijava.php');
exit;