<?php

session_start();

require_once '../db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {

    echo json_encode([
        'success' => false,
        'message' => 'You must be logged in.'
    ]);

    exit;
}

$provider_id = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);

    exit;
}

$reservation_id = isset($_POST['reservation_id'])
    ? (int) $_POST['reservation_id']
    : 0;

if ($reservation_id <= 0) {

    echo json_encode([
        'success' => false,
        'message' => 'Invalid reservation ID.'
    ]);

    exit;
}

try {

    /*
    |--------------------------------------------------------------------------
    | Verify that the reservation belongs to this provider
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT
            r.reservation_id,
            r.return_status,
            ue.user_id AS provider_id
        FROM reservation r
        INNER JOIN user_equipment ue
            ON r.user_equipment_id = ue.user_equipment_id
        WHERE r.reservation_id = ?
        AND ue.user_id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $reservation_id,
        $provider_id
    ]);

    $reservation = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reservation) {

        echo json_encode([
            'success' => false,
            'message' => 'Reservation not found or you are not authorized to manage this return.'
        ]);

        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | Only Return Pending can be declined
    |--------------------------------------------------------------------------
    */

    if ($reservation['return_status'] !== 'Return Pending') {

        echo json_encode([
            'success' => false,
            'message' => 'This return request is no longer pending.'
        ]);

        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | Decline Return
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        UPDATE reservation
        SET return_status = 'Return Declined'
        WHERE reservation_id = ?
        AND return_status = 'Return Pending'
    ");

    $stmt->execute([
        $reservation_id
    ]);

    if ($stmt->rowCount() > 0) {

        echo json_encode([
            'success' => true,
            'message' => 'The return request has been declined.'
        ]);

    } else {

        echo json_encode([
            'success' => false,
            'message' => 'Unable to decline the return request.'
        ]);
    }

} catch (PDOException $e) {

    echo json_encode([
        'success' => false,
        'message' => 'A database error occurred while declining the return.'
    ]);
}

?>