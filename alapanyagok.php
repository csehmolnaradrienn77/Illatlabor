<?php
// d:\wamp\www\Illatlabor\alapanyagok.php
require_once 'header.php';
require_once 'db.php';

$uzenet = '';
$hiba = '';

// Alapanyag törlése
if (isset($_GET['torol'])) {
    $id = intval($_GET['torol']);
    try {
        $stmt = $pdo->prepare("DELETE FROM alapanyagok WHERE id = ?");
        $stmt->execute([$id]);
        $uzenet = "Alapanyag sikeresen törölve!";
    } catch (Exception $e) {
        $hiba = "Hiba a törlés során: " . $e->getMessage();
    }
}

// Új alapanyag hozzáadása vagy szerkesztése
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    $nev = trim($_POST['nev'] ?? '');
    $kategoria_id = intval($_POST['kategoria_id'] ?? 0);
    $ar_ml = floatval(str_replace(',', '.', $_POST['ar_ml'] ?? '0'));
    $leiras = trim($_POST['leiras'] ?? '');

    if (empty($nev)) {
        $hiba = "Az alapanyag neve kötelező!";
    } else {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE alapanyagok SET nev = ?, kategoria_id = ?, ar_ml = ?, leiras = ? WHERE id = ?");
            $stmt->execute([$nev, $kategoria_id, $ar_ml, $leiras, $id]);
            $uzenet = "Alapanyag sikeresen frissítve!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO alapanyagok (nev, kategoria_id, ar_ml, leiras) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nev, $kategoria_id, $ar_ml, $leiras]);
            $uzenet = "Új alapanyag sikeresen rögzítve!";
        }
    }
}

// Kategóriák lekérése a űrlaphoz
$kategoriak = [];
try {
    $kat_stmt = $pdo->query("SELECT * FROM kategoriak ORDER BY id");
    $kategoriak = $kat_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $kategoriak = [];
}

// Alapanyagok lekérdezése JOIN-nal a kategóriák táblából
$alapanyag_csoportok = [];
try {
    $stmt = $pdo->query("
        SELECT a.*, k.nev AS csoport_nev 
        FROM alapanyagok a 
        LEFT JOIN kategoriak k ON a.kategoria_id = k.id 
        ORDER BY k.id, a.nev
    ");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $csoport = $row['csoport_nev'] ?? 'Egyéb';
        if (!isset($alapanyag_csoportok[$csoport])) {
            $alapanyag_csoportok[$csoport] = [];
        }
        $alapanyag_csoportok[$csoport][] = $row;
    }
} catch (Exception $e) {
    $alapanyag_csoportok = [];
}
?>

