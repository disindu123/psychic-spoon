<?php
require_once 'config.php';
$date = date('Y-m-d');

// increment today's count
$stmt = $conn->prepare("INSERT INTO visitors (visit_date, visits) VALUES (?, 1)
  ON DUPLICATE KEY UPDATE visits = visits + 1");
$stmt->bind_param("s", $date);
$stmt->execute();

// return current count
$stmt = $conn->prepare("SELECT visits FROM visitors WHERE visit_date = ?");
$stmt->bind_param("s", $date);
$stmt->execute();
$stmt->bind_result($visits);
$stmt->fetch();
$stmt->close();

echo $visits;
