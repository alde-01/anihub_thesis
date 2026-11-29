<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connect.php';


header('Content-Type: application/json; charset=utf-8');

/* =========================================================
   CHECK LOGIN
========================================================= */

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'User not logged in.'
    ]);
    exit;
}

$user_id = (int) $_SESSION['user_id'];

/* =========================================================
   MARK ALL NOTIFICATIONS AS READ
========================================================= */

try {

    $stmt = $pdo->prepare("
        UPDATE notification
        SET is_read = 1
        WHERE user_id = ?
        AND is_read = 0
    ");

    $stmt->execute([$user_id]);

    echo json_encode([
        'success' => true
    ]);

} catch (PDOException $e) {

    echo json_encode([
        'success' => false,
        'message' => 'Failed to mark notifications as read.'
    ]);
}
