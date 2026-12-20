<!DOCTYPE html>
<!-- Free Fire Tournament Scoreboard | Developed by Sarfaraj Khan (Balasore Esports), built with help from Gemini -->
<!-- https://github.com/sarfaraj-khan -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="author" content="Sarfaraj Khan - Balasore Esports">
    <meta name="description" content="Free Fire Tournament Live Scoreboard by Balasore Esports">
    <title>Balasore E-Sports - Live Scoreboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@600;700&display=swap" rel="stylesheet">
    <style>
        body { background-color: rgba(0, 0, 0, 0); font-family: 'Rajdhani', sans-serif; margin: 0; padding: 0; color: #F0F0F0; overflow: hidden; }
        #main-container { width: 1200px; height: 850px; margin: 20px auto; border-radius: 6px; overflow: hidden; border: 1px solid #FF6600; box-shadow: 0 0 25px rgba(255, 102, 0, 0.4); background: #181818; }
        .event-info { background: #111; padding: 15px 30px; height: 80px; border-bottom: 3px solid #FF6600; display: flex; align-items: center; justify-content: space-between; }
        .event-details-box { display: flex; align-items: center; }
        .yellow-line { width: 6px; height: 45px; background-color: #FFD700; margin-right: 15px; border-radius: 2px; }
        .event-info h2 { margin: 0; font-size: 2.8em; letter-spacing: 3px; color: #FF6600; text-transform: uppercase; font-weight: 700; line-height: 1; }
        .org-section { display: flex; align-items: center; gap: 15px; }
        .logo-circle { width: 55px; height: 55px; border: 2px solid #FF6600; border-radius: 50%; overflow: hidden; background:#000; }
        .logo-circle img { width: 100%; height: 100%; object-fit: cover; }
        .header { display: flex; background: #222; padding: 12px 10px; color: #FF6600; font-weight: 700; text-transform: uppercase; font-size: 1.2em; border-left: 6px solid transparent; }
        .header .col-name { justify-content: center; padding-left: 0; }
        .team-row { display: flex; height: 55px; padding: 0 10px; align-items: center; border-bottom: 1px solid rgba(255, 255, 255, 0.05); border-left: 6px solid transparent; box-sizing: border-box; transition: background 0.3s ease; }
        .team-logo-img { width: 38px; height: 38px; border-radius: 50%; border: 1px solid #FF6600; margin-right: 12px; object-fit: cover; background: #000; flex-shrink: 0; }
        .col-rank { width: 8%; text-align: center; font-weight: 700; font-size: 1.4em; color: #FF6600; }
        .col-name { width: 35%; display: flex; align-items: center; padding-left: 15px; text-transform: uppercase; font-size: 1.25em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .col-kills, .col-points, .col-booyah { width: 14%; text-align: center; font-size: 1.2em; }
        .col-total { width: 15%; text-align: center; font-weight: 700; color: #FF6600; font-size: 1.6em; }
        .rank-1 { background: rgba(255, 215, 0, 0.12); border-left: 6px solid gold !important; }
        .rank-2 { background: rgba(192, 192, 192, 0.08); border-left: 6px solid silver !important; }
        .rank-3 { background: rgba(205, 127, 50, 0.08); border-left: 6px solid #CD7F32 !important; }
        .col-kills { color: #5DADE2; } .col-points { color: #2ECC71; } .col-booyah { color: #FFD700; }
        .skeleton { background: linear-gradient(90deg, #222 25%, #333 50%, #222 75%); background-size: 200% 100%; animation: shimmer 1.5s infinite linear; height: 25px; width: 100%; border-radius: 4px; }
        @keyframes shimmer { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }
    </style>
</head>
<body>

<div id="main-container">
    <div class="event-info">
        <div class="event-details-box">
            <div class="yellow-line"></div>
            <h2 id="event-name-display">LOADING...</h2>
        </div>
        <div class="org-section">
            <div class="logo-circle">
                <img id="main-org-logo" src="">
            </div>
            <p style="margin:0; font-weight:700; font-size: 1.2em;">ORG: <span id="organizer-name-display" style="color:#FFD700;">---</span></p>
        </div>
    </div>
    
    <div class="header">
        <div class="col-rank">Pos</div>
        <div class="col-name">Team Name</div>
        <div class="col-kills">Kills</div>
        <div class="col-points">Points</div>
        <div class="col-booyah">Booyah</div>
        <div class="col-total">Total</div>
    </div>

    <div id="rows-container">
        </div>
</div>

<script>
    console.log('%c🏆 Free Fire Tournament Scoreboard was securely developed by Sarfaraj Khan (Balasore Esports)','color:#FF6600;font-weight:bold;');
    const rowsContainer = document.getElementById('rows-container');
    const eventDisplay = document.getElementById('event-name-display');
    const orgDisplay = document.getElementById('organizer-name-display');
    const orgLogoDisplay = document.getElementById('main-org-logo');

    // Initial Skeleton Loader injection
    let skeletonHtml = '';
    for(let i=0; i<12; i++) {
        skeletonHtml += '<div class="team-row"><div class="skeleton"></div></div>';
    }
    rowsContainer.innerHTML = skeletonHtml;

    // Helper function to escape HTML characters (XSS Protection)
    function escapeHTML(str) {
        return str.replace(/[&<>'"]/g, 
            tag => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                "'": '&#39;',
                '"': '&quot;'
            }[tag] || tag)
        );
    }

    // Only allow http(s) or relative logo URLs (blocks javascript:/data: tricks)
    function safeLogoUrl(url, teamName) {
        const fallback = `https://ui-avatars.com/api/?name=${encodeURIComponent(teamName)}&background=111&color=FF6600&bold=true`;
        if (!url || typeof url !== 'string' || url.trim() === '') return fallback;
        const clean = url.trim();
        if (/^(https?:\/\/|\/|\.\/|\.\.\/|rn4\/|uploads\/|img\/|css\/)/i.test(clean) && !/["'<>\s]/.test(clean)) return clean;
        if (/^[\w.\/-]+$/.test(clean)) return clean;
        return fallback;
    }
    function num(v) { const n = Number(v); return Number.isFinite(n) ? n : 0; }

    function fetchScores() {
        fetch('data.json?' + new Date().getTime()) 
            .then(res => {
                if (!res.ok) throw new Error("Network response was not ok");
                return res.json();
            })
            .then(data => {
                // Safeguard: Check if data exists before updating
                if(data && data.event_details) {
                    // textContent is already XSS-safe, no escaping needed here
                    eventDisplay.textContent = data.event_details.event_name || '';
                    orgDisplay.textContent = data.event_details.organizer_name || '';
                    orgLogoDisplay.src = safeLogoUrl(data.event_details.organizer_logo, data.event_details.organizer_name || 'FF');
                }

                if(data && data.teams) {
                    // TIE BREAKER: Total Points -> Booyah -> Kills
                    const sorted = data.teams.slice().sort((a, b) => {
                        if (num(b.total) !== num(a.total)) return num(b.total) - num(a.total);
                        if (num(b.booyah) !== num(a.booyah)) return num(b.booyah) - num(a.booyah);
                        return num(b.kills) - num(a.kills);
                    });
                    
                    let html = '';
                    for(let i=0; i<12; i++) {
                        const team = sorted[i];
                        if(team) {
                            let rClass = i === 0 ? 'rank-1' : (i === 1 ? 'rank-2' : (i === 2 ? 'rank-3' : ''));
                            
                            let safeTeamName = escapeHTML(String(team.name ?? ''));
                            let logoUrl = escapeHTML(safeLogoUrl(team.logo, String(team.name ?? 'Team')));

                            html += `
                                <div class="team-row ${rClass}">
                                    <div class="col-rank">${i+1}</div>
                                    <div class="col-name">
                                        <img src="${logoUrl}" class="team-logo-img" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(String(team.name ?? 'Team'))}&background=111&color=FF6600'">
                                        ${safeTeamName}
                                    </div>
                                    <div class="col-kills">${num(team.kills)}</div>
                                    <div class="col-points">${num(team.position_points)}</div>
                                    <div class="col-booyah">${num(team.booyah)}</div>
                                    <div class="col-total">${num(team.total)}</div>
                                </div>`;
                        } else {
                            html += `<div class="team-row"></div>`;
                        }
                    }
                    
                    // Only update DOM if the generated HTML is different from current
                    // (This reduces flickering on OBS)
                    if(rowsContainer.innerHTML !== html) {
                        rowsContainer.innerHTML = html;
                    }
                }
            })
            .catch(error => {
                console.error("Error fetching data:", error);
                // Code won't crash now. It will just wait 3 seconds and try again silently.
            });
    }

    // Refresh every 3 seconds
    setInterval(fetchScores, 3000);
    setTimeout(fetchScores, 1000); 
</script>

</body>
</html>
