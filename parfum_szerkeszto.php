<?php
// d:\wamp\www\Illatlabor\parfum_szerkeszto.php
require_once 'header.php';
require_once 'db.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$parfum = [
    'id' => 0, 'nev' => '', 'csalad' => '', 
    'fejjegy' => '', 'szivjegy' => '', 'alapjegy' => '', 
    'hozzavalok' => '', 'megjegyzes' => '', 
    'kiszereles' => '50', 'uveg_tipus' => 'Standardhenger', 'szorofej_tipus' => 'Finom porlasztó', 
    'uveg_szin' => '#1abc9c', 'koncentracio' => 'Eau de Parfum - EdP (18%)', 'eresi_ido' => '4 hét', 
    'higito' => 'Denaturált alkohol (Ethanol)', 'celcsoport' => 'Unisex', 'alkalom' => 'Minden napos / Alap',
    'parolgasi_fej' => '30', 'parolgasi_sziv' => '4', 'parolgasi_alap' => '12', 
    'allergének' => '', 'kep' => ''
];

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM parfumok WHERE id = ?");
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    if ($p) $parfum = array_merge($parfum, $p);
}

$mentett_hozzavalok_tomb = [];
if (!empty($parfum['hozzavalok'])) {
    $reszek = explode(',', $parfum['hozzavalok']);
    foreach ($reszek as $r) {
        if (preg_match('/^(.*?)\s*\(([\d\.]+)%\)$/', trim($r), $m)) {
            $nev_tiszta = trim($m[1]);
            $szaz_tiszta = floatval($m[2]);
            $mentett_hozzavalok_tomb[$nev_tiszta] = $szaz_tiszta;
        }
    }
}

$alapanyag_arak = [];
$alapanyag_csoportok = [];

try {
    $stmt_db = $pdo->query("
        SELECT a.nev, a.ar_ml, k.nev AS csoport_nev 
        FROM alapanyagok a 
        LEFT JOIN kategoriak k ON a.kategoria_id = k.id 
        ORDER BY k.id, a.nev
    ");
    while ($row = $stmt_db->fetch(PDO::FETCH_ASSOC)) {
        $csoport = $row['csoport_nev'] ?? 'Egyéb';
        $nev = $row['nev'];
        $ar = intval($row['ar_ml']);
        
        $alapanyag_arak[$nev] = $ar;
        if (!isset($alapanyag_csoportok[$csoport])) {
            $alapanyag_csoportok[$csoport] = [];
        }
        $alapanyag_csoportok[$csoport][] = $nev;
    }
} catch (Exception $e) {
    $alapanyag_arak = [];
    $alapanyag_csoportok = [];
}

$uzenet = '';
$hiba = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nev = trim($_POST['nev']);
    $csalad = trim($_POST['csalad'] ?? '');
    $fejjegy = trim($_POST['fejjegy'] ?? '');
    $szivjegy = trim($_POST['szivjegy'] ?? '');
    $alapjegy = trim($_POST['alapjegy'] ?? '');
    $kiszereles = $_POST['kiszereles'] ?? '50';
    $uveg_tipus = $_POST['uveg_tipus'] ?? '';
    $szorofej_tipus = $_POST['szorofej_tipus'] ?? '';
    $uveg_szin = $_POST['uveg_szin'] ?? '#1abc9c';
    $koncentracio = $_POST['koncentracio'] ?? '';
    $eresi_ido = $_POST['eresi_ido'] ?? '';
    $higito = $_POST['higito'] ?? '';
    $celcsoport = $_POST['celcsoport'] ?? '';
    $alkalom = $_POST['alkalom'] ?? '';
    $parolgasi_fej = $_POST['parolgasi_fej'] ?? '30';
    $parolgasi_sziv = $_POST['parolgasi_sziv'] ?? '4';
    $parolgasi_alap = $_POST['parolgasi_alap'] ?? '12';
    $kiv_allergenek = isset($_POST['allergenek']) ? implode(', ', $_POST['allergenek']) : '';
    $megjegyzes = trim($_POST['megjegyzes'] ?? '');
    
    $kivalasztott_hozzavalok = isset($_POST['hozzavalok']) ? $_POST['hozzavalok'] : [];
    $szazalekok = isset($_POST['szazalek']) ? $_POST['szazalek'] : [];

    $tarolt_reszek = [];
    $ossz_szazalek = 0;

    foreach ($kivalasztott_hozzavalok as $h) {
        $szaz = str_replace(',', '.', $szazalekok[$h] ?? '0');
        $ossz_szazalek += floatval($szaz);
        $tarolt_reszek[] = $h . ' (' . $szaz . '%)';
    }
    
    $hozzavalok_szoveg = implode(', ', $tarolt_reszek);
    $kep_utvonal = $parfum['kep'];
    
    if (isset($_FILES['kep_fajl']) && $_FILES['kep_fajl']['error'] === UPLOAD_ERR_OK) {
        $fajl_nev = time() . '_' . basename($_FILES['kep_fajl']['name']);
        $cél_mappa = 'Kepek/';
        if (!is_dir($cél_mappa)) mkdir($cél_mappa, 0777, true);
        $cél_fájl = $cél_mappa . $fajl_nev;
        if (move_uploaded_file($_FILES['kep_fajl']['tmp_name'], $cél_fájl)) {
            $kep_utvonal = $cél_fájl;
        }
    } elseif (empty($kep_utvonal)) {
        $cél_mappa = 'Kepek/';
        if (!is_dir($cél_mappa)) mkdir($cél_mappa, 0777, true);
        $svg_tartalom = '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200"><rect width="100%" height="100%" fill="' . $uveg_szin . '"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="sans-serif" font-size="16" font-weight="bold">Színminta</text></svg>';
        $svg_fajl = $cél_mappa . 'szinminta_' . time() . '.svg';
        file_put_contents($svg_fajl, $svg_tartalom);
        $kep_utvonal = $svg_fajl;
    }

    if (empty($nev)) {
        $hiba = "A parfüm neve kötelező!";
    } elseif (round($ossz_szazalek, 2) !== 100.0) {
        $hiba = "A kiválasztott összetevők arányának pontosan 100%-nak kell lennie! (Jelenlegi összeg: " . round($ossz_szazalek, 2) . "%)";
    } else {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE parfumok SET nev = ?, csalad = ?, fejjegy = ?, szivjegy = ?, alapjegy = ?, hozzavalok = ?, kiszereles = ?, uveg_tipus = ?, szorofej_tipus = ?, uveg_szin = ?, koncentracio = ?, eresi_ido = ?, higito = ?, celcsoport = ?, alkalom = ?, parolgasi_fej = ?, parolgasi_sziv = ?, parolgasi_alap = ?, allergének = ?, megjegyzes = ?, kep = ? WHERE id = ?");
            $stmt->execute([$nev, $csalad, $fejjegy, $szivjegy, $alapjegy, $hozzavalok_szoveg, $kiszereles, $uveg_tipus, $szorofej_tipus, $uveg_szin, $koncentracio, $eresi_ido, $higito, $celcsoport, $alkalom, $parolgasi_fej, $parolgasi_sziv, $parolgasi_alap, $kiv_allergenek, $megjegyzes, $kep_utvonal, $id]);
            $uzenet = "Parfüm sikeresen frissítve!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO parfumok (nev, csalad, fejjegy, szivjegy, alapjegy, hozzavalok, kiszereles, uveg_tipus, szorofej_tipus, uveg_szin, koncentracio, eresi_ido, higito, celcsoport, alkalom, parolgasi_fej, parolgasi_sziv, parolgasi_alap, allergének, megjegyzes, kep, felhasznalo_id, letrehozas_datuma) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$nev, $csalad, $fejjegy, $szivjegy, $alapjegy, $hozzavalok_szoveg, $kiszereles, $uveg_tipus, $szorofej_tipus, $uveg_szin, $koncentracio, $eresi_ido, $higito, $celcsoport, $alkalom, $parolgasi_fej, $parolgasi_sziv, $parolgasi_alap, $kiv_allergenek, $megjegyzes, $kep_utvonal, $_SESSION['user_id']]);
            $uzenet = "Új parfüm sikeresen kikeverve!";
            $id = $pdo->lastInsertId();
        }
        $stmt = $pdo->prepare("SELECT * FROM parfumok WHERE id = ?");
        $stmt->execute([$id]);
        $parfum = $stmt->fetch();
        
        $mentett_hozzavalok_tomb = [];
        if (!empty($parfum['hozzavalok'])) {
            $reszek = explode(',', $parfum['hozzavalok']);
            foreach ($reszek as $r) {
                if (preg_match('/^(.*?)\s*\(([\d\.]+)%\)$/', trim($r), $m)) {
                    $mentett_hozzavalok_tomb[trim($m[1])] = floatval($m[2]);
                }
            }
        }
    }
}

