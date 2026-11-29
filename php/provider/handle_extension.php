<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../db_connect.php';



/* =========================================================
   JSON RESPONSE
========================================================= */

function jsonResponse($success, $message, $statusCode = 200)
{
    http_response_code($statusCode);

    echo json_encode([
        'success' => $success,
        'message' => $message
    ]);

    exit;
}


/* =========================================================
   CHECK LOGIN
========================================================= */

if (!isset($_SESSION['user_id'])) {
    jsonResponse(false, 'You are not logged in.', 401);
}


/* =========================================================
   CHECK REQUEST METHOD
========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method.', 405);
}


/* =========================================================
   READ JSON REQUEST
========================================================= */

$rawInput = file_get_contents('php://input');

$data = json_decode($rawInput, true);

if (!is_array($data)) {
    jsonResponse(false, 'Invalid JSON request.', 400);
}


/* =========================================================
   GET DATA
========================================================= */

$reservation_id = (int) ($data['reservation_id'] ?? 0);
$action = strtolower(trim($data['action'] ?? ''));

$provider_id = (int) $_SESSION['user_id'];


/* =========================================================
   VALIDATE DATA
========================================================= */

if ($reservation_id <= 0) {
    jsonResponse(false, 'Invalid reservation ID.', 400);
}

if (!in_array($action, ['approve', 'decline'], true)) {
    jsonResponse(false, 'Invalid extension action.', 400);
}


/* =========================================================
   GET RESERVATION AND VERIFY PROVIDER
========================================================= */

