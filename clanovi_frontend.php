<?php
// clanovi_frontend.php - SK GLINA VERZIJA (REDIZAJNIRANO)

require_once __DIR__ . '/src/admin/config.php';

$clanovi = [];
try {
    $stmt = $pdo->query("
        SELECT * FROM clanovi 
        WHERE aktivan = 1 
        ORDER BY sort_order ASC, prezime ASC, ime ASC
    ");
    $clanovi = $stmt->fetchAll();
} catch (Exception $e) {
    $clanovi = [];
}

if (empty($clanovi)) {
    return;
}

// Definiraj URL za slike
$baseUrl = '/uploads/clanovi/';
?>

<style>
/* ==============================================
   WORLD-CLASS CSS - ČLANOVI MODUL
   Glassmorphism | Animations | Purple-Red Gradient
   ============================================== */

:root {
    --black: #000000;
    --white: #FFFFFF;
    --red: #FF0000;
    --yellow: #FFD700;
    --blue: #0055FF;
    --purple: #8B00FF;
    --purple-dark: #6B00CC;
    --bg-light: #FFFFFF;
    --text-dark: #000000;
    --text-gray: #444444;
    --transition-smooth: cubic-bezier(0.25, 0.46, 0.45, 0.94);
    --transition-bounce: cubic-bezier(0.68, -0.55, 0.265, 1.55);
}

.clanovi-section {
    padding: 80px 20px;
    background: rgba(255,255,255,0.85);
    backdrop-filter: blur(12px);
    position: relative;
    overflow: hidden;
    border-bottom: 1px solid rgba(139,0,255,0.12);
}

.clanovi-section::before {
    content: '';
    position: absolute;
    top: -50px;
    left: -50px;
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, rgba(139,0,255,0.08) 0%, rgba(255,0,0,0.04) 100%);
    border-radius: 50%;
    z-index: 0;
    animation: floatGlow 20s ease-in-out infinite;
}

.clanovi-section::after {
    content: '';
    position: absolute;
    bottom: -50px;
    right: -50px;
    width: 250px;
    height: 250px;
    background: radial-gradient(circle, rgba(255,0,0,0.06) 0%, rgba(139,0,255,0.03) 100%);
    border-radius: 50%;
    z-index: 0;
    animation: floatGlow 15s ease-in-out infinite reverse;
}

@keyframes floatGlow {
    0%, 100% { transform: translate(0, 0) scale(1); opacity: 0.5; }
    50% { transform: translate(30px, 20px) scale(1.1); opacity: 0.8; }
}

.clanovi-container {
    max-width: 1200px;
    margin: 0 auto;
    position: relative;
    z-index: 1;
}

.clanovi-header {
    text-align: center;
    margin-bottom: 60px;
    animation: fadeInUp 0.8s var(--transition-smooth) both;
}

.clanovi-header h2 {
    font-size: 2.8rem;
    font-weight: 800;
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    margin: 0 0 15px;
    position: relative;
    display: inline-block;
    letter-spacing: -0.02em;
}

.clanovi-header h2::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 3px;
    background: linear-gradient(90deg, var(--purple), var(--red));
    border-radius: 2px;
}

.clanovi-header h2 i {
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    margin-right: 15px;
    font-size: 2.5rem;
}

.clanovi-header p {
    color: var(--text-gray);
    font-size: 1.1rem;
    margin-top: 25px;
    max-width: 600px;
    margin-left: auto;
    margin-right: auto;
    font-weight: 500;
}

.clanovi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 30px;
    margin-bottom: 40px;
}

.clan-card {
    background: rgba(255,255,255,0.92);
    backdrop-filter: blur(8px);
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(139,0,255,0.08);
    transition: all 0.4s var(--transition-smooth);
    border: 1px solid rgba(139,0,255,0.12);
    position: relative;
    animation: fadeInUp 0.6s var(--transition-smooth) forwards;
    opacity: 0;
}

.clan-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--purple), var(--red));
    transform: scaleX(0);
    transition: transform 0.4s var(--transition-smooth);
    z-index: 2;
}

