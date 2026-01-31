<?php
// stats.php — returns JSON stats for dashboard AJAX
require_once __DIR__ . '/config.php';

// require login
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(array('success' => false, 'error' => 'Unauthorized'));
    exit;
}

// query some simple stats
$out = array('success' => true, 'total_users' => 0, 'admins' => 0, 'latest_user' => '');

$res = $conn->query("SELECT COUNT(*) AS c FROM users");
if ($res) {
    $row = $res->fetch_assoc();
    $out['total_users'] = intval($row['c']);
}
$res = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='admin'");
if ($res) {
    $row = $res->fetch_assoc();
    $out['admins'] = intval($row['c']);
}
$res = $conn->query("SELECT username FROM users ORDER BY created_at DESC LIMIT 1");
if ($res && $row = $res->fetch_assoc()) {
    $out['latest_user'] = $row['username'];
}

header('Content-Type: application/json');
echo json_encode($out);
exit;
