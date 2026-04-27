// src/modules/js/news.js
// BASE_URL, CSRF_TOKEN, UPLOAD_PATH, ADMIN_PATH dolaze iz vijesti.php kao JS konstante

/* ── TOAST NOTIFIKACIJE ───────────────────────────────────────────────── */
(function() {
    var style = document.createElement('style');
    style.textContent = `
        #hss-toast-container { position:fixed; bottom:24px; right:24px; z-index:99999; display:flex; flex-direction:column; gap:10px; }
        .hss-toast { min-width:260px; max-width:360px; padding:13px 18px; border-radius:8px; font-size:0.875rem; font-weight:500; color:white; box-shadow:0 8px 20px rgba(0,0,0,0.15); display:flex; align-items:center; gap:10px; animation:hssToastIn 0.3s ease; }
        .hss-toast.ok  { background:#16a34a; }
        .hss-toast.err { background:#dc2626; }
        .hss-toast.inf { background:#002B5C; }
        @keyframes hssToastIn  { from { opacity:0; transform:translateX(30px); } to { opacity:1; transform:translateX(0); } }
        @keyframes hssToastOut { from { opacity:1; } to { opacity:0; } }
    `;
    document.head.appendChild(style);

    var container = document.createElement('div');
    container.id  = 'hss-toast-container';
    document.body.appendChild(container);
})();

function toast(msg, type) {
    type = type || 'inf';
    var icons = { ok: 'fa-check-circle', err: 'fa-exclamation-circle', inf: 'fa-info-circle' };
    var el = document.createElement('div');
    el.className = 'hss-toast ' + type;
    el.innerHTML = '<i class="fas ' + (icons[type] || icons.inf) + '"></i> ' + msg;
    document.getElementById('hss-toast-container').appendChild(el);
    setTimeout(function() {
        el.style.animation = 'hssToastOut 0.3s ease forwards';
        setTimeout(function() { el.remove(); }, 300);
    }, 3500);
}

/* ── AJAX HELPER ─────────────────────────────────────────────────────── */
function ajaxPost(url, data) {
    return fetch(url, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify(data)
    }).then(function(r) { return r.json(); });
}

/* ── MODAL: OTVORI ZA NOVU VIJEST ────────────────────────────────────── */
function openAddModal() {
    var modal = document.getElementById('newsModal');
    if (!modal) return;
    modal.classList.add('active');
    document.getElementById('modalTitle').textContent = 'Nova vijest';

    var form = document.getElementById('newsForm');
    if (form) form.reset();
    document.getElementById('newsId').value = '';

    resetImagePreview();
    resetGalleryPreview();

    var gallerySection = document.getElementById('existingGallerySection');
    if (gallerySection) gallerySection.style.display = 'none';

    var currentSection = document.getElementById('currentImageSection');
    if (currentSection) currentSection.style.display = 'none';
}

/* ── MODAL: ZATVORI ──────────────────────────────────────────────────── */
function closeModal() {
    var modal = document.getElementById('newsModal');
    if (modal) modal.classList.remove('active');
}

/* ── RESET PREVIEWA ──────────────────────────────────────────────────── */
function resetImagePreview() {
    var el = document.getElementById('imagePreview');
    if (el) el.innerHTML = '<div id="imagePreviewPlaceholder" style="color:#94a3b8;font-size:14px;text-align:center;padding:20px;"><i class="fas fa-upload"></i> Pregled slike će se prikazati ovdje</div>';
    var inp = document.getElementById('newsImage');
    if (inp) inp.value = '';
}

function resetGalleryPreview() {
    var el = document.getElementById('galleryPreview');
    if (el) el.innerHTML = '<div id="galleryPreviewPlaceholder" style="color:#94a3b8;font-size:14px;text-align:center;padding:20px;"><i class="fas fa-images"></i> Pregled galerije će se prikazati ovdje</div>';
    var inp = document.getElementById('galleryImages');
    if (inp) inp.value = '';
}

