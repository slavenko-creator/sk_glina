<?php
// src/modules/prijava/views/korak2.php - Odabir kluba

$klubovi = getData(API_KLUBOVI)['data'] ?? [];
?>

<h1><?= __('Odabir kluba') ?></h1>
<p><strong><?= $_SESSION['natjecanje_naziv'] ?? '' ?></strong></p>

<div class="tabs">
    <button class="tab active" onclick="otvoriTab('domaci')">🇭🇷 <?= __('Domaći') ?></button>
    <button class="tab" onclick="otvoriTab('strani')">🌍 <?= __('Strani') ?></button>
</div>

<!-- Domaći tab -->
<div id="tab-domaci" class="tab-content active">
    <form method="post">
        <input type="hidden" name="akcija" value="odaberi_klub_domaci">
        <div class="form-group">
            <label><?= __('Klub') ?>:</label>
            <select name="klub_id" required>
                <option value="">-- <?= __('Odaberi') ?> --</option>
                <?php foreach ($klubovi as $k): ?>
                <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['naziv']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Email:</label>
            <input type="email" name="email" required>
        </div>
        <button type="submit" class="btn btn-primary"><?= __('Nastavi') ?></button>
        <a href="/prijava.php?reset=1"><?= __('Odustani') ?></a>
    </form>
</div>

<!-- Strani tab (EN) -->
<div id="tab-strani" class="tab-content">
    <form method="post">
        <input type="hidden" name="akcija" value="odaberi_klub_strani">
        <div class="form-group">
            <label>First Name *</label>
            <input type="text" name="first_name" required>
        </div>
        <div class="form-group">
            <label>Last Name *</label>
            <input type="text" name="last_name" required>
        </div>
        <div class="form-group">
            <label>Email *</label>
            <input type="email" name="email" required>
        </div>
        <div class="form-group">
            <label>Country *</label>
            <input type="text" name="country" required>
        </div>
        <div class="form-group">
            <label>Club / Organization</label>
            <input type="text" name="club">
        </div>
        <button type="submit" class="btn btn-primary">Continue</button>
        <a href="/prijava.php?reset=1">Cancel</a>
    </form>
</div>

<script>
function otvoriTab(tab) {
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    
    if (tab === 'domaci') {
        document.querySelectorAll('.tab')[0].classList.add('active');
        document.getElementById('tab-domaci').classList.add('active');
    } else {
        document.querySelectorAll('.tab')[1].classList.add('active');
        document.getElementById('tab-strani').classList.add('active');
    }
}
</script>