<?php
// d:\wamp\www\Illatlabor\beallitasok.php
require_once 'header.php';
?>

<style>
    .settings-container {
        max-width: 800px;
        margin: 30px auto;
        background: #fff;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        position: relative;
        overflow: hidden;
    }
    .settings-title {
        color: #2c3e50;
        border-bottom: 2px solid #1abc9c;
        padding-bottom: 10px;
        margin-top: 0;
        font-size: 26px;
    }
    .preset-box {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 25px;
        border: 1px solid #e9ecef;
    }
    .preset-box h4 { margin-top: 0; color: #16a085; margin-bottom: 10px; }
    .preset-buttons {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    .btn-preset {
        background: #34495e;
        color: white;
        border: none;
        padding: 8px 14px;
        border-radius: 4px;
        cursor: pointer;
        font-size: 13px;
        transition: background 0.2s;
    }
    .btn-preset:hover { background: #2c3e50; }
    .btn-reset { background: #c0392b; }
    .btn-reset:hover { background: #a93226; }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    .form-group {
        margin-bottom: 20px;
    }
    .form-group.full-width {
        grid-column: span 2;
    }
    label {
        display: block;
        margin-bottom: 6px;
        font-weight: bold;
        color: #34495e;
    }
    select, input[type="color"], input[type="range"] {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box;
    }
    input[type="range"] { padding: 0; cursor: pointer; }
    
    .button-group {
        display: flex;
        gap: 15px;
        margin-top: 25px;
    }
    .save-btn {
        background: #1abc9c;
        color: white;
        border: none;
        padding: 12px 25px;
        font-size: 16px;
        font-weight: bold;
        border-radius: 5px;
        cursor: pointer;
        flex: 1;
        text-align: center;
        text-decoration: none;
    }
    .save-btn:hover { background: #16a085; }
    
    .cancel-btn {
        background: #95a5a6;
        color: white;
        border: none;
        padding: 12px 25px;
        font-size: 16px;
        font-weight: bold;
        border-radius: 5px;
        cursor: pointer;
        flex: 1;
        text-align: center;
        text-decoration: none;
    }
    .cancel-btn:hover { background: #7f8c8d; }

    .notification {
        background: #e8f8f5;
        color: #117a65;
        padding: 12px;
        border-radius: 5px;
        margin-bottom: 20px;
        display: none;
        text-align: center;
        border: 1px solid #a3e4d7;
    }

    /* Háttér dekorációk */
    .decor-setting {
        position: absolute;
        user-select: none;
        pointer-events: none;
        opacity: 0.25;
        z-index: 0;
    }
    @keyframes spinSettings {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    @keyframes floatSettings {
        0% { transform: translateY(0px) scale(1); }
        50% { transform: translateY(-15px) scale(1.1); }
        100% { transform: translateY(0px) scale(1); }
    }
    .icon-spin-gear { top: 15px; right: 25px; font-size: 70px; animation: spinSettings 15s linear infinite; color: #1abc9c; }
    .icon-float-flask { bottom: 20px; left: 20px; font-size: 60px; animation: floatSettings 5s ease-in-out infinite; }
</style>

<div class="settings-container">
    <div class="decor-setting icon-spin-gear">⚙️</div>
    <div class="decor-setting icon-float-flask">🧪</div>

    <h2 class="settings-title" style="position: relative; z-index: 1;">⚙️ Labor Beállítások</h2>
    
    <div id="notif" class="notification" style="position: relative; z-index: 1;">A beállítások mentésre kerültek! Visszatérés a főmenübe...</div>

    <div class="preset-box" style="position: relative; z-index: 1;">
        <h4>✨ Gyors Előbeállítások (Témák)</h4>
        <div class="preset-buttons">
            <button class="btn-preset btn-reset" onclick="applyPreset('alap')">🔄 Alapbeállítás</button>
            <button class="btn-preset" onclick="applyPreset('lila')">🔮 Levendula Alkímia</button>
            <button class="btn-preset" onclick="applyPreset('sotet')">🌑 Éjjeli Sötét Labor</button>
            <button class="btn-preset" onclick="applyPreset('retro')">📜 Vintage Manufaktúra</button>
            <button class="btn-preset" onclick="applyPreset('neon')">⚡ Cyberpunk Labor</button>
            <button class="btn-preset" onclick="applyPreset('természet')">🌿 Botanikus Kert</button>
        </div>
    </div>

    <form id="settingsForm" onsubmit="handleSave(event)" style="position: relative; z-index: 1;">
        <div class="form-grid">
            <div class="form-group">
                <label>Betűtípus stílusa:</label>
                <select id="fontFamily" onchange="triggerLiveUpdate()">
                    <option value="Arial, sans-serif">Arial (Alapértelmezett)</option>
                    <option value="'Georgia', serif">Georgia (Elegáns talpas)</option>
                    <option value="'Courier New', monospace">Courier New (Technikai)</option>
                    <option value="'Verdana', sans-serif">Verdana (Tiszta)</option>
                    <option value="'Comic Sans MS', cursive">Comic Sans (Játékos)</option>
                </select>
            </div>

            <div class="form-group">
                <label>Betűnagyság:</label>
                <select id="fontSize" onchange="triggerLiveUpdate()">
                    <option value="14px">Normál (14px)</option>
                    <option value="16px">Nagyobb (16px)</option>
                    <option value="18px">Kifejezetten nagy (18px)</option>
                </select>
            </div>

            <div class="form-group">
                <label>Egérmutató illat-témája:</label>
                <select id="cursorStyle" onchange="triggerLiveUpdate()">
                    <option value="default">Alapértelmezett nyíl</option>
                    <option value="url('data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'32\' height=\'32\' viewBox=\'0 0 24 24\'><text y=\'20\' font-size=\'20\'>🧪</text></svg>'), auto">Kémcső (Labor)</option>
                    <option value="url('data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'32\' height=\'32\' viewBox=\'0 0 24 24\'><text y=\'20\' font-size=\'20\'>💨</text></svg>'), auto">Spray (Illatfelhő)</option>
                    <option value="url('data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'32\' height=\'32\' viewBox=\'0 0 24 24\'><text y=\'20\' font-size=\'20\'>🧴</text></svg>'), auto">Parfümös üveg</option>
                    <option value="url('data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'32\' height=\'32\' viewBox=\'0 0 24 24\'><text y=\'20\' font-size=\'20\'>🧼</text></svg>'), auto">Szappan</option>
                    <option value="url('data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'32\' height=\'32\' viewBox=\'0 0 24 24\'><text y=\'20\' font-size=\'20\'>⚖️</text></svg>'), auto">Mérleg (Adagoló)</option>
                    <option value="url('data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'32\' height=\'32\' viewBox=\'0 0 24 24\'><text y=\'20\' font-size=\'20\'>🧻</text></svg>'), auto">Papírzsebkendő (Tesztelő)</option>
                </select>
            </div>

            <div class="form-group">
                <label>Megjelenítési stílus:</label>
                <select id="displayStyle" onchange="triggerLiveUpdate()">
                    <option value="modern">Modern kártyás</option>
                    <option value="minimal">Minimalista</option>
                    <option value="compact">Kompakt / Sűrű</option>
                </select>
            </div>

            <div class="form-group">
                <label>Háttérszín:</label>
                <input type="color" id="bgColor" value="#f9f9f9" oninput="triggerLiveUpdate()">
            </div>

            <div class="form-group">
                <label>Hangerő (Effektek): <span id="volVal">50</span>%</label>
                <input type="range" id="volumeRange" min="0" max="100" value="50" oninput="updateVolume(this.value)">
            </div>

            <div class="form-group full-width">
                <label>Fényerő / Kontraszt: <span id="brightVal">100</span>%</label>
                <input type="range" id="brightnessRange" min="50" max="150" value="100" oninput="triggerLiveUpdate()">
            </div>
        </div>

        <div class="button-group">
            <button type="submit" class="save-btn">💾 Beállítások mentése</button>
            <a href="index.php" class="cancel-btn">↩️ Mégse</a>
        </div>
    </form>
</div>

<script>
    const presets = {
        alap: { font: 'Arial, sans-serif', size: '14px', cursor: 'default', style: 'modern', bg: '#f9f9f9', vol: 50, bright: 100 },
        lila: { font: "'Georgia', serif", size: '16px', cursor: "url('data:image/svg+xml;utf8,<svg xmlns=\\'http://www.w3.org/2000/svg\\' width=\\'32\\' height=\\'32\\' viewBox=\\'0 0 24 24\\'><text y=\\'20\\' font-size=\\'20\\'>🧴</text></svg>'), auto", style: 'modern', bg: '#f4ecf7', vol: 70, bright: 105 },
        sotet: { font: "'Courier New', monospace", size: '15px', cursor: "url('data:image/svg+xml;utf8,<svg xmlns=\\'http://www.w3.org/2000/svg\\' width=\\'32\\' height=\\'32\\' viewBox=\\'0 0 24 24\\'><text y=\\'20\\' font-size=\\'20\\'>🧪</text></svg>'), auto", style: 'compact', bg: '#1a1a1a', vol: 30, bright: 85 },
        retro: { font: "'Georgia', serif", size: '16px', cursor: "url('data:image/svg+xml;utf8,<svg xmlns=\\'http://www.w3.org/2000/svg\\' width=\\'32\\' height=\\'32\\' viewBox=\\'0 0 24 24\\'><text y=\\'20\\' font-size=\\'20\\'>⚖️</text></svg>'), auto", style: 'minimal', bg: '#fdfbf7', vol: 40, bright: 95 },
        neon: { font: "'Courier New', monospace", size: '16px', cursor: "url('data:image/svg+xml;utf8,<svg xmlns=\\'http://www.w3.org/2000/svg\\' width=\\'32\\' height=\\'32\\' viewBox=\\'0 0 24 24\\'><text y=\\'20\\' font-size=\\'20\\'>💨</text></svg>'), auto", style: 'modern', bg: '#0d1117', vol: 90, bright: 120 },
        természet: { font: "'Verdana', sans-serif", size: '14px', cursor: "url('data:image/svg+xml;utf8,<svg xmlns=\\'http://www.w3.org/2000/svg\\' width=\\'32\\' height=\\'32\\' viewBox=\\'0 0 24 24\\'><text y=\\'20\\' font-size=\\'20\\'>🧼</text></svg>'), auto", style: 'modern', bg: '#e8f8f5', vol: 60, bright: 100 }
    };

    function playChimeSound(volumePercent) {
        if (volumePercent <= 0) return;
        try {
            const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            const now = audioCtx.currentTime;
            const notes = [523.25, 659.25, 783.99, 1046.50];
            notes.forEach((freq, index) => {
                const osc = audioCtx.createOscillator();
                const gainNode = audioCtx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, now + index * 0.08);
                const masterVol = (volumePercent / 100) * 0.15;
                gainNode.gain.setValueAtTime(0, now + index * 0.08);
                gainNode.gain.linearRampToValueAtTime(masterVol, now + index * 0.08 + 0.02);
                gainNode.gain.exponentialRampToValueAtTime(0.0001, now + index * 0.08 + 0.3);
                osc.connect(gainNode);
                gainNode.connect(audioCtx.destination);
                osc.start(now + index * 0.08);
                osc.stop(now + index * 0.08 + 0.35);
            });
        } catch (e) {}
    }

    function updateVolume(val) {
        document.getElementById('volVal').innerText = val;
        playChimeSound(val);
        triggerLiveUpdate();
    }

    function triggerLiveUpdate() {
        const settings = {
            font: document.getElementById('fontFamily').value,
            size: document.getElementById('fontSize').value,
            cursor: document.getElementById('cursorStyle').value,
            style: document.getElementById('displayStyle').value,
            bg: document.getElementById('bgColor').value,
            vol: document.getElementById('volumeRange').value,
            bright: document.getElementById('brightnessRange').value
        };
        document.getElementById('brightVal').innerText = settings.bright;
        localStorage.setItem('illatlabor_settings', JSON.stringify(settings));
        applyToPage(settings);
    }

    function handleSave(event) {
        event.preventDefault();
        triggerLiveUpdate();
        const n = document.getElementById('notif');
        n.style.display = 'block';
        setTimeout(() => {
            window.location.href = 'index.php';
        }, 1200);
    }

    function applyPreset(presetName) {
        const p = presets[presetName];
        document.getElementById('fontFamily').value = p.font;
        document.getElementById('fontSize').value = p.size;
        document.getElementById('cursorStyle').value = p.cursor;
        document.getElementById('displayStyle').value = p.style;
        document.getElementById('bgColor').value = p.bg;
        document.getElementById('volumeRange').value = p.vol;
        document.getElementById('volVal').innerText = p.vol;
        document.getElementById('brightnessRange').value = p.bright;
        document.getElementById('brightVal').innerText = p.bright;

        playChimeSound(p.vol);
        triggerLiveUpdate();
    }

    function applyToPage(s) {
        document.body.style.fontFamily = s.font;
        document.body.style.fontSize = s.size;
        document.body.style.cursor = s.cursor;
        document.body.style.backgroundColor = s.bg;
        document.body.style.filter = `brightness(${s.bright}%)`;
    }

    window.addEventListener('DOMContentLoaded', () => {
        const saved = localStorage.getItem('illatlabor_settings');
        if (saved) {
            const s = JSON.parse(saved);
            document.getElementById('fontFamily').value = s.font;
            document.getElementById('fontSize').value = s.size;
            document.getElementById('cursorStyle').value = s.cursor;
            document.getElementById('displayStyle').value = s.style;
            document.getElementById('bgColor').value = s.bg;
            document.getElementById('volumeRange').value = s.vol;
            document.getElementById('volVal').innerText = s.vol;
            document.getElementById('brightnessRange').value = s.bright;
            document.getElementById('brightVal').innerText = s.bright;
            applyToPage(s);
        }
    });
</script>

<?php 
require_once 'footer.php'; 
?>