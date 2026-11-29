
<?php

session_start();

require '../php/db_connect.php';

/* =========================================================
   CHECK LOGIN
========================================================= */

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

/* =========================================================
   CHECK IF USER OWNS ANY EQUIPMENT
========================================================= */

$equipmentStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM user_equipment
    WHERE user_id = ?
");

$equipmentStmt->execute([$user_id]);

$hasOwnedEquipment = ((int) $equipmentStmt->fetchColumn() > 0);


/* =========================================================
   FETCH RENTAL REQUESTS - AS PROVIDER
========================================================= */

$stmt = $pdo->prepare("
    SELECT
        r.reservation_id,

        /* RENTER INFORMATION */
        u.user_id AS renter_id,

        CONCAT_WS(
            ' ',
            u.firstname,
            NULLIF(u.middlename, ''),
            u.lastname,
            NULLIF(u.suffix, '')
        ) AS renter_name,

        CONCAT_WS(
            ', ',
            NULLIF(u.barangay, ''),
            NULLIF(u.municipality, ''),
            NULLIF(u.province, '')
        ) AS renter_address,

        u.contact_no AS renter_contact,
        u.email AS renter_email,

        /* EQUIPMENT INFORMATION */
        e.equipment_name,

        /* RENTAL INFORMATION */
        r.quantity,
        r.start_date,
        r.end_date,
        r.status,
        r.return_status,
        r.payment_status,

        /* EXTENSION INFORMATION */
        r.requested_end_date,
        r.extend_status,

        /* PAYMENT INFORMATION */
        p.payment_method,
        p.payment_confirmation

    FROM reservation r

    INNER JOIN `user` u
        ON r.user_id = u.user_id

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    INNER JOIN equipment e
        ON ue.equipment_id = e.equipment_id

    LEFT JOIN payment p
        ON p.reservation_id = r.reservation_id

    WHERE ue.user_id = ?

    ORDER BY r.reservation_id DESC
");

$stmt->execute([$user_id]);

$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   FETCH RENTAL TRANSACTIONS - AS RENTER
========================================================= */

$renterStmt = $pdo->prepare("
    SELECT
        r.reservation_id,

        /* PROVIDER INFORMATION */
        u.user_id AS provider_id,

        CONCAT_WS(
            ' ',
            u.firstname,
            NULLIF(u.middlename, ''),
            u.lastname,
            NULLIF(u.suffix, '')
        ) AS provider_name,

        CONCAT_WS(
            ', ',
            NULLIF(u.barangay, ''),
            NULLIF(u.municipality, ''),
            NULLIF(u.province, '')
        ) AS provider_address,

        u.contact_no AS provider_contact,
        u.email AS provider_email,

        /* EQUIPMENT INFORMATION */
        e.equipment_name,

        /* RENTAL INFORMATION */
        r.quantity,
        r.start_date,
        r.end_date,
        r.status,
        r.return_status,
        r.payment_status,

        /* EXTENSION INFORMATION */
        r.requested_end_date,
        r.extend_status,

        /* PAYMENT INFORMATION */
        p.payment_method,
        p.payment_confirmation

    FROM reservation r

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    INNER JOIN `user` u
        ON ue.user_id = u.user_id

    INNER JOIN equipment e
        ON ue.equipment_id = e.equipment_id

    LEFT JOIN payment p
        ON p.reservation_id = r.reservation_id

    WHERE r.user_id = ?

    ORDER BY r.reservation_id DESC
");

$renterStmt->execute([$user_id]);

$renterReservations = $renterStmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   FETCH CURRENT USER
========================================================= */

$stmt = $pdo->prepare("
    SELECT
        user_id,
        firstname,
        middlename,
        lastname,
        suffix,
        user_img
    FROM `user`
    WHERE user_id = ?
    LIMIT 1
");

$stmt->execute([$user_id]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);


/* =========================================================
   BUILD USER FULL NAME
========================================================= */

if ($user) {

    $nameParts = array_filter([
        trim($user['firstname'] ?? ''),
        trim($user['middlename'] ?? ''),
        trim($user['lastname'] ?? ''),
        trim($user['suffix'] ?? '')
    ]);

    $userName = trim(implode(' ', $nameParts));

    if ($userName === '') {
        $userName = 'User';
    }

} else {

    $userName = 'User';

}


/* =========================================================
   PROFILE IMAGE
========================================================= */

$profileImg = $user['user_img'] ?? null;


/* =========================================================
   SAVE USER NAME TO SESSION
========================================================= */

$_SESSION['user_name'] = $userName;


/* =========================================================
   FETCH NOTIFICATIONS
========================================================= */

$notifStmt = $pdo->prepare("
    SELECT
        notification_id,
        user_id,
        reservation_id,
        amount_due,
        title,
        message,
        type,
        is_read,
        created_at
    FROM notification
    WHERE user_id = ?
    ORDER BY created_at DESC
");

$notifStmt->execute([$user_id]);

$notifications = $notifStmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   COUNT UNREAD NOTIFICATIONS
========================================================= */

$countStmt = $pdo->prepare("
    SELECT COUNT(*) AS total
    FROM notification
    WHERE user_id = ?
    AND is_read = 0
");

$countStmt->execute([$user_id]);

$unread = (int) $countStmt->fetchColumn();


/* =========================================================
   COUNT PENDING RENTAL REQUESTS - PROVIDER
========================================================= */

$pendingStmt = $pdo->prepare("
    SELECT COUNT(*) AS total
    FROM reservation r

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    WHERE ue.user_id = ?
    AND r.status = 'Pending'
");

$pendingStmt->execute([$user_id]);

$pendingCount = (int) $pendingStmt->fetchColumn();


/* =========================================================
   RENTER RESERVATION TAB COUNTS
========================================================= */

$pendingReservationsCount   = 0;
$approvedReservationsCount  = 0;
$cancelledReservationsCount = 0;
$completedReservationsCount = 0;
$historyReservationsCount   = 0;

try {

    /*
    |--------------------------------------------------------------------------
    | PENDING
    | Same condition used by pending_rentals.php
    |--------------------------------------------------------------------------
    */
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM reservation r
        WHERE r.user_id = ?
          AND r.status = 'Pending'
    ");

    $stmt->execute([$user_id]);

    $pendingReservationsCount = (int)$stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | APPROVED
    | Same condition used by approved_rentals.php
    |--------------------------------------------------------------------------
    */
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM reservation r
        WHERE r.user_id = ?
          AND r.status = 'Approved'
          AND r.end_date >= CURDATE()
    ");

    $stmt->execute([$user_id]);

    $approvedReservationsCount = (int)$stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | CANCELLED
    | Same condition used by cancelled_rentals.php
    |--------------------------------------------------------------------------
    | Includes both Cancelled and Declined
    */
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM reservation r
        WHERE r.user_id = ?
          AND r.status IN ('Cancelled', 'Declined')
    ");

    $stmt->execute([$user_id]);

    $cancelledReservationsCount = (int)$stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | COMPLETED
    | Same condition used by completed_rentals.php
    |--------------------------------------------------------------------------
    */
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM reservation r
        WHERE r.user_id = ?
          AND r.status = 'Approved'
          AND r.payment_status = 'Paid'
          AND r.end_date < CURDATE()
    ");

    $stmt->execute([$user_id]);

    $completedReservationsCount = (int)$stmt->fetchColumn();


    /*
    |--------------------------------------------------------------------------
    | HISTORY
    |--------------------------------------------------------------------------
    | History = Completed + Cancelled/Declined
    */
    $historyReservationsCount =
        $completedReservationsCount +
        $cancelledReservationsCount;

} catch (PDOException $e) {

    error_log(
        "Renter reservation badge count error: " .
        $e->getMessage()
    );

    $pendingReservationsCount = 0;
    $approvedReservationsCount = 0;
    $cancelledReservationsCount = 0;
    $completedReservationsCount = 0;
    $historyReservationsCount = 0;
}


$categoryStmt = $pdo->prepare("
    SELECT
        e.category,
        COUNT(*) AS total
    FROM user_equipment ue
    INNER JOIN equipment e
        ON ue.equipment_id = e.equipment_id
    WHERE ue.user_id = ?
    GROUP BY e.category
    ORDER BY total DESC
");

$categoryStmt->execute([$user_id]);

$categoryData =
    $categoryStmt->fetchAll(PDO::FETCH_ASSOC);



$statusStmt = $pdo->prepare("
    SELECT
        ue.status,
        COUNT(*) AS total
    FROM user_equipment ue
    WHERE ue.user_id = ?
    GROUP BY ue.status
    ORDER BY total DESC
");

$statusStmt->execute([$user_id]);

$statusData =
    $statusStmt->fetchAll(PDO::FETCH_ASSOC);



$activeEquipmentStmt = $pdo->prepare("
    SELECT
        e.equipment_name,
        COUNT(r.reservation_id) AS total
    FROM reservation r

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    INNER JOIN equipment e
        ON ue.equipment_id = e.equipment_id

    WHERE ue.user_id = ?
      AND r.status IN ('Approved', 'Ongoing')
      AND r.return_status = 'Not Returned'

    GROUP BY
        e.equipment_id,
        e.equipment_name

    ORDER BY total DESC
");

$activeEquipmentStmt->execute([$user_id]);

$equipmentActive =
    $activeEquipmentStmt->fetchAll(PDO::FETCH_ASSOC);




$monthlyRentalStmt = $pdo->prepare("
    SELECT
        DATE_FORMAT(r.start_date, '%b') AS month_name,
        MONTH(r.start_date) AS month_number,
        COUNT(*) AS total

    FROM reservation r

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    WHERE ue.user_id = ?
      AND YEAR(r.start_date) = YEAR(CURDATE())

    GROUP BY
        MONTH(r.start_date),
        DATE_FORMAT(r.start_date, '%b')

    ORDER BY
        month_number
");

$monthlyRentalStmt->execute([$user_id]);

$monthlyRentals =
    $monthlyRentalStmt->fetchAll(PDO::FETCH_ASSOC);



$statusRentalStmt = $pdo->prepare("
    SELECT
        r.status,
        COUNT(*) AS total

    FROM reservation r

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    WHERE ue.user_id = ?

    GROUP BY r.status

    ORDER BY total DESC
");

$statusRentalStmt->execute([$user_id]);

$statusRentals =
    $statusRentalStmt->fetchAll(PDO::FETCH_ASSOC);


$monthlyRevenueStmt = $pdo->prepare("
    SELECT
        DATE_FORMAT(p.payment_date, '%b') AS month_name,
        MONTH(p.payment_date) AS month_number,
        COALESCE(SUM(p.amount), 0) AS total

    FROM payment p

    INNER JOIN reservation r
        ON p.reservation_id = r.reservation_id

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    WHERE ue.user_id = ?

      AND r.status IN ('Approved', 'Ongoing', 'Completed')

      AND r.payment_status = 'Paid'

      AND p.payment_method IN (
          'Cash',
          'Online Payment'
      )

    GROUP BY
        MONTH(p.payment_date),
        DATE_FORMAT(p.payment_date, '%b')

    ORDER BY
        month_number
");

$monthlyRevenueStmt->execute([$user_id]);

$monthlyRevenue =
    $monthlyRevenueStmt->fetchAll(PDO::FETCH_ASSOC);



$paymentMethodsStmt = $pdo->prepare("
    SELECT
        p.payment_method,
        COUNT(*) AS total

    FROM payment p

    INNER JOIN reservation r
        ON p.reservation_id = r.reservation_id

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    WHERE ue.user_id = ?

      AND r.payment_status = 'Paid'

    GROUP BY p.payment_method

    ORDER BY total DESC
");

$paymentMethodsStmt->execute([$user_id]);

$paymentMethods =
    $paymentMethodsStmt->fetchAll(PDO::FETCH_ASSOC);


$ratings = [];

$activeTab = 'pending';



/* =========================================================
   EQUIPMENT SCHEDULE CALENDAR EVENTS
   Uses the existing provider $reservations data
========================================================= */

$calendarEvents = [];

if (!empty($reservations)) {

    foreach ($reservations as $row) {

        /*
         * Only show active provider reservations
         */
        $reservationStatus = trim((string)($row['status'] ?? ''));

        if (!in_array(
            $reservationStatus,
            ['Approved', 'Ongoing'],
            true
        )) {
            continue;
        }

        /* =====================================================
           RENTER NAME
        ===================================================== */

        $renterName = trim(
            (string)($row['renter_name'] ?? '')
        );

        if ($renterName === '') {
            $renterName = 'Unknown Renter';
        }


        /* =====================================================
           EQUIPMENT NAME
        ===================================================== */

        $equipmentName = trim(
            (string)($row['equipment_name'] ?? '')
        );

        if ($equipmentName === '') {
            $equipmentName = 'Unknown Equipment';
        }


        /* =====================================================
           ADDRESS
        ===================================================== */

        $address = trim(
            (string)(
                $row['renter_address']
                ?? $row['address']
                ?? ''
            )
        );

        if ($address === '') {
            $address = 'Address not provided';
        }


        /* =====================================================
           START DATE
        ===================================================== */

        $startDate = $row['start_date'] ?? '';

        if ($startDate === '') {
            continue;
        }


        /* =====================================================
           END DATE

           FullCalendar uses an EXCLUSIVE end date
           for all-day events.

           Example:
           Actual reservation:
           January 10 - January 12

           Calendar:
           January 10 through January 12

           Therefore add 1 day.
        ===================================================== */

        $endDate = $row['end_date'] ?? $startDate;

        $calendarEndDate = date(
            'Y-m-d',
            strtotime($endDate . ' +1 day')
        );


        /* =====================================================
           CONTACT
        ===================================================== */

        $contactNo = trim(
            (string)(
                $row['renter_contact']
                ?? $row['contact_no']
                ?? ''
            )
        );

        $email = trim(
            (string)(
                $row['renter_email']
                ?? $row['email']
                ?? ''
            )
        );


        /* =====================================================
           CALENDAR EVENT TITLE
        ===================================================== */

        $eventTitle =
            $renterName .
            ' - ' .
            $equipmentName;


        /* =====================================================
           CREATE EVENT
        ===================================================== */

        $calendarEvents[] = [

            'id' => (string)(
                $row['reservation_id'] ?? ''
            ),

            'title' => $eventTitle,

            'start' => $startDate,

            'end' => $calendarEndDate,

            'allDay' => true,

            'extendedProps' => [

                'reservation_id' =>
                    (string)(
                        $row['reservation_id'] ?? ''
                    ),

                'renter' =>
                    $renterName,

                'renter_name' =>
                    $renterName,

                'equipment' =>
                    $equipmentName,

                'equipment_name' =>
                    $equipmentName,

                'address' =>
                    $address,

                'contact_no' =>
                    $contactNo,

                'email' =>
                    $email,

                'status' =>
                    $reservationStatus,

                'start_date' =>
                    $startDate,

                'end_date' =>
                    $endDate
            ]
        ];
    }
}

?>

<?php include 'notifications.php'; ?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <title>Rental Transactions</title>

    <link rel="stylesheet"
          href="../styles/fontawesome/css/all.min.css">

    <link rel="stylesheet"
          href="../styles/css/rental_requests.css">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
    

</head>

<body>


<!-- =====================================================
         TOPBAR
    ===================================================== -->

    <div class="topbar">

        <!-- LOGO -->

        <div class="logo">

            <img src="../uploads/logo.png">

        </div>


        <!-- RIGHT SIDE -->

        <div class="topbar-right">

            <!-- USER + NOTIFICATION -->

            <div class="user-top">

                <!-- NOTIFICATION BELL -->

                <button
                    type="button"
                    class="notification-bell"
                    onclick="openNotificationModal()"
                    aria-label="Notifications"
                    title="Notifications"
                >

                    <i class="fa-solid fa-bell"></i>

                    <?php if ($unread > 0): ?>

                        <span class="notif-badge">
                            <?= $unread > 99 ? '99+' : $unread; ?>
                        </span>

                    <?php endif; ?>

                </button>


                <!-- USERNAME + PROFILE IMAGE -->

                <div class="user-name">

                    <img
                        src="<?= !empty($user['user_img'])
                            ? '../uploads/profiles/' . htmlspecialchars($user['user_img'])
                            : '../uploads/profiles/default.png'; ?>"
                        alt="User Avatar"
                        class="uimage"
                    >

                    <?= isset($_SESSION['user_name'])
                        ? strtoupper(htmlspecialchars($_SESSION['user_name']))
                        : 'GUEST'; ?>

                </div>

            </div>


            <!-- =================================================
                 NAVIGATION
            ================================================== -->

            <div class="nav-links">

                <a href="dashboard.php" >

                    <i class="fa fa-home"></i>
                    Home

                </a>


                <a href="equipment.php">

                    <i class="fa fa-tools"></i>
                    Equipment

                </a>


                <a href="rental_requests.php" class="request-link active">

                    <i class="fa-solid fa-file-signature"></i>

                    <?php if ($pendingCount > 0): ?>

                        <span class="request-badge">
                            <?= $pendingCount; ?>
                        </span>

                    <?php endif; ?>

                    Transactions

                </a>


                <a href="account.php">

                    <i class="fa fa-user"></i>
                    Account

                </a>


                <a href="../php/logout.php" class="logout-btn">

                    <i class="fa-solid fa-right-from-bracket"></i>
                    Logout

                </a>

            </div>

        </div>

    </div>





<!-- =========================================================
     TRANSACTIONS
========================================================= -->

<div class="rent-container">


    <!-- =====================================================
         TRANSACTION TABS
    ====================================================== -->

    <div class="transaction-tabs">

        <!-- AS RENTER -->
        <button
            type="button"
            class="transaction-tab active"
            data-tab="renter"
            onclick="switchTransactionTab('renter')"
        >
            <i class="fa-solid fa-user"></i>
            As Renter
        </button>

        <?php if ($hasOwnedEquipment): ?>

            <!-- AS PROVIDER -->
            <button
                type="button"
                class="transaction-tab"
                data-tab="provider"
                onclick="switchTransactionTab('provider')"
            >
                <i class="fa-solid fa-tractor"></i>
                As Provider
            </button>

        <?php endif; ?>

    </div>



    <!-- =====================================================
         AS RENTER
    ====================================================== -->

    <div
        id="renterTab"
        class="transaction-content"
    >
        <!-- NAV TABS -->
        <div class="account-container">

            <div class="tabs" role="tablist">

                <!-- PENDING -->
                <button
                    type="button"
                    class="tab-btn <?= $activeTab == 'pending' ? 'active' : '' ?>"
                    role="tab"
                    aria-selected="<?= $activeTab == 'pending' ? 'true' : 'false' ?>"
                    onclick="showTab('pending', this)">

                    <span class="tab-name">
                        Pending<span class="tab-badge"><?= $pendingReservationsCount ?></span>
                    </span>

                </button>


                <!-- APPROVED -->
                <button
                    type="button"
                    class="tab-btn <?= $activeTab == 'approved' ? 'active' : '' ?>"
                    role="tab"
                    aria-selected="<?= $activeTab == 'approved' ? 'true' : 'false' ?>"
                    onclick="showTab('approved', this)">

                    <span class="tab-name">
                        Approved<span class="tab-badge"><?= $approvedReservationsCount ?></span>
                    </span>

                </button>


                <!-- CANCELLED -->
                <button
                    type="button"
                    class="tab-btn <?= $activeTab == 'cancelled' ? 'active' : '' ?>"
                    role="tab"
                    aria-selected="<?= $activeTab == 'cancelled' ? 'true' : 'false' ?>"
                    onclick="showTab('cancelled', this)">

                    <span class="tab-name">
                        Cancelled<span class="tab-badge"><?= $cancelledReservationsCount ?></span>
                    </span>

                </button>


                <!-- COMPLETED -->
                <button
                    type="button"
                    class="tab-btn <?= $activeTab == 'completed' ? 'active' : '' ?>"
                    role="tab"
                    aria-selected="<?= $activeTab == 'completed' ? 'true' : 'false' ?>"
                    onclick="showTab('completed', this)">

                    <span class="tab-name">
                        Completed<span class="tab-badge"><?= $completedReservationsCount ?></span>
                    </span>

                </button>


                <!-- HISTORY -->
                <button
                    type="button"
                    class="tab-btn <?= $activeTab == 'history' ? 'active' : '' ?>"
                    role="tab"
                    aria-selected="<?= $activeTab == 'history' ? 'true' : 'false' ?>"
                    onclick="showTab('history', this)">

                    <span class="tab-name">
                        History<span class="tab-badge"><?= $historyReservationsCount ?></span>
                    </span>

                </button>

            </div>


            <div class="tab-wrapper">

                <div
                    id="pending"
                    class="tab-content <?= $activeTab == 'pending' ? 'active' : '' ?>">
                    <?php include "tabs/pending_rentals.php"; ?>
                </div>


                <div
                    id="approved"
                    class="tab-content <?= $activeTab == 'approved' ? 'active' : '' ?>">
                    <?php include "tabs/approved_rentals.php"; ?>
                </div>


                <div
                    id="cancelled"
                    class="tab-content <?= $activeTab == 'cancelled' ? 'active' : '' ?>">
                    <?php include "tabs/cancelled_rentals.php"; ?>
                </div>


                <div
                    id="completed"
                    class="tab-content <?= $activeTab == 'completed' ? 'active' : '' ?>">
                    <?php include "tabs/completed_rentals.php"; ?>
                </div>


                <div
                    id="history"
                    class="tab-content <?= $activeTab == 'history' ? 'active' : '' ?>">
                    <?php include "tabs/history.php"; ?>
                </div>

            </div>

        </div>
        

    </div>



    <!-- =====================================================
         AS PROVIDER
    ====================================================== -->

<?php if ($hasOwnedEquipment): ?>

<div
    id="providerTab"
    class="transaction-content"
    style="display:none;"
>

    <div class="provider-header">

        <div class="provider-title">

            <h2>
                <i class="fa-solid fa-clipboard-list"></i>
                Rental Transactions
            </h2>

        </div>


        <div class="provider-actions">

            <select
                id="analytics"
                class="modal-select-analytics"
                onchange="handleAnalyticsChange(this)"
            >

                <option value="">
                    Select Analytics
                </option>

                <option value="analytics-equipment">
                    Equipment Analytics
                </option>

                <option value="analytics-rentals">
                    Total Rentals
                </option>

                <option value="analytics-active">
                    Active Rentals
                </option>

                <option value="analytics-revenue">
                    Total Revenue
                </option>

                <option value="analytics-ratings">
                    Ratings
                </option>

            </select>


            <button
                type="button"
                class="equipment-schedule-btn"
                onclick="openEquipmentSchedule()"
            >
                <i class="fa-solid fa-calendar-days"></i>
                Equipment Schedule
            </button>

        </div>

    </div>


    <!-- PROVIDER TABLE -->

    <div class="table-wrapper">

        <table class="rent-table">

            <thead>

                <tr>

                    <th>Renter</th>
                    <th>Address</th>
                    <th>Contact</th>
                    <th>Equipment</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Quantity</th>
                    <th>Status / Action</th>
                    <th>Payment Confirmation</th>
                    <th>Request End Date</th>
                    <th>Extension Status / Action</th>
                    <th>Return Status</th>

                </tr>

            </thead>


            <tbody>

                <?php if (!empty($reservations)): ?>

                    <?php foreach ($reservations as $r): ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars(
                                    $r['renter_name'] ?? 'N/A'
                                ); ?>
                            </td>


                            <td>
                                <?= htmlspecialchars(
                                    $r['renter_address'] ?? 'N/A'
                                ); ?>
                            </td>


                            <td>

                                <?= htmlspecialchars(
                                    $r['renter_contact'] ?? 'N/A'
                                ); ?>

                                <br>

                                <?= htmlspecialchars(
                                    $r['renter_email'] ?? 'N/A'
                                ); ?>

                            </td>


                            <td>
                                <?= htmlspecialchars(
                                    $r['equipment_name'] ?? 'N/A'
                                ); ?>
                            </td>


                            <td>
                                <?= htmlspecialchars(
                                    $r['start_date'] ?? 'N/A'
                                ); ?>
                            </td>


                            <td>
                                <?= htmlspecialchars(
                                    $r['end_date'] ?? 'N/A'
                                ); ?>
                            </td>


                            <td>
                                <?= htmlspecialchars(
                                    $r['quantity'] ?? '0'
                                ); ?>
                            </td>


                            <!-- STATUS -->

                            <td>

                                <?php
                                $reservationStatus =
                                    trim((string)($r['status'] ?? ''));
                                ?>


                                <?php if ($reservationStatus === 'Pending'): ?>

                                    <span class="status pending">
                                        Pending
                                    </span>


                                    <div class="action-buttons">

                                        <button
                                            type="button"
                                            class="approve-btn"
                                            onclick="updateReservation(
                                                <?= (int)$r['reservation_id']; ?>,
                                                'Approved'
                                            )"
                                        >
                                            <i class="fas fa-check"></i>
                                        </button>


                                        <button
                                            type="button"
                                            class="decline-btn"
                                            onclick="updateReservation(
                                                <?= (int)$r['reservation_id']; ?>,
                                                'Declined'
                                            )"
                                        >   
                                            <i class="fas fa-times"></i>
                                        </button>

                                    </div>


                                <?php elseif ($reservationStatus === 'Approved'): ?>

                                    <span class="status approved">
                                        Approved
                                    </span>


                                <?php elseif ($reservationStatus === 'Declined'): ?>

                                    <span class="status declined">
                                        Declined
                                    </span>


                                <?php elseif ($reservationStatus === 'Cancelled'): ?>

                                    <span class="status cancelled">
                                        Cancelled
                                    </span>


                                <?php elseif ($reservationStatus === 'Ongoing'): ?>

                                    <span class="status ongoing">
                                        Ongoing
                                    </span>


                                <?php elseif ($reservationStatus === 'Completed'): ?>

                                    <span class="status completed">
                                        Completed
                                    </span>


                                <?php else: ?>

                                    <span class="status">
                                        <?= htmlspecialchars(
                                            $reservationStatus ?: 'Unknown'
                                        ); ?>
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- PAYMENT -->

                            <td>

                                <?php

                                $paymentMethod =
                                    trim((string)($r['payment_method'] ?? ''));

                                $paymentConfirmation =
                                    trim((string)($r['payment_confirmation'] ?? ''));

                                $paymentStatus =
                                    trim((string)($r['payment_status'] ?? 'Unpaid'));

                                ?>


                                <?php if ($paymentMethod === ''): ?>

                                    <span class="payment-badge payment-unpaid">
                                        -----
                                    </span>


                                <?php elseif ($paymentStatus !== 'Paid'): ?>

                                    <span class="payment-badge payment-unpaid">
                                        Unpaid
                                    </span>


                                <?php elseif ($paymentMethod === 'Cash'): ?>

                                    <?php if (
                                        strtolower($paymentConfirmation) ===
                                        'confirmed'
                                    ): ?>

                                        <span class="payment-badge payment-confirmed">

                                            <i class="fas fa-check-circle"></i>

                                            Confirmed

                                        </span>

                                    <?php else: ?>

                                        <button
                                            type="button"
                                            class="confirm-payment-btn"
                                            onclick="confirmPayment(
                                                <?= (int)$r['reservation_id']; ?>
                                            )"
                                        >

                                            <i class="fas fa-money-bill-wave"></i>

                                            Confirm Payment

                                        </button>

                                    <?php endif; ?>


                                <?php elseif ($paymentMethod === 'Online Payment'): ?>

                                    <span class="payment-badge payment-confirmed">

                                        <i class="fas fa-check-circle"></i>

                                        Automatically Confirmed

                                    </span>


                                <?php else: ?>

                                    <span class="payment-badge payment-unpaid">
                                        <?= htmlspecialchars($paymentMethod); ?>
                                    </span>

                                <?php endif; ?>

                                <?php if (
                                    $r['status'] === 'Approved' &&
                                    $paymentStatus !== 'Paid'
                                ): ?>

                                    <button
                                        type="button"
                                        class="confirm-payment-btn"
                                        onclick="markRentalPaid(
                                            <?= (int)$r['reservation_id']; ?>
                                        )"
                                    >
                                        <i class="fas fa-money-bill-wave"></i>
                                        Paid
                                    </button>

                                <?php endif; ?>

                            </td>

                            <!-- REQUEST END DATE -->
                            <td>

                                <?php if (!empty($r['requested_end_date'])): ?>

                                    <?= htmlspecialchars(
                                        date(
                                            'M d, Y h:i A',
                                            strtotime($r['requested_end_date'])
                                        )
                                    ); ?>

                                <?php else: ?>

                                    <span style="color:#777;">—</span>

                                <?php endif; ?>

                            </td>

                            <!-- EXTENSION STATUS / ACTION -->
                            <td>
                                <?php
                                    $extensionStatus = trim((string)($r['extend_status'] ?? 'None'));
                                ?>

                                <div class="extension-status-container">

                                    <!-- Extension Status -->
                                    <?php if ($extensionStatus === 'Pending'): ?>

                                        <span class="extension-status pending">
                                            Pending
                                        </span>

                                        <!-- Action Buttons -->
                                        <div class="extension-action-buttons">
                                            <button
                                                type="button"
                                                class="extension-approve-btn"
                                                onclick="handleExtension(
                                                    <?= (int)$r['reservation_id']; ?>,
                                                    'approve'
                                                )"
                                            >
                                                <i class="fas fa-check"></i>
                                            </button>

                                            <button
                                                type="button"
                                                class="extension-decline-btn"
                                                onclick="handleExtension(
                                                    <?= (int)$r['reservation_id']; ?>,
                                                    'decline'
                                                )"
                                            >
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>

                                    <?php elseif ($extensionStatus === 'Approved'): ?>

                                        <span class="extension-status approved">
                                            Approved
                                        </span>

                                    <?php elseif ($extensionStatus === 'Declined'): ?>

                                        <span class="extension-status declined">
                                            Declined
                                        </span>

                                    <?php else: ?>

                                        <span class="extension-status none">
                                            —
                                        </span>

                                    <?php endif; ?>

                                </div>
                            </td>

                            <!-- RETURN STATUS -->

                            <td>

                                <?php
                                $returnStatus =
                                    trim((string)($r['return_status'] ?? ''));
                                ?>


                                <?php if (
                                    in_array(
                                        $reservationStatus,
                                        [
                                            'Pending',
                                            'Declined',
                                            'Cancelled'
                                        ],
                                        true
                                    )
                                ): ?>

                                    <span class="return-status not-applicable">
                                        —
                                    </span>


                                <?php elseif ($returnStatus === 'Not Returned'): ?>

                                    <span class="return-status not-returned">
                                        Not Returned
                                    </span>


                                <?php elseif ($returnStatus === 'Return Pending'): ?>

                                    <div class="return-action-buttons">

                                        <button
                                            type="button"
                                            class="confirm-return-btn"
                                            onclick="confirmReturn(
                                                <?= (int)$r['reservation_id']; ?>
                                            )"
                                        >
                                            Confirm Return
                                        </button>


                                        <button
                                            type="button"
                                            class="decline-return-btn"
                                            onclick="declineReturn(
                                                <?= (int)$r['reservation_id']; ?>
                                            )"
                                        >
                                            Decline
                                        </button>

                                    </div>


                                <?php elseif ($returnStatus === 'Returned'): ?>

                                    <span class="return-status returned">
                                        Returned
                                    </span>


                                <?php elseif ($returnStatus === 'Return Declined'): ?>

                                    <span class="return-status declined">
                                        Return Declined
                                    </span>


                                <?php else: ?>

                                    <span class="return-status not-applicable">
                                        —
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>


                <?php else: ?>

                    <tr>

                        <td
                            colspan="12"
                            style="text-align:center;"
                        >
                            No rental requests found.
                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

<!-- =========================================================
     PROVIDER ANALYTICS MODAL
========================================================= -->

<div
    id="providerAnalyticsModal"
    class="analytics-modal"
    style="display:none;"
    aria-hidden="true"
>


<div class="analytics-modal-overlay"></div>

<div class="analytics-modal-container">

    <!-- HEADER -->
    <div class="analytics-modal-header">

        <div class="analytics-modal-heading">

            <div class="analytics-modal-icon">
                <i
                    id="analyticsModalIcon"
                    class="fa-solid fa-chart-line"
                ></i>
            </div>

            <div>
                <h2 id="analyticsModalTitle">
                    Analytics
                </h2>

                <p id="analyticsModalSubtitle">
                    View your rental analytics.
                </p>
            </div>

        </div>

        <button
            type="button"
            class="analytics-modal-close"
            onclick="closeAnalyticsModal()"
            aria-label="Close Analytics"
            title="Close"
        >
            <i class="fa-solid fa-xmark"></i>
        </button>

    </div>


    <!-- BODY -->
    <div class="analytics-modal-body">

        <!-- =============================================
             EQUIPMENT ANALYTICS
        ============================================== -->
        <div
            id="analytics-equipment"
            class="analytics-content"
            style="display:none;"
        >

            <div class="analytics-grid">

                <div class="analytics-card">

                    <div class="analytics-card-header">
                        <h3>Equipment by Category</h3>
                    </div>

                    <div class="analytics-chart-wrapper">
                        <canvas id="categoryChart"></canvas>
                    </div>

                </div>


                <div class="analytics-card">

                    <div class="analytics-card-header">
                        <h3>Equipment Status</h3>
                    </div>

                    <div class="analytics-chart-wrapper">
                        <canvas id="statusChart"></canvas>
                    </div>

                </div>

            </div>

        </div>


        <!-- =============================================
             RENTAL ANALYTICS
        ============================================== -->
        <div
            id="analytics-rentals"
            class="analytics-content"
            style="display:none;"
        >

            <div class="analytics-grid">

                <div class="analytics-card analytics-card-wide">

                    <div class="analytics-card-header">
                        <h3>Monthly Rentals</h3>
                    </div>

                    <div class="analytics-chart-wrapper">
                        <canvas id="monthlyRentalChart"></canvas>
                    </div>

                </div>


                <div class="analytics-card">

                    <div class="analytics-card-header">
                        <h3>Rental Status</h3>
                    </div>

                    <div class="analytics-chart-wrapper">
                        <canvas id="statusRentalChart"></canvas>
                    </div>

                </div>

            </div>

        </div>


        <!-- =============================================
             ACTIVE RENTAL ANALYTICS
        ============================================== -->
        <div
            id="analytics-active"
            class="analytics-content"
            style="display:none;"
        >

            <div class="analytics-grid">

                <div class="analytics-card">

                    <div class="analytics-card-header">
                        <h3>Currently Rented Equipment</h3>
                    </div>

                    <div class="analytics-chart-wrapper">
                        <canvas id="activeEquipmentChart"></canvas>
                    </div>

                </div>


                <div class="analytics-card">

                    <div class="analytics-card-header">
                        <h3>Equipment Status</h3>
                    </div>

                    <div class="analytics-chart-wrapper">
                        <canvas id="activeStatusChart"></canvas>
                    </div>

                </div>

            </div>

        </div>


        <!-- =============================================
             REVENUE ANALYTICS
        ============================================== -->
        <div
            id="analytics-revenue"
            class="analytics-content"
            style="display:none;"
        >

            <div class="analytics-grid">

                <div class="analytics-card analytics-card-wide">

                    <div class="analytics-card-header">
                        <h3>Monthly Revenue</h3>
                    </div>

                    <div class="analytics-chart-wrapper">
                        <canvas id="revenueChart"></canvas>
                    </div>

                </div>


                <div class="analytics-card">

                    <div class="analytics-card-header">
                        <h3>Payment Methods</h3>
                    </div>

                    <div
                        id="paymentAnalysisContent"
                        class="payment-analysis-content"
                    >
                    </div>

                    <div class="analytics-chart-wrapper">
                        <canvas id="paymentMethodChart"></canvas>
                    </div>

                </div>

            </div>

        </div>


        <!-- =============================================
             RATINGS ANALYTICS
        ============================================== -->
        <div
            id="analytics-ratings"
            class="analytics-content"
            style="display:none;"
        >

            <div class="analytics-grid">

                <div class="analytics-card analytics-card-wide">

                    <div class="analytics-card-header">
                        <h3>Equipment Ratings</h3>
                    </div>

                    <div class="analytics-chart-wrapper">
                        <canvas id="ratingChart"></canvas>
                    </div>

                </div>

            </div>

        </div>

    </div>

</div>


</div>

<!-- =========================================================
     EQUIPMENT SCHEDULE MODAL
========================================================= -->

<div
    id="equipmentScheduleModal"
    class="equipment-schedule-modal"
    aria-hidden="true"
>

    <div
        class="equipment-schedule-overlay"
        onclick="closeEquipmentSchedule()"
    ></div>


    <div class="equipment-schedule-container">

        <!-- =================================================
             HEADER
        ================================================== -->

        <div class="equipment-schedule-header">

            <div class="equipment-schedule-heading">

                <div class="equipment-schedule-icon">
                    <i class="fa-solid fa-calendar-days"></i>
                </div>

                <div>

                    <h2>
                        Equipment Schedule
                    </h2>

                    <p>
                        Monitor your equipment reservations and rental schedules.
                    </p>

                </div>

            </div>


            <button
                type="button"
                class="equipment-schedule-close"
                onclick="closeEquipmentSchedule()"
                aria-label="Close Equipment Schedule"
                title="Close"
            >
                <i class="fa-solid fa-xmark"></i>
            </button>

        </div>


        <!-- =================================================
             CALENDAR
        ================================================== -->

        <div class="equipment-schedule-body">

            <div
                id="equipmentCalendar"
                class="equipment-calendar"
            ></div>

        </div>

    </div>

</div>


<!-- =========================================================
     RESERVATION DETAILS MODAL
========================================================= -->

<div
    id="scheduleReservationModal"
    class="schedule-reservation-modal"
    aria-hidden="true"
>

    <div
        class="schedule-reservation-overlay"
        onclick="closeScheduleReservationModal()"
    ></div>


    <div class="schedule-reservation-container">

        <div class="schedule-reservation-header">

            <div>

                <h2>
                    <i class="fa-solid fa-file-lines"></i>
                    Reservation Details
                </h2>

                <p>
                    Equipment rental information
                </p>

            </div>


            <button
                type="button"
                class="schedule-reservation-close"
                onclick="closeScheduleReservationModal()"
            >
                <i class="fa-solid fa-xmark"></i>
            </button>

        </div>


        <div class="schedule-reservation-body">

            <div class="schedule-detail">

                <span class="schedule-detail-label">
                    Equipment
                </span>

                <span
                    id="modalEquipment"
                    class="schedule-detail-value"
                >
                    —
                </span>

            </div>


            <div class="schedule-detail">

                <span class="schedule-detail-label">
                    Renter
                </span>

                <span
                    id="modalRenter"
                    class="schedule-detail-value"
                >
                    —
                </span>

            </div>


            <div class="schedule-detail">

                <span class="schedule-detail-label">
                    Address
                </span>

                <span
                    id="modalBarangay"
                    class="schedule-detail-value"
                >
                    —
                </span>

            </div>


            <div class="schedule-detail">

                <span class="schedule-detail-label">
                    Contact Number
                </span>

                <span
                    id="modalContact"
                    class="schedule-detail-value"
                >
                    —
                </span>

            </div>


            <div class="schedule-detail">

                <span class="schedule-detail-label">
                    Email
                </span>

                <span
                    id="modalEmail"
                    class="schedule-detail-value"
                >
                    —
                </span>

            </div>


            <div class="schedule-detail">

                <span class="schedule-detail-label">
                    Schedule
                </span>

                <span
                    id="modalSchedule"
                    class="schedule-detail-value"
                >
                    —
                </span>

            </div>


            <div class="schedule-detail">

                <span class="schedule-detail-label">
                    Status
                </span>

                <span
                    id="modalStatus"
                    class="schedule-detail-status"
                >
                    —
                </span>

            </div>

        </div>

    </div>

</div>


</div>

<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>

/* =========================================================
   GLOBAL HELPERS
========================================================= */

function showError(message) {
    const text = message || 'Please try again.';

    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'error',
            title: 'Something Went Wrong',
            text: text,
            confirmButtonColor: '#d33'
        });
    } else {
        alert(text);
    }
}


/* =========================================================
   SUCCESS MESSAGE
========================================================= */

function showSuccess(title, message, reload = true) {
    if (typeof Swal === 'undefined') {
        alert(message || 'Operation completed successfully.');

        if (reload) {
            window.location.reload();
        }

        return;
    }

    Swal.fire({
        icon: 'success',
        title: title || 'Success',
        text: message || 'Operation completed successfully.',
        confirmButtonColor: '#256428'
    }).then(function () {
        if (reload) {
            window.location.reload();
        }
    });
}


/* =========================================================
   SAFE JSON RESPONSE
========================================================= */

async function getJsonResponse(response) {

    const text = await response.text();

    console.log('Server response:', text);

    if (!response.ok) {
        console.error(
            'HTTP Error:',
            response.status,
            text
        );

        throw new Error(
            'Server returned HTTP ' + response.status + '.'
        );
    }

    if (!text.trim()) {
        throw new Error(
            'The server returned an empty response.'
        );
    }

    try {

        return JSON.parse(text);

    } catch (error) {

        console.error(
            'Invalid JSON response:',
            text
        );

        throw new Error(
            'The server returned an invalid response.'
        );
    }
}



/* =========================================================
   PROVIDER MARK RENTAL AS PAID
========================================================= */

async function markRentalPaid(reservationId) {

    reservationId = parseInt(reservationId, 10);

    if (!reservationId || reservationId < 1) {

        showError('Invalid reservation ID.');

        return;
    }


    /* =====================================================
       SWEETALERT CONFIRMATION
    ===================================================== */

    if (typeof Swal === 'undefined') {

        if (
            !confirm(
                'Are you sure you want to mark this rental as Paid?'
            )
        ) {
            return;
        }

    } else {

        const result = await Swal.fire({

            title: 'Mark Rental as Paid?',

            text:
                'This will record the payment as Cash and confirm the payment.',

            icon: 'question',

            showCancelButton: true,

            confirmButtonColor: '#256428',

            cancelButtonColor: '#6c757d',

            confirmButtonText: 'Yes, Mark as Paid',

            cancelButtonText: 'No',

            reverseButtons: true

        });

        if (!result.isConfirmed) {
            return;
        }
    }


    /* =====================================================
       LOADING
    ===================================================== */

    if (typeof Swal !== 'undefined') {

        Swal.fire({

            title: 'Updating Payment...',

            text: 'Please wait.',

            allowOutsideClick: false,

            allowEscapeKey: false,

            didOpen: function () {

                Swal.showLoading();

            }

        });

    }


    /* =====================================================
       SEND REQUEST
    ===================================================== */

    try {

        const data = await postRequest(
            '../php/provider/mark_paid.php',
            {
                reservation_id: reservationId
            }
        );


        console.log(
            'Mark paid response:',
            data
        );


        if (!isSuccessfulResponse(data)) {

            throw new Error(
                getResponseMessage(
                    data,
                    'Unable to mark rental as paid.'
                )
            );

        }


        /* =================================================
           SUCCESS
        ================================================= */

        showSuccess(
            'Payment Confirmed',
            getResponseMessage(
                data,
                'The rental has been marked as paid.'
            )
        );


    } catch (error) {

        console.error(
            'Mark paid error:',
            error
        );

        showError(
            error.message ||
            'Something went wrong while updating the payment.'
        );

    }
}

/* =========================================================
   SAFE FETCH POST
========================================================= */

async function postRequest(url, data) {

    const body = new URLSearchParams();

    Object.keys(data || {}).forEach(function (key) {
        body.append(
            key,
            data[key] == null ? '' : String(data[key])
        );
    });

    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type':
                'application/x-www-form-urlencoded; charset=UTF-8',

            'X-Requested-With':
                'XMLHttpRequest',

            'Accept':
                'application/json'
        },
        body: body.toString()
    });

    return await getJsonResponse(response);
}


