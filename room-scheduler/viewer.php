<?php
require_once 'includes/config.php';
$pdo        = getDB();
$days       = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
$classrooms = $pdo->query("SELECT id, name FROM classrooms ORDER BY name")->fetchAll();

$total_rooms  = (int)$pdo->query("SELECT COUNT(*) FROM classrooms")->fetchColumn();
$total_scheds = (int)$pdo->query("SELECT COUNT(*) FROM schedules")->fetchColumn();
$rooms_used   = (int)$pdo->query("SELECT COUNT(DISTINCT classroom_id) FROM schedules")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Schedule Viewer – Holy Cross College</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;900&family=Mulish:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
:root {
    --navy:#0d1f42; --navy2:#1a3a6b; --navy3:#0a1628;
    --gold:#c8a96e; --gold2:#e8c98a; --white:#fff;
    --gray:rgba(255,255,255,.62); --gray2:rgba(255,255,255,.35);
    --border:rgba(200,169,110,.18);
}
html { scroll-behavior:smooth; }
body { font-family:'Mulish',sans-serif; background:#060d1f; color:var(--white); min-height:100vh; }

/* NAVBAR */
.navbar {
    position:sticky; top:0; z-index:300;
    background:rgba(10,22,40,.98); backdrop-filter:blur(16px);
    border-bottom:1px solid var(--border); height:68px;
    display:flex; align-items:center; justify-content:space-between; padding:0 2rem;
}
.brand { display:flex; align-items:center; gap:12px; text-decoration:none; }
.brand-logo { width:44px; height:44px; border-radius:50%; background:#fff; overflow:hidden; display:flex; align-items:center; justify-content:center; flex-shrink:0; border:2px solid rgba(200,169,110,.4); box-shadow:0 0 12px rgba(200,169,110,.2); }
.brand-logo img { width:100%; height:100%; object-fit:cover; border-radius:50%; }
.brand h1 { font-family:'Playfair Display',serif; color:var(--gold); font-size:1rem; }
.brand p  { font-size:.65rem; color:var(--gray2); letter-spacing:1px; text-transform:uppercase; }
.nav-right { display:flex; align-items:center; gap:1rem; }
.nav-right a { color:var(--gray2); text-decoration:none; font-size:.83rem; font-weight:600; transition:color .2s; }
.nav-right a:hover { color:var(--gold); }
.viewer-pill { background:rgba(200,169,110,.1); border:1px solid var(--border); color:var(--gold); padding:.28rem .9rem; border-radius:20px; font-size:.73rem; font-weight:700; }

/* HERO */
.hero-strip {
    background:linear-gradient(160deg,rgba(10,22,40,.97) 0%,rgba(13,31,66,.9) 60%,rgba(10,22,40,.97) 100%),
        url('hcc-drone.jpg') center/cover no-repeat;
    padding:3.5rem 2rem 2.5rem; text-align:center; border-bottom:1px solid var(--border);
}
.hero-strip h1 { font-family:'Playfair Display',serif; font-size:clamp(1.9rem,4.5vw,3rem); font-weight:700; margin-bottom:.5rem; }
.hero-strip h1 span { color:var(--gold); }
.hero-strip p { color:var(--gray); font-size:.96rem; }

/* SEARCH BAR */
.search-bar {
    background:rgba(13,31,66,.78); backdrop-filter:blur(12px);
    border-bottom:1px solid rgba(200,169,110,.1);
    padding:1.3rem 2rem;
    position:sticky; top:68px; z-index:200;
}
.search-inner { max-width:1300px; margin:0 auto; display:flex; align-items:flex-end; gap:1rem; flex-wrap:wrap; }
.sf { display:flex; flex-direction:column; gap:.35rem; }
.sf label { font-size:.68rem; color:var(--gray2); font-weight:700; letter-spacing:1px; text-transform:uppercase; }

.search-wrap { position:relative; flex:1; min-width:220px; }
.search-input { width:100%; padding:.7rem 3rem .7rem 2.8rem; background:rgba(255,255,255,.07); border:1px solid rgba(255,255,255,.12); border-radius:8px; color:#fff; font-size:.95rem; font-family:'Mulish',sans-serif; outline:none; transition:all .25s; }
.search-input:focus { border-color:rgba(200,169,110,.5); background:rgba(255,255,255,.1); box-shadow:0 0 0 3px rgba(200,169,110,.1); }
.search-input::placeholder { color:rgba(255,255,255,.25); }
.s-icon { position:absolute; left:.85rem; top:50%; transform:translateY(-50%); font-size:1rem; pointer-events:none; opacity:.45; }
.s-spinner { position:absolute; right:.75rem; top:50%; transform:translateY(-50%); width:18px; height:18px; border:2px solid rgba(200,169,110,.25); border-top-color:var(--gold); border-radius:50%; animation:spin .6s linear infinite; display:none; }
.s-spinner.on { display:block; }
.s-clear { position:absolute; right:.7rem; top:50%; transform:translateY(-50%); background:rgba(255,255,255,.12); border:none; color:#fff; width:22px; height:22px; border-radius:50%; cursor:pointer; font-size:.75rem; display:none; align-items:center; justify-content:center; transition:background .2s; }
.s-clear:hover { background:rgba(255,255,255,.22); }
.s-clear.on { display:flex; }
@keyframes spin { to{ transform:translateY(-50%) rotate(360deg); } }

.sf select { padding:.7rem .9rem; background:rgba(255,255,255,.07); border:1px solid rgba(255,255,255,.12); border-radius:8px; color:#fff; font-size:.88rem; font-family:'Mulish',sans-serif; outline:none; transition:border .2s; min-width:130px; cursor:pointer; }
.sf select:focus { border-color:rgba(200,169,110,.45); }
.sf select option { background:#1a3a6b; }

.btn-clear-all { padding:.7rem 1.1rem; background:transparent; color:var(--gray2); font-size:.83rem; border:1px solid rgba(255,255,255,.1); border-radius:8px; cursor:pointer; font-family:'Mulish',sans-serif; transition:all .2s; white-space:nowrap; align-self:flex-end; }
.btn-clear-all:hover { border-color:var(--border); color:var(--gold); }

.search-status { max-width:1300px; margin:.6rem auto 0; font-size:.78rem; color:var(--gray2); display:flex; align-items:center; gap:.5rem; min-height:1.2rem; }
.sdot { width:7px; height:7px; border-radius:50%; background:var(--gold); flex-shrink:0; }
.sdot.green { background:rgba(34,197,94,.8); }
.sdot.red   { background:rgba(239,68,68,.8); }

/* TABS */
.tabs-bar { background:rgba(13,31,66,.5); border-bottom:1px solid rgba(200,169,110,.1); padding:0 2rem; display:flex; overflow-x:auto; }
.tab-btn { padding:.9rem 1.6rem; background:transparent; border:none; border-bottom:3px solid transparent; color:var(--gray2); font-family:'Mulish',sans-serif; font-size:.88rem; font-weight:600; cursor:pointer; transition:all .2s; white-space:nowrap; }
.tab-btn:hover { color:rgba(255,255,255,.8); }
.tab-btn.active { color:var(--gold); border-bottom-color:var(--gold); }

/* CONTENT */
.content { padding:2rem; max-width:1300px; margin:0 auto; }
.tab-panel { display:none; }
.tab-panel.active { display:block; }

/* STATS */
.stats-row { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:1rem; margin-bottom:2rem; }
.stat-box { background:rgba(26,58,107,.3); border:1px solid rgba(200,169,110,.1); border-radius:10px; padding:1.2rem; display:flex; align-items:center; gap:1rem; transition:all .3s; }
.stat-box:hover { border-color:var(--border); }
.stat-icon { font-size:1.9rem; }
.stat-num  { font-family:'Playfair Display',serif; font-size:1.8rem; color:var(--gold); line-height:1; }
.stat-lbl  { font-size:.7rem; color:var(--gray2); text-transform:uppercase; letter-spacing:1px; margin-top:3px; }

/* ROOM BLOCKS */
.rooms-list { display:flex; flex-direction:column; gap:2rem; }
.room-block { background:rgba(13,31,66,.5); border:1px solid rgba(200,169,110,.1); border-radius:14px; overflow:hidden; transition:border-color .3s; }
.room-block:hover { border-color:rgba(200,169,110,.3); }
.room-header { display:flex; }
.room-photo { width:220px; flex-shrink:0; overflow:hidden; }
.room-photo img { width:100%; height:100%; object-fit:cover; display:block; min-height:150px; transition:transform .4s; cursor:zoom-in; }
.room-block:hover .room-photo img { transform:scale(1.04); }
.room-meta-panel { flex:1; padding:1.5rem 1.8rem; background:linear-gradient(135deg,rgba(26,58,107,.4),rgba(13,31,66,.25)); display:flex; flex-direction:column; justify-content:center; gap:.5rem; }
.room-name { font-family:'Playfair Display',serif; color:var(--gold); font-size:1.4rem; }
.room-sub-info { display:flex; gap:1.5rem; flex-wrap:wrap; font-size:.82rem; color:var(--gray2); }
.room-desc { font-size:.83rem; color:var(--gray2); line-height:1.6; }
.room-tags { display:flex; flex-wrap:wrap; gap:.3rem; margin-top:.3rem; }
.tag { background:rgba(200,169,110,.1); color:var(--gold2); padding:.13rem .55rem; border-radius:12px; font-size:.69rem; border:1px solid rgba(200,169,110,.14); }
.floor-badge { display:inline-flex; align-items:center; gap:5px; background:rgba(59,130,246,.1); border:1px solid rgba(59,130,246,.2); color:#93c5fd; padding:.2rem .7rem; border-radius:12px; font-size:.74rem; font-weight:700; }
.free-badge  { display:inline-flex; align-items:center; gap:5px; background:rgba(34,197,94,.08);  border:1px solid rgba(34,197,94,.2);  color:#86efac; padding:.2rem .7rem; border-radius:12px; font-size:.74rem; font-weight:700; }
.busy-badge  { display:inline-flex; align-items:center; gap:5px; background:rgba(234,179,8,.08);  border:1px solid rgba(234,179,8,.2);  color:#fde68a; padding:.2rem .7rem; border-radius:12px; font-size:.74rem; font-weight:700; }

/* WEEKLY TABLE */
.room-weekly { overflow-x:auto; }
.wt { width:100%; border-collapse:collapse; min-width:500px; }
.wt th { background:rgba(26,58,107,.55); color:var(--gold); padding:.58rem .65rem; font-size:.7rem; letter-spacing:.5px; text-transform:uppercase; border:1px solid rgba(200,169,110,.07); text-align:center; }
.wt td { padding:.35rem .4rem; border:1px solid rgba(255,255,255,.04); vertical-align:top; min-width:120px; }
.slot { border-radius:6px; padding:.38rem .55rem; margin-bottom:3px; }
.slot-subj { font-weight:700; color:#fff; font-size:.77rem; }
.slot-inst { font-size:.69rem; color:rgba(255,255,255,.5); margin-top:1px; }
.slot-sec  { font-size:.69rem; color:rgba(255,255,255,.55); }
.slot-time { font-family:monospace; font-size:.65rem; color:rgba(255,255,255,.38); margin-top:2px; }
mark { background:rgba(200,169,110,.35); color:var(--gold2); border-radius:2px; padding:0 2px; }
.free-cell { text-align:center; color:rgba(34,197,94,.35); font-size:.72rem; padding:1.1rem 0; }

/* LIST TABLE */
.list-wrap { background:rgba(13,31,66,.5); border:1px solid rgba(200,169,110,.1); border-radius:12px; overflow:hidden; }
.list-table { width:100%; border-collapse:collapse; font-size:.88rem; }
.list-table th { background:rgba(26,58,107,.6); color:var(--gold); padding:.8rem 1rem; text-align:left; font-size:.71rem; letter-spacing:.5px; text-transform:uppercase; border-bottom:1px solid rgba(200,169,110,.14); white-space:nowrap; }
.list-table td { padding:.8rem 1rem; border-bottom:1px solid rgba(255,255,255,.04); vertical-align:middle; }
.list-table tr:last-child td { border-bottom:none; }
.list-table tr:hover td { background:rgba(200,169,110,.04); }
.color-dot { width:10px; height:10px; border-radius:50%; display:inline-block; margin-right:7px; vertical-align:middle; }
.pill { display:inline-block; padding:.18rem .65rem; border-radius:12px; font-size:.72rem; font-weight:700; background:rgba(200,169,110,.1); color:var(--gold); border:1px solid rgba(200,169,110,.15); }

/* WEEKLY GRID */
.weekly-wrap { overflow-x:auto; }
.big-weekly { width:100%; border-collapse:collapse; min-width:860px; }
.big-weekly th { background:rgba(26,58,107,.7); color:var(--gold); padding:.8rem .65rem; font-size:.71rem; text-align:center; text-transform:uppercase; letter-spacing:1px; border:1px solid rgba(200,169,110,.07); }
.big-weekly th.room-col { text-align:left; min-width:160px; padding-left:1rem; }
.big-weekly td { border:1px solid rgba(255,255,255,.04); padding:.32rem; vertical-align:top; min-width:130px; }
.big-weekly td.room-td { background:rgba(26,58,107,.2); padding:.8rem 1rem; vertical-align:middle; }
.room-td-name { font-family:'Playfair Display',serif; color:var(--gold); font-size:.88rem; font-weight:700; }
.room-td-sub  { font-size:.7rem; color:var(--gray2); margin-top:2px; }

/* EMPTY */
.empty { text-align:center; padding:5rem 2rem; color:var(--gray2); }
.empty-icon { font-size:3.5rem; margin-bottom:1rem; opacity:.35; }
.empty h3 { font-family:'Playfair Display',serif; color:var(--gold); margin-bottom:.5rem; font-size:1.3rem; }
.empty p  { font-size:.88rem; }

footer { background:#03070f; border-top:1px solid rgba(200,169,110,.1); padding:2.5rem 2rem; text-align:center; color:rgba(255,255,255,.22); font-size:.8rem; }

/* IMAGE MODAL */
.img-modal-overlay {
    display:none; position:fixed; inset:0; z-index:1000;
    background:rgba(0,0,0,.88); backdrop-filter:blur(8px);
    align-items:center; justify-content:center; padding:1.5rem;
    cursor:zoom-out;
}
.img-modal-overlay.open { display:flex; animation:fadeIn .2s ease; }
@keyframes fadeIn { from{opacity:0} to{opacity:1} }
.img-modal-box {
    position:relative; max-width:90vw; max-height:90vh;
    border-radius:12px; overflow:hidden;
    border:1px solid rgba(200,169,110,.25);
    box-shadow:0 30px 80px rgba(0,0,0,.7);
    cursor:default;
    animation:zoomIn .22s ease;
}
@keyframes zoomIn { from{transform:scale(.92);opacity:0} to{transform:scale(1);opacity:1} }
.img-modal-box img {
    display:block; max-width:90vw; max-height:85vh;
    width:auto; height:auto; object-fit:contain;
}
.img-modal-caption {
    position:absolute; bottom:0; left:0; right:0;
    background:linear-gradient(transparent,rgba(0,0,0,.75));
    padding:.8rem 1.2rem; font-family:'Playfair Display',serif;
    color:var(--gold); font-size:1rem;
}
.img-modal-close {
    position:absolute; top:.6rem; right:.7rem;
    background:rgba(0,0,0,.55); border:1px solid rgba(255,255,255,.15);
    color:#fff; width:32px; height:32px; border-radius:50%;
    font-size:1rem; cursor:pointer; display:flex;
    align-items:center; justify-content:center;
    transition:background .2s; line-height:1;
}
.img-modal-close:hover { background:rgba(200,169,110,.35); }

@media(max-width:700px) {
    .room-header { flex-direction:column; }
    .room-photo { width:100%; height:180px; }
    .nav-right .viewer-pill { display:none; }
    .content { padding:1.2rem; }
    .tabs-bar { overflow-x:auto; }
    .search-inner { gap:.7rem; }
}
</style>
</head>
<body>

<nav class="navbar">
    <a class="brand" href="index.php">
        <div class="brand-logo"><img src="hcc-logo.png" alt="HCC Logo"></div>
        <div>
            <h1>Holy Cross College</h1>
            <p>Classroom Scheduling System</p>
        </div>
    </a>
    <div class="nav-right">
        <span class="viewer-pill">👁 Viewer Mode</span>
        <a href="index.php">🏠 Home</a>
        <a href="login.php">🔑 Admin</a>
    </div>
</nav>

<div class="hero-strip">
    <h1>Classroom <span>Schedule Viewer</span></h1>
    <p>Browse all rooms — search by subject, instructor, section, or filter by floor and day</p>
</div>

<!-- SEARCH BAR -->
<div class="search-bar">
    <div class="search-inner">

        <!-- Live Search -->
        <div class="sf" style="flex:1;min-width:200px;">
            <label>🔍 Live Search</label>
            <div class="search-wrap">
                <span class="s-icon">🔍</span>
                <input type="text" id="searchInput" class="search-input"
                       placeholder="Subject, instructor, section, room...">
                <div class="s-spinner" id="spinner"></div>
                <button class="s-clear" id="clearBtn" title="Clear">✕</button>
            </div>
        </div>

        <!-- Day Filter -->
        <div class="sf">
            <label>📅 Day</label>
            <select id="dayFilter">
                <option value="">All Days</option>
                <?php foreach($days as $d): ?>
                <option value="<?= $d ?>"><?= $d ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Room Filter -->
        <div class="sf">
            <label>🏫 Room</label>
            <select id="roomFilter">
                <option value="">All Rooms</option>
                <?php foreach($classrooms as $r): ?>
                <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Floor Filter -->
        <div class="sf">
            <label>🏢 Floor</label>
            <select id="floorFilter" onchange="onFloorChange(this.value)">
                <option value="">All Floors</option>
                <option value="Ground Floor">🏠 Ground Floor</option>
                <option value="2nd Floor">2️⃣ 2nd Floor</option>
                <option value="3rd Floor">3️⃣ 3rd Floor</option>
                <option value="4th Floor">4️⃣ 4th Floor</option>
            </select>
        </div>

        <!-- Clear All -->
        <button class="btn-clear-all" id="clearAll">✕ Clear All</button>
    </div>

    <div class="search-status">
        <span class="sdot green" id="sdot"></span>
        <span id="statusText">Loading rooms...</span>
    </div>
</div>

<!-- TABS -->
<div class="tabs-bar">
    <button class="tab-btn active" onclick="switchTab('rooms',this)">🏫 By Room</button>
    <button class="tab-btn"        onclick="switchTab('list',this)">📋 List View</button>
    <button class="tab-btn"        onclick="switchTab('weekly',this)">📅 Weekly Grid</button>
</div>

<div class="content">
    <div class="stats-row">
        <div class="stat-box"><span class="stat-icon">🏫</span><div><div class="stat-num" id="st-rooms"><?= $total_rooms ?></div><div class="stat-lbl">Total Rooms</div></div></div>
        <div class="stat-box"><span class="stat-icon">📋</span><div><div class="stat-num" id="st-scheds"><?= $total_scheds ?></div><div class="stat-lbl">Total Schedules</div></div></div>
        <div class="stat-box"><span class="stat-icon">📌</span><div><div class="stat-num" id="st-used"><?= $rooms_used ?></div><div class="stat-lbl">Rooms With Classes</div></div></div>
        <div class="stat-box"><span class="stat-icon">✅</span><div><div class="stat-num" id="st-free"><?= $total_rooms - $rooms_used ?></div><div class="stat-lbl">Fully Free Rooms</div></div></div>
    </div>

    <div id="tab-rooms"  class="tab-panel active"><div id="roomsBox" class="rooms-list"></div></div>
    <div id="tab-list"   class="tab-panel">        <div id="listBox"></div></div>
    <div id="tab-weekly" class="tab-panel">         <div id="weeklyBox" class="weekly-wrap"></div></div>
</div>

<footer>
    <p>&copy; <?= date('Y') ?> Holy Cross College &mdash; Sta. Lucia, Sta. Ana, Pampanga &mdash; Room Scheduling System</p>
</footer>

<script>
const DAYS        = <?= json_encode($days) ?>;
const UPL_URL     = 'uploads/rooms/';
const PLACEHOLDER = 'https://images.unsplash.com/photo-1580582932707-520aed937b7b?w=800&q=80';

const searchInput = document.getElementById('searchInput');
const spinner     = document.getElementById('spinner');
const clearBtn    = document.getElementById('clearBtn');
const dayFilter   = document.getElementById('dayFilter');
const roomFilter  = document.getElementById('roomFilter');
const floorFilter = document.getElementById('floorFilter');
const sdot        = document.getElementById('sdot');
const statusText  = document.getElementById('statusText');

let timer       = null;
let lastKey     = '';
let activeFloor = '';

// ── Helpers ─────────────────────────────────────────────────
function esc(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
function escRe(s){ return s.replace(/[.*+?^${}()|[\]\\]/g,'\\$&'); }
function hi(text,q){ if(!q) return esc(text); return esc(text).replace(new RegExp('('+escRe(q)+')','gi'),'<mark>$1</mark>'); }
function imgSrc(p){ return p ? UPL_URL+p : PLACEHOLDER; }
function empty(icon,h,p){ return `<div class="empty"><div class="empty-icon">${icon}</div><h3>${h}</h3><p>${p}</p></div>`; }

// ── 12-Hour Time Converter ───────────────────────────────────
function to12(t){
    if(!t) return t;
    const [hStr, mStr] = t.split(':');
    let h = parseInt(hStr, 10);
    const m = mStr || '00';
    const ampm = h >= 12 ? 'PM' : 'AM';
    h = h % 12 || 12;
    return h + ':' + m + ' ' + ampm;
}

// ── Floor dropdown change ────────────────────────────────────
function onFloorChange(val){
    activeFloor = val;
    lastKey = '';
    clearTimeout(timer);
    doSearch();
}

// ── Fetch ────────────────────────────────────────────────────
function doSearch(){
    const q    = searchInput.value.trim();
    const day  = dayFilter.value;
    const room = roomFilter.value;
    const key  = q+'|'+day+'|'+room+'|'+activeFloor;
    if(key===lastKey) return;
    lastKey = key;

    spinner.classList.add('on');
    clearBtn.classList.toggle('on', q.length>0);

    fetch('search.php?'+new URLSearchParams({q, day, room, floor:activeFloor}))
        .then(r=>r.json())
        .then(data=>{ renderAll(data,q); updateStatus(data,q,day,room); updateStats(data.stats); })
        .catch(()=>setStatus('red','Connection error — please refresh.'))
        .finally(()=>spinner.classList.remove('on'));
}

// ── Render: By Room ──────────────────────────────────────────
function renderByRoom(data,q){
    const box = document.getElementById('roomsBox');
    if(!data.rooms.length){
        box.innerHTML = empty('🏫',
            q||activeFloor ? 'No Matching Rooms' : 'No Rooms Yet',
            q ? `No rooms match "${esc(q)}".`
              : activeFloor ? `No rooms found on ${esc(activeFloor)}.`
              : 'Admin has not added any rooms yet.');
        return;
    }
    const dayScope = dayFilter.value ? [dayFilter.value] : DAYS;
    let html = '';
    data.rooms.forEach(room=>{
        const features = room.features
            ? room.features.split(',').map(f=>`<span class="tag">${esc(f.trim())}</span>`).join('')
            : '';
        const totalClasses = DAYS.reduce((sum,d)=>sum+(room.days[d]?room.days[d].length:0),0);
        const statusBadge  = totalClasses===0
            ? `<span class="free-badge">✅ No Classes Scheduled</span>`
            : `<span class="busy-badge">📋 ${totalClasses} Class${totalClasses!==1?'es':''} This Week</span>`;
        const floorBadge   = room.floor
            ? `<span class="floor-badge">🏢 ${esc(room.floor)}</span>`
            : '';

        const colDays  = q ? dayScope.filter(d=>room.days[d]&&room.days[d].length) : dayScope;
        const thCols   = colDays.map(d=>`<th>${d}</th>`).join('');
        const tdCols   = colDays.map(d=>{
            const slots = room.days[d]||[];
            if(!slots.length) return `<td><div class="free-cell">✓ Free</div></td>`;
            return `<td>${slots.map(sl=>`
                <div class="slot" style="background:${sl.color}22;border-left:3px solid ${sl.color}">
                    <div class="slot-subj">${hi(sl.subject,q)}</div>
                    <div class="slot-inst">${hi(sl.instructor,q)}</div>
                    <div class="slot-sec">${hi(sl.section,q)}</div>
                    <div class="slot-time">${to12(sl.start_time)} – ${to12(sl.end_time)}</div>
                </div>`).join('')}</td>`;
        }).join('');

        html += `
        <div class="room-block">
            <div class="room-header">
                <div class="room-photo" onclick="openImgModal('${imgSrc(room.image_path)}','${esc(room.name)}')" title="Click to enlarge">
                    <img src="${imgSrc(room.image_path)}" alt="${esc(room.name)}" loading="lazy">
                </div>
                <div class="room-meta-panel">
                    <div class="room-name">${hi(room.name,q)}</div>
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
                        ${floorBadge}
                        ${statusBadge}
                    </div>
                    <div class="room-sub-info">
                        <span>👥 Capacity: ${room.capacity}</span>
                        ${room.floor?`<span>📍 ${esc(room.floor)}</span>`:''}
                    </div>
                    ${room.description?`<p class="room-desc">${esc(room.description)}</p>`:''}
                    <div class="room-tags">${features}</div>
                </div>
            </div>
            <div class="room-weekly">
                <table class="wt">
                    <thead><tr>${thCols}</tr></thead>
                    <tbody><tr>${tdCols}</tr></tbody>
                </table>
            </div>
        </div>`;
    });
    box.innerHTML = html || empty('🏫','No Results','Try a different filter or keyword.');
}

// ── Render: List ─────────────────────────────────────────────
function renderList(data,q){
    const box = document.getElementById('listBox');
    if(!data.schedules.length){
        box.innerHTML = empty('📋',
            q||activeFloor ? 'No Matching Schedules' : 'No Schedules Yet',
            q ? `Nothing matched "${esc(q)}".`
              : activeFloor ? `No schedules on ${esc(activeFloor)}.`
              : 'Admin has not added schedules yet.');
        return;
    }
    box.innerHTML = `<div class="list-wrap"><table class="list-table">
        <thead>
            <tr>
                <th>Room</th><th>Floor</th><th>Subject</th>
                <th>Instructor</th><th>Section</th><th>Day</th><th>Time</th>
            </tr>
        </thead>
        <tbody>
        ${data.schedules.map(s=>`<tr>
            <td><span class="color-dot" style="background:${s.color}"></span>${hi(s.room_name,q)}</td>
            <td style="color:#93c5fd;font-size:.8rem;">${esc(s.floor||'—')}</td>
            <td style="font-weight:700;color:var(--gold2)">${hi(s.subject,q)}</td>
            <td style="color:var(--gray)">${hi(s.instructor,q)}</td>
            <td><span class="pill">${hi(s.section,q)}</span></td>
            <td style="color:var(--gray)">${esc(s.day_of_week)}</td>
            <td style="font-family:monospace;font-size:.85rem;color:var(--gold2);white-space:nowrap">${to12(s.start_time)} – ${to12(s.end_time)}</td>
        </tr>`).join('')}
        </tbody>
    </table></div>`;
}

// ── Render: Weekly Grid ──────────────────────────────────────
function renderWeekly(data,q){
    const box = document.getElementById('weeklyBox');
    if(!data.rooms.length){
        box.innerHTML = empty('📅',
            q||activeFloor ? 'No Matching Rooms' : 'No Rooms Yet',
            q ? `Nothing matched "${esc(q)}".`
              : activeFloor ? `No rooms on ${esc(activeFloor)}.`
              : 'Admin has not added rooms yet.');
        return;
    }
    const dayScope = dayFilter.value ? [dayFilter.value] : DAYS;
    box.innerHTML = `<table class="big-weekly">
        <thead>
            <tr>
                <th class="room-col">Room</th>
                ${dayScope.map(d=>`<th>${d}</th>`).join('')}
            </tr>
        </thead>
        <tbody>
        ${data.rooms.map(room=>`<tr>
            <td class="room-td">
                <div class="room-td-name">${hi(room.name,q)}</div>
                <div class="room-td-sub">
                    ${room.floor?esc(room.floor)+' · ':''}${room.capacity} seats
                </div>
            </td>
            ${dayScope.map(d=>{
                const slots=room.days[d]||[];
                if(!slots.length) return `<td><div style="text-align:center;color:rgba(34,197,94,.28);font-size:.71rem;padding:.9rem 0">✓ Free</div></td>`;
                return `<td>${slots.map(sl=>`
                    <div class="slot" style="background:${sl.color}22;border-left:3px solid ${sl.color};margin-bottom:3px">
                        <div class="slot-subj" style="font-size:.73rem">${hi(sl.subject,q)}</div>
                        <div class="slot-sec"  style="font-size:.67rem">${hi(sl.section,q)}</div>
                        <div class="slot-time">${to12(sl.start_time)}–${to12(sl.end_time)}</div>
                    </div>`).join('')}</td>`;
            }).join('')}
        </tr>`).join('')}
        </tbody>
    </table>`;
}

// ── Render all ────────────────────────────────────────────────
function renderAll(data,q){
    renderByRoom(data,q);
    renderList(data,q);
    renderWeekly(data,q);
}

// ── Status & Stats ────────────────────────────────────────────
function setStatus(color,text){ sdot.className='sdot '+color; statusText.textContent=text; }
function updateStatus(data,q,day,room){
    const c=data.schedules.length, r=data.rooms.length;
    const parts=[];
    if(q)           parts.push(`"${q}"`);
    if(day)         parts.push(day);
    if(activeFloor) parts.push(activeFloor);
    if(room){ const o=roomFilter.options[roomFilter.selectedIndex]; if(o&&o.value) parts.push(o.text); }
    if(!parts.length){
        setStatus('green',`Showing all ${r} room${r!==1?'s':''} · ${c} schedule${c!==1?'s':''}`);
    } else if(r===0){
        setStatus('red',`No rooms found for ${parts.join(', ')}`);
    } else {
        setStatus('green',`Found ${r} room${r!==1?'s':''} · ${c} schedule${c!==1?'s':''} — ${parts.join(', ')}`);
    }
}
function updateStats(s){
    document.getElementById('st-rooms').textContent  = s.total_rooms;
    document.getElementById('st-scheds').textContent = s.total_scheds;
    document.getElementById('st-used').textContent   = s.rooms_used;
    document.getElementById('st-free').textContent   = s.rooms_free;
}

// ── Events ────────────────────────────────────────────────────
searchInput.addEventListener('input',()=>{
    clearTimeout(timer);
    clearBtn.classList.toggle('on', searchInput.value.trim().length>0);
    timer = setTimeout(doSearch, 280);
});
dayFilter.addEventListener('change',  ()=>{ clearTimeout(timer); lastKey=''; doSearch(); });
roomFilter.addEventListener('change', ()=>{ clearTimeout(timer); lastKey=''; doSearch(); });

clearBtn.addEventListener('click',()=>{
    searchInput.value=''; clearBtn.classList.remove('on');
    lastKey=''; clearTimeout(timer); doSearch();
});

document.getElementById('clearAll').addEventListener('click',()=>{
    searchInput.value='';
    dayFilter.value='';
    roomFilter.value='';
    floorFilter.value='';
    activeFloor='';
    clearBtn.classList.remove('on');
    lastKey=''; clearTimeout(timer); doSearch();
});

function switchTab(id,btn){
    document.querySelectorAll('.tab-panel').forEach(p=>p.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
    document.getElementById('tab-'+id).classList.add('active');
    btn.classList.add('active');
}

// ── Image Modal ───────────────────────────────────────────────
function openImgModal(src, caption){
    document.getElementById('imgModalImg').src = src;
    document.getElementById('imgModalCaption').textContent = caption;
    document.getElementById('imgModal').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeImgModal(){
    document.getElementById('imgModal').classList.remove('open');
    document.body.style.overflow = '';
}
function closeModal(e){
    if(e.target === document.getElementById('imgModal')) closeImgModal();
}
document.addEventListener('keydown', e=>{ if(e.key==='Escape') closeImgModal(); });

// ── Initial load ──────────────────────────────────────────────
window.addEventListener('DOMContentLoaded',()=>{ lastKey='__init__'; doSearch(); });
</script>
<!-- IMAGE MODAL -->
<div class="img-modal-overlay" id="imgModal" onclick="closeModal(event)">
    <div class="img-modal-box" id="imgModalBox">
        <img id="imgModalImg" src="" alt="">
        <div class="img-modal-caption" id="imgModalCaption"></div>
        <button class="img-modal-close" onclick="closeImgModal()">✕</button>
    </div>
</div>

</body>
</html>