$illatcsaladok = ["Virágos (Floral)", "Orientális / Keleti (Oriental)", "Fás (Woody)", "Friss / Citrusos (Fresh / Citrus)", "Fougère / Páfrány (Aromatic)", "Chypre", "Gourmand / Édes (Sweet)"];
$fejjegyek_lista = ["Bergamott", "Citrom", "Narancs", "Mandarin", "Grapefruit", "Mentha", "Rozmaring", "Levendula", "Alma"];
$szivjegyek_lista = ["Rózsa", "Jázmin", "Ibolya", "Gyöngyvirág", "Fahéj", "Szegfűszeg", "Geránium", "Ilang-ilang"];
$alapjegyek_lista = ["Vanília", "Szantálfa", "Cédrusfa", "Pézsma (Musk)", "Ámbra (Amber)", "Pacsuli", "Vetiver", "Tonkabab"];

$kiszerelések = ['10' => '10 ml (Utazó)', '30' => '30 ml (Klasszikus)', '50' => '50 ml (Normál)', '100' => '100 ml (Standard)', '250' => '250 ml (Labor / Maxi)'];
$uveg_tipusok = ['Standardhenger', 'Kocka / Monolit', 'Luxus Amfora', 'Vintage Csepp', 'Lapos Zsebüveg'];
$szorofej_tipusok = ['Finom porlasztó (Spray)', 'Klasszikus pumpás', 'Pipettás adagoló', 'Rolleres (Golyós)'];

$koncentraciok = [
    'Parfum / Extrait (25%)', 
    'Eau de Parfum - EdP (18%)', 
    'Eau de Toilette - EdT (10%)', 
    'Eau de Cologne - EdC (4%)', 
    'Eau Fraîche / Splash (2%)'
];

$eresi_ido_lista = ['1 hét', '2 hét', '1 hónap', '2 hónap', '3 hónap (Ajánlott)', '6 hónap (Hosszú érlelés)'];
$higito_lista = ['Denaturált alkohol (Ethanol / Perfumer Alcohol)', 'Jojoba olaj (Olaj alapú / Roll-on)', 'Frakcionált kókuszolaj', 'Mandulaolaj', 'Méhviasz & növényi olaj (Szilárd parfüm)'];
$celcsoport_lista = ['Unisex (Mindenki)', 'Női (Feminine)', 'Férfi (Masculine)', 'Gyermek / Hypoallergén'];
$alkalom_lista = ['Minden napos / Hétköznapi', 'Esti / Romantikus', 'Üzleti / Hivatalos', 'Sportos / Frissítő', 'Luxus / Különleges alkalom'];
$allergenek_lista = ['Linalool', 'Limonene', 'Citronellol', 'Geraniol', 'Coumarin', 'Cinnamal', 'Citral', 'Eugenol', 'Benzyl Benzoate'];
?>

