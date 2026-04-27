<?php
require_once __DIR__ . '/partials/auth.php';
require_once __DIR__ . '/partials/csrf.php';
require_once __DIR__ . '/logic/news_query.php';
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<title>Upravljanje vijestima</title>
<link rel="stylesheet" href="/hss-web/src/admin/assets/css/admin-core.css">
<link rel="stylesheet" href="/hss-web/src/admin/assets/css/news.css">
</head>
<body>

<?php include __DIR__ . '/partials/header.php'; ?>

<div class="container">

<table class="data-table">
<thead>
<tr>
    <th>Naslov</th>
    <th>Status</th>
    <th>Akcije</th>
</tr>
</thead>
<tbody>
<?php foreach ($news_list as $row): ?>
<tr>
    <td><?= htmlspecialchars($row['title']) ?></td>
    <td>
        <?php $status = $row['status']; include __DIR__.'/partials/status_badge.php'; ?>
    </td>
    <td>
        <?php include __DIR__.'/partials/action_buttons.php'; ?>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<?php include __DIR__ . '/partials/pagination.php'; ?>

</div>

<script src="/hss-web/src/admin/assets/js/news.js"></script>
</body>
</html>
