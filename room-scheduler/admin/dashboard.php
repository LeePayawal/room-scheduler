<?php
require_once '../includes/config.php';
requireAdmin();

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ../login.php');
    exit;
}

$pdo    = getDB();
$days   = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
$hours  = [];
for ($h = 6; $h <= 21; $h++) {
    $hours[] = sprintf('%02d:00', $h);
    $hours[] = sprintf('%02d:30', $h);
}
$hours[] = '22:00';

function formatHour($time) {
    list($h, $m) = explode(':', $time);
    $h = (int)$h;
    $ampm = $h >= 12 ? 'PM' : 'AM';
    $h12  = $h % 12;
    if ($h12 === 0) $h12 = 12;
    return sprintf('%d:%s %s', $h12, $m, $ampm);
}

$colors = [
    '#1a3a6b' => 'Navy Blue',
    '#c8a96e' => 'Gold',
    '#166534' => 'Forest Green',
    '#7c2d12' => 'Deep Red',
    '#1e40af' => 'Royal Blue',
    '#581c87' => 'Purple',
    '#0f766e' => 'Teal',
    '#92400e' => 'Amber',
];
$floors = [
    'Ground Floor' => '🏠 Ground Floor',
    '2nd Floor'    => '2️⃣ 2nd Floor',
    '3rd Floor'    => '3️⃣ 3rd Floor',
    '4th Floor'    => '4️⃣ 4th Floor',
];

$msg = ''; $msgType = '';

// preserved form values on error
$cid   = 0;   $subj  = ''; $inst  = ''; $sect  = '';
$day   = '';  $start = '07:00'; $end = '09:00'; $color = '#1a3a6b';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_room') {
        $name     = trim($_POST['room_name']   ?? '');
        $capacity = (int)($_POST['capacity']   ?? 40);
        $floor    = trim($_POST['floor']       ?? '');
        $desc     = trim($_POST['description'] ?? '');
        $features = trim($_POST['features']    ?? '');
        if (!$name) {
            $msg = 'Room name is required.'; $msgType = 'error';
        } else {
            try {
                $photo = handlePhotoUpload('room_photo');
                $pdo->prepare("INSERT INTO classrooms (name,capacity,floor,description,features,image_path) VALUES (?,?,?,?,?,?)")
                    ->execute([$name,$capacity,$floor,$desc,$features,$photo]);
                $msg = 'Room "'.htmlspecialchars($name).'" added successfully!';
                $msgType = 'success';
            } catch (Exception $e) {
                $msg = $e->getMessage(); $msgType = 'error';
            }
        }
    }

    if ($action === 'edit_room') {
        $rid      = (int)($_POST['room_id']    ?? 0);
        $name     = trim($_POST['room_name']   ?? '');
        $capacity = (int)($_POST['capacity']   ?? 40);
        $floor    = trim($_POST['floor']       ?? '');
        $desc     = trim($_POST['description'] ?? '');
        $features = trim($_POST['features']    ?? '');
        if (!$rid || !$name) {
            $msg = 'Room name is required.'; $msgType = 'error';
        } else {
            try {
                $newPhoto = handlePhotoUpload('room_photo');
                if ($newPhoto) {
                    $old = $pdo->prepare("SELECT image_path FROM classrooms WHERE id=?");
                    $old->execute([$rid]); $oldRow = $old->fetch();
                    if ($oldRow && $oldRow['image_path'] && file_exists(UPLOADS_DIR.$oldRow['image_path']))
                        unlink(UPLOADS_DIR.$oldRow['image_path']);
                    $pdo->prepare("UPDATE classrooms SET name=?,capacity=?,floor=?,description=?,features=?,image_path=? WHERE id=?")
                        ->execute([$name,$capacity,$floor,$desc,$features,$newPhoto,$rid]);
                } else {
                    $pdo->prepare("UPDATE classrooms SET name=?,capacity=?,floor=?,description=?,features=? WHERE id=?")
                        ->execute([$name,$capacity,$floor,$desc,$features,$rid]);
                }
                $msg = 'Room updated successfully!'; $msgType = 'success';
            } catch (Exception $e) {
                $msg = $e->getMessage(); $msgType = 'error';
            }
        }
    }

    if ($action === 'delete_room') {
        $rid = (int)($_POST['room_id'] ?? 0);
        $row = $pdo->prepare("SELECT image_path FROM classrooms WHERE id=?");
        $row->execute([$rid]); $r = $row->fetch();
        if ($r && $r['image_path'] && file_exists(UPLOADS_DIR.$r['image_path']))
            unlink(UPLOADS_DIR.$r['image_path']);
        $pdo->prepare("DELETE FROM classrooms WHERE id=?")->execute([$rid]);
        $msg = 'Room and all its schedules have been deleted.'; $msgType = 'success';
    }

    if ($action === 'add_schedule') {
        $cid   = (int)($_POST['classroom_id'] ?? 0);
        $subj  = trim($_POST['subject']       ?? '');
        $inst  = trim($_POST['instructor']    ?? '');
        $sect  = trim($_POST['section']       ?? '');
        $day   = $_POST['day_of_week']        ?? '';
        $start = $_POST['start_time']         ?? '07:00';
        $end   = $_POST['end_time']           ?? '09:00';
        $color = $_POST['color']              ?? '#1a3a6b';

        if (!$cid || !$subj || !$inst || !$sect || !$day || !$start || !$end) {
            $msg = 'All schedule fields are required.'; $msgType = 'error';
        } elseif ($start >= $end) {
            $msg = 'End time must be after start time.'; $msgType = 'error';
        } elseif (hasConflict($pdo, $cid, $day, $start, $end)) {
            $cx = $pdo->prepare("SELECT subject,section,start_time,end_time FROM schedules WHERE classroom_id=? AND day_of_week=? AND NOT(end_time<=? OR start_time>=?) LIMIT 1");
            $cx->execute([$cid,$day,$start,$end]); $c = $cx->fetch();
            $st = substr($c['start_time'],0,5); $et = substr($c['end_time'],0,5);
            $msg = "CONFLICT: Room already booked for <strong>".htmlspecialchars($c['subject'])."</strong> (".htmlspecialchars($c['section']).") from <strong>{$st}</strong> to <strong>{$et}</strong> on <strong>{$day}</strong>.";
            $msgType = 'error';
        } else {
            $pdo->prepare("INSERT INTO schedules (classroom_id,subject,instructor,section,day_of_week,start_time,end_time,color) VALUES (?,?,?,?,?,?,?,?)")
                ->execute([$cid,$subj,$inst,$sect,$day,$start,$end,$color]);
            $msg = 'Schedule added successfully!'; $msgType = 'success';
            $cid=0; $subj=''; $inst=''; $sect=''; $day=''; $start='07:00'; $end='09:00'; $color='#1a3a6b';
        }
    }

    if ($action === 'edit_schedule') {
        $id    = (int)($_POST['schedule_id']  ?? 0);
        $cid   = (int)($_POST['classroom_id'] ?? 0);
        $subj  = trim($_POST['subject']       ?? '');
        $inst  = trim($_POST['instructor']    ?? '');
        $sect  = trim($_POST['section']       ?? '');
        $day   = $_POST['day_of_week']        ?? '';
        $start = $_POST['start_time']         ?? '07:00';
        $end   = $_POST['end_time']           ?? '09:00';
        $color = $_POST['color']              ?? '#1a3a6b';

        if ($start >= $end) {
            $msg = 'End time must be after start time.'; $msgType = 'error';
        } elseif (hasConflict($pdo, $cid, $day, $start, $end, $id)) {
            $cx = $pdo->prepare("SELECT subject,section,start_time,end_time FROM schedules WHERE classroom_id=? AND day_of_week=? AND NOT(end_time<=? OR start_time>=?) AND id!=? LIMIT 1");
            $cx->execute([$cid,$day,$start,$end,$id]); $c = $cx->fetch();
            $st = substr($c['start_time'],0,5); $et = substr($c['end_time'],0,5);
            $msg = "CONFLICT: Room already booked for <strong>".htmlspecialchars($c['subject'])."</strong> (".htmlspecialchars($c['section']).") from <strong>{$st}</strong> to <strong>{$et}</strong> on <strong>{$day}</strong>.";
            $msgType = 'error';
        } else {
            $pdo->prepare("UPDATE schedules SET classroom_id=?,subject=?,instructor=?,section=?,day_of_week=?,start_time=?,end_time=?,color=? WHERE id=?")
                ->execute([$cid,$subj,$inst,$sect,$day,$start,$end,$color,$id]);
            $msg = 'Schedule updated successfully!'; $msgType = 'success';
        }
    }

    if ($action === 'delete_schedule') {
        $pdo->prepare("DELETE FROM schedules WHERE id=?")->execute([(int)($_POST['schedule_id'] ?? 0)]);
        $msg = 'Schedule deleted successfully.'; $msgType = 'success';
    }
}

