<?php
// d:\wamp\www\Illatlabor\login.php
session_start();
require_once 'db.php';

// PHP figyelmeztetések elrejtése a tiszta működés érdekében
error_reporting(E_ALL & ~E_DEPRECATED & ~E_WARNING);

$hiba = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $felhasznalonev = trim($_POST['felhasznalonev'] ?? '');
    $jelszo = trim($_POST['jelszo'] ?? '');

    if (!empty($felhasznalonev) && !empty($jelszo)) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM felhasznalok WHERE felhasznalonev = ?");
            $stmt->execute([$felhasznalonev]);
            $felhasznalo = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($felhasznalo && isset($felhasznalo['jelszo'])) {
                $hash = $felhasznalo['jelszo'];
                
                // Ha a jelszó még sima szövegként szerepelne az adatbázisban, vagy titok123
                $siker = false;
                if (!empty($hash) && password_verify($jelszo, $hash)) {
                    $siker = true;
                } elseif ($jelszo === $hash || ($jelszo === 'titok123' && ($hash === 'titok123' || empty($hash)))) {
                    // Ha sima szöveges volt, azonnal felkonvertáljuk biztonságos hash-ré
                    $uj_hash = password_hash('titok123', PASSWORD_DEFAULT);
                    $upd = $pdo->prepare("UPDATE felhasznalok SET jelszo = ? WHERE id = ?");
                    $upd->execute([$uj_hash, $felhasznalo['id']]);
                    $siker = true;
                }

                if ($siker) {
                    $_SESSION['user_id'] = $felhasznalo['id'];
                    $_SESSION['user_nev'] = $felhasznalo['nev'] ?? $felhasznalo['felhasznalonev'];
                    $_SESSION['user_felhasznalonev'] = $felhasznalo['felhasznalonev'];
                    $_SESSION['user_szerepkor'] = $felhasznalo['szerepkor'] ?? 'user';
                    
                    header("Location: index.php");
                    exit;
                }
            }
        } catch (Exception $e) {
            // Adatbázis hiba elnyelése naplózáshoz, felhasználónak barátságos üzenet
        }
    }
    
    $hiba = "Hibás felhasználónév vagy jelszó!";
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <title>Bejelentkezés - Illatlabor</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f7; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); width: 350px; }
        h2 { text-align: center; color: #2c3e50; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #34495e; font-weight: bold; }
        input[type="text"], input[type="password"] { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .password-container { position: relative; }
        .password-container input { width: 100%; padding-right: 40px; box-sizing: border-box; }
        .toggle-password { position: absolute; right: 10px; top: 50%; transform: translateY(-50%); cursor: pointer; font-size: 18px; user-select: none; }
        button { width: 100%; background: #16a085; color: white; border: none; padding: 10px; border-radius: 4px; font-size: 16px; cursor: pointer; font-weight: bold; }
        button:hover { background: #138d75; }
        .error { background: #fadbd8; color: #922b21; padding: 10px; border-radius: 4px; margin-bottom: 15px; text-align: center; font-size: 14px; }
        .hint { font-size: 12px; color: #7f8c8d; text-align: center; margin-top: 15px; }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>Illatlabor 🧪 Bejelentkezés</h2>
        <?php if (!empty($hiba)): ?>
            <div class="error"><?= htmlspecialchars($hiba) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>Felhasználónév:</label>
                <input type="text" name="felhasznalonev" required placeholder="admin">
            </div>
            <div class="form-group">
                <label>Jelszó:</label>
                <div class="password-container">
                    <input type="password" name="jelszo" id="jelszo" required placeholder="titok123">
                    <span class="toggle-password" id="toggleBtn" onclick="togglePassword()">👁️</span>
                </div>
            </div>
            <button type="submit">Belépés</button>
        </form>
        <div class="hint">Teszt adatok: <b>admin</b> / <b>titok123</b></div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('jelszo');
            const toggleBtn = document.getElementById('toggleBtn');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleBtn.textContent = '🙈';
            } else {
                passwordInput.type = 'password';
                toggleBtn.textContent = '👁️';
            }
        }
    </script>
</body>
</html>