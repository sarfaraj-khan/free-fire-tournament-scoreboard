<?php
/*
 * Free Fire Tournament - Registered Teams / Secure Slot Status (team.php)
 * Developed by Sarfaraj Khan (Balasore Esports), built with help from Gemini
 * https://github.com/sarfaraj-khan
 *
 * Shows PAID registered teams from the team_regs table.
 * Export buttons download an Instagram-ready PNG:
 *   - Post  : 1080 x 1350 (4:5)
 *   - Story : 1080 x 1920 (9:16)
 * OBS overlay ke liye URL me ?obs=1 lagao, export buttons hide ho jayenge.
 */

// Database details: environment variables, ya neeche apni values likho
$host   = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'your_db_name';
$user   = getenv('DB_USER') ?: 'your_db_user';
$pass   = getenv('DB_PASS') ?: 'your_db_password';

// Header logos ke liye same-origin proxy: Google Photos link canvas export me
// CORS ki wajah se block hota hai, isliye team.php?img=main / ?img=ff se serve karo
$header_logos = [
    'main' => 'https://lh3.googleusercontent.com/pw/AP1GczNRJfT-X-HDnfCyKc03vAyHyWeZNhDT4HhOqk4WAjkYYdI1zqjJvHU41hB9KRNFffE_w7f_Y1K9BPyNOu6NpPoRjQ22fQ2iBF4q02fQxzCVm0HUp8VBCp-uBYU3ESLBtlv2oz-7LDkAh842oH9ZUNA=w720-h720-s-no-gm?authuser=0',
    'ff'   => 'https://lh3.googleusercontent.com/pw/AP1GczMU1bQCZ6DNsIvYvBPpNgH6Q7mF4e2GXR5_eOtCKMZBz06XFWiBWwovs2PCrMJ8CwVmVDmg1VpyvNK5Tx7xWipI3kY4EtjlUfKiJC4zA-jMHvXAcPRLEghPCDrRDhbJRmckZm84VkKZ__c2pKlC3FVF=w1081-h1081-s-no-gm',
];
if (isset($_GET['img']) && isset($header_logos[$_GET['img']])) {
    $ctx = stream_context_create(['http' => ['timeout' => 10, 'header' => "User-Agent: Mozilla/5.0\r\n"]]);
    $data = @file_get_contents($header_logos[$_GET['img']], false, $ctx);
    if ($data !== false && strlen($data) > 100) {
        header('Content-Type: image/png');
        header('Cache-Control: public, max-age=86400');
        echo $data;
        exit;
    }
    header('Location: ' . $header_logos[$_GET['img']]);
    exit;
}

