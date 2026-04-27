<?php
// src/modules/prijava/views/korak3.php - Unos natjecatelja

$domaci = $_SESSION['tip_prijave'] === 'domaci';

if ($domaci) {
    $data = getData(API_CLANOVI);
    $clanovi = array_filter($data['data'] ?? [], function($c) {
        return $c['klub_id'] == $_SESSION['klub_id'];
    });
}
?>

<h1><?= $domaci ? __('Unos natjecatelja') : 'Enter competitors' ?></h1>

<div class="card">
    <p><strong><?= __('Natjecanje') ?>:</strong> <?= $_SESSION['natjecanje_naziv'] ?></p>
    
    <?php if ($domaci): ?>
        <p><strong><?= __('Klub') ?>:</strong> <?= $_SESSION['klub_naziv'] ?> (<?= $_SESSION['klub_id'] ?>)</p>
    <?php else: ?>
        <p><strong>Applicant:</strong> <?= $_SESSION['strani_ime'] ?> <?= $_SESSION['strani_prezime'] ?></p>
        <p><strong>Country:</strong> <?= $_SESSION['strani_drzava'] ?></p>
    <?php endif; ?>
    
    <p><strong>Email:</strong> <?= $_SESSION['email'] ?></p>
</div>

<div class="card">
    <h3><?= $domaci ? __('Dodaj natjecatelja') : 'Add competitor' ?></h3>
    
    <?php if ($domaci && !empty($clanovi)): ?>
    <div class="form-group">
        <label><?= __('Brzi odabir') ?>:</label>
        <select id="brzi" style="width:400px" onchange="popuniBrzi(this)">
            <option value="">-- <?= __('Odaberi') ?> --</option>
            <?php foreach ($clanovi as $c): ?>
            <option value="<?= $c['id'] ?>"
                data-ime="<?= htmlspecialchars($c['ime']) ?>"
                data-prezime="<?= htmlspecialchars($c['prezime']) ?>"
                data-licenca="<?= $c['broj_licence'] ?>"
                data-rok="<?= $c['rok_lijecnickog'] ?? '' ?>"
                data-spol="<?= $c['spol'] ?>">
                <?= $c['ime'] ?> <?= $c['prezime'] ?> (<?= $c['broj_licence'] ?>)
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php endif; ?>

    <div class="form-group">
        <label><?= $domaci ? __('Ime') : 'First Name' ?> *</label>
        <input type="text" id="ime">
    </div>
    
    <div class="form-group">
        <label><?= $domaci ? __('Prezime') : 'Last Name' ?> *</label>
        <input type="text" id="prezime">
    </div>
    
    <?php if ($domaci): ?>
        <div class="form-group">
            <label><?= __('Spol') ?>:</label>
            <span id="spol_prikaz">-</span>
            <input type="hidden" id="spol">
        </div>
    <?php else: ?>
        <div class="form-group">
            <label>Gender *</label>
            <select id="spol" onchange="prikaziKategorije(this.value)">
                <option value="">-- Select --</option>
                <option value="M">Male</option>
                <option value="Ž">Female</option>
            </select>
        </div>
        <div class="form-group">
            <label>Date of Birth *</label>
            <input type="date" id="datum">
        </div>
    <?php endif; ?>
    
    <div class="form-group">
        <label><?= __('Stil') ?> *</label>
        <select id="stil">
            <option value="">-- <?= __('Odaberi') ?> --</option>
            <option>RECURVE</option>
            <option>COMPOUND</option>
            <option>BAREBOW</option>
            <option>LONGBOW</option>
            <option>TRADITIONAL</option>
            <option>HUNTER</option>
        </select>
    </div>
    
    <div class="form-group">
        <label><?= __('Kategorija') ?> *</label>
        <select id="kategorija"></select>
    </div>
    
    <?php if (!$domaci): ?>
    <div class="form-group">
        <label>Club</label>
        <input type="text" id="klub_strani" value="<?= $_SESSION['strani_klub'] ?? '' ?>">
    </div>
    <div class="form-group">
        <label>Country *</label>
        <input type="text" id="drzava" value="<?= $_SESSION['strani_drzava'] ?? '' ?>" required>
    </div>
    <?php endif; ?>
    
    <div class="form-group">
        <label><?= __('Licenca') ?> <?= $domaci ? '*' : '' ?></label>
        <input type="text" id="licenca">
    </div>
    
    <button onclick="dodajNatjecatelja()" class="btn btn-primary">
        ➕ <?= $domaci ? __('Dodaj natjecatelja') : 'Add competitor' ?>
    </button>
</div>

<h3><?= $domaci ? __('Prijavljeni') : 'Registered' ?> (<span id="broj">0</span>)</h3>
<div id="warning" class="warning" style="display:none"></div>

