<?php
session_start();
require_once __DIR__ . '/../db_connect.php';
function getUserRole($pdo, $user_id) {

    $roles = [];

    // renter check
    $stmt = $pdo->prepare("SELECT renter_id FROM renter_profiles WHERE renter_id = ?");
    $stmt->execute([$user_id]);
    if ($stmt->fetch()) {
        $roles[] = 'renter';
    }

    // provider check
    $stmt = $pdo->prepare("SELECT provider_id FROM provider_profiles WHERE provider_id = ?");
    $stmt->execute([$user_id]);
    if ($stmt->fetch()) {
        $roles[] = 'provider';
    }

    return $roles;
}