/* =========================================================
   CHECK BACKEND SUCCESS
========================================================= */

function isSuccessfulResponse(data) {

    if (!data || typeof data !== 'object') {
        return false;
    }

    return (
        data.success === true ||
        data.status === 'success' ||
        data.status === 'Success'
    );
}


/* =========================================================
   GET BACKEND ERROR MESSAGE
========================================================= */

function getResponseMessage(data, fallback) {

    if (
        data &&
        typeof data.message === 'string' &&
        data.message.trim() !== ''
    ) {
        return data.message;
    }

    if (
        data &&
        typeof data.error === 'string' &&
        data.error.trim() !== ''
    ) {
        return data.error;
    }

    return fallback;
}


/* =========================================================
   RENTER TAB SWITCHING
========================================================= */

function showTab(tabId, button) {

    const renterTab =
        document.getElementById('renterTab');

    if (!renterTab) {
        console.warn(
            'Renter tab container was not found.'
        );
        return;
    }

    const contents =
        renterTab.querySelectorAll('.tab-content');

    contents.forEach(function (content) {
        content.classList.remove('active');
        content.style.display = 'none';
    });

    const buttons =
        renterTab.querySelectorAll('.tab-btn');

    buttons.forEach(function (tabButton) {

        tabButton.classList.remove('active');

        tabButton.setAttribute(
            'aria-selected',
            'false'
        );
    });

    const selectedTab =
        document.getElementById(tabId);

    if (!selectedTab) {

        console.warn(
            'Tab not found:',
            tabId
        );

        return;
    }

    selectedTab.classList.add('active');
    selectedTab.style.display = 'block';

    if (button) {

        button.classList.add('active');

        button.setAttribute(
            'aria-selected',
            'true'
        );
    }
}


