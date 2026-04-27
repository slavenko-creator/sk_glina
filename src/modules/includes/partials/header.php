<!-- src/modules/includes/partials/header.php -->
<header class="mod-header">
    <div class="mod-header-brand">
        <div class="mod-brand-icon"><i class="fas fa-newspaper"></i></div>
        <div>
            <h1>Upravljanje vijestima</h1>
            <p>Administracija vijesti – HSS</p>
        </div>
    </div>
    <div class="mod-header-actions">
        <div class="mod-user-card">
            <i class="fas fa-user-circle"></i>
            <span><?= htmlspecialchars($_SESSION['username'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <a href="../admin/dashboard.php" class="mod-btn mod-btn-back">
            <i class="fas fa-arrow-left"></i> Dashboard
        </a>
        <button class="mod-btn mod-btn-logout" onclick="confirmLogout()">
            <i class="fas fa-sign-out-alt"></i> Odjava
        </button>
    </div>
</header>

<style>
.mod-header {
    background: rgba(255,255,255,0.97);
    padding: 14px 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 4px 16px rgba(0,0,0,0.1);
    border-bottom: 3px solid #002B5C;
    flex-wrap: wrap;
    gap: 12px;
}

.mod-header-brand { display:flex; align-items:center; gap:14px; }

.mod-brand-icon {
    width: 46px; height: 46px;
    background: #002B5C;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    color: #ffd700; font-size: 1.3rem;
    flex-shrink: 0;
}

.mod-header-brand h1 { margin:0; font-size:1.2rem; color:#002B5C; font-weight:700; }
.mod-header-brand p  { margin:0; font-size:0.78rem; color:#64748b; }

.mod-header-actions { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }

.mod-user-card {
    display: flex; align-items: center; gap:7px;
    font-size: 0.85rem; color: #475569; font-weight: 600;
}
.mod-user-card i { color: #ffd700; font-size: 1.1rem; }

.mod-btn {
    display: inline-flex; align-items: center; gap:6px;
    padding: 8px 16px; border-radius: 8px;
    font-weight: 600; font-size: 0.875rem;
    border: none; cursor: pointer; text-decoration: none;
    transition: all 0.2s;
}
.mod-btn-back   { background: #002B5C; color: white; }
.mod-btn-back:hover { background: #ffd700; color: #002B5C; }
.mod-btn-logout { background: #fee2e2; color: #991b1b; }
.mod-btn-logout:hover { background: #ef4444; color: white; }

@media(max-width:768px) {
    .mod-header { flex-direction: column; padding: 12px 16px; }
    .mod-header-actions { justify-content: center; }
}
</style>

<script>
function confirmLogout() {
    if (confirm('Jeste li sigurni da se želite odjaviti?')) {
        window.location.href = '../admin/logout.php';
    }
}
</script>