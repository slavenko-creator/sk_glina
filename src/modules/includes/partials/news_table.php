<!-- src/modules/includes/partials/news_table.php -->
<table class="news-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Slika</th>
            <th>Naslov</th>
            <th>Kategorija</th>
            <th>Status</th>
            <th>Datum</th>
            <th class="actions">Akcije</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($news_list)): ?>
            <tr>
                <td colspan="7" class="no-data">
                    <i class="fas fa-newspaper" style="font-size:2rem;color:#ffd700;display:block;margin-bottom:10px;"></i>
                    Nema vijesti za prikaz
                </td>
            </tr>
        <?php else: ?>
            <?php foreach ($news_list as $news): ?>
                <tr data-id="<?= (int)$news['id'] ?>">

                    <!-- ID -->
                    <td style="color:#94a3b8;font-size:0.78rem;"><?= (int)$news['id'] ?></td>

                    <!-- SLIKA -->
                    <td>
                        <?php if (!empty($news['featured_image'])): ?>
                            <?php
                            $thumbPath = UPLOAD_DIR . 'thumb_' . $news['featured_image'];
                            $imgSrc    = file_exists($thumbPath)
                                ? WEB_UPLOAD_PATH . 'thumb_' . htmlspecialchars($news['featured_image'], ENT_QUOTES, 'UTF-8')
                                : WEB_UPLOAD_PATH . htmlspecialchars($news['featured_image'], ENT_QUOTES, 'UTF-8');
                            $fallback  = WEB_UPLOAD_PATH . htmlspecialchars($news['featured_image'], ENT_QUOTES, 'UTF-8');
                            ?>
                            <img src="<?= $imgSrc ?>"
                                 alt="Slika"
                                 style="width:48px;height:48px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;"
                                 onerror="this.src='<?= $fallback ?>'">

                        <?php elseif ($news['image'] == 1): ?>
                            <?php
                            // Stari sustav — bez apsolutne putanje na disku
                            $oldSrc = BASE_URL . '/uploads/news/news_' . (int)$news['id'] . '.jpg';
                            ?>
                            <img src="<?= $oldSrc ?>"
                                 alt="Slika"
                                 style="width:48px;height:48px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;"
                                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                            <div style="display:none;width:48px;height:48px;background:#f1f5f9;border-radius:6px;border:1px dashed #cbd5e1;align-items:center;justify-content:center;">
                                <i class="fas fa-image" style="color:#cbd5e1;"></i>
                            </div>

                        <?php else: ?>
                            <div style="width:48px;height:48px;background:#f1f5f9;border-radius:6px;border:1px solid #e2e8f0;display:flex;align-items:center;justify-content:center;">
                                <i class="fas fa-image" style="color:#cbd5e1;font-size:1.1rem;"></i>
                            </div>
                        <?php endif; ?>
                    </td>

                    <!-- NASLOV -->
                    <td>
                        <div style="font-weight:600;color:#002B5C;margin-bottom:3px;">
                            <?= htmlspecialchars($news['title'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <?php if (!empty($news['summary'])): ?>
                            <div style="font-size:0.78rem;color:#94a3b8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:240px;">
                                <?= htmlspecialchars($news['summary'], ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>
                    </td>

                    <!-- KATEGORIJA -->
                    <td style="color:#64748b;font-size:0.85rem;">
                        <?= htmlspecialchars($news['category'] ?? '–', ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <!-- STATUS -->
                    <td>
                        <?php
                        $statusMap = [
                            'published' => ['label' => 'Objavljeno', 'cls' => 'badge-published'],
                            'draft'     => ['label' => 'Skica',      'cls' => 'badge-draft'],
                            'archived'  => ['label' => 'Arhiva',     'cls' => 'badge-archived'],
                        ];
                        $s = $statusMap[$news['status']] ?? ['label' => htmlspecialchars($news['status'], ENT_QUOTES), 'cls' => 'badge-archived'];
                        ?>
                        <span class="badge <?= $s['cls'] ?>"><?= $s['label'] ?></span>
                    </td>

                    <!-- DATUM -->
                    <td style="font-size:0.82rem;color:#64748b;white-space:nowrap;">
                        <?= date('d.m.Y', strtotime($news['created_at'])) ?>
                        <br><span style="font-size:0.75rem;color:#94a3b8;"><?= date('H:i', strtotime($news['created_at'])) ?></span>
                    </td>

                    <!-- AKCIJE -->
                    <td class="actions">
                        <button class="btn-view"    onclick="viewNews(<?= (int)$news['id'] ?>)"    title="Pogledaj"><i class="fas fa-eye"></i></button>
                        <button class="btn-edit"    onclick="editNews(<?= (int)$news['id'] ?>)"    title="Uredi"><i class="fas fa-edit"></i></button>
                        <button class="btn-archive" onclick="archiveNews(<?= (int)$news['id'] ?>)" title="Arhiviraj"><i class="fas fa-archive"></i></button>
                        <button class="btn-delete"  onclick="deleteNews(<?= (int)$news['id'] ?>)"  title="Obriši vijest"><i class="fas fa-trash"></i></button>
                        <?php if (!empty($news['featured_image']) || $news['image'] == 1): ?>
                            <button class="btn-img-del" onclick="deleteImageFromTable(<?= (int)$news['id'] ?>)" title="Obriši sliku">
                                <i class="fas fa-image"></i>
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<style>
/* Action buttons — HSS */
.actions button {
    margin: 2px;
    padding: 5px 9px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.75rem;
    font-weight: 600;
    transition: all 0.2s;
    color: white;
}
.actions button:hover { transform: translateY(-1px); opacity: 0.9; }
.btn-view    { background: #eff6ff !important; color: #1d4ed8 !important; }
.btn-edit    { background: #002B5C !important; color: white !important; }
.btn-archive { background: #fef9c3 !important; color: #854d0e !important; }
.btn-delete  { background: #fee2e2 !important; color: #991b1b !important; }
.btn-img-del { background: #f3e8ff !important; color: #7c3aed !important; }
.btn-edit:hover    { background: #ffd700 !important; color: #002B5C !important; }
.btn-delete:hover  { background: #ef4444 !important; color: white !important; }
.btn-archive:hover { background: #ffd700 !important; color: #002B5C !important; }
</style>

<script>
// Brisanje slike direktno iz tablice — koristi toast iz news.js
function deleteImageFromTable(newsId) {
    if (!confirm('Obrisati samo naslovnu sliku? Vijest će ostati.')) return;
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
            // Sakrij gumb za brisanje slike
            var row = document.querySelector('tr[data-id="' + newsId + '"]');
            if (row) {
                var imgBtn = row.querySelector('.btn-img-del');
                if (imgBtn) imgBtn.style.display = 'none';
            }
        } else {
            toast(result.message || 'Greška pri brisanju', 'err');
        }
    })
    .catch(function() { toast('Greška pri brisanju slike', 'err'); });
}
</script>