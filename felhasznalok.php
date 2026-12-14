<?php
// d:\wamp\www\Illatlabor\felhasznalok.php
require_once 'header.php';
require_once 'db.php';

// Jogosultság ellenőrzés: csak admin érheti el
if (!isset($_SESSION['user_szerepkor']) || $_SESSION['user_szerepkor'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$uzenet = '';
$hiba = '';

// Törlés kezelése
if (isset($_GET['torles'])) {
    $del_id = intval($_GET['torles']);
    if ($del_id === intval($_SESSION['user_id'])) {
        $hiba = "Saját magadat nem törölheted a rendszerből!";
    } else {
        $stmt = $pdo->prepare("DELETE FROM felhasznalok WHERE id = ?");
        $stmt->execute([$del_id]);
        $uzenet = "Felhasználó sikeresen törölve!";
    }
}

// Új felhasználó létrehozása vagy módosítás mentése
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $felhasznalonev = trim($_POST['felhasznalonev']);
    $nev = trim($_POST['nev']);
    $szerepkor = $_POST['szerepkor'];
    $jelszo = trim($_POST['jelszo']);

    if (empty($felhasznalonev) || empty($nev)) {
        $hiba = "A felhasználónév és a név kitöltése kötelező!";
    } else {
        // Jelszó validáció, ha megadtak jelszót (vagy új létrehozáskor alapértelmezett, de ha beírtak, ellenőrizzük)
        // Új létrehozáskor, ha üres a jelszó, 'titok123'-at kap, ami nem felel meg a szigorú feltételnek (nincs benne nagybetű), 
        // de az alapértelmezettre engedjük el, ha viszont beírtak valamit, validáljuk!
        $jelszo_ellenorzes_kell = false;
        if ($id == 0 && !empty($_POST['jelszo'])) {
            $jelszo_ellenorzes_kell = true;
        } elseif ($id > 0 && !empty($jelszo)) {
            $jelszo_ellenorzes_kell = true;
        }

        if ($jelszo_ellenorzes_kell && !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[A-Za-z\d]{8,}$/', $jelszo)) {
            $hiba = "A jelszónak min. 8 karakter hosszúnak kell lennie, tartalmaznia kell kis- és nagybetűt, számot, és nem tartalmazhat ékezetet vagy szóközt!";
        } else {
            if ($id > 0) {
                // Módosítás
                if (!empty($jelszo)) {
                    $hash = password_hash($jelszo, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE felhasznalok SET felhasznalonev = ?, nev = ?, szerepkor = ?, jelszo = ? WHERE id = ?");
                    $stmt->execute([$felhasznalonev, $nev, $szerepkor, $hash, $id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE felhasznalok SET felhasznalonev = ?, nev = ?, szerepkor = ? WHERE id = ?");
                    $stmt->execute([$felhasznalonev, $nev, $szerepkor, $id]);
                }
                $uzenet = "Felhasználó adatai sikeresen frissítve!";
            } else {
                // Új létrehozása
                // Ellenőrzés, hogy létezik-e már a felhasználónév
                $check = $pdo->prepare("SELECT id FROM felhasznalok WHERE felhasznalonev = ?");
                $check->execute([$felhasznalonev]);
                if ($check->fetch()) {
                    $hiba = "Ilyen felhasználónévvel már létezik fiók!";
                } else {
                    $vegleges_jelszo = !empty($jelszo) ? $jelszo : 'Titok123!'; // Ha üres, biztonságos alapértelmezett
                    $hash = password_hash($vegleges_jelszo, PASSWORD_DEFAULT);

                    $stmt = $pdo->prepare("INSERT INTO felhasznalok (felhasznalonev, nev, szerepkor, jelszo, regisztracio_datuma) VALUES (?, ?, ?, ?, NOW())");
                    $stmt->execute([$felhasznalonev, $nev, $szerepkor, $hash]);
                    $uzenet = "Új felhasználó sikeresen létrehozva!";
                }
            }
        }
    }
}

// Szerkesztendő elem lekérése, ha van ID
$edit_user = null;
if (isset($_GET['szerkesztes'])) {
    $edit_id = intval($_GET['szerkesztes']);
    $stmt = $pdo->prepare("SELECT * FROM felhasznalok WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_user = $stmt->fetch();
}

// Összes felhasználó lekérdezése
$users = $pdo->query("SELECT * FROM felhasznalok ORDER BY id ASC")->fetchAll();
?>

<style>
    .users-container {
        max-width: 950px;
        margin: 30px auto;
        background: #fff;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        position: relative;
        overflow: hidden;
    }
    .users-title {
        color: #2c3e50;
        border-bottom: 2px solid #d35400;
        padding-bottom: 10px;
        margin-top: 0;
        font-size: 28px;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
        background: #fff;
    }
    th, td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid #e9ecef;
    }
    th {
        background: #2c3e50;
        color: white;
        font-size: 14px;
    }
    tr:hover { background: #f8f9fa; }
    .badge {
        padding: 5px 10px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: bold;
    }
    .badge-admin { background: #e67e22; color: white; }
    .badge-user { background: #27ae60; color: white; }
    
    .action-btns a {
        text-decoration: none;
        padding: 6px 10px;
        border-radius: 4px;
        font-size: 14px;
        margin-right: 5px;
        display: inline-block;
    }
    .btn-edit { background: #3498db; color: white; }
    .btn-edit:hover { background: #2980b9; }
    .btn-delete { background: #e74c3c; color: white; }
    .btn-delete:hover { background: #c0392b; }

    .form-card {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
        margin-top: 30px;
        border: 1px solid #e9ecef;
        border-left: 5px solid #d35400;
    }
    .form-card h3 { margin-top: 0; color: #d35400; }
    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
    }
    .form-group { margin-bottom: 15px; }
    .form-group.full { grid-column: span 2; }
    label { display: block; margin-bottom: 5px; font-weight: bold; color: #34495e; font-size: 13px; }
    input, select {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box;
    }
    .password-container {
        position: relative;
    }
    .password-container input {
        width: 100%;
        padding-right: 40px;
        box-sizing: border-box;
    }
    .toggle-password {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        font-size: 18px;
        user-select: none;
    }

    .btn-submit {
        background: #d35400;
        color: white;
        border: none;
        padding: 12px 25px;
        font-size: 15px;
        font-weight: bold;
        border-radius: 4px;
        cursor: pointer;
        width: 100%;
    }
    .btn-submit:hover { background: #ba4a00; }
    .btn-cancel {
        display: inline-block;
        background: #95a5a6;
        color: white;
        text-decoration: none;
        padding: 10px 20px;
        border-radius: 4px;
        text-align: center;
        margin-top: 10px;
        font-weight: bold;
    }

    .alert-success { background: #e8f8f5; color: #117a65; padding: 12px; border-radius: 5px; margin-bottom: 15px; font-weight: bold; text-align: center; border: 1px solid #a3e4d7; }
    
    /* Rezgő és piros hiba doboz */
    @keyframes shake {
        0% { transform: translateX(0); }
        20% { transform: translateX(-8px); }
        40% { transform: translateX(8px); }
        60% { transform: translateX(-8px); }
        80% { transform: translateX(8px); }
        100% { transform: translateX(0); }
    }
    .alert-error {
        background: #fadbd8;
        color: #922b21;
        padding: 12px;
        border-radius: 5px;
        margin-bottom: 15px;
        border: 2px solid #e74c3c;
        text-align: center;
        font-weight: bold;
        animation: shake 0.4s ease-in-out;
    }

    /* Háttér dekorációk - Forgó korona és elemek */
    .decor-users { position: absolute; user-select: none; pointer-events: none; opacity: 0.2; z-index: 0; }
    
    @keyframes spinCrown {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    @keyframes floatUsers {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-15px); }
        100% { transform: translateY(0px); }
    }

    .icon-crown { top: 15px; right: 25px; font-size: 65px; animation: spinCrown 10s linear infinite; }
    .icon-users-group { bottom: 20px; left: 20px; font-size: 60px; animation: floatUsers 5s ease-in-out infinite; }
</style>

<div class="users-container">
    <!-- Forgó korona és lebegő ikon a háttérben -->
    <div class="decor-users icon-crown">👑</div>
    <div class="decor-users icon-users-group">👥</div>

    <h2 class="users-title" style="position: relative; z-index: 1;">👑 Felhasználók Kezelése (Admin felület)</h2>

    <?php if (!empty($uzenet)): ?>
        <div class="alert-success" style="position: relative; z-index: 1;"><?= htmlspecialchars($uzenet) ?></div>
    <?php endif; ?>

    <!-- Kliens oldali dinamikus hiba doboz -->
    <div id="clientErrorBox" class="alert-error" style="position: relative; z-index: 1; display: none;"></div>

    <!-- Szerver oldali hiba doboz (ha már létezik a felhasználó vagy rossz a jelszó) -->
    <?php if (!empty($hiba)): ?>
        <div id="serverErrorBox" class="alert-error" style="position: relative; z-index: 1;"><?= htmlspecialchars($hiba) ?></div>
    <?php endif; ?>

    <!-- Felhasználók listája táblázatban -->
    <div style="overflow-x: auto; position: relative; z-index: 1;">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Felhasználónév</th>
                    <th>Teljes Név</th>
                    <th>Szerepkör</th>
                    <th>Regisztráció Dátuma</th>
                    <th style="text-align: center;">Műveletek</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td><strong><?= htmlspecialchars($u['felhasznalonev']) ?></strong></td>
                    <td><?= htmlspecialchars($u['nev']) ?></td>
                    <td>
                        <span class="badge <?= $u['szerepkor'] === 'admin' ? 'badge-admin' : 'badge-user' ?>">
                            <?= ucfirst($u['szerepkor']) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($u['regisztracio_datuma']) ?></td>
                    <td style="text-align: center;" class="action-btns">
                        <a href="felhasznalok.php?szerkesztes=<?= $u['id'] ?>" class="btn-edit" title="Szerkesztés">✏️</a>
                        <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                            <a href="felhasznalok.php?torles=<?= $u['id'] ?>" class="btn-delete" title="Törlés" onclick="return confirm('Biztosan törölni szeretnéd ezt a felhasználót?')">🗑️</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Új felhasználó létrehozása vagy szerkesztése űrlap -->
    <div class="form-card" style="position: relative; z-index: 1;">
        <h3><?= $edit_user ? '✏️ Felhasználó szerkesztése: ' . htmlspecialchars($edit_user['felhasznalonev']) : '➕ Új felhasználó létrehozása' ?></h3>
        
        <form method="POST" onsubmit="return validateUserForm()">
            <?php if ($edit_user): ?>
                <input type="hidden" name="id" value="<?= $edit_user['id'] ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label>Felhasználónév:</label>
                    <input type="text" name="felhasznalonev" id="felhasznalonev" required value="<?= htmlspecialchars($edit_user['felhasznalonev'] ?? '') ?>" placeholder="pl. anna123">
                </div>

                <div class="form-group">
                    <label>Teljes név:</label>
                    <input type="text" name="nev" required value="<?= htmlspecialchars($edit_user['nev'] ?? '') ?>" placeholder="pl. Kiss Anna">
                </div>

                <div class="form-group">
                    <label>Szerepkör:</label>
                    <select name="szerepkor">
                        <option value="user" <?= (isset($edit_user) && $edit_user['szerepkor'] === 'user') ? 'selected' : '' ?>>User (Felhasználó)</option>
                        <option value="admin" <?= (isset($edit_user) && $edit_user['szerepkor'] === 'admin') ? 'selected' : '' ?>>Admin (Adminisztrátor)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Jelszó <?= $edit_user ? '(Hagyd üresen, ha nem akarod változtatni)' : '(Min. 8 karakter, kis-/nagybetű, szám)' ?>:</label>
                    <div class="password-container">
                        <input type="password" name="jelszo" id="admin_jelszo" placeholder="••••••••">
                        <span class="toggle-password" id="toggleBtn" onclick="togglePassword()">👁️</span>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-submit"><?= $edit_user ? '💾 Módosítások mentése' : '🚀 Új felhasználó rögzítése' ?></button>
            
            <?php if ($edit_user): ?>
                <a href="felhasznalok.php" class="btn-cancel">Mégse</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<script>
    function togglePassword() {
        const passwordInput = document.getElementById('admin_jelszo');
        const toggleBtn = document.getElementById('toggleBtn');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            toggleBtn.textContent = '🙈';
        } else {
            passwordInput.type = 'password';
            toggleBtn.textContent = '👁️';
        }
    }

    // Egyedi figyelmeztető hang lejátszása (Web Audio API)
    function playWarningSound() {
        try {
            const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            const now = audioCtx.currentTime;
            [300, 200].forEach((freq, index) => {
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();
                osc.type = 'sawtooth';
                osc.frequency.setValueAtTime(freq, now + index * 0.15);
                gain.gain.setValueAtTime(0, now + index * 0.15);
                gain.gain.linearRampToValueAtTime(0.2, now + index * 0.15 + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.001, now + index * 0.15 + 0.2);
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start(now + index * 0.15);
                osc.stop(now + index * 0.15 + 0.25);
            });
        } catch(e) {}
    }

    function showClientError(msg) {
        const box = document.getElementById('clientErrorBox');
        box.innerText = msg;
        box.style.display = 'block';
        playWarningSound();
        box.style.animation = 'none';
        box.offsetHeight; 
        box.style.animation = 'shake 0.4s ease-in-out';
    }

    function validateUserForm() {
        const jelszoInput = document.getElementById('admin_jelszo').value;
        
        // Ha megadtak jelszót (vagy új létrehozásnál van), ellenőrizzük a kritériumokat
        if (jelszoInput.length > 0) {
            const regex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[A-Za-z\d]{8,}$/;
            if (!regex.test(jelszoInput)) {
                showClientError("Hiba: A jelszónak legalább 8 karakter hosszúnak kell lennie, tartalmaznia kell kis- és nagybetűt, számot, és nem tartalmazhat ékezetet vagy szóközt!");
                return false;
            }
        }
        return true;
    }

    // Ha a szerveroldalról jött hiba (pl. létező felhasználónév), lejátszuk a figyelmeztető hangot és rezgetjük
    window.addEventListener('DOMContentLoaded', () => {
        const sErr = document.getElementById('serverErrorBox');
        if (sErr) {
            playWarningSound();
        }
    });
</script>

<?php 
require_once 'footer.php'; 
?>