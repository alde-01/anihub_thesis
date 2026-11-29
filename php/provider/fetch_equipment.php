<?php

session_start();

require_once __DIR__ . '/../db_connect.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');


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


/* =========================================================
   CHECK EQUIPMENT ID
========================================================= */

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {

    echo json_encode([
        'status' => 'error',
        'message' => 'No valid equipment ID provided'
    ]);

    exit;
}


$user_id = (int) $_SESSION['user_id'];
$user_equipment_id = (int) $_GET['id'];


/* =========================================================
   FETCH USER EQUIPMENT
========================================================= */

try {

    $stmt = $pdo->prepare("
        SELECT
            ue.user_equipment_id,
            ue.user_id,
            ue.equipment_id,
            ue.description,
            ue.rentalrate_type,
            ue.rental_price,
            ue.quantity,
            ue.status,

            e.equipment_name,
            e.category,
            e.model,
            e.brand,
            e.equipment_img

        FROM user_equipment ue

        INNER JOIN equipment e
            ON ue.equipment_id = e.equipment_id

        WHERE ue.user_equipment_id = ?
        AND ue.user_id = ?

        LIMIT 1
    ");

    $stmt->execute([
        $user_equipment_id,
        $user_id
    ]);

    $equipment = $stmt->fetch(PDO::FETCH_ASSOC);


    /* =====================================================
       CHECK RESULT
    ===================================================== */

    if (!$equipment) {

        echo json_encode([
            'status' => 'error',
            'message' => 'Equipment not found or you do not own this equipment'
        ]);

        exit;
    }


    /* =====================================================
       CLEAN DATA
    ===================================================== */

    $equipment['user_equipment_id'] = (int) $equipment['user_equipment_id'];
    $equipment['user_id'] = (int) $equipment['user_id'];
    $equipment['equipment_id'] = (int) $equipment['equipment_id'];
    $equipment['quantity'] = (int) $equipment['quantity'];
    $equipment['rental_price'] = (float) $equipment['rental_price'];


    /* =====================================================
       IMAGE PATH
    ===================================================== */

    $equipment['equipment_img'] = $equipment['equipment_img'] ?? '';


    /* =====================================================
       SUCCESS
    ===================================================== */

    echo json_encode([
        'status' => 'success',
        'data' => $equipment
    ]);

    exit;


} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'message' => 'Database error'
    ]);

    exit;
}
?>