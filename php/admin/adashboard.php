<?php
session_start();

require_once __DIR__ . '/../db_connect.php'; // Make sure $pdo is available


// ======================================================
// FETCH DASHBOARD COUNTS
// ======================================================

try {

    // ==========================================
    // Total Farmers / Users
    // ==========================================
    $stmt = $pdo->query("
        SELECT COUNT(*) AS total
        FROM `user`
    ");

    $totalFarmers = (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];


    // ==========================================
    // Total Providers
    // ==========================================
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT user_id) AS total
        FROM user_equipment
    ");

    $totalProviders = (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];


    // ==========================================
    // Active Equipment
    // ==========================================
    // Equipment listings are stored in user_equipment.
    // ==========================================
    $stmt = $pdo->query("
        SELECT COUNT(*) AS total
        FROM user_equipment
        WHERE status = 'Active'
    ");

    $activeEquipment = (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];


    // ==========================================
    // Total Transactions / Reservations
    // ==========================================
    $stmt = $pdo->query("
        SELECT COUNT(*) AS total
        FROM reservation
    ");

    $totalTransactions = (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];


} catch (PDOException $e) {

    // Display database error during development
    die("Database error: " . $e->getMessage());

}
?>