<?php
// index.php - Glavna prijava za državne rekorde
session_start();
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prijava državnog rekorda - HSS</title>
    
    <!-- Alpine.js za reaktivnost -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <!-- html2pdf za generiranje PDF-a -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #f1f5f9;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            color: #1e293b;
        }

        .wrap {
            min-height: 100vh;
            padding: 32px 20px 80px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Header */
        .header {
            background: #002B5C;
            border-radius: 14px;
            padding: 32px 36px;
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }

        .header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: #ffd700;
        }

        .header-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #ffd700;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .header h1 {
            font-size: clamp(20px, 3.5vw, 30px);
            font-weight: 700;
            color: #fff;
        }

        .header h1 span {
            color: #ffd700;
        }

        .header-sub {
            margin-top: 6px;
            font-size: 12px;
            color: rgba(255,255,255,0.4);
            letter-spacing: 1.5px;
        }

        /* Sekcije */
        .section {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 24px 28px;
            margin-bottom: 20px;
            transition: box-shadow 0.2s;
        }

        .section:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 10px;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            color: #002B5C;
            margin-bottom: 20px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-title::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e2e8f0;
        }

        /* Grid */
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 16px;
        }

        .grid-3 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 16px;
        }

        /* Form elementi */
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-group label {
            font-size: 11px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: 600;
        }

        .form-group input,
        .form-group select {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 13px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.2s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #ffd700;
            box-shadow: 0 0 0 3px rgba(255,215,0,0.1);
            background: #fff;
        }

        /* Tablice za natjecatelje */
        .competitors-table {
            overflow-x: auto;
        }

        .comp-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 10px;
            overflow: hidden;
        }

        .comp-table th {
            background: #002B5C;
            color: #ffd700;
            padding: 12px;
            font-size: 10px;
            letter-spacing: 2px;
            text-transform: uppercase;
            text-align: left;
            font-weight: 600;
        }

        .comp-table td {
            padding: 10px;
            border-bottom: 1px solid #e2e8f0;
        }

        .comp-table input,
        .comp-table select {
            width: 100%;
            padding: 8px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            font-size: 13px;
        }

        /* Pill stilovi */
        .pills-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .pill {
            position: relative;
        }

        .pill input {
            display: none;
        }

        .pill label {
            display: inline-block;
            padding: 8px 16px;
            border: 1.5px solid #e2e8f0;
            border-radius: 100px;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
            background: #f8fafc;
            color: #64748b;
        }

        .pill input:checked + label {
            background: #002B5C;
            color: #ffd700;
            border-color: #002B5C;
        }

        /* Toggle segment */
        .seg-toggle {
            display: inline-flex;
            border: 1.5px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 20px;
        }

        .seg-btn {
            padding: 10px 24px;
            background: #f8fafc;
            border: none;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            cursor: pointer;
            transition: all 0.2s;
        }

        .seg-btn.active {
            background: #002B5C;
            color: #ffd700;
        }

        /* Rezultati */
        .results-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .result-category {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }

        .result-header {
            background: #002B5C;
            color: #ffd700;
            padding: 10px 16px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .result-items {
            padding: 8px;
        }

        .result-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px;
            cursor: pointer;
            border-radius: 6px;
            transition: background 0.2s;
        }

        .result-row:hover {
            background: rgba(0,43,92,0.05);
        }

        .custom-check {
            width: 18px;
            height: 18px;
            border: 2px solid #cbd5e1;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .custom-check.on {
            background: #002B5C;
            border-color: #002B5C;
        }

        .custom-check.on::after {
            content: '✓';
            color: #ffd700;
            font-size: 11px;
        }

        .result-label {
            flex: 1;
            font-size: 13px;
        }

        .result-input {
            width: 80px;
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            text-align: center;
        }

        /* Gumb */
        .submit-area {
            margin-top: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .submit-btn {
            background: #002B5C;
            color: #ffd700;
            padding: 14px 36px;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,43,92,0.2);
        }

        .info-text {
            font-size: 11px;
            color: #94a3b8;
            line-height: 1.6;
        }

        /* Error box */
        .error-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 20px;
            color: #991b1b;
        }

        .error-box ul {
            margin-left: 20px;
            margin-top: 5px;
        }

        @media (max-width: 768px) {
            .section {
                padding: 16px;
            }
            
            .submit-area {
                flex-direction: column;
                align-items: stretch;
            }
            
            .submit-btn {
                justify-content: center;
            }
        }
    </style>
