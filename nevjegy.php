<?php
// d:\wamp\www\Illatlabor\nevjegy.php
require_once 'header.php';
?>

<style>
    /* Névjegy oldal egyedi stílusai */
    .nevjegy-container {
        text-align: center;
        padding: 40px 20px;
        background: linear-gradient(135deg, #fdfbf7 0%, #f4ecf7 100%);
        border-radius: 12px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.06);
        position: relative;
        overflow: hidden;
    }

    .nevjegy-title {
        font-family: 'Georgia', serif;
        font-size: 42px;
        color: #2c3e50;
        margin-bottom: 10px;
        letter-spacing: 1px;
    }

    .nevjegy-subtitle {
        font-size: 18px;
        color: #7f8c8d;
        margin-bottom: 35px;
        text-transform: uppercase;
        letter-spacing: 2px;
    }

    .info-card {
        background: white;
        max-width: 650px;
        margin: 0 auto 30px auto;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        border-left: 5px solid #1abc9c;
        text-align: left;
    }

    .info-card h3 {
        color: #16a085;
        margin-top: 0;
        font-size: 22px;
        border-bottom: 1px solid #eee;
        padding-bottom: 10px;
    }

    .info-card p {
        font-size: 17px;
        color: #34495e;
        line-height: 1.6;
        margin: 10px 0;
    }

    .team-list {
        list-style: none;
        padding: 0;
        margin: 15px 0 0 0;
    }

    .team-list li {
        font-size: 18px;
        font-weight: bold;
        color: #2c3e50;
        padding: 10px 0;
        border-bottom: 1px dashed #ecf0f1;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .team-list li span {
        color: #e67e22;
        font-weight: normal;
        font-size: 15px;
    }

    /* Csillogó és forgó díszítések */
    .decor-icon {
        position: absolute;
        font-size: 65px;
        opacity: 0.85;
        user-select: none;
        pointer-events: none;
    }

    /* Forgó animáció */
    @keyframes spinSlow {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    /* Csillogó / lebegő animáció */
    @keyframes floatPulse {
        0% { transform: translateY(0px) scale(1); filter: drop-shadow(0 0 5px rgba(26,188,156,0.4)); }
        50% { transform: translateY(-12px) scale(1.08); filter: drop-shadow(0 0 15px rgba(241,196,15,0.8)); }
        100% { transform: translateY(0px) scale(1); filter: drop-shadow(0 0 5px rgba(26,188,156,0.4)); }
    }

    .icon-spin-1 { top: 20px; left: 30px; animation: spinSlow 12s linear infinite; }
    .icon-float-1 { top: 30px; right: 40px; animation: floatPulse 4s ease-in-out infinite; }
    .icon-spin-2 { bottom: 30px; left: 50px; animation: spinSlow 15s linear infinite reverse; }
    .icon-float-2 { bottom: 20px; right: 50px; animation: floatPulse 5s ease-in-out infinite 1s; }
</style>

<div class="nevjegy-container">
    <!-- Forgó és csillogó díszítések -->
    <div class="decor-icon icon-spin-1">🧪</div>
    <div class="decor-icon icon-float-1">✨</div>
    <div class="decor-icon icon-spin-2">🧴</div>
    <div class="decor-icon icon-float-2">💨</div>

    <h1 class="nevjegy-title">Illatlabor</h1>
    <div class="nevjegy-subtitle">Szoftverfejlesztő és tesztelő vizsgaremek</div>

    <div class="info-card">
        <h3>👥 Programírók, feltöltők és tesztelők</h3>
        <ul class="team-list">
            <li>💎 Cseh József <span>- Lead Fejlesztő & Architekt</span></li>
            <li>💎 Cseh - Molnár Adrienn <span>- UI/UX & Tesztelés szakértő</span></li>
        </ul>
    </div>

    <div class="info-card" style="border-left-color: #3498db;">
        <h3>📌 Projekt Részletei</h3>
        <p><strong>A program neve:</strong> Illatlabor</p>
        <p><strong>Készült:</strong> Szoftverfejlesztő és tesztelő vizsgához</p>
        <p><strong>Funkció:</strong> Vizsgaremek (Komplex webes parfümkeverő és laboratóriumi nyilvántartó rendszer)</p>
    </div>
</div>

<?php 
require_once 'footer.php'; 
?>