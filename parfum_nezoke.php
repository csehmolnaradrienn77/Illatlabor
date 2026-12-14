<?php
// d:\wamp\www\Illatlabor\parfum_nezoke.php
require_once 'header.php';
require_once 'db.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    echo "<div style='max-width:800px; margin:50px auto; text-align:center;' class='alert-error'>Érvénytelen parfüm azonosító!</div>";
    require_once 'footer.php';
    exit;
}

// Kedvenc státusz gyors mentése, ha érkezett ilyen kérés
if (isset($_GET['kedvenc_toggle'])) {
    $uj_kedvenc = intval($_GET['kedvenc_toggle']);
    $upd = $pdo->prepare("UPDATE parfumok SET kedvenc = ? WHERE id = ?");
    $upd->execute([$uj_kedvenc, $id]);
    header("Location: parfum_nezoke.php?id=" . $id);
    exit;
}

// Lekérdezzük a parfümöt a felhasználó nevével együtt
$stmt = $pdo->prepare("SELECT p.*, f.nev AS felhasznalo_nev FROM parfumok p JOIN felhasznalok f ON p.felhasznalo_id = f.id WHERE p.id = ?");
$stmt->execute([$id]);
$parfum = $stmt->fetch();

if (!$parfum) {
    echo "<div style='max-width:800px; margin:50px auto; text-align:center;' class='alert-error'>A keresett parfüm nem található az adatbázisban!</div>";
    require_once 'footer.php';
    exit;
}

$is_kedvenc = !empty($parfum['kedvenc']) && $parfum['kedvenc'] == 1;

// Hozzávalók feldolgozása a szövegből
$nyers_hozzavalok = $parfum['hozzavalok'];
$elemek_tomb = [];
$freshSum = 0; $sweetSum = 0; $woodySum = 0; $spiceSum = 0; $totalP = 0;

if (!empty($nyers_hozzavalok)) {
    $reszek = explode(',', $nyers_hozzavalok);
    foreach ($reszek as $r) {
        if (preg_match('/^(.*?)\s*\(([\d\.]+)%\)$/', trim($r), $m)) {
            $nev = trim($m[1]);
            $szaz = floatval($m[2]);
            $totalP += $szaz;
            $elemek_tomb[$nev] = $szaz;

            $lowerName = mb_strtolower($nev);
            if (strpos($lowerName, 'bergamott') !== false || strpos($lowerName, 'citrom') !== false || strpos($lowerName, 'grapefruit') !== false || strpos($lowerName, 'mandarin') !== false || strpos($lowerName, 'levendula') !== false) {
                $freshSum += $szaz;
            }
            if (strpos($lowerName, 'vanília') !== false || strpos($lowerName, 'karamell') !== false || strpos($lowerName, 'tonkabab') !== false) {
                $sweetSum += $szaz;
            }
            if (strpos($lowerName, 'szantálfa') !== false || strpos($lowerName, 'cédrusfa') !== false || strpos($lowerName, 'pacsuli') !== false || strpos($lowerName, 'tömjén') !== false) {
                $woodySum += $szaz;
            }
            if (strpos($lowerName, 'fahéj') !== false || strpos($lowerName, 'szegfűszeg') !== false || strpos($lowerName, 'bors') !== false || strpos($lowerName, 'kardamom') !== false) {
                $spiceSum += $szaz;
            }
        }
    }
}
if ($totalP <= 0) $totalP = 100;

// Koncentráció százalék meghatározása
$koncText = $parfum['koncentracio'] ?? '';
$koncPercent = 18;
if (strpos($koncText, '25%') !== false) $koncPercent = 25;
elseif (strpos($koncText, '18%') !== false) $koncPercent = 18;
elseif (strpos($koncText, '10%') !== false) $koncPercent = 10;
elseif (strpos($koncText, '4%') !== false) $koncPercent = 4;
elseif (strpos($koncText, '2%') !== false) $koncPercent = 2;

