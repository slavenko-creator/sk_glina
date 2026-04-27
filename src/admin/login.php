<?php
session_start();

/*
|--------------------------------------------------------------------------
| Konstante i konfiguracija
|--------------------------------------------------------------------------
*/
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 15 * 60); // 15 minuta u sekundama
define('LOGIN_ATTEMPTS_WINDOW', 15 * 60); // 15 minuta
define('CLEANUP_DAYS', 7); // Briši zapise starije od 7 dana

// Relativna putanja za redirect
define('BASE_PATH', ''); // Prazno jer su fajlovi u istom direktoriju

// Ako je korisnik već prijavljen → dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    header('Location: dashboard.php');
    exit;
}

require_once __DIR__ . '/config.php';

// ===== AUTO CLEANUP - Briši stare zapise =====
try {
    // Briši zapise starije od CLEANUP_DAYS dana
    $cleanupStmt = $pdo->prepare("DELETE FROM login_attempts WHERE attempt_time < NOW() - INTERVAL ? DAY");
    $cleanupStmt->execute([CLEANUP_DAYS]);
    
} catch (PDOException $e) {
    error_log('Auto cleanup greška: ' . $e->getMessage());
}

$error = '';
$remainingAttempts = MAX_LOGIN_ATTEMPTS;
$showForm = true;

/*
|--------------------------------------------------------------------------
| Funkcija za provjeru je li IP adresa lokalna (dopuštena za login)
|--------------------------------------------------------------------------
*/
function isLocalIp($ip) {
    // Provjera IPv4 lokalnih adresa
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $parts = explode('.', $ip);
        if (count($parts) == 4) {
            $firstThree = $parts[0] . '.' . $parts[1] . '.' . $parts[2];
            // Cijeli 192.168.0.x subnet
            if ($firstThree === '192.168.0') {
                return true;
            }
        }
    }
    
    // Provjera localhost i IPv6 localhost
    if ($ip === '127.0.0.1' || $ip === '::1' || $ip === 'localhost') {
        return true;
    }
    
    return false;
}

/*
|--------------------------------------------------------------------------
| Provjera IP blokade
|--------------------------------------------------------------------------
*/
function isIpBlocked($pdo, $ip) {
    try {
        $cutoff = date('Y-m-d H:i:s', time() - LOCKOUT_TIME);
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as attempt_count 
            FROM login_attempts 
            WHERE ip_address = ? 
            AND attempt_time > ?
        ");
        $stmt->execute([$ip, $cutoff]);
        $attempts = $stmt->fetchColumn();
        
        return $attempts >= MAX_LOGIN_ATTEMPTS;
    } catch (PDOException $e) {
        error_log('IP blokada provjera greška: ' . $e->getMessage());
        return false;
    }
}

function logFailedAttempt($pdo, $ip, $username = '') {
    try {
        $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_address, username) VALUES (?, ?)");
        $stmt->execute([$ip, $username]);
    } catch (PDOException $e) {
        error_log('Logiranje neuspjelog pokušaja greška: ' . $e->getMessage());
    }
}

function getRemainingAttempts($pdo, $ip) {
    try {
        $cutoff = date('Y-m-d H:i:s', time() - LOGIN_ATTEMPTS_WINDOW);
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM login_attempts 
            WHERE ip_address = ? 
            AND attempt_time > ?
        ");
        $stmt->execute([$ip, $cutoff]);
        $attempts = $stmt->fetchColumn();
        
        return max(0, MAX_LOGIN_ATTEMPTS - $attempts);
    } catch (PDOException $e) {
        error_log('Dohvaćanje preostalih pokušaja greška: ' . $e->getMessage());
        return MAX_LOGIN_ATTEMPTS;
    }
}

