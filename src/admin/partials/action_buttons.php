<div class="action-buttons">
    <a href="news_edit.php?id=<?= $row['id'] ?>" class="btn-icon btn-edit">✏️</a>
    <a href="news_view.php?id=<?= $row['id'] ?>" class="btn-icon btn-view">👁</a>
    <button data-id="<?= $row['id'] ?>" class="btn-icon btn-archive">📦</button>
    <button data-id="<?= $row['id'] ?>" class="btn-icon btn-delete">🗑</button>
</div>
