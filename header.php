<?php
// d:\wamp\www\Illatlabor\header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ha nincs bejelentkezve, irány a login
if (!isset($_SESSION['user_id']) && basename($_SERVER['PHP_SELF']) !== 'login.php') {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <title>Illatlabor</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #f9f9f9; color: #333; }
        
        /* LÁTVÁNYOS DÍSZÍTÉSŰ ÉS ELEGÁNS NAVIGÁCIÓS SÁV */
        nav { 
            background: linear-gradient(135deg, #1e272e, #2c3e50); 
            color: white; 
            padding: 14px 25px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.25); 
            border-bottom: 3px solid #1abc9c;
        }
        
        .nav-links { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }
        
        /* MENÜPONTOK ALAP KIALAKÍTÁSA (SOKSZÍNŰ & EGYEDI) */
        nav a { 
            color: #ffffff; 
            text-decoration: none; 
            padding: 8px 14px; 
            border-radius: 6px; 
            font-size: 13px; 
            font-weight: bold; 
            display: inline-flex; 
            align-items: center; 
            gap: 7px; 
            transition: all 0.3s ease; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.15);
        }

        /* EGYEDI SOKSZÍNŰ ALAPSZÍNEK A MENÜPONTOKNAK */
        .nav-home      { background: #e74c3c; } /* Pirosas */
        .nav-parfumok  { background: #e67e22; } /* Narancs */
        .nav-uj        { background: #f1c40f; color: #2c3e50 !important; } /* Sárga */
        .nav-alapanyag { background: #27ae60; } /* Zöld */
        .nav-profil    { background: #9b59b6; } /* Lila */
        .nav-beall     { background: #34495e; } /* Sötétszürke / Kék */
        .nav-nevjegy   { background: #16a085; } /* Türkiz */
        .nav-admin     { background: #d35400 !important; border: 2px dashed #f39c12; } /* Admin kiemelt */

        /* EGÉR RÁVITTEL (HOVER) HATÁSOK */
        nav a:hover { 
            transform: translateY(-3px) scale(1.05); 
            filter: brightness(1.2); 
            box-shadow: 0 6px 15px rgba(0,0,0,0.3); 
        }

        /* MOZGÓ ÉS FORGÓ PIKTOGRAM ANIMÁCIÓK */
        @keyframes spinSlow { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        @keyframes pulseIcon { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.25); } }
        @keyframes floatIcon { 0% { transform: translateY(0px); } 50% { transform: translateY(-4px); } 100% { transform: translateY(0px); } }
        @keyframes swayIcon { 0%, 100% { transform: rotate(0deg); } 25% { transform: rotate(-15deg); } 75% { transform: rotate(15deg); } }

        .anim-spin   { display: inline-block; animation: spinSlow 7s linear infinite; }
        .anim-pulse  { display: inline-block; animation: pulseIcon 1.8s infinite ease-in-out; }
        .anim-float  { display: inline-block; animation: floatIcon 2.2s infinite ease-in-out; }
        .anim-sway   { display: inline-block; animation: swayIcon 2s infinite ease-in-out; }

        .user-info { font-size: 13px; color: #bdc3c7; display: flex; gap: 12px; align-items: center; background: rgba(0,0,0,0.2); padding: 6px 12px; border-radius: 6px; }
        .logout-btn { background: #c0392b !important; color: white !important; }
        .logout-btn:hover { background: #a93226 !important; }
        .container { max-width: 1100px; margin: 30px auto; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
    </style>
    <script>
        // Automatikus beállítás betöltés minden lapon
        window.addEventListener('DOMContentLoaded', () => {
            const saved = localStorage.getItem('illatlabor_settings');
            if (saved) {
                const s = JSON.parse(saved);
                document.body.style.fontFamily = s.font;
                document.body.style.fontSize = s.size;
                document.body.style.cursor = s.cursor;
                document.body.style.backgroundColor = s.bg;
                document.body.style.filter = `brightness(${s.bright}%)`;
            }
        });
    </script>
</head>
<body>
<?php if (isset($_SESSION['user_id'])): ?>
    <nav>
        <div class="nav-links">
            <strong style="color: #1abc9c; margin-right: 5px; font-size: 16px; display: inline-flex; align-items: center; gap: 5px;">
                <span class="anim-spin">🧪</span> Illatlabor
            </strong>
            
            <a href="index.php" class="nav-home">
                <span class="anim-float">🏠</span> Főoldal
            </a>
            
            <a href="parfumok.php" class="nav-parfumok">
                <span class="anim-pulse">🍾</span> Parfümök kezelése
            </a>
            
            <a href="parfum_szerkeszto.php" class="nav-uj">
                <span class="anim-spin">⚗️</span> Új parfüm kikeverése
            </a>
            
            <a href="alapanyagok.php" class="nav-alapanyag">
                <span class="anim-sway">🌿</span> Alapanyagok kezelése
            </a>
            
            <a href="profil.php" class="nav-profil">
                <span class="anim-pulse">👤</span> Saját profilom
            </a>
            
            <a href="beallitasok.php" class="nav-beall">
                <span class="anim-spin">⚙️</span> Beállítások
            </a>
            
            <a href="nevjegy.php" class="nav-nevjegy">
                <span class="anim-float">📜</span> Névjegy
            </a>

            <?php 
            $szerep = isset($_SESSION['user_szerepkor']) ? $_SESSION['user_szerepkor'] : '';
            if ($szerep === 'admin'): 
            ?>
                <a href="felhasznalok.php" class="nav-admin">
                    <span class="anim-pulse">👑</span> Felhasználók kezelése
                </a>
            <?php endif; ?>
        </div>
        
        <div class="user-info">
            <span>👤 <?= htmlspecialchars($_SESSION['user_nev'] ?? 'Felhasználó') ?> (<?= ucfirst($szerep ?: 'user') ?>)</span>
            <a href="logout.php" class="logout-btn">Kilépés</a>
        </div>
    </nav>
<?php endif; ?>
    <div class="container">