/* =========================================================
   TRANSACTION TAB SWITCHING
========================================================= */

function switchTransactionTab(tab) {

    const renterTab =
        document.getElementById('renterTab');

    const providerTab =
        document.getElementById('providerTab');

    const buttons =
        document.querySelectorAll('.transaction-tab');

    buttons.forEach(function (button) {
        button.classList.remove('active');
        button.setAttribute(
            'aria-selected',
            'false'
        );
    });

    if (tab === 'renter') {

        if (renterTab) {
            renterTab.style.display = 'block';
        }

        if (providerTab) {
            providerTab.style.display = 'none';
        }

        const renterButton =
            document.querySelector(
                '.transaction-tab[data-tab="renter"]'
            );

        if (renterButton) {

            renterButton.classList.add('active');

            renterButton.setAttribute(
                'aria-selected',
                'true'
            );

        } else if (buttons[0]) {

            buttons[0].classList.add('active');

            buttons[0].setAttribute(
                'aria-selected',
                'true'
            );
        }

        return;
    }


    if (tab === 'provider') {

        if (!providerTab) {

            showError(
                'Provider transactions are not available.'
            );

            return;
        }

        if (renterTab) {
            renterTab.style.display = 'none';
        }

        providerTab.style.display = 'block';

        const providerButton =
            document.querySelector(
                '.transaction-tab[data-tab="provider"]'
            );

        if (providerButton) {

            providerButton.classList.add('active');

            providerButton.setAttribute(
                'aria-selected',
                'true'
            );

        } else if (buttons[1]) {

            buttons[1].classList.add('active');

            buttons[1].setAttribute(
                'aria-selected',
                'true'
            );
        }

        return;
    }

    console.warn(
        'Unknown transaction tab:',
        tab
    );
}


