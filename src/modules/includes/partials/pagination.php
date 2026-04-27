<!-- src/modules/includes/partials/pagination.php -->
<?php if ($total_pages > 1): ?>
<div class="pagination">
    <?php
    // Zadrži sve GET parametre osim 'page'
    $params = $_GET;

    for ($i = 1; $i <= $total_pages; $i++):
        $params['page'] = $i;
        $url    = '?' . http_build_query($params);
        $active = ((int)($_GET['page'] ?? 1) === $i) ? 'active' : '';
    ?>
        <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>" class="<?= $active ?>">
            <?= $i ?>
        </a>
    <?php endfor; ?>
</div>
<?php endif; ?>