</head>
<body>

<div x-data="recordApp()" x-init="init()" class="wrap">
    <div class="container">
        
        <!-- Header -->
        <div class="header">
            <div class="header-badge">🏹 HSS - HRVATSKI STRELIČARSKI SAVEZ</div>
            <h1>Prijava <span>državnog rekorda</span></h1>
            <div class="header-sub">Službeni obrazac za prijavu rekordnih rezultata</div>
        </div>

        <!-- Error messages -->
        <div x-show="errors.length" class="error-box">
            <strong>❌ Potrebno je ispraviti sljedeće greške:</strong>
            <ul>
                <template x-for="err in errors">
                    <li x-text="err"></li>
                </template>
            </ul>
        </div>

        <!-- Natjecanje -->
        <div class="section">
            <div class="section-title">📅 Podaci o natjecanju</div>
            <div class="grid-2">
                <div class="form-group">
                    <label>Naziv natjecanja *</label>
                    <input type="text" x-model="comp.naziv" placeholder="npr. Prvenstvo Hrvatske">
                </div>
                <div class="form-group">
                    <label>Vrsta natjecanja *</label>
                    <input type="text" x-model="comp.vrsta" placeholder="npr. Prvenstvo, Kup, Memorijal">
                </div>
                <div class="form-group">
                    <label>Mjesto održavanja *</label>
                    <input type="text" x-model="comp.mjesto" placeholder="Grad, dvorana/streljana">
                </div>
                <div class="form-group">
                    <label>Datum održavanja *</label>
                    <input type="date" x-model="comp.datum">
                </div>
            </div>
        </div>

        <!-- Natjecatelji -->
        <div class="section">
            <div class="section-title">👥 Natjecatelji</div>
            
            <!-- Toggle pojedinačno/ekipno -->
            <div class="seg-toggle">
                <button type="button" class="seg-btn" :class="{'active': resultType === 'pojed'}" 
                        @click="resultType = 'pojed'">Pojedinačno</button>
                <button type="button" class="seg-btn" :class="{'active': resultType === 'ekipno'}" 
                        @click="resultType = 'ekipno'">Ekipno (3 natjecatelja)</button>
            </div>

            <div class="competitors-table">
                <table class="comp-table">
                    <thead>
                        <tr>
                            <th>Podaci</th>
                            <template x-for="(comp, idx) in visibleCompetitors">
                                <th x-text="resultType === 'pojed' ? 'Natjecatelj' : 'Natjecatelj ' + (idx + 1)"></th>
                            </template>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="field in competitorFields">
                            <tr>
                                <td style="background:#f8fafc; font-weight:600;">
                                    <span x-text="field.label"></span>
                                </td>
                                <template x-for="(comp, idx) in visibleCompetitors">
                                    <td>
                                        <input x-if="field.type !== 'select' && field.type !== 'date'" 
                                               type="text" 
                                               :placeholder="field.placeholder"
                                               x-model="competitors[idx][field.key]">
                                        <select x-if="field.type === 'select'" 
                                                x-model="competitors[idx][field.key]">
                                            <option value="">Odaberite</option>
                                            <option value="Muški">Muški</option>
                                            <option value="Ženski">Ženski</option>
                                        </select>
                                        <input x-if="field.type === 'date'" 
                                               type="date"
                                               x-model="competitors[idx][field.key]">
                                    </td>
                                </template>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Stil i kategorija -->
        <div class="section">
            <div class="section-title">🏹 Tehnički podaci</div>
            <div class="grid-2">
                <div>
                    <div class="form-group" style="margin-bottom: 15px;">
                        <label>Stil luka *</label>
                        <div class="pills-group">
                            <template x-for="s in STYLES">
                                <div class="pill">
                                    <input type="radio" :id="'stil_'+s.id" :value="s.id" x-model="stil">
                                    <label :for="'stil_'+s.id" x-text="s.label"></label>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
                <div>
                    <div class="form-group">
                        <label>Dobna kategorija *</label>
                        <div class="pills-group">
                            <template x-for="cat in CATEGORIES">
                                <div class="pill">
                                    <input type="radio" :id="'kat_'+cat.id" :value="cat.id" x-model="kategorija">
                                    <label :for="'kat_'+cat.id" x-text="cat.label"></label>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rezultati -->
        <div class="section">
            <div class="section-title">📊 Odabir rezultata</div>
            
            <div class="results-grid">
                <!-- INDOOR -->
                <div class="result-category">
                    <div class="result-header">Dvoranski formati</div>
                    <div class="result-items">
                        <template x-for="f in INDOOR">
                            <div class="result-row" @click="toggleResult(f.id)">
                                <div :class="'custom-check ' + (results[f.id] ? 'on' : '')"></div>
                                <span class="result-label" x-text="f.label"></span>
                                <input x-show="results[f.id]" type="number" 
                                       class="result-input" placeholder="krugovi"
                                       x-model="results[f.id].rounds" @click.stop>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- OUTDOOR -->
                <div class="result-category">
                    <div class="result-header">Vanjski formati</div>
                    <div class="result-items">
                        <template x-for="pair in OUTDOOR_PAIRS">
                            <template x-for="f in pair">
                                <div class="result-row" @click="toggleResult(f.id)">
                                    <div :class="'custom-check ' + (results[f.id] ? 'on' : '')"></div>
                                    <span class="result-label" x-text="f.label"></span>
                                    <input x-show="results[f.id]" type="number" 
                                           class="result-input" placeholder="krugovi"
                                           x-model="results[f.id].rounds" @click.stop>
                                </div>
                            </template>
                        </template>
                    </div>
                </div>

                <!-- DISTANCE -->
                <div class="result-category">
                    <div class="result-header">Udaljenosti</div>
                    <div class="result-items">
                        <template x-for="d in DISTANCES">
                            <div class="result-row" @click="toggleResult(d.id)">
                                <div :class="'custom-check ' + (results[d.id] ? 'on' : '')"></div>
                                <span class="result-label" x-text="d.label"></span>
                                <input x-show="results[d.id]" type="number" 
                                       class="result-input" placeholder="krugovi"
                                       x-model="results[d.id].rounds" @click.stop>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Submit -->
        <div class="submit-area">
            <div class="info-text">
                💡 Nakon generiranja PDF-a, ispišite ga, potpišite i pošaljite skenirano na:<br>
                <strong>tehnicko@archery.hr</strong>
            </div>
            <button class="submit-btn" @click="generatePDF">
                📄 Generiraj PDF za ispis
            </button>
        </div>

    </div>