.clan-card:hover::before {
    transform: scaleX(1);
}

.clan-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(139,0,255,0.15);
    border-color: rgba(139,0,255,0.25);
    background: rgba(255,255,255,0.96);
}

.clan-card-photo {
    position: relative;
    width: 100%;
    min-height: 300px;
    max-height: 400px;
    background: linear-gradient(135deg, rgba(139,0,255,0.05), rgba(255,0,0,0.03));
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
}

.clan-card-photo img {
    width: 100%;
    height: auto;
    max-height: 400px;
    object-fit: contain;
    transition: transform 0.5s var(--transition-smooth);
    display: block;
}

.clan-card:hover .clan-card-photo img {
    transform: scale(1.03);
}

.clan-card-photo .photo-placeholder {
    width: 100%;
    height: 300px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, var(--purple-dark), var(--red));
    opacity: 0.9;
}

.clan-card-photo .photo-placeholder i {
    font-size: 5rem;
    color: rgba(255,255,255,0.3);
    transition: all 0.3s var(--transition-smooth);
}

.clan-card:hover .photo-placeholder i {
    transform: scale(1.05);
    color: rgba(255,255,255,0.5);
}

.clan-card-content {
    padding: 25px 20px;
}

.clan-card-name {
    font-size: 1.4rem;
    font-weight: 800;
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    margin: 0 0 5px;
    line-height: 1.3;
    letter-spacing: -0.01em;
}

.clan-card-info {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
    flex-wrap: wrap;
}

.clan-card-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 12px;
    background: rgba(139,0,255,0.08);
    border-radius: 20px;
    font-size: 0.85rem;
    color: var(--purple);
    font-weight: 600;
    border: 1px solid rgba(139,0,255,0.12);
    transition: all 0.3s var(--transition-smooth);
}

.clan-card-badge i {
    color: var(--red);
    font-size: 0.9rem;
}

.clan-card:hover .clan-card-badge {
    background: rgba(139,0,255,0.12);
    transform: translateY(-1px);
}

.clan-card-desc {
    color: var(--text-gray);
    font-size: 0.95rem;
    line-height: 1.6;
    margin: 15px 0 0;
}

.clan-card-bio {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid rgba(139,0,255,0.12);
}

.clan-card-bio summary {
    cursor: pointer;
    font-weight: 700;
    background: linear-gradient(135deg, var(--purple), var(--red));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 8px;
    user-select: none;
    transition: all 0.3s var(--transition-smooth);
}

.clan-card-bio summary:hover {
    gap: 12px;
}

.clan-card-bio summary i {
    color: var(--purple);
    transition: transform 0.3s var(--transition-smooth);
    font-size: 0.8rem;
}

.clan-card-bio[open] summary i {
    transform: rotate(90deg);
}

.clan-card-bio p {
    margin: 12px 0 0;
    color: var(--text-gray);
    font-size: 0.9rem;
    line-height: 1.7;
}

.clanovi-footer {
    text-align: center;
    margin-top: 30px;
}

.clanovi-link {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 12px 30px;
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
    text-decoration: none;
    font-weight: 800;
    border-radius: 50px;
    transition: all 0.3s var(--transition-smooth);
    font-size: 0.9rem;
    letter-spacing: 0.03em;
    box-shadow: 0 2px 8px rgba(139,0,255,0.2);
}

.clanovi-link:hover {
    transform: translateX(5px) translateY(-2px);
    box-shadow: 0 6px 16px rgba(139,0,255,0.3);
}

.clanovi-link i {
    transition: transform 0.3s var(--transition-smooth);
}

.clanovi-link:hover i {
    transform: translateX(5px);
}

/* Animacije */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Delay animacije za kartice */
.clan-card:nth-child(1) { animation-delay: 0.05s; }
.clan-card:nth-child(2) { animation-delay: 0.1s; }
.clan-card:nth-child(3) { animation-delay: 0.15s; }
.clan-card:nth-child(4) { animation-delay: 0.2s; }
.clan-card:nth-child(5) { animation-delay: 0.25s; }
.clan-card:nth-child(6) { animation-delay: 0.3s; }
.clan-card:nth-child(7) { animation-delay: 0.35s; }
.clan-card:nth-child(8) { animation-delay: 0.4s; }

