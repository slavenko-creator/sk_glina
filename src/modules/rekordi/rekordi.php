<?php
session_start();

// Koristite hss_web_admin umjesto hss_website
$host = 'localhost';
$db   = 'hss_web_admin';  // PROMIJENJENO
$user = 'admin';
$pass = 'admin123';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

if (!isset($_SESSION['username'])) {
    header("Location: ../../login.php");
    exit;
}

$message = '';
$message_type = '';

// Definiranje dozvoljenih disciplina
$allowed_disciplines = ['COMPOUND_BOW', 'RECURVE_BOW', 'BAREBOW', 'TRADITIONAL', 'LONGBOW'];

// Handle PDF upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['pdf_file']) && isset($_POST['discipline'])) {
    $discipline = $_POST['discipline'];
    
    // Validacija discipline
    if (!in_array($discipline, $allowed_disciplines)) {
        $message = 'Odaberite valjanu disciplinu.';
        $message_type = 'error';
    } elseif ($_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['pdf_file']['tmp_name'];
        $file_name = $_FILES['pdf_file']['name'];
        $file_size = $_FILES['pdf_file']['size'];
        $file_type = $_FILES['pdf_file']['type'];
        
        // Validate file type
        $allowed_types = ['application/pdf', 'application/x-pdf'];
        $file_info = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($file_info, $file_tmp);
        finfo_close($file_info);
        
        if (!in_array($mime_type, $allowed_types)) {
            $message = 'Dozvoljeni su samo PDF dokumenti.';
            $message_type = 'error';
        } elseif ($file_size > 10 * 1024 * 1024) { // 10MB limit
            $message = 'PDF datoteka ne smije biti veća od 10MB.';
            $message_type = 'error';
        } else {
            // Create upload directory if it doesn't exist
            $upload_dir = __DIR__ . '/PDF_rekordi/';
            if (!file_exists($upload_dir)) {
                if (!mkdir($upload_dir, 0755, true)) {
                    $message = 'Ne mogu kreirati direktorij za upload: ' . $upload_dir;
                    $message_type = 'error';
                }
            }
            
            if (empty($message)) {
                // ------------------------------------------------------------------
                // KLJUČNA ISPRAVKA: Uvijek koristi ime discipline za PDF
                // ------------------------------------------------------------------
                $new_filename = $discipline . '.pdf'; // Npr: COMPOUND_BOW.pdf
                $destination = $upload_dir . $new_filename;
                // ------------------------------------------------------------------
                
                // Počnite transakciju
                $pdo->beginTransaction();
                
                try {
                    // PRVO: Provjerite da li već postoji PDF za ovu disciplinu
                    $check_sql = "SELECT id, file_path FROM rekordi_pdf WHERE discipline = :discipline";
                    $check_stmt = $pdo->prepare($check_sql);
                    $check_stmt->execute([':discipline' => $discipline]);
                    $existing_record = $check_stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Ako postoji stari PDF, obrišite ga
                    if ($existing_record) {
                        // Obrišite fizičku datoteku
                        $old_file_path = __DIR__ . '/' . $existing_record['file_path'];
                        if (file_exists($old_file_path)) {
                            if (!unlink($old_file_path)) {
                                throw new Exception("Ne mogu obrisati stari PDF fajl: " . $old_file_path);
                            }
                        }
                        
                        // Obrišite iz baze
                        $delete_sql = "DELETE FROM rekordi_pdf WHERE id = :id";
                        $delete_stmt = $pdo->prepare($delete_sql);
                        $delete_stmt->execute([':id' => $existing_record['id']]);
                        
                        $message = 'Stari PDF za disciplinu ' . str_replace('_', ' ', $discipline) . ' je obrisan. ';
                    }
                    
                    // Uploadajte novu datoteku
                    if (move_uploaded_file($file_tmp, $destination)) {
                        // Spremite novi u bazu
                        $sql = "INSERT INTO rekordi_pdf (discipline, filename, original_name, file_path, file_size, uploaded_by) 
                                VALUES (:discipline, :filename, :original_name, :file_path, :file_size, :uploaded_by)";
                        
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([
                            ':discipline' => $discipline,
                            ':filename' => $new_filename,
                            ':original_name' => $file_name,  // Originalno puno ime
                            ':file_path' => 'PDF_rekordi/' . $new_filename,
                            ':file_size' => $file_size,
                            ':uploaded_by' => $_SESSION['username']
                        ]);
                        
                        // Završite transakciju
                        $pdo->commit();
                        
                        $message .= 'Novi PDF rekordi uspješno uploadani za disciplinu: ' . str_replace('_', ' ', $discipline);
                        $message_type = 'success';
                        
                    } else {
                        throw new Exception('Greška pri uploadu datoteke. Provjerite dozvole direktorija.');
                    }
                    
                } catch (Exception $e) {
                    // Rollback ako je došlo do greške
                    $pdo->rollBack();
                    
                    // Obrišite novu datoteku ako je uploadana
                    if (file_exists($destination)) {
                        unlink($destination);
                    }
                    
                    $message = 'Greška: ' . $e->getMessage();
                    $message_type = 'error';
                }
            }
        }
    } else {
        $upload_errors = [
            1 => 'Datoteka prelazi maksimalnu veličinu definiranu u php.ini',
            2 => 'Datoteka prelazi maksimalnu veličinu definiranu u HTML formi',
            3 => 'Datoteka je samo djelomično uploadana',
            4 => 'Nije odabrana datoteka',
            6 => 'Nedostaje privremeni direktorij',
            7 => 'Ne mogu zapisati datoteku na disk',
            8 => 'PHP ekstenzija zaustavila upload'
        ];
        $message = 'Greška pri uploadu: ' . ($upload_errors[$_FILES['pdf_file']['error']] ?? 'Nepoznata greška');
        $message_type = 'error';
    }
}