$totalMl = floatval($parfum['kiszereles'] ?? 50);
$totalOilMl = ($totalMl * $koncPercent) / 100;
$totalAdhesiveMl = $totalMl * 0.05;
$totalAlcoholMl = max(0, $totalMl - $totalOilMl - $totalAdhesiveMl);

// ALAPANYAG ÁRAK LEKÉRDEZÉSE DINAMIKUSAN AZ ADATBÁZISBÓL
$alapanyag_arak = [];
try {
    $stmt_arak = $pdo->query("SELECT nev, ar_ml FROM alapanyagok");
    while ($row = $stmt_arak->fetch(PDO::FETCH_ASSOC)) {
        $alapanyag_arak[$row['nev']] = intval($row['ar_ml']);
    }
} catch (Exception $e) {}

$totalCost = 0;
foreach ($elemek_tomb as $nev => $szaz) {
    $ar = isset($alapanyag_arak[$nev]) ? $alapanyag_arak[$nev] : 50;
    $ml = ($totalOilMl * $szaz) / 100;
    $totalCost += $ml * $ar;
}
?>

<style>
    .viewer-container { max-width: 980px; margin: 30px auto; background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 4px 25px rgba(0,0,0,0.1); position: relative; }
    .viewer-header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px double #1abc9c; padding-bottom: 20px; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
    .viewer-title { color: #2c3e50; font-size: 28px; margin: 0 0 5px 0; font-family: serif; display: flex; align-items: center; gap: 10px; }
    .viewer-subtitle { color: #7f8c8d; font-size: 14px; margin: 0; }
    
    .action-buttons { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
    .btn-action { background: #1abc9c; color: white; border: none; padding: 10px 16px; font-size: 13px; font-weight: bold; border-radius: 6px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s; white-space: nowrap; }
    .btn-action:hover { background: #16a085; transform: scale(1.02); }
    .btn-print { background: #34495e; }
    .btn-print:hover { background: #2c3e50; }
    .btn-pdf { background: #e67e22; }
    .btn-pdf:hover { background: #d35400; }
    .btn-fav { background: <?= $is_kedvenc ? '#e74c3c' : '#bdc3c7' ?>; }
    .btn-fav:hover { background: <?= $is_kedvenc ? '#c0392b' : '#95a5a6' ?>; }

    .label-with-tooltip {
        position: relative; cursor: help;
    }
    .info-icon {
        display: inline-flex; align-items: center; justify-content: center; width: 15px; height: 15px; background: #1abc9c; color: white; font-size: 10px; border-radius: 50%;
        animation: pulseWarning 2s infinite ease-in-out; vertical-align: middle; margin-left: 3px;
    }
    .label-with-tooltip::after {
        content: attr(data-tooltip);
        position: absolute; bottom: 115%; left: 50%; transform: translateX(-50%) translateY(5px); background: #2c3e50; color: #fff; padding: 8px 12px; font-size: 12px; font-weight: normal; border-radius: 6px; white-space: normal; width: 240px; text-align: center; visibility: hidden; opacity: 0; transition: opacity 0.2s ease-in-out, transform 0.2s; z-index: 1000; box-shadow: 0 4px 12px rgba(0,0,0,0.25); pointer-events: none;
    }
    .label-with-tooltip:hover::after { visibility: visible; opacity: 1; transform: translateX(-50%) translateY(0); }

    @keyframes pulseWarning { 0% { transform: scale(1); } 50% { transform: scale(1.2); } 100% { transform: scale(1); } }
    @keyframes spinFlask { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
    @keyframes floatBox { 0% { transform: translateY(0px); } 50% { transform: translateY(-4px); } 100% { transform: translateY(0px); } }

    .anim-flask { display: inline-block; animation: spinFlask 10s linear infinite; }
    .anim-pulse { display: inline-block; animation: pulseWarning 2s infinite ease-in-out; }
    .anim-float { display: inline-block; animation: floatBox 3s infinite ease-in-out; }

    .decor-flask-bg { position: absolute; top: 15px; right: 20px; font-size: 65px; animation: spinFlask 14s linear infinite; opacity: 0.15; pointer-events: none; }

    .ornament-divider {
        display: flex; align-items: center; text-align: center; color: #d35400; font-weight: bold; margin: 35px 0 20px 0; font-size: 16px; text-transform: uppercase; letter-spacing: 1px; font-family: serif;
    }
    .ornament-divider::before, .ornament-divider::after {
        content: ''; flex: 1; border-bottom: 2px dashed #d35400; opacity: 0.5;
    }
    .ornament-divider::before { margin-right: 15px; }
    .ornament-divider::after { margin-left: 15px; }

    .top-info-grid { display: grid; grid-template-columns: 220px 1fr; gap: 25px; align-items: center; background: #fdfefe; border: 1px solid #e9ecef; padding: 20px; border-radius: 10px; }
    .parfum-img-frame { width: 200px; height: 200px; border-radius: 10px; border: 3px solid #1abc9c; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1); background: #f8f9fa; display: flex; align-items: center; justify-content: center; }
    .parfum-img-frame img { width: 100%; height: 100%; object-fit: cover; }

    .info-grid-details { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .info-item { background: #f8f9fa; padding: 10px 14px; border-radius: 6px; border-left: 4px solid #16a085; }
    .info-item label { font-size: 11px; color: #7f8c8d; display: block; font-weight: bold; text-transform: uppercase; }
    .info-item span { font-size: 14px; color: #2c3e50; font-weight: bold; }

    .section-box { background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 20px; margin-top: 15px; }
    .section-box h4 { margin-top: 0; color: #16a085; border-bottom: 1px dashed #cbd5e1; padding-bottom: 8px; font-size: 16px; display: flex; align-items: center; gap: 8px; font-family: serif; }

    .stat-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
    .stat-item { background: #fff; padding: 12px; border-radius: 6px; border-left: 4px solid #d35400; box-shadow: 0 2px 5px rgba(0,0,0,0.03); }
    .stat-item label { font-size: 11px; color: #7f8c8d; display: block; font-weight: bold; text-transform: uppercase; }
    .stat-item span { font-size: 15px; color: #2c3e50; font-weight: bold; }

    .macro-bar-wrap { display: flex; height: 28px; border-radius: 14px; overflow: hidden; font-size: 11px; font-weight: bold; color: white; text-align: center; margin-top: 10px; box-shadow: inset 0 2px 4px rgba(0,0,0,0.1); }
    .macro-olaj { background: #e67e22; display: flex; align-items: center; justify-content: center; }
    .macro-alkohol { background: #3498db; display: flex; align-items: center; justify-content: center; }
    .macro-adalek { background: #9b59b6; display: flex; align-items: center; justify-content: center; }

    /* PÓKDIAGRAM NAGY DOBOZ ÉS TÖKÉLETES MARGIN KÖZÉPEN */
    .radar-chart-wrapper { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 15px; margin-top: 10px; text-align: center; }
    .radar-svg-container { width: 100%; max-width: 460px; height: 320px; margin: 0 auto; display: flex; align-items: center; justify-content: center; background: #fff; border-radius: 8px; border: 1px solid #e9ecef; }
    .radar-legend { display: flex; gap: 15px; flex-wrap: wrap; justify-content: center; background: #fff; padding: 12px 20px; border-radius: 8px; border: 1px solid #e9ecef; font-size: 13px; font-weight: bold; color: #2c3e50; }

    .timeline-bar-wrap { display: flex; height: 26px; border-radius: 13px; overflow: hidden; font-size: 11px; font-weight: bold; color: white; text-align: center; margin-top: 10px; }
    .timeline-fej { background: #3498db; display: flex; align-items: center; justify-content: center; }
    .timeline-sziv { background: #e67e22; display: flex; align-items: center; justify-content: center; }
    .timeline-alap { background: #9b59b6; display: flex; align-items: center; justify-content: center; }

    .chart-container { margin-top: 15px; background: #fff; padding: 15px; border-radius: 6px; border: 1px solid #e9ecef; }
    .chart-bar-wrap { margin-bottom: 8px; }
    .chart-label { font-size: 13px; font-weight: bold; color: #34495e; display: flex; justify-content: space-between; margin-bottom: 3px; }
    .chart-track { background: #e9ecef; height: 12px; border-radius: 6px; overflow: hidden; }
    .chart-fill { background: #1abc9c; height: 100%; transition: width 0.3s ease; }

    .donut-chart-box { display: flex; align-items: center; justify-content: space-around; gap: 20px; flex-wrap: wrap; margin-top: 10px; }
    .donut-circle {
        width: 130px; height: 130px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        position: relative; box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }
    .donut-inner { width: 75px; height: 75px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: bold; color: #2c3e50; }

    .price-tag {
        font-size: 11px; background: #fef5ec; color: #d35400; padding: 2px 6px; border-radius: 4px; border: 1px solid #fadbd8; margin-left: 6px;
    }

    @media print {
        body { background: white; }
        .viewer-container { box-shadow: none; padding: 0; margin: 0; max-width: 100%; }
        .action-buttons, .back-link { display: none !important; }
    }
</style>

<div class="viewer-container">
    <div class="decor-flask-bg">🧪</div>
    
    <!-- FEJLÉC ÉS KÜLÖN GOMBOK -->
    <div class="viewer-header">
        <div>
            <h2 class="viewer-title">
                <span class="anim-flask">📜</span> <?= htmlspecialchars($parfum['nev']) ?>
            </h2>
            <p class="viewer-subtitle">
                Készítette: <strong class="label-with-tooltip" data-tooltip="A szakember, aki a receptet rögzítette."><?= htmlspecialchars($parfum['felhasznalo_nev']) ?> <span class="info-icon">?</span></strong> | 
                Létrehozva: <strong class="label-with-tooltip" data-tooltip="A kikeverés és mentés pontos időpontja."><?= htmlspecialchars($parfum['letrehozas_datuma']) ?> <span class="info-icon">?</span></strong>
            </p>
        </div>
        <div class="action-buttons">
            <a href="parfum_nezoke.php?id=<?= $id ?>&kedvenc_toggle=<?= $is_kedvenc ? 0 : 1 ?>" class="btn-action btn-fav label-with-tooltip" data-tooltip="<?= $is_kedvenc ? 'Kedvenc jelölés visszavonása' : 'Megjelölés kedvencként' ?>">
                <?= $is_kedvenc ? '❤️ Kedvenc' : '🤍 Kedvencnek jelöl' ?>
            </a>
            <button onclick="window.print()" class="btn-action btn-print label-with-tooltip" data-tooltip="Az adatlap közvetlen papír alapú nyomtatása.">
                🖨️ Nyomtatás <span class="info-icon">?</span>
            </button>
            <button onclick="window.print()" class="btn-action btn-pdf label-with-tooltip" data-tooltip="Az adatlap mentése PDF dokumentumként.">
                💾 Mentés PDF-ként <span class="info-icon">?</span>
            </button>
            <a href="parfumok.php" class="btn-action label-with-tooltip" data-tooltip="Visszatérés a parfümök listájához.">
                ↩️ Vissza <span class="info-icon">?</span>
            </a>
        </div>
    </div>

    <!-- KÉP ÉS ALAPPARAMÉTEREK -->
    <div class="top-info-grid">
        <div class="parfum-img-frame label-with-tooltip" data-tooltip="A parfüm fényképes dokumentációja vagy egyedi laboratóriumi színmintája.">
            <?php if (!empty($parfum['kep'])): ?>
                <img src="<?= htmlspecialchars($parfum['kep']) ?>" alt="Parfüm Kép">
            <?php else: ?>
                <div style="font-size: 50px;" class="anim-float">🧪</div>
            <?php endif; ?>
        </div>
        <div class="info-grid-details">
            <div class="info-item label-with-tooltip" data-tooltip="Az illatcsalád, amely meghatározza az illat fő karakterét és stílusát.">
                <label>Illatcsalád <span class="info-icon">?</span></label>
                <span><?= htmlspecialchars($parfum['csalad'] ?: 'Nincs megadva') ?></span>
            </div>
            <div class="info-item label-with-tooltip" data-tooltip="A tiszta illóolaj aránya a palackban (pl. EdP 18%).">
                <label>Koncentráció <span class="info-icon">?</span></label>
                <span><?= htmlspecialchars($parfum['koncentracio']) ?></span>
            </div>
            <div class="info-item label-with-tooltip" data-tooltip="A végleges laboratóriumi palackozási űrtartalom ml-ben.">
                <label>Kiszerelés <span class="info-icon">?</span></label>
                <span><?= htmlspecialchars($parfum['kiszereles']) ?> ml</span>
            </div>
            <div class="info-item label-with-tooltip" data-tooltip="Az üveg formatervezése és védő színe.">
                <label>Üveg Típusa & Színe <span class="info-icon">?</span></label>
                <span><?= htmlspecialchars($parfum['uveg_tipus']) ?> <span style="display:inline-block; width:12px; height:12px; background:<?= htmlspecialchars($parfum['uveg_szin']) ?>; border-radius:50%; vertical-align:middle; border:1px solid #000;" class="anim-pulse"></span></span>
            </div>
            <div class="info-item label-with-tooltip" data-tooltip="A porlasztási mechanizmus vagy adagoló típusa.">
                <label>Szórófej Típusa <span class="info-icon">?</span></label>
                <span><?= htmlspecialchars($parfum['szorofej_tipus']) ?></span>
            </div>
            <div class="info-item label-with-tooltip" data-tooltip="Az érési (macerációs) idő sötét, hűvös helyen a molekulák összeéréséért.">
                <label>Érési Idő (Maceráció) <span class="info-icon">?</span></label>
                <span><?= htmlspecialchars($parfum['eresi_ido']) ?></span>
            </div>
        </div>
    </div>

    <!-- CIRÁDAS ELVÁLASZTÓ -->
    <div class="ornament-divider"><span class="anim-pulse">⚗️</span> Szakmai és Laboratóriumi Paraméterek <span class="anim-pulse">⚗️</span></div>

    <div class="section-box">
        <h4><span class="anim-pulse">🧪</span> Komponensek és Teljes Palackozási Összetétel</h4>
        <div class="stat-grid" style="margin-bottom: 15px;">
            <div class="stat-item label-with-tooltip" data-tooltip="Az adatbázisból dinamikusan beolvasott alapanyag-árak alapján számított költség.">
                <label>Olaj Költség <span class="info-icon">?</span></label>
                <span style="color: #e67e22;"><?= number_format($totalCost, 0, ',', ' ') ?> Ft</span>
            </div>
            <div class="stat-item label-with-tooltip" data-tooltip="A választott koncentráció alapján a flakonba eső tiszta olajmennyiség.">
                <label>Illóolaj Térfogat <span class="info-icon">?</span></label>
                <span><?= number_format($totalOilMl, 1) ?> ml (<?= $koncPercent ?>%)</span>
            </div>
            <div class="stat-item label-with-tooltip" data-tooltip="A hordozó tiszta alkohol mennyisége a kiszerelésben.">
                <label>Alkohol / Bázis <span class="info-icon">?</span></label>
                <span><?= number_format($totalAlcoholMl, 1) ?> ml</span>
            </div>
            <div class="stat-item label-with-tooltip" data-tooltip="Desztillált víz és stabilizáló adalékanyagok mennyisége.">
                <label>Adalék / Deszt. Víz <span class="info-icon">?</span></label>
                <span><?= number_format($totalAdhesiveMl, 1) ?> ml (5%)</span>
            </div>
            <div class="stat-item label-with-tooltip" data-tooltip="A kiválasztott fő hígító közeg.">
                <label>Hígító / Alapanyag <span class="info-icon">?</span></label>
                <span><?= htmlspecialchars($parfum['higito']) ?></span>
            </div>
            <div class="stat-item label-with-tooltip" data-tooltip="Célcsoport és ajánlott viselési alkalom.">
                <label>Célcsoport / Alkalom <span class="info-icon">?</span></label>
                <span><?= htmlspecialchars($parfum['celcsoport']) ?> / <?= htmlspecialchars($parfum['alkalom']) ?></span>
            </div>
        </div>

        <div style="margin-top: 15px;">
            <strong style="color: #2c3e50; font-size: 14px; display: block; margin-bottom: 5px;" class="label-with-tooltip" data-tooltip="Az adatbázisból beolvasott ml-enkénti egységárakkal.">
                Illatkoncentrátum Összetevői (100%): <span class="info-icon">?</span>
            </strong>
            <ul style="margin: 0; padding-left: 20px; color: #34495e; font-size: 14px; line-height: 1.6;">
                <?php foreach($elemek_tomb as $nev => $szaz): 
                    $egyseg_ar = isset($alapanyag_arak[$nev]) ? $alapanyag_arak[$nev] : 50;
                    $komponens_ml = ($totalOilMl * $szaz) / 100;
                    $komponens_koltseg = $komponens_ml * $egyseg_ar;
                ?>
                    <li>
                        <strong><?= htmlspecialchars($nev) ?>:</strong> <?= $szaz ?>% (<?= number_format($komponens_ml, 1) ?> ml)
                        <span class="price-tag"><?= number_format($egyseg_ar, 0, ',', ' ') ?> Ft/ml &rarr; <?= number_format($komponens_koltseg, 0, ',', ' ') ?> Ft</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <!-- CIRÁDAS ELVÁLASZTÓ -->
    <div class="ornament-divider"><span class="anim-pulse">📊</span> Makró Összetétel & Vizuális Elemzések <span class="anim-pulse">📊</span></div>

    <div class="section-box" style="border-color: #3498db;">
        
        <div class="chart-container label-with-tooltip" data-tooltip="Vizuális sáv: mutatja a tiszta illóolaj, a hordozó alkohol és a stabilizáló adalékok megoszlását a palackban.">
            <strong style="display: block; margin-bottom: 5px; color: #2c3e50; font-size: 14px;">
                🧪 Teljes Palack Makró Összetétele (Illóolaj vs Alkohol vs Adalékok): <span class="info-icon">?</span>
            </strong>
            <div class="macro-bar-wrap">
                <div class="macro-olaj" style="width: <?= $koncPercent ?>%;">Olaj (<?= $koncPercent ?>%)</div>
                <div class="macro-alkohol" style="width: <?= 100 - $koncPercent - 5 ?>%;">Alkohol (<?= 100 - $koncPercent - 5 ?>%)</div>
                <div class="macro-adalek" style="width: 5%;">Adalék (5%)</div>
            </div>
        </div>

        <!-- PÓKDIAGRAM TÁGAS 500x380 VIEWBOX-SZAL ÉS BIZTONSÁGOS MARGÓVAL -->
        <?php
            $vFresh = min(100, round($freshSum * 4));
            $vSweet = min(100, round($sweetSum * 4));
            $vWoody = min(100, round($woodySum * 4));
            $vSpice = min(100, round($spiceSum * 4));
            $vIntense = min(100, round($totalP * 2));

            // Középpont és sugár a bőséges 500x380-as dobozban
            $cX = 250; $cY = 175; $maxR = 90;
            $p1 = ['x' => $cX, 'y' => $cY - ($maxR * ($vFresh / 100))];
            $p2 = ['x' => $cX + ($maxR * ($vSweet / 100) * 0.95), 'y' => $cY - ($maxR * ($vSweet / 100) * 0.31)];
            $p3 = ['x' => $cX + ($maxR * ($vWoody / 100) * 0.59), 'y' => $cY + ($maxR * ($vWoody / 100) * 0.81)];
            $p4 = ['x' => $cX - ($maxR * ($vSpice / 100) * 0.59), 'y' => $cY + ($maxR * ($vSpice / 100) * 0.81)];
            $p5 = ['x' => $cX - ($maxR * ($vIntense / 100) * 0.95), 'y' => $cY - ($maxR * ($vIntense / 100) * 0.31)];
            $pointsStr = "{$p1['x']},{$p1['y']} {$p2['x']},{$p2['y']} {$p3['x']},{$p3['y']} {$p4['x']},{$p4['y']} {$p5['x']},{$p5['y']}";
        ?>
        <div class="chart-container label-with-tooltip" style="margin-top: 15px;" data-tooltip="5-tengelyes illatradar tágas, jól szellőző keretben, amely kirajzolja a parfüm harmonikus karakterét.">
            <strong style="display: block; margin-bottom: 10px; color: #2c3e50; font-size: 14px;">🕸️ Dinamikus Illatradar / Pókdiagram: <span class="info-icon">?</span></strong>
            <div class="radar-chart-wrapper">
                <div class="radar-svg-container">
                    <svg width="100%" height="100%" viewBox="0 0 500 350">
                        <!-- Hálósok -->
                        <polygon points="250,75 335,135 303,233 197,233 165,135" fill="none" stroke="#cbd5e1" stroke-width="1.5"/>
                        <polygon points="250,105 295,138 277,194 223,194 205,138" fill="none" stroke="#e2e8f0" stroke-width="1"/>
                        <polygon points="250,135 255,140 252,155 248,155 245,140" fill="none" stroke="#f1f5f9" stroke-width="1"/>
                        
                        <!-- Tengelyek -->
                        <line x1="250" y1="155" x2="250" y2="75" stroke="#cbd5e1"/>
                        <line x1="250" y1="155" x2="335" y2="135" stroke="#cbd5e1"/>
                        <line x1="250" y1="155" x2="303" y2="233" stroke="#cbd5e1"/>
                        <line x1="250" y1="155" x2="197" y2="233" stroke="#cbd5e1"/>
                        <line x1="250" y1="155" x2="165" y2="135" stroke="#cbd5e1"/>

                        <!-- Kitöltés -->
                        <polygon points="<?= $pointsStr ?>" fill="rgba(26, 188, 156, 0.4)" stroke="#1abc9c" stroke-width="2.5"/>
                        
                        <!-- Feliratok bőséges, biztonságos margókkal -->
                        <text x="250" y="55" text-anchor="middle" font-size="13" font-weight="bold" fill="#2c3e50">🌿 Frissesség</text>
                        <text x="365" y="140" text-anchor="start" font-size="13" font-weight="bold" fill="#2c3e50">🍯 Édesség</text>
                        <text x="325" y="255" text-anchor="middle" font-size="13" font-weight="bold" fill="#2c3e50">🪵 Fásság</text>
                        <text x="175" y="255" text-anchor="middle" font-size="13" font-weight="bold" fill="#2c3e50">🌶️ Fűszeresség</text>
                        <text x="135" y="140" text-anchor="end" font-size="13" font-weight="bold" fill="#2c3e50">💥 Intenzitás</text>
                    </svg>
                </div>
                <div class="radar-legend">
                    <div>🌿 Frissesség: <?= $vFresh ?>%</div>
                    <div>🍯 Édesség: <?= $vSweet ?>%</div>
                    <div>🪵 Fásság: <?= $vWoody ?>%</div>
                    <div>🌶️ Fűszeresség: <?= $vSpice ?>%</div>
                    <div>💥 Intenzitás: <?= $vIntense ?>%</div>
                </div>
            </div>
        </div>

        <div class="chart-container label-with-tooltip" style="margin-top: 15px;" data-tooltip="Az illatpiramis fázisainak időtartama (fej, szív, alap jegyek lecsengése).">
            <strong style="display: block; margin-bottom: 5px; color: #2c3e50; font-size: 14px;">⏳ Illatpiramis Élettartam Idővonal (Timeline): <span class="info-icon">?</span></strong>
            <div class="timeline-bar-wrap">
                <div class="timeline-fej" style="width: 20%;">Fej (<?= htmlspecialchars($parfum['parolgasi_fej'] ?? 30) ?>p)</div>
                <div class="timeline-sziv" style="width: 40%;">Szív (<?= htmlspecialchars($parfum['parolgasi_sziv'] ?? 4) ?>ó)</div>
                <div class="timeline-alap" style="width: 40%;">Alap (<?= htmlspecialchars($parfum['parolgasi_alap'] ?? 12) ?>ó)</div>
            </div>
            <div style="margin-top: 10px; font-size: 13px; color: #34495e;">
                <strong>Illatpiramis jegyei:</strong> Fejjegy: <?= htmlspecialchars($parfum['fejjegy'] ?: '-') ?> | Szívjegy: <?= htmlspecialchars($parfum['szivjegy'] ?: '-') ?> | Alapjegy: <?= htmlspecialchars($parfum['alapjegy'] ?: '-') ?>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px;">
            <div class="chart-container label-with-tooltip" data-tooltip="Oszlopdiagram: Az egyes komponensek százalékos súlya a koncentrátumban.">
                <strong style="display: block; margin-bottom: 10px; color: #2c3e50; font-size: 13px;">📈 Koncentrátum Oszlopdiagram: <span class="info-icon">?</span></strong>
                <?php foreach($elemek_tomb as $nev => $szaz): ?>
                    <div class="chart-bar-wrap">
                        <div class="chart-label"><span><?= htmlspecialchars($nev) ?></span><span><?= $szaz ?>%</span></div>
                        <div class="chart-track"><div class="chart-fill" style="width: <?= $szaz ?>%;"></div></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="chart-container label-with-tooltip" data-tooltip="Jegy Megoszlási Gyűrű: A domináns jegycsoportok arányos megoszlása.">
                <strong style="display: block; margin-bottom: 10px; color: #2c3e50; font-size: 13px;">🍩 Jegy Megoszlási Gyűrű: <span class="info-icon">?</span></strong>
                <?php
                    $fP = $totalP > 0 ? round(($freshSum / $totalP) * 100) : 33;
                    $wP = $totalP > 0 ? round(($woodySum / $totalP) * 100) : 33;
                ?>
                <div class="donut-chart-box">
                    <div class="donut-circle" style="background: conic-gradient(#3498db 0% <?= $fP ?>%, #e67e22 <?= $fP ?>% <?= $fP + $wP ?>%, #9b59b6 <?= $fP + $wP ?>% 100%);">
                        <div class="donut-inner">100%</div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <?php if (!empty($parfum['allergének'])): ?>
        <div class="section-box label-with-tooltip" style="margin-top: 15px; border-color: #e74c3c;" data-tooltip="EU IFRA által szabályozott illatallergének, amelyekre érzékenység esetén figyelni kell.">
            <h4 style="color: #c0392b;"><span class="anim-pulse">⚠️</span> IFRA EU Allergén Összetevők <span class="info-icon" style="background:#e74c3c;">?</span></h4>
            <p style="margin: 0; font-size: 14px; color: #c0392b; font-weight: bold;"><?= htmlspecialchars($parfum['allergének']) ?></p>
        </div>
    <?php endif; ?>

    <?php if (!empty($parfum['megjegyzes'])): ?>
        <div class="section-box label-with-tooltip" style="margin-top: 15px;" data-tooltip="A parfümkeverés során rögzített egyedi laboratóriumi megjegyzések.">
            <h4>📝 Laboratóriumi Megjegyzés <span class="info-icon">?</span></h4>
            <p style="margin: 0; font-size: 14px; color: #34495e; line-height: 1.6;"><?= nl2br(htmlspecialchars($parfum['megjegyzes'])) ?></p>
        </div>
    <?php endif; ?>

    <div style="margin-top: 30px; text-align: center;" class="back-link">
        <a href="parfumok.php" class="btn-action label-with-tooltip" style="display: inline-block;" data-tooltip="Visszatérés a parfümök listájához.">↩️ Vissza a parfümök listájához <span class="info-icon">?</span></a>
    </div>

</div>

<?php require_once 'footer.php'; ?>