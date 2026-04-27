<?php
// src/modules/reprezentacija/modali.php
$config          = include __DIR__ . '/config.php';
$discipline      = $config['discipline'];
$kategorije      = $config['kategorije'];
$stilovi         = $config['stilovi'];
$stozer_pozicije = $config['stozer_pozicije'] ?? [];

if (!isset($svi_uspjesi)) $svi_uspjesi = getUspjesi($pdo);
?>

<style>
/* ── HSS MODAL STILOVI ─────────────────────────────────────────── */
.modal {
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.55);
    z-index: 2000;
    overflow-y: auto;
}

.modal-content {
    background: white;
    max-width: 680px;
    margin: 36px auto;
    padding: 28px;
    border-radius: 12px;
    position: relative;
    box-shadow: 0 12px 32px rgba(0,0,0,0.18);
    border-top: 4px solid #ffd700;
}

.modal-content h3 {
    margin: 0 0 20px;
    color: #002B5C;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.modal-close {
    position: absolute;
    top: 14px; right: 16px;
    font-size: 1.3rem;
    cursor: pointer;
    color: #94a3b8;
    background: none;
    border: none;
    line-height: 1;
    transition: color 0.2s;
}
.modal-close:hover { color: #002B5C; }

/* FORM */
.fg { margin-bottom: 14px; }
.fg label {
    display: block;
    margin-bottom: 5px;
    color: #002B5C;
    font-weight: 600;
    font-size: 0.85rem;
}
.fc {
    width: 100%;
    padding: 9px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 0.875rem;
    color: #1e293b;
    background: white;
    font-family: inherit;
    transition: border-color 0.2s;
}
.fc:focus { outline: none; border-color: #002B5C; box-shadow: 0 0 0 3px rgba(0,43,92,0.08); }
textarea.fc { min-height: 90px; resize: vertical; }

.form-row { display: flex; gap: 12px; }
.form-row .fg { flex: 1; }

.form-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid #f1f5f9;
}

/* BUTTONS */
.btn { display: inline-flex; align-items: center; gap: 7px; padding: 8px 18px; border-radius: 8px; font-weight: 600; font-size: 0.875rem; border: none; cursor: pointer; text-decoration: none; transition: all 0.2s; }
.btn-primary { background: #002B5C; color: white; }
.btn-primary:hover { background: #ffd700; color: #002B5C; }
.btn-success { background: #16a34a; color: white; }
.btn-success:hover { background: #15803d; }
.btn-cancel { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }
.btn-cancel:hover { background: #e2e8f0; }

/* CHECKBOXES */
.checkbox-group {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 8px;
    padding: 12px;
    background: #f8fafc;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
}
.checkbox-item {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 0.875rem;
    color: #1e293b;
    cursor: pointer;
}
.checkbox-item input { accent-color: #002B5C; width: 16px; height: 16px; cursor: pointer; }

/* HINT */
.field-hint { font-size: 0.75rem; color: #94a3b8; margin-top: 4px; }

/* FOTO PREVIEW */
.foto-preview { max-width: 90px; border-radius: 8px; border: 1px solid #e2e8f0; margin-top: 8px; display: block; }

/* STOŽER scroll area */
.stozer-scroll { max-height: 400px; overflow-y: auto; padding-right: 6px; }

/* USPJEH TABOVI */
.uspjeh-tabs { display: flex; gap: 8px; margin-bottom: 18px; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px; }
.uspjeh-tab-btn { padding: 7px 16px; background: #f1f5f9; color: #475569; border: none; border-radius: 30px; cursor: pointer; font-weight: 600; font-size: 0.82rem; transition: all 0.2s; }
.uspjeh-tab-btn.active { background: #002B5C; color: white; }

/* USPJESI TABLE unutar modala */
.uspjeh-table { width: 100%; border-collapse: collapse; }
.uspjeh-table th { padding: 9px 10px; text-align: left; font-size: 0.75rem; font-weight: 700; color: #002B5C; text-transform: uppercase; background: #f8fafc; border-bottom: 2px solid #ffd700; }
.uspjeh-table td { padding: 9px 10px; border-bottom: 1px solid #f1f5f9; font-size: 0.85rem; }
.uspjeh-table tr:hover td { background: #f0f6ff; }

/* FILE INPUT */
.file-input {
    width: 100%;
    padding: 8px;
    border: 2px dashed #cbd5e1;
    border-radius: 8px;
    background: #f8fafc;
    cursor: pointer;
    font-size: 0.875rem;
    transition: border-color 0.2s;
}
.file-input:hover { border-color: #002B5C; background: #eff6ff; }

@media(max-width: 640px) {
    .modal-content { margin: 16px; padding: 18px; }
    .form-row { flex-direction: column; }
    .form-actions { flex-direction: column; }
    .btn { justify-content: center; }
}
</style>

<!-- ── NOVA SEZONA ─────────────────────────────────────────────── -->
<div id="novaSezonaModal" class="modal">
    <div class="modal-content">
        <button class="modal-close" onclick="zatvoriModal('novaSezonaModal')">&times;</button>
        <h3><i class="fas fa-calendar-plus"></i> Nova sezona</h3>
        <form method="POST">
            <input type="hidden" name="action" value="nova_sezona">
            <div class="fg">
                <label>Godina</label>
                <input type="number" name="godina" class="fc" value="<?= date('Y') ?>" required min="2000" max="2099">
                <div class="field-hint">Format: 2025</div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-cancel" onclick="zatvoriModal('novaSezonaModal')">Odustani</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Spremi</button>
            </div>
        </form>
    </div>
</div>

<!-- ── DODAJ SPORTAŠA ──────────────────────────────────────────── -->
<div id="dodajSportasaModal" class="modal">
    <div class="modal-content">
        <button class="modal-close" onclick="zatvoriModal('dodajSportasaModal')">&times;</button>
        <h3><i class="fas fa-user-plus"></i> Dodaj sportaša</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="dodaj_sportasa">
            <div class="form-row">
                <div class="fg">
                    <label>Ime *</label>
                    <input type="text" name="ime" class="fc" required>
                </div>
                <div class="fg">
                    <label>Prezime *</label>
                    <input type="text" name="prezime" class="fc" required>
                </div>
            </div>
            <div class="form-row">
                <div class="fg">
                    <label>Datum rođenja</label>
                    <input type="date" name="datum_rodenja" class="fc">
                </div>
                <div class="fg">
                    <label>Spol *</label>
                    <select name="spol" class="fc" required>
                        <option value="M">Muški</option>
                        <option value="Ž">Ženski</option>
                    </select>
                </div>
            </div>
            <div class="fg">
                <label>Klub</label>
                <input type="text" name="klub" class="fc" placeholder="npr. ASK Zagreb">
            </div>
            <div class="fg">
                <label>Stil</label>
                <select name="stil" class="fc">
                    <option value="">— Odaberi stil —</option>
                    <?php foreach ($stilovi as $s): ?>
                        <option value="<?= htmlspecialchars($s) ?>"><?= htmlspecialchars($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <div class="fg">
                    <label>Status</label>
                    <select name="status" class="fc">
                        <option value="aktivan">Aktivan</option>
                        <option value="neaktivan">Neaktivan</option>
                    </select>
                </div>
                <div class="fg">
                    <label>Sezona (godina)</label>
                    <input type="number" name="sezona" class="fc" min="2000" max="2099"
                           value="<?= date('Y') ?>" placeholder="npr. 2025">
                </div>
            </div>
            <div class="fg">
                <label>Fotografija (upload)</label>
                <input type="file" name="fotografija_file" class="file-input" accept="image/*" onchange="previewFoto(this)">
                <div class="field-hint">Max 2 MB — JPG, PNG, WEBP</div>
                <img id="foto_preview" class="foto-preview" style="display:none;">
            </div>
            <div class="fg">
                <label>Ili putanja (ako je već uploadano)</label>
                <input type="text" name="fotografija_text" class="fc" placeholder="src/uploads/reprezentacija/ime.jpg">
            </div>
            <div class="fg">
                <label>Biografija</label>
                <textarea name="biografija" class="fc" placeholder="Kratka biografija..."></textarea>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-cancel" onclick="zatvoriModal('dodajSportasaModal')">Odustani</button>
                <button type="submit" class="btn btn-success"><i class="fas fa-user-plus"></i> Dodaj sportaša</button>
            </div>
        </form>
    </div>
</div>

<!-- ── UREDI SPORTAŠA ──────────────────────────────────────────── -->
<div id="urediSportasaModal" class="modal">
    <div class="modal-content">
        <button class="modal-close" onclick="zatvoriModal('urediSportasaModal')">&times;</button>
        <h3><i class="fas fa-user-edit"></i> Uredi sportaša</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="uredi_sportasa">
            <input type="hidden" name="sportas_id" id="edit_sportas_id">
            <input type="hidden" name="fotografija_postojeca" id="edit_fotografija_postojeca">
            <div class="form-row">
                <div class="fg">
                    <label>Ime *</label>
                    <input type="text" name="ime" id="edit_ime" class="fc" required>
                </div>
                <div class="fg">
                    <label>Prezime *</label>
                    <input type="text" name="prezime" id="edit_prezime" class="fc" required>
                </div>
            </div>
            <div class="form-row">
                <div class="fg">
                    <label>Datum rođenja</label>
                    <input type="date" name="datum_rodenja" id="edit_datum_rodenja" class="fc">
                </div>
                <div class="fg">
                    <label>Spol *</label>
                    <select name="spol" id="edit_spol" class="fc" required>
                        <option value="M">Muški</option>
                        <option value="Ž">Ženski</option>
                    </select>
                </div>
            </div>
            <div class="fg">
                <label>Klub</label>
                <input type="text" name="klub" id="edit_klub" class="fc">
            </div>
            <div class="fg">
                <label>Stil</label>
                <select name="stil" id="edit_stil" class="fc">
                    <option value="">— Odaberi stil —</option>
                    <?php foreach ($stilovi as $s): ?>
                        <option value="<?= htmlspecialchars($s) ?>"><?= htmlspecialchars($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <div class="fg">
                    <label>Status</label>
                    <select name="status" id="edit_status" class="fc">
                        <option value="aktivan">Aktivan</option>
                        <option value="neaktivan">Neaktivan</option>
                    </select>
                </div>
                <div class="fg">
                    <label>Sezona (godina)</label>
                    <input type="number" name="sezona" id="edit_sezona" class="fc"
                           min="2000" max="2099" placeholder="npr. 2025">
                </div>
            </div>
            <div class="fg">
                <label>Nova fotografija</label>
                <input type="file" name="fotografija_file" class="file-input" accept="image/*" onchange="previewFoto(this)">
                <div class="field-hint">Ostavi prazno za zadržati postojeću</div>
                <img id="foto_preview" class="foto-preview" style="display:none;">
            </div>
            <div class="fg">
                <label>Ili nova putanja</label>
                <input type="text" name="fotografija_text" id="edit_fotografija_text" class="fc">
            </div>
            <div class="fg">
                <label>Postojeća fotografija</label>
                <div id="edit_fotografija_preview" style="margin-top:4px;"></div>
            </div>
            <div class="fg">
                <label>Biografija</label>
                <textarea name="biografija" id="edit_biografija" class="fc"></textarea>
            </div>


            <div class="form-actions">
                <button type="button" class="btn btn-cancel" onclick="zatvoriModal('urediSportasaModal')">Odustani</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Spremi promjene</button>
            </div>
        </form>
    </div>
</div>

<!-- ── DODAJ U REPREZENTACIJU ──────────────────────────────────── -->
<div id="dodajUReprezentacijuModal" class="modal">
    <div class="modal-content">
        <button class="modal-close" onclick="zatvoriModal('dodajUReprezentacijuModal')">&times;</button>
        <h3><i class="fas fa-flag"></i> Dodaj u reprezentaciju</h3>
        <form method="POST">
            <input type="hidden" name="action" value="dodaj_u_reprezentaciju">
            <input type="hidden" name="sportas_id" id="rep_sportas_id">
            <div class="fg">
                <label>Sportaš</label>
                <input type="text" id="rep_sportas_ime" class="fc" readonly style="background:#f8fafc;font-weight:600;">
            </div>
            <div class="fg">
                <label>Godina (sezona) *</label>
                <select name="godina" id="rep_godina" class="fc" required>
                    <?php foreach ($sezone as $sz): ?>
                        <option value="<?= (int)$sz['godina'] ?>" <?= $sz['aktivna'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($sz['godina']) ?> <?= $sz['aktivna'] ? '(aktivna)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label>Kategorija *</label>
                <select name="kategorija" class="fc" required>
                    <option value="">— Odaberi kategoriju —</option>
                    <?php foreach ($kategorije as $kat): ?>
                        <option value="<?= htmlspecialchars($kat) ?>"><?= htmlspecialchars($kat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label>Discipline</label>
                <div class="checkbox-group">
                    <?php foreach ($discipline as $did => $dnaziv): ?>
                        <label class="checkbox-item">
                            <input type="checkbox" name="discipline_ids[]" value="<?= $did ?>">
                            <?= htmlspecialchars($dnaziv) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="field-hint">Možeš odabrati više disciplina</div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-cancel" onclick="zatvoriModal('dodajUReprezentacijuModal')">Odustani</button>
                <button type="submit" class="btn btn-success"><i class="fas fa-plus"></i> Dodaj u reprezentaciju</button>
            </div>
        </form>
    </div>
</div>

<!-- ── UREDI KATEGORIJU ────────────────────────────────────────── -->
<div id="urediKategorijuModal" class="modal">
    <div class="modal-content">
        <button class="modal-close" onclick="zatvoriModal('urediKategorijuModal')">&times;</button>
        <h3><i class="fas fa-layer-group"></i> Uredi kategoriju</h3>
        <form method="POST">
            <input type="hidden" name="action" value="uredi_kategoriju">
            <input type="hidden" name="reprezentacija_id" id="kat_reprezentacija_id">
            <div class="fg">
                <label>Kategorija</label>
                <select name="kategorija" id="kat_vrijednost" class="fc" required>
                    <?php foreach ($kategorije as $kat): ?>
                        <option value="<?= htmlspecialchars($kat) ?>"><?= htmlspecialchars($kat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-cancel" onclick="zatvoriModal('urediKategorijuModal')">Odustani</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Spremi</button>
            </div>
        </form>
    </div>
</div>

<!-- ── DODAJ DOKUMENT ──────────────────────────────────────────── -->
<div id="dodajDokumentModal" class="modal">
    <div class="modal-content">
        <button class="modal-close" onclick="zatvoriModal('dodajDokumentModal')">&times;</button>
        <h3><i class="fas fa-file-alt"></i> Dodaj dokument</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="dodaj_dokument">
            <div class="fg">
                <label>Naziv dokumenta *</label>
                <input type="text" name="naziv" class="fc" required placeholder="npr. Pravilnik 2025">
            </div>
            <div class="fg">
                <label>Opis</label>
                <textarea name="opis" class="fc" placeholder="Kratki opis..."></textarea>
            </div>
            <div class="fg">
                <label>PDF upload</label>
                <input type="file" name="dokument_file" class="file-input" accept=".pdf">
                <div class="field-hint">Max 10 MB</div>
            </div>
            <div class="fg">
                <label>Ili putanja (ako je već uploadano)</label>
                <input type="text" name="pdf_path" class="fc" placeholder="src/uploads/documents/ime.pdf">
            </div>
            <div class="fg">
                <label>Datum isteka</label>
                <input type="date" name="datum_isteka" class="fc">
                <div class="field-hint">Dokument se automatski skriva nakon ovog datuma</div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-cancel" onclick="zatvoriModal('dodajDokumentModal')">Odustani</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Spremi dokument</button>
            </div>
        </form>
    </div>
</div>

<!-- ── DODAJ OBAVIJEST ─────────────────────────────────────────── -->
<div id="dodajObavijestModal" class="modal">
    <div class="modal-content">
        <button class="modal-close" onclick="zatvoriModal('dodajObavijestModal')">&times;</button>
        <h3><i class="fas fa-bullhorn"></i> Dodaj obavijest</h3>
        <form method="POST">
            <input type="hidden" name="action" value="dodaj_obavijest">
            <div class="fg">
                <label>Naslov *</label>
                <input type="text" name="naslov" class="fc" required>
            </div>
            <div class="fg">
                <label>Sadržaj *</label>
                <textarea name="sadrzaj" class="fc" required placeholder="Tekst obavijesti..."></textarea>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-cancel" onclick="zatvoriModal('dodajObavijestModal')">Odustani</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Objavi</button>
            </div>
        </form>
    </div>
</div>

<!-- ── UREDI STOŽER ────────────────────────────────────────────── -->
<div id="urediStozerModal" class="modal">
    <div class="modal-content" style="max-width:820px;">
        <button class="modal-close" onclick="zatvoriModal('urediStozerModal')">&times;</button>
        <h3><i class="fas fa-users"></i> Stručni stožer</h3>

        <!-- TABOVI -->
        <div class="uspjeh-tabs">
            <button type="button" class="uspjeh-tab-btn active" onclick="prikaziStozerTab('pregled', this)">
                <i class="fas fa-list"></i> Pregled
            </button>
            <button type="button" class="uspjeh-tab-btn" onclick="prikaziStozerTab('dodaj', this)">
                <i class="fas fa-plus"></i> Dodaj poziciju
            </button>
        </div>

        <!-- PREGLED I UREĐIVANJE -->
        <div id="stozer-pregled-tab">
            <?php if (empty($strucni_stozer)): ?>
                <p style="text-align:center;padding:24px;color:#94a3b8;">
                    Nema unesenih članova stožera za ovu sezonu.
                </p>
            <?php else: ?>
            <div style="max-height:400px;overflow-y:auto;">
                <table class="uspjeh-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Pozicija</th>
                            <th>Ime i prezime</th>
                            <th>Akcije</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($strucni_stozer as $clan): ?>
                        <tr id="stozer-row-<?= (int)$clan['id'] ?>">
                            <td style="color:#94a3b8;font-size:0.78rem;"><?= (int)$clan['prioritet'] ?></td>
                            <td>
                                <input type="text"
                                       id="stozer-pozicija-<?= (int)$clan['id'] ?>"
                                       class="fc"
                                       value="<?= htmlspecialchars($clan['pozicija']) ?>"
                                       style="min-width:160px;">
                            </td>
                            <td>
                                <input type="text"
                                       id="stozer-ime-<?= (int)$clan['id'] ?>"
                                       class="fc"
                                       value="<?= htmlspecialchars($clan['ime_prezime'] ?? '') ?>"
                                       placeholder="Ime i prezime">
                            </td>
                            <td style="white-space:nowrap;">
                                <button type="button"
                                        class="btn btn-primary btn-small"
                                        onclick="spremiStozerRed(<?= (int)$clan['id'] ?>)">
                                    <i class="fas fa-save"></i> Spremi
                                </button>
                                <button type="button"
                                        class="btn btn-small"
                                        style="background:#fee2e2;color:#991b1b;"
                                        onclick="obrisiStozerRed(<?= (int)$clan['id'] ?>)">
                                    <i class="fas fa-trash"></i> Obriši
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- DODAJ NOVU POZICIJU -->
        <div id="stozer-dodaj-tab" style="display:none;">
            <form method="POST" id="dodajStozerForm">
                <input type="hidden" name="action" value="dodaj_stozer_poziciju">
                <input type="hidden" name="sezona_id" value="<?= $sezona_id ?? 0 ?>">
                <div class="fg">
                    <label>Pozicija *</label>
                    <input type="text" name="pozicija" class="fc" required
                           placeholder="npr. Glavni izbornik, Fizioterapeut...">
                </div>
                <div class="fg">
                    <label>Ime i prezime</label>
                    <input type="text" name="ime_prezime" class="fc"
                           placeholder="Ime i prezime (može se dopuniti kasnije)">
                </div>
                <div class="fg">
                    <label>Redoslijed prikaza</label>
                    <input type="number" name="prioritet" class="fc"
                           value="<?= count($strucni_stozer) + 1 ?>" min="1">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-cancel"
                            onclick="prikaziStozerTab('pregled', document.querySelector('.uspjeh-tab-btn'))">
                        Odustani
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-plus"></i> Dodaj poziciju
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<!-- ── USPJESI ─────────────────────────────────────────────────── -->
<div id="dodajUspjehModal" class="modal">
    <div class="modal-content" style="max-width:820px;">
        <button class="modal-close" onclick="zatvoriModal('dodajUspjehModal')">&times;</button>
        <h3><i class="fas fa-trophy"></i> Uspjesi sportaša</h3>

        <div class="uspjeh-tabs">
            <button type="button" class="uspjeh-tab-btn active" onclick="prikaziUspjehTab('pregled', this)">Pregled</button>
            <button type="button" class="uspjeh-tab-btn" onclick="prikaziUspjehTab('dodaj', this)">+ Dodaj novi</button>
        </div>

        <!-- PREGLED -->
        <div id="uspjeh-pregled-tab">
            <?php if (empty($svi_uspjesi)): ?>
                <p style="text-align:center;padding:24px;color:#94a3b8;">Nema zabilježenih uspjeha</p>
            <?php else: ?>
            <div style="max-height:380px;overflow-y:auto;">
                <table class="uspjeh-table">
                    <thead>
                        <tr><th>Sportaš</th><th>Natjecanje</th><th>Plasman</th><th>Datum</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($svi_uspjesi as $u): ?>
                        <tr>
                            <td><?= htmlspecialchars(($u['ime'] ?? '') . ' ' . ($u['prezime'] ?? '')) ?></td>
                            <td><strong><?= htmlspecialchars($u['natjecanje'] ?? '') ?></strong></td>
                            <td><?= htmlspecialchars($u['medalja'] ?? '—') ?></td>
                            <td style="font-size:0.78rem;color:#64748b;"><?= !empty($u['datum']) ? date('d.m.Y', strtotime($u['datum'])) : '—' ?></td>
                            <td>
                                <form method="POST" onsubmit="return confirm('Obrisati uspjeh?')">
                                    <input type="hidden" name="action" value="obrisi_uspjeh">
                                    <input type="hidden" name="uspjeh_id" value="<?= (int)$u['id'] ?>">
                                    <button type="submit" style="background:#fee2e2;color:#991b1b;border:none;border-radius:6px;padding:4px 10px;cursor:pointer;font-size:0.75rem;font-weight:600;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- DODAJ -->
        <div id="uspjeh-dodaj-tab" style="display:none;">
            <form method="POST" onsubmit="return pripremiMedalju()">
                <input type="hidden" name="action" value="dodaj_uspjeh">
                <input type="hidden" name="sportas_id" id="uspjeh_sportas_id">
                <input type="hidden" name="medalja" id="medalja_hidden">
                <div class="fg">
                    <label>Sportaš</label>
                    <input type="text" id="uspjeh_sportas_ime" class="fc" readonly style="background:#f8fafc;font-weight:600;">
                </div>
                <div class="fg">
                    <label>Natjecanje *</label>
                    <input type="text" name="natjecanje" class="fc" required placeholder="npr. SP 2025, EP 2025">
                </div>
                <div class="form-row">
                    <div class="fg">
                        <label>Plasman / medalja</label>
                        <select id="medalja_select" class="fc" onchange="odaberiMedalju()">
                            <option value="">— Odaberi —</option>
                            <option value="Zlato">🥇 Zlato</option>
                            <option value="Srebro">🥈 Srebro</option>
                            <option value="Bronca">🥉 Bronca</option>
                            <option value="4. mjesto">4. mjesto</option>
                            <option value="5. mjesto">5. mjesto</option>
                            <option value="6. mjesto">6. mjesto</option>
                            <option value="7. mjesto">7. mjesto</option>
                            <option value="8. mjesto">8. mjesto</option>
                            <option value="Četvrtfinale">Četvrtfinale</option>
                            <option value="Polufinale">Polufinale</option>
                            <option value="Finale">Finale</option>
                            <option value="Pobjednik">🏆 Pobjednik</option>
                            <option value="Sudionik">Sudionik</option>
                            <option value="OTHER">✏️ Unesi ručno...</option>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Datum *</label>
                        <input type="date" name="datum" class="fc" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="fg" id="medalja_text_group" style="display:none;">
                    <label>Upiši plasman</label>
                    <input type="text" id="medalja_text" class="fc" placeholder="npr. 10. mjesto, Sudionik...">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-cancel" onclick="prikaziUspjehTab('pregled', document.querySelector('.uspjeh-tab-btn'))">Odustani</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-plus"></i> Dodaj uspjeh</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function prikaziUspjehTab(tab, el) {
    document.getElementById('uspjeh-pregled-tab').style.display = tab === 'pregled' ? 'block' : 'none';
    document.getElementById('uspjeh-dodaj-tab').style.display   = tab === 'dodaj'   ? 'block' : 'none';
    document.querySelectorAll('.uspjeh-tab-btn').forEach(function(b) { b.classList.remove('active'); });
    if (el) el.classList.add('active');
}

function odaberiMedalju() {
    var sel    = document.getElementById('medalja_select');
    var grp    = document.getElementById('medalja_text_group');
    var hidden = document.getElementById('medalja_hidden');
    if (sel.value === 'OTHER') {
        grp.style.display = 'block';
        hidden.value = '';
    } else {
        grp.style.display = 'none';
        hidden.value = sel.value;
    }
}

function pripremiMedalju() {
    var sel    = document.getElementById('medalja_select');
    var txt    = document.getElementById('medalja_text');
    var hidden = document.getElementById('medalja_hidden');
    if (sel.value === 'OTHER') {
        if (!txt.value.trim()) { alert('Unesite plasman!'); return false; }
        hidden.value = txt.value.trim();
    } else if (!sel.value) {
        alert('Odaberite plasman!'); return false;
    } else {
        hidden.value = sel.value;
    }
    return true;
}

// ── STOŽER TAB ──────────────────────────────────────────────────
function prikaziStozerTab(tab, el) {
    document.getElementById('stozer-pregled-tab').style.display = tab === 'pregled' ? 'block' : 'none';
    document.getElementById('stozer-dodaj-tab').style.display   = tab === 'dodaj'   ? 'block' : 'none';
    document.querySelectorAll('#urediStozerModal .uspjeh-tab-btn').forEach(function(b) {
        b.classList.remove('active');
    });
    if (el) el.classList.add('active');
}

// Spremi jedan red (pozicija + ime) AJAX POST
function spremiStozerRed(id) {
    var pozicija = document.getElementById('stozer-pozicija-' + id);
    var ime      = document.getElementById('stozer-ime-' + id);
    if (!pozicija || !pozicija.value.trim()) { alert('Pozicija ne smije biti prazna.'); return; }

    var form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML =
        '<input type="hidden" name="action" value="uredi_stozer_red">' +
        '<input type="hidden" name="stozer_id" value="' + id + '">' +
        '<input type="hidden" name="pozicija" value="' + escHtml(pozicija.value.trim()) + '">' +
        '<input type="hidden" name="ime_prezime" value="' + escHtml(ime ? ime.value.trim() : '') + '">';
    document.body.appendChild(form);
    form.submit();
}

// Obriši red
function obrisiStozerRed(id) {
    if (!confirm('Obrisati ovu poziciju iz stožera?')) return;
    var form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML =
        '<input type="hidden" name="action" value="obrisi_stozer_red">' +
        '<input type="hidden" name="stozer_id" value="' + id + '">';
    document.body.appendChild(form);
    form.submit();
}

function escHtml(s) {
    return s.replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/'/g,'&#39;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

// ── UREDI SPORTAŠA — sezone ──────────────────────────────────────
var _editSportasId = 0;

// Override otvoriUrediSportasa da učita sezone
var _origUrediSportasa = window.otvoriUrediSportasa;
window.otvoriUrediSportasa = function(s) {
    _editSportasId = s.id || 0;
    if (typeof _origUrediSportasa === 'function') _origUrediSportasa(s);
    ucitajSezoneSportasa(_editSportasId);
};

function ucitajSezoneSportasa(sportasId) {
    var el = document.getElementById('edit_sezone_prikaz');
    if (!el || !sportasId) return;
    el.innerHTML = '<span style="color:#94a3b8;">Učitavam...</span>';

    fetch('ajax_get_sezone_sportasa.php?sportas_id=' + sportasId)
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.success && res.sezone && res.sezone.length > 0) {
                el.innerHTML = res.sezone.map(function(sz) {
                    return '<span style="display:inline-flex;align-items:center;gap:6px;background:white;border:1px solid #e2e8f0;border-radius:20px;padding:3px 10px;margin:2px;font-size:0.82rem;">'
                        + '<strong style="color:#002B5C;">' + escHtml(sz.godina) + '</strong>'
                        + '<span style="color:#64748b;">— ' + escHtml(sz.disciplina || '') + '</span>'
                        + '<button type="button" onclick="ukloniIzSezone(' + sportasId + ',' + sz.reprezentacija_id + ')" '
                        + 'style="background:none;border:none;color:#dc2626;cursor:pointer;padding:0 2px;font-size:0.85rem;" title="Ukloni iz sezone">&times;</button>'
                        + '</span>';
                }).join('');
            } else {
                el.innerHTML = '<span style="color:#94a3b8;font-style:italic;">Sportaš nije dodan ni u jednu sezonu</span>';
            }
        })
        .catch(function() {
            el.innerHTML = '<span style="color:#dc2626;">Greška pri učitavanju</span>';
        });
}

function dodajSportasaUSezonu() {
    if (!_editSportasId) return;
    var sezonaId     = document.getElementById('edit_dodaj_sezona_id').value;
    var disciplinaId = document.getElementById('edit_dodaj_disciplina_id').value;
    var kategorija   = document.getElementById('edit_dodaj_kategorija').value;
    if (!sezonaId || !disciplinaId || !kategorija) {
        alert('Odaberi sezonu, disciplinu i kategoriju.');
        return;
    }
    var form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML =
        '<input type="hidden" name="action" value="dodaj_u_reprezentaciju">' +
        '<input type="hidden" name="sportas_id" value="' + _editSportasId + '">' +
        '<input type="hidden" name="sezona_id" value="' + sezonaId + '">' +
        '<input type="hidden" name="kategorija" value="' + escHtml(kategorija) + '">' +
        '<input type="hidden" name="discipline_ids[]" value="' + disciplinaId + '">';
    document.body.appendChild(form);
    form.submit();
}

function ukloniIzSezone(sportasId, reprezentacijaId) {
    if (!confirm('Ukloniti sportaša iz ove sezone/discipline?')) return;
    var form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML =
        '<input type="hidden" name="action" value="ukloni_iz_reprezentacije">' +
        '<input type="hidden" name="reprezentacija_id" value="' + reprezentacijaId + '">';
    document.body.appendChild(form);
    form.submit();
}
</script>