/* =========================================================
   UPDATE RESERVATION
========================================================= */

async function updateReservation(
    reservationId,
    status
) {

    reservationId =
        parseInt(reservationId, 10);

    if (!reservationId || reservationId < 1) {

        showError(
            'Invalid reservation ID.'
        );

        return;
    }

    status = String(status || '').trim();

    if (
        status !== 'Approved' &&
        status !== 'Declined'
    ) {

        showError(
            'Invalid reservation status.'
        );

        return;
    }

    const approving =
        status === 'Approved';

    if (typeof Swal === 'undefined') {

        const confirmed =
            confirm(
                approving
                    ? 'Approve this rental request?'
                    : 'Decline this rental request?'
            );

        if (!confirmed) {
            return;
        }

    } else {

        const result = await Swal.fire({

            title: approving
                ? 'Approve Request?'
                : 'Decline Request?',

            text: approving
                ? 'Are you sure you want to approve this rental request?'
                : 'Are you sure you want to decline this rental request?',

            icon: approving
                ? 'question'
                : 'warning',

            showCancelButton: true,

            confirmButtonText: approving
                ? 'Yes, Approve'
                : 'Yes, Decline',

            cancelButtonText: 'Cancel',

            confirmButtonColor: approving
                ? '#256428'
                : '#d33',

            cancelButtonColor: '#6c757d',

            reverseButtons: true
        });

        if (!result.isConfirmed) {
            return;
        }
    }


    if (typeof Swal !== 'undefined') {

        Swal.fire({
            title: approving
                ? 'Approving Request...'
                : 'Declining Request...',

            text: 'Please wait.',

            allowOutsideClick: false,
            allowEscapeKey: false,

            didOpen: function () {
                Swal.showLoading();
            }
        });
    }


    try {

        const data = await postRequest(
            '../php/provider/reservations.php',
            {
                reservation_id: reservationId,
                status: status
            }
        );

        console.log(
            'Reservation update response:',
            data
        );

        if (!isSuccessfulResponse(data)) {

            throw new Error(
                getResponseMessage(
                    data,
                    'Unable to update reservation.'
                )
            );
        }

        showSuccess(
            approving
                ? 'Request Approved!'
                : 'Request Declined!',

            getResponseMessage(
                data,
                'Reservation updated successfully.'
            )
        );

    } catch (error) {

        console.error(
            'Reservation update error:',
            error
        );

        showError(
            error.message ||
            'Unable to update the rental request.'
        );
    }
}


