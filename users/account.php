<?php

session_start();

require_once '../php/db_connect.php';

/* =========================================================
   CHECK LOGIN
========================================================= */

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];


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
        email,
        contact_no,
        barangay,
        municipality,
        province,
        association_name,
        contact_person,
        user_img
    FROM `user`
    WHERE user_id = :user_id
    LIMIT 1
");

$stmt->execute([
    ':user_id' => $user_id
]);

$accountUser = $stmt->fetch(PDO::FETCH_ASSOC);


/* =========================================================
   CHECK USER
========================================================= */

if (!$accountUser) {
    session_destroy();
    header("Location: ../login.php");
    exit;
}


/* =========================================================
   SAFE USER INFORMATION
========================================================= */

$userEmail = trim((string)($accountUser['email'] ?? ''));

$userContact = trim((string)($accountUser['contact_no'] ?? ''));


/* =========================================================
   USER NAME
========================================================= */

$userName = trim(
    ($accountUser['firstname'] ?? '') . ' ' .
    ($accountUser['middlename'] ?? '') . ' ' .
    ($accountUser['lastname'] ?? '') . ' ' .
    ($accountUser['suffix'] ?? '')
);

$userName = preg_replace('/\s+/', ' ', $userName);

if ($userName === '') {
    $userName = 'User';
}


/* =========================================================
   USER ADDRESS
========================================================= */

$userAddress = trim(
    ($accountUser['barangay'] ?? '') . ', ' .
    ($accountUser['municipality'] ?? '') . ', ' .
    ($accountUser['province'] ?? '')
);

$userAddress = preg_replace('/\s+/', ' ', $userAddress);


/* =========================================================
   SESSION
========================================================= */

$_SESSION['user_name'] = $userName;
$_SESSION['user_address'] = $userAddress;


/* =========================================================
   CHECK IF USER OWNS EQUIPMENT
========================================================= */

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM user_equipment
    WHERE user_id = ?
");

$stmt->execute([$user_id]);

$hasEquipment = (int) $stmt->fetchColumn() > 0;

/* =========================================================
   NOTIFICATIONS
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
   UNREAD NOTIFICATION COUNT
========================================================= */

$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM notification
    WHERE user_id = ?
      AND is_read = 0
");

$countStmt->execute([$user_id]);

$unread = (int) $countStmt->fetchColumn();

/* =========================================================
   PENDING RENTAL REQUEST COUNT
   Only needed for the Transactions navigation badge
========================================================= */

$pendingStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM reservation r
    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id
    WHERE ue.user_id = ?
      AND r.status = 'Pending'
");

$pendingStmt->execute([$user_id]);

$pendingCount = (int) $pendingStmt->fetchColumn();

?>

<?php include 'notifications.php'; ?>

<?php
/* Give editprofile.php the correct account user */
$user = $accountUser;
?>

<?php include 'editprofile.php'; ?>

<?php include 'changepassword.php'; ?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Account | AniHub</title>

    <!-- FONT AWESOME -->
    <link
        rel="stylesheet"
        href="../styles/fontawesome/css/all.min.css"
    >

    <!-- DASHBOARD STYLE -->
    <link
        rel="stylesheet"
        href="../styles/css/dashboard.css"
    >

    <!-- ACCOUNT STYLE -->
    <link
        rel="stylesheet"
        href="../styles/css/account.css"
    >

    <!-- SWEETALERT -->
    <link
        rel="stylesheet"
        href="../styles/SweetAlert2/sweetalert2.min.css"
    >

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</head>

<body>

<?php if (isset($_SESSION['success_message'])): ?>

    <div class="success-overlay" id="successOverlay">

        <div class="success-box">

            <i class="fa-solid fa-circle-check"></i>

            <h3>Success!</h3>

            <p>
                <?= htmlspecialchars($_SESSION['success_message']); ?>
            </p>

            <button
                type="button"
                onclick="closeSuccess()"
            >
                OK
            </button>

        </div>

    </div>

    <?php unset($_SESSION['success_message']); ?>

<?php endif; ?>


<!-- =====================================================
     TOPBAR
===================================================== -->