/* ── UREDI VIJEST ────────────────────────────────────────────────────── */
function editNews(id) {
    fetch(ADMIN_PATH + 'ajax/get_news.php?id=' + id)
        .then(function(r) { return r.json(); })
        .then(function(result) {
            if (!result.success) { toast(result.message || 'Greška pri učitavanju', 'err'); return; }
            var data = result.data;
            var modal = document.getElementById('newsModal');
            modal.classList.add('active');
            document.getElementById('modalTitle').textContent = 'Uredi vijest';

            document.getElementById('newsId').value       = data.id;
            document.getElementById('newsTitle').value    = data.title    || '';
            document.getElementById('newsSummary').value  = data.summary  || '';
            document.getElementById('newsStatus').value   = data.status   || 'draft';
            document.getElementById('newsCategory').value = data.category || '';
            document.getElementById('newsContent').value  = data.content  || '';

            resetImagePreview();
            resetGalleryPreview();

            // Naslovna slika
            if (data.featured_image) {
                showCurrentImage(UPLOAD_PATH + 'thumb_' + data.featured_image, data.featured_image, data.id);
            } else if (data.image == 1) {
                showCurrentImage(BASE_URL + '/uploads/news/news_' + id + '.jpg', 'news_' + id + '.jpg', data.id);
            } else {
                var cs = document.getElementById('currentImageSection');
                if (cs) cs.style.display = 'none';
            }

            // Galerija
            loadExistingGallery(data.id);
        })
        .catch(function(e) { toast('Greška pri učitavanju vijesti', 'err'); console.error(e); });
}

/* ── PRIKAŽI TRENUTNU SLIKU ──────────────────────────────────────────── */
function showCurrentImage(thumbUrl, imageName, newsId) {
    var section   = document.getElementById('currentImageSection');
    var container = document.getElementById('currentImageContainer');
    var actions   = document.getElementById('imageActions');
    if (!section || !container || !actions) return;

    section.style.display = 'block';
    var originalUrl = UPLOAD_PATH + imageName;

    container.innerHTML = '<img src="' + thumbUrl + '?t=' + Date.now() + '" alt="Trenutna slika" '
        + 'onerror="this.src=\'' + originalUrl + '\'" '
        + 'style="max-width:100%;max-height:200px;border-radius:8px;border:2px solid #16a34a;padding:4px;background:white;">';

    actions.innerHTML = '<button type="button" onclick="deleteCurrentImage(' + newsId + ')" '
        + 'style="background:#fee2e2;color:#991b1b;border:none;padding:6px 14px;border-radius:6px;cursor:pointer;font-weight:600;margin-right:8px;">'
        + '<i class="fas fa-trash"></i> Obriši sliku</button>'
        + '<button type="button" onclick="window.open(\'' + originalUrl + '\',\'_blank\')" '
        + 'style="background:#f1f5f9;color:#002B5C;border:none;padding:6px 14px;border-radius:6px;cursor:pointer;font-weight:600;">'
        + '<i class="fas fa-expand"></i> Pregledaj</button>';
}

/* ── PREVIEW NOVE NASLOVNE SLIKE ─────────────────────────────────────── */
function previewNewImage(input) {
    if (!input.files || !input.files[0]) { resetImagePreview(); return; }
    var file   = input.files[0];
    var reader = new FileReader();
    reader.onload = function(e) {
        var el = document.getElementById('imagePreview');
        if (!el) return;
        el.innerHTML = '<div style="text-align:center;">'
            + '<img src="' + e.target.result + '" style="max-width:100%;max-height:200px;border-radius:8px;border:2px dashed #3b82f6;">'
            + '<div style="margin-top:8px;font-size:13px;color:#475569;">' + file.name + ' (' + (file.size/1024).toFixed(1) + ' KB)</div>'
            + '</div>';
        // Sakrij staru sliku
        var cs = document.getElementById('currentImageSection');
        if (cs) cs.style.display = 'none';
    };
    reader.readAsDataURL(file);
}

// Alias za kompatibilnost
var previewImage = previewNewImage;