$teams = [];
$db_error = false;
try {
    if ($user === 'your_db_user' || $dbname === 'your_db_name') {
        throw new Exception('Database not configured');
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli($host, $user, $pass, $dbname);
    $conn->set_charset('utf8mb4');
    $result = $conn->query("SELECT team_name, image_path FROM team_regs WHERE status = 'PAID' ORDER BY id ASC");
    while ($row = $result->fetch_assoc()) {
        $name = trim((string)($row['team_name'] ?? ''));
        if ($name === '') continue;
        $img = trim((string)($row['image_path'] ?? ''));
        // Sirf rn4/ folder ki file, path traversal block
        $logo = ($img !== '' && $img !== 'N/A') ? 'rn4/' . basename($img) : '';
        $teams[] = ['name' => $name, 'logo' => $logo, 'status' => 'PAID'];
    }
    $conn->close();
} catch (Throwable $e) {
    // Page crash nahi hoga, khali slot grid ke saath message dikhega
    $db_error = true;
}

$total_slots = 12;
$filled = min(count($teams), $total_slots);
$slots_left = $total_slots - $filled;
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$hide_export = isset($_GET['obs']);
$templates = ['classic','neon-blue','royal-purple','emerald','inferno-red','gold-black'];
$template = (isset($_GET['template']) && in_array($_GET['template'], $templates, true)) ? $_GET['template'] : 'classic';
?>
<!DOCTYPE html>
<html lang="en" data-template="<?= h($template) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="author" content="Sarfaraj Khan - Balasore Esports">
<title>Secure Slot - Registered Teams | Balasore Esports</title>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,700;0,900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    :root, html[data-template="classic"] { --accent:#00d2ff; --accent2:#ff8c00; --accent-soft:#80e5ff; --bg:#040914; --card1:rgba(10,20,35,.8); --card2:rgba(5,10,15,.95); }
    html[data-template="neon-blue"] { --accent:#2979ff; --accent2:#00e5ff; --accent-soft:#82b1ff; --bg:#02061a; --card1:rgba(8,18,48,.85); --card2:rgba(3,6,24,.96); }
    html[data-template="royal-purple"] { --accent:#b388ff; --accent2:#ff4081; --accent-soft:#d1c4e9; --bg:#12041f; --card1:rgba(34,10,54,.85); --card2:rgba(16,4,30,.96); }
    html[data-template="emerald"] { --accent:#00e676; --accent2:#ffd600; --accent-soft:#a7ffeb; --bg:#02140c; --card1:rgba(6,36,24,.85); --card2:rgba(2,18,12,.96); }
    html[data-template="inferno-red"] { --accent:#ff5252; --accent2:#ff9100; --accent-soft:#ffccbc; --bg:#1a0303; --card1:rgba(48,10,8,.85); --card2:rgba(24,4,3,.96); }
    html[data-template="gold-black"] { --accent:#ffd700; --accent2:#ff8f00; --accent-soft:#ffecb3; --bg:#0d0a02; --card1:rgba(40,32,6,.88); --card2:rgba(18,14,2,.97); }
    .template-bar { position: fixed; left: 18px; bottom: 18px; z-index: 50; display: flex; align-items: center; gap: 8px; background: rgba(5,10,18,.85); border: 1px solid var(--accent); border-radius: 30px; padding: 8px 14px; backdrop-filter: blur(10px); }
    .template-bar label { font-weight: 900; font-size: .85rem; letter-spacing: 1px; color: var(--accent-soft); }
    .template-bar select { background: #0a1423; color: #fff; border: 1px solid var(--accent); border-radius: 20px; padding: 7px 10px; font-family: 'Montserrat', sans-serif; font-weight: 800; cursor: pointer; }

    body { min-height: 100vh; color: #fff; font-family: 'Montserrat', sans-serif; position: relative; background-color: var(--bg); display: flex; flex-direction: column; overflow-x: hidden; }
    body::before { content: ''; position: fixed; inset: 0; background: url('https://images.unsplash.com/photo-1542751371-adc38448a05e?q=80&w=1920&auto=format&fit=crop') no-repeat center center; background-size: cover; filter: blur(15px) brightness(0.15); z-index: -2; }
    body::after { content: ''; position: fixed; inset: 0; background: radial-gradient(circle, rgba(0,0,0,0) 40%, rgba(0,0,0,0.85) 100%); z-index: -1; }
    .header-container { flex-shrink: 0; display: flex; justify-content: center; align-items: center; padding: 15px 50px; position: relative; border-bottom: 2px solid var(--accent); background: linear-gradient(180deg, rgba(4,9,20,.95), rgba(0,0,0,0)); box-shadow: 0 10px 30px rgba(0,0,0,.7); width: 100%; }
    .center-group { display: flex; align-items: center; gap: 30px; }
    .logo-main { height: 160px; width: auto; object-fit: contain; filter: drop-shadow(0 0 15px rgba(0,210,255,.6)); }
    .vertical-divider { width: 5px; height: 130px; background: linear-gradient(to bottom, var(--accent), var(--accent2)); border-radius: 5px; box-shadow: 0 0 20px rgba(0,210,255,.6); }
    .title { font-size: 4.5rem; font-weight: 900; text-transform: uppercase; letter-spacing: 4px; line-height: .95; background: linear-gradient(180deg, #fff, var(--accent-soft)); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; filter: drop-shadow(0 4px 15px rgba(0,0,0,.9)); }
    .logo-ff { position: absolute; right: 60px; top: 50%; transform: translateY(-50%); height: 140px; object-fit: contain; filter: drop-shadow(0 0 15px rgba(255,255,255,.5)); }
    .slot-status { text-align: center; padding: 14px 10px 4px; font-weight: 800; letter-spacing: 2px; font-size: 1.25rem; color: var(--accent-soft); text-transform: uppercase; }
    .slot-status .left { color: var(--accent2); }
    .main-content { flex: 1; display: flex; justify-content: center; align-items: center; width: 100%; padding: 18px 0 26px; }
    .teams-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; width: 90%; max-width: 1550px; }
    .team-card { background: linear-gradient(135deg, var(--card1), var(--card2)); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid var(--accent); border-top: 1px solid rgba(255,255,255,.2); border-radius: 12px; padding: 18px 10px; display: flex; flex-direction: column; align-items: center; justify-content: center; box-shadow: 0 10px 25px rgba(0,0,0,.8); transition: transform .3s ease, border-color .3s ease; position: relative; min-height: 190px; }
    .team-card:hover { transform: translateY(-5px); border-color: var(--accent); }
    .team-card.empty { opacity: .45; border-style: dashed; }
    .slot-no { position: absolute; top: 8px; left: 12px; font-size: .8rem; font-weight: 800; color: var(--accent); letter-spacing: 1px; }
    .paid-badge { position: absolute; top: 8px; right: 10px; background: #00c853; color: #04150a; font-size: .68rem; font-weight: 900; padding: 3px 8px; border-radius: 20px; letter-spacing: 1px; }
    .team-logo { width: 95px; height: 95px; object-fit: cover; border-radius: 50%; border: 2px solid var(--accent); padding: 3px; background: #000; box-shadow: 0 0 15px rgba(0,210,255,.4); margin-bottom: 12px; }
    .team-name { font-size: 1.15rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px; text-align: center; color: #fff; width: 100%; overflow-wrap: anywhere; }
    .empty .team-name { color: #9db8c8; }
    .footer { flex-shrink: 0; width: 100%; padding: 22px 10px; background: linear-gradient(0deg, rgba(4,9,20,1), rgba(4,9,20,.8) 70%, rgba(0,0,0,0)); border-top: 2px solid var(--accent2); text-align: center; }
    .socials { display: flex; justify-content: center; gap: 80px; flex-wrap: wrap; }
    .socials span { font-size: 1.3rem; font-weight: 700; color: #e0f7fa; letter-spacing: 1.5px; display: flex; align-items: center; gap: 15px; }
    .socials i { font-size: 1.8rem; }
    .fa-instagram { color: #E1306C; } .fa-facebook-f { color: #1877F2; } .fa-youtube { color: #FF0000; }
    .export-bar { position: fixed; right: 18px; bottom: 18px; display: flex; gap: 10px; z-index: 50; }
    .export-bar button { background: linear-gradient(135deg, #ff8c00, #ff5e00); color: #fff; border: none; padding: 13px 18px; border-radius: 30px; font-family: 'Montserrat', sans-serif; font-weight: 900; font-size: .95rem; cursor: pointer; box-shadow: 0 8px 24px rgba(255,120,0,.45); }
    .export-bar button.story { background: linear-gradient(135deg, #00b4db, #0083b0); box-shadow: 0 8px 24px rgba(0,180,219,.45); }
    .export-bar button:active { transform: scale(.97); }
    @media (max-width: 900px) {
        .teams-grid { grid-template-columns: repeat(3, 1fr); gap: 12px; width: 94%; }
        .title { font-size: 2.4rem; } .logo-main { height: 90px; } .logo-ff { height: 76px; right: 14px; }
        .vertical-divider { height: 76px; } .header-container { padding: 12px 16px; } .center-group { gap: 14px; }
        .team-card { min-height: 150px; padding: 14px 6px; } .team-logo { width: 64px; height: 64px; }
        .team-name { font-size: .85rem; } .socials { gap: 22px; } .socials span { font-size: .95rem; }
        .export-bar { right: 10px; bottom: 10px; } .export-bar button { padding: 11px 14px; font-size: .85rem; }
    }
    @media (max-width: 520px) {
        .teams-grid { grid-template-columns: repeat(2, 1fr); }
        .logo-ff { display: block; height: 56px; right: 8px; top: 10px; transform: none; }
        .logo-main { height: 72px; } .title { font-size: 1.9rem; letter-spacing: 2px; }
        .vertical-divider { height: 62px; } .center-group { gap: 10px; }
        .header-container { padding: 10px 64px 10px 10px; justify-content: flex-start; }
    }
</style>
</head>
<body>
<div class="header-container">
    <div class="center-group">
        <img src="team.php?img=main" alt="Balasore Esports Logo" class="logo-main">
        <div class="vertical-divider"></div>
        <div class="title-box"><div class="title">SECURE</div><div class="title">SLOT</div></div>
    </div>
    <img src="team.php?img=ff" alt="Free Fire Logo" class="logo-ff">
</div>

<div class="slot-status"><?= $filled ?>/<?= $total_slots ?> Slots Filled &nbsp;•&nbsp; <span class="left"><?= $slots_left ?> Slots Left</span></div>

<div class="main-content">
    <div class="teams-grid">
        <?php for ($i = 0; $i < $total_slots; $i++): ?>
            <?php if (isset($teams[$i])): $team = $teams[$i]; ?>
                <div class="team-card">
                    <span class="slot-no">SLOT <?= $i + 1 ?></span>
                    <img src="<?= h($team['logo'] !== '' ? $team['logo'] : 'https://ui-avatars.com/api/?name=' . urlencode($team['name']) . '&background=0a1423&color=00d2ff&bold=true') ?>" alt="Team Logo" class="team-logo"
                         onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name=<?= urlencode($team['name']) ?>&background=0a1423&color=00d2ff&bold=true'">
                    <div class="team-name"><?= h($team['name']) ?></div>
                </div>
            <?php else: ?>
                <div class="team-card empty">
                    <span class="slot-no">SLOT <?= $i + 1 ?></span>
                    <img src="https://ui-avatars.com/api/?name=?&background=0a1423&color=5b7a8c&bold=true" alt="Empty Slot" class="team-logo">
                    <div class="team-name">Slot Available</div>
                </div>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
</div>

<?php if ($db_error): ?>
    <p style="text-align:center;color:#ff8a80;font-weight:700;padding:0 12px 14px;">⚠️ Database connect nahi ho paya — admin.php me database details check karo.</p>
<?php elseif (count($teams) > $total_slots): ?>
    <p style="text-align:center;color:#ffd180;font-weight:700;padding:0 12px 14px;">Note: <?= count($teams) ?> PAID teams hain, pehli <?= $total_slots ?> dikh rahi hain.</p>
<?php endif; ?>

<div class="footer">
    <div class="socials">
        <span><i class="fab fa-instagram"></i> @balasore_esports</span>
        <span><i class="fab fa-facebook-f"></i> @ff.tournament.bls</span>
        <span><i class="fab fa-youtube"></i> @Balasore_eSports</span>
    </div>
</div>


<?php if (!$hide_export): ?>
<div class="template-bar">
    <label for="templateSelect">🎨 TEMPLATE</label>
    <select id="templateSelect" onchange="setTemplate(this.value)">
        <option value="classic">🟠 Classic Orange</option>
        <option value="neon-blue">🔵 Neon Blue</option>
        <option value="royal-purple">🟣 Royal Purple</option>
        <option value="emerald">🟢 Emerald Green</option>
        <option value="inferno-red">🔴 Inferno Red</option>
        <option value="gold-black">🟡 Gold Black Premium</option>
    </select>
</div>
<?php endif; ?>
<?php if (!$hide_export): ?>
<div class="export-bar">
    <button type="button" onclick="exportInstagram('post')">📸 Instagram Post</button>
    <button type="button" class="story" onclick="exportInstagram('story')">📱 Story</button>
</div>
<?php endif; ?>

<script>
console.log('%c🏆 FF Tournament Team Status was securely developed by Sarfaraj Khan (Balasore Esports)','color:#FF6600;font-weight:bold;');

const PALETTES = {
    'classic':      { accent:'#00d2ff', accent2:'#ff8c00', soft:'#80e5ff', bg1:'#0a1120', bg2:'#05070d', bg3:'#160b02', card1:'rgba(16,34,58,0.96)', card2:'rgba(6,12,24,0.98)', pill1:'#ff8c00', pill2:'#ff3d00', title2:'#aee9ff', title3:'#00b4db', foot1:'#ff3d00', foot2:'#ff8c00', foot3:'#ffb300', head:'#ffb300' },
    'neon-blue':    { accent:'#2979ff', accent2:'#00e5ff', soft:'#82b1ff', bg1:'#061236', bg2:'#02061a', bg3:'#001a2e', card1:'rgba(10,24,64,0.96)', card2:'rgba(4,8,32,0.98)', pill1:'#2979ff', pill2:'#00b0ff', title2:'#bbdefb', title3:'#2979ff', foot1:'#1565c0', foot2:'#2979ff', foot3:'#00e5ff', head:'#82b1ff' },
    'royal-purple': { accent:'#b388ff', accent2:'#ff4081', soft:'#d1c4e9', bg1:'#24084a', bg2:'#12041f', bg3:'#2e0218', card1:'rgba(44,14,72,0.96)', card2:'rgba(20,5,38,0.98)', pill1:'#7c4dff', pill2:'#ff4081', title2:'#e1bee7', title3:'#b388ff', foot1:'#6a1b9a', foot2:'#ab47bc', foot3:'#ff4081', head:'#ea80fc' },
    'emerald':      { accent:'#00e676', accent2:'#ffd600', soft:'#a7ffeb', bg1:'#06301e', bg2:'#02140c', bg3:'#1a1a02', card1:'rgba(8,48,32,0.96)', card2:'rgba(3,24,16,0.98)', pill1:'#00c853', pill2:'#64dd17', title2:'#ccff90', title3:'#00e676', foot1:'#1b5e20', foot2:'#00c853', foot3:'#ffd600', head:'#b9f6ca' },
    'inferno-red':  { accent:'#ff5252', accent2:'#ff9100', soft:'#ffccbc', bg1:'#3a0805', bg2:'#1a0303', bg3:'#2e1200', card1:'rgba(64,14,10,0.96)', card2:'rgba(32,6,4,0.98)', pill1:'#ff3d00', pill2:'#ff9100', title2:'#ffccbc', title3:'#ff5252', foot1:'#b71c1c', foot2:'#ff3d00', foot3:'#ff9100', head:'#ffab91' },
    'gold-black':   { accent:'#ffd700', accent2:'#ff8f00', soft:'#ffecb3', bg1:'#2a2004', bg2:'#0d0a02', bg3:'#1f1200', card1:'rgba(52,42,8,0.96)', card2:'rgba(24,19,3,0.98)', pill1:'#ff8f00', pill2:'#ffd700', title2:'#fff8e1', title3:'#ffd700', foot1:'#e65100', foot2:'#ff8f00', foot3:'#ffd700', head:'#ffe082' }
};
let currentTemplate = document.documentElement.dataset.template || 'classic';
if (!PALETTES[currentTemplate]) currentTemplate = 'classic';
const tplSelect = document.getElementById('templateSelect');
if (tplSelect) tplSelect.value = currentTemplate;
function setTemplate(name) {
    if (!PALETTES[name]) return;
    currentTemplate = name;
    document.documentElement.dataset.template = name;
    const url = new URL(window.location.href);
    url.searchParams.set('template', name);
    history.replaceState(null, '', url);
}
const TEAMS = <?= json_encode(array_slice($teams, 0, $total_slots), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const TOTAL_SLOTS = <?= $total_slots ?>;
const MAIN_LOGO = 'team.php?img=main';
const FF_LOGO = 'team.php?img=ff';

function loadImage(src) {
    return new Promise(resolve => {
        if (!src) return resolve(null);
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = () => resolve(null);
        img.src = src;
    });
}
function roundRect(ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath();
}
function drawCircleImage(ctx, img, cx, cy, radius, fallbackText, ringColor) {
    ctx.save();
    ctx.beginPath(); ctx.arc(cx, cy, radius, 0, Math.PI * 2); ctx.closePath(); ctx.clip();
    ctx.fillStyle = '#000'; ctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);
    if (img) {
        const scale = Math.max((radius * 2) / img.width, (radius * 2) / img.height);
        const w = img.width * scale, h = img.height * scale;
        ctx.drawImage(img, cx - w / 2, cy - h / 2, w, h);
    } else {
        ctx.fillStyle = '#0a1423'; ctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);
        ctx.fillStyle = ringColor || '#00d2ff'; ctx.font = '900 ' + Math.round(radius * 0.9) + 'px Montserrat, Arial';
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText((fallbackText || '?').trim().charAt(0).toUpperCase() || '?', cx, cy + 2);
    }
    ctx.restore();
    ctx.beginPath(); ctx.arc(cx, cy, radius, 0, Math.PI * 2);
    ctx.strokeStyle = ringColor || '#00d2ff'; ctx.lineWidth = 4; ctx.stroke();
}
async function exportInstagram(format) {
    const isStory = format === 'story';
    const W = 1080, H = isStory ? 1920 : 1350;
    try { await Promise.all([document.fonts.load('900 90px Montserrat'), document.fonts.load('800 40px Montserrat'), document.fonts.load('700 34px Montserrat')]); } catch (e) {}
    const canvas = document.createElement('canvas'); canvas.width = W; canvas.height = H;
    const ctx = canvas.getContext('2d');
    const FONT = 'Montserrat, "Arial Black", Arial, sans-serif';
    const P = PALETTES[currentTemplate] || PALETTES.classic;
    // ---- Background: dark arena + diagonal energy slashes ----
    const bg = ctx.createLinearGradient(0, 0, W, H);
    bg.addColorStop(0, P.bg1); bg.addColorStop(0.5, P.bg2); bg.addColorStop(1, P.bg3);
    ctx.fillStyle = bg; ctx.fillRect(0, 0, W, H);
    // cyan glow left, orange glow right
    let glow = ctx.createRadialGradient(80, 240, 40, 80, 240, 620);
    glow.addColorStop(0, P.accent + '47'); glow.addColorStop(1, P.accent + '00');
    ctx.fillStyle = glow; ctx.fillRect(0, 0, W, H);
    glow = ctx.createRadialGradient(W - 60, H - 260, 40, W - 60, H - 260, 680);
    glow.addColorStop(0, P.accent2 + '4d'); glow.addColorStop(1, P.accent2 + '00');
    ctx.fillStyle = glow; ctx.fillRect(0, 0, W, H);
    // diagonal slashes top-right + bottom-left
    ctx.save(); ctx.translate(W, 0); ctx.rotate(0.62);
    [P.accent2 + 'd9', P.pill2 + '8c', P.accent + '80'].forEach((c, i) => {
        ctx.fillStyle = c; ctx.fillRect(-60 - i * 74, -320, 34, 620);
    }); ctx.restore();
    ctx.save(); ctx.translate(0, H); ctx.rotate(0.62);
    [P.accent + '8c', P.accent2 + '99'].forEach((c, i) => {
        ctx.fillStyle = c; ctx.fillRect(-40 + i * 70, -260, 30, 560);
    }); ctx.restore();
    // halftone dots
    ctx.fillStyle = 'rgba(255,255,255,0.10)';
    for (let r = 0; r < 6; r++) for (let c = 0; c < 14; c++) { ctx.beginPath(); ctx.arc(40 + c * 26, H - 330 + r * 26, 3.2, 0, Math.PI * 2); ctx.fill(); }
    // watermark + fine grid detailing
    ctx.save(); ctx.translate(W / 2, H / 2); ctx.rotate(-0.28);
    ctx.fillStyle = 'rgba(255,255,255,0.045)'; ctx.font = '900 340px ' + FONT; ctx.textAlign = 'center';
    ctx.fillText('BOOYAH!', 0, 110); ctx.restore();
    ctx.strokeStyle = 'rgba(120,190,230,0.055)'; ctx.lineWidth = 1;
    for (let gx = 0; gx <= W; gx += 54) { ctx.beginPath(); ctx.moveTo(gx, 0); ctx.lineTo(gx, H); ctx.stroke(); }
    for (let gy = 0; gy <= H; gy += 54) { ctx.beginPath(); ctx.moveTo(0, gy); ctx.lineTo(W, gy); ctx.stroke(); }
    // ---- Header ----
    const [mainLogo, ffLogo] = await Promise.all([loadImage(MAIN_LOGO), loadImage(FF_LOGO)]);
    const headerY = isStory ? 84 : 52;
    if (mainLogo) ctx.drawImage(mainLogo, 30, headerY + 18, 150, 150);
    if (ffLogo) ctx.drawImage(ffLogo, W - 180, headerY + 42, 150, 150);
    ctx.textAlign = 'center';
    ctx.save(); ctx.translate(W / 2, 0); ctx.transform(1, 0, -0.08, 1, 0, 0);
    ctx.fillStyle = P.head; ctx.font = '800 36px ' + FONT;
    ctx.fillText('⚡ B A L A S O R E   E S P O R T S ⚡', 0, headerY + 44);
    const titleGrad = ctx.createLinearGradient(0, headerY + 58, 0, headerY + 160);
    titleGrad.addColorStop(0, '#ffffff'); titleGrad.addColorStop(0.55, P.title2); titleGrad.addColorStop(1, P.title3);
    ctx.font = '900 88px ' + FONT;
    ctx.lineWidth = 10; ctx.strokeStyle = 'rgba(0,60,90,0.9)';
    ctx.shadowColor = P.accent + 'bf'; ctx.shadowBlur = 34;
    ctx.strokeText('SECURE SLOT', 0, headerY + 156);
    ctx.fillStyle = titleGrad; ctx.fillText('SECURE SLOT', 0, headerY + 156);
    ctx.shadowBlur = 0;
    ctx.restore();
    // status pill
    const filled = Math.min(TEAMS.length, TOTAL_SLOTS);
    const pillText = '🔥 ' + filled + '/' + TOTAL_SLOTS + ' SLOTS FILLED   •   ' + (TOTAL_SLOTS - filled) + ' SLOTS LEFT 🔥';
    ctx.font = '900 38px ' + FONT;
    const pillW = ctx.measureText(pillText).width + 64, pillX = (W - pillW) / 2, pillY = headerY + 182;
    roundRect(ctx, pillX, pillY, pillW, 62, 31);
    const pillGrad = ctx.createLinearGradient(pillX, 0, pillX + pillW, 0);
    pillGrad.addColorStop(0, P.pill1); pillGrad.addColorStop(1, P.pill2);
    ctx.fillStyle = pillGrad; ctx.shadowColor = P.pill1 + 'a6'; ctx.shadowBlur = 26; ctx.fill(); ctx.shadowBlur = 0;
    ctx.fillStyle = '#ffffff'; ctx.textAlign = 'center';
    ctx.fillText(pillText, W / 2, pillY + 44);
    // ---- Team grid 3 x 4, angular cards ----
    ctx.fillStyle = P.soft; ctx.font = '800 27px ' + FONT; ctx.textAlign = 'center';
    ctx.fillText('FREE FIRE TOURNAMENT  •  CUSTOM ROOM  •  REGISTERED TEAMS', W / 2, pillY + 108);
    const gridTop = pillY + 136, footerH = isStory ? 200 : 158;
    const gridH = H - gridTop - footerH, cols = 3, rows = 4, gap = 20, margin = 48;
    const cardW = (W - margin * 2 - gap * (cols - 1)) / cols;
    const cardH = (gridH - gap * (rows - 1)) / rows;
    const logoImgs = await Promise.all(TEAMS.map(t => loadImage(t.logo)));
    const cut = 26;
    for (let i = 0; i < TOTAL_SLOTS; i++) {
        const col = i % cols, row = Math.floor(i / cols);
        const x = margin + col * (cardW + gap), y = gridTop + row * (cardH + gap);
        const team = TEAMS[i];
        const cardPath = () => { ctx.beginPath(); ctx.moveTo(x + cut, y); ctx.lineTo(x + cardW, y); ctx.lineTo(x + cardW, y + cardH - cut); ctx.lineTo(x + cardW - cut, y + cardH); ctx.lineTo(x, y + cardH); ctx.lineTo(x, y + cut); ctx.closePath(); };
        cardPath();
        const cg = ctx.createLinearGradient(x, y, x + cardW, y + cardH);
        if (team) { cg.addColorStop(0, P.card1); cg.addColorStop(1, P.card2); }
        else { cg.addColorStop(0, 'rgba(14,22,36,0.55)'); cg.addColorStop(1, 'rgba(8,12,20,0.6)'); }
        ctx.fillStyle = cg; ctx.fill();
        ctx.strokeStyle = team ? P.accent + 'a6' : 'rgba(120,160,185,0.35)'; ctx.lineWidth = 2.5; ctx.stroke();
        // top accent bar
        ctx.save(); cardPath(); ctx.clip();
        const bar = ctx.createLinearGradient(x, 0, x + cardW, 0);
        bar.addColorStop(0, P.accent); bar.addColorStop(1, P.accent2);
        ctx.fillStyle = team ? bar : 'rgba(120,160,185,0.4)'; ctx.fillRect(x, y, cardW, 7);
        ctx.restore();
        // card detailing: shine, inner border, name plate
        ctx.save(); cardPath(); ctx.clip();
        const shine = ctx.createLinearGradient(x, y, x + cardW, y + cardH);
        shine.addColorStop(0, 'rgba(255,255,255,0.10)'); shine.addColorStop(0.35, 'rgba(255,255,255,0)');
        ctx.fillStyle = shine; ctx.fillRect(x, y, cardW, cardH);
        ctx.fillStyle = team ? P.accent + '1a' : 'rgba(255,255,255,0.03)';
        ctx.fillRect(x, y + cardH - 58, cardW, 58);
        ctx.strokeStyle = 'rgba(255,255,255,0.10)'; ctx.lineWidth = 1.5;
        ctx.strokeRect(x + 7, y + 7, cardW - 14, cardH - 14);
        ctx.restore();
        // slot chip
        ctx.font = '900 25px ' + FONT;
        const slotText = 'SLOT ' + String(i + 1).padStart(2, '0');
        const sw = ctx.measureText(slotText).width + 30;
        roundRect(ctx, x + 14, y + 15, sw, 38, 10);
        ctx.fillStyle = P.accent + '29'; ctx.fill();
        ctx.strokeStyle = P.accent + '8c'; ctx.lineWidth = 1.5; ctx.stroke();
        ctx.textAlign = 'center'; ctx.fillStyle = P.soft;
        ctx.fillText(slotText, x + 14 + sw / 2, y + 43);
        if (team) { ctx.textAlign = 'right'; ctx.fillStyle = '#ffd700'; ctx.font = '900 26px ' + FONT; ctx.fillText('★', x + cardW - 18, y + 44); }
        const radius = Math.min(cardW, cardH) * 0.26;
        ctx.save(); ctx.shadowColor = team ? P.accent + 'cc' : 'transparent'; ctx.shadowBlur = 22;
        drawCircleImage(ctx, team ? logoImgs[i] : null, x + cardW / 2, y + cardH * 0.47, radius, team ? team.name : '?', P.accent);
        ctx.restore();
        ctx.textAlign = 'center';
        let name = (team ? team.name : 'SLOT AVAILABLE').toUpperCase();
        let size = 35; ctx.font = '900 ' + size + 'px ' + FONT;
        while (ctx.measureText(name).width > cardW - 22 && size > 20) { size -= 2; ctx.font = '900 ' + size + 'px ' + FONT; }
        if (ctx.measureText(name).width > cardW - 22) { while (name.length > 4 && ctx.measureText(name + '…').width > cardW - 22) name = name.slice(0, -1); name += '…'; }
        ctx.save(); ctx.translate(x + cardW / 2, y + cardH - 24); ctx.transform(1, 0, -0.06, 1, 0, 0);
        ctx.fillStyle = team ? '#ffffff' : '#8fb2c9';
        ctx.shadowColor = 'rgba(0,0,0,0.9)'; ctx.shadowBlur = 8;
        ctx.fillText(name, 0, 0);
        ctx.restore();
    }
    // ---- Footer ----
    const footY = H - footerH + 26;
    const footGrad = ctx.createLinearGradient(0, 0, W, 0);
    footGrad.addColorStop(0, P.foot1); footGrad.addColorStop(0.5, P.foot2); footGrad.addColorStop(1, P.foot3);
    ctx.fillStyle = footGrad; ctx.fillRect(0, footY, W, 5);
    ctx.textAlign = 'center'; ctx.fillStyle = '#ffffff'; ctx.font = '800 36px ' + FONT;
    ctx.fillText('📸 @balasore_esports    •    @ff.tournament.bls', W / 2, footY + 58);
    ctx.save(); ctx.translate(W / 2, footY + 112); ctx.transform(1, 0, -0.08, 1, 0, 0);
    ctx.fillStyle = P.head; ctx.font = '900 40px ' + FONT;
    ctx.shadowColor = P.accent2 + 'cc'; ctx.shadowBlur = 20;
    ctx.fillText('⚔️ REGISTER NOW — APNA SLOT BOOK KARO! ⚔️', 0, 0);
    ctx.restore();
    try {
        const a = document.createElement('a');
        a.download = 'secure-slot-' + format + '.png';
        a.href = canvas.toDataURL('image/png');
        a.click();
    } catch (e) {
        alert('Export nahi ho paya — kisi team logo ki wajah se browser ne rok diya. Page refresh karke dobara try karo.');
    }
}
</script>
</body>
</html>
