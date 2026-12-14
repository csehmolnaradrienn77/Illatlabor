<?php
// d:\wamp\www\Illatlabor\profil.php
require_once 'header.php';
require_once 'db.php';

$uzenet = '';
$hiba = '';

// Felhasználó adatainak lekérdezése
$stmt = $pdo->prepare("SELECT * FROM felhasznalok WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Jelszóváltoztatás feldolgozása
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['uj_jelszo_feldolgozás'])) {
    $regi_jelszo = $_POST['regi_jelszo'] ?? '';
    $uj_jelszo1 = $_POST['uj_jelszo1'] ?? '';
    $uj_jelszo2 = $_POST['uj_jelszo2'] ?? '';

    if (!password_verify($regi_jelszo, $user['jelszo'])) {
        $hiba = "A megadott régi jelszó helytelen!";
    } elseif ($uj_jelszo1 !== $uj_jelszo2) {
        $hiba = "A két új jelszó nem egyezik meg!";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[A-Za-z\d]{8,}$/', $uj_jelszo1)) {
        $hiba = "A jelszónak legalább 8 karakter hosszúnak kell lennie, tartalmaznia kell kis- és nagybetűt, valamint számot, és kizárólag az angol ABC karaktereit használhatja (szóköz és ékezetek nélkül)!";
    } else {
        $uj_hash = password_hash($uj_jelszo1, PASSWORD_DEFAULT);
        $upd = $pdo->prepare("UPDATE felhasznalok SET jelszo = ? WHERE id = ?");
        $upd->execute([$uj_hash, $user['id']]);
        
        $uzenet = "Jelszó sikeresen módosítva!";
        $user['jelszo'] = $uj_hash;
    }
}
?>

<style>
    .profile-container {
        max-width: 750px;
        margin: 30px auto;
        background: #fff;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        position: relative;
        overflow: hidden;
    }
    .profile-title {
        color: #2c3e50;
        border-bottom: 2px solid #1abc9c;
        padding-bottom: 10px;
        margin-top: 0;
        font-size: 28px;
    }
    .info-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
        background: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 25px;
        border: 1px solid #e9ecef;
    }
    .info-item label {
        font-weight: bold;
        color: #7f8c8d;
        font-size: 13px;
        display: block;
        margin-bottom: 4px;
    }
    .info-item span {
        font-size: 15px;
        color: #2c3e50;
        font-weight: bold;
        word-break: break-all;
    }
    .section-title {
        color: #16a085;
        font-size: 20px;
        margin-top: 30px;
        margin-bottom: 15px;
        border-bottom: 1px dashed #bdc3c7;
        padding-bottom: 5px;
    }
    .form-group {
        margin-bottom: 18px;
    }
    .form-group label {
        display: block;
        margin-bottom: 6px;
        font-weight: bold;
        color: #34495e;
    }
    .password-container {
        position: relative;
    }
    .password-container input {
        width: 100%;
        padding: 10px 40px 10px 10px;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box;
    }
    .toggle-password {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        font-size: 18px;
        user-select: none;
    }
    .criteria-box {
        background: #eef2f3;
        padding: 12px;
        border-radius: 6px;
        font-size: 13px;
        color: #34495e;
        margin-bottom: 20px;
        line-height: 1.5;
        border-left: 4px solid #3498db;
    }
    .criteria-box ul {
        margin: 5px 0 0 20px;
        padding: 0;
    }
    .btn-submit {
        background: #1abc9c;
        color: white;
        border: none;
        padding: 12px 25px;
        font-size: 16px;
        font-weight: bold;
        border-radius: 5px;
        cursor: pointer;
        width: 100%;
        transition: background 0.2s;
    }
    .btn-submit:hover { background: #16a085; }

    .alert-success {
        background: #e8f8f5;
        color: #117a65;
        padding: 12px;
        border-radius: 5px;
        margin-bottom: 20px;
        border: 1px solid #a3e4d7;
        text-align: center;
        font-weight: bold;
    }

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
        margin-bottom: 20px;
        border: 2px solid #e74c3c;
        text-align: center;
        font-weight: bold;
        animation: shake 0.4s ease-in-out;
    }

    .decor-profile {
        position: absolute;
        user-select: none;
        pointer-events: none;
        opacity: 0.2;
        z-index: 0;
    }
    @keyframes spinSlow {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    @keyframes floatUpDown {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-12px); }
        100% { transform: translateY(0px); }
    }
    @keyframes moveLeftRight {
        0% { transform: translateX(0px); }
        50% { transform: translateX(15px); }
        100% { transform: translateX(0px); }
    }

    .icon-user { top: 20px; right: 25px; font-size: 65px; animation: floatUpDown 4s ease-in-out infinite; }
    .icon-keyboard { bottom: 15px; left: 20px; font-size: 60px; animation: spinSlow 18s linear infinite; }
    .icon-magnifier { top: 45%; right: 15px; font-size: 50px; animation: moveLeftRight 5s ease-in-out infinite; }
    .icon-abc { bottom: 30px; right: 30px; font-size: 55px; animation: floatUpDown 6s ease-in-out infinite 1s; }
