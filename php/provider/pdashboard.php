<?php
// backend/provider.php
require_once __DIR__ . '/../db_connect.php';

function getProviderName($providerId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT name FROM provider WHERE provider_id = ?");
    $stmt->execute([$providerId]);
    $provider = $stmt->fetch(PDO::FETCH_ASSOC);
    return $provider['name'] ?? 'Provider';
}

function getProviderStats($providerId) {
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM reservation r
        JOIN provider_equipment pe ON r.provider_equipment_id = pe.provider_equipment_id
        WHERE pe.provider_id = ? AND r.status = 'approved'
    ");
    $stmt->execute([$providerId]);
    $totalRentals = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM reservation r
        JOIN provider_equipment pe ON r.provider_equipment_id = pe.provider_equipment_id
        WHERE pe.provider_id = ? AND r.status = 'ongoing'
    ");
    $stmt->execute([$providerId]);
    $currentRented = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM reservation r
        JOIN provider_equipment pe ON r.provider_equipment_id = pe.provider_equipment_id
        WHERE pe.provider_id = ? AND r.status = 'pending'
    ");
    $stmt->execute([$providerId]);
    $pendingRequests = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(p.amount), 0)
        FROM payment p
        JOIN reservation r ON p.reservation_id = r.reservation_id
        JOIN provider_equipment pe ON r.provider_equipment_id = pe.provider_equipment_id
        WHERE pe.provider_id = ?
    ");
    $stmt->execute([$providerId]);
    $totalEarnings = (float)$stmt->fetchColumn();

    return compact('totalRentals', 'currentRented', 'pendingRequests', 'totalEarnings');
}

function getRecentTransactions($providerId, $limit = 5) {
    global $pdo;
    $limit = (int)$limit;
    $stmt = $pdo->prepare("
        SELECT 
            renter.name, 
            renter.address, 
            r.status,
            e.equipment_name       
        FROM reservation r
        JOIN renter ON r.renter_id = renter.renter_id
        JOIN provider_equipment pe ON r.provider_equipment_id = pe.provider_equipment_id
        JOIN equipment e ON pe.equipment_id = e.equipment_id   
        WHERE pe.provider_id = ?
        ORDER BY r.reservation_id DESC
        LIMIT $limit
    ");
    $stmt->execute([$providerId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


