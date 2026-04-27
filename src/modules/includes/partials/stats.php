<!-- src/modules/includes/partials/stats.php -->
<div class="stats-cards">
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-newspaper"></i></div>
        <div class="stat-body">
            <div class="stat-value"><?= (int)($stats['total'] ?? 0) ?></div>
            <div class="stat-label">Ukupno vijesti</div>
        </div>
    </div>
    <div class="stat-card stat-card-green">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-body">
            <div class="stat-value"><?= (int)($stats['published'] ?? 0) ?></div>
            <div class="stat-label">Objavljeno</div>
        </div>
    </div>
    <div class="stat-card stat-card-yellow">
        <div class="stat-icon"><i class="fas fa-pencil-alt"></i></div>
        <div class="stat-body">
            <div class="stat-value"><?= (int)($stats['draft'] ?? 0) ?></div>
            <div class="stat-label">Skica</div>
        </div>
    </div>
</div>

<style>
.stats-cards {
    display: flex;
    gap: 16px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.stat-card {
    background: white;
    border-radius: 12px;
    padding: 16px 20px;
    flex: 1; min-width: 140px;
    display: flex; align-items: center; gap: 14px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    border: 1px solid #e2e8f0;
    border-left: 4px solid #002B5C;
    transition: transform 0.2s;
}

.stat-card:hover { transform: translateY(-2px); }
.stat-card-green  { border-left-color: #16a34a; }
.stat-card-yellow { border-left-color: #ffd700; }

.stat-icon {
    width: 42px; height: 42px;
    background: #f8fafc;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.2rem;
    color: #002B5C;
    flex-shrink: 0;
}

.stat-card-green  .stat-icon { color: #16a34a; }
.stat-card-yellow .stat-icon { color: #d97706; }

.stat-value {
    font-size: 1.7rem;
    font-weight: 700;
    color: #002B5C;
    line-height: 1;
}

.stat-label {
    font-size: 0.78rem;
    color: #64748b;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    margin-top: 3px;
}

@media(max-width:640px) { .stats-cards { flex-direction: column; } }
</style>