<div class="topbar">

    <!-- LOGO -->

    <div class="logo">

        <img
            src="../uploads/logo.png"
            alt="AniHub"
        >

    </div>


    <!-- RIGHT SIDE -->

    <div class="topbar-right">

        <!-- USER + NOTIFICATION -->

        <div class="user-top">

            <!-- NOTIFICATION -->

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


            <!-- PROFILE -->

            <div class="user-name">

                <img
                    src="<?= !empty($user['user_img'])
                        ? '../uploads/profiles/' . htmlspecialchars($user['user_img'])
                        : '../uploads/profiles/default.png'; ?>"
                    alt="User Avatar"
                    class="uimage"
                >

                <?= strtoupper(htmlspecialchars($userName)); ?>

            </div>

        </div>


        <!-- =================================================
             NAVIGATION
        ================================================== -->

        <div class="nav-links">

            <!-- HOME -->

            <a href="dashboard.php">

                <i class="fa-solid fa-house"></i>

                <span>Home</span>

            </a>


            <!-- EQUIPMENT -->

            <a href="equipment.php">

                <i class="fa-solid fa-tractor"></i>

                <span>Equipment</span>

            </a>


            <!-- TRANSACTIONS -->

            <a
                href="rental_requests.php"
                class="request-link"
            >

                <i class="fa-solid fa-file-signature"></i>

                <?php if ($pendingCount > 0): ?>

                    <span class="request-badge">
                        <?= $pendingCount; ?>
                    </span>

                <?php endif; ?>

                <span>Transactions</span>

            </a>


            <!-- ACCOUNT -->

            <a
                href="account.php"
                class="active"
            >

                <i class="fa-solid fa-user"></i>

                <span>Account</span>

            </a>


            <!-- LOGOUT -->

            <a
                href="../php/logout.php"
                class="logout-btn"
            >

                <i class="fa-solid fa-right-from-bracket"></i>

                <span>Logout</span>

            </a>

        </div>

    </div>

</div>


<!-- =====================================================
     ACCOUNT CONTENT
===================================================== -->

