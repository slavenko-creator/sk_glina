<?php
// src/modules/prijava/includes/handlers/spremi_prijavu.php

$natjecatelji = json_decode($_POST['natjecatelji'], true);
$nevaljani = json_decode($_POST['nevaljani_lijecnicki'], true);

// Provjera duplikata u bazi
foreach ($natjecatelji as $n) {
    $search = '%' . addslashes($n['ime']) . '%' . addslashes($n['prezime']) . '%' . addslashes($n['stil']) . '%';
    $stmt = $pdo->prepare("SELECT id FROM prijave_natjecanja 
                           WHERE natjecanje_id = ? AND klub_id = ? AND podaci_natjecatelja LIKE ?");
    $stmt->execute([$_SESSION['natjecanje_id'], $_SESSION['klub_id'] ?? 0, $search]);
    
    if ($stmt->fetch()) {
        $_SESSION['error'] = __('Duplikat') . ': ' . $n['ime'] . ' ' . $n['prezime'];
        header('Location: /prijava.php');
        exit;
    }
}

// Pripremi podatke
$klub_naziv = $_SESSION['klub_naziv'] ?? $_SESSION['strani_klub'] ?? null;
$ime_prijavitelja = ($_SESSION['strani_ime'] ?? '') . ' ' . ($_SESSION['strani_prezime'] ?? '');

// Spremi u bazu
$stmt = $pdo->prepare("INSERT INTO prijave_natjecanja 
    (datum_prijave, natjecanje_id, natjecanje_naziv, tip_prijave, klub_id, klub_naziv, 
     email_prijavitelja, ime_prijavitelja, drzava_prijavitelja, podaci_natjecatelja, nevaljani_lijecnicki, status) 
    VALUES (NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'primljena')");

$stmt->execute([
    $_SESSION['natjecanje_id'],
    $_SESSION['natjecanje_naziv'],
    $_SESSION['tip_prijave'],
    $_SESSION['klub_id'] ?? 0,
    $klub_naziv,
    $_SESSION['email'],
    $ime_prijavitelja,
    $_SESSION['strani_drzava'] ?? null,
    json_encode($natjecatelji, JSON_UNESCAPED_UNICODE),
    json_encode($nevaljani, JSON_UNESCAPED_UNICODE)
]);

// Email organizatoru
$stmt = $pdo->prepare("SELECT organizator_email FROM natjecanja WHERE id = ?");
$stmt->execute([$_SESSION['natjecanje_id']]);
$org = $stmt->fetch();

if ($org && $org['organizator_email']) {
    $subject = "Nova prijava: " . $_SESSION['natjecanje_naziv'];
    $msg = "Prijava zaprimljena.\nKlub: $klub_naziv\nBroj natjecatelja: " . count($natjecatelji);
    hss_send_mail($org['organizator_email'], $subject, $msg);
}

// Potvrda prijavitelju
if ($_SESSION['email']) {
    $subject = $_SESSION['jezik'] === 'hr' ? 'Potvrda prijave' : 'Registration confirmation';
    $msg = $_SESSION['jezik'] === 'hr' 
        ? "Vaša prijava je zaprimljena.\nNatjecanje: " . $_SESSION['natjecanje_naziv']
        : "Your registration has been received.\nCompetition: " . $_SESSION['natjecanje_naziv'];
    hss_send_mail($_SESSION['email'], $subject, $msg);
}

$_SESSION['korak'] = 4;
header('Location: /prijava.php');
exit;