/* ── PREVIEW GALERIJE ────────────────────────────────────────────────── */
function previewGalleryImages(input) {
    var el = document.getElementById('galleryPreview');
    if (!input.files || input.files.length === 0 || !el) { resetGalleryPreview(); return; }

    el.innerHTML = '';
    var files     = Array.from(input.files);
    var totalSize = 0;

    files.slice(0, 6).forEach(function(file, idx) {
        totalSize += file.size;
        var reader = new FileReader();
        reader.onload = function(e) {
            var item = document.createElement('div');
            item.style.cssText = 'display:inline-block;margin:4px;text-align:center;vertical-align:top;';
            item.innerHTML = '<img src="' + e.target.result + '" style="width:80px;height:80px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;">'
                + '<div style="font-size:10px;color:#64748b;margin-top:3px;max-width:80px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">'
                + file.name + '</div>';
            el.appendChild(item);
        };
        reader.readAsDataURL(file);
    });

    if (files.length > 6) {
        var more = document.createElement('div');
        more.style.cssText = 'display:inline-flex;width:80px;height:80px;background:#f1f5f9;border-radius:6px;border:1px dashed #cbd5e1;align-items:center;justify-content:center;font-size:1.2rem;font-weight:700;color:#64748b;vertical-align:top;margin:4px;';
        more.textContent = '+' + (files.length - 6);
        el.appendChild(more);
    }

    var info = document.createElement('div');
    info.style.cssText = 'clear:both;margin-top:10px;padding:8px 12px;background:#f0fdf4;border-radius:6px;font-size:0.85rem;color:#166534;';
    info.innerHTML = '<i class="fas fa-check-circle"></i> Odabrano <strong>' + files.length + '</strong> slika (' + (totalSize/1024/1024).toFixed(2) + ' MB)';
    el.appendChild(info);
}

/* ── BRISANJE NASLOVNE SLIKE ─────────────────────────────────────────── */
function deleteCurrentImage(newsId) {
    if (!confirm('Obrisati naslovnu sliku?')) return;
    ajaxPost(ADMIN_PATH + 'ajax/ajax_news.php', { action: 'delete_image', id: newsId, csrf_token: CSRF_TOKEN })
        .then(function(result) {
            if (result.success) {
                toast('Slika obrisana', 'ok');
                var cs = document.getElementById('currentImageSection');
                if (cs) cs.style.display = 'none';
                updateTableImageCell(newsId, '—');
            } else {
                toast(result.message || 'Greška pri brisanju', 'err');
            }
        })
        .catch(function() { toast('Greška pri brisanju slike', 'err'); });
}

// Alias
function deleteImage() {
    var id = document.getElementById('newsId').value;
    if (id) deleteCurrentImage(parseInt(id));
}

/* ── UČITAJ GALERIJU ─────────────────────────────────────────────────── */
function loadExistingGallery(newsId) {
    var section   = document.getElementById('existingGallerySection');
    var container = document.getElementById('existingGallery');
    var count     = document.getElementById('galleryCount');
    if (!newsId || newsId <= 0) { if (section) section.style.display = 'none'; return; }

    fetch(ADMIN_PATH + 'ajax/get_gallery.php?news_id=' + newsId)
        .then(function(r) { return r.json(); })
        .then(function(result) {
            if (result.success && result.images && result.images.length > 0) {
                container.innerHTML = '';
                if (count) count.textContent = result.images.length;

                result.images.forEach(function(image, idx) {
                    var thumbUrl    = UPLOAD_PATH + 'thumb_' + image.image_path + '?t=' + Date.now();
                    var originalUrl = UPLOAD_PATH + image.image_path;
                    var item = document.createElement('div');
                    item.className        = 'gallery-item';
                    item.dataset.imageId  = image.id;
                    item.style.cssText    = 'position:relative;display:inline-block;margin:4px;';
                    item.innerHTML = '<img src="' + thumbUrl + '" onerror="this.src=\'' + originalUrl + '\'" '
                        + 'style="width:90px;height:90px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;">'
                        + '<div style="position:absolute;top:3px;right:3px;display:flex;gap:3px;">'
                        + '<button onclick="window.open(\'' + originalUrl + '\',\'_blank\')" title="Pregledaj" '
                        + 'style="background:rgba(0,0,0,0.6);color:white;border:none;border-radius:4px;padding:3px 6px;cursor:pointer;font-size:11px;">'
                        + '<i class="fas fa-expand"></i></button>'
                        + '<button onclick="deleteGalleryImage(' + image.id + ',' + newsId + ')" title="Obriši" '
                        + 'style="background:rgba(220,38,38,0.8);color:white;border:none;border-radius:4px;padding:3px 6px;cursor:pointer;font-size:11px;">'
                        + '<i class="fas fa-trash"></i></button>'
                        + '</div>'
                        + '<div style="position:absolute;bottom:3px;left:3px;background:rgba(0,0,0,0.6);color:white;padding:1px 5px;border-radius:3px;font-size:10px;">' + (idx+1) + '</div>';
                    container.appendChild(item);
                });

                if (section) section.style.display = 'block';
            } else {
                if (count) count.textContent = '0';
                container.innerHTML = '<div style="color:#94a3b8;font-size:0.875rem;padding:12px;">Nema slika u galeriji.</div>';
                if (section) section.style.display = 'block';
            }
        })
        .catch(function(e) {
            console.error('Galerija greška:', e);
            if (container) container.innerHTML = '<div style="color:#dc2626;font-size:0.875rem;padding:12px;">Greška pri učitavanju galerije.</div>';
            if (section) section.style.display = 'block';
        });
}