<main class="account-page">


    <!-- PAGE HEADER -->

    <section class="account-page-header">

        <div>

            <h1>
                My Account
            </h1>

            <p>
                Manage your personal information and account settings.
            </p>

        </div>

    </section>


    <!-- PROFILE CARD -->

    <section class="account-profile-card">

        <div class="profile-left">

            <div class="profile-image-wrapper">

                <img
                    src="<?= !empty($user['user_img'])
                        ? '../uploads/profiles/' . htmlspecialchars($user['user_img'])
                        : '../uploads/profiles/default.png'; ?>"
                    alt="Profile Picture"
                    class="account-profile-image"
                >

            </div>


            <div class="profile-summary">

                <h2>
                    <?= htmlspecialchars($userName); ?>
                </h2>

                <p class="profile-email">
                    <?= htmlspecialchars($user['email'] ?? ''); ?>
                </p>

                <span class="account-role">

                    <?php if ($hasEquipment): ?>

                        <i class="fa-solid fa-user-group"></i>
                        Renter / Provider

                    <?php else: ?>

                        <i class="fa-solid fa-user"></i>
                        Renter

                    <?php endif; ?>

                </span>

            </div>

        </div>


        <div class="profile-actions">

            <button
                type="button"
                class="account-btn primary"
                onclick="openEditProfile()"
            >

                <i class="fa-solid fa-pen"></i>

                Edit Profile

            </button>


            <button
                type="button"
                class="account-btn secondary"
                onclick="openChangePassword()"
            >

                <i class="fa-solid fa-lock"></i>

                Change Password

            </button>

        </div>

    </section>


    <!-- ACCOUNT INFORMATION -->

    <section class="account-section">

        <div class="section-title">

            <div class="section-icon">

                <i class="fa-solid fa-user"></i>

            </div>

            <div>

                <h2>
                    Personal Information
                </h2>

                <p>
                    Your registered personal information.
                </p>

            </div>

        </div>


        <div class="account-info-grid">


            <!-- FIRST NAME -->

            <div class="account-info-item">

                <label>
                    First Name
                </label>

                <div class="info-value">

                    <?= htmlspecialchars(
                        $user['firstname'] ?? 'Not provided'
                    ); ?>

                </div>

            </div>


            <!-- MIDDLE NAME -->

            <div class="account-info-item">

                <label>
                    Middle Name
                </label>

                <div class="info-value">

                    <?= !empty($user['middlename'])
                        ? htmlspecialchars($user['middlename'])
                        : 'Not provided'; ?>

                </div>

            </div>


            <!-- LAST NAME -->

            <div class="account-info-item">

                <label>
                    Last Name
                </label>

                <div class="info-value">

                    <?= htmlspecialchars(
                        $user['lastname'] ?? 'Not provided'
                    ); ?>

                </div>

            </div>


            <!-- SUFFIX -->

            <div class="account-info-item">

                <label>
                    Suffix
                </label>

                <div class="info-value">

                    <?= !empty($user['suffix'])
                        ? htmlspecialchars($user['suffix'])
                        : 'Not provided'; ?>

                </div>

            </div>


            <!-- EMAIL -->

            <div class="account-info-item">

                <label>
                    Email Address
                </label>

                <div class="info-value">

                    <i class="fa-solid fa-envelope"></i>

                    <?= $userEmail !== ''
                        ? htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8')
                        : 'Not provided'; ?>

                </div>

            </div>


            <!-- CONTACT -->

            <div class="account-info-item">

                <label>
                    Contact Number
                </label>

                <div class="info-value">

                    <i class="fa-solid fa-phone"></i>

                    <?= $userContact !== ''
                        ? htmlspecialchars($userContact, ENT_QUOTES, 'UTF-8')
                        : 'Not provided'; ?>

                </div>

            </div>

        </div>

    </section>


    <!-- ADDRESS -->

    <section class="account-section">

        <div class="section-title">

            <div class="section-icon">

                <i class="fa-solid fa-location-dot"></i>

            </div>

            <div>

                <h2>
                    Address
                </h2>

                <p>
                    Your registered address.
                </p>

            </div>

        </div>


        <div class="account-info-grid">


            <!-- BARANGAY -->

            <div class="account-info-item">

                <label>
                    Barangay
                </label>

                <div class="info-value">

                    <?= !empty($user['barangay'])
                        ? htmlspecialchars($user['barangay'])
                        : 'Not provided'; ?>

                </div>

            </div>


            <!-- MUNICIPALITY -->

            <div class="account-info-item">

                <label>
                    Municipality
                </label>

                <div class="info-value">

                    <?= !empty($user['municipality'])
                        ? htmlspecialchars($user['municipality'])
                        : 'Not provided'; ?>

                </div>

            </div>


            <!-- PROVINCE -->

            <div class="account-info-item">

                <label>
                    Province
                </label>

                <div class="info-value">

                    <?= !empty($user['province'])
                        ? htmlspecialchars($user['province'])
                        : 'Not provided'; ?>

                </div>

            </div>


            <!-- FULL ADDRESS -->

            <div class="account-info-item full-width">

                <label>
                    Complete Address
                </label>

                <div class="info-value">

                    <i class="fa-solid fa-location-dot"></i>

                    <?= !empty($userAddress)
                        ? htmlspecialchars($userAddress)
                        : 'Not provided'; ?>

                </div>

            </div>

        </div>

    </section>


    <!-- ASSOCIATION INFORMATION -->

    <?php if (
        !empty($user['association_name']) ||
        !empty($user['contact_person'])
    ): ?>

        <section class="account-section">

            <div class="section-title">

                <div class="section-icon">

                    <i class="fa-solid fa-people-group"></i>

                </div>

                <div>

                    <h2>
                        Association Information
                    </h2>

                    <p>
                        Your registered association details.
                    </p>

                </div>

            </div>


            <div class="account-info-grid">

                <div class="account-info-item">

                    <label>
                        Association Name
                    </label>

                    <div class="info-value">

                        <?= !empty($user['association_name'])
                            ? htmlspecialchars($user['association_name'])
                            : 'Not provided'; ?>

                    </div>

                </div>


                <div class="account-info-item">

                    <label>
                        Contact Person
                    </label>

                    <div class="info-value">

                        <?= !empty($user['contact_person'])
                            ? htmlspecialchars($user['contact_person'])
                            : 'Not provided'; ?>

                    </div>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =====================================================
        ACCOUNT SETTINGS
    ====================================================== -->

    <section class="account-section account-settings-section">

    <div class="section-title">
        <div class="section-icon">
            <i class="fa-solid fa-gear"></i>
        </div>

        <div>
            <h2>Account Settings</h2>
            <p>
                Manage your account security and profile.
            </p>
        </div>
    </div>

    <div class="settings-actions">

        <!-- EDIT PROFILE -->
        <button
            type="button"
            class="setting-action"
            onclick="openEditProfile()"
        >
            <div class="setting-action-icon">
                <i class="fa-solid fa-user-pen"></i>
            </div>

            <div class="setting-action-text">
                <strong>Edit Profile</strong>
                <span>
                    Update your personal information.
                </span>
            </div>

            <i class="fa-solid fa-chevron-right"></i>
        </button>


        <!-- CHANGE PASSWORD -->
        <button
            type="button"
            class="setting-action"
            onclick="openChangePassword()"
        >
            <div class="setting-action-icon">
                <i class="fa-solid fa-key"></i>
            </div>

            <div class="setting-action-text">
                <strong>Change Password</strong>
                <span>
                    Update your account password.
                </span>
            </div>

            <i class="fa-solid fa-chevron-right"></i>
        </button>

    </div>


    </section>

    <!-- =====================================================
        SUPPORT
    ====================================================== -->

    <section class="account-section support-section">

    <div class="section-title">
        <div class="section-icon">
            <i class="fa-solid fa-circle-question"></i>
        </div>

        <div>
            <h2>Support</h2>
            <p>
                Get help and learn more about AniHub.
            </p>
        </div>
    </div>

    <div class="settings-actions">

        <!-- HELP CENTER -->
        <button
            type="button"
            class="setting-action"
            onclick="openHelpCenter()"
        >
            <div class="setting-action-icon">
                <i class="fa-solid fa-headset"></i>
            </div>

            <div class="setting-action-text">
                <strong>Help Center</strong>
                <span>
                    Find answers and get assistance with AniHub.
                </span>
            </div>

            <i class="fa-solid fa-chevron-right"></i>
        </button>


        <!-- ABOUT US -->
        <button
            type="button"
            class="setting-action"
            onclick="openAboutUs()"
        >
            <div class="setting-action-icon">
                <i class="fa-solid fa-circle-info"></i>
            </div>

            <div class="setting-action-text">
                <strong>About Us</strong>
                <span>
                    Learn more about AniHub and its purpose.
                </span>
            </div>

            <i class="fa-solid fa-chevron-right"></i>
        </button>

    </div>


    </section>




