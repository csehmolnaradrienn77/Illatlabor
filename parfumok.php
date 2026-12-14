<?php
// d:\wamp\www\Illatlabor\parfumok.php
require_once 'header.php';
require_once 'db.php';

// AJAX KÉRÉS KEZELÉSE: Észrevétlen kedvenc mentés a háttérben
if (isset($_GET['ajax_kedvenc'])) {
    header('Content-Type: application/json');
    $k_id = intval($_GET['ajax_kedvenc']);
    if ($k_id > 0) {
        $stmt = $pdo->prepare("SELECT kedvenc FROM parfumok WHERE id = ?");
        $stmt->execute([$k_id]);
        $row = $stmt->fetch();
        if ($row) {
            $uj_statusz = ($row['kedvenc'] == 1) ? 0 : 1;
            $upd = $pdo->prepare("UPDATE parfumok SET kedvenc = ? WHERE id = ?");
            $upd->execute([$uj_statusz, $k_id]);
            echo json_encode(['success' => true, 'is_kedvenc' => $uj_statusz]);
            exit;
        }
    }
    echo json_encode(['success' => false]);
    exit;
}

// AJAX KÉRÉS KEZELÉSE: Gépelés közbeni élő névkereső (JSON válasz)
if (isset($_GET['ajax_search_name'])) {
    header('Content-Type: application/json');
    $term = trim($_GET['ajax_search_name']);
    if (strlen($term) > 0) {
        $stmt = $pdo->prepare("SELECT id, nev, csalad, kep FROM parfumok WHERE nev LIKE ? ORDER BY nev ASC LIMIT 10");
        $stmt->execute(["%$term%"]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($results);
    } else {
        echo json_encode([]);
    }
    exit;
}

$action = $_GET['action'] ?? 'lista';

// Törlés kezelése
if (isset($_GET['torles']) && isset($_SESSION['user_szerepkor']) && $_SESSION['user_szerepkor'] === 'admin') {
    $t_id = intval($_GET['torles']);
    $stmt = $pdo->prepare("DELETE FROM parfumok WHERE id = ?");
    $stmt->execute([$t_id]);
    header("Location: parfumok.php");
    exit;
}

// Teljes laboratóriumi opciólisták a szűrőhöz
$minden_illatcsalad = ["Virágos (Floral)", "Orientális / Keleti (Oriental)", "Fás (Woody)", "Friss / Citrusos (Fresh / Citrus)", "Fougère / Páfrány (Aromatic)", "Chypre", "Gourmand / Édes (Sweet)"];
$minden_koncentracio = ['Parfum / Extrait (25%)', 'Eau de Parfum - EdP (18%)', 'Eau de Toilette - EdT (10%)', 'Eau de Cologne - EdC (4%)', 'Eau Fraîche / Splash (2%)'];
$minden_uveg_tipus = ['Standardhenger', 'Kocka / Monolit', 'Luxus Amfora', 'Vintage Csepp', 'Lapos Zsebüveg'];
$minden_eresi_ido = ['1 hét', '2 hét', '1 hónap', '2 hónap', '3 hónap (Ajánlott)', '6 hónap (Hosszú érlelés)'];
$minden_higito = ['Denaturált alkohol (Ethanol / Perfumer Alcohol)', 'Jojoba olaj (Olaj alapú / Roll-on)', 'Frakcionált kókuszolaj', 'Mandulaolaj', 'Méhviasz & növényi olaj (Szilárd parfüm)'];
$minden_celcsoport = ['Unisex (Mindenki)', 'Női (Feminine)', 'Férfi (Masculine)', 'Gyermek / Hypoallergén'];

$minden_alapanyag = [
    "Bergamott illóolaj", "Citromlé kivonat", "Grapefruit esszencia", "Mandarin olaj",
    "Jázmin abszolút", "Damaszkuszi rózsa olaj", "Levendula kivonat", "Narancsvirág hidrolátus",
    "Szantálfa olaj", "Cédrusfa kivonat", "Pacsuli esszencia", "Tömjén gyanta",
    "Ceyloni fahéj olaj", "Szegfűszeg esszencia", "Fekete bors kivonat", "Kardamom olaj",
    "Természetes vanília kivonat", "Karamell aroma", "Tonkabab kivonat",
    "Növényi pézsma", "Ámbra kivonat", "Benzoin gyanta"
];

$allergenek_lista = ['Linalool', 'Limonene', 'Citronellol', 'Geraniol', 'Coumarin', 'Cinnamal', 'Citral', 'Eugenol', 'Benzyl Benzoate'];
?>

<style>
    .parfum-container {
        max-width: 1000px;
        margin: 30px auto;
        background: #fff;
        padding: 35px;
        border-radius: 12px;
        box-shadow: 0 4px 25px rgba(0,0,0,0.08);
        position: relative;
        overflow: visible;
    }
    .parfum-title {
        color: #2c3e50;
        border-bottom: 2px solid #1abc9c;
        padding-bottom: 10px;
        margin-top: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .menu-tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 25px;
        flex-wrap: wrap;
        position: relative;
        z-index: 10;
    }
    .tab-btn {
        background: #34495e;
        color: white;
        padding: 10px 16px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 14px;
        font-weight: bold;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .tab-btn:hover, .tab-btn.active {
        background: #1abc9c;
        transform: translateY(-2px);
    }
    
    table { width: 100%; border-collapse: collapse; margin-top: 15px; position: relative; z-index: 1; }
    th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #e9ecef; }
    th { background: #2c3e50; color: white; }
    tr { transition: background 0.2s; }
    tr:hover { background: #f8f9fa; }
    
    .icons-cell { display: flex; gap: 8px; align-items: center; justify-content: center; }
    .icons-cell button, .icons-cell a {
        text-decoration: none;
        font-size: 16px;
        padding: 6px 10px;
        border-radius: 6px;
        background: #f1f2f6;
        border: 1px solid #dcdde1;
        cursor: pointer;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .icons-cell button:hover, .icons-cell a:hover {
        background: #dfe4ea;
        transform: scale(1.1);
    }
    .star-btn { color: #95a5a6; border-color: #bdc3c7 !important; transition: all 0.2s; }
    .star-btn.is-fav { color: #e74c3c !important; border-color: #e74c3c !important; font-size: 18px; }

    /* NÉV KERESŐ FÜL STÍLUSAI ÉS ÉLŐ LEGÖRDÜLŐ */
    .search-tab-box {
        background: #fdfefe; padding: 30px; border-radius: 10px; border: 2px solid #1abc9c; margin-bottom: 25px; text-align: center; position: relative; z-index: 100;
    }
    .search-input-group {
        display: flex; gap: 10px; max-width: 700px; margin: 20px auto 0 auto; position: relative;
    }
    .live-search-input {
        flex: 1;
        padding: 14px 18px;
        font-size: 16px;
        border: 2px solid #1abc9c;
        border-radius: 8px;
        box-sizing: border-box;
        outline: none;
        transition: box-shadow 0.2s;
    }
    .live-search-input:focus { box-shadow: 0 0 12px rgba(26, 188, 156, 0.4); }
    
    .btn-search-submit {
        background: #1abc9c;
        color: white;
        border: none;
        padding: 0 25px;
        font-size: 16px;
        font-weight: bold;
        border-radius: 8px;
        cursor: pointer;
        transition: background 0.2s, transform 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .btn-search-submit:hover {
        background: #16a085;
        transform: scale(1.03);
    }

    /* Élő gépelési javaslatok doboza */
    .live-search-results {
        position: absolute;
        top: 100%;
        left: 0;
        right: 120px;
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        z-index: 9999;
        display: none;
        overflow: hidden;
        text-align: left;
    }
    .search-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 15px;
        text-decoration: none;
        color: #2c3e50;
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.2s;
    }
    .search-item:hover { background: #e8f8f5; }
    .search-item img { width: 35px; height: 35px; object-fit: cover; border-radius: 50%; border: 1px solid #1abc9c; }

    /* RÉSZLETES SZŰRŐ BOX STÍLUSAI */
    .filter-box { background: #fdfefe; padding: 22px; border-radius: 10px; border: 2px solid #1abc9c; margin-bottom: 25px; position: relative; z-index: 1; }
    .filter-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; }
    .filter-group { margin-bottom: 10px; }
    .filter-group label { display: block; font-weight: bold; font-size: 13px; margin-bottom: 5px; color: #34495e; }
    .filter-group select { width: 100%; padding: 8px 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; font-size: 13px; }

    .checkbox-grid, .radio-grid { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 5px; }
    .checkbox-item, .radio-item { font-size: 12px; color: #34495e; display: flex; align-items: center; gap: 4px; cursor: pointer; background: #fff; padding: 4px 8px; border: 1px solid #ddd; border-radius: 4px; }

    /* MOZGÓ ANIMÁCIÓK */
    @keyframes spinSlow { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
    @keyframes floatUpDown { 0% { transform: translateY(0px) scale(1); } 50% { transform: translateY(-12px) scale(1.08); } 100% { transform: translateY(0px) scale(1); } }
    @keyframes moveLeftRight { 0% { transform: translateX(0px); } 50% { transform: translateX(15px); } 100% { transform: translateX(0px); } }
    @keyframes pulseHeart { 0% { transform: scale(1); } 50% { transform: scale(1.2); } 100% { transform: scale(1); } }

    .anim-spin { display: inline-block; animation: spinSlow 8s linear infinite; }
    .anim-spin-reverse { display: inline-block; animation: spinSlow 10s linear infinite reverse; }
    .anim-float { display: inline-block; animation: floatUpDown 4s ease-in-out infinite; }
    .anim-pulse { display: inline-block; animation: pulseHeart 2s infinite ease-in-out; }

    .decor-parfum { position: absolute; user-select: none; pointer-events: none; opacity: 0.15; z-index: 0; }
    .icon-flower { top: 15px; right: 25px; font-size: 70px; animation: spinSlow 14s linear infinite; }
    .icon-bottle { bottom: 20px; left: 20px; font-size: 65px; animation: floatUpDown 5s ease-in-out infinite; }
    .icon-sparkle { top: 40%; right: 15px; font-size: 55px; animation: spinSlow 9s linear infinite reverse; }
    .icon-gear { top: 55%; left: 15px; font-size: 55px; animation: moveLeftRight 7s ease-in-out infinite; }
</style>

<div class="parfum-container">
    <div class="decor-parfum icon-flower">🌸</div>
    <div class="decor-parfum icon-bottle">🧴</div>
    <div class="decor-parfum icon-sparkle">✨</div>
    <div class="decor-parfum icon-gear">⚙️</div>

    <h2 class="parfum-title" style="position: relative; z-index: 1;">
        <span class="anim-spin">🌸</span> Parfümök Kezelése & Archívum
    </h2>

    <!-- ALMENÜK MOZGÓ PIKTOGRAMOKKAL -->
    <div class="menu-tabs">
        <a href="parfumok.php?action=lista" class="tab-btn <?= $action === 'lista' ? 'active' : '' ?>"><span class="anim-float">📋</span> Parfümök Listája (ABC)</a>
        <a href="parfumok.php?action=nev_kereso" class="tab-btn <?= $action === 'nev_kereso' ? 'active' : '' ?>"><span class="anim-spin">🔎</span> Név Szerinti Kereső</a>
        <a href="parfumok.php?action=veletlen" class="tab-btn"><span class="anim-spin-reverse">🎲</span> Véletlenszerű Parfüm</a>
        <a href="parfumok.php?action=kedvencek" class="tab-btn <?= $action === 'kedvencek' ? 'active' : '' ?>"><span class="anim-pulse">⭐</span> Kedvencek</a>
        <a href="parfumok.php?action=szures" class="tab-btn <?= $action === 'szures' || $action === 'szures_eredmeny' ? 'active' : '' ?>"><span class="anim-spin">🔍</span> Részletes Szűrés</a>
        <a href="parfum_szerkeszto.php" class="tab-btn" style="background: #e67e22;"><span class="anim-pulse">➕</span> Új Parfüm Kikeverése</a>
    </div>

    <?php
    $csalad_oszlop = 'csalad';
    $columns = $pdo->query("SHOW COLUMNS FROM parfumok")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('csalad', $columns)) {
        if (in_array('illatcsalad', $columns)) $csalad_oszlop = 'illatcsalad';
        elseif (in_array('kategoria', $columns)) $csalad_oszlop = 'kategoria';
        else $csalad_oszlop = '';
    }

    // 1. ABC LISTA
    if ($action === 'lista') {
        $parfumok = $pdo->query("SELECT * FROM parfumok ORDER BY nev ASC")->fetchAll();
        echo "<h3 style='position:relative; z-index:1;'><span class='anim-float'>📋</span> Összes Parfüm ABC Rendben</h3>";
        renderParfumTable($parfumok, $csalad_oszlop);
    }
    // 2. NÉV SZERINTI KERESŐ FÜL (GÉPELÉS KÖZBENI JAVASLATOKKAL ÉS KERESŐ GOMBBAL)
    elseif ($action === 'nev_kereso') {
        $keresett_nev = trim($_GET['parfum_nev'] ?? '');
        ?>
        <div class="search-tab-box">
            <h3 style="margin-top:0; color:#16a085; font-size:22px; display:flex; align-items:center; justify-content:center; gap:10px;">
                <span class="anim-spin">🔎</span> Név Szerinti Parfüm Kereső
            </h3>
            <p style="color:#7f8c8d; font-size:14px; margin-bottom:15px;">
                Kezdd el gépelni a nevet a javaslatokért, vagy kattints a <strong>Keresés</strong> gombra a teljes listához!
            </p>
            
            <form method="GET" action="parfumok.php" class="search-input-group">
                <input type="hidden" name="action" value="nev_kereso">
                <input type="text" id="liveSearchInput" name="parfum_nev" class="live-search-input" value="<?= htmlspecialchars($keresett_nev) ?>" placeholder="💬 Írd ide a parfüm nevét..." autocomplete="off">
                <button type="submit" class="btn-search-submit"><span class="anim-pulse">🔍</span> Keresés</button>
                <div id="liveSearchResults" class="live-search-results"></div>
            </form>
        </div>
        <?php
        if (isset($_GET['parfum_nev'])) {
            $stmt = $pdo->prepare("SELECT * FROM parfumok WHERE nev LIKE ? ORDER BY nev ASC");
            $stmt->execute(["%$keresett_nev%"]);
            $talalatok = $stmt->fetchAll();
            echo "<h3 style='position:relative; z-index:1;'><span class='anim-spin'>🔍</span> Keresési Találatok: '" . htmlspecialchars($keresett_nev) . "' (" . count($talalatok) . " találat)</h3>";
            renderParfumTable($talalatok, $csalad_oszlop);
        }
    }
    // 3. VÉLETLENSZERŰ PARFÜM
    elseif ($action === 'veletlen') {
        $stmt = $pdo->query("SELECT id FROM parfumok ORDER BY RAND() LIMIT 1");
        $rand = $stmt->fetch();
        if ($rand) {
            echo "<script>window.location.href='parfum_nezoke.php?id=" . $rand['id'] . "';</script>";
            exit;
        } else {
            echo "<p style='position:relative; z-index:1;'>Nincs még rögzített parfüm az adatbázisban!</p>";
        }
    }
    // 4. KEDVENCEK LISTÁJA
    elseif ($action === 'kedvencek') {
        $parfumok = $pdo->query("SELECT * FROM parfumok WHERE kedvenc = 1 ORDER BY nev ASC")->fetchAll();
        echo "<h3 style='position:relative; z-index:1;'><span class='anim-pulse'>⭐</span> Kedvencnek Mentett Parfümök</h3>";
        if (!empty($parfumok)) {
            renderParfumTable($parfumok, $csalad_oszlop);
        } else {
            echo "<p style='position:relative; z-index:1; color:#7f8c8d; font-style:italic;'>Még nincsenek kedvencnek jelölt parfümjeid! Kattints a csillag ikonra bármelyik sor végén.</p>";
        }
    }
    // 5. RÉSZLETES SZŰRÉS
    elseif ($action === 'szures') {
        ?>
        <div class="filter-box">
            <h3 style="margin-top:0; color:#16a085; display:flex; align-items:center; gap:8px;">
                <span class="anim-spin">🔍</span> Részletes Parfüm Szűrő (Legördülők és Jelölőnégyzetek)
            </h3>
            <form method="GET" action="parfumok.php">
                <input type="hidden" name="action" value="szures_eredmeny">
                
                <div class="filter-grid">
                    <div class="filter-group">
                        <label>Illatcsalád (Legördülő):</label>
                        <select name="csalad">
                            <option value="">-- Összes illatcsalád --</option>
                            <?php foreach($minden_illatcsalad as $cs): ?><option value="<?= htmlspecialchars($cs) ?>"><?= htmlspecialchars($cs) ?></option><?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Koncentráció (Legördülő):</label>
                        <select name="koncentracio">
                            <option value="">-- Összes koncentráció --</option>
                            <?php foreach($minden_koncentracio as $kc): ?><option value="<?= htmlspecialchars($kc) ?>"><?= htmlspecialchars($kc) ?></option><?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Üveg Típusa (Legördülő):</label>
                        <select name="uveg_tipus">
                            <option value="">-- Összes üveg típus --</option>
                            <?php foreach($minden_uveg_tipus as $ut): ?><option value="<?= htmlspecialchars($ut) ?>"><?= htmlspecialchars($ut) ?></option><?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Érési Idő (Legördülő):</label>
                        <select name="eresi_ido">
                            <option value="">-- Összes érési idő --</option>
                            <?php foreach($minden_eresi_ido as $er): ?><option value="<?= htmlspecialchars($er) ?>"><?= htmlspecialchars($er) ?></option><?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Hígító / Alapanyag (Legördülő):</label>
                        <select name="higito">
                            <option value="">-- Összes hígító --</option>
                            <?php foreach($minden_higito as $hg): ?><option value="<?= htmlspecialchars($hg) ?>"><?= htmlspecialchars($hg) ?></option><?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Célcsoport (Legördülő):</label>
                        <select name="celcsoport">
                            <option value="">-- Összes célcsoport --</option>
                            <?php foreach($minden_celcsoport as $cc): ?><option value="<?= htmlspecialchars($cc) ?>"><?= htmlspecialchars($cc) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="margin-top: 15px; display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="filter-group">
                        <label>🧪 Kifejezett Alapanyag (Legördülő):</label>
                        <select name="alapanyag_select">
                            <option value="">-- Összes alapanyag --</option>
                            <?php foreach($minden_alapanyag as $alap): ?>
                                <option value="<?= htmlspecialchars($alap) ?>"><?= htmlspecialchars($alap) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Kiszerelés (Rádiógombok):</label>
                        <div class="radio-grid">
                            <label class="radio-item"><input type="radio" name="kiszereles" value="" checked> Összes</label>
                            <label class="radio-item"><input type="radio" name="kiszereles" value="10"> 10 ml</label>
                            <label class="radio-item"><input type="radio" name="kiszereles" value="30"> 30 ml</label>
                            <label class="radio-item"><input type="radio" name="kiszereles" value="50"> 50 ml</label>
                            <label class="radio-item"><input type="radio" name="kiszereles" value="100"> 100 ml</label>
                        </div>
                    </div>
                </div>

                <div class="filter-group" style="margin-top: 15px;">
                    <label>🧪 Gyakori Alapanyagok Szűrése (Jelölőnégyzetek):</label>
                    <div class="checkbox-grid">
                        <?php foreach($minden_alapanyag as $alap): ?>
                            <label class="checkbox-item"><input type="checkbox" name="alapanyagok_cb[]" value="<?= htmlspecialchars($alap) ?>"><?= htmlspecialchars($alap) ?></label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="filter-group" style="margin-top: 15px;">
                    <label>⚠️ IFRA Allergén Szűrés (Jelölőnégyzetek):</label>
                    <div class="checkbox-grid">
                        <?php foreach($allergenek_lista as $all): ?>
                            <label class="checkbox-item"><input type="checkbox" name="allergenek[]" value="<?= htmlspecialchars($all) ?>"><?= htmlspecialchars($all) ?></label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <button type="submit" class="tab-btn" style="background:#16a085; border:none; cursor:pointer; width:100%; margin-top:20px; justify-content:center; font-size:16px; padding:12px;">
                    <span class="anim-pulse">🔍</span> Szűrés Futtatása
                </button>
            </form>
        </div>
        <?php
    }
    // 6. SZŰRÉS EREDMÉNYEI
    elseif ($action === 'szures_eredmeny') {
        $sql = "SELECT * FROM parfumok WHERE 1=1";
        $params = [];

        if (!empty($_GET['csalad'])) { $sql .= " AND csalad LIKE ?"; $params[] = "%" . $_GET['csalad'] . "%"; }
        if (!empty($_GET['koncentracio'])) { $sql .= " AND koncentracio LIKE ?"; $params[] = "%" . $_GET['koncentracio'] . "%"; }
        if (!empty($_GET['uveg_tipus'])) { $sql .= " AND uveg_tipus LIKE ?"; $params[] = "%" . $_GET['uveg_tipus'] . "%"; }
        if (!empty($_GET['eresi_ido'])) { $sql .= " AND eresi_ido LIKE ?"; $params[] = "%" . $_GET['eresi_ido'] . "%"; }
        if (!empty($_GET['higito'])) { $sql .= " AND higito LIKE ?"; $params[] = "%" . $_GET['higito'] . "%"; }
        if (!empty($_GET['celcsoport'])) { $sql .= " AND celcsoport LIKE ?"; $params[] = "%" . $_GET['celcsoport'] . "%"; }
        if (!empty($_GET['kiszereles'])) { $sql .= " AND kiszereles = ?"; $params[] = $_GET['kiszereles']; }

        if (!empty($_GET['alapanyag_select'])) {
            $sql .= " AND hozzavalok LIKE ?";
            $params[] = "%" . $_GET['alapanyag_select'] . "%";
        }

        if (!empty($_GET['alapanyagok_cb']) && is_array($_GET['alapanyagok_cb'])) {
            foreach ($_GET['alapanyagok_cb'] as $alap) {
                $sql .= " AND hozzavalok LIKE ?";
                $params[] = "%$alap%";
            }
        }

        if (!empty($_GET['allergenek']) && is_array($_GET['allergenek'])) {
            foreach ($_GET['allergenek'] as $all) {
                $sql .= " AND allergének LIKE ?";
                $params[] = "%$all%";
            }
        }

        $sql .= " ORDER BY nev ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $parfumok = $stmt->fetchAll();

        echo "<h3 style='position:relative; z-index:1;'><span class='anim-spin'>🔍</span> Szűrési Eredmények (" . count($parfumok) . " találat)</h3>";
        renderParfumTable($parfumok, $csalad_oszlop);
    }

    // TÁBLÁZAT RENDERELŐ FÜGGVÉNY
    function renderParfumTable($parfumok, $csalad_oszlop) {
        if (empty($parfumok)) {
            echo "<p style='position:relative; z-index:1; color:#7f8c8d; font-style:italic;'>Sajnos nincs a keresésnek megfelelő parfüm.</p>";
            return;
        }
        echo '<table><thead><tr>
            <th><span class="anim-float">🧪</span> Parfüm Neve</th>
            <th><span class="anim-spin">🌿</span> Illatcsalád</th>
            <th><span class="anim-pulse">✨</span> Fej / Szív / Alap</th>
            <th style="text-align: center;"><span class="anim-spin-reverse">⚙️</span> Műveletek</th>
        </tr></thead><tbody>';
        
        foreach ($parfumok as $p) {
            $is_fav = (!empty($p['kedvenc']) && $p['kedvenc'] == 1);
            $star_icon = $is_fav ? '★' : '☆';
            $star_class = $is_fav ? 'is-fav' : '';
            $star_title = $is_fav ? 'Kedvenc visszavonása' : 'Kedvencé tétel';
            $csalad_ertek = (!empty($csalad_oszlop) && isset($p[$csalad_oszlop])) ? $p[$csalad_oszlop] : '-';

            echo "<tr>";
            echo "<td><a href='parfum_nezoke.php?id={$p['id']}' style='color:#2980b9; font-weight:bold; text-decoration:none;'><span class='anim-pulse'>💧</span> ".htmlspecialchars($p['nev'])."</a></td>";
            echo "<td>".htmlspecialchars($csalad_ertek)."</td>";
            echo "<td><small>".htmlspecialchars($p['fejjegy'] ?: '-')." / ".htmlspecialchars($p['szivjegy'] ?: '-')." / ".htmlspecialchars($p['alapjegy'] ?: '-')."</small></td>";
            echo "<td class='icons-cell'>";
            echo "<a href='parfum_szerkeszto.php?id={$p['id']}' title='Szerkesztés'><span class='anim-float'>✏️</span></a>";
            
            echo "<button type='button' class='star-btn {$star_class}' onclick='toggleKedvencAjax(this, {$p['id']})' title='{$star_title}'>{$star_icon}</button>";
            
            if (isset($_SESSION['user_szerepkor']) && $_SESSION['user_szerepkor'] === 'admin') {
                echo "<a href='parfumok.php?torles={$p['id']}' title='Törlés' onclick=\"return confirm('Biztosan törlöd ezt a parfümöt?')\"><span class='anim-pulse'>🗑️</span></a>";
            }
            echo "</td>";
            echo "</tr>";
        }
        echo '</tbody></table>';
    }
    ?>
</div>

<script>
    // CSILAG IKON AZONNALI ÁTVÁLTÁSA
    function toggleKedvencAjax(btn, parfumId) {
        const isCurrentlyFav = btn.classList.contains('is-fav');
        if (isCurrentlyFav) {
            btn.innerText = '☆';
            btn.classList.remove('is-fav');
            btn.title = 'Kedvencé tétel';
        } else {
            btn.innerText = '★';
            btn.classList.add('is-fav');
            btn.title = 'Kedvenc visszavonása';
        }

        btn.style.transform = 'scale(1.4)';
        setTimeout(() => { btn.style.transform = 'scale(1)'; }, 200);

        fetch('parfumok.php?ajax_kedvenc=' + parfumId)
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    if (isCurrentlyFav) {
                        btn.innerText = '★';
                        btn.classList.add('is-fav');
                    } else {
                        btn.innerText = '☆';
                        btn.classList.remove('is-fav');
                    }
                }
            })
            .catch(err => console.error('Kedvenc mentési hiba:', err));
    }

    // ÉLŐ GÉPELÉSI JAVASLATOK (AJAX AUTOCOMPLETE)
    const searchInput = document.getElementById('liveSearchInput');
    const searchResults = document.getElementById('liveSearchResults');

    if (searchInput && searchResults) {
        searchInput.addEventListener('input', function() {
            const query = this.value.trim();
            if (query.length === 0) {
                searchResults.style.display = 'none';
                searchResults.innerHTML = '';
                return;
            }

            fetch('parfumok.php?ajax_search_name=' + encodeURIComponent(query))
                .then(res => res.json())
                .then(data => {
                    if (data.length > 0) {
                        let html = '';
                        data.forEach(item => {
                            const imgTag = item.kep ? `<img src="${item.kep}" alt="kép">` : '<span style="font-size:20px;">🧪</span>';
                            html += `
                                <a href="parfum_nezoke.php?id=${item.id}" class="search-item">
                                    ${imgTag}
                                    <div>
                                        <strong>${item.nev}</strong>
                                        <div style="font-size:11px; color:#7f8c8d;">${item.csalad ? item.csalad : 'Parfüm'}</div>
                                    </div>
                                </a>
                            `;
                        });
                        searchResults.innerHTML = html;
                        searchResults.style.display = 'block';
                    } else {
                        searchResults.innerHTML = '<div style="padding:12px; color:#888; font-size:13px; text-align:center;">Nincs találat.</div>';
                        searchResults.style.display = 'block';
                    }
                })
                .catch(err => console.error('Élő keresési hiba:', err));
        });

        // Bezárás, ha máshová kattint az ablakban
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                searchResults.style.display = 'none';
            }
        });
    }
</script>

<?php require_once 'footer.php'; ?>