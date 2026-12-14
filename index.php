<?php
// d:\wamp\www\Illatlabor\index.php
require_once 'header.php';
?>

<style>
    .home-container {
        max-width: 900px;
        margin: 40px auto;
        background: #ffffff;
        padding: 40px 30px;
        border-radius: 16px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.08);
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    /* KÜLÖNLEGES FORGÓ ÉS MOZGÓ ILLATLABOR FŐCÍM */
    @keyframes titleSpinAndMove {
        0% { transform: scale(0.9) rotate(0deg) translateY(0); color: #1abc9c; }
        25% { transform: scale(1.05) rotate(-3deg) translateY(-8px); color: #16a085; }
        50% { transform: scale(1.1) rotate(0deg) translateY(0); color: #e67e22; }
        75% { transform: scale(1.05) rotate(3deg) translateY(8px); color: #d35400; }
        100% { transform: scale(0.9) rotate(0deg) translateY(0); color: #1abc9c; }
    }

    .main-title {
        font-size: 52px;
        font-weight: 900;
        letter-spacing: 3px;
        margin-bottom: 20px;
        display: inline-block;
        animation: titleSpinAndMove 6s infinite ease-in-out;
        text-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }

    .welcome-subtitle {
        font-size: 22px;
        color: #2c3e50;
        font-weight: bold;
        margin-bottom: 15px;
    }

    .exam-description {
        font-size: 16px;
        color: #555;
        line-height: 1.6;
        max-width: 700px;
        margin: 0 auto 35px auto;
        background: #f8f9fa;
        padding: 20px;
        border-radius: 10px;
        border-left: 5px solid #1abc9c;
    }

    /* ÚSZÓ, FORGÓ PIKTOGRAM HÁTTÉRELEMEK ÉS IKONOK */
    @keyframes floatIcon1 { 0%, 100% { transform: translateY(0px) rotate(0deg); } 50% { transform: translateY(-15px) rotate(15deg); } }
    @keyframes floatIcon2 { 0%, 100% { transform: translateY(0px) rotate(0deg); } 50% { transform: translateY(15px) rotate(-15deg); } }
    @keyframes spinSlow { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
    @keyframes pulseScale { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.25); } }

    .floating-icons-banner {
        display: flex;
        justify-content: center;
        gap: 25px;
        font-size: 38px;
        margin: 25px 0 40px 0;
        flex-wrap: wrap;
    }

    .icon-lombik { animation: floatIcon1 3s infinite ease-in-out; display: inline-block; }
    .icon-kemcso { animation: floatIcon2 2.5s infinite ease-in-out; display: inline-block; }
    .icon-merleg  { animation: pulseScale 2s infinite ease-in-out; display: inline-block; }
    .icon-citrom  { animation: spinSlow 8s linear infinite; display: inline-block; }
    .icon-virag   { animation: floatIcon1 3.5s infinite ease-in-out; display: inline-block; color: #e74c3c; }
    .icon-csepp   { animation: floatIcon2 2.2s infinite ease-in-out; display: inline-block; }
    .icon-parfüm  { animation: pulseScale 2.5s infinite ease-in-out; display: inline-block; }

    .action-buttons {
        display: flex;
        justify-content: center;
        gap: 15px;
        margin-top: 30px;
        flex-wrap: wrap;
    }

    .btn-lab {
        background: #1abc9c;
        color: white;
        padding: 14px 28px;
        font-size: 16px;
        font-weight: bold;
        text-decoration: none;
        border-radius: 8px;
        transition: background 0.2s, transform 0.2s;
        box-shadow: 0 4px 15px rgba(26, 188, 156, 0.3);
    }

    .btn-lab:hover {
        background: #16a085;
        transform: translateY(-2px);
    }

    .btn-lab-sec {
        background: #34495e;
        color: white;
        padding: 14px 28px;
        font-size: 16px;
        font-weight: bold;
        text-decoration: none;
        border-radius: 8px;
        transition: background 0.2s, transform 0.2s;
        box-shadow: 0 4px 15px rgba(52, 73, 94, 0.3);
    }

    .btn-lab-sec:hover {
        background: #2c3e50;
        transform: translateY(-2px);
    }
</style>

<div class="home-container">
    
    <!-- FORGÓ ÉS MOZGÓ NAGY CÍM -->
    <div>
        <h1 class="main-title">ILLATLABOR</h1>
    </div>

    <!-- KEDVES ÜDVÖZLÉS -->
    <div class="welcome-subtitle">
        ✨ Merülj el az illatok varázslatos világában! ✨
    </div>

    <!-- RENGETEG MOZGÓ PIKTOGRAM -->
    <div class="floating-icons-banner">
        <span class="icon-lombik" title="Lombik">🧪</span>
        <span class="icon-kemcso" title="Kémcső">🧬</span>
        <span class="icon-merleg" title="Labor mérleg">⚖️</span>
        <span class="icon-citrom" title="Citrusok">🍋</span>
        <span class="icon-virag" title="Virágos esszenciák">🌹</span>
        <span class="icon-csepp" title="Illóolaj csepp">💧</span>
        <span class="icon-parfüm" title="Parfüm">🍾</span>
        <span class="icon-lombik" title="Főzet">🫗</span>
        <span class="icon-virag" title="Levendula">🪻</span>
    </div>

    <!-- VIZSGAREMEK CÉLJA -->
    <div class="exam-description">
        <h3 style="margin-top: 0; color: #16a085; font-size: 18px;">🎯 A Vizsgaremek Küldetése</h3>
        <p style="margin-bottom: 0;">
            Ennek a vizsgaremeknek az a csodálatos célja, hogy egyesítse a precíz laboratóriumi mérések tudományát a parfümkészítés művészetével. 
            Segítségével egy helyen tervezhetők meg az egyedi illatkompozíciók, pontosan kiszámíthatók az arányok, az egységárak, 
            valamint vizuálisan is életre kelnek a pókdiagramok, az illatpiramisok és a makró összetételek. 

            Legyen ez a labor az illatok megismerésének, alkotásának és örömének a színtere!
        </p>
    </div>

    <!-- GYORSGOMBOK A TOVÁBBLÉPÉSHEZ -->
    <div class="action-buttons">
        <a href="parfum_szerkeszto.php" class="btn-lab">🧪 Új Parfüm Kikeverése</a>
        <a href="parfumok.php" class="btn-lab-sec">🍾 Parfümök Listája</a>
        <a href="alapanyagok.php" class="btn-lab-sec">🌿 Alapanyagok Kezelése</a>
    </div>

</div>

<?php require_once 'footer.php'; ?>