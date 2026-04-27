<?php
// /var/www/html/hss-web/src/admin/info/info.php
session_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /admin/login.php");
    exit;
}

$username = $_SESSION['username'] ?? 'Admin';

if (!isset($pdo)) {
    die("Greška: PDO nije definiran u config/database.php");
}

$api_url = '/api/admin/info.php';
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Info obavijesti</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f6f9; color: #333; }
        .admin-container { max-width: 1400px; margin: 0 auto; padding: 20px; }

        .admin-header { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; border-top: 4px solid #002B5C; }
        .admin-header h1 { color: #002B5C; font-size: 24px; }
        .admin-header h1 i { color: #ffd700; margin-right: 10px; }
        .user-info { display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
        .user-info span { display: flex; align-items: center; gap: 8px; color: #666; }
        .user-info i { color: #ffd700; }

        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; font-weight: 600; }
        .btn-primary { background: #002B5C; color: white; }
        .btn-primary:hover { background: #ffd700; color: #002B5C; }
        .btn-success { background: #28a745; color: white; }
        .btn-success:hover { background: #218838; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-danger:hover { background: #c82333; }
        .btn-warning { background: #ffc107; color: #333; }
        .btn-warning:hover { background: #e0a800; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }

        .info-panel { background: #e8f4fd; border-left: 4px solid #002B5C; border-radius: 8px; padding: 20px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .info-panel-header { display: flex; align-items: center; gap: 10px; margin-bottom: 15px; }
        .info-panel-header i { color: #002B5C; font-size: 24px; }
        .info-panel-header h3 { color: #002B5C; margin: 0; font-size: 18px; }
        .info-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 15px; }
        .info-card-small { background: white; border-radius: 8px; padding: 15px; border: 1px solid #e2e8f0; transition: all 0.2s; }
        .info-card-small:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.1); transform: translateY(-2px); }
        .info-card-header { display: flex; align-items: center; gap: 8px; margin-bottom: 10px; border-bottom: 1px solid #ffd700; padding-bottom: 8px; }
        .info-card-header i { color: #ffd700; font-size: 16px; }
        .info-card-header strong { color: #002B5C; font-size: 15px; }
        .info-list { margin: 0; padding-left: 20px; color: #4a5568; font-size: 13px; line-height: 1.6; }
        .info-list li { margin-bottom: 4px; }

        .search-section { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); display: flex; gap: 15px; flex-wrap: wrap; align-items: center; }
        .search-box { flex: 1; min-width: 250px; display: flex; gap: 10px; }
        .search-box input { flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        .search-box button { padding: 10px 20px; background: #002B5C; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; }
        .search-box button:hover { background: #ffd700; color: #002B5C; }
        .per-page-select { padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }

        .table-responsive { overflow-x: auto; background: white; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #002B5C; color: white; padding: 12px; text-align: left; font-weight: 600; }
        td { padding: 12px; border-bottom: 1px solid #eee; vertical-align: middle; }
        tr:hover td { background: #f8f9fa; }

        .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; }
        .status-vidljivo { background: #d4edda; color: #155724; }
        .status-skriveno { background: #f8d7da; color: #721c24; }
        .vazno-badge { background: #ffd700; color: #002B5C; padding: 2px 6px; border-radius: 4px; font-size: 11px; font-weight: 600; }
        .file-badge { display: inline-flex; align-items: center; gap: 4px; padding: 3px 7px; background: #e9ecef; border-radius: 4px; font-size: 11px; color: #495057; margin: 2px; }
        .file-badge i { color: #ffd700; }
        .actions { display: flex; gap: 5px; flex-wrap: wrap; }

        .pagination { display: flex; justify-content: center; gap: 5px; margin-top: 20px; flex-wrap: wrap; }
        .page-btn { padding: 8px 12px; border: 1px solid #ddd; background: white; cursor: pointer; border-radius: 4px; min-width: 40px; }
        .page-btn:hover { background: #f0f0f0; }
        .page-btn.active { background: #002B5C; color: white; border-color: #002B5C; }
        .page-btn.disabled { opacity: 0.5; cursor: not-allowed; }

        /* MODAL */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; overflow-y: auto; padding: 20px; }
        .modal.active { display: flex; align-items: flex-start; justify-content: center; padding-top: 30px; }
        .modal-content { background: white; width: 90%; max-width: 850px; border-radius: 8px; padding: 30px; position: relative; max-height: 90vh; overflow-y: auto; border-top: 4px solid #ffd700; }
        .modal-close { position: absolute; top: 15px; right: 15px; font-size: 24px; cursor: pointer; color: #666; border: none; background: none; }
        .modal-close:hover { color: #000; }

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #555; font-size: 13px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        .form-group textarea { min-height: 150px; font-family: inherit; resize: vertical; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #002B5C; }
        .form-row { display: flex; gap: 15px; flex-wrap: wrap; }
        .form-row .form-group { flex: 1; min-width: 200px; }
        .checkbox-group { display: flex; align-items: center; gap: 10px; padding-top: 25px; }
        .checkbox-group input { width: auto; }

        /* UPLOAD ZONA */
        .upload-zone { border: 2px dashed #cbd5e0; border-radius: 8px; padding: 20px; text-align: center; background: #f8fafc; cursor: pointer; transition: all 0.2s; position: relative; }
        .upload-zone:hover, .upload-zone.dragover { border-color: #ffd700; background: #fffbeb; }
        .upload-zone i { font-size: 28px; color: #ffd700; margin-bottom: 8px; display: block; }
        .upload-zone p { color: #64748b; font-size: 13px; margin: 0; }
        .upload-zone input[type=file] { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }

        /* PREVIEW LISTA FILEOVA */
        .file-preview-list { margin-top: 12px; display: flex; flex-direction: column; gap: 8px; }
        .file-preview-item { display: flex; align-items: center; gap: 10px; padding: 8px 12px; background: #f1f5f9; border-radius: 6px; border: 1px solid #e2e8f0; }
        .file-preview-item .file-thumb { width: 40px; height: 40px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd; }
        .file-preview-item .file-thumb-icon { width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; background: #e2e8f0; border-radius: 4px; }
        .file-preview-item .file-thumb-icon i { color: #64748b; font-size: 18px; }
        .file-preview-item .file-name { flex: 1; font-size: 13px; color: #374151; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .file-preview-item .file-size { font-size: 11px; color: #94a3b8; }
        .file-preview-item .btn-remove-file { background: none; border: none; cursor: pointer; color: #dc3545; font-size: 16px; padding: 0 4px; flex-shrink: 0; }
        .file-preview-item .btn-remove-file:hover { color: #c82333; }
        .file-preview-item.existing { background: #eff6ff; border-color: #bfdbfe; }
        .file-preview-item.existing .file-name { color: #1e40af; }

        .upload-section-label { font-weight: 700; color: #002B5C; margin-bottom: 8px; display: flex; align-items: center; gap: 8px; font-size: 13px; }
        .upload-section-label i { color: #ffd700; }
        .upload-hint { font-size: 11px; color: #94a3b8; margin-top: 6px; }

        .loading { text-align: center; padding: 40px; color: #666; }

        @media (max-width: 768px) {
            .admin-header { flex-direction: column; text-align: center; }
            .user-info { justify-content: center; }
            .search-section { flex-direction: column; }
            .search-box { width: 100%; }
            .form-row { flex-direction: column; }
            .info-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="admin-container">

    <div class="admin-header">
        <h1><i class="fas fa-bullhorn"></i> Upravljanje info obavijestima</h1>
        <div class="user-info">
            <span><i class="fas fa-user-circle"></i> <?= htmlspecialchars($username) ?></span>
            <button class="btn btn-primary" onclick="otvoriModal()">
                <i class="fas fa-plus"></i> Nova obavijest
            </button>
            <a href="../dashboard.php" class="btn btn-warning">
                <i class="fas fa-arrow-left"></i> Povratak
            </a>
        </div>
    </div>

    <!-- INFO PANEL -->
    <div class="info-panel">
        <div class="info-panel-header">
            <i class="fas fa-info-circle"></i>
            <h3>Administrativne informacije - pregled kategorija</h3>
        </div>
        <div class="info-grid">
            <div class="info-card-small">
                <div class="info-card-header"><i class="fas fa-file-signature"></i><strong>Administrativno</strong></div>
                <ul class="info-list">
                    <li>rokovi za registraciju klubova</li>
                    <li>rokovi za registraciju natjecatelja</li>
                    <li>rokovi za licence trenera i sudaca</li>
                    <li>obavijesti o članarinama</li>
                </ul>
            </div>
            <div class="info-card-small">
                <div class="info-card-header"><i class="fas fa-trophy"></i><strong>Natjecanja</strong></div>
                <ul class="info-list">
                    <li>podsjetnik na rok prijave</li>
                    <li>promjena satnice / lokacije</li>
                    <li>otkazivanje natjecanja</li>
                    <li>tehničke informacije za organizatore</li>
                </ul>
            </div>
            <div class="info-card-small">
                <div class="info-card-header"><i class="fas fa-chalkboard-teacher"></i><strong>Edukacije i seminari</strong></div>
                <ul class="info-list">
                    <li>najava sudačkih i trenerskih seminara</li>
                    <li>informacije o radionicama</li>
                    <li>rokovi za prijavu na edukacije</li>
                </ul>
            </div>
            <div class="info-card-small">
                <div class="info-card-header"><i class="fas fa-cog"></i><strong>Tehničke informacije</strong></div>
                <ul class="info-list">
                    <li>promjene u WA i nacionalnim pravilnicima</li>
                    <li>obavijesti vezane uz HSS Manager</li>
                    <li>promjene u prijavi na natjecanja</li>
                </ul>
            </div>
            <div class="info-card-small">
                <div class="info-card-header"><i class="fas fa-globe-europe"></i><strong>Međunarodne informacije</strong></div>
                <ul class="info-list">
                    <li>informacije o WA ili EMAU promjenama</li>
                    <li>prijave za međunarodna natjecanja</li>
                    <li>pozivi za kampove ili treninge</li>
                </ul>
            </div>
            <div class="info-card-small">
                <div class="info-card-header"><i class="fas fa-flag"></i><strong>Reprezentacija</strong></div>
                <ul class="info-list">
                    <li>pozivi na reprezentativna okupljanja</li>
                    <li>rokovi za potvrdu nastupa</li>
                    <li>kratke organizacijske informacije</li>
                </ul>
            </div>
            <div class="info-card-small">
                <div class="info-card-header"><i class="fas fa-wrench"></i><strong>Servisne obavijesti</strong></div>
                <ul class="info-list">
                    <li>promjena telefona ili kontakta saveza</li>
                    <li>obavijesti o neradnim danima</li>
                    <li>tehnički problemi na sustavima</li>
                </ul>
            </div>
            <div class="info-card-small">
                <div class="info-card-header"><i class="fas fa-gavel"></i><strong>Pravne / formalne</strong></div>
                <ul class="info-list">
                    <li>odluke Upravnog odbora</li>
                    <li>informacije o sjednicama skupštine</li>
                    <li>obavijesti o natječajima</li>
                </ul>
            </div>
            <div class="info-card-small">
                <div class="info-card-header"><i class="fas fa-ellipsis-h"></i><strong>Ostalo</strong></div>
                <ul class="info-list">
                    <li>sve ostale kratke obavijesti</li>
                    <li>informacije koje ne spadaju u druge kategorije</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- PRETRAŽIVANJE -->
    <div class="search-section">
        <div class="search-box">
            <input type="text" id="searchInput" placeholder="Pretraži po naslovu ili tekstu...">
            <button onclick="pretrazi()"><i class="fas fa-search"></i> Traži</button>
        </div>
        <select id="perPage" class="per-page-select" onchange="promijeniLimit(this.value)">
            <option value="10">10 po stranici</option>
            <option value="20" selected>20 po stranici</option>
            <option value="50">50 po stranici</option>
            <option value="100">100 po stranici</option>
        </select>
    </div>

    <!-- TABLICA -->
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Naslov</th>
                    <th>Kategorija</th>
                    <th>Status</th>
                    <th>Važno</th>
                    <th>Prilozi</th>
                    <th>Datum isteka</th>
                    <th>Objavljeno</th>
                    <th>Akcije</th>
                </tr>
            </thead>
            <tbody id="infoList">
                <tr><td colspan="9" class="loading">Učitavanje...</td></tr>
            </tbody>
        </table>
    </div>
    <div id="pagination" class="pagination"></div>

</div>

<!-- MODAL -->
<div id="infoModal" class="modal">
    <div class="modal-content">
        <button class="modal-close" onclick="zatvoriModal()">&times;</button>
        <h2 id="modalTitle" style="color:#002B5C; margin-bottom:20px;">Nova obavijest</h2>

        <div class="form-group">
            <label>Naslov *</label>
            <input type="text" id="naslov" required maxlength="255">
        </div>

        <div class="form-group">
            <label>Tekst *</label>
            <textarea id="tekst" required rows="6"></textarea>
        </div>

        <!-- UPLOAD SLIKA -->
        <div class="form-group">
            <div class="upload-section-label"><i class="fas fa-images"></i> Slike (JPG, PNG, GIF, WEBP)</div>
            <div class="upload-zone" id="slikeZona">
                <i class="fas fa-cloud-upload-alt"></i>
                <p>Klikni ili povuci slike ovdje — možeš odabrati više odjednom</p>
                <input type="file" id="slikeInput" accept="image/*" multiple onchange="dodajSlike(this.files)">
            </div>
            <div class="upload-hint">Možeš uploadati više slika odjednom</div>
            <div class="file-preview-list" id="slikePreview"></div>
        </div>

        <!-- UPLOAD DOKUMENATA -->
        <div class="form-group">
            <div class="upload-section-label"><i class="fas fa-file-upload"></i> Dokumenti (PDF, DOC, DOCX, XLS, XLSX)</div>
            <div class="upload-zone" id="dokumentiZona">
                <i class="fas fa-file-plus"></i>
                <p>Klikni ili povuci dokumente ovdje — možeš odabrati više odjednom</p>
                <input type="file" id="dokumentiInput" accept=".pdf,.doc,.docx,.xls,.xlsx" multiple onchange="dodajDokumente(this.files)">
            </div>
            <div class="upload-hint">Možeš uploadati više dokumenata odjednom</div>
            <div class="file-preview-list" id="dokumentiPreview"></div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Kategorija *</label>
                <select id="kategorija" required>
                    <option value="administrativno">Administrativno</option>
                    <option value="natjecanja">Natjecanja</option>
                    <option value="edukacije">Edukacije</option>
                    <option value="tehnicko">Tehničko</option>
                    <option value="medunarodno">Međunarodno</option>
                    <option value="reprezentacija">Reprezentacija</option>
                    <option value="servisno">Servisno</option>
                    <option value="formalno">Formalno</option>
                    <option value="ostalo">Ostalo</option>
                </select>
            </div>
            <div class="form-group">
                <label>Datum isteka</label>
                <input type="date" id="datumIsteka">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group checkbox-group">
                <input type="checkbox" id="vazno" value="1">
                <label for="vazno" style="padding-top:0;">Označi kao VAŽNO</label>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select id="status">
                    <option value="vidljivo">Vidljivo</option>
                    <option value="skriveno">Skriveno</option>
                </select>
            </div>
        </div>

        <div style="display:flex; gap:10px; margin-top:20px;">
            <button class="btn btn-success" onclick="spremiObavijest()"><i class="fas fa-save"></i> Spremi</button>
            <button class="btn btn-warning" onclick="zatvoriModal()">Odustani</button>
        </div>
    </div>
</div>

<script>
const API_URL = '<?= $api_url ?>';
let currentPage  = 1;
let currentLimit = 20;
let currentSearch = '';
let totalPages   = 1;
let editId       = null;

// Slike: {type:'new', file:File} ili {type:'existing', path:'...', naziv:'...'}
let slikeState     = [];
let dokumentiState = [];

// ============================================
// UČITAJ OBAVIJESTI
// ============================================
async function ucitajObavijesti(page = 1) {
    currentPage = page;
    let url = `${API_URL}?page=${currentPage}&limit=${currentLimit}`;
    if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;

    try {
        const res  = await fetch(url, { credentials: 'same-origin' });
        const data = await res.json();
        if (data.status === 'success') {
            prikaziObavijesti(data.data);
            prikaziPaginaciju(data.pagination);
        } else {
            document.getElementById('infoList').innerHTML = '<tr><td colspan="9" class="loading">Greška pri učitavanju</td></tr>';
        }
    } catch (e) {
        console.error('Greška:', e);
        document.getElementById('infoList').innerHTML = '<tr><td colspan="9" class="loading">Greška pri učitavanju</td></tr>';
    }
}

function prikaziObavijesti(obavijesti) {
    const tbody = document.getElementById('infoList');
    if (!obavijesti || obavijesti.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;padding:40px;">Nema obavijesti</td></tr>';
        return;
    }

    let html = '';
    obavijesti.forEach(o => {
        const datumObjave = new Date(o.created_at).toLocaleDateString('hr-HR');
        const datumIsteka = o.datum_isteka ? new Date(o.datum_isteka).toLocaleDateString('hr-HR') : '-';
        const statusClass = o.status === 'vidljivo' ? 'status-vidljivo' : 'status-skriveno';
        const vaznoBadge  = o.vazno ? '<span class="vazno-badge">VAŽNO</span>' : '-';

        let prilozi = '';
        if (o.slike && o.slike.length > 0) {
            prilozi += `<span class="file-badge"><i class="fas fa-images"></i> ${o.slike.length} sl.</span>`;
        }
        if (o.dokumenti && o.dokumenti.length > 0) {
            prilozi += `<span class="file-badge"><i class="fas fa-file-pdf"></i> ${o.dokumenti.length} dok.</span>`;
        }
        if (!prilozi) prilozi = '-';

        html += `<tr>
            <td>${o.id}</td>
            <td><strong>${o.naslov}</strong></td>
            <td>${o.kategorija}</td>
            <td><span class="status-badge ${statusClass}">${o.status}</span></td>
            <td>${vaznoBadge}</td>
            <td>${prilozi}</td>
            <td>${datumIsteka}</td>
            <td>${datumObjave}</td>
            <td class="actions">
                <button class="btn btn-primary btn-sm" onclick="urediObavijest(${o.id})" title="Uredi"><i class="fas fa-edit"></i></button>
                <button class="btn btn-danger btn-sm" onclick="obrisiObavijest(${o.id})" title="Obriši"><i class="fas fa-trash"></i></button>
            </td>
        </tr>`;
    });
    tbody.innerHTML = html;
}

// ============================================
// PAGINACIJA
// ============================================
function prikaziPaginaciju(pagination) {
    if (!pagination) return;
    totalPages = pagination.total_pages;
    const div = document.getElementById('pagination');
    let html = '';
    html += `<button class="page-btn ${currentPage===1?'disabled':''}" onclick="promijeniStranicu(${currentPage-1})" ${currentPage===1?'disabled':''}><i class="fas fa-chevron-left"></i></button>`;
    for (let i = 1; i <= totalPages; i++) {
        if (i===1 || i===totalPages || (i>=currentPage-2 && i<=currentPage+2)) {
            html += `<button class="page-btn ${i===currentPage?'active':''}" onclick="promijeniStranicu(${i})">${i}</button>`;
        } else if (i===currentPage-3 || i===currentPage+3) {
            html += `<button class="page-btn disabled">...</button>`;
        }
    }
    html += `<button class="page-btn ${currentPage===totalPages?'disabled':''}" onclick="promijeniStranicu(${currentPage+1})" ${currentPage===totalPages?'disabled':''}><i class="fas fa-chevron-right"></i></button>`;
    div.innerHTML = html;
}

function promijeniStranicu(page) {
    if (page < 1 || page > totalPages) return;
    ucitajObavijesti(page);
}

function promijeniLimit(limit) {
    currentLimit = parseInt(limit);
    currentPage  = 1;
    ucitajObavijesti();
}

function pretrazi() {
    currentSearch = document.getElementById('searchInput').value;
    currentPage   = 1;
    ucitajObavijesti();
}

// ============================================
// MODAL
// ============================================
function otvoriModal() {
    resetForm();
    document.getElementById('modalTitle').textContent = 'Nova obavijest';
    editId = null;
    document.getElementById('infoModal').classList.add('active');
}

function zatvoriModal() {
    document.getElementById('infoModal').classList.remove('active');
    resetForm();
}

function resetForm() {
    document.getElementById('naslov').value      = '';
    document.getElementById('tekst').value       = '';
    document.getElementById('kategorija').value  = 'administrativno';
    document.getElementById('datumIsteka').value = '';
    document.getElementById('vazno').checked     = false;
    document.getElementById('status').value      = 'vidljivo';
    document.getElementById('slikeInput').value      = '';
    document.getElementById('dokumentiInput').value  = '';

    slikeState     = [];
    dokumentiState = [];
    renderSlikePreview();
    renderDokumentiPreview();
}

// ============================================
// UPLOAD - SLIKE
// ============================================
function dodajSlike(files) {
    Array.from(files).forEach(file => {
        slikeState.push({ type: 'new', file });
    });
    document.getElementById('slikeInput').value = '';
    renderSlikePreview();
}

function ukloniSliku(idx) {
    slikeState.splice(idx, 1);
    renderSlikePreview();
}

function renderSlikePreview() {
    const div = document.getElementById('slikePreview');
    if (slikeState.length === 0) { div.innerHTML = ''; return; }

    let html = '';
    slikeState.forEach((s, i) => {
        if (s.type === 'existing') {
            html += `<div class="file-preview-item existing">
                <img src="${s.path}" class="file-thumb" onerror="this.style.display='none'">
                <span class="file-name">${s.naziv}</span>
                <span class="file-size">postojeća</span>
                <button class="btn-remove-file" onclick="ukloniSliku(${i})" title="Ukloni"><i class="fas fa-times"></i></button>
            </div>`;
        } else {
            const url = URL.createObjectURL(s.file);
            const size = (s.file.size / 1024).toFixed(0) + ' KB';
            html += `<div class="file-preview-item">
                <img src="${url}" class="file-thumb">
                <span class="file-name">${s.file.name}</span>
                <span class="file-size">${size}</span>
                <button class="btn-remove-file" onclick="ukloniSliku(${i})" title="Ukloni"><i class="fas fa-times"></i></button>
            </div>`;
        }
    });
    div.innerHTML = html;
}

// ============================================
// UPLOAD - DOKUMENTI
// ============================================
function dodajDokumente(files) {
    Array.from(files).forEach(file => {
        dokumentiState.push({ type: 'new', file });
    });
    document.getElementById('dokumentiInput').value = '';
    renderDokumentiPreview();
}

function ukloniDokument(idx) {
    dokumentiState.splice(idx, 1);
    renderDokumentiPreview();
}

function renderDokumentiPreview() {
    const div = document.getElementById('dokumentiPreview');
    if (dokumentiState.length === 0) { div.innerHTML = ''; return; }

    let html = '';
    dokumentiState.forEach((d, i) => {
        const naziv = d.type === 'existing' ? d.naziv : d.file.name;
        const size  = d.type === 'new' ? (d.file.size / 1024).toFixed(0) + ' KB' : 'postojeći';
        const ext   = naziv.split('.').pop().toLowerCase();
        const icon  = ext === 'pdf' ? 'fa-file-pdf' : (ext.includes('xls') ? 'fa-file-excel' : 'fa-file-word');
        const cls   = d.type === 'existing' ? 'existing' : '';

        html += `<div class="file-preview-item ${cls}">
            <div class="file-thumb-icon"><i class="fas ${icon}"></i></div>
            <span class="file-name">${naziv}</span>
            <span class="file-size">${size}</span>
            <button class="btn-remove-file" onclick="ukloniDokument(${i})" title="Ukloni"><i class="fas fa-times"></i></button>
        </div>`;
    });
    div.innerHTML = html;
}

// ============================================
// DRAG & DROP
// ============================================
function setupDragDrop(zonaId, handler) {
    const zona = document.getElementById(zonaId);
    zona.addEventListener('dragover',  e => { e.preventDefault(); zona.classList.add('dragover'); });
    zona.addEventListener('dragleave', () => zona.classList.remove('dragover'));
    zona.addEventListener('drop', e => {
        e.preventDefault();
        zona.classList.remove('dragover');
        handler(e.dataTransfer.files);
    });
}

// ============================================
// UREDI OBAVIJEST
// ============================================
async function urediObavijest(id) {
    try {
        const res  = await fetch(`${API_URL}?id=${id}`, { credentials: 'same-origin' });
        const data = await res.json();

        if (data.status === 'success' && data.data) {
            const o = data.data;
            resetForm();

            document.getElementById('modalTitle').textContent = 'Uredi obavijest';
            editId = o.id;

            document.getElementById('naslov').value      = o.naslov     || '';
            document.getElementById('tekst').value       = o.tekst      || '';
            document.getElementById('kategorija').value  = o.kategorija || 'ostalo';
            document.getElementById('datumIsteka').value = o.datum_isteka || '';
            document.getElementById('vazno').checked     = o.vazno == 1;
            document.getElementById('status').value      = o.status || 'vidljivo';

            // Postavi postojeće slike
            if (o.slike && o.slike.length > 0) {
                o.slike.forEach(s => {
                    slikeState.push({ type: 'existing', path: s.path, naziv: s.naziv || s.path });
                });
                renderSlikePreview();
            }

            // Postavi postojeće dokumente
            if (o.dokumenti && o.dokumenti.length > 0) {
                o.dokumenti.forEach(d => {
                    dokumentiState.push({ type: 'existing', path: d.path, naziv: d.naziv || d.path });
                });
                renderDokumentiPreview();
            }

            document.getElementById('infoModal').classList.add('active');
        }
    } catch (e) {
        alert('Greška pri učitavanju obavijesti');
    }
}

// ============================================
// SPREMI OBAVIJEST
// ============================================
async function spremiObavijest() {
    const naslov = document.getElementById('naslov').value.trim();
    const tekst  = document.getElementById('tekst').value.trim();

    if (!naslov || !tekst) {
        alert('Naslov i tekst su obavezni!');
        return;
    }

    const formData = new FormData();
    formData.append('naslov',       naslov);
    formData.append('tekst',        tekst);
    formData.append('kategorija',   document.getElementById('kategorija').value);
    formData.append('datum_isteka', document.getElementById('datumIsteka').value || '');
    formData.append('vazno',        document.getElementById('vazno').checked ? '1' : '0');
    formData.append('status',       document.getElementById('status').value);

    // Nove slike
    slikeState.filter(s => s.type === 'new').forEach(s => {
        formData.append('slike[]', s.file);
    });

    // Novi dokumenti
    dokumentiState.filter(d => d.type === 'new').forEach(d => {
        formData.append('dokumenti[]', d.file);
    });

    // Zadržati postojeće
    const zadrzatiSlike     = slikeState.filter(s => s.type === 'existing').map(s => ({ path: s.path, naziv: s.naziv }));
    const zadrzatiDokumente = dokumentiState.filter(d => d.type === 'existing').map(d => ({ path: d.path, naziv: d.naziv }));
    formData.append('zadrzati_slike',     JSON.stringify(zadrzatiSlike));
    formData.append('zadrzati_dokumente', JSON.stringify(zadrzatiDokumente));

    let url = API_URL;
    if (editId) {
        url += `?id=${editId}`;
        formData.append('_method', 'PUT');
    }

    try {
        const res  = await fetch(url, { method: 'POST', body: formData, credentials: 'same-origin' });
        const data = await res.json();

        if (data.status === 'success') {
            zatvoriModal();
            ucitajObavijesti(currentPage);
            alert(data.message);
        } else {
            alert('Greška: ' + (data.error || 'Nepoznata greška'));
        }
    } catch (e) {
        alert('Greška pri spremanju');
    }
}

// ============================================
// OBRIŠI OBAVIJEST
// ============================================
async function obrisiObavijest(id) {
    if (!confirm('Jeste li sigurni da želite obrisati ovu obavijest?')) return;

    try {
        const res  = await fetch(`${API_URL}?id=${id}`, { method: 'DELETE', credentials: 'same-origin' });
        const data = await res.json();

        if (data.status === 'success') {
            ucitajObavijesti(currentPage);
        } else {
            alert('Greška: ' + (data.error || 'Nepoznata greška'));
        }
    } catch (e) {
        alert('Greška pri brisanju');
    }
}

// ============================================
// INIT
// ============================================
document.addEventListener('DOMContentLoaded', () => {
    ucitajObavijesti();

    setupDragDrop('slikeZona',     dodajSlike);
    setupDragDrop('dokumentiZona', dodajDokumente);

    document.getElementById('infoModal').addEventListener('click', e => {
        if (e.target === e.currentTarget) zatvoriModal();
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') zatvoriModal();
    });

    document.getElementById('searchInput').addEventListener('keypress', e => {
        if (e.key === 'Enter') pretrazi();
    });
});
</script>
</body>
</html>