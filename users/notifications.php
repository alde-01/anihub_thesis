<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../php/db_connect.php';
/* =========================================================
   CHECK LOGIN
========================================================= */
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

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
   0 = Unread
   1 = Read
========================================================= */
$countStmt = $pdo->prepare("
    SELECT COUNT(*) AS total
    FROM notification
    WHERE user_id = ?
    AND is_read = 0
");

$countStmt->execute([$user_id]);

$countNotif = $countStmt->fetch(PDO::FETCH_ASSOC);

$unread = (int) ($countNotif['total'] ?? 0);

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
        barangay,
        municipality,
        province,
        user_img
    FROM `user`
    WHERE user_id = ?
    LIMIT 1
");

$stmt->execute([$user_id]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

/* =========================================================
   BUILD FULL NAME
========================================================= */
if ($user) {

    $nameParts = [];

    if (!empty($user['firstname'])) {
        $nameParts[] = $user['firstname'];
    }

    if (!empty($user['middlename'])) {
        $nameParts[] = $user['middlename'];
    }

    if (!empty($user['lastname'])) {
        $nameParts[] = $user['lastname'];
    }

    if (!empty($user['suffix'])) {
        $nameParts[] = $user['suffix'];
    }

    $userName = trim(implode(' ', $nameParts));

    if ($userName === '') {
        $userName = 'User';
    }

} else {

    $userName = 'User';
}

/* =========================================================
   BUILD USER ADDRESS
========================================================= */
if ($user) {

    $addressParts = [];

    if (!empty($user['barangay'])) {
        $addressParts[] = $user['barangay'];
    }

    if (!empty($user['municipality'])) {
        $addressParts[] = $user['municipality'];
    }

    if (!empty($user['province'])) {
        $addressParts[] = $user['province'];
    }

    $userAddress = implode(', ', $addressParts);

} else {

    $userAddress = '';
}

/* =========================================================
   USER PROFILE IMAGE
========================================================= */
$profileImg = $user['user_img'] ?? null;

/* =========================================================
   SAVE USER DATA TO SESSION
========================================================= */
$_SESSION['user_name'] = $userName;
$_SESSION['user_address'] = $userAddress;

/* =========================================================
   COUNT PENDING RESERVATIONS
   FOR CURRENT PROVIDER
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

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <title>Dashboard</title>

    <!-- ICONS -->
    <link rel="stylesheet" href="../styles/fontawesome/css/all.min.css">

    <!-- YOUR EXISTING CSS -->
    <link rel="stylesheet" href="../styles/css/notifications.css">

    <style>

        /* =====================================================
           TOPBAR
        ===================================================== */

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .topbar-right {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }

        /* =====================================================
           USER TOP SECTION
        ===================================================== */

        .user-top {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 10px;
        }

        .user-name {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: bold;
        }

        .uimage {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        /* =====================================================
           NOTIFICATION BELL
        ===================================================== */

        .notification-bell {
            position: relative;
            width: 40px;
            height: 40px;

            border: none;
            background: transparent;

            display: flex;
            align-items: center;
            justify-content: center;

            cursor: pointer;

            font-size: 20px;
            color: #ffffff;

            border-radius: 50%;

            transition: 0.2s;
        }

        .notification-bell:hover {
            background: #f0f0f047;
        }

        .notification-bell .notif-badge {
            position: absolute;

            top: -2px;
            right: -2px;

            min-width: 18px;
            height: 18px;

            padding: 0 2px;

            border-radius: 50%;

            background: #0b5508;
            color: white;

            font-size: 10px;
            font-weight: bold;

            display: flex;
            align-items: center;
            justify-content: center;

            border: 2px solid white;
        }

    
        /* =====================================================
           NOTIFICATION MODAL OVERLAY
        ===================================================== */

        .notification-modal-overlay {
            display: none;

            position: fixed;

            top: 0;
            left: 0;

            width: 100%;
            height: 100%;

            background: rgba(0, 0, 0, 0.35);

            z-index: 9999;
        }

        .notification-modal-overlay.show {
            display: flex;

            justify-content: center;
            align-items: flex-start;

            padding-top: 85px;
        }

        /* =====================================================
           NOTIFICATION MODAL
        ===================================================== */

        .notification-modal {
            width: 450px;
            max-width: calc(100% - 30px);

            max-height: 75vh;

            background: #90ba91;

            border-radius: 12px;

            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.25);

            overflow: hidden;

            padding: 10px;

            animation: notificationSlideDown 0.2s ease;
        }

        @keyframes notificationSlideDown {

            from {
                opacity: 0;
                transform: translateY(-15px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }

        }

        /* =====================================================
           MODAL HEADER
        ===================================================== */

        .notification-modal-header {
            display: flex;

            justify-content: space-between;
            align-items: center;

            padding: 16px 20px;

            border-bottom: 1px solid #eee;

            margin-bottom: 10px;
        }

        .notification-modal-header h3 {
            margin: 0;

            font-size: 18px;

            color: #333;
        }

        .close-notification {
            border: none;

            background: transparent;

            font-size: 22px;

            color: #777;

            cursor: pointer;
        }

        .close-notification:hover {
            color: #333;
        }

        /* =====================================================
           MODAL CONTENT
        ===================================================== */

        .notification-modal-body {

            max-height: 60vh;

            overflow-y: auto;
        }

        .notification-modal-body::-webkit-scrollbar {
            width: 6px;
        }

        .notification-modal-body::-webkit-scrollbar-thumb {
            background: #ccc;
            border-radius: 10px;
        }

        /* =====================================================
           NOTIFICATION ITEM
        ===================================================== */

        .notification-card {

            display: flex;

            gap: 12px;

            padding: 15px 18px;

            margin-top: 2px;

            border-bottom: 1px solid #eee;

            background: white;
        }

        .notification-card:hover {
            background: #f8f8f8;
        }

        .notif-icon {

            width: 38px;
            height: 38px;

            min-width: 38px;

            border-radius: 50%;

            display: flex;

            align-items: center;
            justify-content: center;

            background: #f1f1f1;

            color: #555;
        }

        .notif-content {
            flex: 1;
        }

        .notif-content p {

            margin: 0 0 5px;

            font-size: 14px;

            line-height: 1.4;

            color: #333;
        }

        .notif-content span {

            font-size: 11px;

            color: #888;
        }

        /* =====================================================
           NOTIFICATION TYPES
        ===================================================== */

        .notification-card.approved .notif-icon {
            color: #198754;
            background: #e8f5e9;
        }

        .notification-card.declined .notif-icon {
            color: #dc3545;
            background: #fdeaea;
        }

        .notification-card.pending .notif-icon {
            color: #d39e00;
            background: #fff8df;
        }

        .notification-card.cancelled .notif-icon {
            color: #6c757d;
            background: #eeeeee;
        }

        /* =====================================================
           EMPTY NOTIFICATION
        ===================================================== */

        .empty-notif {

            padding: 45px 20px;

            text-align: center;

            color: #888;

            font-size: 14px;
        }

    </style>

</head>

<body>
    <!-- =====================================================
         NOTIFICATION MODAL
    ===================================================== -->

    <div
        id="notificationModal"
        class="notification-modal-overlay"
        onclick="closeNotificationOutside(event)"
    >

        <div
            class="notification-modal"
            onclick="event.stopPropagation()"
        >

            <!-- MODAL HEADER -->

            <div class="notification-modal-header">

                <h3>
                    <i class="fa-solid fa-bell"></i>
                    Notifications
                </h3>

                <button
                    type="button"
                    class="close-notification"
                    onclick="closeNotificationModal()"
                    aria-label="Close"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>

            </div>


            <!-- MODAL BODY -->

            <div class="notification-modal-body">

                <?php if (count($notifications) > 0): ?>

                    <?php foreach ($notifications as $notif): ?>

                        <div class="notification-card <?= strtolower(htmlspecialchars($notif['type'])); ?>">

                            <!-- ICON -->

                            <div class="notif-icon">

                                <?php if ($notif['type'] == 'Approved'): ?>

                                    <i class="fa-solid fa-circle-check"></i>

                                <?php elseif ($notif['type'] == 'Declined'): ?>

                                    <i class="fa-solid fa-circle-xmark"></i>

                                <?php elseif ($notif['type'] == 'Pending'): ?>

                                    <i class="fa-solid fa-clock"></i>

                                <?php elseif ($notif['type'] == 'Cancelled'): ?>

                                    <i class="fa-solid fa-ban"></i>

                                <?php else: ?>

                                    <i class="fa-solid fa-bell"></i>

                                <?php endif; ?>

                            </div>


                            <!-- CONTENT -->

                            <div class="notif-content">

                                <?php if (!empty($notif['title'])): ?>

                                    <strong>
                                        <?= htmlspecialchars($notif['title']); ?>
                                    </strong>

                                <?php endif; ?>

                                <p>
                                    <?= htmlspecialchars($notif['message']); ?>
                                </p>

                                <span>

                                    <?= date(
                                        "F d, Y h:i A",
                                        strtotime($notif['created_at'])
                                    ); ?>

                                </span>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty-notif">

                        <i
                            class="fa-regular fa-bell-slash"
                            style="font-size: 30px; margin-bottom: 10px;"
                        ></i>

                        <br>

                        No notifications available.

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>


    <!-- =====================================================
         JAVASCRIPT
    ===================================================== -->

    <script>
        function openNotificationModal() {

            const modal = document.getElementById('notificationModal');

            // Open notification modal
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';

            // Mark all notifications as read
            fetch('../php/mark_notifications_read.php', {
                method: 'POST'
            })
            .then(response => response.json())
            .then(data => {

                if (data.success) {

                    // Hide unread notification badge
                    const badge = document.querySelector('.notif-badge');

                    if (badge) {
                        badge.style.display = 'none';
                        badge.textContent = '';
                    }
                }

            })
            .catch(error => {
                console.error(
                    'Error marking notifications as read:',
                    error
                );
            });
        }




        function closeNotificationModal() {

            const modal =
                document.getElementById('notificationModal');

            modal.classList.remove('show');

            document.body.style.overflow = '';

        }


        function closeNotificationOutside(event) {

            if (
                event.target ===
                document.getElementById('notificationModal')
            ) {

                closeNotificationModal();

            }

        }


        /* =====================================================
           CLOSE WITH ESCAPE KEY
        ===================================================== */

        document.addEventListener('keydown', function(event) {

            if (event.key === 'Escape') {

                closeNotificationModal();

            }

        });

    </script>

</body>

</html>