</div>

<script>
function recordApp() {
    return {
        // Podaci
        comp: { naziv: '', vrsta: '', mjesto: '', datum: '' },
        competitors: [],
        stil: '',
        kategorija: '',
        resultType: 'pojed',
        results: {},
        errors: [],
        
        // Konstante
        STYLES: [
            { id: 'rb', label: 'Zakrivljeni luk (RB)' },
            { id: 'tb', label: 'Tradicionalni luk (TB)' },
            { id: 'cu', label: 'Složeni luk (CU)' },
            { id: 'lb', label: 'Dugi luk (LB)' },
            { id: 'bb', label: 'Goli luk (BB)' }
        ],
        
        CATEGORIES: [
            { id: 'u11', label: 'U11' },
            { id: 'u13', label: 'U13' },
            { id: 'u15', label: 'U15' },
            { id: 'u18', label: 'U18' },
            { id: 'u21', label: 'U21' },
            { id: 'wm', label: 'W/M (Seniori)' },
            { id: '50+', label: '50+' }
        ],
        
        INDOOR: [
            { id: 'wa2x25', label: 'WA 2 x 25 m' },
            { id: 'wa2x18', label: 'WA 2 x 18 m' },
            { id: 'wa2x2518', label: 'WA 2×25 m + 2×18 m' },
            { id: 'two12', label: '2 x 12 m' }
        ],
        
        OUTDOOR_PAIRS: [
            [{ id: 'wa1440', label: 'WA 1440' }, { id: 'wa1440d', label: 'Dvostruko WA 1440' }],
            [{ id: 'wa720', label: 'WA 720' }, { id: 'wa720d', label: 'Dvostruko WA 720' }],
            [{ id: 'wa2x5080', label: 'WA 2 x 50 (80 cm)' }, { id: 'elim15', label: '15 Elimination Match' }],
            [{ id: 'wa2x50122', label: 'WA 2 x 50 (122 cm)' }, { id: 'elim16', label: '16 Elimination Match' }],
            [{ id: 'wa900', label: 'WA 900' }, { id: 'team24', label: '24 Team Match' }]
        ],
        
        DISTANCES: [
            { id: 'ukupno', label: 'UKUPNO' },
            { id: 'd15', label: '15 m' }, { id: 'd18', label: '18 m' },
            { id: 'd20', label: '20 m' }, { id: 'd25', label: '25 m' },
            { id: 'd30', label: '30 m' }, { id: 'd40', label: '40 m' },
            { id: 'd50', label: '50 m' }, { id: 'd60', label: '60 m' },
            { id: 'd70', label: '70 m' }, { id: 'd90', label: '90 m' }
        ],
        
        competitorFields: [
            { key: 'prezime', label: 'Prezime', placeholder: 'Prezime' },
            { key: 'ime', label: 'Ime', placeholder: 'Ime' },
            { key: 'klub', label: 'Klub', placeholder: 'Naziv kluba' },
            { key: 'spol', label: 'Spol', type: 'select' },
            { key: 'dob', label: 'Datum rođenja', type: 'date' },
            { key: 'reg', label: 'Reg. broj', placeholder: 'XXXXXXXX' }
        ],
        
        // Computed
        get visibleCompetitors() {
            return this.resultType === 'pojed' ? [this.competitors[0]] : this.competitors.slice(0, 3);
        },
        
        // Init
        init() {
            this.competitors = Array.from({ length: 3 }, () => ({
                prezime: '', ime: '', klub: '', spol: '', dob: '', reg: ''
            }));
        },
        
        // Toggle rezultat
        toggleResult(id) {
            if (this.results[id]) {
                delete this.results[id];
            } else {
                this.results[id] = { rounds: '' };
            }
            this.results = { ...this.results };
        },
        
        // Validacija
        validate() {
            let errs = [];
            
            if (!this.comp.naziv.trim()) errs.push('Naziv natjecanja je obavezan');
            if (!this.comp.mjesto.trim()) errs.push('Mjesto je obavezno');
            if (!this.comp.datum) errs.push('Datum je obavezan');
            
            const first = this.competitors[0];
            if (!first.prezime.trim() || !first.ime.trim()) {
                errs.push('Prezime i ime prvog natjecatelja su obavezni');
            }
            
            if (!this.stil) errs.push('Odaberite stil luka');
            if (!this.kategorija) errs.push('Odaberite kategoriju');
            
            if (Object.keys(this.results).length === 0) {
                errs.push('Odaberite barem jedan rezultat');
            }
            
            return errs;
        },
        
        // Helper za labelu
        getStyleLabel() {
            const s = this.STYLES.find(s => s.id === this.stil);
            return s ? s.label : '—';
        },
        
        getCategoryLabel() {
            const c = this.CATEGORIES.find(c => c.id === this.kategorija);
            return c ? c.label : '—';
        },
        
        // Generiranje PDF-a
        generatePDF() {
            this.errors = this.validate();
            if (this.errors.length) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }
            
            const visibleComps = this.visibleCompetitors;
            const selectedResults = Object.entries(this.results);
            
            const html = `
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset="UTF-8">
                    <title>Prijava rekorda - ${this.comp.naziv}</title>
                    <style>
                        * { margin: 0; padding: 0; box-sizing: border-box; }
                        body {
                            font-family: Arial, Helvetica, sans-serif;
                            font-size: 11px;
                            padding: 15mm;
                            background: white;
                        }
                        .header {
                            background: #002B5C;
                            color: white;
                            padding: 15px 20px;
                            border-radius: 8px;
                            margin-bottom: 20px;
                        }
                        .header h1 { color: #ffd700; font-size: 18px; margin-bottom: 5px; }
                        .section {
                            margin-bottom: 20px;
                            border: 1px solid #ddd;
                            border-radius: 8px;
                            overflow: hidden;
                        }
                        .section-title {
                            background: #002B5C;
                            color: #ffd700;
                            padding: 8px 12px;
                            font-size: 10px;
                            font-weight: bold;
                            text-transform: uppercase;
                        }
                        table {
                            width: 100%;
                            border-collapse: collapse;
                        }
                        th, td {
                            padding: 8px 10px;
                            text-align: left;
                            border-bottom: 1px solid #eee;
                        }
                        th {
                            background: #f5f5f5;
                            font-weight: bold;
                        }
                        .signatures {
                            margin-top: 30px;
                            display: flex;
                            justify-content: space-between;
                        }
                        .signature {
                            text-align: center;
                            width: 200px;
                        }
                        .signature-line {
                            border-top: 1px solid black;
                            margin: 20px 0 5px;
                        }
                        .footer {
                            margin-top: 30px;
                            font-size: 9px;
                            color: #666;
                            text-align: center;
                            border-top: 1px solid #ddd;
                            padding-top: 15px;
                        }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <h1>Hrvatski streličarski savez</h1>
                        <p>Prijava državnog rekorda</p>
                    </div>
                    
                    <div class="section">
                        <div class="section-title">Podaci o natjecanju</div>
                        <table>
                             <tr><th style="width:150px">Naziv:</th><td>${this.escapeHtml(this.comp.naziv)}</td>
                                 <th>Vrsta:</th><td>${this.escapeHtml(this.comp.vrsta)}</td></tr>
                             <tr><th>Mjesto:</th><td>${this.escapeHtml(this.comp.mjesto)}</td>
                                 <th>Datum:</th><td>${this.escapeHtml(this.comp.datum)}</td></tr>
                        </table>
                    </div>
                    
                    <div class="section">
                        <div class="section-title">Natjecatelji (${this.resultType === 'pojed' ? 'Pojedinačno' : 'Ekipno'})</div>
                        <table>
                            <thead>
                                <tr><th></th>
                                    ${visibleComps.map((_, i) => `<th>${this.resultType === 'pojed' ? 'Natjecatelj' : `Natjecatelj ${i+1}`}</th>`).join('')}
                                </tr>
                            </thead>
                            <tbody>
                                ${this.competitorFields.map(field => `
                                    <tr>
                                        <th>${field.label}</th>
                                        ${visibleComps.map(c => `<td>${this.escapeHtml(c[field.key] || '—')}</td>`).join('')}
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="section">
                        <div class="section-title">Tehnički podaci</div>
                        <table>
                             <tr><th style="width:150px">Stil luka:</th><td>${this.getStyleLabel()}</td>
                                 <th>Kategorija:</th><td>${this.getCategoryLabel()}</td></tr>
                        </table>
                    </div>
                    
                    <div class="section">
                        <div class="section-title">Rezultati</div>
                        <table>
                            <thead><tr><th>Format / Udaljenost</th><th style="width:100px">Broj krugova</th></tr></thead>
                            <tbody>
                                ${selectedResults.length ? selectedResults.map(([id, val]) => {
                                    let label = id;
                                    const indoor = this.INDOOR.find(f => f.id === id);
                                    if (indoor) label = indoor.label;
                                    const outdoor = this.OUTDOOR_PAIRS.flat().find(f => f.id === id);
                                    if (outdoor) label = outdoor.label;
                                    const dist = this.DISTANCES.find(d => d.id === id);
                                    if (dist) label = dist.label;
                                    return `<tr><td>${label}</td><td style="text-align:center">${val.rounds || '—'}</td></tr>`;
                                }).join('') : '<tr><td colspan="2" style="text-align:center">Nema odabranih rezultata</td></tr>'}
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="signatures">
                        <div class="signature">
                            <div class="signature-line"></div>
                            <div>Potpis natjecatelja</div>
                        </div>
                        <div class="signature">
                            <div class="signature-line"></div>
                            <div>Ovjera kluba</div>
                        </div>
                        <div class="signature">
                            <div class="signature-line"></div>
                            <div>Datum</div>
                        </div>
                    </div>
                    
                    <div class="footer">
                        <p>Popunjeni obrazac poslati na e-mail: tehnicko@archery.hr</p>
                        <p>Hrvatski streličarski savez | Generirano: ${new Date().toLocaleString('hr-HR')}</p>
                    </div>
                    
                    <script>
                        window.onload = function() { window.print(); };
                    <\/script>
                </body>
                </html>
            `;
            
            const win = window.open('', '_blank');
            win.document.write(html);
            win.document.close();
        },
        
        escapeHtml(str) {
            if (!str) return '';
            return str.replace(/[&<>]/g, function(m) {
                if (m === '&') return '&amp;';
                if (m === '<') return '&lt;';
                if (m === '>') return '&gt;';
                return m;
            });
        }
    }
}
</script>

</body>
</html>