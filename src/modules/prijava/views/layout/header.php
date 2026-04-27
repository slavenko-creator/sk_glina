<!DOCTYPE html>
<html lang="<?= $_SESSION['jezik'] ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('Prijave na natjecanja') ?></title>
    <link rel="stylesheet" href="/src/modules/prijava/assets/css/style.css">
</head>
<body>
<div class="container">

<?php if (isset($_SESSION['error'])): ?>
    <div class="error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
<?php endif; ?>

<?php if (isset($_SESSION['poruka'])): ?>
    <div class="success"><?= $_SESSION['poruka']; unset($_SESSION['poruka']); ?></div>
<?php endif; ?>