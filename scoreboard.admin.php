<?php
/*
 * Free Fire Tournament Scoreboard - Admin Panel
 * Developed by Sarfaraj Khan (Balasore Esports), built with help from Gemini
 * https://github.com/sarfaraj-khan
 */
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
]);

// CSRF protection + small helpers
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') . '">';
}
function csrf_ok() {
    return isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$_POST['csrf_token']);
}
function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function clamp_int($value, $min, $max) {
    return max($min, min($max, (int)$value));
}

// 🔐 ADMIN LOGIN CREDENTIALS
$valid_username = getenv('ADMIN_USERNAME') ?: 'admin';
$valid_password = getenv('ADMIN_PASSWORD') ?: 'change-me';

if (isset($_POST['logout']) && csrf_ok()) {
    session_destroy();
    header("Location: scoreboard.admin.php");
    exit;
}

if (isset($_POST['login_submit'])) {
    if (csrf_ok() && hash_equals($valid_username, (string)($_POST['username'] ?? '')) && hash_equals($valid_password, (string)($_POST['password'] ?? ''))) {
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['is_logged_in'] = true;
    } else {
        $login_error = "Galat Username ya Password!";
    }
}

if (!isset($_SESSION['is_logged_in'])) {
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Login - Balasore E-Sports</title>
    <meta name="author" content="Sarfaraj Khan - Balasore Esports">
    <style>
        body { background:#121212; color:#fff; font-family:Arial; display:flex; justify-content:center; align-items:center; height:100vh; margin:0; }
        .login-box { background:#222; padding:40px; border-radius:8px; border-top: 5px solid #FF6600; text-align:center; box-shadow: 0 0 20px rgba(255,102,0,0.2); width: 300px; }
        .login-box h2 { color: #FF6600; margin-top: 0; }
        input { width:90%; padding:12px; margin:10px 0; border:1px solid #444; background:#333; color:#fff; border-radius:4px; font-size: 16px; box-sizing: border-box; }
        button { background:#FF6600; color:#fff; border:none; padding:12px; width:100%; font-weight:bold; font-size:16px; cursor:pointer; border-radius:4px; margin-top: 15px; text-transform:uppercase;}
        button:hover { background:#e65c00; }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>🔒 ADMIN LOGIN</h2>
        <?php if(isset($login_error)) echo "<p style='color:#ff4444; font-weight:bold;'>$login_error</p>"; ?>
        <form method="POST">
            <?php echo csrf_field(); ?>
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login_submit">Login</button>
        </form>
    </div>
<script>console.log('%c🏆 Free Fire Tournament Scoreboard was securely developed by Sarfaraj Khan (Balasore Esports)','color:#FF6600;font-weight:bold;');</script>
</body>
</html>
<?php
    exit; 
}

// ==========================================
// 🗄️ DATABASE CONNECTION 
// ==========================================
$host = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'your_db_name';
$user = getenv('DB_USER') ?: 'your_db_user';
$pass = getenv('DB_PASS') ?: 'your_db_password'; 

$db_teams = [];
try {
    // Database is OPTIONAL: placeholder credentials = manual team-name entry mode,
    // connection try hi nahi hoga, panel fast khulega.
    if ($user === 'your_db_user' || $dbname === 'your_db_name') {
        throw new Exception('Database not configured - manual mode');
    }
    $conn = new mysqli($host, $user, $pass, $dbname);
    $conn->set_charset("utf8mb4");
    
    // 🚀 UPDATED QUERY: Fetch ONLY PAID registered teams and their logos from the database
    $query = "SELECT team_name, image_path FROM team_regs WHERE status = 'PAID'";
    $result = $conn->query($query);
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $t_name = trim((string)($row['team_name'] ?? ''));
            $t_image = trim((string)($row['image_path'] ?? ''));
            
            // Checking if image exists and is not 'N/A'
            if (!empty($t_image) && $t_image !== 'N/A') {
                $db_teams[$t_name] = "rn4/" . basename($t_image);
            } else {
                $db_teams[$t_name] = ""; // Will generate auto-avatar later
            }
        }
    }
} catch (Throwable $e) {
    // Silently continue if DB fails, to not break the panel
}

// ==========================================
// MAIN ADMIN PANEL LOGIC
// ==========================================

$file = 'data.json';

// ⚠️ Google Avatar added in default data
$default_data = [
    "event_details" => [
        "event_name" => "BALASORE E-SPORTS BATTLE", 
        "organizer_name" => "FF TOURNAMENT BLS",
        "template" => "classic", // classic | neon-blue | royal-purple | emerald | inferno-red | gold-black
        "organizer_logo" => "https://lh3.googleusercontent.com/pw/AP1GczNRJfT-X-HDnfCyKc03vAyHyWeZNhDT4HhOqk4WAjkYYdI1zqjJvHU41hB9KRNFffE_w7f_Y1K9BPyNOu6NpPoRjQ22fQ2iBF4q02fQxzCVm0HUp8VBCp-uBYU3ESLBtlv2oz-7LDkAh842oH9ZUNA=w720-h720-s-no-gm?authuser=0" // Balasore Esports logo - top right corner of scoreboard // <-- apna organizer logo URL yahan daalo
    ],
    "teams" => []
];

function load_tournament_data($file, $default_data) {
    if (!file_exists($file)) return $default_data;
    $data = json_decode(file_get_contents($file), true);
    if (!is_array($data)) return $default_data;
    if (!isset($data['event_details']) || !is_array($data['event_details'])) $data['event_details'] = $default_data['event_details'];
    if (!isset($data['teams']) || !is_array($data['teams'])) $data['teams'] = [];
    // Normalize team rows so a hand-edited/corrupt data.json cannot break the panel
    $teams = [];
    foreach ($data['teams'] as $team) {
        if (!is_array($team) || empty($team['name'])) continue;
        $teams[] = [
            'name' => (string)$team['name'],
            'kills' => (int)($team['kills'] ?? 0),
            'position_points' => (int)($team['position_points'] ?? 0),
            'booyah' => (int)($team['booyah'] ?? 0),
            'total' => (int)($team['total'] ?? 0),
            'logo' => (string)($team['logo'] ?? ''),
        ];
    }
    $data['teams'] = $teams;
    return $data;
}
function save_tournament_data($file, $data) {
    return file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX) !== false;
}

$msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_ok()) {
    $msg = "<h3 style='color: #ff4444; text-align:center;'>⚠️ Security token expired. Page refresh karke dobara try karo.</h3>";
}

$allowed_templates = [
    'classic' => '🟠 Classic Orange (Original)',
    'neon-blue' => '🔵 Neon Blue',
    'royal-purple' => '🟣 Royal Purple',
    'emerald' => '🟢 Emerald Green',
    'inferno-red' => '🔴 Inferno Red',
    'gold-black' => '🟡 Gold Black Premium',
];

// 0. EVENT & TEMPLATE SETTINGS
if (isset($_POST['update_event_settings']) && csrf_ok()) {
    $current_data = load_tournament_data($file, $default_data);
    $logo_url = trim((string)($_POST['organizer_logo'] ?? ''));
    if ($logo_url !== '' && !preg_match('#^(https?://|/|[\w./-]+$)#i', $logo_url)) $logo_url = '';
    if (preg_match('/["\'<>\s]/', $logo_url)) $logo_url = '';
    $current_data['event_details'] = [
        'event_name' => substr(trim((string)($_POST['event_name'] ?? '')), 0, 80) ?: $default_data['event_details']['event_name'],
        'organizer_name' => substr(trim((string)($_POST['organizer_name'] ?? '')), 0, 60) ?: $default_data['event_details']['organizer_name'],
        'organizer_logo' => $logo_url ?: $default_data['event_details']['organizer_logo'],
        'template' => isset($allowed_templates[$_POST['template'] ?? '']) ? $_POST['template'] : 'classic',
    ];
    $msg = save_tournament_data($file, $current_data)
        ? "<h3 style='color: #00ff00; text-align:center;'>🎨 Event & Template Settings Saved! Scoreboard 3 second me update ho jayega.</h3>"
        : "<h3 style='color: #ff4444; text-align:center;'>❌ data.json save nahi hua. File permission check karo.</h3>";
}

// 1. RESET TOURNAMENT (event name, logo aur template bacha rehta hai, sirf teams clear hoti hain)
if (isset($_POST['reset_tournament']) && csrf_ok()) {
    $reset_data = load_tournament_data($file, $default_data);
    $reset_data['teams'] = [];
    $msg = save_tournament_data($file, $reset_data)
        ? "<h3 style='color: #ff4444; text-align:center;'>⚠️ All Match Data Reset! Started Fresh.</h3>"
        : "<h3 style='color: #ff4444; text-align:center;'>❌ data.json save nahi hua. File permission check karo.</h3>";
} 
// 2. ADD NEW MATCH DATA
elseif (isset($_POST['add_match_data']) && isset($_POST['team_name']) && csrf_ok()) {
    $current_data = load_tournament_data($file, $default_data);
    $teams_data = [];

    if (!empty($current_data['teams'])) {
        foreach ($current_data['teams'] as $team) {
            $teams_data[$team['name']] = $team;
        }
    }

    $allowed_maps = ['Match 1 (Bermuda)', 'Match 2 (Kalahari)', 'Match 3 (Purgatory)'];
    $map_name = in_array($_POST['match_map'] ?? '', $allowed_maps, true) ? $_POST['match_map'] : $allowed_maps[0];
    $team_names = is_array($_POST['team_name']) ? $_POST['team_name'] : [];
    $p1_kills = is_array($_POST['p1_kills'] ?? null) ? $_POST['p1_kills'] : [];
    $p2_kills = is_array($_POST['p2_kills'] ?? null) ? $_POST['p2_kills'] : [];
    $p3_kills = is_array($_POST['p3_kills'] ?? null) ? $_POST['p3_kills'] : [];
    $p4_kills = is_array($_POST['p4_kills'] ?? null) ? $_POST['p4_kills'] : [];
    // Position points are decided on the server from the rank slot, never trusted from the form.
    $rank_points_server = [12, 9, 8, 7, 6, 5, 4, 3, 2, 1, 0, 0];
    $team_booyah = array_map('strval', is_array($_POST['team_booyah'] ?? null) ? $_POST['team_booyah'] : []);
    $seen_teams = [];

    for ($i = 0; $i < min(count($team_names), 12); $i++) {
        $name = trim((string)$team_names[$i]);
        // Skip empty slots and duplicate team selections (server-side, not just JS).
        if (!empty($name) && !isset($seen_teams[$name])) {
            $seen_teams[$name] = true;
            $kills = clamp_int($p1_kills[$i] ?? 0, 0, 100) + clamp_int($p2_kills[$i] ?? 0, 0, 100)
                   + clamp_int($p3_kills[$i] ?? 0, 0, 100) + clamp_int($p4_kills[$i] ?? 0, 0, 100);
            $pos_pts = $rank_points_server[$i] ?? 0;
            $booyah = in_array((string)$i, $team_booyah, true) ? 1 : 0;
            $total = $kills + $pos_pts;
            
            // 🚀 SMART LOGO ASSIGNMENT FROM DATABASE
            $logo = isset($db_teams[$name]) ? $db_teams[$name] : "";

            if (isset($teams_data[$name])) {
                $teams_data[$name]['kills'] += $kills;
                $teams_data[$name]['position_points'] += $pos_pts;
                $teams_data[$name]['booyah'] += $booyah;
                $teams_data[$name]['total'] += $total;
                
                // Set logo if not already set
                if (empty($teams_data[$name]['logo'])) {
                    if (!empty($logo)) { 
                        $teams_data[$name]['logo'] = $logo; 
                    } else {
                        $safe_name = urlencode($name);
                        $teams_data[$name]['logo'] = "https://ui-avatars.com/api/?name={$safe_name}&background=111&color=FF6600&bold=true";
                    }
                }
            } else {
                if (empty($logo)) {
                    $safe_name = urlencode($name);
                    $logo = "https://ui-avatars.com/api/?name={$safe_name}&background=111&color=FF6600&bold=true";
                }
                $teams_data[$name] = [
                    'name' => $name,
                    'kills' => $kills,
                    'position_points' => $pos_pts,
                    'booyah' => $booyah,
                    'total' => $total,
                    'logo' => $logo
                ];
            }
        }
    }
    $current_data['teams'] = array_values($teams_data);
    $msg = save_tournament_data($file, $current_data)
        ? "<h3 style='color: #00ff00; text-align:center;'>✅ " . h($map_name) . " Data Saved Successfully!</h3>"
        : "<h3 style='color: #ff4444; text-align:center;'>❌ data.json save nahi hua. File permission check karo.</h3>";
}
// 3. EDIT EXISTING DATA
elseif (isset($_POST['update_teams']) && csrf_ok()) {
    $current_data = load_tournament_data($file, $default_data);
    
    if (isset($_POST['edit_team_index']) && is_array($_POST['edit_team_index'])) {
        foreach ($_POST['edit_team_index'] as $index) {
            if (isset($current_data['teams'][$index])) {
                $current_data['teams'][$index]['kills'] = clamp_int($_POST['edit_kills'][$index] ?? 0, 0, 10000);
                $current_data['teams'][$index]['position_points'] = clamp_int($_POST['edit_pts'][$index] ?? 0, 0, 10000);
                $current_data['teams'][$index]['booyah'] = clamp_int($_POST['edit_booyah'][$index] ?? 0, 0, 1000);
                
                // Auto calculate new total
                $current_data['teams'][$index]['total'] = $current_data['teams'][$index]['kills'] + $current_data['teams'][$index]['position_points'];
            }
        }
        $msg = save_tournament_data($file, $current_data)
            ? "<h3 style='color: #FFD700; text-align:center;'>✏️ Team Records Updated Successfully!</h3>"
            : "<h3 style='color: #ff4444; text-align:center;'>❌ data.json save nahi hua. File permission check karo.</h3>";
    }
}
// 4. DELETE A TEAM
elseif (isset($_POST['delete_team']) && csrf_ok()) {
    $current_data = load_tournament_data($file, $default_data);
    $del_index = (int)$_POST['delete_team'];
    
    if (isset($current_data['teams'][$del_index])) {
        array_splice($current_data['teams'], $del_index, 1);
        $msg = save_tournament_data($file, $current_data)
            ? "<h3 style='color: #ff4444; text-align:center;'>🗑️ Team Deleted Successfully!</h3>"
            : "<h3 style='color: #ff4444; text-align:center;'>❌ data.json save nahi hua. File permission check karo.</h3>";
    }
}

// Fetch JSON for UI rendering
$read_data = load_tournament_data($file, $default_data);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel - Secured</title>
    <meta name="author" content="Sarfaraj Khan - Balasore Esports">
    <!-- Select2 CSS for Searchable Dropdowns -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        body { background:#121212; color:#fff; font-family:Arial; padding:10px; }
        .container { max-width: 1000px; margin: 0 auto; padding-bottom: 50px;}
        .header-bar { display:flex; justify-content:space-between; align-items:center; border-bottom: 2px solid #FF6600; padding-bottom:15px; margin-bottom:20px; }
        .header-buttons { display: flex; gap: 10px; }
        
        .row { background:#222; padding:10px; margin-bottom:8px; display:flex; gap:10px; align-items:center; border-radius:5px; border-left: 4px solid #FF6600; box-sizing: border-box;}
        
        input[type="text"], input[type="number"], select { 
            padding:8px; border:1px solid #444; background:#333; color:#fff; 
            border-radius:4px; font-size:14px; box-sizing: border-box;
        }
        
        .team-select { width: 300px; }
        .kill-box { width: 65px; text-align: center; } 
        
        .btn-save { background:#00ff00; color:#000; font-weight:bold; font-size:18px; border:none; padding:15px 25px; cursor:pointer; border-radius:5px; width:100%; margin-top:15px; text-transform:uppercase; }
        .btn-reset { background:#ff4444; color:#fff; font-weight:bold; border:none; padding:10px 20px; cursor:pointer; border-radius:5px; }
        .btn-logout { background:#555; color:#fff; font-weight:bold; border:none; padding:10px 20px; cursor:pointer; border-radius:5px; text-decoration: none; }
        .btn-logout:hover { background: #777; }
        .map-select { width: 100%; margin-bottom: 20px; background: #222; border: 1px solid #FF6600; color: #FFD700; font-weight: bold; font-size: 16px; padding: 12px;}
        
        /* Select2 Dark Mode Fixes */
        .select2-container--default .select2-selection--single { background-color: #333; border: 1px solid #444; border-radius: 4px; height: 36px; }
        .select2-container--default .select2-selection--single .select2-selection__rendered { color: #fff; line-height: 34px; font-size: 14px; }
        .select2-dropdown { background-color: #333; border: 1px solid #FF6600; color: #fff; }
        .select2-container--default .select2-results__option[aria-selected=true] { background-color: #555; }
        .select2-container--default .select2-results__option--highlighted[aria-selected] { background-color: #FF6600; color: #fff; }
        .select2-search input { background-color: #222; color: #fff; border: 1px solid #FF6600; }
        
        /* Edit Section specific */
        .edit-row { border-left-color: #FFD700; background: #1a1a1a; }
        .label-text { font-size: 12px; color: #aaa; text-transform: uppercase; margin-right: 5px; }
        hr { border: 0; height: 2px; background: #FF6600; margin: 40px 0 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-bar">
            <h2>Control Panel <span style="color:#FF6600;">|</span> Secured</h2>
            <div class="header-buttons">
                <form method="POST" style="margin:0;">
                    <?php echo csrf_field(); ?>
                    <button type="submit" name="logout" class="btn-logout">🚪 Logout</button>
                </form>
                <form method="POST" style="margin:0;">
                    <?php echo csrf_field(); ?>
                    <button type="submit" name="reset_tournament" class="btn-reset" onclick="return confirm('⚠️ Kya aap sach mein saara data RESET karna chahte hain?');">⚠️ Reset Data</button>
                </form>
            </div>
        </div>

        <?php echo $msg; ?>

        <!-- ================= EVENT & TEMPLATE SETTINGS ================= -->
        <form method="POST" style="background:#1a1a1a; border:1px solid #FF6600; border-radius:8px; padding:15px; margin-bottom:25px;">
            <?php echo csrf_field(); ?>
            <h3 style="margin:0 0 12px; color:#FFD700;">🎨 Event &amp; Scoreboard Template</h3>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                <label style="font-size:13px; color:#aaa;">Event Name
                    <input type="text" name="event_name" maxlength="80" style="width:100%; margin-top:4px;" value="<?= h($read_data['event_details']['event_name'] ?? '') ?>">
                </label>
                <label style="font-size:13px; color:#aaa;">Organizer Name
                    <input type="text" name="organizer_name" maxlength="60" style="width:100%; margin-top:4px;" value="<?= h($read_data['event_details']['organizer_name'] ?? '') ?>">
                </label>
                <label style="font-size:13px; color:#aaa;">Organizer Logo URL (top-right)
                    <input type="text" name="organizer_logo" style="width:100%; margin-top:4px;" value="<?= h($read_data['event_details']['organizer_logo'] ?? '') ?>">
                </label>
                <label style="font-size:13px; color:#aaa;">Scoreboard Template
                    <select name="template" style="width:100%; margin-top:4px; padding:8px;">
                        <?php foreach ($allowed_templates as $tpl_key => $tpl_label): ?>
                            <option value="<?= h($tpl_key) ?>" <?= (($read_data['event_details']['template'] ?? 'classic') === $tpl_key) ? 'selected' : '' ?>><?= h($tpl_label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <button type="submit" name="update_event_settings" class="btn-save" style="background:#FF6600; color:#fff;">🎨 Save Event &amp; Template</button>
            <p style="color:#888; font-size:13px; margin:10px 0 0;">Tip: OBS URL me <code>scoreboard.php?template=neon-blue</code> likh kar bhi template badal sakte ho — bina admin khole.</p>
        </form>

        <!-- ================= NEW MATCH ENTRY FORM ================= -->
        <form method="POST">
            <?php echo csrf_field(); ?>
            <select name="match_map" class="map-select" required>
                <option value="Match 1 (Bermuda)">Match 1 - Bermuda</option>
                <option value="Match 2 (Kalahari)">Match 2 - Kalahari</option>
                <option value="Match 3 (Purgatory)">Match 3 - Purgatory</option>
            </select>

            <?php
            $rankPoints = [12, 9, 8, 7, 6, 5, 4, 3, 2, 1, 0, 0];
            
            // Standard 12 slots for Free Fire Match
            for ($i = 0; $i < 12; $i++) {
                $pPts = $rankPoints[$i];
                $isRequired = ($i == 0) ? 'required' : ''; 
                
                echo "<div class='row'>
                        <strong style='width:90px; color:#FF6600; font-size:14px; flex-shrink:0;'>Rank " . ($i+1) . " ({$pPts})</strong>";
                
                if (!empty($db_teams)) {
                    // Dropdown containing ALL Database Teams
                    echo "<select name='team_name[]' $isRequired class='team-select'>
                            <option value=''>-- Search & Select Team --</option>";
                    foreach ($db_teams as $tName => $imgPath) {
                        echo "<option value='" . h($tName) . "'>" . h($tName) . "</option>";
                    }
                    echo "</select>";
                } else {
                    // No database / no registered teams: type team names manually.
                    // Isse bina database design kiye bhi scoreboard chal jayega.
                    echo "<input type='text' name='team_name[]' $isRequired class='team-select' placeholder='Team Name likho' style='width:300px;'>";
                }

                echo "  <input type='number' min='0' max='100' name='p1_kills[]' placeholder='P1' value='0' class='kill-box' title='Player 1 Kills'>
                        <input type='number' min='0' max='100' name='p2_kills[]' placeholder='P2' value='0' class='kill-box' title='Player 2 Kills'>
                        <input type='number' min='0' max='100' name='p3_kills[]' placeholder='P3' value='0' class='kill-box' title='Player 3 Kills'>
                        <input type='number' min='0' max='100' name='p4_kills[]' placeholder='P4' value='0' class='kill-box' title='Player 4 Kills'>";
                
                echo "  <input type='hidden' name='team_pos_pts[]' value='$pPts'>
                        
                        <label style='cursor:pointer; font-weight:bold; color:#FFD700; font-size:14px; margin-left:10px; flex-shrink:0;'>
                            <input type='checkbox' name='team_booyah[]' value='$i'> 👑 Booyah
                        </label>
                      </div>";
            }
            ?>
            <button type="submit" name="add_match_data" class="btn-save">💾 Save Match to Live Scoreboard</button>
        </form>

        <hr>

        <!-- ================= EDIT / MANAGE EXISTING DATA FORM ================= -->
        <h2 style="color: #FFD700; margin-bottom: 15px;">🛠️ Manage Teams Data (Edit/Delete)</h2>
        
        <?php if (empty($read_data['teams'])): ?>
            <p style="color: #888;">Naya match khelne par yahan teams show hongi. Abhi data khali hai.</p>
        <?php else: ?>
            <form method="POST">
                <?php echo csrf_field(); ?>
                <?php foreach ($read_data['teams'] as $index => $team): ?>
                    <div class="row edit-row">
                        <strong style="width: 150px; color:#fff; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="<?= h($team['name']) ?>">
                            <?= h($team['name']) ?>
                        </strong>
                        
                        <input type="hidden" name="edit_team_index[]" value="<?= (int)$index ?>">
                        
                        <span class="label-text">Kills:</span>
                        <input type="number" name="edit_kills[<?= $index ?>]" value="<?= (int)$team['kills'] ?>" class="kill-box">
                        
                        <span class="label-text">Pts:</span>
                        <input type="number" name="edit_pts[<?= $index ?>]" value="<?= (int)$team['position_points'] ?>" class="kill-box">
                        
                        <span class="label-text">Booyah:</span>
                        <input type="number" name="edit_booyah[<?= $index ?>]" value="<?= (int)$team['booyah'] ?>" class="kill-box">

                        <button type="submit" name="delete_team" value="<?= (int)$index ?>" class="btn-reset" style="padding: 8px 12px; margin-left: auto;" onclick="return confirm('⚠️ Kya aap waqai is team ko delete karna chahte hain? Iska saara data gaya!');" title="Delete Team">🗑️ Delete</button>
                    </div>
                <?php endforeach; ?>
                
                <button type="submit" name="update_teams" class="btn-save" style="background: #FFD700; color: #000;">✏️ Update Edited Data</button>
            </form>
        <?php endif; ?>

    </div>

    <!-- jQuery and Select2 JS scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Initialize Searchable Dropdown
            $('.team-select').select2({ width: '300px' });

            // Function to prevent Duplicate Team Selection
            function updateDropdowns() {
                let selectedTeams = [];
                // Collect currently selected values
                $('.team-select').each(function() {
                    let val = $(this).val();
                    if (val) selectedTeams.push(val);
                });

                // Disable selected values in other dropdowns
                $('.team-select').each(function() {
                    let currentSelect = $(this);
                    let currentVal = currentSelect.val();

                    currentSelect.find('option').each(function() {
                        let optionVal = $(this).val();
                        if (optionVal && optionVal !== currentVal && selectedTeams.includes(optionVal)) {
                            $(this).prop('disabled', true);
                        } else {
                            $(this).prop('disabled', false);
                        }
                    });
                });
                
                // Re-initialize Select2 to apply disabled states
                $('.team-select').select2({ width: '300px' });
            }

            // Run the check on every change
            $(document).on('change', '.team-select', function() {
                updateDropdowns();
            });
        });
    </script>
<script>console.log('%c🏆 Free Fire Tournament Scoreboard was securely developed by Sarfaraj Khan (Balasore Esports)','color:#FF6600;font-weight:bold;');</script>
</body>
</html>