<table>
    <thead>
        <tr>
            <th><?= __('Ime') ?></th>
            <th><?= __('Prezime') ?></th>
            <th><?= __('Spol') ?></th>
            <?php if (!$domaci): ?>
            <th><?= __('Datum') ?></th>
            <th><?= __('Klub') ?></th>
            <th><?= __('Država') ?></th>
            <?php endif; ?>
            <th><?= __('Stil') ?></th>
            <th><?= __('Kategorija') ?></th>
            <th><?= __('Licenca') ?></th>
            <th><?= __('Liječnički') ?></th>
            <th><?= __('Akcija') ?></th>
        </tr>
    </thead>
    <tbody id="tablica"></tbody>
</table>

<p style="margin-top:20px">
    <a href="/prijava.php?reset=1" class="btn" style="background:#ffc107">← <?= __('Odustani') ?></a>
    <button onclick="posaljiPrijavu()" class="btn btn-primary" style="background:#28a745; margin-left:10px">
        📨 <?= $domaci ? __('Pošalji prijavu') : 'Send registration' ?>
    </button>
</p>

<script>
let natjecatelji = [];
let editIndex = -1;
const domaci = <?= $domaci ? 'true' : 'false' ?>;

const kategorije = {
    'M': ['U11M','U13M','U15M','U18M','U21M','SENIORI','U50M'],
    'Ž': ['U11W','U13W','U15W','U18W','U21W','SENIORKE','U50W']
};

function popuniBrzi(select) {
    let opt = select.options[select.selectedIndex];
    if (!opt.value) return;
    
    document.getElementById('ime').value = opt.dataset.ime;
    document.getElementById('prezime').value = opt.dataset.prezime;
    document.getElementById('licenca').value = opt.dataset.licenca;
    
    if (opt.dataset.spol) {
        document.getElementById('spol').value = opt.dataset.spol;
        document.getElementById('spol_prikaz').innerHTML = opt.dataset.spol === 'M' ? 'M' : 'Ž';
        prikaziKategorije(opt.dataset.spol);
    }
}

function prikaziKategorije(spol) {
    let select = document.getElementById('kategorija');
    if (!select) return;
    
    select.innerHTML = '<option value="">-- Select --</option>';
    if (spol && kategorije[spol]) {
        kategorije[spol].forEach(k => {
            select.innerHTML += `<option value="${k}">${k}</option>`;
        });
    }
}

function statusLijecnickog(rok) {
    if (!rok || rok === '0000-00-00') return 'NEPOZNATO';
    return new Date(rok) < new Date() ? 'ISTEKLA' : 'VAŽEĆA';
}

function dodajNatjecatelja() {
    let ime = document.getElementById('ime').value.trim();
    let prezime = document.getElementById('prezime').value.trim();
    let spol = document.getElementById('spol').value;
    let stil = document.getElementById('stil').value;
    let kat = document.getElementById('kategorija').value;
    let licenca = document.getElementById('licenca').value.trim();
    
    if (!ime || !prezime || !spol || !stil || !kat) {
        alert(domaci ? 'Sva polja su obavezna!' : 'All fields are required!');
        return;
    }
    
    // Provjera duplikata
    for (let n of natjecatelji) {
        if (n.ime.toLowerCase() === ime.toLowerCase() && 
            n.prezime.toLowerCase() === prezime.toLowerCase() && 
            n.stil === stil) {
            alert(domaci ? 'Duplikat!' : 'Duplicate!');
            return;
        }
    }
    
    let novi = { ime, prezime, spol, stil, kategorija: kat, licenca };
    
    if (domaci) {
        let opt = document.getElementById('brzi')?.selectedOptions[0];
        novi.rok_lijecnickog = opt?.dataset.rok || '';
        novi.status_lijecnickog = statusLijecnickog(novi.rok_lijecnickog);
    } else {
        let datum = document.getElementById('datum').value;
        let drzava = document.getElementById('drzava').value;
        let klub = document.getElementById('klub_strani').value;
        
        if (!datum || !drzava) {
            alert('Date of birth and country are required!');
            return;
        }
        
        novi.datum_rodjenja = datum;
        novi.klub = klub;
        novi.drzava = drzava;
        novi.status_lijecnickog = 'NEPOZNATO';
    }
    
    if (editIndex === -1) {
        natjecatelji.push(novi);
    } else {
        natjecatelji[editIndex] = novi;
        editIndex = -1;
    }
    
    // Reset forme
    document.getElementById('ime').value = '';
    document.getElementById('prezime').value = '';
    document.getElementById('licenca').value = '';
    document.getElementById('stil').value = '';
    if (!domaci) document.getElementById('datum').value = '';
    document.getElementById('kategorija').innerHTML = '<option value="">-- Select --</option>';
    if (domaci) {
        document.getElementById('spol').value = '';
        document.getElementById('spol_prikaz').innerHTML = '-';
        document.getElementById('brzi').value = '';
    } else {
        document.getElementById('spol').value = '';
    }
    
    prikaziTablicu();
}