</style>

<div class="profile-container">
    <div class="decor-profile icon-user">👤</div>
    <div class="decor-profile icon-keyboard">⌨️</div>
    <div class="decor-profile icon-magnifier">🔍</div>
    <div class="decor-profile icon-abc">🔠</div>

    <h2 class="profile-title" style="position: relative; z-index: 1;">👤 Saját Profilom</h2>

    <?php if (!empty($uzenet)): ?>
        <div class="alert-success" style="position: relative; z-index: 1;"><?= htmlspecialchars($uzenet) ?></div>
    <?php endif; ?>

    <div id="clientErrorBox" class="alert-error" style="position: relative; z-index: 1; display: none;"></div>

    <?php if (!empty($hiba)): ?>
        <div id="serverErrorBox" class="alert-error" style="position: relative; z-index: 1;"><?= htmlspecialchars($hiba) ?></div>
    <?php endif; ?>

    <!-- Felhasználói adatok kártya -->
    <div class="info-grid" style="position: relative; z-index: 1;">
        <div class="info-item">
            <label>Felhasználónév:</label>
            <span><?= htmlspecialchars($user['felhasznalonev']) ?></span>
        </div>
        <div class="info-item">
            <label>Teljes név:</label>
            <span><?= htmlspecialchars($user['nev']) ?></span>
        </div>
        <div class="info-item">
            <label>E-mail cím:</label>
            <span><?= htmlspecialchars($user['felhasznalonev']) ?>@illatlabor.hu</span>
        </div>
        <div class="info-item">
            <label>Szerepkör:</label>
            <span style="color: <?= $user['szerepkor'] === 'admin' ? '#e67e22' : '#27ae60' ?>;"><?= ucfirst($user['szerepkor']) ?></span>
        </div>
        <div class="info-item" style="grid-column: span 2;">
            <label>Profil létrehozásának dátuma:</label>
            <span><?= htmlspecialchars($user['regisztracio_datuma']) ?></span>
        </div>
    </div>

    <div class="section-title" style="position: relative; z-index: 1;">🔒 Új jelszó létrehozása</div>

    <div class="criteria-box" style="position: relative; z-index: 1;">
        <strong>Jelszó kritériumok és szabályok:</strong>
        <ul>
            <li>Minimum 8 karakter hosszúnak kell lennie.</li>
            <li>Kis- és nagybetűk, valamint legalább 1 szám kötelező.</li>
            <li>Kizárólag az angol ABC karaktereit használhatja.</li>
            <li><strong>Tiltott karakterek:</strong> szóköz, ékezetes betűk (á, é, í, ó, ö, ő, ú, ü, ű), speciális írásjelek.</li>
        </ul>
    </div>

    <form method="POST" style="position: relative; z-index: 1;" onsubmit="return validateForm()">
        <input type="hidden" name="uj_jelszo_feldolgozás" value="1">
        
        <div class="form-group">
            <label>Régi jelszó:</label>
            <div class="password-container">
                <input type="password" name="regi_jelszo" id="regi_jelszo" required value="<?= htmlspecialchars($_POST['regi_jelszo'] ?? '') ?>">
                <span class="toggle-password" onclick="togglePass('regi_jelszo', this)">👁️</span>
            </div>
        </div>

        <div class="form-group">
            <label>Új jelszó:</label>
            <div class="password-container">
                <input type="password" name="uj_jelszo1" id="uj_jelszo1" required value="<?= htmlspecialchars($_POST['uj_jelszo1'] ?? '') ?>">
                <span class="toggle-password" onclick="togglePass('uj_jelszo1', this)">👁️</span>
            </div>
        </div>

        <div class="form-group">
            <label>Új jelszó ismét:</label>
            <div class="password-container">
                <input type="password" name="uj_jelszo2" id="uj_jelszo2" required value="<?= htmlspecialchars($_POST['uj_jelszo2'] ?? '') ?>">
                <span class="toggle-password" onclick="togglePass('uj_jelszo2', this)">👁️</span>
            </div>
        </div>

        <button type="submit" class="btn-submit">Jelszó módosítása</button>
    </form>
</div>

<script>
    function togglePass(fieldId, iconEl) {
        const input = document.getElementById(fieldId);
        if (input.type === 'password') {
            input.type = 'text';
            iconEl.textContent = '🙈';
        } else {
            input.type = 'password';
            iconEl.textContent = '👁️';
        }
    }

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

    function validateForm() {
        const p1 = document.getElementById('uj_jelszo1').value;
        const p2 = document.getElementById('uj_jelszo2').value;
        
        const regex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[A-Za-z\d]{8,}$/;

        if (p1 !== p2) {
            showClientError("Hiba: A két új jelszó nem egyezik meg!");
            return false;
        }
        if (!regex.test(p1)) {
            showClientError("Hiba: A jelszónak min. 8 karakter hosszúnak kell lennie, tartalmaznia kell kis- és nagybetűt, számot, és nem tartalmazhat ékezetet vagy szóközt!");
            return false;
        }
        return true;
    }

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