<style>
    .container { max-width: 980px; margin: 30px auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); position: relative; }
    h2 { color: #2c3e50; border-bottom: 2px solid #1abc9c; padding-bottom: 10px; margin-top: 0; }
    
    /* MOZGÓ ANIMÁCIÓK A PIKTOGRAMOKHOZ */
    @keyframes spinLemon { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
    @keyframes blinkFlower { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.3; transform: scale(0.85); } }
    @keyframes floatWood { 0% { transform: translateY(0px); } 50% { transform: translateY(-4px); } 100% { transform: translateY(0px); } }
    @keyframes swaySpice { 0%, 100% { transform: rotate(0deg); } 25% { transform: rotate(-10deg); } 75% { transform: rotate(10deg); } }
    @keyframes bounceGourmand { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.15); } }
    @keyframes tiltMusk { 0%, 100% { transform: rotate(0deg); } 50% { transform: rotate(12deg); } }

    .anim-lemon { display: inline-block; animation: spinLemon 6s linear infinite; }
    .anim-flower { display: inline-block; animation: blinkFlower 2s infinite ease-in-out; }
    .anim-wood { display: inline-block; animation: floatWood 3s infinite ease-in-out; }
    .anim-spice { display: inline-block; animation: swaySpice 2s infinite ease-in-out; }
    .anim-gourmand { display: inline-block; animation: bounceGourmand 1.8s infinite ease-in-out; }
    .anim-musk { display: inline-block; animation: tiltMusk 2.5s infinite ease-in-out; }

    .alert { background: #e8f8f5; color: #117a65; padding: 12px; border-radius: 6px; margin-bottom: 20px; text-align: center; font-weight: bold; border: 1px solid #a3e4d7; }
    .alert-error { background: #fadbd8; color: #922b21; padding: 12px; border-radius: 6px; margin-bottom: 20px; text-align: center; font-weight: bold; border: 1px solid #e74c3c; }

    .form-box { background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 20px; margin-bottom: 30px; }
    .form-group { margin-bottom: 15px; }
    .form-group label { display: block; font-weight: bold; color: #34495e; margin-bottom: 5px; font-size: 14px; }
    input[type="text"], select, textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; font-size: 14px; }
    
    .btn-submit { background: #1abc9c; color: white; border: none; padding: 12px 20px; font-size: 15px; font-weight: bold; border-radius: 6px; cursor: pointer; transition: background 0.2s; }
    .btn-submit:hover { background: #16a085; }

    .table-container { margin-bottom: 25px; }
    .group-title { font-size: 18px; color: #16a085; border-bottom: 2px solid #1abc9c; padding-bottom: 6px; margin: 25px 0 12px 0; display: flex; align-items: center; gap: 10px; }
    
    table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 6px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.04); }
    th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #e9ecef; font-size: 14px; color: #2c3e50; }
    th { background: #f1f5f9; font-weight: bold; color: #334155; }
    tr:hover { background: #f8f9fa; }
    
    .action-links a { text-decoration: none; padding: 6px 10px; border-radius: 4px; font-size: 12px; font-weight: bold; margin-right: 5px; }
    .btn-edit { background: #3498db; color: white; }
    .btn-edit:hover { background: #2980b9; }
    .btn-delete { background: #e74c3c; color: white; }
    .btn-delete:hover { background: #c0392b; }
</style>

<div class="container">
    <h2>🧪 Laboratóriumi Alapanyagok Kezelése</h2>

    <?php if(!empty($uzenet)): ?><div class="alert"><?= htmlspecialchars($uzenet) ?></div><?php endif; ?>
    <?php if(!empty($hiba)): ?><div class="alert-error"><?= htmlspecialchars($hiba) ?></div><?php endif; ?>

    <!-- Új alapanyag felvétele / szerkesztés űrlap -->
    <div class="form-box">
        <h3 style="margin-top: 0; color: #2c3e50; font-size: 16px;">➕ Új Alapanyag Hozzáadása</h3>
        <form method="POST">
            <input type="hidden" name="id" id="elemId" value="0">
            <div style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label>Alapanyag Neve</label>
                    <input type="text" name="nev" id="elemNev" required placeholder="pl. Bergamott olaj">
                </div>
                <div class="form-group">
                    <label>Kategória / Alcsoport</label>
                    <select name="kategoria_id" id="elemKat" required>
                        <option value="">-- Válassz kategóriát --</option>
                        <?php foreach($kategoriak as $kat): ?>
                            <option value="<?= $kat['id'] ?>"><?= htmlspecialchars($kat['nev']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Egységár (Ft / ml)</label>
                    <input type="text" name="ar_ml" id="elemAr" required placeholder="50">
                </div>
            </div>
            <div class="form-group">
                <label>Leírás / Jellemzők</label>
                <textarea name="leiras" id="elemLeiras" rows="2" placeholder="Opcionális illatjegy leírás..."></textarea>
            </div>
            <button type="submit" class="btn-submit">💾 Alapanyag Mentése</button>
            <button type="button" onclick="resetForm()" style="background: #95a5a6; color: white; border: none; padding: 12px 20px; font-size: 15px; font-weight: bold; border-radius: 6px; cursor: pointer; margin-left: 10px;">Mégse</button>
        </form>
    </div>

    <!-- Alapanyagok listázása kategóriák szerint, mozgó piktogramokkal -->
    <div class="table-container">
        <?php if (empty($alapanyag_csoportok)): ?>
            <p style="text-align: center; color: #7f8c8d; padding: 20px;">Nincsenek rögzített alapanyagok az adatbázisban.</p>
        <?php else: ?>
            <?php foreach($alapanyag_csoportok as $csoport_nev => $elemek): 
                $lowerCsoport = mb_strtolower($csoport_nev);
                $animClass = 'anim-lemon';
                $ikon = '🍋';

                if (strpos($lowerCsoport, 'citrus') !== false) {
                    $ikon = '🍋'; $animClass = 'anim-lemon';
                } elseif (strpos($lowerCsoport, 'virág') !== false) {
                    $ikon = '🌹'; $animClass = 'anim-flower';
                } elseif (strpos($lowerCsoport, 'fák') !== false || strpos($lowerCsoport, 'fa') !== false) {
                    $ikon = '🪵'; $animClass = 'anim-float';
                } elseif (strpos($lowerCsoport, 'fűszer') !== false) {
                    $ikon = '🌶️'; $animClass = 'anim-spice';
                } elseif (strpos($lowerCsoport, 'gourmand') !== false || strpos($lowerCsoport, 'édes') !== false) {
                    $ikon = '🍯'; $animClass = 'anim-gourmand';
                } elseif (strpos($lowerCsoport, 'pézsma') !== false || strpos($lowerCsoport, 'fixáló') !== false) {
                    $ikon = '🐾'; $animClass = 'anim-musk';
                } else {
                    $ikon = '✨'; $animClass = 'anim-lemon';
                }
            ?>
                <div class="group-title">
                    <span class="<?= $animClass ?>" style="font-size: 22px; line-height: 1;"><?= $ikon ?></span>
                    <span><?= htmlspecialchars($csoport_nev) ?></span>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 30%;">Alapanyag Neve</th>
                            <th style="width: 20%;">Egységár</th>
                            <th style="width: 35%;">Leírás</th>
                            <th style="width: 15%; text-align: center;">Műveletek</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($elemek as $elem): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($elem['nev']) ?></strong></td>
                                <td style="color: #d35400; font-weight: bold;"><?= number_format($elem['ar_ml'], 0, ',', ' ') ?> Ft / ml</td>
                                <td style="color: #64748b;"><?= htmlspecialchars($elem['leiras'] ?? '-') ?></td>
                                <td class="action-links" style="text-align: center;">
                                    <a href="#" class="btn-edit" onclick="editItem(<?= $elem['id'] ?>, '<?= addslashes($elem['nev']) ?>', <?= $elem['kategoria_id'] ?>, <?= $elem['ar_ml'] ?>, '<?= addslashes($elem['leiras'] ?? '') ?>')">✏️</a>
                                    <a href="alapanyagok.php?torol=<?= $elem['id'] ?>" class="btn-delete" onclick="return confirm('Biztosan törlöd ezt az alapanyagot?')">🗑️</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <a href="parfum_szerkeszto.php" style="display:block; text-align:center; margin-top:25px; text-decoration:none; color:#7f8c8d; font-weight:bold;">↩️ Vissza a Parfüm Keverőhöz</a>
</div>

<script>
    function editItem(id, nev, kategoria_id, ar_ml, leiras) {
        document.getElementById('elemId').value = id;
        document.getElementById('elemNev').value = nev;
        document.getElementById('elemKat').value = kategoria_id;
        document.getElementById('elemAr').value = ar_ml;
        document.getElementById('elemLeiras').value = leiras;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function resetForm() {
        document.getElementById('elemId').value = 0;
        document.getElementById('elemNev').value = '';
        document.getElementById('elemKat').value = '';
        document.getElementById('elemAr').value = '';
        document.getElementById('elemLeiras').value = '';
    }
</script>

<?php require_once 'footer.php'; ?>