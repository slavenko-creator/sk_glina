<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/PHPGangsta/GoogleAuthenticator.php';

// Provjeri je li korisnik u privremenoj sesiji (nakon passworda)
if (!isset($_SESSION['2fa_user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['2fa_user_id'];
$error = '';
$attempts = $_SESSION['2fa_attempts'] ?? 0;

// Dohvati korisnika
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Obrada forme
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    
    // Provjera backup kodova
    $backupCodes = json_decode($user['twofa_backup_codes'] ?? '[]', true);
    $isBackup = false;
    
    foreach ($backupCodes as $index => $backupCode) {
        if ($code === $backupCode) {
            $isBackup = true;
            // Ukloni iskorišteni backup kod
            unset($backupCodes[$index]);
            $updateStmt = $pdo->prepare("UPDATE users SET twofa_backup_codes = ? WHERE id = ?");
            $updateStmt->execute([json_encode(array_values($backupCodes)), $userId]);
            break;
        }
    }
    
    if ($isBackup) {
        // Uspješan backup kod
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['login_time'] = time();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        
        unset($_SESSION['2fa_user_id']);
        unset($_SESSION['2fa_attempts']);
        
        session_regenerate_id(true);
        header('Location: dashboard.php');
        exit;
        
    } else {
        // Normalna 2FA provjera
        $ga = new PHPGangsta_GoogleAuthenticator();
        $checkResult = $ga->verifyCode($user['twofa_secret'], $code, 2);
        
        if ($checkResult) {
            // Uspješna 2FA verifikacija
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['login_time'] = time();
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            
            unset($_SESSION['2fa_user_id']);
            unset($_SESSION['2fa_attempts']);
            
            session_regenerate_id(true);
            header('Location: dashboard.php');
            exit;
        } else {
            $attempts++;
            $_SESSION['2fa_attempts'] = $attempts;
            
            if ($attempts >= 3) {
                // Previše pokušaja - vrati na login
                unset($_SESSION['2fa_user_id']);
                unset($_SESSION['2fa_attempts']);
                header('Location: login.php?error=2fa_previše_pokušaja');
                exit;
            }
            
            $error = 'Neispravan kod. Preostalo pokušaja: ' . (3 - $attempts);
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2FA Verifikacija - HSS Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .verify-container {
            background: white;
            border-radius: 12px;
            padding: 40px;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        h1 {
            color: #002B5C;
            text-align: center;
            margin-bottom: 30px;
        }
        h1 i {
            color: #ffd700;
        }
        .alert {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 15px;
            margin: 20px 0;
            border-radius: 8px;
            color: #b91c1c;
        }
        .info {
            background: #f0f9ff;
            border-left: 4px solid #3b82f6;
            padding: 15px;
            margin: 20px 0;
            border-radius: 8px;
            color: #1e40af;
        }
        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1.2rem;
            text-align: center;
            letter-spacing: 4px;
            margin: 10px 0;
        }
        button {
            width: 100%;
            padding: 14px;
            background: #002B5C;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        button:hover {
            background: #ffd700;
            color: #002B5C;
        }
        .backup-link {
            text-align: center;
            margin-top: 20px;
            font-size: 0.9rem;
        }
        .backup-link a {
            color: #64748b;
            text-decoration: none;
        }
        .backup-link a:hover {
            color: #002B5C;
        }
    </style>
</head>
<body>
    <div class="verify-container">
        <h1>
            <i class="fas fa-shield-halved"></i>
            Dvofaktorska provjera
        </h1>
        
        <div class="info">
            <i class="fas fa-info-circle"></i>
            Unesite 6-znamenkasti kod iz Google Authenticator aplikacije.
        </div>
        
        <?php if ($error): ?>
            <div class="alert">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="post">
            <input type="text" name="code" 
                   placeholder="000000" 
                   maxlength="6" 
                   pattern="[0-9]{6}" 
                   autofocus 
                   required>
            
            <button type="submit">
                <i class="fas fa-check"></i>
                Verificiraj
            </button>
        </form>
        
        <p style="text-align: center; margin-top: 20px; color: #64748b;">
            <i class="fas fa-clock"></i>
            Kod se osvježava svakih 30 sekundi
        </p>
        
        <div class="backup-link">
            <a href="#" onclick="alert('Koristite backup kodove koje ste dobili prilikom aktivacije 2FA.')">
                <i class="fas fa-key"></i> Nemate pristup aplikaciji? Koristite backup kod
            </a>
        </div>
    </div>
</body>
</html>