<style>
    .editor-container { max-width: 980px; margin: 30px auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); position: relative; overflow: hidden; }
    .editor-title { color: #2c3e50; border-bottom: 2px solid #1abc9c; padding-bottom: 10px; margin-top: 0; }
    .form-group { margin-bottom: 20px; }
    
    .label-with-tooltip {
        display: inline-flex; align-items: center; gap: 6px; font-weight: bold; color: #34495e; cursor: help; position: relative;
    }
    .info-icon {
        display: inline-flex; align-items: center; justify-content: center; width: 16px; height: 16px; background: #1abc9c; color: white; font-size: 11px; border-radius: 50%;
    }
    .label-with-tooltip::after {
        content: attr(data-tooltip);
        position: absolute; bottom: 125%; left: 0; background: #2c3e50; color: #fff; padding: 8px 12px; font-size: 12px; font-weight: normal; border-radius: 6px; white-space: normal; width: 280px; text-align: left; visibility: hidden; opacity: 0; transition: opacity 0.2s ease-in-out; z-index: 100; box-shadow: 0 4px 10px rgba(0,0,0,0.2); pointer-events: none;
    }
    .label-with-tooltip:hover::after { visibility: visible; opacity: 1; }

    input[type="text"], select, textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; font-size: 14px; margin-top: 5px; }
    input[type="color"] { width: 60px; height: 40px; border: none; border-radius: 6px; cursor: pointer; padding: 0; background: none; margin-top: 5px; }
    input[type="range"] { width: 100%; cursor: pointer; margin-top: 5px; }
    
    .radio-group, .select-grid, .checkbox-grid-inline { display: flex; gap: 15px; flex-wrap: wrap; margin-top: 5px; }
    .radio-item, .checkbox-item-inline { display: flex; align-items: center; gap: 5px; font-weight: normal; cursor: pointer; font-size: 14px; color: #2c3e50; }

    .section-box { background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 15px; margin-top: 15px; }
    .section-box h4 { margin-top: 0; color: #16a085; border-bottom: 1px dashed #cbd5e1; padding-bottom: 6px; font-size: 16px; display: flex; align-items: center; gap: 8px; }

    .ornament-divider {
        display: flex; align-items: center; text-align: center; color: #d35400; font-weight: bold; margin: 35px 0 20px 0; font-size: 16px; text-transform: uppercase; letter-spacing: 1px;
    }
    .ornament-divider::before, .ornament-divider::after {
        content: ''; flex: 1; border-bottom: 2px dashed #d35400; opacity: 0.5;
    }
    .ornament-divider::before { margin-right: 15px; }
    .ornament-divider::after { margin-left: 15px; }

    /* ANIMÁCIÓK KIZÁRÓLAG A KÜLÖNÁLLÓ PIKTOGRAMRA */
    @keyframes pulseWarning { 0% { transform: scale(1); } 50% { transform: scale(1.25); } 100% { transform: scale(1); } }
    @keyframes spinIcon { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
    @keyframes pulseIcon { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.2); } }
    @keyframes floatIcon { 0% { transform: translateY(0px); } 50% { transform: translateY(-5px); } 100% { transform: translateY(0px); } }
    @keyframes swayIcon { 0%, 100% { transform: rotate(0deg); } 25% { transform: rotate(-12deg); } 75% { transform: rotate(12deg); } }

    .anim-warning { display: inline-block; animation: pulseWarning 1.5s infinite ease-in-out; }
    .anim-spin { display: inline-block; animation: spinIcon 6s linear infinite; }
    .anim-pulse { display: inline-block; animation: pulseIcon 1.8s infinite ease-in-out; }
    .anim-float { display: inline-block; animation: floatIcon 2.5s infinite ease-in-out; }
    .anim-sway { display: inline-block; animation: swayIcon 2s infinite ease-in-out; }

    .ingredient-row { display: flex; align-items: center; justify-content: space-between; background: #fff; padding: 8px 12px; border-radius: 6px; border: 1px solid #ddd; margin-bottom: 8px; }
    .ingredient-left { display: flex; align-items: center; gap: 8px; font-size: 14px; color: #2c3e50; }
    .ingredient-right { display: flex; align-items: center; gap: 10px; }
    .ingredient-right input[type="text"] { width: 80px; text-align: center; padding: 5px; margin-top: 0; }
    .calc-amount { font-size: 13px; color: #e67e22; font-weight: bold; min-width: 70px; text-align: right; }

    .pro-stats-box { background: #fdfefe; border: 2px solid #d35400; border-radius: 8px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
    .stat-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; margin-bottom: 15px; }
    .stat-item { background: #f8f9fa; padding: 12px; border-radius: 6px; border-left: 4px solid #1abc9c; box-shadow: 0 2px 5px rgba(0,0,0,0.03); }
    .stat-item label { font-size: 11px; color: #7f8c8d; display: block; font-weight: bold; text-transform: uppercase; }
    .stat-item span { font-size: 14px; color: #2c3e50; font-weight: bold; }

    .chart-container { margin-top: 15px; background: #f8f9fa; padding: 15px; border-radius: 6px; border: 1px solid #e9ecef; }
    .chart-bar-wrap { margin-bottom: 8px; }
    .chart-label { font-size: 13px; font-weight: bold; color: #34495e; display: flex; justify-content: space-between; margin-bottom: 3px; }
    .chart-track { background: #e9ecef; height: 12px; border-radius: 6px; overflow: hidden; }
    .chart-fill { background: #1abc9c; height: 100%; width: 0%; transition: width 0.3s ease; }

    .macro-bar-wrap { display: flex; height: 26px; border-radius: 13px; overflow: hidden; font-size: 11px; font-weight: bold; color: white; text-align: center; margin-top: 10px; box-shadow: inset 0 2px 4px rgba(0,0,0,0.1); }
    .macro-olaj { background: #e67e22; display: flex; align-items: center; justify-content: center; }
    .macro-alkohol { background: #3498db; display: flex; align-items: center; justify-content: center; }
    .macro-adalek { background: #9b59b6; display: flex; align-items: center; justify-content: center; }

    .donut-chart-box { display: flex; align-items: center; justify-content: space-around; gap: 20px; flex-wrap: wrap; margin-top: 10px; }
    .donut-circle {
        width: 120px; height: 120px; border-radius: 50%;
        background: conic-gradient(#3498db 0% 33%, #e67e22 33% 66%, #9b59b6 66% 100%);
        display: flex; align-items: center; justify-content: center;
        position: relative; box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }
    .donut-inner { width: 70px; height: 70px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: bold; color: #2c3e50; }

    .radar-chart-wrapper { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 15px; margin-top: 10px; text-align: center; }
    .radar-svg-container { width: 100%; max-width: 460px; height: 320px; margin: 0 auto; display: flex; align-items: center; justify-content: center; background: #fff; border-radius: 8px; border: 1px solid #e9ecef; }
    .radar-legend { display: flex; gap: 15px; flex-wrap: wrap; justify-content: center; background: #fff; padding: 12px 20px; border-radius: 8px; border: 1px solid #e9ecef; font-size: 13px; font-weight: bold; color: #2c3e50; }

    .timeline-bar-wrap { display: flex; height: 24px; border-radius: 12px; overflow: hidden; font-size: 11px; font-weight: bold; color: white; text-align: center; margin-top: 10px; }
    .timeline-fej { background: #3498db; display: flex; align-items: center; justify-content: center; }
    .timeline-sziv { background: #e67e22; display: flex; align-items: center; justify-content: center; }
    .timeline-alap { background: #9b59b6; display: flex; align-items: center; justify-content: center; }

    .img-preview-box { margin-top: 12px; display: flex; align-items: center; gap: 15px; background: #f8f9fa; padding: 12px; border-radius: 8px; border: 1px solid #e9ecef; }
    .img-preview-box img { width: 100px; height: 100px; object-fit: cover; border-radius: 8px; border: 2px solid #1abc9c; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
    
    .btn-save { background: #1abc9c; color: white; border: none; padding: 14px 25px; font-size: 17px; font-weight: bold; border-radius: 6px; cursor: pointer; width: 100%; transition: background 0.2s; margin-top: 10px; }
    .btn-save:hover { background: #16a085; }

    .alert { background: #e8f8f5; color: #117a65; padding: 12px; border-radius: 6px; margin-bottom: 20px; text-align: center; font-weight: bold; border: 1px solid #a3e4d7; }
    
    @keyframes shake { 0% { transform: translateX(0); } 20% { transform: translateX(-8px); } 40% { transform: translateX(8px); } 60% { transform: translateX(-8px); } 80% { transform: translateX(8px); } 100% { transform: translateX(0); } }
    
    .alert-error {
        background: #fadbd8; color: #922b21; padding: 14px; border-radius: 6px; margin-top: 25px; margin-bottom: 15px; border: 2px solid #e74c3c; text-align: center; font-weight: bold; animation: shake 0.4s ease-in-out;
    }

    @keyframes spinFlask { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
    .decor-flask { position: absolute; top: 20px; right: 25px; font-size: 70px; animation: spinFlask 12s linear infinite; opacity: 0.25; pointer-events: none; }
</style>

<div class="editor-container">
    <div class="decor-flask">🧪</div>

    <h2 class="editor-title"><?= $id > 0 ? '✏️ Parfüm Recept Szerkesztése' : '🧪 Új Parfüm Kikeverése' ?></h2>

    <?php if(!empty($uzenet)): ?><div class="alert"><?= htmlspecialchars($uzenet) ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data" onsubmit="return validateParfumForm()">
        
        <div class="form-group">
            <label class="label-with-tooltip" data-tooltip="A parfüm hivatalos, egyedi kereskedneve a laboratóriumi nyilvántartásban.">
                Parfüm Neve <span class="info-icon">?</span>
            </label>
            <input type="text" name="nev" required value="<?= htmlspecialchars($parfum['nev']) ?>" placeholder="pl. Éjjeli Alkímia No. 5">
        </div>

        <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div>
                <label class="label-with-tooltip" data-tooltip="Meghatározza az illat alapkarakterét a domináns jegyek alapján.">
                    Illatcsalád / Jellemző <span class="info-icon">?</span>
                </label>
                <select name="csalad">
                    <option value="">-- Válassz illatcsaládot --</option>
                    <?php foreach($illatcsaladok as $cs): ?>
                        <option value="<?= $cs ?>" <?= (isset($parfum['csalad']) && $parfum['csalad'] === $cs) ? 'selected' : '' ?>><?= $cs ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="label-with-tooltip" data-tooltip="Meghatározza a parfüm olajkoncentrációját (pl. EdP 18%, EdT 10%).">
                    Parfüm Koncentráció <span class="info-icon">?</span>
                </label>
                <select name="koncentracio" id="selectKoncentracio" onchange="recalculateAmounts()">
                    <?php foreach($koncentraciok as $konc): ?>
                        <option value="<?= $konc ?>" <?= ($parfum['koncentracio'] ?? '') == $konc ? 'selected' : '' ?>><?= $konc ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="label-with-tooltip" data-tooltip="A végleges laboratóriumi palackozási mennyiség (ml-ben).">
                Parfüm Kiszerelése <span class="info-icon">?</span>
            </label>
            <div class="radio-group">
                <?php foreach($kiszerelések as $ml => $szov): ?>
                    <label class="radio-item">
                        <input type="radio" name="kiszereles" value="<?= $ml ?>" <?= ($parfum['kiszereles'] ?? '50') == $ml ? 'checked' : '' ?> onchange="recalculateAmounts()">
                        <?= $szov ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
            <div>
                <label class="label-with-tooltip" data-tooltip="A formatervezett üveg fizikai formája.">Üveg Típusa <span class="info-icon">?</span></label>
                <select name="uveg_tipus">
                    <?php foreach($uveg_tipusok as $ut): ?><option value="<?= $ut ?>" <?= ($parfum['uveg_tipus'] ?? '') == $ut ? 'selected' : '' ?>><?= $ut ?></option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="label-with-tooltip" data-tooltip="A porlasztási mechanizmus típusa.">Szórófej Típusa <span class="info-icon">?</span></label>
                <select name="szorofej_tipus">
                    <?php foreach($szorofej_tipusok as $szt): ?><option value="<?= $szt ?>" <?= ($parfum['szorofej_tipus'] ?? '') == $szt ? 'selected' : '' ?>><?= $szt ?></option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="label-with-tooltip" data-tooltip="Az üvegpalack színe fényvédelemhez.">Üveg Színe <span class="info-icon">?</span></label>
                <input type="color" name="uveg_szin" value="<?= htmlspecialchars($parfum['uveg_szin'] ?? '#1abc9c') ?>">
            </div>
        </div>

        <div class="section-box">
            <h4>⚗️ Szakmai és Laboratóriumi Paraméterek</h4>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 12px;">
                <div>
                    <label class="label-with-tooltip" data-tooltip="Az érlelési idő (maceráció) sötét helyen, hogy az illatmolekulák összeálljanak.">Érési idő <span class="info-icon">?</span></label>
                    <select name="eresi_ido">
                        <?php foreach($eresi_ido_lista as $er): ?><option value="<?= $er ?>" <?= ($parfum['eresi_ido'] ?? '') == $er ? 'selected' : '' ?>><?= $er ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="label-with-tooltip" data-tooltip="A hordozó folyadék (pl. alkohol, jojoba olaj vagy frakcionált kókuszolaj).">Alapanyag / Hígító <span class="info-icon">?</span></label>
                    <select name="higito">
                        <?php foreach($higito_lista as $hig): ?><option value="<?= $hig ?>" <?= ($parfum['higito'] ?? '') == $hig ? 'selected' : '' ?>><?= $hig ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div>
                    <label class="label-with-tooltip" data-tooltip="Az illat elsődleges célcsoportja (női, férfi, unisex vagy érzékeny bőrre).">Célcsoport <span class="info-icon">?</span></label>
                    <select name="celcsoport">
                        <?php foreach($celcsoport_lista as $cc): ?><option value="<?= $cc ?>" <?= ($parfum['celcsoport'] ?? '') == $cc ? 'selected' : '' ?>><?= $cc ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="label-with-tooltip" data-tooltip="Ajánlott viselési alkalom (hétköznapi, est, sport, luxus).">Alkalom <span class="info-icon">?</span></label>
                    <select name="alkalom">
                        <?php foreach($alkalom_lista as $alk): ?><option value="<?= $alk ?>" <?= ($parfum['alkalom'] ?? '') == $alk ? 'selected' : '' ?>><?= $alk ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <div class="form-group" style="margin-top: 15px;">
            <label class="label-with-tooltip" data-tooltip="Illatpiramis fő jegyei.">Fejjegy / Szívjegy / Alapjegy <span class="info-icon">?</span></label>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-top: 5px;">
                <select name="fejjegy">
                    <option value="">Fejjegy</option>
                    <?php foreach($fejjegyek_lista as $j): ?><option value="<?= $j ?>" <?= ($parfum['fejjegy'] ?? '') == $j ? 'selected' : '' ?>><?= $j ?></option><?php endforeach; ?>
                </select>
                <select name="szivjegy">
                    <option value="">Szívjegy</option>
                    <?php foreach($szivjegyek_lista as $j): ?><option value="<?= $j ?>" <?= ($parfum['szivjegy'] ?? '') == $j ? 'selected' : '' ?>><?= $j ?></option><?php endforeach; ?>
                </select>
                <select name="alapjegy">
                    <option value="">Alapjegy</option>
                    <?php foreach($alapjegyek_lista as $j): ?><option value="<?= $j ?>" <?= ($parfum['alapjegy'] ?? '') == $j ? 'selected' : '' ?>><?= $j ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="section-box">
            <h4><span class="anim-warning">⏱️</span> Párolgási Profil / Illatgörbe (Időtartamok)</h4>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                <div>
                    <label class="label-with-tooltip" data-tooltip="Fejjegy illékonysága (percekben, gyorsan elpárolgó friss jegyek).">Fejjegy: <span id="valFej">30</span> perc <span class="info-icon">?</span></label>
                    <input type="range" id="rangeFej" name="parolgasi_fej" min="10" max="120" step="10" value="<?= $parfum['parolgasi_fej'] ?? '30' ?>" oninput="updateEvaporationLimits()">
                </div>
                <div>
                    <label class="label-with-tooltip" data-tooltip="Szívjegy élettartama (órákban, a kompozíció magja).">Szívjegy: <span id="valSziv">4</span> óra <span class="info-icon">?</span></label>
                    <input type="range" id="rangeSziv" name="parolgasi_sziv" min="1" max="24" step="1" value="<?= $parfum['parolgasi_sziv'] ?? '4' ?>" oninput="updateEvaporationLimits()">
                </div>
                <div>
                    <label class="label-with-tooltip" data-tooltip="Alapjegy tartóssága (órákban, mély fixáló lecsengés).">Alapjegy: <span id="valAlap">12</span> óra <span class="info-icon">?</span></label>
                    <input type="range" id="rangeAlap" name="parolgasi_alap" min="2" max="72" step="2" value="<?= $parfum['parolgasi_alap'] ?? '12' ?>" oninput="updateEvaporationLimits()">
                </div>
            </div>
        </div>

        <div class="section-box">
            <h4><span class="anim-warning">⚠️</span> IFRA EU Allergén Összetevők Jelölése</h4>
            <div class="checkbox-grid-inline">
                <?php foreach($allergenek_lista as $all): ?>
                    <label class="checkbox-item-inline label-with-tooltip" data-tooltip="EU által szabályozott illatallergén, amely túlzott koncentrációban bőrirritációt okozhat.">
                        <input type="checkbox" name="allergenek[]" value="<?= $all ?>" <?= strpos(($parfum['allergének'] ?? ''), $all) !== false ? 'checked' : '' ?>><?= $all ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Hozzávalók kalkulátor (Stabil szöveg és külön mozgó piktogram) -->
        <div class="form-group" style="margin-top: 15px;">
            <label class="label-with-tooltip" data-tooltip="Az illatkoncentrátum összetevőinek aránya, amelyeknek egymáshoz viszonyítva PONTOSAN 100%-ot kell kitenniük!">
                Illatkoncentrátum Összetevői (Összesen pontosan 100% kell legyen!) <span class="info-icon">?</span>
            </label>
            <div class="section-box" style="margin-top: 5px;">
                
                <?php foreach($alapanyag_csoportok as $csoport_nev => $elemek): 
                    $lowerCsoport = mb_strtolower($csoport_nev);
                    
                    // Alapértelmezett ikon és mozgás
                    $ikon = '✨';
                    $animClass = 'anim-pulse';

                    if (strpos($lowerCsoport, 'citrus') !== false) {
                        $ikon = '🍋';
                        $animClass = 'anim-spin';
                    } elseif (strpos($lowerCsoport, 'virág') !== false) {
                        $ikon = '🌹';
                        $animClass = 'anim-pulse';
                    } elseif (strpos($lowerCsoport, 'fák') !== false || strpos($lowerCsoport, 'fa') !== false) {
                        $ikon = '🪵';
                        $animClass = 'anim-float';
                    } elseif (strpos($lowerCsoport, 'fűszer') !== false) {
                        $ikon = '🌶️';
                        $animClass = 'anim-sway';
                    } elseif (strpos($lowerCsoport, 'gourmand') !== false || strpos($lowerCsoport, 'édes') !== false) {
                        $ikon = '🍯';
                        $animClass = 'anim-pulse';
                    } elseif (strpos($lowerCsoport, 'pézsma') !== false || strpos($lowerCsoport, 'fixáló') !== false) {
                        $ikon = '🐾';
                        $animClass = 'anim-float';
                    }

                    // Eltávolítjuk az esetlegesen adatbázisban maradt régi emojikat a szöveg elejéről, hogy ne duplázódjon
                    $tiszta_nev = trim(preg_replace('/^[\p{So}\p{Cn}]+\s*/u', '', $csoport_nev));
                ?>
                    <div style="font-weight: bold; color: #16a085; margin: 20px 0 8px 0; font-size: 16px; border-bottom: 2px solid #1abc9c; padding-bottom: 4px; display: flex; align-items: center; gap: 8px;">
                        <span class="<?= $animClass ?>" style="font-size: 20px; line-height: 1;"><?= $ikon ?></span>
                        <span style="color: #2c3e50; font-size: 16px;"><?= htmlspecialchars($tiszta_nev) ?></span>
                    </div>

                    <?php foreach($elemek as $elem): 
                        $van_e = isset($mentett_hozzavalok_tomb[$elem]);
                        $mentett_szaz = $van_e ? $mentett_hozzavalok_tomb[$elem] : 0;
                        $egyseg_ar = isset($alapanyag_arak[$elem]) ? $alapanyag_arak[$elem] : 50;
                    ?>
                        <div class="ingredient-row" data-elem="<?= htmlspecialchars($elem) ?>" data-ar="<?= $egyseg_ar ?>">
                            <label class="ingredient-left">
                                <input type="checkbox" name="hozzavalok[]" value="<?= htmlspecialchars($elem) ?>" class="ingredient-checkbox" onchange="toggleIngredient(this)" <?= $van_e ? 'checked' : '' ?>>
                                <?= htmlspecialchars($elem) ?> <small style="color:#d35400; font-weight:bold;">(<?= number_format($egyseg_ar, 0, ',', ' ') ?> Ft/ml)</small>
                            </label>
                            <div class="ingredient-right" style="<?= $van_e ? 'display:flex;' : 'display:none;' ?>">
                                <input type="text" name="szazalek[<?= htmlspecialchars($elem) ?>]" value="<?= $mentett_szaz ?>" class="ingredient-percent" oninput="recalculateAmounts()" placeholder="%"> %
                                <span class="calc-amount">0.0 ml</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endforeach; ?>

            </div>
            <div style="margin-top: 10px; font-weight: bold; text-align: right; color: #2c3e50;">
                Illatkoncentrátum Összesen: <span id="totalPercent" style="color: #e74c3c;">0.00</span>% / 100% (Kötelezően pontosan 100%)
            </div>
        </div>

        <div class="ornament-divider">🧪 Teljes Palackozási Összetétel & Költségek 🧪</div>

        <div class="pro-stats-box">
            <div class="stat-grid">
                <div class="stat-item label-with-tooltip" data-tooltip="Az adatbázisból beolvasott ml-enkénti árak alapján számított tiszta koncentrátumköltség.">
                    <label>Olaj Költség:</label>
                    <span id="statCost" style="color: #e67e22;">0 Ft</span>
                </div>
                <div class="stat-item label-with-tooltip" data-tooltip="A választott koncentráció (pl. EdP 18%) alapján a flakonba eső olajmennyiség.">
                    <label>Illóolaj Térfogat:</label>
                    <span id="statOilVol">0.0 ml</span>
                </div>
                <div class="stat-item label-with-tooltip" data-tooltip="A hordozó alkohol vagy olaj mennyisége a kiszerelésben.">
                    <label>Alkohol / Bázis:</label>
                    <span id="statAlcoholVol">50.0 ml</span>
                </div>
                <div class="stat-item label-with-tooltip" data-tooltip="Desztillált víz és antioxidáns/stabilizáló adalékanyagok mennyisége a hígításhoz.">
                    <label>Adalék / Deszt. Víz:</label>
                    <span id="statAdditiveVol">0.0 ml</span>
                </div>
                <div class="stat-item label-with-tooltip" data-tooltip="Sillage: Az illatfelhő kiterjedése és hatósugara.">
                    <label>Sillage / Hatósugár:</label>
                    <span id="statSillage">Közepes (1.5 m)</span>
                </div>
                <div class="stat-item label-with-tooltip" data-tooltip="A felhasznált illóolajok és bázis alapján becsült eltarthatóság.">
                    <label>Szavatossági Idő:</label>
                    <span id="statExpiry">24 hónap</span>
                </div>
            </div>
        </div>

        <div class="ornament-divider">📊 Makró Összetétel & Vizuális Elemzések 📊</div>

        <div class="pro-stats-box" style="border-color: #3498db;">
            
            <div class="chart-container label-with-tooltip" data-tooltip="Makró Összetétel Sáv: Vizuálisan mutatja a tiszta illóolaj keverék, a hordozó alkohol és a stabilizáló adalékok arányát a teljes kiszerelésben.">
                <strong style="display: block; margin-bottom: 5px; color: #2c3e50; font-size: 14px;">
                    🧪 Teljes Palack Makró Összetétele (Illóolaj vs Alkohol vs Adalékok):
                </strong>
                <div class="macro-bar-wrap">
                    <div class="macro-olaj" id="macroOlajBar" style="width: 18%;">Olaj (<span id="macroOlajTxt">18%</span>)</div>
                    <div class="macro-alkohol" id="macroAlkBar" style="width: 77%;">Alkohol (<span id="macroAlkTxt">77%</span>)</div>
                    <div class="macro-adalek" id="macroAdalekBar" style="width: 5%;">Adalék (<span id="macroAdalekTxt">5%</span>)</div>
                </div>
            </div>

            <!-- PÓKDIAGRAM TÁGAS 500x350 KERETBEN ÉS BIZTONSÁGOS MARGÓVAL -->
            <div class="chart-container" style="margin-top: 15px;">
                <strong style="display: block; margin-bottom: 10px; color: #2c3e50; font-size: 14px;" data-tooltip="Dinamikus 5-tengelyes pókdiagram tágas keretben, amely kirajzolja a parfüm karakterét.">
                    🕸️ Dinamikus Illatradar / Pókdiagram:
                </strong>
                <div class="radar-chart-wrapper">
                    <div class="radar-svg-container">
                        <svg width="100%" height="100%" viewBox="0 0 500 350" id="svgRadar">
                            <polygon points="250,75 335,135 303,233 197,233 165,135" fill="none" stroke="#cbd5e1" stroke-width="1.5"/>
                            <polygon points="250,105 295,138 277,194 223,194 205,138" fill="none" stroke="#e2e8f0" stroke-width="1"/>
                            <polygon points="250,135 255,140 252,155 248,155 245,140" fill="none" stroke="#f1f5f9" stroke-width="1"/>
                            
                            <line x1="250" y1="155" x2="250" y2="75" stroke="#cbd5e1"/>
                            <line x1="250" y1="155" x2="335" y2="135" stroke="#cbd5e1"/>
                            <line x1="250" y1="155" x2="303" y2="233" stroke="#cbd5e1"/>
                            <line x1="250" y1="155" x2="197" y2="233" stroke="#cbd5e1"/>
                            <line x1="250" y1="155" x2="165" y2="135" stroke="#cbd5e1"/>

                            <polygon id="radarPolygon" points="250,155 250,155 250,155 250,155 250,155" fill="rgba(26, 188, 156, 0.4)" stroke="#1abc9c" stroke-width="2.5"/>
                            
                            <text x="250" y="55" text-anchor="middle" font-size="13" font-weight="bold" fill="#2c3e50">🌿 Frissesség</text>
                            <text x="365" y="140" text-anchor="start" font-size="13" font-weight="bold" fill="#2c3e50">🍯 Édesség</text>
                            <text x="325" y="255" text-anchor="middle" font-size="13" font-weight="bold" fill="#2c3e50">🪵 Fásság</text>
                            <text x="175" y="255" text-anchor="middle" font-size="13" font-weight="bold" fill="#2c3e50">🌶️ Fűszeresség</text>
                            <text x="135" y="140" text-anchor="end" font-size="13" font-weight="bold" fill="#2c3e50">💥 Intenzitás</text>
                        </svg>
                    </div>
                    <div class="radar-legend">
                        <div>🌿 Frissesség: <span id="rValFresh">0%</span></div>
                        <div>🍯 Édesség: <span id="rValSweet">0%</span></div>
                        <div>🪵 Fásság: <span id="rValWoody">0%</span></div>
                        <div>🌶️ Fűszeresség: <span id="rValSpice">0%</span></div>
                        <div>💥 Intenzitás: <span id="rValIntense">0%</span></div>
                    </div>
                </div>
            </div>

            <div class="chart-container" style="margin-top: 15px;">
                <strong style="display: block; margin-bottom: 5px; color: #2c3e50; font-size: 14px;" data-tooltip="Illatpiramis idővonal: vizuálisan ábrázolja a fejjegy (percek), szívjegy (órák) és alapjegy (órák) lecsengését.">
                    ⏳ Illatpiramis Élettartam Idővonal (Timeline):
                </strong>
                <div class="timeline-bar-wrap">
                    <div class="timeline-fej" id="timeFejBar" style="width: 20%;">Fej (<span id="timeFejTxt">30p</span>)</div>
                    <div class="timeline-sziv" id="timeSzivBar" style="width: 40%;">Szív (<span id="timeSzivTxt">4ó</span>)</div>
                    <div class="timeline-alap" id="timeAlapBar" style="width: 40%;">Alap (<span id="timeAlapTxt">12ó</span>)</div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px;">
                <div class="chart-container label-with-tooltip" data-tooltip="Oszlopdiagram: Az egyes összetevők arányát mutatja a koncentrátumon belül.">
                    <strong style="display: block; margin-bottom: 10px; color: #2c3e50; font-size: 13px;">📈 Koncentrátum Oszlopdiagram:</strong>
                    <div id="visualChart"><p style="color: #888; font-size: 12px; margin: 0;">Válassz hozzávalókat.</p></div>
                </div>

                <div class="chart-container label-with-tooltip" data-tooltip="Jegy Megoszlási Gyűrű: A fejjegyek, szívjegyek és alapjegyek százalékos aránya az illatban.">
                    <strong style="display: block; margin-bottom: 10px; color: #2c3e50; font-size: 13px;">🍩 Jegy Megoszlási Gyűrű:</strong>
                    <div class="donut-chart-box">
                        <div class="donut-circle" id="donutCircle"><div class="donut-inner" id="donutText">100%</div></div>
                    </div>
                </div>
            </div>

        </div>

        <div class="form-group" style="margin-top: 25px;">
            <label class="label-with-tooltip" data-tooltip="Egyedi laboratóriumi megjegyzések.">Megjegyzés <span class="info-icon">?</span></label>
            <textarea name="megjegyzes" rows="3" placeholder="Írj ide tetszőleges megjegyzést..."><?= htmlspecialchars($parfum['megjegyzes'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label class="label-with-tooltip" data-tooltip="A parfüm jelenlegi fényképe vagy színmintája, valamint új kép feltöltési lehetősége.">
                Parfüm Képe / Színmintája (Nézeti kép & Csere) <span class="info-icon">?</span>
            </label>
            <?php if (!empty($parfum['kep'])): ?>
                <div class="img-preview-box">
                    <img src="<?= htmlspecialchars($parfum['kep']) ?>" alt="Jelenlegi kép">
                    <div>
                        <strong style="display: block; color: #2c3e50; font-size: 13px;">Jelenlegi kép / Színminta</strong>
                        <span style="font-size: 12px; color: #7f8c8d;">Ha új képet választasz ki alább, az automatikusan felülírja a régit.</span>
                    </div>
                </div>
            <?php endif; ?>
            <div style="margin-top: 10px;">
                <input type="file" name="kep_fajl" accept="image/*">
            </div>
        </div>

        <div id="clientErrorBox" class="alert-error" style="display: none;"></div>
        <?php if(!empty($hiba)): ?><div id="serverErrorBox" class="alert-error"><?= htmlspecialchars($hiba) ?></div><?php endif; ?>

        <button type="submit" class="btn-save">💾 Parfüm Mentése</button>
        <a href="parfumok.php" style="display:block; text-align:center; margin-top:15px; text-decoration:none; color:#7f8c8d; font-weight:bold;">↩️ Vissza</a>
    </form>
</div>

<script>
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
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function updateEvaporationLimits() {
        const f = document.getElementById('rangeFej').value;
        const s = document.getElementById('rangeSziv').value;
        const a = document.getElementById('rangeAlap').value;

        document.getElementById('valFej').innerText = f;
        document.getElementById('valSziv').innerText = s;
        document.getElementById('valAlap').innerText = a;

        document.getElementById('timeFejTxt').innerText = f + 'p';
        document.getElementById('timeSzivTxt').innerText = s + 'ó';
        document.getElementById('timeAlapTxt').innerText = a + 'ó';
    }

    function toggleIngredient(checkbox) {
        const rightDiv = checkbox.closest('.ingredient-row').querySelector('.ingredient-right');
        if (checkbox.checked) {
            rightDiv.style.display = 'flex';
            const input = rightDiv.querySelector('.ingredient-percent');
            if (input.value === '0' || input.value === '') input.value = '10';
        } else {
            rightDiv.style.display = 'none';
            rightDiv.querySelector('.ingredient-percent').value = '0';
        }
        recalculateAmounts();
    }

    function recalculateAmounts() {
        const kiszerelesRadio = document.querySelector('input[name="kiszereles"]:checked');
        const totalMl = kiszerelesRadio ? parseFloat(kiszerelesRadio.value) : 50;

        const koncText = document.getElementById('selectKoncentracio').value;
        let koncPercent = 18;
        if (koncText.includes('25%')) koncPercent = 25;
        else if (koncText.includes('18%')) koncPercent = 18;
        else if (koncText.includes('10%')) koncPercent = 10;
        else if (koncText.includes('4%')) koncPercent = 4;
        else if (koncText.includes('2%')) koncPercent = 2;

        let totalP = 0;
        let totalCost = 0;
        let chartHtml = '';
        let freshSum = 0, sweetSum = 0, woodySum = 0, spiceSum = 0;

        const rows = document.querySelectorAll('.ingredient-row');

        rows.forEach(row => {
            const cb = row.querySelector('.ingredient-checkbox');
            const percentInput = row.querySelector('.ingredient-percent');
            const amountSpan = row.querySelector('.calc-amount');
            const elemName = row.getAttribute('data-elem');
            const lowerName = elemName.toLowerCase();
            const unitPrice = parseFloat(row.getAttribute('data-ar')) || 50;

            if (cb.checked) {
                let valStr = percentInput.value.replace(',', '.');
                let val = parseFloat(valStr);
                if (isNaN(val) || val < 0) val = 0;

                totalP += val;
                
                const oilVolumeInBottle = (totalMl * koncPercent) / 100;
                const calculatedMl = (oilVolumeInBottle * val) / 100;
                
                amountSpan.innerText = calculatedMl.toFixed(1) + ' ml';
                totalCost += calculatedMl * unitPrice;

                if (lowerName.includes('bergamott') || lowerName.includes('citrom') || lowerName.includes('grapefruit') || lowerName.includes('mandarin') || lowerName.includes('levendula')) freshSum += val;
                if (lowerName.includes('vanília') || lowerName.includes('karamell') || lowerName.includes('tonkabab')) sweetSum += val;
                if (lowerName.includes('szantálfa') || lowerName.includes('cédrusfa') || lowerName.includes('pacsuli') || lowerName.includes('tömjén')) woodySum += val;
                if (lowerName.includes('fahéj') || lowerName.includes('szegfűszeg') || lowerName.includes('bors') || lowerName.includes('kardamom')) spiceSum += val;

                if (val > 0) {
                    chartHtml += `
                        <div class="chart-bar-wrap" title="Komponens: ${elemName} | Koncentrátum arány: ${val}%">
                            <div class="chart-label"><span>${elemName}</span><span>${val}% (${calculatedMl.toFixed(1)} ml)</span></div>
                            <div class="chart-track"><div class="chart-fill" style="width: ${val}%;"></div></div>
                        </div>
                    `;
                }
            }
        });

        document.getElementById('totalPercent').innerText = totalP.toFixed(2);
        if (Math.abs(totalP - 100) < 0.001) {
            document.getElementById('totalPercent').style.color = '#27ae60';
        } else {
            document.getElementById('totalPercent').style.color = '#e74c3c';
        }

        document.getElementById('statCost').innerText = Math.round(totalCost).toLocaleString() + ' Ft';

        const totalOilMl = (totalMl * koncPercent) / 100;
        const totalAdhesiveMl = totalMl * 0.05;
        const totalAlcoholMl = totalMl - totalOilMl - totalAdhesiveMl;

        document.getElementById('statOilVol').innerText = totalOilMl.toFixed(1) + ' ml (' + koncPercent + '%)';
        document.getElementById('statAlcoholVol').innerText = Math.max(0, totalAlcoholMl).toFixed(1) + ' ml (' + (100 - koncPercent - 5) + '%)';
        document.getElementById('statAdditiveVol').innerText = totalAdhesiveMl.toFixed(1) + ' ml (5%)';

        const pOlaj = koncPercent;
        const pAdalek = 5;
        const pAlk = 100 - pOlaj - pAdalek;

        document.getElementById('macroOlajBar').style.width = pOlaj + '%';
        document.getElementById('macroOlajTxt').innerText = pOlaj + '%';
        document.getElementById('macroAlkBar').style.width = pAlk + '%';
        document.getElementById('macroAlkTxt').innerText = pAlk + '%';
        document.getElementById('macroAdalekBar').style.width = pAdalek + '%';
        document.getElementById('macroAdalekTxt').innerText = pAdalek + '%';

        let sillage = "Közepes (1.5 m)";
        if (totalOilMl > 12) sillage = "Erős / Intenzív (3+ m)";
        document.getElementById('statSillage').innerText = sillage;
        document.getElementById('statExpiry').innerText = koncPercent > 20 ? "18 hónap" : "24 hónap";

        const vFresh = Math.min(100, Math.round(freshSum * 4));
        const vSweet = Math.min(100, Math.round(sweetSum * 4));
        const vWoody = Math.min(100, Math.round(woodySum * 4));
        const vSpice = Math.min(100, Math.round(spiceSum * 4));
        const vIntense = Math.min(100, Math.round(totalP * 2));

        document.getElementById('rValFresh').innerText = vFresh + '%';
        document.getElementById('rValSweet').innerText = vSweet + '%';
        document.getElementById('rValWoody').innerText = vWoody + '%';
        document.getElementById('rValSpice').innerText = vSpice + '%';
        document.getElementById('rValIntense').innerText = vIntense + '%';

        const cX = 250, cY = 155, maxR = 90;
        const p1 = { x: cX, y: cY - (maxR * (vFresh / 100)) };
        const p2 = { x: cX + (maxR * (vSweet / 100) * 0.95), y: cY - (maxR * (vSweet / 100) * 0.31) };
        const p3 = { x: cX + (maxR * (vWoody / 100) * 0.59), y: cY + (maxR * (vWoody / 100) * 0.81) };
        const p4 = { x: cX - (maxR * (vSpice / 100) * 0.59), y: cY + (maxR * (vSpice / 100) * 0.81) };
        const p5 = { x: cX - (maxR * (vIntense / 100) * 0.95), y: cY - (maxR * (vIntense / 100) * 0.31) };

        const pointsStr = `${p1.x},${p1.y} ${p2.x},${p2.y} ${p3.x},${p3.y} ${p4.x},${p4.y} ${p5.x},${p5.y}`;
        document.getElementById('radarPolygon').setAttribute('points', pointsStr);

        const fP = totalP > 0 ? Math.round((freshSum / totalP) * 100) : 33;
        const wP = totalP > 0 ? Math.round((woodySum / totalP) * 100) : 33;
        document.getElementById('donutCircle').style.background = `conic-gradient(#3498db 0% ${fP}%, #e67e22 ${fP}% ${fP + wP}%, #9b59b6 ${fP + wP}% 100%)`;
        document.getElementById('donutText').innerText = totalP.toFixed(0) + '%';

        if (chartHtml !== '') {
            document.getElementById('visualChart').innerHTML = chartHtml;
        } else {
            document.getElementById('visualChart').innerHTML = '<p style="color: #888; font-size: 12px; margin: 0;">Válassz hozzávalókat.</p>';
        }

        updateEvaporationLimits();
    }

    function validateParfumForm() {
        let totalP = 0;
        let hasError = false;
        let errorMsg = "";

        const rows = document.querySelectorAll('.ingredient-row');
        rows.forEach(row => {
            const cb = row.querySelector('.ingredient-checkbox');
            const percentInput = row.querySelector('.ingredient-percent');

            if (cb.checked) {
                let valStr = percentInput.value.replace(',', '.');
                let val = parseFloat(valStr);

                if (isNaN(val) || val < 0 || /[a-zA-Z]/.test(percentInput.value)) {
                    hasError = true;
                    errorMsg = "Hiba: A százalékos értékek csak pozitív számokat tartalmazhatnak!";
                }
                totalP += isNaN(val) ? 0 : val;
            }
        });

        if (!hasError && Math.abs(totalP - 100) > 0.001) {
            hasError = true;
            errorMsg = "Hiba: Az illatkoncentrátum összetevőinek összege pontosan 100% kell legyen! (Jelenlegi összeg: " + totalP.toFixed(2) + "%)";
        }

        if (hasError) {
            showClientError(errorMsg);
            return false;
        }
        return true;
    }

    window.addEventListener('DOMContentLoaded', () => {
        const sErr = document.getElementById('serverErrorBox');
        if (sErr) {
            playWarningSound();
            sErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        recalculateAmounts();
    });
</script>

<?php require_once 'footer.php'; ?>