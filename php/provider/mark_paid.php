<?php

session_start();

require_once __DIR__ . '/../db_connect.php';

header('Content-Type: application/json; charset=utf-8');


/* =========================================================
   HELPER
========================================================= */

function jsonResponse($success, $message, $extra = [], $httpCode = 200)
{
    http_response_code($httpCode);

    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));

    exit;
}


/* =========================================================
   CHECK LOGIN
========================================================= */

if (!isset($_SESSION['user_id'])) {

    jsonResponse(
        false,
        'You must be logged in.',
        [],
        401
    );
}

$provider_id = (int) $_SESSION['user_id'];


/* =========================================================
   GET RESERVATION ID
========================================================= */

$reservation_id = isset($_POST['reservation_id'])
    ? (int) $_POST['reservation_id']
    : 0;


if ($reservation_id <= 0) {

    jsonResponse(
        false,
        'Invalid reservation ID.',
        [],
        400
    );
}


try {

    $pdo->beginTransaction();


    /* =====================================================
       GET RESERVATION + PROVIDER + RENTAL INFORMATION
    ===================================================== */

    $stmt = $pdo->prepare("
        SELECT
            r.reservation_id,
            r.user_id AS renter_id,
            r.user_equipment_id,
            r.start_date,
            r.end_date,
            r.quantity,
            r.number_of_hectares,
            r.status,
            r.payment_status,

            ue.user_id AS provider_id,
            ue.rental_price,
            ue.rentalrate_type

        FROM reservation r

        INNER JOIN user_equipment ue
            ON r.user_equipment_id = ue.user_equipment_id

        WHERE r.reservation_id = ?

        LIMIT 1

        FOR UPDATE
    ");

    $stmt->execute([
        $reservation_id
    ]);

    $reservation = $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$reservation) {

        throw new Exception(
            'Rental reservation was not found.'
        );
    }


    /* =====================================================
       VERIFY PROVIDER OWNERSHIP
    ===================================================== */

    if (
        (int) $reservation['provider_id']
        !==
        $provider_id
    ) {

        throw new Exception(
            'You are not authorized to mark this rental as paid.'
        );
    }


    /* =====================================================
       ONLY APPROVED RENTALS
    ===================================================== */

    if (
        trim((string) $reservation['status'])
        !==
        'Approved'
    ) {

        throw new Exception(
            'Only approved rentals can be marked as paid.'
        );
    }


    /* =====================================================
       PREVENT DOUBLE PAYMENT
    ===================================================== */

    if (
        strtolower(
            trim((string) $reservation['payment_status'])
        )
        ===
        'paid'
    ) {

        throw new Exception(
            'This rental is already marked as paid.'
        );
    }


    /* =====================================================
       GET RENTAL RATE
    ===================================================== */

    $rate = (float) $reservation['rental_price'];

    $quantity = max(
        1,
        (int) $reservation['quantity']
    );


    $rentalType = strtolower(
        trim((string) $reservation['rentalrate_type'])
    );


    /* =====================================================
       CALCULATE PAYMENT AMOUNT
    ===================================================== */

    $amount = 0;


    /* =====================================================
       PER DAY
       TOTAL = DAYS × RATE × QUANTITY
    ===================================================== */

    if (
        $rentalType === 'day' ||
        $rentalType === 'daily'
    ) {

        $start = new DateTime(
            $reservation['start_date']
        );

        $end = new DateTime(
            $reservation['end_date']
        );

        $days = $start->diff($end)->days;

        /*
         * A same-day rental counts as 1 day.
         */
        $days = max(
            1,
            $days
        );

        $amount =
            $days
            * $rate
            * $quantity;
    }


    /* =====================================================
       PER HOUR
       TOTAL = HOURS × RATE × DAYS × QUANTITY
    ===================================================== */

    elseif (
        $rentalType === 'hour' ||
        $rentalType === 'hourly'
    ) {

        $start = new DateTime(
            $reservation['start_date']
        );

        $end = new DateTime(
            $reservation['end_date']
        );

        $seconds =
            $end->getTimestamp()
            -
            $start->getTimestamp();

        $hours =
            $seconds / 3600;

        $hours = max(
            1,
            $hours
        );

        /*
         * Calculate the number of rental days.
         */
        $days = $start->diff($end)->days;

        $days = max(
            1,
            $days
        );

        $amount =
            $hours
            * $rate
            * $days
            * $quantity;
    }


    /* =====================================================
       PER HECTARE
       TOTAL = HECTARES × RATE × QUANTITY
    ===================================================== */

    elseif (
        $rentalType === 'hectare' ||
        $rentalType === 'per hectare'
    ) {

        $hectares =
            (float) $reservation['number_of_hectares'];

        $hectares = max(
            0,
            $hectares
        );

        $amount =
            $hectares
            * $rate
            * $quantity;
    }


    /* =====================================================
       FALLBACK
    ===================================================== */

    else {

        /*
         * If rentalrate_type has an unexpected value,
         * still record the rental rate × quantity.
         */

        $amount =
            $rate
            * $quantity;
    }


    $amount = round(
        $amount,
        2
    );


    /* =====================================================
       CHECK PAYMENT TABLE
    ===================================================== */

    $paymentStmt = $pdo->prepare("
        SELECT
            reservation_id

        FROM payment

        WHERE reservation_id = ?

        LIMIT 1

        FOR UPDATE
    ");

    $paymentStmt->execute([
        $reservation_id
    ]);

    $existingPayment =
        $paymentStmt->fetch(PDO::FETCH_ASSOC);


    /* =====================================================
       UPDATE EXISTING PAYMENT
    ===================================================== */

    if ($existingPayment) {

        $updatePayment = $pdo->prepare("
            UPDATE payment

            SET
                payment_method = 'Cash',
                payment_date = NOW(),
                amount = ?,
                payment_confirmation = 'Confirmed'

            WHERE reservation_id = ?
        ");

        $updatePayment->execute([
            $amount,
            $reservation_id
        ]);
    }


    /* =====================================================
       CREATE NEW PAYMENT RECORD
    ===================================================== */

    else {

        $insertPayment = $pdo->prepare("
            INSERT INTO payment (
                reservation_id,
                payment_method,
                payment_date,
                amount,
                payment_confirmation
            )

            VALUES (
                ?,
                'Cash',
                NOW(),
                ?,
                'Confirmed'
            )
        ");

        $insertPayment->execute([
            $reservation_id,
            $amount
        ]);
    }


    /* =====================================================
       UPDATE RESERVATION PAYMENT STATUS
    ===================================================== */

    $updateReservation = $pdo->prepare("
        UPDATE reservation

        SET payment_status = 'Paid'

        WHERE reservation_id = ?
    ");

    $updateReservation->execute([
        $reservation_id
    ]);


    /* =====================================================
       COMMIT
    ===================================================== */

    $pdo->commit();


    jsonResponse(
        true,
        'Rental payment has been confirmed successfully.',
        [
            'reservation_id' => $reservation_id,
            'payment_method' => 'Cash',
            'payment_confirmation' => 'Confirmed',
            'payment_status' => 'Paid',
            'amount' => $amount
        ]
    );


} catch (Throwable $e) {

    if ($pdo->inTransaction()) {

        $pdo->rollBack();
    }


    error_log(
        'Provider mark paid error: '
        . $e->getMessage()
    );


    jsonResponse(
        false,
        $e->getMessage(),
        [],
        400
    );
}