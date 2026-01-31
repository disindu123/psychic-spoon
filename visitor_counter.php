<?php
// visitor_counter.php
require_once 'config.php';

// today date
$today = date('Y-m-d');

// check if today already exists
$stmt = $conn->prepare(
    "SELECT visits FROM visitors WHERE visit_date = ?"
);
$stmt->bind_param("s", $today);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    // update count
    $stmt->close();
    $update = $conn->prepare(
        "UPDATE visitors SET visits = visits + 1 WHERE visit_date = ?"
    );
    $update->bind_param("s", $today);
    $update->execute();
    $update->close();
} else {
    // insert new day
    $stmt->close();
    $insert = $conn->prepare(
        "INSERT INTO visitors (visit_date, visits) VALUES (?, 1)"
    );
    $insert->bind_param("s", $today);
    $insert->execute();
    $insert->close();
}