/*
|--------------------------------------------------------------------------
| Obrada login forme
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Dohvati IP adresu
    $ip = $_SERVER['HTTP_CLIENT_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'];
    
    // PRVA PROVJERA: Je li IP adresa lokalna?
    if (!isLocalIp($ip)) {
        $error = 'Pristup odbijen. Prijava je dopuštena samo s lokalne mreže (192.168.0.x) ili localhost-a.';
        $showForm = false;
    }
    // Provjeri je li IP blokiran
    elseif (isIpBlocked($pdo, $ip)) {
        $error = 'Previše neuspjelih pokušaja. Pokušajte ponovno za 15 minuta.';
        $showForm = false;
    } else {
        
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // Koliko još pokušaja ima?
        $remainingAttempts = getRemainingAttempts($pdo, $ip);
        
        if ($username === '' || $password === '') {
            $error = 'Molimo unesite korisničko ime i lozinku.';
            logFailedAttempt($pdo, $ip, $username);
        } else {
            
            try {
                // Dohvati korisnika
                $stmt = $pdo->prepare("
                    SELECT id, username, password_hash, role
                    FROM users
                    WHERE username = ? OR email = ?
                    LIMIT 1
                ");
                $stmt->execute([$username, $username]);
                $user = $stmt->fetch();
                
                if (!$user || !password_verify($password, $user['password_hash'])) {
                    // Neuspješan login
                    $error = 'Neispravno korisničko ime, email ili lozinka.';
                    logFailedAttempt($pdo, $ip, $username);
                    
                    // Ažuriraj preostale pokušaje
                    $remainingAttempts = getRemainingAttempts($pdo, $ip);
                    
                    if ($remainingAttempts <= 0) {
                        $error = 'Previše neuspjelih pokušaja. Pokušajte ponovno za 15 minuta.';
                        $showForm = false;
                    } else {
                        $error .= " Preostalo pokušaja: $remainingAttempts";
                    }
                    
                } else {
                    // Uspješna prijava - očisti stare pokušaje
                    $cleanupStmt = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?");
                    $cleanupStmt->execute([$ip]);
                    
                    $cleanupUserStmt = $pdo->prepare("DELETE FROM login_attempts WHERE username = ?");
                    $cleanupUserStmt->execute([$username]);
                    
                    // Normalan login (bez 2FA)
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['login_time'] = time();
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    
                    // Regeneriraj session ID
                    session_regenerate_id(true);
                    
                    header('Location: dashboard.php');
                    exit;
                }
                
            } catch (PDOException $e) {
                error_log('Login greška: ' . $e->getMessage());
                $error = 'Greška baze podataka. Molimo pokušajte kasnije.';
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
    <title>Prijava – SK Glina Web Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background: #f1f5f9;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-wrapper {
            max-width: 450px;
            width: 90%;
            margin: 20px auto;
        }

        .login-container {
            background: white;
            border-radius: 12px;
            padding: 40px 35px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            border: 1px solid #e2e8f0;
            position: relative;
            overflow: hidden;
        }

        .login-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #ffd700, #002B5C, #ffd700);
        }

        .login-container h1 {
            font-size: 2rem;
            color: #002B5C;
            margin-bottom: 0.5rem;
            text-align: center;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .login-container h1 i {
            color: #ffd700;
            margin-right: 10px;
        }

        .login-subtitle {
            text-align: center;
            color: #64748b;
            font-size: 0.95rem;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e2e8f0;
        }

        .alert {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 25px;
            color: #b91c1c;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert i {
            color: #ef4444;
            font-size: 1.2rem;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #002B5C;
            font-size: 0.95rem;
        }

        .form-group label i {
            color: #ffd700;
            margin-right: 5px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #f8fafc;
        }

        .form-group input:focus {
            outline: none;
            border-color: #ffd700;
            box-shadow: 0 0 0 4px rgba(255, 215, 0, 0.1);
            background: white;
        }

        .form-group input:hover {
            border-color: #cbd5e1;
        }

        button[type="submit"] {
            width: 100%;
            padding: 14px 20px;
            background: #002B5C;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 4px 6px rgba(0, 43, 92, 0.2);
        }

        button[type="submit"]:hover {
            background: #ffd700;
            color: #002B5C;
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0, 43, 92, 0.3);
        }

        button[type="submit"] i {
            font-size: 1.1rem;
        }

        .attempts-info {
            margin-top: 20px;
            padding: 15px;
            background: #f8fafc;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            text-align: center;
        }

        .attempts-info span {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: #64748b;
            font-size: 0.9rem;
        }

        .attempts-info i {
            color: #ffd700;
        }

        .attempts-warning {
            color: #dc2626 !important;
            font-weight: 600;
        }

        .attempts-warning i {
            color: #dc2626 !important;
        }

        .security-badge {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
            font-size: 0.8rem;
            color: #64748b;
        }

        .security-badge span {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .security-badge i {
            color: #22c55e;
        }

        .blocked-container {
            text-align: center;
            padding: 20px 0;
        }

        .blocked-icon {
            font-size: 4rem;
            color: #dc2626;
            margin-bottom: 20px;
            background: #fee2e2;
            width: 100px;
            height: 100px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            border: 4px solid #fecaca;
        }

        .blocked-title {
            color: #002B5C;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .blocked-text {
            color: #64748b;
            margin-bottom: 25px;
            line-height: 1.6;
        }

        .retry-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 25px;
            background: #f1f5f9;
            color: #002B5C;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: 1px solid #e2e8f0;
        }

        .retry-link:hover {
            background: #ffd700;
            color: #002B5C;
            transform: translateY(-2px);
            border-color: #ffd700;
        }

        .retry-link:hover i {
            color: #002B5C;
        }

        @media (max-width: 480px) {
            .login-wrapper {
                width: 95%;
            }
            
            .login-container {
                padding: 30px 20px;
            }
            
            .login-container h1 {
                font-size: 1.6rem;
            }
            
            button[type="submit"] {
                padding: 12px;
                font-size: 1rem;
            }
            
            .security-badge {
                flex-direction: column;
                align-items: center;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-container">
            <h1>
                <i class="fas fa-arrow-right-to-bracket"></i> 
                SK Glina Web Admin
            </h1>
            <div class="login-subtitle">
                <i class="fas fa-shield-alt" style="color: #ffd700; margin-right: 5px;"></i>
                Sigurna prijava u sustav
            </div>

            <?php if ($error): ?>
                <div class="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($showForm): ?>
                <form method="post">
                    <div class="form-group">
                        <label for="username">
                            <i class="fas fa-user"></i> Korisničko ime ili email
                        </label>
                        <input type="text" id="username" name="username" required
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                               autocomplete="username" autofocus
                               placeholder="unesite korisničko ime ili email">
                    </div>

                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-lock"></i> Lozinka
                        </label>
                        <input type="password" id="password" name="password" required
                               autocomplete="current-password"
                               placeholder="••••••••">
                    </div>

                    <button type="submit">
                        <i class="fas fa-arrow-right-to-bracket"></i>
                        Prijava
                    </button>
                    
                    <div class="attempts-info">
                        <?php if ($remainingAttempts < 3): ?>
                            <span class="attempts-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                                ⚠️ Preostalo pokušaja: <?= $remainingAttempts ?>
                            </span>
                        <?php else: ?>
                            <span>
                                <i class="fas fa-shield"></i>
                                Preostalo pokušaja: <?= $remainingAttempts ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </form>
            <?php else: ?>
                <div class="blocked-container">
                    <div class="blocked-icon">
                        <i class="fas fa-lock"></i>
                    </div>
                    <div class="blocked-title">
                        Pristup ograničen
                    </div>
                    <div class="blocked-text">
                        <?php if (strpos($error, 'Pristup odbijen') !== false): ?>
                            Prijava.
                        <?php else: ?>
                            Previše neuspjelih pokušaja prijave.<br>
                            Pokušajte ponovno za 15 minuta.
                        <?php endif; ?>
                    </div>
                    <a href="login.php" class="retry-link">
                        <i class="fas fa-rotate-right"></i>
                        Pokušaj ponovno
                    </a>
                </div>
            <?php endif; ?>

            <div class="security-badge">
                <span><i class="fas fa-shield-alt"></i> </span>
                <span><i class="fas fa-clock"></i> 15 min blokada</span>
                <span><i class="fas fa-fingerprint"></i> 5 pokušaja</span>
                <span><i class="fas fa-network-wired"></i> </span>
            </div>
        </div>
    </div>
</body>
</html>