/* Selection stil */
::selection {
    background: linear-gradient(135deg, var(--purple), var(--red));
    color: var(--white);
}

/* Responsive dizajn */
@media (max-width: 768px) {
    .clanovi-section {
        padding: 50px 15px;
    }
    
    .clanovi-header h2 {
        font-size: 2rem;
    }
    
    .clanovi-header h2 i {
        font-size: 1.8rem;
    }
    
    .clanovi-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .clan-card-photo {
        min-height: 250px;
    }
    
    .clan-card-name {
        font-size: 1.2rem;
    }
}

@media (max-width: 480px) {
    .clanovi-section {
        padding: 40px 12px;
    }
    
    .clanovi-header h2 {
        font-size: 1.6rem;
    }
    
    .clan-card-content {
        padding: 18px 15px;
    }
}

/* Loading skeleton (opcionalno) */
.loader {
    width: 40px;
    height: 40px;
    border: 3px solid rgba(139,0,255,0.1);
    border-top: 3px solid var(--purple);
    border-right: 3px solid var(--red);
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}
</style>

<section class="clanovi-section">
    <div class="clanovi-container">
        <div class="clanovi-header">
            <h2>
                <i class="fas fa-users"></i>
                Članovi kluba
            </h2>
            <p>Upoznajte naše streličare i članove</p>
        </div>
        
        <div class="clanovi-grid">
            <?php foreach ($clanovi as $clan): ?>
            <div class="clan-card">
                <div class="clan-card-photo">
                    <?php if (!empty($clan['fotografija'])): ?>
                        <img src="<?= $baseUrl . htmlspecialchars($clan['fotografija']) ?>" 
                             alt="<?= htmlspecialchars($clan['ime'] . ' ' . $clan['prezime']) ?>"
                             loading="lazy"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="photo-placeholder" style="display:none;">
                            <i class="fas fa-user-circle"></i>
                        </div>
                    <?php else: ?>
                        <div class="photo-placeholder">
                            <i class="fas fa-user-circle"></i>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="clan-card-content">
                    <h3 class="clan-card-name">
                        <?= htmlspecialchars($clan['ime'] . ' ' . $clan['prezime']) ?>
                    </h3>
                    
                    <div class="clan-card-info">
                        <?php if (!empty($clan['datum_rodjenja'])): ?>
                        <span class="clan-card-badge">
                            <i class="fas fa-calendar-alt"></i>
                            <?= date('d.m.Y', strtotime($clan['datum_rodjenja'])) ?>
                        </span>
                        <?php endif; ?>
                        
                        <?php if (!empty($clan['spol'])): ?>
                        <span class="clan-card-badge">
                            <i class="fas fa-<?= $clan['spol'] === 'M' ? 'mars' : 'venus' ?>"></i>
                            <?= $clan['spol'] === 'M' ? 'Muški' : 'Ženski' ?>
                        </span>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($clan['informacije'])): ?>
                    <p class="clan-card-desc">
                        <?= htmlspecialchars($clan['informacije']) ?>
                    </p>
                    <?php endif; ?>
                    
                    <?php if (!empty($clan['biografija'])): ?>
                    <details class="clan-card-bio">
                        <summary>
                            <i class="fas fa-chevron-right"></i>
                            Biografija
                        </summary>
                        <p><?= nl2br(htmlspecialchars($clan['biografija'])) ?></p>
                    </details>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php if (count($clanovi) > 6): ?>
        <div class="clanovi-footer">
            <a href="/sk_glina/clanovi.php" class="clanovi-link">
                Svi članovi
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>
// Intersection Observer za smooth pojavljivanje
if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, { threshold: 0.1 });
    
    document.querySelectorAll('.clan-card').forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        observer.observe(card);
    });
}

// Dodatna micro-interakcija za hover efekte na badge-ove
document.querySelectorAll('.clan-card-badge').forEach(badge => {
    badge.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-2px)';
    });
    badge.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0)';
    });
});
</script>