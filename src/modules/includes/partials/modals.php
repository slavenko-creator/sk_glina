<!-- src/modules/includes/partials/modals.php -->
<div id="newsModal" class="modal">
    <div class="modal-content">
        <button class="close" onclick="closeModal()"><i class="fas fa-times"></i></button>
        <h2 id="modalTitle"><i class="fas fa-newspaper"></i> Nova vijest</h2>

        <form id="newsForm" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id"         id="newsId">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <label>Naslov *</label>
            <input type="text" name="title" id="newsTitle" required placeholder="Naslov vijesti">

            <label>Podnaslov</label>
            <input type="text" name="summary" id="newsSummary" placeholder="Kratki opis">

            <label>Status *</label>
            <select name="status" id="newsStatus" required>
                <option value="published">Objavljeno</option>
                <option value="draft">Skica</option>
            </select>

            <label>Kategorija</label>
            <select name="category" id="newsCategory">
                <option value="">Bez kategorije</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="category_manual" id="categoryManual"
                   placeholder="ili unesite novu kategoriju ručno" style="margin-top:5px;">

            <label>Sadržaj</label>
            <textarea name="content" id="newsContent" rows="6" placeholder="Tekst vijesti..."></textarea>

            <!-- NASLOVNA SLIKA -->
            <div class="modal-section">
                <div class="modal-section-title">
                    <i class="fas fa-image"></i> Naslovna slika
                </div>

                <label style="font-weight:500;color:#475569;">Nova slika (zamjenjuje postojeću)</label>
                <input type="file" name="image" id="newsImage"
                       accept="image/jpeg,image/png,image/webp">

                <div id="imagePreview" class="img-preview-wrap">
                    <div id="imagePreviewPlaceholder" class="img-placeholder">
                        <i class="fas fa-upload"></i> Pregled slike će se prikazati ovdje
                    </div>
                </div>

                <!-- Postojeća slika (edit mod) -->
                <div id="currentImageSection" style="display:none;" class="current-img-section">
                    <div class="current-img-label"><i class="fas fa-history"></i> Trenutna slika</div>
                    <div id="currentImageContainer"></div>
                    <div id="imageActions" style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;"></div>
                </div>

                <div class="modal-hint">JPG, PNG, WebP — max 5 MB</div>
            </div>

            <!-- GALERIJA -->
            <div class="modal-section modal-section-gallery">
                <div class="modal-section-title">
                    <i class="fas fa-images"></i> Galerija (dodatne slike)
                </div>

                <label style="font-weight:500;color:#475569;">Odaberi više slika (Ctrl+klik)</label>
                <input type="file" name="gallery_images[]" id="galleryImages" multiple
                       accept="image/jpeg,image/png,image/webp">

                <div id="galleryPreview" class="img-preview-wrap">
                    <div id="galleryPreviewPlaceholder" class="img-placeholder">
                        <i class="fas fa-images"></i> Pregled galerije će se prikazati ovdje
                    </div>
                </div>

                <!-- Postojeća galerija (edit mod) -->
                <div id="existingGallerySection" style="display:none;" class="current-img-section">
                    <div class="current-img-label">
                        <i class="fas fa-images"></i> Trenutna galerija
                        (<span id="galleryCount">0</span> slika)
                    </div>
                    <div id="existingGallery" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(90px,1fr));gap:8px;margin-top:10px;"></div>
                    <div id="noGalleryMessage" style="display:none;text-align:center;padding:16px;color:#94a3b8;font-size:0.875rem;">
                        <i class="fas fa-image" style="font-size:2rem;display:block;margin-bottom:8px;"></i>
                        Nema dodatnih slika
                    </div>
                </div>

                <div class="modal-hint">Moguće odabrati više slika odjednom</div>
            </div>

            <!-- GUMBI -->
            <div class="modal-footer-btns">
                <button type="submit" class="btn btn-primary" style="flex:1;">
                    <i class="fas fa-save"></i> Spremi vijest
                </button>
                <button type="button" onclick="closeModal()" class="btn btn-secondary" style="flex:1;">
                    <i class="fas fa-times"></i> Odustani
                </button>
            </div>
        </form>
    </div>
</div>

<style>
/* Modal sekcije */
.modal-section {
    margin: 16px 0;
    padding: 14px 16px;
    background: #f8fafc;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
}

.modal-section-gallery {
    background: #f0f6ff;
    border-color: #bfdbfe;
}

.modal-section-title {
    font-weight: 700;
    font-size: 0.9rem;
    color: #002B5C;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 7px;
}
.modal-section-title i { color: #ffd700; }

.img-preview-wrap {
    margin: 10px 0;
    min-height: 50px;
}

.img-placeholder {
    color: #94a3b8;
    font-size: 0.85rem;
    text-align: center;
    padding: 18px;
    border: 2px dashed #e2e8f0;
    border-radius: 8px;
}

.current-img-section {
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px solid #e2e8f0;
}

.current-img-label {
    font-size: 0.82rem;
    font-weight: 600;
    color: #64748b;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.modal-hint {
    font-size: 0.75rem;
    color: #94a3b8;
    margin-top: 8px;
    display: flex;
    align-items: center;
    gap: 5px;
}

.modal-footer-btns {
    display: flex;
    gap: 10px;
    margin-top: 20px;
}

/* Galerija thumbnail */
.gallery-item {
    position: relative;
    border-radius: 6px;
    overflow: hidden;
    border: 1px solid #e2e8f0;
    background: white;
    transition: transform 0.2s;
}
.gallery-item:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
.gallery-item img { width:100%; height:80px; object-fit:cover; display:block; }
.gallery-item-actions {
    position: absolute; top: 3px; right: 3px;
    display: flex; gap: 3px;
    opacity: 0; transition: opacity 0.2s;
}
.gallery-item:hover .gallery-item-actions { opacity: 1; }

/* Image action buttons u modalu */
.image-action-btn {
    padding: 6px 13px;
    border: none; border-radius: 6px;
    cursor: pointer; font-size: 0.82rem;
    font-weight: 600; display: inline-flex;
    align-items: center; gap: 5px;
    transition: all 0.2s;
}
.image-action-btn.delete { background: #fee2e2; color: #991b1b; }
.image-action-btn.delete:hover { background: #ef4444; color: white; }
.image-action-btn.view   { background: #f0fdf4; color: #166534; }
.image-action-btn.view:hover { background: #16a34a; color: white; }
</style>

<script>
// resetModalForNew — poziva se iz news.js openAddModal()
function resetModalForNew() {
    var form = document.getElementById('newsForm');
    if (form) form.reset();
    document.getElementById('newsId').value = '';

    var imgPrev = document.getElementById('imagePreview');
    if (imgPrev) imgPrev.innerHTML = '<div class="img-placeholder"><i class="fas fa-upload"></i> Pregled slike će se prikazati ovdje</div>';

    var cs = document.getElementById('currentImageSection');
    if (cs) cs.style.display = 'none';

    var galPrev = document.getElementById('galleryPreview');
    if (galPrev) galPrev.innerHTML = '<div class="img-placeholder"><i class="fas fa-images"></i> Pregled galerije će se prikazati ovdje</div>';

    var gs = document.getElementById('existingGallerySection');
    if (gs) gs.style.display = 'none';
}
</script>