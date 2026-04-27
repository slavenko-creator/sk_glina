<?php
// /var/www/html/hss-web/src/modules/galerija/uredi_sliku.php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

$config_path = '../../../config/database.php';
require_once $config_path;

// Definiraj funkciju za URL slike
function slika_url($putanja) {
    if (empty($putanja)) return '';
    if (preg_match('/^https?:\/\//', $putanja)) return $putanja;
    return '/' . ltrim($putanja, '/');
}
    
    // Ako putanja već sadrži puni URL
    if (strpos($putanja, 'http') === 0) {
        return $putanja;
    }
    
    // Inače, vrati relativnu putanju bez vodeće kose crte
    return ltrim($putanja, '/');
}

if (!isset($_SESSION['username'])) {
    header("Location: ../../admin/login.php");
    exit;
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Dohvati ID slike
$slika_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$slika_id) {
    header("Location: galerija.php");
    exit;
}

// Dohvati podatke o slici
$stmt = $pdo->prepare("SELECT s.*, a.naziv as album_naziv FROM galerija_slike s LEFT JOIN galerija_albumi a ON s.album_id = a.id WHERE s.id = ?");
$stmt->execute([$slika_id]);
$slika = $stmt->fetch();

if (!$slika) {
    header("Location: galerija.php");
    exit;
}

// Dohvati sve albume za dropdown
$albumi = [];
$stmt = $pdo->query("SELECT id, naziv FROM galerija_albumi ORDER BY naziv ASC");
$albumi = $stmt->fetchAll();

// Obrada forme
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message = 'Nevažeći CSRF token.';
        $message_type = 'error';
    } else {
        $naslov = trim($_POST['naslov'] ?? '');
        $opis = trim($_POST['opis'] ?? '');
        $album_id = $_POST['album_id'] ?? null;
        $status = $_POST['status'] ?? 'vidljivo';
        
        try {
            $stmt = $pdo->prepare("UPDATE galerija_slike SET naslov = ?, opis = ?, album_id = ?, status = ? WHERE id = ?");
            $stmt->execute([$naslov, $opis, $album_id ?: null, $status, $slika_id]);
            
            $_SESSION['success'] = 'Podaci slike su uspješno ažurirani.';
            
            if ($album_id) {
                header("Location: album.php?id=" . $album_id);
            } else {
                header("Location: galerija.php?tab=slike");
            }
            exit;
            
        } catch (PDOException $e) {
            $message = 'Greška pri spremanju: ' . $e->getMessage();
            $message_type = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Uredi sliku - <?= htmlspecialchars($slika['naslov'] ?? 'Slika') ?> | HSS-web</title>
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
            padding: 20px;
        }

        .header {
            background: white;
            padding: 15px 25px;
            border-radius: 12px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .header h1 {
            font-size: 1.5em;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header h1 i {
            color: #3498db;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .back-btn {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9em;
        }

        .logout-btn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .card h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card h2 i {
            color: #3498db;
        }

        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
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
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #3498db;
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

        .preview-image {
            max-width: 200px;
            max-height: 200px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 2px solid #e0e0e0;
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
            flex: 1;
            justify-content: center;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
        }

        .btn-secondary {
            background: #f8f9fa;
            color: #2c3e50;
            border: 2px solid #e0e0e0;
            flex: 1;
            justify-content: center;
        }

        .btn-secondary:hover {
            background: #e9ecef;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .user-info {
                flex-direction: column;
                width: 100%;
            }
            
            .back-btn, .logout-btn {
                width: 100%;
                justify-content: center;
            }
            
            .form-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-images"></i> Uredi sliku</h1>
        <div class="user-info">
            <span><i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['username']) ?></span>
            <?php if ($slika['album_id']): ?>
                <a href="album.php?id=<?= $slika['album_id'] ?>" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Povratak na album
                </a>
            <?php else: ?>
                <a href="galerija.php?tab=slike" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Povratak
                </a>
            <?php endif; ?>
            <button class="logout-btn" onclick="confirmLogout()">
                <i class="fas fa-sign-out-alt"></i> Odjava
            </button>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <h2><i class="fas fa-edit"></i> Uređivanje podataka slike</h2>
            
            <?php if ($message): ?>
                <div class="message <?= $message_type ?>"><?= $message ?></div>
            <?php endif; ?>
            
            <div style="text-align: center; margin-bottom: 20px;">
                <img src="<?= slika_url($slika['putanja']) ?>" alt="Preview" class="preview-image">
            </div>
            
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Naslov slike</label>
                    <input type="text" name="naslov" class="form-control" 
                           value="<?= htmlspecialchars($slika['naslov'] ?? '') ?>"
                           placeholder="Npr: Prvenstvo Hrvatske 2024 - finale">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Opis slike</label>
                    <textarea name="opis" class="form-control" 
                              placeholder="Kratki opis slike..."><?= htmlspecialchars($slika['opis'] ?? '') ?></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-folder"></i> Album</label>
                    <select name="album_id" class="form-control">
                        <option value="">-- Bez albuma --</option>
                        <?php foreach ($albumi as $album): ?>
                        <option value="<?= $album['id'] ?>" <?= ($slika['album_id'] == $album['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($album['naziv']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-eye"></i> Status</label>
                    <div class="status-options">
                        <label class="status-option">
                            <input type="radio" name="status" value="vidljivo" <?= ($slika['status'] ?? 'vidljivo') == 'vidljivo' ? 'checked' : '' ?>>
                            <span><i class="fas fa-check-circle" style="color: #2ecc71;"></i> Vidljivo</span>
                        </label>
                        <label class="status-option">
                            <input type="radio" name="status" value="skriveno" <?= ($slika['status'] ?? '') == 'skriveno' ? 'checked' : '' ?>>
                            <span><i class="fas fa-eye-slash" style="color: #e74c3c;"></i> Skriveno</span>
                        </label>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Spremi promjene
                    </button>
                    <?php if ($slika['album_id']): ?>
                        <a href="album.php?id=<?= $slika['album_id'] ?>" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Odustani
                        </a>
                    <?php else: ?>
                        <a href="galerija.php?tab=slike" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Odustani
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <script>
        function confirmLogout() {
            if (confirm('Jeste li sigurni da se želite odjaviti?')) {
                window.location.href = '../../admin/logout.php';
            }
        }
    </script>
</body>
</html>