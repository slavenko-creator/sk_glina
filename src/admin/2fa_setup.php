<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/PHPGangsta/GoogleAuthenticator.php'; // Putanja do fajla

// Provjeri je li korisnik prijavljen
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];
$error = '';
$success = '';
$showQR = false;

// Dohvati korisnika
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Ako korisnik već ima uključen 2FA, preusmjeri
if ($user['twofa_enabled'] == 1) {
    header('Location: dashboard.php?msg=2fa_već_aktivan');
    exit;
}

// Generiraj novi secret ako ga nema
if (empty($user['twofa_secret'])) {
    $ga = new PHPGangsta_GoogleAuthenticator();
    $secret = $ga->createSecret();
    
    // Spremi secret u bazu
    $updateStmt = $pdo->prepare("UPDATE users SET twofa_secret = ? WHERE id = ?");
    $updateStmt->execute([$secret, $userId]);
    
    // Ponovo dohvati korisnika
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
}

// Obrada forme za verifikaciju
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    
    if ($code === '') {
        $error = 'Molimo unesite verifikacijski kod.';
    } else {
        $ga = new PHPGangsta_GoogleAuthenticator();
        $checkResult = $ga->verifyCode($user['twofa_secret'], $code, 2); // 2 = tolerancija 2*30sec
        
        if ($checkResult) {
            // Kod ispravan - aktiviraj 2FA
            $activateStmt = $pdo->prepare("UPDATE users SET twofa_enabled = 1 WHERE id = ?");
            $activateStmt->execute([$userId]);
            
            // Generiraj backup kodove (10 komada)
            $backupCodes = [];
            for ($i = 0; $i < 10; $i++) {
                $backupCodes[] = bin2hex(random_bytes(5)); // 10 znakova
            }
            $backupCodesJson = json_encode($backupCodes);
            
            $backupStmt = $pdo->prepare("UPDATE users SET twofa_backup_codes = ? WHERE id = ?");
            $backupStmt->execute([$backupCodesJson, $userId]);
            
            $_SESSION['2fa_backup_codes'] = $backupCodes;
            $success = '2FA uspješno aktivirano! Sačuvajte backup kodove.';
        } else {
            $error = 'Neispravan kod. Pokušajte ponovno.';
        }
    }
}

// Generiraj QR kod URL
$ga = new PHPGangsta_GoogleAuthenticator();
$qrCodeUrl = $ga->getQRCodeGoogleUrl(
    'HSS Admin: ' . $user['username'], 
    $user['twofa_secret']
);
?>
<!DOCTYPE html>
<html>
<head>
    <title>2FA Setup - HSS Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #f1f5f9;
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .setup-container {
            background: white;
            border-radius: 12px;
            padding: 40px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            border: 1px solid #e2e8f0;
        }
        h1 {
            color: #002B5C;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        h1 i {
            color: #ffd700;
        }
        .step {
            background: #f8fafc;
            border-left: 4px solid #ffd700;
            padding: 15px;
            margin: 20px 0;
            border-radius: 8px;
        }
        .qr-code {
            text-align: center;
            margin: 20px 0;
            padding: 20px;
            background: white;
            border: 2px dashed #e2e8f0;
            border-radius: 12px;
        }
        .qr-code img {
            max-width: 200px;
            height: auto;
        }
        .secret {
            background: #f1f5f9;
            padding: 10px;
            border-radius: 6px;
            font-family: monospace;
            font-size: 1.2rem;
            text-align: center;
            margin: 10px 0;
            cursor: pointer;
        }
        .alert {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 15px;
            margin: 20px 0;
            border-radius: 8px;
            color: #b91c1c;
        }
        .success {
            background: #f0fdf4;
            border-left: 4px solid #22c55e;
            padding: 15px;
            margin: 20px 0;
            border-radius: 8px;
            color: #166534;
        }
        .backup-codes {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin: 15px 0;
        }
        .backup-code {
            background: #f1f5f9;
            padding: 10px;
            border-radius: 6px;
            font-family: monospace;
            text-align: center;
            border: 1px solid #e2e8f0;
        }
        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            margin: 10px 0;
        }
        button {
            background: #002B5C;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            font-size: 1rem;
        }
        button:hover {
            background: #ffd700;
            color: #002B5C;
        }
        .button {
            background: #002B5C;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .button:hover {
            background: #ffd700;
            color: #002B5C;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <h1>
            <i class="fas fa-shield-halved"></i>
            Dvofaktorska autentifikacija (2FA)
        </h1>
        
        <?php if ($error): ?>
            <div class="alert">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($success) ?>
            </div>
            
            <div class="step">
                <h3><i class="fas fa-key"></i> Backup kodovi</h3>
                <p>Sačuvajte ove kodove na sigurno mjesto. Svaki kod može se iskoristiti samo jednom ako izgubite pristup telefonu.</p>
                <div class="backup-codes">
                    <?php foreach ($_SESSION['2fa_backup_codes'] ?? [] as $code): ?>
                        <div class="backup-code"><?= $code ?></div>
                    <?php endforeach; ?>
                </div>
                <p><i class="fas fa-print"></i> <a href="#" onclick="window.print()">Ispiši kodove</a></p>
            </div>
            
            <a href="dashboard.php" class="button" style="display: block; text-align: center; margin-top: 20px;">
                <i class="fas fa-arrow-right"></i> Nastavi na dashboard
            </a>
            
        <?php else: ?>
            
            <div class="step">
                <h3><i class="fas fa-1"></i> Skeniraj QR kod</h3>
                <p>Otvori Google Authenticator na mobitelu i skeniraj ovaj QR kod.</p>
            </div>
            
            <div class="qr-code">
                <img src="<?= $qrCodeUrl ?>" alt="2FA QR Code">
            </div>
            
            <div class="step">
                <h3><i class="fas fa-2"></i> Ili unesi tajni ključ ručno</h3>
                <div class="secret" onclick="copySecret()">
                    <?= $user['twofa_secret'] ?>
                </div>
                <small>Klikni za kopiranje</small>
            </div>
            
            <div class="step">
                <h3><i class="fas fa-3"></i> Verificiraj kod</h3>
                <p>Unesi 6-znamenkasti kod iz Google Authenticator aplikacije.</p>
                
                <form method="post">
                    <input type="text" name="code" placeholder="000000" maxlength="6" pattern="[0-9]{6}" required>
                    <button type="submit">
                        <i class="fas fa-check"></i>
                        Verificiraj i aktiviraj 2FA
                    </button>
                </form>
            </div>
            
        <?php endif; ?>
    </div>
    
    <script>
        function copySecret() {
            const secret = '<?= $user['twofa_secret'] ?>';
            navigator.clipboard.writeText(secret);
            alert('Tajni ključ kopiran!');
        }
    </script>
</body>
</html>