/* =========================================================
   CONFIRM RETURN
========================================================= */

async function confirmReturn(reservationId) {

    reservationId =
        parseInt(reservationId, 10);

    if (!reservationId || reservationId < 1) {

        showError(
            'Invalid reservation ID.'
        );

        return;
    }


    if (typeof Swal === 'undefined') {

        if (
            !confirm(
                'Are you sure the equipment has been returned by the renter?'
            )
        ) {
            return;
        }

    } else {

        const result = await Swal.fire({

            title: 'Confirm Return?',

            text:
                'Are you sure the equipment has been returned by the renter?',

            icon: 'question',

            showCancelButton: true,

            confirmButtonText:
                'Yes, Confirm Return',

            cancelButtonText:
                'Cancel',

            confirmButtonColor:
                '#256428',

            cancelButtonColor:
                '#6c757d',

            reverseButtons: true
        });

        if (!result.isConfirmed) {
            return;
        }
    }


    if (typeof Swal !== 'undefined') {

        Swal.fire({
            title: 'Confirming Return...',
            text: 'Please wait.',
            allowOutsideClick: false,
            allowEscapeKey: false,

            didOpen: function () {
                Swal.showLoading();
            }
        });
    }


    try {

        const data = await postRequest(
            '../php/provider/confirm_return.php',
            {
                reservation_id: reservationId
            }
        );

        console.log(
            'Confirm return response:',
            data
        );

        if (!isSuccessfulResponse(data)) {

            throw new Error(
                getResponseMessage(
                    data,
                    'Unable to confirm the return.'
                )
            );
        }

        showSuccess(
            'Return Confirmed!',

            getResponseMessage(
                data,
                'The equipment return has been confirmed.'
            )
        );

    } catch (error) {

        console.error(
            'Confirm return error:',
            error
        );

        showError(
            error.message ||
            'Unable to confirm the return.'
        );
    }
}


/* =========================================================
   DECLINE RETURN
========================================================= */

async function declineReturn(reservationId) {

    reservationId =
        parseInt(reservationId, 10);

    if (!reservationId || reservationId < 1) {

        showError(
            'Invalid reservation ID.'
        );

        return;
    }


    if (typeof Swal === 'undefined') {

        if (
            !confirm(
                'Are you sure you want to decline this return request?'
            )
        ) {
            return;
        }

    } else {

        const result = await Swal.fire({

            title: 'Decline Return?',

            text:
                'Are you sure you want to decline this return request?',

            icon: 'warning',

            showCancelButton: true,

            confirmButtonText:
                'Yes, Decline',

            cancelButtonText:
                'Cancel',

            confirmButtonColor:
                '#d33',

            cancelButtonColor:
                '#6c757d',

            reverseButtons: true
        });

        if (!result.isConfirmed) {
            return;
        }
    }


    if (typeof Swal !== 'undefined') {

        Swal.fire({
            title: 'Declining Return...',
            text: 'Please wait.',
            allowOutsideClick: false,
            allowEscapeKey: false,

            didOpen: function () {
                Swal.showLoading();
            }
        });
    }


    try {

        const data = await postRequest(
            '../php/provider/decline_return.php',
            {
                reservation_id: reservationId
            }
        );

        console.log(
            'Decline return response:',
            data
        );

        if (!isSuccessfulResponse(data)) {

            throw new Error(
                getResponseMessage(
                    data,
                    'Unable to decline the return.'
                )
            );
        }

        showSuccess(
            'Return Declined',

            getResponseMessage(
                data,
                'The return request was declined.'
            )
        );

    } catch (error) {

        console.error(
            'Decline return error:',
            error
        );

        showError(
            error.message ||
            'Unable to decline the return request.'
        );
    }
}


/* =========================================================
   CONFIRM CASH PAYMENT
========================================================= */

async function confirmPayment(reservationId) {

    reservationId =
        parseInt(reservationId, 10);

    if (!reservationId || reservationId < 1) {

        showError(
            'Invalid reservation ID.'
        );

        return;
    }


    if (typeof Swal === 'undefined') {

        if (
            !confirm(
                'Are you sure you want to confirm this cash payment?'
            )
        ) {
            return;
        }

    } else {

        const result = await Swal.fire({

            title: 'Confirm Payment?',

            text:
                'Are you sure you want to confirm this cash payment?',

            icon: 'question',

            showCancelButton: true,

            confirmButtonColor:
                '#2e7d32',

            cancelButtonColor:
                '#6c757d',

            confirmButtonText:
                'Yes, Confirm Payment',

            cancelButtonText:
                'Cancel',

            reverseButtons: true
        });

        if (!result.isConfirmed) {
            return;
        }
    }


    if (typeof Swal !== 'undefined') {

        Swal.fire({
            title: 'Confirming Payment...',
            text: 'Please wait.',
            allowOutsideClick: false,
            allowEscapeKey: false,

            didOpen: function () {
                Swal.showLoading();
            }
        });
    }


    try {

        const data = await postRequest(
            '../php/provider/confirm_payment.php',
            {
                reservation_id: reservationId
            }
        );

        console.log(
            'Confirm payment response:',
            data
        );

        if (!isSuccessfulResponse(data)) {

            throw new Error(
                getResponseMessage(
                    data,
                    'Unable to confirm payment.'
                )
            );
        }

        showSuccess(
            'Payment Confirmed',

            getResponseMessage(
                data,
                'Payment has been confirmed.'
            )
        );

    } catch (error) {

        console.error(
            'Confirm payment error:',
            error
        );

        showError(
            error.message ||
            'Something went wrong while confirming the payment.'
        );
    }
}


/* =========================================================
   HANDLE EXTENSION REQUEST
========================================================= */

