<?php
// Prvo uključimo error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// Učitaj config
require_once '../../../config/database.php';

// Provjera autentifikacije
if (!isset($_SESSION['username'])) {
    header("Location: ../../admin/login.php");
    exit;
}

// CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';

// Funkcija za kreiranje sluga iz naslova
function createSlug($string) {
    $string = strtolower($string);
    $string = preg_replace('/[^a-z0-9-]/', '-', $string);
    $string = preg_replace('/-+/', '-', $string);
    return trim($string, '-');
}

// Provjera da li je forma poslana
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Provjeri CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Nevažeći CSRF token.';
    } else {
        $naziv = trim($_POST['naziv'] ?? '');
        $opis = trim($_POST['opis'] ?? '');
        $status = $_POST['status'] ?? 'vidljivo';
        
        // Validacija
        if (empty($naziv)) {
            $error = 'Naziv albuma je obavezan.';
        } else {
            // Kreiraj slug iz naziva
            $slug = createSlug($naziv);
            
            // Provjeri da li slug već postoji
            $stmt = $pdo->prepare("SELECT id FROM galerija_albumi WHERE slug = ?");
            $stmt->execute([$slug]);
            
            if ($stmt->fetch()) {
                // Ako postoji, dodaj broj na kraj
                $original_slug = $slug;
                $counter = 1;
                while ($stmt->fetch()) {
                    $slug = $original_slug . '-' . $counter;
                    $stmt = $pdo->prepare("SELECT id FROM galerija_albumi WHERE slug = ?");
                    $stmt->execute([$slug]);
                    $counter++;
                }
            }
            
            // Spremi u bazu
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO galerija_albumi (naziv, slug, opis, status) 
                    VALUES (?, ?, ?, ?)
                ");
                
                if ($stmt->execute([$naziv, $slug, $opis, $status])) {
                    $album_id = $pdo->lastInsertId();
                    
                    // Kreiraj mapu za album
                    $album_path = "../../uploads/galerija/albumi/" . $album_id;
                    $thumb_path = $album_path . "/thumb";
                    $medium_path = $album_path . "/medium";
                    $original_path = $album_path . "/original";
                    
                    if (!file_exists($original_path)) {
                        mkdir($original_path, 0777, true);
                        mkdir($thumb_path, 0777, true);
                        mkdir($medium_path, 0777, true);
                        
                        // Postavi dozvole
                        chmod($album_path, 0777);
                        chmod($original_path, 0777);
                        chmod($thumb_path, 0777);
                        chmod($medium_path, 0777);
                    }
                    
                    $success = 'Album je uspješno kreiran!';
                    
                    // Preusmjeri na listu albuma nakon 2 sekunde
                    header("refresh:2;url=galerija.php?tab=albumi");
                }
            } catch (PDOException $e) {
                $error = 'Greška pri spremanju u bazu: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novi album - Admin | HSS-web</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* sav CSS ostaje isti */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body { 
            font-family: 'Segoe UI', Arial, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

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
        }

        .main-container {
            max-width: 800px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .content-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(90deg, #3498db, #2ecc71);
            color: white;
            padding: 20px 25px;
        }

        .card-header h2 {
            margin: 0;
            font-size: 1.4em;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-body {
            padding: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }

        .form-group label i {
            color: #3498db;
            margin-right: 5px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
            transition: all 0.3s ease;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        .form-control:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        .status-options {
            display: flex;
            gap: 20px;
            padding: 10px 0;
        }

        .status-option {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .status-option input[type="radio"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1em;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
        }

        .btn-secondary {
            background: #f8f9fa;
            color: #2c3e50;
            border: 2px solid #e0e0e0;
        }

        .btn-secondary:hover {
            background: #e9ecef;
            transform: translateY(-2px);
        }

        .info-text {
            color: #7f8c8d;
            font-size: 0.9em;
            margin-top: 5px;
        }

        @media (max-width: 768px) {
            .module-header {
                flex-direction: column;
                gap: 15px;
            }
            
            .header-actions {
                flex-direction: column;
                width: 100%;
            }
            
            .user-info, .back-btn, .logout-btn {
                width: 100%;
                justify-content: center;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>

<header class="module-header">
    <h1><i class="fas fa-images"></i> Galerija - Novi album</h1>
    <div class="header-actions">
        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <span><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></span>
        </div>
        <a href="galerija.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Povratak na galeriju
        </a>
        <button class="logout-btn" onclick="confirmLogout()">
            <i class="fas fa-sign-out-alt"></i> Odjava
        </button>
    </div>
</header>

<div class="main-container">
    <div class="content-card">
        <div class="card-header">
            <h2><i class="fas fa-plus-circle"></i> Dodaj novi album</h2>
        </div>
        <div class="card-body">
            
            <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>
            
            <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($success) ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Naziv albuma *</label>
                    <input type="text" name="naziv" class="form-control" required 
                           value="<?= htmlspecialchars($_POST['naziv'] ?? '') ?>"
                           placeholder="Npr: Prvenstvo Hrvatske 2024">
                    <div class="info-text">
                        <i class="fas fa-info-circle"></i> URL će se automatski generirati iz naziva
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Opis albuma</label>
                    <textarea name="opis" class="form-control" 
                              placeholder="Kratki opis albuma..."><?= htmlspecialchars($_POST['opis'] ?? '') ?></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-eye"></i> Status</label>
                    <div class="status-options">
                        <label class="status-option">
                            <input type="radio" name="status" value="vidljivo" checked>
                            <span><i class="fas fa-check-circle" style="color: #2ecc71;"></i> Vidljivo</span>
                        </label>
                        <label class="status-option">
                            <input type="radio" name="status" value="skriveno">
                            <span><i class="fas fa-eye-slash" style="color: #e74c3c;"></i> Skriveno</span>
                        </label>
                    </div>
                    <div class="info-text">
                        <i class="fas fa-info-circle"></i> Skriveni albumi neće biti vidljivi na web stranici
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Spremi album
                    </button>
                    <a href="galerija.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Odustani
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function confirmLogout() {
    if (confirm('Jeste li sigurni da se želite odjaviti?')) {
        window.location.href = '../../admin/logout.php';
    }
}

// Preview sluga dok tipkaš (opcionalno)
document.querySelector('input[name="naziv"]')?.addEventListener('keyup', function() {
    // Ovdje možeš dodati live preview sluga ako želiš
});
</script>

</body>
</html>