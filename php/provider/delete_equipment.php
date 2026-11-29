<?php

session_start();

require_once __DIR__ . '/../db_connect.php';

header('Content-Type: application/json');

error_reporting(0);
ini_set('display_errors', 0);


/* =========================================================
   CHECK LOGIN
========================================================= */

if (!isset($_SESSION['user_id'])) {

    echo json_encode([
        'status' => 'error',
        'message' => 'Not logged in'
    ]);

    exit;
}


$user_id = (int)$_SESSION['user_id'];


/* =========================================================
   GET USER EQUIPMENT ID
========================================================= */

$user_equipment_id = $_POST['user_equipment_id'] ?? null;


if (
    !$user_equipment_id ||
    !is_numeric($user_equipment_id)
) {

    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid equipment ID'
    ]);

    exit;
}


$user_equipment_id = (int)$user_equipment_id;


/* =========================================================
   DELETE EQUIPMENT
========================================================= */

try {

    $pdo->beginTransaction();


    /* =====================================================
       1. GET EQUIPMENT ID
    ===================================================== */

    $stmt = $pdo->prepare("
        SELECT equipment_id

        FROM user_equipment

        WHERE user_equipment_id = ?
        AND user_id = ?

        LIMIT 1
    ");

    $stmt->execute([
        $user_equipment_id,
        $user_id
    ]);

    $result = $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$result) {

        $pdo->rollBack();

        echo json_encode([
            'status' => 'error',
            'message' => 'Equipment not found or you do not have permission to delete it.'
        ]);

        exit;
    }


    $equipment_id = (int)$result['equipment_id'];


    /* =====================================================
       2. DELETE FROM user_equipment
    ===================================================== */

    $stmt = $pdo->prepare("
        DELETE FROM user_equipment

        WHERE user_equipment_id = ?
        AND user_id = ?
    ");

    $stmt->execute([
        $user_equipment_id,
        $user_id
    ]);


    /* =====================================================
       3. DELETE FROM equipment
    ===================================================== */

    $checkEquipment = $pdo->prepare("
        SELECT COUNT(*)

        FROM user_equipment

        WHERE equipment_id = ?
    ");

    $checkEquipment->execute([
        $equipment_id
    ]);

    $equipmentStillUsed = (int)$checkEquipment->fetchColumn();


    if ($equipmentStillUsed === 0) {

        $deleteEquipment = $pdo->prepare("
            DELETE FROM equipment

            WHERE equipment_id = ?
        ");

        $deleteEquipment->execute([
            $equipment_id
        ]);
    }


    /* =====================================================
       COMMIT
    ===================================================== */

    $pdo->commit();


    echo json_encode([
        'status' => 'success',
        'message' => 'Equipment deleted successfully'
    ]);


} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }


    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}

?>