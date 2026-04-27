<?php
session_start();

// Provjera prijave
if (!isset($_SESSION['username'])) {
    echo '<div class="alert alert-error">Niste prijavljeni</div>';
    exit;
}

// Spajanje na bazu
$host = 'localhost';
$db   = 'hss_web_admin';
$user = 'admin';
$pass = 'admin123';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    echo '<div class="alert alert-error">Greška baze: ' . htmlspecialchars($e->getMessage()) . '</div>';
    exit;
}

try {
    // Provjeri da li postoji status kolona
    $stmt = $pdo->query("SHOW COLUMNS FROM news LIKE 'status'");
    $hasStatus = $stmt->fetch();
    
    // Osnovni upit
    $sql = "SELECT n.* FROM news n WHERE 1=1";
    $params = [];
    
    // Dodaj WHERE uvjete za pretragu
    if (isset($_GET['search']) && !empty($_GET['search'])) {
        $sql .= " AND (n.title LIKE ? OR n.content LIKE ?)";
        $searchTerm = '%' . $_GET['search'] . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    // Dodaj filter za status ako postoji
    if ($hasStatus && isset($_GET['filter']) && !empty($_GET['filter'])) {
        $sql .= " AND n.status = ?";
        $params[] = $_GET['filter'];
    }
    
    $sql .= " ORDER BY n.created_at DESC, n.id DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $news = $stmt->fetchAll();
    
    if (empty($news)) {
        echo '<div class="text-center p-4"><p>Nema vijesti za prikaz.</p></div>';
        exit;
    }
    
    foreach ($news as $item):
        // Kreiraj kratki opis od sadržaja
        $summary = strlen($item['content']) > 200 ? 
                   substr(strip_tags($item['content']), 0, 200) . '...' : 
                   strip_tags($item['content']);
        
        // Dobij status ako postoji
        $status = $hasStatus ? ($item['status'] ?? 'draft') : 'draft';
        $status_text = $status == 'published' ? 'Objavljeno' : 'Skica';
    ?>
    <div class="news-card mb-3">
        <div class="card">
            <div class="card-header d-flex justify-between align-center">
                <h4 class="mb-0" style="max-width: 70%; overflow: hidden; text-overflow: ellipsis;">
                    <?= htmlspecialchars($item['title']) ?>
                </h4>
                <div class="d-flex gap-1">
                    <span class="news-status <?= $status == 'published' ? 'status-published' : 'status-draft' ?>">
                        <?= $status_text ?>
                    </span>
                    <button class="btn btn-sm btn-primary" onclick="editNews(<?= $item['id'] ?>)">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deleteNews(<?= $item['id'] ?>, '<?= htmlspecialchars(addslashes($item['title'])) ?>')">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <p><strong>Sažetak:</strong> <?= htmlspecialchars($summary) ?></p>
                <div class="d-flex justify-between align-center mt-2">
                    <small>
                        <i class="far fa-calendar"></i> 
                        <?php 
                        if (isset($item['created_at'])) {
                            echo date('d.m.Y H:i', strtotime($item['created_at']));
                        } elseif (isset($item['updated_at'])) {
                            echo date('d.m.Y H:i', strtotime($item['updated_at']));
                        } else {
                            echo 'Nepoznato';
                        }
                        ?>
                    </small>
                    <button class="btn btn-sm btn-outline" onclick="previewNewsContent(<?= $item['id'] ?>)">
                        <i class="fas fa-eye"></i> Pregledaj
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php
    endforeach;
    
} catch (Exception $e) {
    echo '<div class="alert alert-error">Greška pri učitavanju vijesti: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
?>