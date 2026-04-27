<?php
// src/modules/vijesti.php

session_start();
ini_set('display_errors', 0);
error_reporting(0);

// CSRF token — na vrhu, prije svega
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Admin zaštita — relativna putanja
if (!isset($_SESSION['username'])) {
    header('Location: ../admin/login.php');
    exit;
}

// Config i funkcije — src/modules/includes/
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/news_functions.php';

$filters = processFilters($_GET);
$data    = getNewsData($pdo, $filters);
extract($data); // $news_list, $categories, $stats, $total_news, $total_pages
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Upravljanje vijestima | HSS Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="css/vijesti.css">
</head>
<body>

<?php include __DIR__ . '/includes/partials/header.php'; ?>

<div class="container">
    <?php include __DIR__ . '/includes/partials/stats.php'; ?>
    <?php include __DIR__ . '/includes/partials/filters.php'; ?>
    <?php include __DIR__ . '/includes/partials/actions_bar.php'; ?>
    <?php include __DIR__ . '/includes/partials/news_table.php'; ?>
    <?php include __DIR__ . '/includes/partials/pagination.php'; ?>
</div>

<?php include __DIR__ . '/includes/partials/modals.php'; ?>

<script>
// Konstante za JS — moraju biti PRIJE ucitavanja news.js i utils.js
const BASE_URL    = '<?= addslashes(BASE_URL) ?>';
const CSRF_TOKEN  = '<?= addslashes($_SESSION['csrf_token']) ?>';
const UPLOAD_PATH = '<?= addslashes(WEB_UPLOAD_PATH) ?>';
const ADMIN_PATH  = BASE_URL + '/src/modules/';
</script>

<script src="js/utils.js"></script>
<script src="js/news.js"></script>

<script>
// Brisanje slike s greškom — koristi toast() iz news.js
function deleteFailedImage(newsId) {
    if (!confirm('Obrisati neuspjeli upload slike?')) return;
    fetch(ADMIN_PATH + 'ajax/ajax_news.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete_image', id: newsId, csrf_token: CSRF_TOKEN })
    })
    .then(function(r) { return r.json(); })
    .then(function(result) {
        if (result.success) {
            toast('Slika obrisana', 'ok');
            updateTableImageCell(newsId, null);
        } else {
            toast(result.message || 'Greška pri brisanju', 'err');
        }
    })
    .catch(function() { toast('Greška pri brisanju slike', 'err'); });
}
</script>

</body>
</html>