</main>


<!-- =====================================================
     HELP CENTER MODAL
====================================================== -->

<div id="helpCenterModal" class="info-modal">

    <div class="info-modal-content">

        <div class="info-modal-header">

            <h2>
                <i class="fa-solid fa-circle-question"></i>
                Help Center
            </h2>

            <button
                type="button"
                class="info-modal-close"
                onclick="closeHelpCenter()"
            >
                &times;
            </button>

        </div>


        <div class="info-modal-body">

            <div class="help-item">

                <div class="help-icon">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>

                <div>
                    <h3>Find Equipment</h3>

                    <p>
                        Browse available farm equipment and
                        view the equipment details before renting.
                    </p>
                </div>

            </div>


            <div class="help-item">

                <div class="help-icon">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>

                <div>
                    <h3>Rent Equipment</h3>

                    <p>
                        Select your preferred rental dates,
                        quantity, and rental option before
                        submitting your request.
                    </p>
                </div>

            </div>


            <div class="help-item">

                <div class="help-icon">
                    <i class="fa-solid fa-file-signature"></i>
                </div>

                <div>
                    <h3>Check Transactions</h3>

                    <p>
                        Go to Transactions to view your rental
                        requests, reservations, and rental status.
                    </p>
                </div>

            </div>


            <div class="help-item">

                <div class="help-icon">
                    <i class="fa-solid fa-bell"></i>
                </div>

                <div>
                    <h3>Notifications</h3>

                    <p>
                        Check the notification bell for updates
                        about your reservations and rental activities.
                    </p>
                </div>

            </div>


            <div class="help-item">

                <div class="help-icon">
                    <i class="fa-solid fa-tractor"></i>
                </div>

                <div>
                    <h3>Become a Provider</h3>

                    <p>
                        If you own farm equipment, you can list
                        your equipment on AniHub and make it
                        available for rental.
                    </p>
                </div>

            </div>


            <div class="help-contact">

                <i class="fa-solid fa-circle-info"></i>

                <span>
                    If you need further assistance, please
                    contact the AniHub administrator.
                </span>

            </div>

        </div>


        <div class="info-modal-footer">

            <button
                type="button"
                class="info-close-btn"
                onclick="closeHelpCenter()"
            >
                Close
            </button>

        </div>

    </div>

</div>



<!-- =====================================================
     ABOUT US MODAL
====================================================== -->

<div id="aboutUsModal" class="info-modal">

    <div class="info-modal-content about-modal">

        <div class="info-modal-header">

            <h2>
                <i class="fa-solid fa-circle-info"></i>
                About AniHub
            </h2>

            <button
                type="button"
                class="info-modal-close"
                onclick="closeAboutUs()"
            >
                &times;
            </button>

        </div>


        <div class="about-body">

            <div class="about-logo">

                <img
                    src="../uploads/logo.png"
                    alt="AniHub Logo"
                >

            </div>


            <h3>
                AniHub
            </h3>

            <p class="about-tagline">
                Farm Equipment Rental Marketplace
            </p>


            <p class="about-description">
                AniHub is an online marketplace designed to
                connect farmers with farm equipment owners.
                It provides a convenient way to find,
                view, and rent available farm equipment.
            </p>


            <div class="about-features">

                <div class="about-feature">

                    <i class="fa-solid fa-tractor"></i>

                    <span>
                        Farm Equipment Rentals
                    </span>

                </div>


                <div class="about-feature">

                    <i class="fa-solid fa-users"></i>

                    <span>
                        Farmers and Equipment Providers
                    </span>

                </div>


                <div class="about-feature">

                    <i class="fa-solid fa-chart-line"></i>

                    <span>
                        Rental Data Analytics
                    </span>

                </div>

            </div>


            <div class="about-footer-text">

                <p>
                    AniHub helps make farm equipment rental
                    easier, more accessible, and more organized.
                </p>

            </div>

        </div>


        <div class="info-modal-footer">

            <button
                type="button"
                class="info-close-btn"
                onclick="closeAboutUs()"
            >
                Close
            </button>

        </div>

    </div>