// ── FETCH DATA ──────────────────────────────────────────────────
$classrooms = $pdo->query("SELECT * FROM classrooms ORDER BY name")->fetchAll();

$schedules = $pdo->query("
    SELECT s.*, c.name AS room_name, c.image_path, c.floor AS room_floor
    FROM schedules s
    JOIN classrooms c ON s.classroom_id = c.id
    ORDER BY FIELD(s.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'),
             s.start_time
")->fetchAll();

foreach ($schedules as &$s) {
    $s['start_time'] = substr($s['start_time'], 0, 5);
    $s['end_time']   = substr($s['end_time'],   0, 5);
}
unset($s);

$total_rooms  = (int)$pdo->query("SELECT COUNT(*) FROM classrooms")->fetchColumn();
$total_scheds = (int)$pdo->query("SELECT COUNT(*) FROM schedules")->fetchColumn();
$rooms_used   = (int)$pdo->query("SELECT COUNT(DISTINCT classroom_id) FROM schedules")->fetchColumn();
$rooms_free   = $total_rooms - $rooms_used;

$filter_room = (int)($_GET['room'] ?? 0);
$active_tab  = $_GET['tab'] ?? 'schedules';

$edit_sched = null;
if (isset($_GET['edit_s'])) {
    $es = $pdo->prepare("SELECT * FROM schedules WHERE id=?");
    $es->execute([(int)$_GET['edit_s']]);
    $edit_sched = $es->fetch();
    if ($edit_sched) {
        $edit_sched['start_time'] = substr($edit_sched['start_time'], 0, 5);
        $edit_sched['end_time']   = substr($edit_sched['end_time'],   0, 5);
    }
}
$edit_room = null;
if (isset($_GET['edit_r'])) {
    $er = $pdo->prepare("SELECT * FROM classrooms WHERE id=?");
    $er->execute([(int)$_GET['edit_r']]);
    $edit_room = $er->fetch();
}

// ── Form field values ───────────────────────────────────────────
$f_cid   = $edit_sched ? $edit_sched['classroom_id'] : $cid;
$f_subj  = $edit_sched ? $edit_sched['subject']      : $subj;
$f_inst  = $edit_sched ? $edit_sched['instructor']   : $inst;
$f_sect  = $edit_sched ? $edit_sched['section']      : $sect;
$f_day   = $edit_sched ? $edit_sched['day_of_week']  : $day;
$f_start = $edit_sched ? $edit_sched['start_time']   : $start;
$f_end   = $edit_sched ? $edit_sched['end_time']     : $end;
$f_color = $edit_sched ? $edit_sched['color']        : $color;

// ── Day color map ───────────────────────────────────────────────
$day_colors = [
    'Monday'    => ['bg'=>'rgba(59,130,246,.13)',  'text'=>'#93c5fd', 'border'=>'rgba(59,130,246,.28)'],
    'Tuesday'   => ['bg'=>'rgba(168,85,247,.13)',  'text'=>'#d8b4fe', 'border'=>'rgba(168,85,247,.28)'],
    'Wednesday' => ['bg'=>'rgba(20,184,166,.13)',  'text'=>'#5eead4', 'border'=>'rgba(20,184,166,.28)'],
    'Thursday'  => ['bg'=>'rgba(245,158,11,.13)',  'text'=>'#fcd34d', 'border'=>'rgba(245,158,11,.28)'],
    'Friday'    => ['bg'=>'rgba(239,68,68,.13)',   'text'=>'#fca5a5', 'border'=>'rgba(239,68,68,.28)'],
    'Saturday'  => ['bg'=>'rgba(34,197,94,.13)',   'text'=>'#86efac', 'border'=>'rgba(34,197,94,.28)'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard – HCC Room Scheduler</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Mulish:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
:root {
    --navy:#0d1f42; --navy2:#1a3a6b; --navy3:#0a1628;
    --gold:#c8a96e; --gold2:#e8c98a; --white:#fff;
    --gray:rgba(255,255,255,.62); --gray2:rgba(255,255,255,.35);
    --border:rgba(200,169,110,.18); --sb:265px;
}
html { scroll-behavior:smooth; }
body { font-family:'Mulish',sans-serif; background:#060d1f; color:var(--white); min-height:100vh; }
.layout { display:flex; min-height:100vh; }

/* SIDEBAR */
.sidebar { width:var(--sb); flex-shrink:0; background:var(--navy); border-right:1px solid var(--border); display:flex; flex-direction:column; position:fixed; top:0; bottom:0; overflow-y:auto; z-index:100; }
.sb-logo { padding:1.6rem 1.5rem 1.4rem; border-bottom:1px solid rgba(200,169,110,.1); display:flex; align-items:center; gap:12px; }
.sb-icon { width:46px; height:46px; border-radius:50%; flex-shrink:0; background:#fff; overflow:hidden; display:flex; align-items:center; justify-content:center; border:2px solid rgba(200,169,110,.4); }
.sb-icon img { width:100%; height:100%; object-fit:cover; border-radius:50%; }
.sb-logo h2 { font-family:'Playfair Display',serif; font-size:.9rem; color:var(--gold); line-height:1.2; }
.sb-logo p  { font-size:.63rem; color:var(--gray2); margin-top:2px; }
.sb-section { padding:1.2rem 1.5rem .4rem; font-size:.63rem; color:rgba(255,255,255,.2); letter-spacing:2px; text-transform:uppercase; font-weight:700; }
.sb-nav a { display:flex; align-items:center; gap:10px; padding:.7rem 1.5rem; color:var(--gray2); text-decoration:none; font-size:.86rem; font-weight:500; border-left:3px solid transparent; transition:all .2s; }
.sb-nav a:hover, .sb-nav a.active { color:var(--gold); background:rgba(200,169,110,.07); border-left-color:var(--gold); }
.sb-bottom { margin-top:auto; padding:1.3rem 1.5rem; border-top:1px solid rgba(200,169,110,.08); font-size:.78rem; color:var(--gray2); }
.sb-bottom strong { color:var(--gold); }
.sb-bottom a { display:inline-flex; align-items:center; gap:5px; color:rgba(220,38,38,.75); text-decoration:none; font-size:.82rem; font-weight:700; margin-top:.5rem; transition:color .2s; }
.sb-bottom a:hover { color:#f87171; }
.db-badge { display:inline-flex; align-items:center; gap:6px; background:rgba(34,197,94,.08); border:1px solid rgba(34,197,94,.2); color:#86efac; padding:.28rem .85rem; border-radius:20px; font-size:.73rem; font-weight:700; }

/* MAIN */
.main { margin-left:var(--sb); flex:1; display:flex; flex-direction:column; }
.topbar { background:rgba(10,22,40,.94); backdrop-filter:blur(14px); border-bottom:1px solid rgba(200,169,110,.1); padding:1rem 2rem; display:flex; align-items:center; justify-content:space-between; position:sticky; top:0; z-index:50; }
.topbar h1 { font-family:'Playfair Display',serif; color:var(--gold); font-size:1.3rem; }
.topbar p  { font-size:.78rem; color:var(--gray2); margin-top:2px; }
.admin-pill { background:rgba(200,169,110,.1); border:1px solid var(--border); color:var(--gold); padding:.3rem .9rem; border-radius:20px; font-size:.74rem; font-weight:700; }
.content { padding:2rem; flex:1; }

/* STATS */
.stats-row { display:grid; grid-template-columns:repeat(auto-fit,minmax(155px,1fr)); gap:1rem; margin-bottom:2rem; }
.stat-box { background:rgba(26,58,107,.35); border:1px solid rgba(200,169,110,.1); border-radius:10px; padding:1.2rem; display:flex; align-items:center; gap:1rem; transition:all .3s; }
.stat-box:hover { border-color:var(--border); }
.stat-icon { font-size:1.9rem; }
.stat-num  { font-family:'Playfair Display',serif; font-size:1.9rem; color:var(--gold); line-height:1; }
.stat-lbl  { font-size:.7rem; color:var(--gray2); text-transform:uppercase; letter-spacing:1px; margin-top:3px; }

/* TABS */
.page-tabs { display:flex; gap:.3rem; margin-bottom:2rem; flex-wrap:wrap; }
.ptab { padding:.6rem 1.4rem; background:rgba(26,58,107,.2); border:1px solid rgba(200,169,110,.1); border-radius:7px; color:var(--gray2); font-size:.86rem; font-weight:600; cursor:pointer; text-decoration:none; transition:all .2s; }
.ptab:hover { border-color:var(--border); color:var(--gold); }
.ptab.active { background:rgba(200,169,110,.12); border-color:rgba(200,169,110,.35); color:var(--gold); }

/* TWO COL */
.two-col { display:grid; grid-template-columns:1fr 1.6fr; gap:1.5rem; margin-bottom:2rem; }

/* CARD */
.card { background:rgba(13,31,66,.55); border:1px solid rgba(200,169,110,.1); border-radius:12px; overflow:hidden; }
.card.edit-mode  { border-color:rgba(232,201,138,.4); }
.card.error-mode { border-color:rgba(220,38,38,.4); }
.card-head { background:rgba(26,58,107,.45); border-bottom:1px solid rgba(200,169,110,.08); padding:.9rem 1.4rem; display:flex; align-items:center; justify-content:space-between; }
.card-head h3 { font-family:'Playfair Display',serif; color:var(--gold); font-size:1rem; display:flex; align-items:center; gap:7px; }
.card-body { padding:1.5rem; }

/* FORM */
.fg { margin-bottom:1.1rem; }
.fg label { display:block; font-size:.72rem; color:var(--gray2); font-weight:700; letter-spacing:.7px; text-transform:uppercase; margin-bottom:.38rem; }
.fg input, .fg select, .fg textarea { width:100%; padding:.68rem .95rem; background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.09); border-radius:7px; color:#fff; font-size:.9rem; font-family:'Mulish',sans-serif; outline:none; transition:all .2s; resize:vertical; }
.fg input:focus, .fg select:focus, .fg textarea:focus { border-color:rgba(200,169,110,.4); background:rgba(255,255,255,.08); box-shadow:0 0 0 3px rgba(200,169,110,.08); }
.fg select option { background:#1a3a6b; }
.fg input::placeholder, .fg textarea::placeholder { color:rgba(255,255,255,.22); }
.two-in { display:grid; grid-template-columns:1fr 1fr; gap:.8rem; }
.upload-area { border:2px dashed rgba(200,169,110,.25); border-radius:8px; padding:1.2rem; text-align:center; cursor:pointer; transition:all .2s; position:relative; overflow:hidden; }
.upload-area:hover { border-color:rgba(200,169,110,.55); background:rgba(200,169,110,.04); }
.upload-area input[type=file] { position:absolute; inset:0; opacity:0; cursor:pointer; width:100%; height:100%; }
.upload-icon { font-size:2rem; margin-bottom:.4rem; opacity:.45; }
.upload-text { font-size:.82rem; color:var(--gray2); }
.upload-text strong { color:var(--gold); }
.preview-img { width:100%; height:120px; object-fit:cover; border-radius:6px; margin-top:.8rem; display:none; }
.current-photo { display:flex; align-items:center; gap:.8rem; margin-top:.6rem; }
.current-photo img { width:58px; height:44px; object-fit:cover; border-radius:5px; border:1px solid var(--border); }
.current-photo span { font-size:.78rem; color:var(--gray2); }
.btn-submit { width:100%; padding:.82rem; background:linear-gradient(135deg,var(--gold),var(--gold2)); color:var(--navy); font-weight:700; font-size:.92rem; border:none; border-radius:7px; cursor:pointer; font-family:'Mulish',sans-serif; letter-spacing:.3px; transition:all .3s; margin-top:.5rem; }
.btn-submit:hover { transform:translateY(-2px); box-shadow:0 8px 22px rgba(200,169,110,.4); }
.btn-cancel { display:block; text-align:center; margin-top:.6rem; color:var(--gray2); font-size:.83rem; text-decoration:none; transition:color .2s; }
.btn-cancel:hover { color:var(--gold); }

/* ═══════════════════════════════════════════
   REDESIGNED SCHEDULE TABLE
   ═══════════════════════════════════════════ */

/* Wrapper card for the full schedules panel */
.sched-panel {
    background: rgba(13,31,66,.55);
    border: 1px solid rgba(200,169,110,.12);
    border-radius: 14px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

/* Panel header */
.sched-panel-header {
    background: linear-gradient(135deg, rgba(26,58,107,.7) 0%, rgba(13,31,66,.8) 100%);
    border-bottom: 1px solid rgba(200,169,110,.12);
    padding: 1.1rem 1.5rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
}

.sched-panel-title {
    display: flex;
    align-items: center;
    gap: 10px;
}
.sched-panel-title h3 {
    font-family: 'Playfair Display', serif;
    color: var(--gold);
    font-size: 1.05rem;
    font-weight: 700;
    letter-spacing: .3px;
}
.sched-count-badge {
    background: rgba(200,169,110,.12);
    border: 1px solid rgba(200,169,110,.22);
    color: var(--gold2);
    font-size: .7rem;
    font-weight: 700;
    padding: .2rem .6rem;
    border-radius: 20px;
    letter-spacing: .5px;
}

.sched-panel-controls {
    display: flex;
    align-items: center;
    gap: .6rem;
}

.filter-sel {
    padding: .4rem .75rem;
    background: rgba(255,255,255,.05);
    border: 1px solid rgba(200,169,110,.18);
    border-radius: 7px;
    color: #fff;
    font-size: .8rem;
    font-family: 'Mulish', sans-serif;
    outline: none;
    cursor: pointer;
    transition: all .2s;
}
.filter-sel:focus { border-color: rgba(200,169,110,.45); }
.filter-sel option { background: #1a3a6b; }

/* Scrollable table area */
.tbl-wrap {
    overflow-x: auto;
    overflow-y: auto;
    max-height: 560px;
    flex: 1;
}
.tbl-wrap::-webkit-scrollbar { width: 5px; height: 5px; }
.tbl-wrap::-webkit-scrollbar-track { background: rgba(255,255,255,.03); }
.tbl-wrap::-webkit-scrollbar-thumb { background: rgba(200,169,110,.25); border-radius: 10px; }

/* Table */
.sch-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: .85rem;
}

/* Sticky header */
.sch-table thead tr th {
    background: rgba(10,20,45,.85);
    backdrop-filter: blur(8px);
    position: sticky;
    top: 0;
    z-index: 10;
    padding: .85rem 1.1rem;
    text-align: left;
    font-size: .67rem;
    font-weight: 700;
    letter-spacing: 1.2px;
    text-transform: uppercase;
    color: rgba(200,169,110,.7);
    border-bottom: 2px solid rgba(200,169,110,.15);
    white-space: nowrap;
    user-select: none;
}
.sch-table thead tr th:first-child { padding-left: 1.4rem; }
.sch-table thead tr th:last-child  { padding-right: 1.4rem; text-align: center; }

/* Column widths */
.col-no    { width: 44px; }
.col-room  { width: 190px; }
.col-subj  { min-width: 160px; }
.col-inst  { min-width: 140px; }
.col-sect  { width: 110px; }
.col-day   { width: 110px; }
.col-time  { width: 165px; }
.col-act   { width: 88px; }

/* Body rows */
.sch-table tbody tr {
    transition: background .15s;
}
.sch-table tbody tr:hover td {
    background: rgba(200,169,110,.045);
}

.sch-table tbody td {
    padding: .88rem 1.1rem;
    border-bottom: 1px solid rgba(255,255,255,.042);
    vertical-align: middle;
    color: rgba(255,255,255,.88);
}
.sch-table tbody tr:last-child td { border-bottom: none; }
.sch-table tbody td:first-child { padding-left: 1.4rem; }
.sch-table tbody td:last-child  { padding-right: 1.4rem; }

/* Row number */
.row-no {
    font-size: .72rem;
    color: rgba(200,169,110,.4);
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    letter-spacing: .5px;
}

/* Room cell */
.room-cell { display: flex; align-items: center; gap: 10px; }
.room-thumb {
    width: 46px;
    height: 34px;
    object-fit: cover;
    border-radius: 5px;
    border: 1px solid rgba(200,169,110,.18);
    flex-shrink: 0;
    display: block;
}
.room-cell-info { display: flex; flex-direction: column; gap: 3px; }
.room-cell-name { font-weight: 700; font-size: .84rem; color: #fff; line-height: 1.2; }
.room-cell-floor {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    font-size: .67rem;
    font-weight: 700;
    color: #93c5fd;
    background: rgba(59,130,246,.1);
    border: 1px solid rgba(59,130,246,.18);
    padding: .08rem .42rem;
    border-radius: 8px;
    width: fit-content;
}

/* Subject cell */
.subj-cell { display: flex; align-items: center; gap: 8px; }
.color-bar {
    width: 3px;
    height: 32px;
    border-radius: 3px;
    flex-shrink: 0;
}
.subj-name {
    font-weight: 700;
    font-size: .87rem;
    color: #fff;
    line-height: 1.3;
}

/* Instructor cell */
.inst-cell {
    display: flex;
    align-items: center;
    gap: 7px;
    color: rgba(255,255,255,.68);
    font-size: .84rem;
}
.inst-avatar {
    width: 26px;
    height: 26px;
    border-radius: 50%;
    background: linear-gradient(135deg, rgba(200,169,110,.3), rgba(26,58,107,.6));
    border: 1px solid rgba(200,169,110,.25);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: .7rem;
    font-weight: 700;
    color: var(--gold2);
    flex-shrink: 0;
    text-transform: uppercase;
}

/* Section badge */
.section-badge {
    display: inline-flex;
    align-items: center;
    background: rgba(200,169,110,.1);
    border: 1px solid rgba(200,169,110,.22);
    color: var(--gold2);
    padding: .22rem .65rem;
    border-radius: 6px;
    font-size: .74rem;
    font-weight: 700;
    letter-spacing: .4px;
    font-family: 'Mulish', sans-serif;
    white-space: nowrap;
}

/* Day badge */
.day-badge {
    display: inline-flex;
    align-items: center;
    padding: .25rem .7rem;
    border-radius: 6px;
    font-size: .74rem;
    font-weight: 700;
    letter-spacing: .3px;
    white-space: nowrap;
    border: 1px solid transparent;
}

/* Time cell */
.time-cell {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.time-range {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: .83rem;
    font-weight: 700;
    color: #fff;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}
.time-sep {
    width: 14px;
    height: 1px;
    background: rgba(255,255,255,.25);
    flex-shrink: 0;
}
.time-duration {
    font-size: .68rem;
    color: rgba(255,255,255,.35);
    font-variant-numeric: tabular-nums;
    letter-spacing: .3px;
}

/* Action buttons */
.act-btns { display: flex; gap: 5px; justify-content: center; }
.btn-edit {
    background: rgba(200,169,110,.1);
    border: 1px solid rgba(200,169,110,.2);
    color: var(--gold);
    padding: .3rem .62rem;
    border-radius: 6px;
    font-size: .72rem;
    cursor: pointer;
    font-family: 'Mulish', sans-serif;
    transition: all .2s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 3px;
    font-weight: 600;
}
.btn-edit:hover { background: rgba(200,169,110,.22); border-color: rgba(200,169,110,.4); }
.btn-del {
    background: rgba(220,38,38,.09);
    border: 1px solid rgba(220,38,38,.2);
    color: #f87171;
    padding: .3rem .62rem;
    border-radius: 6px;
    font-size: .72rem;
    cursor: pointer;
    font-family: 'Mulish', sans-serif;
    transition: all .2s;
    display: inline-flex;
    align-items: center;
    gap: 3px;
    font-weight: 600;
}
.btn-del:hover { background: rgba(220,38,38,.22); border-color: rgba(220,38,38,.4); }

/* Empty state */
.empty-state {
    padding: 4rem 2rem;
    text-align: center;
    color: rgba(255,255,255,.3);
}
.empty-state-icon { font-size: 3rem; opacity: .35; margin-bottom: 1rem; display: block; }
.empty-state p { font-size: .9rem; }

/* Panel footer summary bar */
.sched-panel-footer {
    background: rgba(10,20,45,.5);
    border-top: 1px solid rgba(200,169,110,.08);
    padding: .65rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 1.5rem;
    font-size: .72rem;
    color: rgba(255,255,255,.28);
    flex-wrap: wrap;
}
.footer-stat { display: flex; align-items: center; gap: 5px; }
.footer-stat strong { color: rgba(200,169,110,.65); }

/* ROOMS GRID */
.rooms-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(255px,1fr)); gap:1.3rem; }
.room-card { background:rgba(13,31,66,.55); border:1px solid rgba(200,169,110,.1); border-radius:11px; overflow:hidden; transition:all .3s; }
.room-card:hover { border-color:rgba(200,169,110,.35); transform:translateY(-3px); box-shadow:0 12px 35px rgba(0,0,0,.3); }
.room-card-img { width:100%; height:148px; object-fit:cover; display:block; }
.room-card-body { padding:1.1rem; }
.room-card-name { font-family:'Playfair Display',serif; color:var(--gold); font-size:1.05rem; margin-bottom:.35rem; }
.room-card-meta { font-size:.78rem; color:var(--gray2); margin-bottom:.5rem; }
.rtag { background:rgba(200,169,110,.09); color:var(--gold2); padding:.12rem .5rem; border-radius:10px; font-size:.68rem; border:1px solid rgba(200,169,110,.12); display:inline-block; margin:.15rem .1rem 0 0; }
.room-card-actions { display:flex; gap:.5rem; margin-top:.8rem; padding-top:.8rem; border-top:1px solid rgba(255,255,255,.05); }
.room-card-actions a, .room-card-actions button { flex:1; text-align:center; padding:.4rem; border-radius:5px; font-size:.75rem; font-weight:600; cursor:pointer; font-family:'Mulish',sans-serif; text-decoration:none; transition:all .2s; }
.no-rooms { text-align:center; padding:4.5rem 2rem; }
.no-rooms-icon { font-size:4rem; opacity:.3; margin-bottom:1rem; }
.no-rooms h3 { font-family:'Playfair Display',serif; color:var(--gold); margin-bottom:.5rem; }
.no-rooms p  { color:var(--gray2); font-size:.88rem; }

/* MODAL */
.modal-overlay { position:fixed; inset:0; z-index:9000; background:rgba(0,0,0,.75); backdrop-filter:blur(6px); display:flex; align-items:center; justify-content:center; padding:1rem; opacity:0; pointer-events:none; transition:opacity .25s; }
.modal-overlay.open { opacity:1; pointer-events:all; }
.modal { background:linear-gradient(160deg,rgba(13,31,66,.98),rgba(10,22,40,.98)); border:1px solid rgba(200,169,110,.22); border-radius:16px; width:100%; max-width:460px; box-shadow:0 40px 100px rgba(0,0,0,.7); transform:translateY(20px) scale(.97); transition:transform .25s; overflow:hidden; }
.modal-overlay.open .modal { transform:translateY(0) scale(1); }
.modal-header { padding:1.4rem 1.6rem 1.2rem; border-bottom:1px solid rgba(200,169,110,.1); display:flex; align-items:center; gap:12px; }
.modal-icon { width:46px; height:46px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.4rem; flex-shrink:0; }
.modal-icon.success { background:rgba(34,197,94,.12);  border:1px solid rgba(34,197,94,.25); }
.modal-icon.error   { background:rgba(220,38,38,.12);  border:1px solid rgba(220,38,38,.25); }
.modal-icon.warning { background:rgba(234,179,8,.12);  border:1px solid rgba(234,179,8,.25); }
.modal-icon.info    { background:rgba(59,130,246,.12); border:1px solid rgba(59,130,246,.25); }
.modal-title { font-family:'Playfair Display',serif; font-size:1.15rem; }
.modal-title.success { color:#86efac; }
.modal-title.error   { color:#fca5a5; }
.modal-title.warning { color:#fde68a; }
.modal-title.info    { color:#93c5fd; }
.modal-body { padding:1.3rem 1.6rem; color:var(--gray); font-size:.93rem; line-height:1.75; }
.modal-body strong { color:var(--white); }
.modal-footer { padding:1rem 1.6rem 1.4rem; display:flex; gap:.7rem; justify-content:flex-end; }
.modal-btn { padding:.62rem 1.4rem; border-radius:7px; font-size:.88rem; font-weight:700; cursor:pointer; font-family:'Mulish',sans-serif; border:none; transition:all .2s; display:inline-flex; align-items:center; gap:6px; text-decoration:none; }
.modal-btn.primary   { background:linear-gradient(135deg,var(--gold),var(--gold2)); color:var(--navy); }
.modal-btn.primary:hover { transform:translateY(-1px); box-shadow:0 6px 18px rgba(200,169,110,.4); }
.modal-btn.danger    { background:rgba(220,38,38,.15); border:1px solid rgba(220,38,38,.3); color:#f87171; }
.modal-btn.danger:hover { background:rgba(220,38,38,.3); }
.modal-btn.secondary { background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.1); color:var(--gray2); }
.modal-btn.secondary:hover { background:rgba(255,255,255,.1); color:#fff; }
.modal-progress { height:3px; background:rgba(255,255,255,.06); }
.modal-progress-bar { height:100%; width:100%; background:linear-gradient(90deg,var(--gold),var(--gold2)); transform-origin:left; }
@keyframes shrink { from{transform:scaleX(1);} to{transform:scaleX(0);} }

/* TOAST */
.toast-stack { position:fixed; bottom:1.5rem; right:1.5rem; z-index:9500; display:flex; flex-direction:column; gap:.6rem; pointer-events:none; }
.toast { background:rgba(13,31,66,.97); border-radius:10px; padding:.85rem 1.2rem; font-size:.86rem; font-weight:600; display:flex; align-items:center; gap:10px; min-width:260px; max-width:360px; box-shadow:0 8px 32px rgba(0,0,0,.5); border-left:4px solid var(--gold); transform:translateX(120%); transition:transform .3s; pointer-events:all; }
.toast.show { transform:translateX(0); }
.toast.success { border-left-color:#22c55e; }
.toast.error   { border-left-color:#ef4444; }
.toast.warning { border-left-color:#eab308; }

@media(max-width:1050px) { .two-col { grid-template-columns:1fr; } }
@media(max-width:700px)  { .sidebar{display:none;} .main{margin-left:0;} .content{padding:1.2rem;} }
</style>
</head>
<body>
<div class="layout">

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sb-logo">
        <div class="sb-icon"><img src="../hcc-logo.png" alt="HCC"></div>
        <div><h2>Holy Cross College</h2><p>Admin Dashboard</p></div>
    </div>
    <nav class="sb-nav">
        <div class="sb-section">Manage</div>
        <a href="?tab=schedules" class="<?= $active_tab==='schedules'?'active':'' ?>">🗓 &nbsp;Schedules</a>
        <a href="?tab=rooms"     class="<?= $active_tab==='rooms'    ?'active':'' ?>">🏫 &nbsp;Rooms</a>
        <div class="sb-section">Public Views</div>
        <a href="../viewer.php" target="_blank">👁 &nbsp;Schedule Viewer</a>
        <a href="../index.php"  target="_blank">🏠 &nbsp;School Homepage</a>
    </nav>
    <div class="sb-bottom">
        Signed in as <strong>Administrator</strong><br>
        <span class="db-badge" style="margin-top:.5rem;">🟢 MySQL Connected</span><br>
        <a href="?logout=1" onclick="return confirmLogout(event)">⟵ Sign Out</a>
    </div>
</aside>

<!-- MAIN -->
<div class="main">
    <div class="topbar">
        <div>
            <h1>Admin Dashboard</h1>
            <p>Holy Cross College · Classroom Scheduling</p>
        </div>
        <span class="admin-pill">👤 Administrator</span>
    </div>

    <div class="content">

        <div class="stats-row">
            <div class="stat-box"><span class="stat-icon">🏫</span><div><div class="stat-num"><?= $total_rooms ?></div><div class="stat-lbl">Total Rooms</div></div></div>
            <div class="stat-box"><span class="stat-icon">📋</span><div><div class="stat-num"><?= $total_scheds ?></div><div class="stat-lbl">Total Schedules</div></div></div>
            <div class="stat-box"><span class="stat-icon">📌</span><div><div class="stat-num"><?= $rooms_used ?></div><div class="stat-lbl">Rooms With Classes</div></div></div>
            <div class="stat-box"><span class="stat-icon">✅</span><div><div class="stat-num"><?= $rooms_free ?></div><div class="stat-lbl">Free Rooms</div></div></div>
        </div>

        <div class="page-tabs">
            <a href="?tab=schedules" class="ptab <?= $active_tab==='schedules'?'active':'' ?>">🗓 Manage Schedules</a>
            <a href="?tab=rooms"     class="ptab <?= $active_tab==='rooms'    ?'active':'' ?>">🏫 Manage Rooms</a>
        </div>


        <!-- ════════════ TAB: SCHEDULES ════════════ -->
        <?php if ($active_tab === 'schedules'): ?>
        <?php if (empty($classrooms)): ?>
        <div class="no-rooms">
            <div class="no-rooms-icon">🏫</div>
            <h3>No Rooms Yet</h3>
            <p>Add at least one room before creating schedules.</p>
            <a href="?tab=rooms" style="display:inline-block;margin-top:1rem;padding:.7rem 1.6rem;background:var(--gold);color:var(--navy);border-radius:7px;font-weight:700;text-decoration:none;">➕ Add a Room First</a>
        </div>
        <?php else: ?>

        <div class="two-col" id="sched-form">
            <!-- SCHEDULE FORM -->
            <div class="card <?= $edit_sched ? 'edit-mode' : ($msgType==='error' && $active_tab==='schedules' && !$edit_sched ? 'error-mode' : '') ?>">
                <div class="card-head">
                    <h3><?= $edit_sched ? '✏️ Edit Schedule' : '➕ New Schedule' ?></h3>
                    <?php if($edit_sched): ?>
                    <a href="?tab=schedules" style="font-size:.78rem;color:var(--gray2);text-decoration:none;">✕ Cancel</a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <form method="POST" action="dashboard.php?tab=schedules">
                        <input type="hidden" name="action" value="<?= $edit_sched?'edit_schedule':'add_schedule' ?>">
                        <?php if($edit_sched): ?>
                        <input type="hidden" name="schedule_id" value="<?= $edit_sched['id'] ?>">
                        <?php endif; ?>

                        <div class="fg">
                            <label>Room *</label>
                            <select name="classroom_id" required>
                                <option value="">— Select a Room —</option>
                                <?php foreach($classrooms as $r): ?>
                                <option value="<?= $r['id'] ?>" <?= $f_cid==$r['id']?'selected':'' ?>>
                                    <?= htmlspecialchars($r['name']) ?>
                                    <?= $r['floor'] ? ' · '.htmlspecialchars($r['floor']) : '' ?>
                                    (Cap: <?= $r['capacity'] ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="fg">
                            <label>Subject / Course *</label>
                            <input type="text" name="subject" required placeholder="e.g. Mathematics 101" value="<?= htmlspecialchars($f_subj) ?>">
                        </div>
                        <div class="fg">
                            <label>Instructor *</label>
                            <input type="text" name="instructor" required placeholder="e.g. Mr. Santos" value="<?= htmlspecialchars($f_inst) ?>">
                        </div>
                        <div class="fg">
                            <label>Section *</label>
                            <input type="text" name="section" required placeholder="e.g. BSIT-1A" value="<?= htmlspecialchars($f_sect) ?>">
                        </div>
                        <div class="fg">
                            <label>Day of Week *</label>
                            <select name="day_of_week" required>
                                <option value="">— Select Day —</option>
                                <?php foreach($days as $d): ?>
                                <option value="<?= $d ?>" <?= $f_day===$d?'selected':'' ?>><?= $d ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="two-in">
                            <div class="fg">
                                <label>Start Time *</label>
                                <select name="start_time" required>
                                    <?php foreach($hours as $h): ?>
                                    <option value="<?= $h ?>" <?= $f_start===$h?'selected':'' ?>><?= formatHour($h) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="fg">
                                <label>End Time *</label>
                                <select name="end_time" required>
                                    <?php foreach($hours as $h): ?>
                                    <option value="<?= $h ?>" <?= $f_end===$h?'selected':'' ?>><?= formatHour($h) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="fg">
                            <label>Color Label</label>
                            <select name="color">
                                <?php foreach($colors as $hex=>$name): ?>
                                <option value="<?= $hex ?>" <?= $f_color===$hex?'selected':'' ?>><?= $name ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn-submit"><?= $edit_sched ? '💾 Save Changes' : '➕ Add Schedule' ?></button>
                        <?php if($edit_sched): ?>
                        <a href="?tab=schedules" class="btn-cancel">Cancel editing</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- ══════════════════════════════════════
                 REDESIGNED ALL SCHEDULES PANEL
                 ══════════════════════════════════════ -->
            <?php
                $shown_count = 0;
                foreach ($schedules as $s) {
                    if ($filter_room && $s['classroom_id'] != $filter_room) continue;
                    $shown_count++;
                }
                // Compute unique days/rooms shown
                $shown_days  = [];
                $shown_rooms = [];
                foreach ($schedules as $s) {
                    if ($filter_room && $s['classroom_id'] != $filter_room) continue;
                    $shown_days[$s['day_of_week']] = true;
                    $shown_rooms[$s['classroom_id']] = true;
                }
            ?>
            <div class="sched-panel">
                <!-- Panel Header -->
                <div class="sched-panel-header">
                    <div class="sched-panel-title">
                        <h3>📋 Class Schedule Registry</h3>
                        <span class="sched-count-badge"><?= $shown_count ?> RECORD<?= $shown_count!=1?'S':'' ?></span>
                    </div>
                    <div class="sched-panel-controls">
                        <select class="filter-sel" onchange="filterRoom(this.value)">
                            <option value="">All Rooms</option>
                            <?php foreach($classrooms as $r): ?>
                            <option value="<?= $r['id'] ?>" <?= $filter_room==$r['id']?'selected':'' ?>><?= htmlspecialchars($r['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Table -->
                <div class="tbl-wrap">
                    <table class="sch-table">
                        <thead>
                            <tr>
                                <th class="col-no">#</th>
                                <th class="col-room">Room</th>
                                <th class="col-subj">Subject / Course</th>
                                <th class="col-inst">Instructor</th>
                                <th class="col-sect">Section</th>
                                <th class="col-day">Day</th>
                                <th class="col-time">Time</th>
                                <th class="col-act">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $rowNum = 0; foreach($schedules as $s):
                                if($filter_room && $s['classroom_id']!=$filter_room) continue;
                                $rowNum++;

                                // Instructor initials
                                $parts    = explode(' ', trim($s['instructor']));
                                $initials = '';
                                foreach ($parts as $p) { if ($p) $initials .= strtoupper($p[0]); }
                                $initials = substr($initials, 0, 2);

                                // Duration in minutes
                                $st_parts = explode(':', $s['start_time']);
                                $et_parts = explode(':', $s['end_time']);
                                $dur_min  = ((int)$et_parts[0]*60 + (int)$et_parts[1]) - ((int)$st_parts[0]*60 + (int)$st_parts[1]);
                                $dur_str  = $dur_min >= 60
                                    ? floor($dur_min/60).'h '.($dur_min%60 ? ($dur_min%60).'m' : '')
                                    : $dur_min.'m';
                                $dur_str  = rtrim($dur_str);

                                // Day color
                                $dc = $day_colors[$s['day_of_week']] ?? ['bg'=>'rgba(200,169,110,.1)','text'=>'#c8a96e','border'=>'rgba(200,169,110,.2)'];
                            ?>
                            <tr>
                                <!-- # -->
                                <td><span class="row-no"><?= str_pad($rowNum, 2, '0', STR_PAD_LEFT) ?></span></td>

                                <!-- Room -->
                                <td>
                                    <div class="room-cell">
                                        <img class="room-thumb"
                                             src="../<?= roomImgSrc($s['image_path']??'') ?>"
                                             alt="<?= htmlspecialchars($s['room_name']) ?>"
                                             loading="lazy">
                                        <div class="room-cell-info">
                                            <span class="room-cell-name"><?= htmlspecialchars($s['room_name']) ?></span>
                                            <?php if(!empty($s['room_floor'])): ?>
                                            <span class="room-cell-floor">🏢 <?= htmlspecialchars($s['room_floor']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>

                                <!-- Subject -->
                                <td>
                                    <div class="subj-cell">
                                        <div class="color-bar" style="background:<?= htmlspecialchars($s['color']) ?>"></div>
                                        <span class="subj-name"><?= htmlspecialchars($s['subject']) ?></span>
                                    </div>
                                </td>

                                <!-- Instructor -->
                                <td>
                                    <div class="inst-cell">
                                        <div class="inst-avatar"><?= htmlspecialchars($initials) ?></div>
                                        <?= htmlspecialchars($s['instructor']) ?>
                                    </div>
                                </td>

                                <!-- Section -->
                                <td>
                                    <span class="section-badge"><?= htmlspecialchars($s['section']) ?></span>
                                </td>

                                <!-- Day -->
                                <td>
                                    <span class="day-badge"
                                          style="background:<?= $dc['bg'] ?>;color:<?= $dc['text'] ?>;border-color:<?= $dc['border'] ?>">
                                        <?= htmlspecialchars($s['day_of_week']) ?>
                                    </span>
                                </td>

                                <!-- Time -->
                                <td>
                                    <div class="time-cell">
                                        <div class="time-range">
                                            <span><?= formatHour($s['start_time']) ?></span>
                                            <span class="time-sep"></span>
                                            <span><?= formatHour($s['end_time']) ?></span>
                                        </div>
                                        <span class="time-duration">⏱ <?= $dur_str ?></span>
                                    </div>
                                </td>

                                <!-- Actions -->
                                <td>
                                    <div class="act-btns">
                                        <a class="btn-edit"
                                           href="?tab=schedules&edit_s=<?= $s['id'] ?>#sched-form"
                                           title="Edit">✏</a>
                                        <button class="btn-del"
                                                onclick="confirmDeleteSchedule(<?= $s['id'] ?>,'<?= htmlspecialchars(addslashes($s['subject'])) ?>','<?= htmlspecialchars(addslashes($s['section'])) ?>')"
                                                title="Delete">🗑</button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>

                            <?php if($rowNum === 0): ?>
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <span class="empty-state-icon">🗓</span>
                                        <p>No schedules found. Add one using the form on the left.</p>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Panel Footer Summary -->
                <div class="sched-panel-footer">
                    <span class="footer-stat">📋 <strong><?= $shown_count ?></strong> schedule<?= $shown_count!=1?'s':'' ?></span>
                    <span class="footer-stat">📅 <strong><?= count($shown_days) ?></strong> day<?= count($shown_days)!=1?'s':'' ?></span>
                    <span class="footer-stat">🏫 <strong><?= count($shown_rooms) ?></strong> room<?= count($shown_rooms)!=1?'s':'' ?></span>
                    <?php if($filter_room): ?>
                    <span class="footer-stat" style="margin-left:auto;">
                        <a href="?tab=schedules" style="color:rgba(200,169,110,.5);text-decoration:none;font-size:.72rem;font-weight:700;">✕ Clear filter</a>
                    </span>
                    <?php endif; ?>
                </div>
            </div>

        </div>
        <?php endif; ?>
        <?php endif; ?>


        <!-- ════════════ TAB: ROOMS ════════════ -->
        <?php if ($active_tab === 'rooms'): ?>
        <div class="two-col" id="room-form">

            <!-- ROOM FORM -->
            <div class="card <?= $edit_room?'edit-mode':'' ?>">
                <div class="card-head">
                    <h3><?= $edit_room ? '✏️ Edit Room' : '➕ Add New Room' ?></h3>
                    <?php if($edit_room): ?>
                    <a href="?tab=rooms" style="font-size:.78rem;color:var(--gray2);text-decoration:none;">✕ Cancel</a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <form method="POST" action="dashboard.php?tab=rooms" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="<?= $edit_room?'edit_room':'add_room' ?>">
                        <?php if($edit_room): ?><input type="hidden" name="room_id" value="<?= $edit_room['id'] ?>"><?php endif; ?>

                        <div class="fg">
                            <label>Room Name *</label>
                            <input type="text" name="room_name" required
                                   placeholder="e.g. Room 101, Computer Lab, AVR"
                                   value="<?= htmlspecialchars($edit_room['name']??'') ?>">
                        </div>

                        <div class="fg">
                            <label>Room Photo <?= $edit_room ? '(leave blank to keep current)' : '*' ?></label>
                            <div class="upload-area" id="uploadArea">
                                <input type="file" name="room_photo" accept="image/*" id="photoInput"
                                       onchange="previewPhoto(this)" <?= !$edit_room?'required':'' ?>>
                                <div class="upload-icon">📸</div>
                                <div class="upload-text">
                                    <strong>Click to upload</strong> or drag & drop<br>
                                    <span style="font-size:.75rem;opacity:.7">JPG, PNG, WEBP, GIF — max 5 MB</span>
                                </div>
                                <img id="photoPreview" class="preview-img" src="" alt="Preview">
                            </div>
                            <?php if($edit_room && $edit_room['image_path']): ?>
                            <div class="current-photo">
                                <img src="../<?= roomImgSrc($edit_room['image_path']) ?>" alt="Current photo">
                                <span>Current photo — upload new to replace</span>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="two-in">
                            <div class="fg">
                                <label>Capacity</label>
                                <input type="number" name="capacity" min="1" max="999" placeholder="40"
                                       value="<?= htmlspecialchars($edit_room['capacity']??'40') ?>">
                            </div>
                            <div class="fg">
                                <label>Floor / Location</label>
                                <select name="floor">
                                    <option value="">— Select Floor —</option>
                                    <?php foreach($floors as $val=>$label): ?>
                                    <option value="<?= $val ?>" <?= ($edit_room['floor']??'')===$val?'selected':'' ?>>
                                        <?= $label ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="fg">
                            <label>Description</label>
                            <textarea name="description" rows="2" placeholder="Brief description of this room..."><?= htmlspecialchars($edit_room['description']??'') ?></textarea>
                        </div>

                        <div class="fg">
                            <label>Features / Amenities <span style="font-weight:400;opacity:.55">(comma-separated)</span></label>
                            <input type="text" name="features"
                                   placeholder="e.g. Projector,Whiteboard,Air Conditioning"
                                   value="<?= htmlspecialchars($edit_room['features']??'') ?>">
                        </div>

                        <button type="submit" class="btn-submit"><?= $edit_room ? '💾 Save Changes' : '➕ Add Room' ?></button>
                        <?php if($edit_room): ?><a href="?tab=rooms" class="btn-cancel">Cancel editing</a><?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- ROOMS DIRECTORY -->
            <div>
                <h2 style="font-family:'Playfair Display',serif;color:var(--gold);font-size:1.1rem;margin-bottom:1.2rem;display:flex;align-items:center;gap:8px;">
                    🏫 Room Directory
                    <span style="flex:1;height:1px;background:linear-gradient(90deg,rgba(200,169,110,.2),transparent);margin-left:8px;"></span>
                    <span style="font-size:.78rem;font-weight:400;color:var(--gray2)"><?= $total_rooms ?> room<?= $total_rooms!=1?'s':'' ?></span>
                </h2>

                <?php if(empty($classrooms)): ?>
                <div class="no-rooms" style="padding:3rem 2rem;">
                    <div class="no-rooms-icon">🏫</div>
                    <h3>No Rooms Added Yet</h3>
                    <p>Use the form to add your first classroom.</p>
                </div>
                <?php else: ?>
                <div class="rooms-grid">
                    <?php foreach($classrooms as $r):
                        $cnt = count(array_filter($schedules, fn($s)=>$s['classroom_id']==$r['id']));
                    ?>
                    <div class="room-card">
                        <img src="../<?= roomImgSrc($r['image_path']) ?>" alt="<?= htmlspecialchars($r['name']) ?>" class="room-card-img">
                        <div class="room-card-body">
                            <div class="room-card-name"><?= htmlspecialchars($r['name']) ?></div>
                            <div class="room-card-meta">
                                <?php if($r['floor']): ?>
                                <span style="background:rgba(59,130,246,.12);color:#93c5fd;padding:.1rem .5rem;border-radius:8px;font-size:.7rem;font-weight:700;border:1px solid rgba(59,130,246,.2);margin-right:.4rem;">
                                    🏢 <?= htmlspecialchars($r['floor']) ?>
                                </span>
                                <?php endif; ?>
                                👥 <?= $r['capacity'] ?> seats &nbsp;·&nbsp;
                                📋 <?= $cnt ?> class<?= $cnt!=1?'es':'' ?>
                            </div>
                            <?php if($r['features']): ?>
                            <div style="margin-top:.4rem;">
                                <?php foreach(explode(',',$r['features']) as $f): ?>
                                <span class="rtag"><?= htmlspecialchars(trim($f)) ?></span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                            <div class="room-card-actions">
                                <a href="?tab=rooms&edit_r=<?= $r['id'] ?>#room-form"
                                   style="background:rgba(200,169,110,.12);border:1px solid rgba(200,169,110,.2);color:var(--gold);">✏ Edit</a>
                                <button onclick="confirmDeleteRoom(<?= $r['id'] ?>,'<?= htmlspecialchars(addslashes($r['name'])) ?>',<?= $cnt ?>)"
                                        style="flex:1;background:rgba(220,38,38,.1);border:1px solid rgba(220,38,38,.2);color:#f87171;">🗑 Delete</button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

    </div><!-- /content -->
</div><!-- /main -->
</div><!-- /layout -->


<!-- ════════════════════ MODALS ════════════════════ -->

<!-- Alert Modal -->
<div class="modal-overlay" id="alertModal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-icon" id="alertIcon"></div>
            <div class="modal-title" id="alertTitle"></div>
        </div>
        <div class="modal-body" id="alertBody"></div>
        <div class="modal-progress"><div class="modal-progress-bar" id="alertBar"></div></div>
        <div class="modal-footer">
            <button class="modal-btn primary" onclick="closeModal('alertModal')">✓ Got it</button>
        </div>
    </div>
</div>

<!-- Delete Schedule Modal -->
<div class="modal-overlay" id="deleteSchedModal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-icon warning">🗑️</div>
            <div class="modal-title warning">Delete Schedule</div>
        </div>
        <div class="modal-body" id="deleteSchedBody"></div>
        <div class="modal-footer">
            <button class="modal-btn secondary" onclick="closeModal('deleteSchedModal')">✕ Cancel</button>
            <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="delete_schedule">
                <input type="hidden" name="schedule_id" id="deleteSchedId">
                <button type="submit" class="modal-btn danger">🗑 Yes, Delete</button>
            </form>
        </div>
    </div>
</div>

<!-- Delete Room Modal -->
<div class="modal-overlay" id="deleteRoomModal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-icon warning">🏫</div>
            <div class="modal-title warning">Delete Room</div>
        </div>
        <div class="modal-body" id="deleteRoomBody"></div>
        <div class="modal-footer">
            <button class="modal-btn secondary" onclick="closeModal('deleteRoomModal')">✕ Cancel</button>
            <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="delete_room">
                <input type="hidden" name="room_id" id="deleteRoomId">
                <button type="submit" class="modal-btn danger">🗑 Yes, Delete Everything</button>
            </form>
        </div>
    </div>
</div>

<!-- Logout Modal -->
<div class="modal-overlay" id="logoutModal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-icon info">🔑</div>
            <div class="modal-title info">Sign Out</div>
        </div>
        <div class="modal-body">Are you sure you want to sign out of the Admin Dashboard?</div>
        <div class="modal-footer">
            <button class="modal-btn secondary" onclick="closeModal('logoutModal')">✕ Stay</button>
            <a href="?logout=1" class="modal-btn danger">⟵ Yes, Sign Out</a>
        </div>
    </div>
</div>

<!-- Toast Stack -->
<div class="toast-stack" id="toastStack"></div>


<script>
function openModal(id)  { document.getElementById(id).classList.add('open');    document.body.style.overflow='hidden'; }
function closeModal(id) { document.getElementById(id).classList.remove('open'); document.body.style.overflow=''; }

document.querySelectorAll('.modal-overlay').forEach(o=>{
    o.addEventListener('click',e=>{ if(e.target===o) closeModal(o.id); });
});
document.addEventListener('keydown',e=>{
    if(e.key==='Escape') document.querySelectorAll('.modal-overlay.open').forEach(o=>closeModal(o.id));
});

function showAlert(type,title,body,autoClose=5000){
    const icons={success:'✅',error:'❌',warning:'⚠️',info:'ℹ️'};
    document.getElementById('alertIcon').className   = 'modal-icon '+type;
    document.getElementById('alertIcon').textContent = icons[type]||'📢';
    document.getElementById('alertTitle').className  = 'modal-title '+type;
    document.getElementById('alertTitle').textContent= title;
    document.getElementById('alertBody').innerHTML   = body;
    openModal('alertModal');
    const bar=document.getElementById('alertBar');
    bar.style.animation='none'; bar.offsetHeight;
    bar.style.animation=`shrink ${autoClose}ms linear forwards`;
    if(autoClose) setTimeout(()=>closeModal('alertModal'),autoClose);
}

function showToast(type,message,duration=3500){
    const icons={success:'✅',error:'❌',warning:'⚠️',info:'ℹ️'};
    const t=document.createElement('div');
    t.className='toast '+type;
    t.innerHTML=`<span>${icons[type]||'📢'}</span><span>${message}</span>`;
    document.getElementById('toastStack').appendChild(t);
    requestAnimationFrame(()=>{ requestAnimationFrame(()=>t.classList.add('show')); });
    setTimeout(()=>{ t.classList.remove('show'); setTimeout(()=>t.remove(),400); },duration);
}

function confirmDeleteSchedule(id,subject,section){
    document.getElementById('deleteSchedId').value=id;
    document.getElementById('deleteSchedBody').innerHTML=
        `Are you sure you want to delete this schedule?<br><br>
         <strong>${subject}</strong> — <em>${section}</em><br><br>
         <span style="color:#fca5a5;font-size:.85rem;">⚠️ This action cannot be undone.</span>`;
    openModal('deleteSchedModal');
}

function confirmDeleteRoom(id,name,classCount){
    document.getElementById('deleteRoomId').value=id;
    const warn=classCount>0
        ?`<br><br><span style="color:#fca5a5;font-size:.85rem;">⚠️ This will also permanently delete <strong>${classCount} schedule${classCount!==1?'s':''}</strong> linked to this room.</span>`
        :`<br><br><span style="color:#86efac;font-size:.85rem;">✅ This room has no schedules attached.</span>`;
    document.getElementById('deleteRoomBody').innerHTML=
        `Are you sure you want to delete <strong>${name}</strong>?${warn}<br><br>
         <span style="color:#fca5a5;font-size:.85rem;">⚠️ This action cannot be undone.</span>`;
    openModal('deleteRoomModal');
}

function confirmLogout(e){ e.preventDefault(); openModal('logoutModal'); return false; }

function filterRoom(val){
    const url=new URL(window.location.href);
    url.searchParams.set('tab','schedules');
    if(val) url.searchParams.set('room',val);
    else url.searchParams.delete('room');
    window.location=url.toString();
}

function previewPhoto(input){
    const preview=document.getElementById('photoPreview');
    const area=document.getElementById('uploadArea');
    if(input.files&&input.files[0]){
        const reader=new FileReader();
        reader.onload=e=>{ preview.src=e.target.result; preview.style.display='block'; area.style.borderColor='rgba(200,169,110,0.65)'; };
        reader.readAsDataURL(input.files[0]);
    }
}
const area=document.getElementById('uploadArea');
if(area){
    area.addEventListener('dragover', e=>{ e.preventDefault(); area.style.borderColor='rgba(200,169,110,.7)'; area.style.background='rgba(200,169,110,.08)'; });
    area.addEventListener('dragleave',()=>{ area.style.borderColor=''; area.style.background=''; });
    area.addEventListener('drop',     ()=>{ area.style.borderColor=''; area.style.background=''; });
}

<?php if($edit_sched||$edit_room): ?>
document.addEventListener('DOMContentLoaded',()=>{
    const el=document.getElementById('<?= $edit_sched?'sched-form':'room-form' ?>');
    if(el) el.scrollIntoView({behavior:'smooth',block:'start'});
});
<?php endif; ?>

<?php if($msg): ?>
window.addEventListener('DOMContentLoaded',()=>{
    <?php if($msgType==='success'): ?>
    showAlert('success','Success!',<?= json_encode($msg) ?>);
    showToast('success',<?= json_encode(strip_tags($msg)) ?>);
    <?php else: ?>
    showAlert('error','Error',<?= json_encode($msg) ?>,0);
    showToast('error',<?= json_encode(strip_tags($msg)) ?>);
    <?php endif; ?>
});
<?php endif; ?>
</script>
</body>
</html>