try {

    $stmt = $pdo->prepare("
        SELECT
            r.reservation_id,
            r.user_id AS renter_id,
            r.user_equipment_id,
            r.start_date,
            r.end_date,
            r.status,
            r.extend_status,
            r.requested_end_date,

            ue.user_id AS provider_id,

            e.equipment_name

        FROM reservation r

        INNER JOIN user_equipment ue
            ON r.user_equipment_id = ue.user_equipment_id

        INNER JOIN equipment e
            ON ue.equipment_id = e.equipment_id

        WHERE r.reservation_id = ?
          AND ue.user_id = ?

        LIMIT 1
    ");

    $stmt->execute([
        $reservation_id,
        $provider_id
    ]);

    $reservation = $stmt->fetch(PDO::FETCH_ASSOC);


    /* =====================================================
       VERIFY RESERVATION
    ===================================================== */

    if (!$reservation) {
        jsonResponse(
            false,
            'Reservation not found or you are not authorized to manage this request.',
            404
        );
    }


    /* =====================================================
       CHECK EXTENSION STATUS
    ===================================================== */

    if ($reservation['extend_status'] !== 'Pending') {
        jsonResponse(
            false,
            'This extension request is no longer pending.',
            400
        );
    }


    /* =====================================================
       CHECK REQUESTED DATE
    ===================================================== */

    if (empty($reservation['requested_end_date'])) {
        jsonResponse(
            false,
            'No requested extension date was found.',
            400
        );
    }


    /* =====================================================
       APPROVE EXTENSION
    ===================================================== */

    if ($action === 'approve') {

        $requestedEnd = new DateTime(
            $reservation['requested_end_date']
        );

        $currentEnd = new DateTime(
            $reservation['end_date']
        );


        /* ================================================
           REQUESTED DATE MUST BE AFTER CURRENT END
        ================================================ */

        if ($requestedEnd <= $currentEnd) {
            jsonResponse(
                false,
                'The requested extension date must be later than the current rental end date.',
                400
            );
        }


        /* ================================================
           CHECK CONFLICT WITH OTHER RENTALS
        ================================================ */

        $conflictStmt = $pdo->prepare("
            SELECT reservation_id

            FROM reservation

            WHERE user_equipment_id = ?

              AND reservation_id != ?

              AND status IN ('Approved', 'Ongoing')

              AND start_date < ?

              AND end_date > ?

            LIMIT 1
        ");

        $conflictStmt->execute([
            $reservation['user_equipment_id'],
            $reservation_id,
            $reservation['requested_end_date'],
            $reservation['end_date']
        ]);

        $conflict = $conflictStmt->fetch(PDO::FETCH_ASSOC);


        if ($conflict) {
            jsonResponse(
                false,
                'The requested extension conflicts with another rental schedule.',
                409
            );
        }


        /* ================================================
           BEGIN TRANSACTION
        ================================================ */

        $pdo->beginTransaction();


        /* ================================================
           UPDATE RESERVATION
        ================================================ */

        $updateStmt = $pdo->prepare("
            UPDATE reservation

            SET
                end_date = ?,
                extend_status = 'Approved',
                requested_end_date = NULL

            WHERE reservation_id = ?
              AND extend_status = 'Pending'
        ");

        $updateStmt->execute([
            $reservation['requested_end_date'],
            $reservation_id
        ]);


        if ($updateStmt->rowCount() === 0) {

            $pdo->rollBack();

            jsonResponse(
                false,
                'The extension request could not be approved.',
                400
            );
        }


        /* ================================================
           GET RENTER NAME
        ================================================ */

        $renterStmt = $pdo->prepare("
            SELECT
                firstname,
                middlename,
                lastname,
                suffix

            FROM user

            WHERE user_id = ?

            LIMIT 1
        ");

        $renterStmt->execute([
            $reservation['renter_id']
        ]);

        $renter = $renterStmt->fetch(PDO::FETCH_ASSOC);


        $renterName = trim(
            ($renter['firstname'] ?? '') . ' ' .
            ($renter['middlename'] ?? '') . ' ' .
            ($renter['lastname'] ?? '') . ' ' .
            ($renter['suffix'] ?? '')
        );


        if ($renterName === '') {
            $renterName = 'The renter';
        }


        /* ================================================
           NOTIFY RENTER
        ================================================ */

        $title = 'Extension Request Approved';

        $message =
            'Your extension request for "' .
            $reservation['equipment_name'] .
            '" has been approved. ' .
            'Your rental end date has been extended to ' .
            date(
                'F j, Y g:i A',
                strtotime($reservation['requested_end_date'])
            ) .
            '. Payment for it will be done in person.';


        $notificationStmt = $pdo->prepare("
            INSERT INTO notification
            (
                user_id,
                reservation_id,
                title,
                message,
                type,
                is_read,
                created_at
            )

            VALUES (?, ?, ?, ?, ?, 0, NOW())
        ");

        $notificationStmt->execute([
            $reservation['renter_id'],
            $reservation_id,
            $title,
            $message,
            'extension'
        ]);


        /* ================================================
           COMMIT
        ================================================ */

        $pdo->commit();


        jsonResponse(
            true,
            'Extension request approved successfully.'
        );
    }


    /* =====================================================
       DECLINE EXTENSION
    ===================================================== */

    if ($action === 'decline') {

        $pdo->beginTransaction();


        /* ================================================
           UPDATE EXTENSION STATUS
        ================================================ */

        $updateStmt = $pdo->prepare("
            UPDATE reservation

            SET
                extend_status = 'Declined',
                requested_end_date = NULL

            WHERE reservation_id = ?
              AND extend_status = 'Pending'
        ");

        $updateStmt->execute([
            $reservation_id
        ]);


        if ($updateStmt->rowCount() === 0) {

            $pdo->rollBack();

            jsonResponse(
                false,
                'The extension request could not be declined.',
                400
            );
        }


        /* ================================================
           GET RENTER NAME
        ================================================ */

        $renterStmt = $pdo->prepare("
            SELECT
                firstname,
                middlename,
                lastname,
                suffix

            FROM user

            WHERE user_id = ?

            LIMIT 1
        ");

        $renterStmt->execute([
            $reservation['renter_id']
        ]);

        $renter = $renterStmt->fetch(PDO::FETCH_ASSOC);


        $renterName = trim(
            ($renter['firstname'] ?? '') . ' ' .
            ($renter['middlename'] ?? '') . ' ' .
            ($renter['lastname'] ?? '') . ' ' .
            ($renter['suffix'] ?? '')
        );


        if ($renterName === '') {
            $renterName = 'The renter';
        }


        /* ================================================
           NOTIFY RENTER
        ================================================ */

        $title = 'Extension Request Declined';

        $message =
            'Your extension request for "' .
            $reservation['equipment_name'] .
            '" has been declined by the equipment provider.';


        $notificationStmt = $pdo->prepare("
            INSERT INTO notification
            (
                user_id,
                reservation_id,
                title,
                message,
                type,
                is_read,
                created_at
            )

            VALUES (?, ?, ?, ?, ?, 0, NOW())
        ");

        $notificationStmt->execute([
            $reservation['renter_id'],
            $reservation_id,
            $title,
            $message,
            'extension'
        ]);


        /* ================================================
           COMMIT
        ================================================ */

        $pdo->commit();


        jsonResponse(
            true,
            'Extension request declined successfully.'
        );
    }


} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'handle_extension.php error: ' .
        $e->getMessage()
    );

    jsonResponse(
        false,
        'An error occurred while processing the extension request.',
        500
    );
}