async function handleExtension(reservationId, action) {

    reservationId = parseInt(reservationId, 10);

    if (!reservationId || reservationId < 1) {

        showError('Invalid reservation ID.');

        return;
    }

    action = String(action || '').trim().toLowerCase();

    if (
        action !== 'approve' &&
        action !== 'decline'
    ) {

        showError('Invalid extension action.');

        return;
    }


    const approving = action === 'approve';


    /* =====================================================
       CONFIRMATION
    ===================================================== */

    if (typeof Swal === 'undefined') {

        const confirmed = confirm(
            approving
                ? 'Approve this extension request?'
                : 'Decline this extension request?'
        );

        if (!confirmed) {
            return;
        }

    } else {

        const result = await Swal.fire({

            title: approving
                ? 'Approve Extension?'
                : 'Decline Extension?',

            text: approving
                ? 'Are you sure you want to approve this extension request?'
                : 'Are you sure you want to decline this extension request?',

            icon: approving
                ? 'question'
                : 'warning',

            showCancelButton: true,

            confirmButtonColor: approving
                ? '#2e7d32'
                : '#d33',

            cancelButtonColor: '#6c757d',

            confirmButtonText: approving
                ? 'Yes, Approve'
                : 'Yes, Decline',

            cancelButtonText: 'Cancel',

            reverseButtons: true

        });


        if (!result.isConfirmed) {
            return;
        }
    }


    /* =====================================================
       LOADING
    ===================================================== */

    if (typeof Swal !== 'undefined') {

        Swal.fire({

            title: approving
                ? 'Approving Extension...'
                : 'Declining Extension...',

            text: 'Please wait.',

            allowOutsideClick: false,

            allowEscapeKey: false,

            didOpen: function () {

                Swal.showLoading();

            }

        });
    }


    /* =====================================================
       SEND REQUEST
    ===================================================== */

    try {

        const response = await fetch(
            '../php/provider/handle_extension.php',
            {
                method: 'POST',

                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },

                body: JSON.stringify({

                    reservation_id: reservationId,

                    action: action

                })
            }
        );


        const text = await response.text();

        console.log(
            'Extension response:',
            text
        );


        if (!text.trim()) {

            throw new Error(
                'The server returned an empty response.'
            );
        }


        let data;

        try {

            data = JSON.parse(text);

        } catch (error) {

            console.error(
                'Invalid extension JSON:',
                text
            );

            throw new Error(
                'The server returned an invalid response.'
            );
        }


        if (!response.ok || !isSuccessfulResponse(data)) {

            throw new Error(
                getResponseMessage(
                    data,
                    approving
                        ? 'Unable to approve the extension request.'
                        : 'Unable to decline the extension request.'
                )
            );
        }


        /* =================================================
           SUCCESS
        ================================================= */

        await Swal.fire({

            icon: 'success',

            title: approving
                ? 'Extension Approved'
                : 'Extension Declined',

            text: getResponseMessage(
                data,
                approving
                    ? 'The extension request has been approved.'
                    : 'The extension request has been declined.'
            ),

            confirmButtonColor: '#2e7d32'

        });


        window.location.reload();


    } catch (error) {

        console.error(
            'Extension error:',
            error
        );


        showError(
            error.message ||
            'Something went wrong while processing the extension request.'
        );
    }
}

/* =========================================================
   ANALYTICS CONFIGURATION
========================================================= */

const analyticsModalInfo = {

    'analytics-equipment': {
        title: 'Equipment Analytics',
        subtitle: 'Overview of your equipment by category and status.',
        icon: 'fa-toolbox',
        loader: 'loadEquipmentAnalytics'
    },

    'analytics-rentals': {
        title: 'Rental Analytics',
        subtitle: 'View your rental activity and rental status.',
        icon: 'fa-handshake',
        loader: 'loadRentalAnalytics'
    },

    'analytics-active': {
        title: 'Active Rental Analytics',
        subtitle: 'View equipment currently being rented.',
        icon: 'fa-truck-fast',
        loader: 'loadActiveAnalytics'
    },

    'analytics-revenue': {
        title: 'Revenue Analytics',
        subtitle: 'View your monthly revenue and payment methods.',
        icon: 'fa-money-bill-wave',
        loader: 'loadRevenueAnalytics'
    },

    'analytics-ratings': {
        title: 'Ratings Analytics',
        subtitle: 'View the ratings received for your equipment.',
        icon: 'fa-star',
        loader: 'loadRatingsAnalytics'
    }

};


/* =========================================================
   ANALYTICS CHART STORAGE
========================================================= */

window.analyticsCharts = {};


/* =========================================================
   SAFE ARRAY
========================================================= */

function safeArray(value) {

    return Array.isArray(value)
        ? value
        : [];

}


/* =========================================================
   DESTROY EXISTING CHART
========================================================= */

function destroyAnalyticsChart(chartKey, canvasId) {

    try {

        /* Destroy chart stored by us */

        if (
            window.analyticsCharts &&
            window.analyticsCharts[chartKey]
        ) {

            window.analyticsCharts[chartKey].destroy();

            delete window.analyticsCharts[chartKey];

        }


        /* Also check Chart.js directly */

        const canvas =
            document.getElementById(canvasId);

        if (
            canvas &&
            typeof Chart !== 'undefined' &&
            typeof Chart.getChart === 'function'
        ) {

            const existingChart =
                Chart.getChart(canvas);

            if (existingChart) {
                existingChart.destroy();
            }

        }

    } catch (error) {

        console.warn(
            'Unable to destroy chart:',
            chartKey,
            error
        );

    }

}


/* =========================================================
   CREATE CHART SAFELY
========================================================= */

function createAnalyticsChart(
    chartKey,
    canvasId,
    config
) {

    const canvas =
        document.getElementById(canvasId);

    if (!canvas) {

        console.error(
            'Canvas not found:',
            canvasId
        );

        return null;

    }


    if (typeof Chart === 'undefined') {

        console.error(
            'Chart.js is not loaded.'
        );

        showError(
            'Chart.js could not be loaded.'
        );

        return null;

    }


    /* Always destroy old chart */

    destroyAnalyticsChart(
        chartKey,
        canvasId
    );


    try {

        const chart =
            new Chart(
                canvas,
                config
            );

        window.analyticsCharts[chartKey] =
            chart;

        return chart;

    } catch (error) {

        console.error(
            'Chart creation error:',
            chartKey,
            error
        );

        showError(
            'Unable to display this analytics chart.'
        );

        return null;

    }

}


/* =========================================================
   CHART EXISTENCE CHECK
========================================================= */

function chartAvailable(canvasId) {

    if (typeof Chart === 'undefined') {

        console.error(
            'Chart.js is not loaded.'
        );

        return false;

    }


    const canvas =
        document.getElementById(canvasId);

    if (!canvas) {

        console.error(
            'Canvas not found:',
            canvasId
        );

        return false;

    }


    return true;

}


/* =========================================================
   HTML ESCAPE
========================================================= */

function escapeHtml(value) {

    const div =
        document.createElement('div');

    div.textContent =
        value == null
            ? ''
            : String(value);

    return div.innerHTML;

}


/* =========================================================
   HANDLE ANALYTICS SELECT
========================================================= */

function handleAnalyticsChange(select) {

    if (!select) {
        return;
    }


    const tabId =
        String(select.value || '').trim();


    if (!tabId) {
        return;
    }


    if (!analyticsModalInfo[tabId]) {

        console.error(
            'Unknown analytics section:',
            tabId
        );

        select.value = '';

        showError(
            'Invalid analytics section.'
        );

        return;

    }


    openAnalyticsModal(tabId);


    /*
     * Reset select after opening modal.
     * This allows the same option to be
     * selected again later.
     */

    setTimeout(function () {

        select.value = '';

    }, 150);

}


/* =========================================================
   OPEN ANALYTICS MODAL
========================================================= */

function openAnalyticsModal(
    tabId,
    button = null
) {

    const modal =
        document.getElementById(
            'providerAnalyticsModal'
        );


    if (!modal) {

        console.error(
            'providerAnalyticsModal not found.'
        );

        showError(
            'The analytics modal could not be found.'
        );

        return;

    }


    const info =
        analyticsModalInfo[tabId];


    if (!info) {

        console.error(
            'Invalid analytics tab:',
            tabId
        );

        showError(
            'Invalid analytics section.'
        );

        return;

    }


    /*
     * Hide every analytics section
     */

    modal
        .querySelectorAll('.analytics-content')
        .forEach(function (content) {

            content.classList.remove('active');

            content.style.display = 'none';

        });


    /*
     * Show selected section
     */

    const selectedContent =
        document.getElementById(tabId);


    if (!selectedContent) {

        console.error(
            'Analytics content not found:',
            tabId
        );

        showError(
            'The selected analytics section could not be found.'
        );

        return;

    }


    selectedContent.classList.add('active');

    selectedContent.style.display = 'block';


    /*
     * Set title
     */

    const title =
        document.getElementById(
            'analyticsModalTitle'
        );


    if (title) {
        title.textContent =
            info.title;
    }


    /*
     * Set subtitle
     */

    const subtitle =
        document.getElementById(
            'analyticsModalSubtitle'
        );


    if (subtitle) {
        subtitle.textContent =
            info.subtitle;
    }


    /*
     * Set icon
     */

    const icon =
        document.getElementById(
            'analyticsModalIcon'
        );


    if (icon) {

        icon.className =
            'fa-solid ' +
            info.icon;

    }


    /*
     * Show modal FIRST.
     *
     * Chart.js needs the canvas to be visible
     * before calculating its dimensions.
     */

    modal.style.display = 'flex';

    modal.setAttribute(
        'aria-hidden',
        'false'
    );


    document.body.style.overflow =
        'hidden';


    /*
     * Give browser time to calculate modal
     * and canvas dimensions.
     */

    requestAnimationFrame(function () {

        requestAnimationFrame(function () {

            const loader =
                window[info.loader];


            if (
                typeof loader !== 'function'
            ) {

                console.error(
                    'Analytics loader not found:',
                    info.loader
                );

                showError(
                    'Unable to load this analytics section.'
                );

                return;

            }


            try {

                loader();

            } catch (error) {

                console.error(
                    'Analytics loader error:',
                    error
                );

                showError(
                    'Unable to load this analytics section.'
                );

            }

        });

    });

}


/* =========================================================
   CLOSE ANALYTICS MODAL
========================================================= */

function closeAnalyticsModal() {

    const modal =
        document.getElementById(
            'providerAnalyticsModal'
        );


    if (!modal) {
        return;
    }


    modal.style.display =
        'none';


    modal.setAttribute(
        'aria-hidden',
        'true'
    );


    document.body.style.overflow =
        '';


    /*
     * Do NOT destroy charts here.
     *
     * They will be safely destroyed and recreated
     * whenever another analytics section is opened.
     */

}


/* =========================================================
   CLOSE WHEN CLICKING OVERLAY
========================================================= */

document.addEventListener(
    'click',
    function (event) {

        const modal =
            document.getElementById(
                'providerAnalyticsModal'
            );


        if (!modal) {
            return;
        }


        const overlay =
            modal.querySelector(
                '.analytics-modal-overlay'
            );


        if (
            overlay &&
            event.target === overlay
        ) {

            closeAnalyticsModal();

        }

    }
);


/* =========================================================
   ESC KEY
========================================================= */

document.addEventListener(
    'keydown',
    function (event) {

        if (event.key !== 'Escape') {
            return;
        }


        const modal =
            document.getElementById(
                'providerAnalyticsModal'
            );


        if (
            modal &&
            modal.style.display === 'flex'
        ) {

            closeAnalyticsModal();

        }

    }
);


/* =========================================================
   EQUIPMENT ANALYTICS
========================================================= */

