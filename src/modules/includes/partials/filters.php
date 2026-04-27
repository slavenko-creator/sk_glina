<!-- src/modules/includes/partials/filters.php -->
<div id="filtersPanel" class="filters-panel" style="display:none;">
    <form method="get">
        <!-- Zadrži ostale GET parametre osim filtera -->
        <?php if (isset($_GET['page'])): ?>
            <input type="hidden" name="page" value="1">
        <?php endif; ?>

        <div class="filter-group">
            <label>Status</label>
            <select name="status" class="fc">
                <option value="">Sve</option>
                <option value="published" <?= (($_GET['status'] ?? '') === 'published') ? 'selected' : '' ?>>Objavljeno</option>
                <option value="draft"     <?= (($_GET['status'] ?? '') === 'draft')     ? 'selected' : '' ?>>Skica</option>
            </select>
        </div>

        <div class="filter-group">
            <label>Kategorija</label>
            <select name="category" class="fc">
                <option value="">Sve</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>"
                        <?= (($_GET['category'] ?? '') === $cat) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label>Pretraga</label>
            <input type="text" name="search" class="fc"
                   value="<?= htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="Naslov, podnaslov ili sadržaj">
        </div>

        <div class="filter-group" style="justify-content:flex-end;">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i> Traži
            </button>
            <button type="button" class="btn btn-secondary" onclick="resetFilters()">
                <i class="fas fa-times"></i> Reset
            </button>
        </div>
    </form>
</div>

<style>
.filters-panel {
    background: white;
    padding: 16px 20px;
    border-radius: 12px;
    margin-bottom: 18px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    border: 1px solid #e2e8f0;
}

.filters-panel form {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    align-items: flex-end;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.filter-group label {
    font-size: 0.75rem;
    font-weight: 700;
    color: #002B5C;
    text-transform: uppercase;
    letter-spacing: 0.4px;
}

.filter-group .fc {
    padding: 7px 11px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font-size: 0.875rem;
    color: #1e293b;
    background: white;
    min-width: 140px;
    transition: border-color 0.2s;
}

.filter-group .fc:focus {
    outline: none;
    border-color: #002B5C;
    box-shadow: 0 0 0 3px rgba(0,43,92,0.08);
}

.filter-group .btn { align-self: flex-end; }

@media(max-width:640px) {
    .filters-panel form { flex-direction: column; }
    .filter-group .fc { min-width: 100%; }
}
</style>

<script>
function resetFilters() {
    window.location.href = window.location.pathname;
}
</script>