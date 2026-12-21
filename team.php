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
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="author" content="Sarfaraj Khan - Balasore Esports">
<title>Secure Slot - Registered Teams | Balasore Esports</title>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,700;0,900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { min-height: 100vh; color: #fff; font-family: 'Montserrat', sans-serif; position: relative; background-color: #040914; display: flex; flex-direction: column; overflow-x: hidden; }
    body::before { content: ''; position: fixed; inset: 0; background: url('https://images.unsplash.com/photo-1542751371-adc38448a05e?q=80&w=1920&auto=format&fit=crop') no-repeat center center; background-size: cover; filter: blur(15px) brightness(0.15); z-index: -2; }
    body::after { content: ''; position: fixed; inset: 0; background: radial-gradient(circle, rgba(0,0,0,0) 40%, rgba(0,0,0,0.85) 100%); z-index: -1; }
    .header-container { flex-shrink: 0; display: flex; justify-content: center; align-items: center; padding: 15px 50px; position: relative; border-bottom: 2px solid rgba(0,210,255,.4); background: linear-gradient(180deg, rgba(4,9,20,.95), rgba(0,0,0,0)); box-shadow: 0 10px 30px rgba(0,0,0,.7); width: 100%; }
    .center-group { display: flex; align-items: center; gap: 30px; }
    .logo-main { height: 160px; width: auto; object-fit: contain; filter: drop-shadow(0 0 15px rgba(0,210,255,.6)); }
    .vertical-divider { width: 5px; height: 130px; background: linear-gradient(to bottom, #00d2ff, #ff8c00); border-radius: 5px; box-shadow: 0 0 20px rgba(0,210,255,.6); }
    .title { font-size: 4.5rem; font-weight: 900; text-transform: uppercase; letter-spacing: 4px; line-height: .95; background: linear-gradient(180deg, #fff, #80e5ff); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; filter: drop-shadow(0 4px 15px rgba(0,0,0,.9)); }
    .logo-ff { position: absolute; right: 60px; top: 50%; transform: translateY(-50%); height: 140px; object-fit: contain; filter: drop-shadow(0 0 15px rgba(255,255,255,.5)); }
    .slot-status { text-align: center; padding: 14px 10px 4px; font-weight: 800; letter-spacing: 2px; font-size: 1.25rem; color: #80e5ff; text-transform: uppercase; }
    .slot-status .left { color: #ff8c00; }
    .main-content { flex: 1; display: flex; justify-content: center; align-items: center; width: 100%; padding: 18px 0 26px; }
    .teams-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; width: 90%; max-width: 1550px; }
    .team-card { background: linear-gradient(135deg, rgba(10,20,35,.8), rgba(5,10,15,.95)); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid rgba(0,210,255,.25); border-top: 1px solid rgba(255,255,255,.2); border-radius: 12px; padding: 18px 10px; display: flex; flex-direction: column; align-items: center; justify-content: center; box-shadow: 0 10px 25px rgba(0,0,0,.8); transition: transform .3s ease, border-color .3s ease; position: relative; min-height: 190px; }
    .team-card:hover { transform: translateY(-5px); border-color: #00d2ff; }
    .team-card.empty { opacity: .45; border-style: dashed; }
    .slot-no { position: absolute; top: 8px; left: 12px; font-size: .8rem; font-weight: 800; color: #00d2ff; letter-spacing: 1px; }
    .paid-badge { position: absolute; top: 8px; right: 10px; background: #00c853; color: #04150a; font-size: .68rem; font-weight: 900; padding: 3px 8px; border-radius: 20px; letter-spacing: 1px; }
    .team-logo { width: 95px; height: 95px; object-fit: cover; border-radius: 50%; border: 2px solid #00d2ff; padding: 3px; background: #000; box-shadow: 0 0 15px rgba(0,210,255,.4); margin-bottom: 12px; }
    .team-name { font-size: 1.15rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px; text-align: center; color: #fff; width: 100%; overflow-wrap: anywhere; }
    .empty .team-name { color: #9db8c8; }
    .footer { flex-shrink: 0; width: 100%; padding: 22px 10px; background: linear-gradient(0deg, rgba(4,9,20,1), rgba(4,9,20,.8) 70%, rgba(0,0,0,0)); border-top: 2px solid #ff8c00; text-align: center; }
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
    @media (max-width: 520px) { .teams-grid { grid-template-columns: repeat(2, 1fr); } .logo-ff { display: none; } }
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
                    <span class="slot-no">SLOT <?= $i + 1 ?></span><span class="paid-badge">PAID ✓</span>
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
<div class="export-bar">
    <button type="button" onclick="exportInstagram('post')">📸 Instagram Post</button>
    <button type="button" class="story" onclick="exportInstagram('story')">📱 Story</button>
</div>
<?php endif; ?>

<script>
console.log('%c🏆 FF Tournament Team Status was securely developed by Sarfaraj Khan (Balasore Esports)','color:#FF6600;font-weight:bold;');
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
function drawCircleImage(ctx, img, cx, cy, radius, fallbackText) {
    ctx.save();
    ctx.beginPath(); ctx.arc(cx, cy, radius, 0, Math.PI * 2); ctx.closePath(); ctx.clip();
    ctx.fillStyle = '#000'; ctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);
    if (img) {
        const scale = Math.max((radius * 2) / img.width, (radius * 2) / img.height);
        const w = img.width * scale, h = img.height * scale;
        ctx.drawImage(img, cx - w / 2, cy - h / 2, w, h);
    } else {
        ctx.fillStyle = '#0a1423'; ctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);
        ctx.fillStyle = '#00d2ff'; ctx.font = '900 ' + Math.round(radius * 0.9) + 'px Montserrat, Arial';
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText((fallbackText || '?').trim().charAt(0).toUpperCase() || '?', cx, cy + 2);
    }
    ctx.restore();
    ctx.beginPath(); ctx.arc(cx, cy, radius, 0, Math.PI * 2);
    ctx.strokeStyle = '#00d2ff'; ctx.lineWidth = 4; ctx.stroke();
}
async function exportInstagram(format) {
    const isStory = format === 'story';
    const W = 1080, H = isStory ? 1920 : 1350;
    const canvas = document.createElement('canvas'); canvas.width = W; canvas.height = H;
    const ctx = canvas.getContext('2d');
    // Background
    const bg = ctx.createLinearGradient(0, 0, 0, H);
    bg.addColorStop(0, '#071426'); bg.addColorStop(0.55, '#040914'); bg.addColorStop(1, '#120a04');
    ctx.fillStyle = bg; ctx.fillRect(0, 0, W, H);
    ctx.fillStyle = 'rgba(255,140,0,0.10)';
    for (let i = -2; i < 12; i++) { ctx.save(); ctx.translate(i * 120, 0); ctx.rotate(0.5); ctx.fillRect(0, -200, 42, 420); ctx.restore(); }
    // Header logos + title
    const [mainLogo, ffLogo] = await Promise.all([loadImage(MAIN_LOGO), loadImage(FF_LOGO)]);
    const headerY = isStory ? 70 : 46;
    if (mainLogo) ctx.drawImage(mainLogo, 44, headerY, 170, 170);
    if (ffLogo) ctx.drawImage(ffLogo, W - 214, headerY, 170, 170);
    ctx.textAlign = 'center'; ctx.textBaseline = 'alphabetic';
    ctx.fillStyle = '#ffd700'; ctx.font = '800 34px Montserrat, Arial';
    ctx.fillText('BALASORE ESPORTS', W / 2, headerY + 42);
    ctx.fillStyle = '#ffffff'; ctx.font = '900 84px Montserrat, Arial';
    ctx.fillText('SECURE SLOT', W / 2, headerY + 138);
    const filled = Math.min(TEAMS.length, TOTAL_SLOTS);
    ctx.fillStyle = '#80e5ff'; ctx.font = '800 40px Montserrat, Arial';
    ctx.fillText(filled + '/' + TOTAL_SLOTS + ' SLOTS FILLED  •  ' + (TOTAL_SLOTS - filled) + ' LEFT', W / 2, headerY + 196);
    // Team grid 3 x 4
    const gridTop = headerY + 232, footerH = isStory ? 190 : 150;
    const gridH = H - gridTop - footerH, cols = 3, rows = 4, gap = 22, margin = 54;
    const cardW = (W - margin * 2 - gap * (cols - 1)) / cols;
    const cardH = (gridH - gap * (rows - 1)) / rows;
    const logoImgs = await Promise.all(TEAMS.map(t => loadImage(t.logo)));
    for (let i = 0; i < TOTAL_SLOTS; i++) {
        const col = i % cols, row = Math.floor(i / cols);
        const x = margin + col * (cardW + gap), y = gridTop + row * (cardH + gap);
        const team = TEAMS[i];
        roundRect(ctx, x, y, cardW, cardH, 20);
        ctx.fillStyle = team ? 'rgba(10,24,42,0.92)' : 'rgba(10,20,35,0.45)'; ctx.fill();
        ctx.strokeStyle = team ? 'rgba(0,210,255,0.55)' : 'rgba(120,160,185,0.35)'; ctx.lineWidth = 2; ctx.stroke();
        ctx.textAlign = 'left'; ctx.fillStyle = '#00d2ff'; ctx.font = '800 24px Montserrat, Arial';
        ctx.fillText('SLOT ' + (i + 1), x + 16, y + 36);
        if (team) {
            ctx.textAlign = 'right'; ctx.fillStyle = '#00c853'; ctx.font = '900 24px Montserrat, Arial';
            ctx.fillText('PAID ✓', x + cardW - 16, y + 36);
        }
        const radius = Math.min(cardW, cardH) * 0.27;
        drawCircleImage(ctx, team ? logoImgs[i] : null, x + cardW / 2, y + cardH * 0.46, radius, team ? team.name : '?');
        ctx.textAlign = 'center'; ctx.fillStyle = team ? '#ffffff' : '#9db8c8';
        let name = (team ? team.name : 'SLOT AVAILABLE').toUpperCase();
        let size = 34; ctx.font = '800 ' + size + 'px Montserrat, Arial';
        while (ctx.measureText(name).width > cardW - 24 && size > 20) { size -= 2; ctx.font = '800 ' + size + 'px Montserrat, Arial'; }
        if (ctx.measureText(name).width > cardW - 24) { while (name.length > 4 && ctx.measureText(name + '…').width > cardW - 24) name = name.slice(0, -1); name += '…'; }
        ctx.fillText(name, x + cardW / 2, y + cardH - 26);
    }
    // Footer
    ctx.textAlign = 'center'; ctx.fillStyle = '#ff8c00'; ctx.fillRect(0, H - footerH + 18, W, 4);
    ctx.fillStyle = '#e0f7fa'; ctx.font = '700 34px Montserrat, Arial';
    ctx.fillText('@balasore_esports   •   @ff.tournament.bls', W / 2, H - footerH + 72);
    ctx.fillStyle = '#ffd700'; ctx.font = '800 30px Montserrat, Arial';
    ctx.fillText('REGISTER NOW — SLOT BOOK KARO!', W / 2, H - footerH + 122);
    // Download (tainted canvas ho to bhi user ko batao)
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