</div>




<script>

document.addEventListener("DOMContentLoaded", function () {

    /*
     * Give buttons without an explicit type
     * the default button type.
     */
    document.querySelectorAll("button").forEach(function (button) {

        if (!button.getAttribute("type")) {
            button.setAttribute("type", "button");
        }

    });

});


/* =========================================================
   CHANGE PASSWORD
========================================================= */

function openChangePassword() {

    const modal =
        document.getElementById("changePasswordModal");

    if (!modal) {

        console.error(
            "Change Password modal was not found."
        );

        return;
    }

    modal.style.display = "flex";
}


function closeChangePassword() {

    const modal =
        document.getElementById("changePasswordModal");

    if (!modal) {
        return;
    }

    modal.style.display = "none";
}


/* =========================================================
   CLOSE CHANGE PASSWORD WHEN CLICKING OUTSIDE
========================================================= */

window.addEventListener("click", function (event) {

    const passwordModal =
        document.getElementById("changePasswordModal");

    if (
        passwordModal &&
        event.target === passwordModal
    ) {

        closeChangePassword();
    }

});


/* =========================================================
   ESCAPE KEY
========================================================= */

document.addEventListener("keydown", function (event) {

    if (event.key !== "Escape") {
        return;
    }

    const passwordModal =
        document.getElementById("changePasswordModal");

    if (
        passwordModal &&
        passwordModal.style.display === "flex"
    ) {

        closeChangePassword();
    }

});


/* =========================================================
   SUCCESS MESSAGE
========================================================= */

function closeSuccess() {

    const overlay =
        document.getElementById("successOverlay");

    if (!overlay) {
        return;
    }

    overlay.style.display = "none";
}


/* =========================================================
   HELP CENTER
========================================================= */

function openHelpCenter() {

    const modal =
        document.getElementById("helpCenterModal");

    if (!modal) {
        console.error(
            "Help Center modal was not found."
        );
        return;
    }

    modal.style.display = "flex";

    document.body.classList.add(
        "password-modal-open"
    );
}


function closeHelpCenter() {

    const modal =
        document.getElementById("helpCenterModal");

    if (!modal) {
        return;
    }

    modal.style.display = "none";

    document.body.classList.remove(
        "password-modal-open"
    );
}


/* =========================================================
   ABOUT US
========================================================= */

function openAboutUs() {

    const modal =
        document.getElementById("aboutUsModal");

    if (!modal) {
        console.error(
            "About Us modal was not found."
        );
        return;
    }

    modal.style.display = "flex";

    document.body.classList.add(
        "password-modal-open"
    );
}


function closeAboutUs() {

    const modal =
        document.getElementById("aboutUsModal");

    if (!modal) {
        return;
    }

    modal.style.display = "none";

    document.body.classList.remove(
        "password-modal-open"
    );
}


/* =========================================================
   CLOSE INFO MODALS BY CLICKING OUTSIDE
========================================================= */

window.addEventListener("click", function (event) {

    const helpModal =
        document.getElementById("helpCenterModal");

    const aboutModal =
        document.getElementById("aboutUsModal");

    if (
        helpModal &&
        event.target === helpModal
    ) {
        closeHelpCenter();
    }

    if (
        aboutModal &&
        event.target === aboutModal
    ) {
        closeAboutUs();
    }
});


/* =========================================================
   ESCAPE KEY
========================================================= */

document.addEventListener("keydown", function (event) {

    if (event.key !== "Escape") {
        return;
    }

    const helpModal =
        document.getElementById("helpCenterModal");

    const aboutModal =
        document.getElementById("aboutUsModal");

    if (
        helpModal &&
        helpModal.style.display === "flex"
    ) {
        closeHelpCenter();
    }

    if (
        aboutModal &&
        aboutModal.style.display === "flex"
    ) {
        closeAboutUs();
    }

});



</script>