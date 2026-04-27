<?php
// src/modules/prijava/includes/handlers/odaberi_klub_strani.php

$_SESSION['tip_prijave'] = 'strani';
$_SESSION['email'] = $_POST['email'];
$_SESSION['strani_ime'] = $_POST['first_name'] ?? '';
$_SESSION['strani_prezime'] = $_POST['last_name'] ?? '';
$_SESSION['strani_drzava'] = $_POST['country'] ?? '';
$_SESSION['strani_klub'] = $_POST['club'] ?? '';
$_SESSION['jezik'] = 'en';

$_SESSION['korak'] = 3;
header('Location: /prijava.php');
exit;