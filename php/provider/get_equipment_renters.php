<?php

session_start();

require_once '../db_connect.php';

header('Content-Type: application/json');

try {

    /* =========================================================
       CHECK LOGIN
    ========================================================= */

    if (!isset($_SESSION['user_id'])) {
        throw new Exception('User not logged in.');
    }

    $provider_id = (int) $_SESSION['user_id'];

    /* =========================================================
       GET USER EQUIPMENT ID
    ========================================================= */

    $user_equipment_id = isset($_GET['user_equipment_id'])
        ? (int) $_GET['user_equipment_id']
        : 0;

    if ($user_equipment_id <= 0) {
        throw new Exception('Invalid equipment ID.');
    }

    /* =========================================================
       VERIFY THAT THE EQUIPMENT BELONGS TO THE PROVIDER
    ========================================================= */

    $equipmentStmt = $pdo->prepare("
        SELECT
            ue.user_equipment_id,
            ue.user_id AS provider_id,
            e.equipment_id,
            e.equipment_name
        FROM user_equipment ue
        INNER JOIN equipment e
            ON e.equipment_id = ue.equipment_id
        WHERE ue.user_equipment_id = ?
          AND ue.user_id = ?
        LIMIT 1
    ");

    $equipmentStmt->execute([
        $user_equipment_id,
        $provider_id
    ]);

    $equipment = $equipmentStmt->fetch(PDO::FETCH_ASSOC);

    if (!$equipment) {
        throw new Exception(
            'Equipment not found or you are not the owner of this equipment.'
        );
    }

    /* =========================================================
       GET RENTERS / RENTAL RECORDS
    ========================================================= */

    $stmt = $pdo->prepare("
        SELECT
            r.reservation_id,

            r.user_id AS renter_id,

            CONCAT(
                u.firstname,
                ' ',
                CASE
                    WHEN u.middlename IS NOT NULL
                         AND u.middlename != ''
                    THEN CONCAT(LEFT(u.middlename, 1), '. ')
                    ELSE ''
                END,
                u.lastname,
                CASE
                    WHEN u.suffix IS NOT NULL
                         AND u.suffix != ''
                    THEN CONCAT(' ', u.suffix)
                    ELSE ''
                END
            ) AS renter_name,

            u.email,
            u.contact_no,

            r.start_date,
            r.end_date,
            r.quantity,
            r.number_of_hectares,
            r.total_price,
            r.status,
            r.return_status,
            r.payment_status,
            r.created_at

        FROM reservation r

        INNER JOIN user u
            ON u.user_id = r.user_id

        WHERE r.user_equipment_id = ?

        ORDER BY r.created_at DESC, r.reservation_id DESC
    ");

    $stmt->execute([
        $user_equipment_id
    ]);

    $renters = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /* =========================================================
       RESPONSE
    ========================================================= */

    echo json_encode([
        'success' => true,
        'equipment_name' => $equipment['equipment_name'],
        'user_equipment_id' => $equipment['user_equipment_id'],
        'renters' => $renters
    ]);

} catch (Exception $e) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}