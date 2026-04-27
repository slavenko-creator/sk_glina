<!-- src/modules/includes/partials/actions_bar.php -->
<div class="actions-bar">
    <button class="btn btn-primary" onclick="openAddModal()">
        <i class="fas fa-plus"></i> Nova vijest
    </button>
    <button class="btn btn-secondary" onclick="toggleFilters()">
        <i class="fas fa-filter"></i> Filteri
    </button>
</div>

<script>
function toggleFilters() {
    var panel = document.getElementById('filtersPanel');
    if (!panel) return;
    panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
}
</script>