function prikaziTablicu() {
    let tbody = document.getElementById('tablica');
    let broj = document.getElementById('broj');
    let warning = document.getElementById('warning');
    let nevaljani = [];
    
    broj.innerHTML = natjecatelji.length;
    
    if (natjecatelji.length === 0) {
        tbody.innerHTML = '<tr><td colspan="' + (domaci ? 8 : 11) + '">Nema</td></tr>';
        warning.style.display = 'none';
        return;
    }
    
    let html = '';
    for (let i = 0; i < natjecatelji.length; i++) {
        let n = natjecatelji[i];
        
        if (n.status_lijecnickog === 'ISTEKLA') {
            nevaljani.push(n.ime + ' ' + n.prezime);
        }
        
        html += '<tr>';
        html += '<td>' + n.ime + '</td>';
        html += '<td>' + n.prezime + '</td>';
        html += '<td>' + (n.spol === 'M' ? '♂' : '♀') + '</td>';
        
        if (!domaci) {
            html += '<td>' + (n.datum_rodjenja || '-') + '</td>';
            html += '<td>' + (n.klub || '-') + '</td>';
            html += '<td>' + (n.drzava || '-') + '</td>';
        }
        
        html += '<td>' + n.stil + '</td>';
        html += '<td>' + n.kategorija + '</td>';
        html += '<td>' + (n.licenca || '-') + '</td>';
        html += '<td>' + n.status_lijecnickog + '</td>';
        html += '<td><button onclick="uredi(' + i + ')">✏️</button> <button onclick="obrisi(' + i + ')">🗑️</button></td>';
        html += '</tr>';
    }
    
    tbody.innerHTML = html;
    
    if (nevaljani.length > 0) {
        warning.innerHTML = '<strong>⚠️ ' + (domaci ? 'Istekli liječnički:' : 'Expired medical:') + '</strong> ' + nevaljani.join(', ');
        warning.style.display = 'block';
    } else {
        warning.style.display = 'none';
    }
}

function uredi(index) {
    let n = natjecatelji[index];
    
    document.getElementById('ime').value = n.ime;
    document.getElementById('prezime').value = n.prezime;
    document.getElementById('spol').value = n.spol;
    document.getElementById('stil').value = n.stil;
    document.getElementById('licenca').value = n.licenca || '';
    
    if (!domaci) {
        document.getElementById('datum').value = n.datum_rodjenja || '';
        document.getElementById('klub_strani').value = n.klub || '';
        document.getElementById('drzava').value = n.drzava || '';
    }
    
    if (domaci) {
        document.getElementById('spol_prikaz').innerHTML = n.spol === 'M' ? 'M' : 'Ž';
    }
    
    prikaziKategorije(n.spol);
    document.getElementById('kategorija').value = n.kategorija;
    
    editIndex = index;
}

function obrisi(index) {
    if (confirm(domaci ? 'Sigurno?' : 'Are you sure?')) {
        natjecatelji.splice(index, 1);
        prikaziTablicu();
    }
}

function posaljiPrijavu() {
    if (natjecatelji.length === 0) {
        alert(domaci ? 'Dodajte barem jednog natjecatelja!' : 'Add at least one competitor!');
        return;
    }
    
    // Provjera duplikata
    for (let i = 0; i < natjecatelji.length; i++) {
        for (let j = i + 1; j < natjecatelji.length; j++) {
            if (natjecatelji[i].ime.toLowerCase() === natjecatelji[j].ime.toLowerCase() &&
                natjecatelji[i].prezime.toLowerCase() === natjecatelji[j].prezime.toLowerCase() &&
                natjecatelji[i].stil === natjecatelji[j].stil) {
                alert(domaci ? 'Duplikat!' : 'Duplicate!');
                return;
            }
        }
    }
    
    let nevaljani = natjecatelji.filter(n => n.status_lijecnickog === 'ISTEKLA');
    
    if (nevaljani.length > 0) {
        let msg = domaci 
            ? 'Ima isteklih liječničkih. Svejedno poslati?' 
            : 'Some medical certificates are expired. Send anyway?';
        if (!confirm(msg)) return;
    }
    
    let form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="akcija" value="spremi_prijavu">
        <input type="hidden" name="natjecatelji" value='${JSON.stringify(natjecatelji)}'>
        <input type="hidden" name="nevaljani_lijecnicki" value='${JSON.stringify(nevaljani)}'>
    `;
    document.body.appendChild(form);
    form.submit();
}
</script>