// Get existing records - samo najnoviji za svaku disciplinu
$records = [];
try {
    // Dobij samo najnoviji zapis za svaku disciplinu
    $sql = "SELECT r1.* FROM rekordi_pdf r1 
            INNER JOIN (
                SELECT discipline, MAX(uploaded_at) as latest_date 
                FROM rekordi_pdf 
                GROUP BY discipline
            ) r2 ON r1.discipline = r2.discipline AND r1.uploaded_at = r2.latest_date
            ORDER BY FIELD(r1.discipline, 'COMPOUND_BOW', 'RECURVE_BOW', 'BAREBOW', 'TRADITIONAL', 'LONGBOW')";
    
    $stmt = $pdo->query($sql);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Tablica možda ne postoji
    $message = 'Tablica rekordi_pdf ne postoji u bazi podataka.';
    $message_type = 'error';
}

// Handle delete
if (isset($_GET['delete']) && isset($_SESSION['username'])) {
    $id = (int)$_GET['delete'];
    
    try {
        // Get file info before deleting
        $sql = "SELECT discipline, file_path FROM rekordi_pdf WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $file = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($file) {
            // Delete from database
            $sql = "DELETE FROM rekordi_pdf WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);
            
            // Delete physical file
            $file_path = __DIR__ . '/' . $file['file_path'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            
            $message = 'PDF za disciplinu ' . str_replace('_', ' ', $file['discipline']) . ' uspješno obrisan.';
            $message_type = 'success';
        } else {
            $message = 'Rekord nije pronađen.';
            $message_type = 'error';
        }
        
        header("Location: rekordi.php?message=" . urlencode($message) . "&type=" . $message_type);
        exit;
    } catch (PDOException $e) {
        $message = 'Greška pri brisanju: ' . $e->getMessage();
        $message_type = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Upravljanje PDF rekordima | HSS-web</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root {
    --primary: #1a237e;
    --primary-light: #3949ab;
    --primary-dark: #303f9f;
    --secondary: #f5f7fa;
    --success: #4caf50;
    --danger: #f44336;
    --warning: #ff9800;
    --info: #2196f3;
    --light: #ffffff;
    --dark: #333333;
    --gray: #6c757d;
    --border: #e0e0e0;
    --shadow: 0 4px 6px rgba(0, 0, 0, 0.08);
    --radius: 10px;
    --transition: all 0.3s ease;
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    padding-bottom: 50px;
}

/* Header */
.module-header { 
    background: rgba(255, 255, 255, 0.98);
    color: #333; 
    padding: 15px 25px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    position: sticky;
    top: 0;
    z-index: 1000;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 3px solid #3498db;
}

.module-header h1 {
    margin: 0;
    font-size: 1.8em;
    display: flex;
    align-items: center;
    gap: 12px;
    color: #2c3e50;
}

.module-header h1 i {
    color: #3498db;
    background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.header-actions {
    display: flex;
    align-items: center;
    gap: 20px;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    color: #2c3e50;
    padding: 8px 15px;
    background: rgba(52, 152, 219, 0.1);
    border-radius: 8px;
    border: 1px solid rgba(52, 152, 219, 0.2);
}

.user-info i {
    color: #3498db;
    font-size: 1.2em;
}

.back-btn { 
    background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); 
    color: #fff; 
    border: none; 
    padding: 10px 20px; 
    border-radius: 8px; 
    cursor: pointer; 
    font-weight: 600;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    font-size: 0.95em;
    box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
}

.back-btn:hover { 
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
    background: linear-gradient(135deg, #2980b9 0%, #1f6396 100%);
}

.logout-btn { 
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); 
    color: #fff; 
    border: none; 
    padding: 8px 16px; 
    border-radius: 8px; 
    cursor: pointer; 
    font-weight: 600;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9em;
    box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
}

.logout-btn:hover { 
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(231, 76, 60, 0.4);
    background: linear-gradient(135deg, #c0392b 0%, #a93226 100%);
}

/* Main Container */
.main-container {
    max-width: 1400px;
    margin: 30px auto;
    padding: 0 20px;
}

/* Content Card */
.content-card {
    background: rgba(255, 255, 255, 0.98);
    border-radius: 15px;
    margin-bottom: 30px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    overflow: hidden;
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s ease;
}

.content-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(0,0,0,0.15);
}

.card-header {
    background: linear-gradient(90deg, #3498db, #2ecc71);
    color: white;
    padding: 20px 25px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
}

.card-header h2 {
    margin: 0;
    font-size: 1.4em;
    display: flex;
    align-items: center;
    gap: 10px;
}

.card-header h2 i {
    font-size: 1.2em;
}

.card-body {
    padding: 25px;
}

.message {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-weight: 600;
}

.message.success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.message.error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #2c3e50;
}

select, input[type="file"] {
    width: 100%;
    padding: 12px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 1em;
    background: white;
    transition: all 0.3s ease;
}

select:focus, input[type="file"]:focus {
    outline: none;
    border-color: #3498db;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
}

.btn {
    background: #3498db;
    color: white;
    border: none;
    padding: 12px 25px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 16px;
    font-weight: 600;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 10px;
}

.btn:hover {
    background: #2980b9;
    transform: translateY(-2px);
}

.btn-danger {
    background: #e74c3c;
}

.btn-danger:hover {
    background: #c0392b;
}

.btn-success {
    background: #2ecc71;
}

.btn-success:hover {
    background: #27ae60;
}

.table-container {
    overflow-x: auto;
    border-radius: 10px;
    border: 1px solid #e0e0e0;
    margin-top: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #e0e0e0;
}

th {
    background: #f8f9fa;
    font-weight: 600;
    color: #2c3e50;
}

tr:hover {
    background: #f8f9fa;
}

.badge {
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.badge-compound {
    background: #3498db;
    color: white;
}

.badge-recurve {
    background: #2ecc71;
    color: white;
}

.badge-barebow {
    background: #9b59b6;
    color: white;
}

.badge-traditional {
    background: #e67e22;
    color: white;
}

.badge-longbow {
    background: #e74c3c;
    color: white;
}

.action-buttons {
    display: flex;
    gap: 10px;
}

.empty-state {
    text-align: center;
    padding: 50px 20px;
    color: #7f8c8d;
}

.empty-state i {
    font-size: 50px;
    margin-bottom: 20px;
    color: #bdc3c7;
}

.info-message {
    background: #d1ecf1;
    color: #0c5460;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 15px;
    border: 1px solid #bee5eb;
    font-size: 0.9em;
}

.info-message i {
    color: #17a2b8;
    margin-right: 8px;
}

.counter-badge {
    background: rgba(52, 152, 219, 0.1);
    color: #3498db;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.9em;
    font-weight: 600;
    border: 1px solid rgba(52, 152, 219, 0.2);
}

/* Responsive design */
@media (max-width: 992px) {
    .module-header {
        flex-direction: column;
        gap: 15px;
        padding: 15px;
    }
    
    .header-actions {
        flex-direction: column;
        gap: 10px;
        width: 100%;
    }
    
    .user-info, .back-btn, .logout-btn {
        width: 100%;
        justify-content: center;
    }
    
    .main-container {
        padding: 0 15px;
        margin: 20px auto;
    }
    
    .card-body {
        padding: 15px;
    }
}

@media (max-width: 768px) {
    .action-buttons {
        flex-direction: column;
        gap: 5px;
    }
    
    .btn {
        padding: 8px;
        justify-content: center;
        font-size: 14px;
    }
    
    th, td {
        padding: 10px 8px;
        font-size: 0.9em;
    }
}
</style>
</head>
<body>

<!-- Header -->
<header class="module-header">
    <h1><i class="fas fa-file-pdf"></i> PDF Rekordi - Upravljanje</h1>
    <div class="header-actions">
        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <span><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></span>
        </div>
        <a href="/hss-web//src/admin/dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Povratak na Dashboard
        </a>
        <button class="logout-btn" onclick="confirmLogout()">
            <i class="fas fa-sign-out-alt"></i> Odjava
        </button>
    </div>
</header>

<div class="main-container">
    <div class="content-card">
        <div class="card-header">
            <h2><i class="fas fa-list"></i> Trenutno aktivni PDF rekordi <span class="counter-badge"><?= count($records) ?> disciplina</span></h2>
        </div>
        
        <div class="card-body">
            <?php if ($message): ?>
            <div class="message <?= $message_type ?>">
                <?= htmlspecialchars($message) ?>
            </div>
            <?php endif; ?>
            
            <!-- Upload Form -->
            <div class="content-card">
                <div class="card-header">
                    <h2><i class="fas fa-upload"></i> Upload novog PDF-a</h2>
                </div>
                <div class="card-body">
                    <div class="info-message">
                        <i class="fas fa-info-circle"></i>
                        <strong>Napomena:</strong> Upload novog PDF-a za disciplinu će automatski obrisati postojeći PDF za tu disciplinu.
                    </div>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="discipline"><i class="fas fa-bullseye"></i> Odaberite disciplinu:</label>
                            <select name="discipline" id="discipline" required>
                                <option value="">-- Odaberite disciplinu --</option>
                                <option value="COMPOUND_BOW">COMPOUND</option>
                                <option value="RECURVE_BOW">RECURVE BOW</option>
                                <option value="BAREBOW">BAREBOW</option>
                                <option value="TRADITIONAL">TRADITIONAL</option>
                                <option value="LONGBOW">LONGBOW</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="pdf_file"><i class="fas fa-file-pdf"></i> Odaberite PDF datoteku:</label>
                            <input type="file" name="pdf_file" id="pdf_file" accept=".pdf,application/pdf" required>
                            <small style="color: #666; margin-top: 5px; display: block;">Maksimalna veličina: 10MB</small>
                        </div>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-upload"></i> Upload PDF
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Existing Records -->
            <div class="content-card">
                <div class="card-header">
                    <h2><i class="fas fa-file-pdf"></i> Trenutno aktivni PDF rekordi</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($records)): ?>
                    <div class="empty-state">
                        <i class="far fa-file-pdf"></i>
                        <h3>Nema aktivnih PDF rekorda</h3>
                        <p>Koristite formu iznad za upload prvog PDF-a</p>
                    </div>
                    <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Disciplina</th>
                                    <th>Originalni naziv</th>
                                    <th>Datum uploada</th>
                                    <th>Uploadao</th>
                                    <th>Veličina</th>
                                    <th>Akcije</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($records as $record): 
                                    $badge_class = 'badge-' . strtolower(explode('_', $record['discipline'])[0]);
                                ?>
                                <tr>
                                    <td>
                                        <span class="badge <?= $badge_class ?>">
                                            <i class="fas fa-file-pdf"></i> <?= str_replace('_', ' ', $record['discipline']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($record['original_name']) ?></td>
                                    <td><?= date('d.m.Y H:i', strtotime($record['uploaded_at'])) ?></td>
                                    <td><?= htmlspecialchars($record['uploaded_by']) ?></td>
                                    <td><?= round($record['file_size'] / 1024 / 1024, 2) ?> MB</td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="<?= $record['file_path'] ?>" target="_blank" class="btn" title="Pregledaj PDF">
                                                <i class="fas fa-eye"></i> Pregledaj
                                            </a>
                                            <a href="rekordi.php?delete=<?= $record['id'] ?>" 
                                               class="btn btn-danger"
                                               onclick="return confirm('Jeste li sigurni da želite obrisati PDF za disciplinu <?= addslashes(str_replace('_', ' ', $record['discipline'])) ?>?')"
                                               title="Obriši PDF">
                                                <i class="fas fa-trash"></i> Obriši
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function confirmLogout() {
    if (confirm('Jeste li sigurni da želite odjaviti se iz sustava?')) {
        window.location.href = '../../logout.php';
    }
}

// JavaScript za prikaz upozorenja pri odabiru discipline
document.getElementById('discipline').addEventListener('change', function() {
    var selectedDiscipline = this.value;
    var warningDiv = document.getElementById('replace-warning');
    
    if (!warningDiv && selectedDiscipline) {
        warningDiv = document.createElement('div');
        warningDiv.id = 'replace-warning';
        warningDiv.className = 'info-message';
        warningDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> <strong>Upozorenje:</strong> Upload novog PDF-a za ' + 
                              this.options[this.selectedIndex].text + ' će obrisati postojeći PDF za ovu disciplinu.';
        
        this.parentNode.appendChild(warningDiv);
    } else if (warningDiv && !selectedDiscipline) {
        warningDiv.remove();
    }
});
</script>
</body>
</html>