/* ── BRISANJE GALERIJSKE SLIKE ───────────────────────────────────────── */
function deleteGalleryImage(imageId, newsId) {
    if (!confirm('Obrisati ovu sliku iz galerije?')) return;
    ajaxPost(ADMIN_PATH + 'ajax/delete_gallery_image.php', { image_id: imageId, csrf_token: CSRF_TOKEN })
        .then(function(result) {
            if (result.success) {
                toast('Slika obrisana iz galerije', 'ok');
                loadExistingGallery(newsId);
            } else {
                toast(result.message || 'Greška pri brisanju', 'err');
            }
        })
        .catch(function() { toast('Greška pri brisanju slike', 'err'); });
}

/* ── AKCIJE NA VIJESTIMA ─────────────────────────────────────────────── */
function viewNews(id) {
    window.open(BASE_URL + '/vijest.php?id=' + id, '_blank');
}

function archiveNews(id) {
    if (confirm('Arhivirati vijest?')) performAction('archive', id);
}

function deleteNews(id) {
    if (confirm('Trajno obrisati vijest?')) performAction('delete', id);
}

function performAction(action, id) {
    ajaxPost(ADMIN_PATH + 'ajax/ajax_news.php', { action: action, id: id, csrf_token: CSRF_TOKEN })
        .then(function(result) {
            if (result.success) {
                toast(result.message || 'Akcija uspješna', 'ok');
                setTimeout(function() { location.reload(); }, 1200);
            } else {
                toast(result.message || 'Greška', 'err');
            }
        })
        .catch(function() { toast('Greška pri izvođenju akcije', 'err'); });
}

/* ── HELPER: AŽURIRAJ ĆELIJU SLIKE U TABLICI ─────────────────────────── */
function updateTableImageCell(newsId, html) {
    var row = document.querySelector('tr[data-id="' + newsId + '"]');
    if (!row) return;
    var cell = row.querySelector('td:nth-child(2)');
    if (cell) cell.innerHTML = html || '<span style="color:#94a3b8;">—</span>';
}

/* ── SUBMIT FORME ────────────────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('newsForm');
    if (!form) return;

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        var btn = form.querySelector('button[type="submit"]');
        var origText = btn ? btn.innerHTML : '';
        if (btn) { btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Spremanje...'; btn.disabled = true; }

        var formData = new FormData(form);
        formData.append('csrf_token', CSRF_TOKEN);

        var galleryInput = document.getElementById('galleryImages');
        if (galleryInput && galleryInput.files.length > 0) {
            for (var i = 0; i < galleryInput.files.length; i++) {
                formData.append('gallery_images[]', galleryInput.files[i]);
            }
        }

        fetch(ADMIN_PATH + 'ajax/save_news.php', { method: 'POST', body: formData })
            .then(function(r) { return r.json(); })
            .then(function(result) {
                if (result.success) {
                    toast('Vijest uspješno spremljena!', 'ok');
                    closeModal();
                    setTimeout(function() { location.reload(); }, 1200);
                } else {
                    toast(result.message || 'Greška pri spremanju', 'err');
                }
            })
            .catch(function() { toast('Greška pri spremanju vijesti', 'err'); })
            .finally(function() {
                if (btn) { btn.innerHTML = origText; btn.disabled = false; }
            });
    });

    // Preview slike
    var imgInput = document.getElementById('newsImage');
    if (imgInput) imgInput.addEventListener('change', function() { previewNewImage(this); });

    // Preview galerije
    var galInput = document.getElementById('galleryImages');
    if (galInput) galInput.addEventListener('change', function() { previewGalleryImages(this); });
});