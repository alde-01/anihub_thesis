<?php

session_start();

require_once '../db_connect.php';

header('Content-Type: application/json');

try {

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

    $provider_id = (int) $_SESSION['user_id'];

    /* =========================================================
       GET RESERVATION ID
    ========================================================= */

    if (!isset($_POST['reservation_id'])) {

        echo json_encode([
            'success' => false,
            'message' => 'Reservation ID is missing.'
        ]);

        exit;
    }

    $reservation_id = (int) $_POST['reservation_id'];

    if ($reservation_id <= 0) {

        echo json_encode([
            'success' => false,
            'message' => 'Invalid reservation ID.'
        ]);

        exit;
    }

    /* =========================================================
       VERIFY RESERVATION BELONGS TO THIS PROVIDER
    ========================================================= */

    $stmt = $pdo->prepare("
        SELECT
            r.reservation_id,
            r.payment_status,
            p.payment_method,
            p.payment_confirmation

        FROM reservation r

        INNER JOIN user_equipment ue
            ON r.user_equipment_id = ue.user_equipment_id

        LEFT JOIN payment p
            ON p.reservation_id = r.reservation_id

        WHERE r.reservation_id = ?
          AND ue.user_id = ?

        LIMIT 1
    ");

    $stmt->execute([
        $reservation_id,
        $provider_id
    ]);

    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment) {

        echo json_encode([
            'success' => false,
            'message' => 'Reservation not found or you do not have permission to confirm this payment.'
        ]);

        exit;
    }

    /* =========================================================
       CHECK PAYMENT METHOD
    ========================================================= */

    if ($payment['payment_method'] !== 'Cash') {

        echo json_encode([
            'success' => false,
            'message' => 'Only cash payments require manual confirmation.'
        ]);

        exit;
    }

    /* =========================================================
       CHECK PAYMENT STATUS
    ========================================================= */

    if ($payment['payment_status'] !== 'Paid') {

        echo json_encode([
            'success' => false,
            'message' => 'This payment has not been marked as paid yet.'
        ]);

        exit;
    }

    /* =========================================================
       CHECK IF ALREADY CONFIRMED
    ========================================================= */

    if ($payment['payment_confirmation'] === 'Confirmed') {

        echo json_encode([
            'success' => false,
            'message' => 'This payment has already been confirmed.'
        ]);

        exit;
    }

    /* =========================================================
       CONFIRM CASH PAYMENT
    ========================================================= */

    $stmt = $pdo->prepare("
        UPDATE payment
        SET payment_confirmation = 'Confirmed'
        WHERE reservation_id = ?
          AND payment_method = 'Cash'
    ");

    $stmt->execute([
        $reservation_id
    ]);

    if ($stmt->rowCount() > 0) {

        echo json_encode([
            'success' => true,
            'message' => 'Cash payment has been successfully confirmed.'
        ]);

    } else {

        echo json_encode([
            'success' => false,
            'message' => 'Payment confirmation could not be updated.'
        ]);
    }

} catch (PDOException $e) {

    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred.'
    ]);
}