function loadEquipmentAnalytics() {

    /*
     * CATEGORY
     */

    if (chartAvailable('categoryChart')) {

        const categoryLabels =
            safeArray(
                <?= json_encode(
                    array_column(
                        $categoryData ?? [],
                        'category'
                    ),
                    JSON_HEX_TAG |
                    JSON_HEX_AMP |
                    JSON_HEX_APOS |
                    JSON_HEX_QUOT
                ); ?>
            );


        const categoryTotals =
            safeArray(
                <?= json_encode(
                    array_map(
                        'intval',
                        array_column(
                            $categoryData ?? [],
                            'total'
                        )
                    )
                ); ?>
            );


        createAnalyticsChart(
            'equipmentCategoryChart',
            'categoryChart',
            {

                type: 'bar',

                data: {

                    labels: categoryLabels,

                    datasets: [{

                        label: 'Equipment',

                        data: categoryTotals,

                        backgroundColor: [
                            '#1b5e20',
                            '#2e7d32',
                            '#388e3c',
                            '#43a047',
                            '#66bb6a',
                            '#81c784',
                            '#a5d6a7'
                        ],

                        borderRadius: 8,

                        borderSkipped: false

                    }]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    plugins: {

                        legend: {
                            display: false
                        }

                    },

                    scales: {

                        y: {

                            beginAtZero: true,

                            ticks: {
                                precision: 0
                            }

                        },

                        x: {

                            grid: {
                                display: false
                            }

                        }

                    }

                }

            }
        );

    }


    /*
     * STATUS
     */

    if (chartAvailable('statusChart')) {

        const statusLabels =
            safeArray(
                <?= json_encode(
                    array_column(
                        $statusData ?? [],
                        'status'
                    ),
                    JSON_HEX_TAG |
                    JSON_HEX_AMP |
                    JSON_HEX_APOS |
                    JSON_HEX_QUOT
                ); ?>
            );


        const statusTotals =
            safeArray(
                <?= json_encode(
                    array_map(
                        'intval',
                        array_column(
                            $statusData ?? [],
                            'total'
                        )
                    )
                ); ?>
            );


        const statusColors =
            statusLabels.map(
                function (status) {

                    switch (
                        String(status)
                            .toLowerCase()
                            .trim()
                    ) {

                        case 'active':
                            return '#2e7d32';

                        case 'under_maintenance':
                        case 'under maintenance':
                            return '#f9a825';

                        case 'inactive':
                            return '#757575';

                        default:
                            return '#9e9e9e';

                    }

                }
            );


        createAnalyticsChart(
            'equipmentStatusChart',
            'statusChart',
            {

                type: 'doughnut',

                data: {

                    labels: statusLabels,

                    datasets: [{

                        data: statusTotals,

                        backgroundColor: statusColors,

                        borderColor: '#ffffff',

                        borderWidth: 3

                    }]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    cutout: '60%',

                    plugins: {

                        legend: {

                            position: 'bottom',

                            labels: {

                                usePointStyle: true,

                                padding: 18

                            }

                        }

                    }

                }

            }
        );

    }

}


/* =========================================================
   RENTAL ANALYTICS
========================================================= */

function loadRentalAnalytics() {

    /*
     * MONTHLY RENTALS
     */

    if (chartAvailable('monthlyRentalChart')) {

        const labels =
            safeArray(
                <?= json_encode(
                    array_column(
                        $monthlyRentals ?? [],
                        'month_name'
                    ),
                    JSON_HEX_TAG |
                    JSON_HEX_AMP |
                    JSON_HEX_APOS |
                    JSON_HEX_QUOT
                ); ?>
            );


        const totals =
            safeArray(
                <?= json_encode(
                    array_map(
                        'intval',
                        array_column(
                            $monthlyRentals ?? [],
                            'total'
                        )
                    )
                ); ?>
            );


        createAnalyticsChart(
            'monthlyRentalChart',
            'monthlyRentalChart',
            {

                type: 'line',

                data: {

                    labels: labels,

                    datasets: [{

                        label: 'Monthly Rentals',

                        data: totals,

                        borderColor: '#2e7d32',

                        backgroundColor:
                            'rgba(46,125,50,0.15)',

                        fill: true,

                        tension: 0.4,

                        pointRadius: 5,

                        pointHoverRadius: 7

                    }]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    plugins: {

                        legend: {
                            display: false
                        }

                    },

                    scales: {

                        y: {

                            beginAtZero: true,

                            ticks: {
                                precision: 0
                            }

                        },

                        x: {

                            grid: {
                                display: false
                            }

                        }

                    }

                }

            }
        );

    }


    /*
     * RENTAL STATUS
     */

    if (chartAvailable('statusRentalChart')) {

        const statusLabels =
            safeArray(
                <?= json_encode(
                    array_column(
                        $statusRentals ?? [],
                        'status'
                    ),
                    JSON_HEX_TAG |
                    JSON_HEX_AMP |
                    JSON_HEX_APOS |
                    JSON_HEX_QUOT
                ); ?>
            );


        const statusTotals =
            safeArray(
                <?= json_encode(
                    array_map(
                        'intval',
                        array_column(
                            $statusRentals ?? [],
                            'total'
                        )
                    )
                ); ?>
            );


        const colors =
            statusLabels.map(
                function (status) {

                    switch (
                        String(status)
                            .toLowerCase()
                            .trim()
                    ) {

                        case 'pending':
                            return '#f9a825';

                        case 'approved':
                            return '#1976d2';

                        case 'ongoing':
                            return '#43a047';

                        case 'completed':
                            return '#2e7d32';

                        case 'cancelled':
                            return '#d32f2f';

                        case 'declined':
                            return '#757575';

                        default:
                            return '#9e9e9e';

                    }

                }
            );


        createAnalyticsChart(
            'rentalStatusChart',
            'statusRentalChart',
            {

                type: 'pie',

                data: {

                    labels: statusLabels,

                    datasets: [{

                        data: statusTotals,

                        backgroundColor: colors,

                        borderColor: '#ffffff',

                        borderWidth: 3

                    }]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    plugins: {

                        legend: {

                            position: 'bottom',

                            labels: {

                                usePointStyle: true,

                                padding: 18

                            }

                        }

                    }

                }

            }
        );

    }

}


/* =========================================================
   ACTIVE RENTAL ANALYTICS
========================================================= */

function loadActiveAnalytics() {

    /*
     * CURRENTLY RENTED EQUIPMENT
     */

    if (chartAvailable('activeEquipmentChart')) {

        const labels =
            safeArray(
                <?= json_encode(
                    array_column(
                        $equipmentActive ?? [],
                        'equipment_name'
                    ),
                    JSON_HEX_TAG |
                    JSON_HEX_AMP |
                    JSON_HEX_APOS |
                    JSON_HEX_QUOT
                ); ?>
            );


        const totals =
            safeArray(
                <?= json_encode(
                    array_map(
                        'intval',
                        array_column(
                            $equipmentActive ?? [],
                            'total'
                        )
                    )
                ); ?>
            );


        createAnalyticsChart(
            'activeEquipmentChart',
            'activeEquipmentChart',
            {

                type: 'bar',

                data: {

                    labels: labels,

                    datasets: [{

                        label: 'Active Rentals',

                        data: totals,

                        backgroundColor: [
                            '#1b5e20',
                            '#2e7d32',
                            '#388e3c',
                            '#43a047',
                            '#66bb6a',
                            '#81c784'
                        ],

                        borderRadius: 8,

                        borderSkipped: false

                    }]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    plugins: {

                        legend: {
                            display: false
                        }

                    },

                    scales: {

                        y: {

                            beginAtZero: true,

                            ticks: {
                                precision: 0
                            }

                        },

                        x: {

                            grid: {
                                display: false
                            }

                        }

                    }

                }

            }
        );

    }


    /*
     * EQUIPMENT STATUS
     *
     * Your current PHP page does not define
     * $activeStatusData, so use $statusData.
     */

    if (chartAvailable('activeStatusChart')) {

        const statusSource =
            safeArray(
                <?= json_encode(
                    $statusData ?? [],
                    JSON_HEX_TAG |
                    JSON_HEX_AMP |
                    JSON_HEX_APOS |
                    JSON_HEX_QUOT
                ); ?>
            );


        const statusLabels =
            statusSource.map(
                function (row) {

                    return String(
                        row.status ?? ''
                    );

                }
            );


        const statusTotals =
            statusSource.map(
                function (row) {

                    return (
                        parseInt(
                            row.total,
                            10
                        ) || 0
                    );

                }
            );


        const colors =
            statusLabels.map(
                function (status) {

                    switch (
                        status
                            .toLowerCase()
                            .trim()
                    ) {

                        case 'active':
                            return '#43a047';

                        case 'under_maintenance':
                        case 'under maintenance':
                            return '#f9a825';

                        case 'inactive':
                            return '#d32f2f';

                        default:
                            return '#9e9e9e';

                    }

                }
            );


        createAnalyticsChart(
            'activeStatusChart',
            'activeStatusChart',
            {

                type: 'doughnut',

                data: {

                    labels: statusLabels,

                    datasets: [{

                        data: statusTotals,

                        backgroundColor: colors,

                        borderColor: '#ffffff',

                        borderWidth: 3

                    }]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    cutout: '60%',

                    plugins: {

                        legend: {

                            position: 'bottom',

                            labels: {

                                usePointStyle: true,

                                padding: 18

                            }

                        }

                    }

                }

            }
        );

    }

}


/* =========================================================
   REVENUE ANALYTICS
========================================================= */

function loadRevenueAnalytics() {

    /*
     * MONTHLY REVENUE
     */

    if (chartAvailable('revenueChart')) {

        const labels =
            safeArray(
                <?= json_encode(
                    array_column(
                        $monthlyRevenue ?? [],
                        'month_name'
                    ),
                    JSON_HEX_TAG |
                    JSON_HEX_AMP |
                    JSON_HEX_APOS |
                    JSON_HEX_QUOT
                ); ?>
            );


        const totals =
            safeArray(
                <?= json_encode(
                    array_map(
                        'floatval',
                        array_column(
                            $monthlyRevenue ?? [],
                            'total'
                        )
                    )
                ); ?>
            );


        createAnalyticsChart(
            'revenueChart',
            'revenueChart',
            {

                type: 'line',

                data: {

                    labels: labels,

                    datasets: [{

                        label: 'Revenue',

                        data: totals,

                        borderColor: '#2e7d32',

                        backgroundColor:
                            'rgba(46,125,50,0.15)',

                        fill: true,

                        tension: 0.4,

                        borderWidth: 3,

                        pointRadius: 5,

                        pointHoverRadius: 7

                    }]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    plugins: {

                        legend: {
                            display: false
                        },

                        tooltip: {

                            callbacks: {

                                label:
                                    function (context) {

                                        const value =
                                            Number(
                                                context.raw || 0
                                            );


                                        return (
                                            'Revenue: ₱' +
                                            value.toLocaleString(
                                                'en-PH',
                                                {
                                                    minimumFractionDigits: 2,

                                                    maximumFractionDigits: 2
                                                }
                                            )
                                        );

                                    }

                            }

                        }

                    },

                    scales: {

                        y: {

                            beginAtZero: true,

                            ticks: {

                                callback:
                                    function (value) {

                                        return (
                                            '₱' +
                                            Number(value)
                                                .toLocaleString(
                                                    'en-PH'
                                                )
                                        );

                                    }

                            }

                        },

                        x: {

                            grid: {
                                display: false
                            }

                        }

                    }

                }

            }
        );

    }


    /*
     * PAYMENT METHODS
     */

    const paymentLabels =
        safeArray(
            <?= json_encode(
                array_column(
                    $paymentMethods ?? [],
                    'payment_method'
                ),
                JSON_HEX_TAG |
                JSON_HEX_AMP |
                JSON_HEX_APOS |
                JSON_HEX_QUOT
            ); ?>
        );


    const paymentTotals =
        safeArray(
            <?= json_encode(
                array_map(
                    'intval',
                    array_column(
                        $paymentMethods ?? [],
                        'total'
                    )
                )
            ); ?>
        );


    const analysis =
        document.getElementById(
            'paymentAnalysisContent'
        );


    if (analysis) {

        if (paymentLabels.length === 0) {

            analysis.innerHTML =
                '<p>No payment data available.</p>';

        } else {

            const total =
                paymentTotals.reduce(
                    function (sum, value) {

                        return (
                            sum +
                            Number(value || 0)
                        );

                    },
                    0
                );


            analysis.innerHTML =
                paymentLabels
                    .map(
                        function (method, index) {

                            const value =
                                Number(
                                    paymentTotals[index] || 0
                                );


                            const percentage =
                                total > 0
                                    ? (
                                        value /
                                        total *
                                        100
                                    ).toFixed(1)
                                    : '0.0';


                            return `
                                <div class="payment-analysis-item">

                                    <span>
                                        ${escapeHtml(method)}
                                    </span>

                                    <span class="payment-percentage">
                                        ${percentage}%
                                    </span>

                                </div>
                            `;

                        }
                    )
                    .join('');

        }

    }


    /*
     * PAYMENT METHOD CHART
     */

    if (chartAvailable('paymentMethodChart')) {

        createAnalyticsChart(
            'paymentMethodChart',
            'paymentMethodChart',
            {

                type: 'doughnut',

                data: {

                    labels: paymentLabels,

                    datasets: [{

                        data: paymentTotals,

                        backgroundColor: [
                            '#2e7d32',
                            '#1976d2',
                            '#fb8c00',
                            '#8e24aa'
                        ],

                        borderColor: '#ffffff',

                        borderWidth: 3

                    }]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    cutout: '58%',

                    plugins: {

                        legend: {

                            position: 'bottom',

                            labels: {

                                usePointStyle: true,

                                padding: 20

                            }

                        }

                    }

                }

            }
        );

    }

}


