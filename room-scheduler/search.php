<?php
require_once 'includes/config.php';
header('Content-Type: application/json; charset=utf-8');

$pdo  = getDB();
$days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];

$q     = trim($_GET['q']     ?? '');
$day   = trim($_GET['day']   ?? '');
$room  = (int)($_GET['room']  ?? 0);
$floor = trim($_GET['floor']  ?? '');

// ── Schedule query ───────────────────────────────────────────
// Dropdowns (day, room, floor) always filter schedules.
// Text search (q) filters slots WITHIN the already-filtered rooms,
// but NEVER hides the room itself from showing.
$where  = "WHERE 1=1";
$params = [];

if ($day !== '') {
    $where   .= " AND s.day_of_week = ?";
    $params[] = $day;
}
if ($room > 0) {
    $where   .= " AND s.classroom_id = ?";
    $params[] = $room;
}
if ($floor !== '') {
    $where   .= " AND c.floor LIKE ?";
    $params[] = "%{$floor}%";
}
// Text search applies to slots only — rooms are never hidden by it
if ($q !== '') {
    $like     = "%{$q}%";
    $where   .= " AND (s.subject LIKE ? OR s.instructor LIKE ? OR s.section LIKE ? OR c.name LIKE ?)";
    $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
}

$stmt = $pdo->prepare("
    SELECT s.id, s.classroom_id, s.subject, s.instructor, s.section,
           s.day_of_week, s.start_time, s.end_time, s.color,
           c.name AS room_name, c.image_path, c.floor,
           c.capacity, c.features, c.description AS room_desc
    FROM schedules s
    JOIN classrooms c ON s.classroom_id = c.id
    $where
    ORDER BY FIELD(s.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'),
             s.start_time
");
$stmt->execute($params);
$schedules = $stmt->fetchAll();

$schedules = array_map(function($s) {
    $s['start_time'] = substr($s['start_time'], 0, 5);
    $s['end_time']   = substr($s['end_time'],   0, 5);
    return $s;
}, $schedules);

// ── Fetch ALL rooms (always show all, apply only floor/room filters) ─
$roomWhere  = "WHERE 1=1";
$roomParams = [];
if ($floor !== '') {
    $roomWhere   .= " AND floor LIKE ?";
    $roomParams[] = "%{$floor}%";
}
if ($room > 0) {
    $roomWhere   .= " AND id = ?";
    $roomParams[] = $room;
}

$allRoomsStmt = $pdo->prepare("SELECT * FROM classrooms $roomWhere ORDER BY name");
$allRoomsStmt->execute($roomParams);
$all_rooms = $allRoomsStmt->fetchAll();

// ── Build rooms map — ALL rooms always included ──────────────
$rooms_map = [];

// Collect which room IDs have ANY matching schedule slot
$matched_room_ids = [];
foreach ($schedules as $s) {
    $matched_room_ids[$s['classroom_id']] = true;
}

foreach ($all_rooms as $rm) {
    $rid = $rm['id'];

    // Room dropdown selected → ALWAYS show that room, ignore text search filter
    // Text search active (no room dropdown) → show rooms matching name OR having matched slots
    // No filters at all → show everything
    if ($q !== '' && $room === 0) {
        $nameMatch = (stripos($rm['name'], $q) !== false);
        $slotMatch = isset($matched_room_ids[$rid]);
        if (!$nameMatch && !$slotMatch) continue;
    }

    $rooms_map[$rid] = [
        'id'          => (int)$rid,
        'name'        => $rm['name'],
        'image_path'  => $rm['image_path'],
        'floor'       => $rm['floor'],
        'capacity'    => (int)$rm['capacity'],
        'features'    => $rm['features'],
        'description' => $rm['description'],
        'days'        => array_fill_keys($days, []),
    ];
}

// ── Slot matched schedules into rooms ────────────────────────
foreach ($schedules as $s) {
    $rid = $s['classroom_id'];
    if (!isset($rooms_map[$rid])) continue;
    $rooms_map[$rid]['days'][$s['day_of_week']][] = [
        'id'         => (int)$s['id'],
        'subject'    => $s['subject'],
        'instructor' => $s['instructor'],
        'section'    => $s['section'],
        'start_time' => $s['start_time'],
        'end_time'   => $s['end_time'],
        'color'      => $s['color'],
    ];
}

// ── Stats ────────────────────────────────────────────────────
$total_rooms  = (int)$pdo->query("SELECT COUNT(*) FROM classrooms")->fetchColumn();
$total_scheds = (int)$pdo->query("SELECT COUNT(*) FROM schedules")->fetchColumn();
$rooms_used   = (int)$pdo->query("SELECT COUNT(DISTINCT classroom_id) FROM schedules")->fetchColumn();

echo json_encode([
    'schedules' => array_values($schedules),
    'rooms'     => array_values($rooms_map),
    'days'      => $days,
    'stats'     => [
        'total_rooms'  => $total_rooms,
        'total_scheds' => $total_scheds,
        'rooms_used'   => $rooms_used,
        'rooms_free'   => $total_rooms - $rooms_used,
    ],
    'query' => ['q' => $q, 'day' => $day, 'room' => $room, 'floor' => $floor],
], JSON_UNESCAPED_UNICODE);
?>