/* =========================================================
   RATINGS ANALYTICS
========================================================= */

function loadRatingsAnalytics() {

    if (!chartAvailable('ratingChart')) {
        return;
    }


    const ratingsSource =
        safeArray(
            <?= json_encode(
                $ratings ?? [],
                JSON_HEX_TAG |
                JSON_HEX_AMP |
                JSON_HEX_APOS |
                JSON_HEX_QUOT
            ); ?>
        );


    /*
     * Your current PHP code has:
     *
     * $ratings = [];
     *
     * Therefore the chart will safely show
     * an empty state until the ratings query
     * is added.
     */

    const labels =
        ratingsSource.map(
            function (row) {

                return (
                    row.ratings ??
                    row.rating ??
                    ''
                );

            }
        );


    const totals =
        ratingsSource.map(
            function (row) {

                return (
                    parseInt(
                        row.total,
                        10
                    ) || 0
                );

            }
        );


    const formattedLabels =
        labels.map(
            function (rating) {

                return (
                    String(rating) +
                    ' ★'
                );

            }
        );


    createAnalyticsChart(
        'ratingChart',
        'ratingChart',
        {

            type: 'bar',

            data: {

                labels: formattedLabels,

                datasets: [{

                    label: 'Ratings',

                    data: totals,

                    backgroundColor: [
                        '#1b5e20',
                        '#2e7d32',
                        '#43a047',
                        '#66bb6a',
                        '#81c784'
                    ],

                    borderRadius: 8,

                    borderSkipped: false

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {
                        display: false
                    }

                },

                scales: {

                    y: {

                        beginAtZero: true,

                        ticks: {
                            precision: 0
                        }

                    },

                    x: {

                        grid: {
                            display: false
                        }

                    }

                }

            }

        }
    );


    /*
     * Display a helpful message when there
     * is currently no ratings data.
     */

    const canvas =
        document.getElementById('ratingChart');


    if (
        canvas &&
        ratingsSource.length === 0
    ) {

        const wrapper =
            canvas.closest(
                '.analytics-chart-wrapper'
            );


        if (wrapper) {

            let message =
                wrapper.querySelector(
                    '.no-ratings-message'
                );


            if (!message) {

                message =
                    document.createElement(
                        'div'
                    );

                message.className =
                    'no-ratings-message';

                message.textContent =
                    'No ratings data available yet.';

                wrapper.appendChild(
                    message
                );

            }

        }

    }

}


/* =========================================================
   INITIALIZATION
========================================================= */

document.addEventListener(
    'DOMContentLoaded',
    function () {

        /*
         * Reset analytics select
         */

        const analyticsSelect =
            document.getElementById(
                'analytics'
            );


        if (analyticsSelect) {

            analyticsSelect.value = '';

        }


        /*
         * Make sure modal is closed
         */

        const modal =
            document.getElementById(
                'providerAnalyticsModal'
            );


        if (modal) {

            modal.style.display =
                'none';

            modal.setAttribute(
                'aria-hidden',
                'true'
            );

        }

    }
);





/* =========================================================
   EQUIPMENT SCHEDULE DATA
========================================================= */

window.providerCalendarEvents =
    <?= json_encode(
        $calendarEvents,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    ) ?>;


/* =========================================================
   CALENDAR INSTANCE
========================================================= */

let equipmentCalendar = null;


/* =========================================================
   OPEN EQUIPMENT SCHEDULE
========================================================= */

function openEquipmentSchedule() {

    const modal =
        document.getElementById(
            'equipmentScheduleModal'
        );

    const calendarEl =
        document.getElementById(
            'equipmentCalendar'
        );


    if (!modal || !calendarEl) {

        console.error(
            'Equipment Schedule modal/calendar not found.'
        );

        return;
    }


    /* -----------------------------------------------
       SHOW MODAL
    ------------------------------------------------ */

    modal.classList.add('active');

    modal.setAttribute(
        'aria-hidden',
        'false'
    );


    document.body.style.overflow = 'hidden';


    /* -----------------------------------------------
       INITIALIZE CALENDAR ONLY ONCE
    ------------------------------------------------ */

    if (!equipmentCalendar) {

        equipmentCalendar =
            new FullCalendar.Calendar(
                calendarEl,
                {

                    initialView:
                        'dayGridMonth',

                    height:
                        'auto',

                    expandRows:
                        true,

                    headerToolbar: {

                        left:
                            'prev,next today',

                        center:
                            'title',

                        right:
                            'dayGridMonth,timeGridWeek,listWeek'
                    },


                    buttonText: {

                        today:
                            'Today',

                        month:
                            'Month',

                        week:
                            'Week',

                        list:
                            'List'
                    },


                    events:
                        window.providerCalendarEvents || [],


                    eventDisplay:
                        'block',


                    eventClick:
                        function(info) {

                            openScheduleReservation(
                                info.event
                            );

                        }

                }
            );


        equipmentCalendar.render();

    } else {

        /*
         * FullCalendar needs a resize when
         * displayed inside a previously hidden modal.
         */

        setTimeout(
            function() {

                equipmentCalendar.updateSize();

            },
            100
        );

    }

}


/* =========================================================
   CLOSE EQUIPMENT SCHEDULE
========================================================= */

function closeEquipmentSchedule() {

    const modal =
        document.getElementById(
            'equipmentScheduleModal'
        );


    if (!modal) {
        return;
    }


    modal.classList.remove('active');

    modal.setAttribute(
        'aria-hidden',
        'true'
    );


    /*
     * Restore page scrolling only if
     * reservation details modal is also closed.
     */

    const reservationModal =
        document.getElementById(
            'scheduleReservationModal'
        );


    if (
        !reservationModal ||
        !reservationModal.classList.contains('active')
    ) {

        document.body.style.overflow = '';

    }

}


/* =========================================================
   OPEN RESERVATION DETAILS
========================================================= */

function openScheduleReservation(event) {

    const props =
        event.extendedProps || {};


    /* -----------------------------------------------
       EQUIPMENT
    ------------------------------------------------ */

    const equipment =
        props.equipment_name ||
        props.equipment ||
        'Unknown Equipment';


    /* -----------------------------------------------
       RENTER
    ------------------------------------------------ */

    const renter =
        props.renter_name ||
        props.renter ||
        'Unknown Renter';


    /* -----------------------------------------------
       ADDRESS
    ------------------------------------------------ */

    const address =
        props.address ||
        'Address not provided';


    /* -----------------------------------------------
       CONTACT
    ------------------------------------------------ */

    const contact =
        props.contact_no ||
        'Not provided';


    /* -----------------------------------------------
       EMAIL
    ------------------------------------------------ */

    const email =
        props.email ||
        'Not provided';


    /* -----------------------------------------------
       STATUS
    ------------------------------------------------ */

    const status =
        props.status ||
        'Unknown';


    /* -----------------------------------------------
       START DATE
    ------------------------------------------------ */

    const startDate =
        props.start_date ||
        '';


    /* -----------------------------------------------
       END DATE
    ------------------------------------------------ */

    const endDate =
        props.end_date ||
        startDate;


    /* -----------------------------------------------
       FORMAT DATES
    ------------------------------------------------ */

    const formattedStart =
        formatScheduleDate(startDate);


    const formattedEnd =
        formatScheduleDate(endDate);


    /* -----------------------------------------------
       SET MODAL CONTENT
    ------------------------------------------------ */

    const equipmentEl =
        document.getElementById(
            'modalEquipment'
        );


    const renterEl =
        document.getElementById(
            'modalRenter'
        );


    const addressEl =
        document.getElementById(
            'modalBarangay'
        );


    const contactEl =
        document.getElementById(
            'modalContact'
        );


    const emailEl =
        document.getElementById(
            'modalEmail'
        );


    const scheduleEl =
        document.getElementById(
            'modalSchedule'
        );


    const statusEl =
        document.getElementById(
            'modalStatus'
        );


    if (equipmentEl) {
        equipmentEl.textContent =
            equipment;
    }


    if (renterEl) {
        renterEl.textContent =
            renter;
    }


    if (addressEl) {
        addressEl.textContent =
            address;
    }


    if (contactEl) {
        contactEl.textContent =
            contact;
    }


    if (emailEl) {
        emailEl.textContent =
            email;
    }


    if (scheduleEl) {

        scheduleEl.textContent =
            formattedStart +
            ' - ' +
            formattedEnd;

    }


    if (statusEl) {

        statusEl.textContent =
            status;

    }


    /* -----------------------------------------------
       SHOW DETAILS MODAL
    ------------------------------------------------ */

    const modal =
        document.getElementById(
            'scheduleReservationModal'
        );


    if (!modal) {
        return;
    }


    modal.classList.add('active');

    modal.setAttribute(
        'aria-hidden',
        'false'
    );

}


/* =========================================================
   CLOSE RESERVATION DETAILS
========================================================= */

function closeScheduleReservationModal() {

    const modal =
        document.getElementById(
            'scheduleReservationModal'
        );


    if (!modal) {
        return;
    }


    modal.classList.remove('active');

    modal.setAttribute(
        'aria-hidden',
        'true'
    );


    /*
     * Keep the main calendar modal open,
     * so the provider can click another event.
     */

    document.body.style.overflow =
        'hidden';

}


/* =========================================================
   FORMAT CALENDAR DATE
========================================================= */

function formatScheduleDate(dateString) {

    if (!dateString) {
        return 'N/A';
    }


    const date =
        new Date(
            dateString + 'T00:00:00'
        );


    if (isNaN(date.getTime())) {
        return dateString;
    }


    return date.toLocaleDateString(
        'en-US',
        {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        }
    );

}


/* =========================================================
   ESC KEY
========================================================= */

document.addEventListener(
    'keydown',
    function(event) {

        if (event.key !== 'Escape') {
            return;
        }


        const reservationModal =
            document.getElementById(
                'scheduleReservationModal'
            );


        if (
            reservationModal &&
            reservationModal.classList.contains('active')
        ) {

            closeScheduleReservationModal();

            return;
        }


        const scheduleModal =
            document.getElementById(
                'equipmentScheduleModal'
            );


        if (
            scheduleModal &&
            scheduleModal.classList.contains('active')
        ) {

            closeEquipmentSchedule();

        }

    }
);





</script>
</body>
    
</html>