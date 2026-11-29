<?php

session_start();

require_once '../php/renter/rdashboard.php';
require_once '../php/renter/rental_return_reminder.php';


/* =========================================================
   GET LOGGED-IN USER ID
========================================================= */

$user_id = $_SESSION['user_id'] ?? 0;


/* =========================================================
   GET USER INFORMATION
========================================================= */

$user = [
    'fullname' => 'User',
    'address' => '',
    'user_img' => null
];

if ($user_id) {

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

    $dbUser = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($dbUser) {

        /* =========================
           BUILD FULL NAME
        ========================= */

        $nameParts = [];

        if (!empty(trim($dbUser['firstname'] ?? ''))) {
            $nameParts[] = trim($dbUser['firstname']);
        }

        if (!empty(trim($dbUser['middlename'] ?? ''))) {
            $nameParts[] = trim($dbUser['middlename']);
        }

        if (!empty(trim($dbUser['lastname'] ?? ''))) {
            $nameParts[] = trim($dbUser['lastname']);
        }

        if (!empty(trim($dbUser['suffix'] ?? ''))) {
            $nameParts[] = trim($dbUser['suffix']);
        }

        $fullname = trim(implode(' ', $nameParts));

        if ($fullname === '') {
            $fullname = 'User';
        }


        /* =========================
           BUILD ADDRESS
        ========================= */

        $addressParts = [];

        if (!empty(trim($dbUser['barangay'] ?? ''))) {
            $addressParts[] = trim($dbUser['barangay']);
        }

        if (!empty(trim($dbUser['municipality'] ?? ''))) {
            $addressParts[] = trim($dbUser['municipality']);
        }

        if (!empty(trim($dbUser['province'] ?? ''))) {
            $addressParts[] = trim($dbUser['province']);
        }

        $address = implode(', ', $addressParts);


        /* =========================
           SAVE USER DATA
        ========================= */

        $user = [
            'fullname' => $fullname,
            'address' => $address,
            'user_img' => $dbUser['user_img'] ?? null
        ];
    }
}


/* =========================================================
   SAVE USER INFORMATION TO SESSION
========================================================= */

$_SESSION['user_name'] = $user['fullname'] ?? 'User';
$_SESSION['user_address'] = $user['address'] ?? '';

$profileImg = $user['user_img'] ?? null;


/* =========================================================
   GET CART ITEMS
========================================================= */

$cartItems = [];

if ($user_id) {

    $stmt = $pdo->prepare("
        SELECT

            /* =========================
               CART
            ========================= */

            c.cart_id,
            c.firstname AS cart_firstname,
            c.middlename AS cart_middlename,
            c.lastname AS cart_lastname,
            c.equipment_name,
            c.equipment_img,
            c.start_date,
            c.end_date,
            c.rental_price,
            c.quantity,
            c.user_id,
            c.user_equipment_id,

            /* =========================
               USER EQUIPMENT
            ========================= */

            ue.description,
            ue.status AS equipment_status,
            ue.rental_price AS current_rental_price,
            ue.quantity AS available_quantity,

            /* IMPORTANT:
               Actual column name in database
            */
            ue.rentalrate_type,

            /* =========================
               EQUIPMENT
            ========================= */

            e.equipment_id,
            e.equipment_name AS actual_equipment_name,
            e.category,
            e.model,
            e.brand,

            /* =========================
               PROVIDER
            ========================= */

            u.user_id AS provider_id,

            CONCAT_WS(
                ' ',
                NULLIF(TRIM(u.firstname), ''),
                NULLIF(TRIM(u.middlename), ''),
                NULLIF(TRIM(u.lastname), ''),
                NULLIF(TRIM(u.suffix), '')
            ) AS provider_name,

            CONCAT_WS(
                ', ',
                NULLIF(TRIM(u.barangay), ''),
                NULLIF(TRIM(u.municipality), ''),
                NULLIF(TRIM(u.province), '')
            ) AS provider_address

        FROM cart c

        INNER JOIN user_equipment ue
            ON c.user_equipment_id = ue.user_equipment_id

        INNER JOIN equipment e
            ON ue.equipment_id = e.equipment_id

        INNER JOIN `user` u
            ON ue.user_id = u.user_id

        WHERE c.user_id = ?

        ORDER BY
            provider_name ASC,
            c.cart_id DESC
    ");

    $stmt->execute([$user_id]);

    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
}


/* =========================================================
   GROUP CART ITEMS BY PROVIDER
========================================================= */

$groupedCart = [];

foreach ($cartItems as $item) {

    $providerId = (int) ($item['provider_id'] ?? 0);

    if (!isset($groupedCart[$providerId])) {

        $groupedCart[$providerId] = [
            'provider_name' => $item['provider_name'] ?? 'Unknown Provider',
            'provider_address' => $item['provider_address'] ?? '',
            'provider_id' => $providerId,
            'items' => []
        ];
    }

    $groupedCart[$providerId]['items'][] = $item;
}


/* =========================================================
   GET NOTIFICATIONS
========================================================= */

$notifications = [];

if ($user_id) {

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
}


/* =========================================================
   COUNT UNREAD NOTIFICATIONS
========================================================= */

$unread = 0;

if ($user_id) {

    $countStmt = $pdo->prepare("
        SELECT COUNT(*) AS total
        FROM notification
        WHERE user_id = ?
        AND is_read = 0
    ");

    $countStmt->execute([$user_id]);

    $countNotif = $countStmt->fetch(PDO::FETCH_ASSOC);

    $unread = (int) ($countNotif['total'] ?? 0);
}


/* =========================================================
   COUNT PENDING RESERVATIONS
   FOR THE CURRENT PROVIDER
========================================================= */

$pendingCount = 0;

if ($user_id) {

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
}

?>

<?php include 'notifications.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard</title>


<link rel="stylesheet" href="../styles/fontawesome/css/all.min.css">
<link rel="stylesheet" href="../styles/css/dashboard.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


</head>
<body>
<!-- Single Success Overlay -->
<div class="success-overlay" id="successOverlay"
     style="<?= isset($_SESSION['success_message']) ? 'display:flex;' : 'display:none;' ?>">
    
    <div class="success-box">
        <i class="fa-solid fa-circle-check" style="color:#2fe256; font-size:40px;"></i>
        <h3>Success!</h3>
        <p id="successMessage">
            <?= isset($_SESSION['success_message']) 
                ? htmlspecialchars($_SESSION['success_message']) 
                : '' ?>
        </p>
        <button onclick="closeSuccess()">OK</button>
    </div>
</div>

<?php unset($_SESSION['success_message']); ?>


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

                <a href="dashboard.php" class="active">

                    <i class="fa fa-home"></i>
                    Home

                </a>


                <a href="equipment.php">

                    <i class="fa fa-tools"></i>
                    Equipment

                </a>


                <a href="rental_requests.php" class="request-link">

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

<div class="rent-container">

    <!-- HEADER -->
    <div class="rent-header">
        <!-- <h2>Equipment</h2> -->
        <button class="cart-btn" onclick="openCartModal()">
            <i class="fa-solid fa-cart-shopping"></i>
            <span id="cartCount" class="cart-badge">0</span>
        </button>
    </div>

    <!-- SEARCH BAR -->
    <div class="search-box">
        <i class="fa fa-search"></i>
        <input type="text" id="searchInput" placeholder="Search equipment...">
    </div>

    <?php
    $yourEquipments = [];
    $otherEquipments = [];

    /* =========================================================
    SEPARATE USER'S OWN EQUIPMENT
    ========================================================= */

    foreach ($equipments as $row) {

        if ((int)$row['provider_id'] === (int)$user_id) {
            $yourEquipments[] = $row;
        } else {
            $otherEquipments[] = $row;
        }
    }
    ?>

    <!-- =====================================================
        YOUR EQUIPMENT
    ===================================================== -->

    <?php if (!empty($yourEquipments)): ?>

        <div class="equipment-section-title your-equipment-title">
            <i class="fa-solid fa-tractor"></i>
            Your Equipment
        </div>

        <div class="rent-grid your-equipment-grid">

            <?php foreach ($yourEquipments as $row): ?>

                <div class="rent-card own-equipment"
                    onclick="openModal(this)"

                    data-id="<?= htmlspecialchars($row['user_equipment_id']); ?>"

                    data-owner-id="<?= htmlspecialchars($row['provider_id']); ?>"

                    data-is-owner="true"

                    data-name="<?= htmlspecialchars($row['equipment_name']); ?>"

                    data-quantity="<?= htmlspecialchars($row['quantity']); ?>"

                    data-price="<?= htmlspecialchars($row['rental_price']); ?> <?= htmlspecialchars($row['rentalrate_type']); ?>"

                    data-rentalratetype="<?= htmlspecialchars($row['rentalrate_type']); ?>"

                    data-provider_name="<?= htmlspecialchars($row['provider_name']); ?>"

                    data-location="<?= htmlspecialchars($row['provider_address']); ?>"

                    data-img="/AnihubThesis/anihub_php/uploads/equipments/<?= htmlspecialchars($row['equipment_img']); ?>"

                    data-description="<?= htmlspecialchars($row['description'] ?? 'No description available'); ?>"

                    data-reviews="<?= $row['average_rating']
                        ? $row['average_rating'].' ⭐ ('.$row['total_reviews'].' reviews)'
                        : 'No reviews yet'; ?>"

                    data-rents="<?= $row['total_rentals']; ?>">

                    <div class="img-wrapper">

                        

                        <img
                            src="/AnihubThesis/anihub_php/uploads/equipments/<?= htmlspecialchars($row['equipment_img']); ?>"
                            alt="<?= htmlspecialchars($row['equipment_name']); ?>">

                    </div>

                    <div class="rent-info">

                        <div class="equip-top">

                            <p class="equip-name">
                                <?= htmlspecialchars($row['equipment_name']); ?>
                            </p>

                            <p class="location">

                                <i class="fa-solid fa-location-dot"></i>

                                <?php
                                $words = explode(
                                    ' ',
                                    trim($row['provider_address'])
                                );

                                $shortAddress = implode(
                                    ' ',
                                    array_slice($words, 0, 2)
                                );

                                if (count($words) > 2) {
                                    $shortAddress .= '...';
                                }

                                echo htmlspecialchars($shortAddress);
                                ?>

                            </p>

                        </div>

                        <p class="price">
                            ₱<?= htmlspecialchars($row['rental_price']); ?> <?= htmlspecialchars($row['rentalrate_type']); ?>
                        </p>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <!-- =====================================================
        OTHER AVAILABLE EQUIPMENT
    ===================================================== -->

    <?php if (!empty($otherEquipments)): ?>

        <div class="equipment-section-title">
            <i class="fa-solid fa-tractor"></i>
            Available Equipment
        </div>

        <div class="rent-grid" id="equipmentGrid">

            <?php foreach ($otherEquipments as $row): ?>

                <div class="rent-card"
                    onclick="openModal(this)"

                    data-id="<?= htmlspecialchars($row['user_equipment_id']); ?>"

                    data-owner-id="<?= htmlspecialchars($row['provider_id']); ?>"

                    data-is-owner="false"

                    data-name="<?= htmlspecialchars($row['equipment_name']); ?>"

                    data-quantity="<?= htmlspecialchars($row['quantity']); ?>"

                    data-price="<?= htmlspecialchars($row['rental_price']); ?> <?= htmlspecialchars($row['rentalrate_type']); ?>"

                    data-rentalrate_type="<?= htmlspecialchars($row['rentalrate_type']); ?>"

                    data-provider_name="<?= htmlspecialchars($row['provider_name']); ?>"

                    data-location="<?= htmlspecialchars($row['provider_address']); ?>"

                    data-img="/AnihubThesis/anihub_php/uploads/equipments/<?= htmlspecialchars($row['equipment_img']); ?>"

                    data-description="<?= htmlspecialchars($row['description'] ?? 'No description available'); ?>"

                    data-reviews="<?= $row['average_rating']
                        ? $row['average_rating'].' ⭐ ('.$row['total_reviews'].' reviews)'
                        : 'No reviews yet'; ?>"

                    data-rents="<?= $row['total_rentals']; ?> rentals">

                    <div class="img-wrapper">

                        <img
                            src="/AnihubThesis/anihub_php/uploads/equipments/<?= htmlspecialchars($row['equipment_img']); ?>"
                            alt="<?= htmlspecialchars($row['equipment_name']); ?>">

                    </div>

                    <div class="rent-info">

                        <div class="equip-top">

                            <p class="equip-name">
                                <?= htmlspecialchars($row['equipment_name']); ?>
                            </p>

                            <p class="location">

                                <i class="fa-solid fa-location-dot"></i>

                                <?php
                                $words = explode(
                                    ' ',
                                    trim($row['provider_address'])
                                );

                                $shortAddress = implode(
                                    ' ',
                                    array_slice($words, 0, 2)
                                );

                                if (count($words) > 2) {
                                    $shortAddress .= '...';
                                }

                                echo htmlspecialchars($shortAddress);
                                ?>

                            </p>

                        </div>

                        <p class="price">
                            ₱<?= htmlspecialchars($row['rental_price']); ?> <?= htmlspecialchars($row['rentalrate_type']); ?>
                        </p>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <?php if (empty($equipments)): ?>

        <div class="no-reservations">

            <i class="fa-solid fa-box-open"></i>

            <p>No equipment available</p>

        </div>

    <?php endif; ?>

   
</div>

<div id="detailModal" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="closeModal()">&times;</span>

        <img id="modalImg">

        <!-- Name + Location row -->
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h2 id="modalName"></h2>
                <p id="quantity">Quantity: <span id="modalQuantity"></span> </p>
                <p id="rental_price">Rental Price: ₱<span id="modalPrice"></span> </p>
                

            </div>
            <p id="modalLocation"> 
                <i class="fa-solid fa-location-dot"></i> <span id="modalAddress"></span>
            </p>
        </div>
        
        <hr>
       
        <div class="provider-row">
            <div class="provider-info">
                <p id="modalProvidername"></p>
            </div>
        </div>
        
        <p id="description">Description: <span id="modalDescription"></span> </p>     
                                              
                                
        <p id="modalReviews"></p>
        <p id="modalRents"></p>

        
        <!-- Buttons -->
        <div class="modal-actions">
            <button id="addToCartBtn"><i class="fa-solid fa-cart-shopping"></i> Add to Cart</button>
            <button id="rentNowBtn"><i class="fa-solid fa-bolt"></i> Rent Now</button>
        </div>
    </div>
</div>



<!-- ACTION MODAL -->
<div id="actionModal" class="modal">
    <div class="modal-content">

        <span class="close-btn" onclick="closeActionModal()">&times;</span>

        <h3 id="actionModalTitle">Rental Details</h3>

        <form id="rentalForm">

            <!-- =========================================
                 RENTAL DATES
                 SHOWN ONLY FOR RENT NOW
            ========================================== -->
            <div id="rentalDateFields">

                <label>Start Date:</label>

                <input
                    type="text"
                    id="startDate"
                    placeholder="Select start date"
                >

                <input
                    type="hidden"
                    id="startDateValue"
                >

                <br><br>

                <label>End Date:</label>

                <input
                    type="text"
                    id="endDate"
                    placeholder="Select end date"
                >

                <input
                    type="hidden"
                    id="endDateValue"
                >

                <!-- Calendar Legend -->
                <div class="calendar-legend">

                    <span class="legend-item">

                        <span class="legend-dot"></span>

                        <span>
                            Unavailable — Approved reservation
                        </span>

                    </span>

                </div>

                <!-- =========================================
                    NUMBER OF HECTARES
                    SHOWN ONLY FOR PER HECTARE RENTALS
                ========================================== -->
                <div id="hectareField" style="display:none;">
                    <label for="numberOfHectare">Number of Hectares:</label>
                    <input type="number" id="numberOfHectare" name="number_of_hectares"
                        min="0.01" step="0.01"
                        placeholder="Enter number of hectares">
                    <small id="hectareReminder" style="display:block;margin-top:5px;"></small>
                </div>


                <!-- LANDMARK DESCRIPTION -->
                <div class="form-group">
                    <label for="landmarkDescription">
                        Landmark Description:
                    </label>

                    <textarea
                        id="landmarkDescription"
                        name="landmark_description"
                        rows="3"
                        maxlength="255"
                        placeholder="Enter a nearby landmark or describe your location..."
                    ></textarea>
                </div>

                <!-- REMARKS -->
                <div class="form-group">
                    <label for="rentalRemarks">
                        Remarks:
                    </label>

                    <textarea
                        id="rentalRemarks"
                        name="remarks"
                        rows="3"
                        maxlength="500"
                        placeholder="Enter any additional instructions or notes..."
                    ></textarea>
                </div>

            </div>


            

            

            <!-- =========================================
                 QUANTITY
            ========================================== -->

            <label>Quantity:</label>

            <input
                type="number"
                id="rentalQuantity"
                min="1"
                value="1"
                required
            >


            <!-- =========================================
                 AVAILABILITY REMINDER
                 ONLY USED FOR RENT NOW
            ========================================== -->

            <small
                id="qtyReminder"
                style="display:block;margin-top:5px;"
            ></small>


            <!-- =========================================
                 CONFIRM BUTTON
            ========================================== -->

            <button
                type="submit"
                id="confirmBtn"
            >
                Confirm
            </button>

        </form>

    </div>
</div>

<!-- CART MODAL -->
<div id="cartModal" class="cart-modal">
    <div class="cart-modal-content">

        <!-- HEADER -->
        <div class="cart-header">
            <h2>Your Cart</h2>
            <span class="close" onclick="closeCartModal()">&times;</span>
        </div>

        <!-- CART ITEMS -->
        <div class="cart-body">

            <?php foreach ($groupedCart as $group): ?>

            <div class="cart-provider-group" data-provider="<?= $group['provider_id']; ?>">

                <!-- PROVIDER HEADER -->
                <div class="provider-header">
                    <input
                        type="checkbox"
                        class="provider-check"
                        onchange="toggleProvider(this)">

                    <span class="provider-name">
                        <?php echo htmlspecialchars($group['provider_name']); ?>
                    </span>
                </div>

            <!-- ITEMS -->
            <?php foreach ($group['items'] as $row): ?>

            <div class="cart-item">

                <input
                    type="checkbox"
                    class="item-check"
                    data-id="<?= $row['cart_id']; ?>"
                    data-name="<?= htmlspecialchars($row['equipment_name']); ?>"
                    data-provider="<?= htmlspecialchars($group['provider_name']); ?>"
                    data-price="<?= htmlspecialchars($row['rental_price']); ?>"
                    data-qty="<?= htmlspecialchars($row['quantity']); ?>"
                    data-rentalrate-type="<?= htmlspecialchars($row['rentalrate_type']); ?>"
                >

                <img
                    class="item-img"
                    src="/AnihubThesis/anihub_php/uploads/equipments/<?php
                        echo htmlspecialchars($row['equipment_img']);
                    ?>"
                >

                <div class="item-details">

                    <h4>
                        <?= htmlspecialchars($row['equipment_name']); ?>
                    </h4>

                    <p>
                        <b>Qty:</b>
                        <?= $row['quantity']; ?>
                    </p>

                    <p>
                        <b>Price:</b>
                        ₱<?= $row['rental_price']; ?>
                    </p>

                </div>

                <div class="item-actions">

                    <button
                        class="edit-btn"
                        onclick="editCartItem(<?= $row['cart_id']; ?>)"
                    >
                        Edit
                    </button>

                    <button
                        class="delete-btn"
                        onclick="deleteCartItem(<?= $row['cart_id']; ?>)"
                    >
                        Delete
                    </button>

                </div>

            </div>

        <?php endforeach; ?>

                    </div>

                    <?php endforeach; ?>

                </div>

        <!-- FOOTER / CHECKOUT -->
        <div class="cart-footer">
            <button class="checkout-btn" onclick="checkoutCart()">
                Checkout
            </button>
        </div>

    </div>
</div>

<div id="checkoutReviewModal"
     class="cart-modal-overlay">

    <div class="cart-modal-box"
         style="max-width:700px;">

        <span
            class="cart-modal-close"
            onclick="closeCheckoutReview()"
        >
            &times;
        </span>

        <h3>Checkout</h3>


        <!-- =========================================
             CHECKOUT DATES
        ========================================== -->

        <div
            class="checkout-date-fields"
            style="margin-top:15px;"
        >

        <div
                id="checkoutHectareField"
                style="display:none; margin-top:15px;"
            >

                <label for="checkoutNumberOfHectares">
                    Number of Hectares
                </label>

                <input
                    type="number"
                    id="checkoutNumberOfHectares"
                    min="0.01"
                    step="0.01"
                    placeholder="Enter number of hectares"
                >

                <small
                    style="
                        display:block;
                        margin-top:5px;
                    "
                >
                    Enter the number of hectares to be rented.
                </small>

            </div>

            <label for="checkoutStartDate">
                Start Date
            </label>

            <input
                type="text"
                id="checkoutStartDate"
                placeholder="Select start date"
                readonly
            >

            <input
                type="hidden"
                id="checkoutStartDateValue"
            >


            <label
                for="checkoutEndDate"
                style="margin-top:12px;"
            >
                End Date
            </label>


            <input
                type="text"
                id="checkoutEndDate"
                placeholder="Select end date"
                readonly
            >

            <input
                type="hidden"
                id="checkoutEndDateValue"
            >


            <small
                id="checkoutAvailabilityMessage"
                style="
                    display:block;
                    margin-top:8px;
                "
            ></small>


            <!-- LANDMARK DESCRIPTION -->
            <div class="form-group">
                <label for="checkoutLandmarkDescription">
                    Landmark Description:
                </label>

                <textarea
                    id="checkoutLandmarkDescription"
                    rows="3"
                    maxlength="255"
                    placeholder="Enter a nearby landmark or describe your location..."
                ></textarea>
            </div>

            <!-- REMARKS -->
            <div class="form-group">
                <label for="checkoutRemarks">
                    Remarks:
                </label>

                <textarea
                    id="checkoutRemarks"
                    rows="3"
                    maxlength="500"
                    placeholder="Enter any additional instructions or notes..."
                ></textarea>
            </div>

        </div>
        <hr>


        <h4>Selected Equipment</h4>

        <div id="checkoutReviewBody"></div>


        <div
            style="
                margin-top:20px;
                text-align:right;
            "
        >

            <button
                onclick="proceedCheckout()"
                id="checkoutProceedBtn"
                class="cart-save-btn"
                disabled
            >
                Proceed
            </button>

            <button
                onclick="closeCheckoutReview()"
                class="cart-cancel-btn"
            >
                Cancel
            </button>

        </div>

    </div>

</div>

<div id="editCartModal" class="cart-modal-overlay">

    <div class="cart-modal-box">

        <span
            class="cart-modal-close"
            onclick="closeEditModal()"
        >
            &times;
        </span>

        <h3>Edit Cart Equipment</h3>

        <input
            type="hidden"
            id="editItemId"
        >

        <label>Quantity</label>

        <input
            type="number"
            id="editQuantity"
            min="1"
        >

        <div class="cart-modal-actions">

            <button
                class="cart-save-btn"
                onclick="updateCartItem()"
            >
                Save
            </button>

            <button
                class="cart-cancel-btn"
                onclick="closeEditModal()"
            >
                Cancel
            </button>

        </div>

    </div>

</div>

<div id="deleteCartModal" class="cart-modal-overlay">
    <div class="cart-modal-box small">

        <h3>Remove Equipment</h3>
        <p>Are you sure you want to remove this equipment?</p>

        <input type="hidden" id="deleteItemId">

        <div class="cart-modal-actions">
            <button class="cart-delete-btn" onclick="confirmDelete()">Yes, Remove</button>
            <button class="cart-cancel-btn" onclick="closeDeleteModal()">Cancel</button>
        </div>

    </div>
</div>
<script>
function showSuccess(message) {
    const overlay = document.getElementById('successOverlay');
    const msg = document.getElementById('successMessage');

    msg.textContent = message;
    overlay.style.display = 'flex';

    setTimeout(() => {
        overlay.style.display = 'none';
    }, 3000); // 3 seconds
}

function closeSuccess() {
    document.getElementById('successOverlay').style.display = 'none';
}


document.getElementById("searchInput").addEventListener("keyup", function () {
    let input = this.value.toLowerCase().trim();
    let cards = document.querySelectorAll(".rent-card");
    let noResults = document.getElementById("noResults");

    // 👉 If empty input → show all items
    if (input === "") {
        cards.forEach(card => card.style.display = "");
        noResults.style.display = "none";
        return;
    }

    let visibleCount = 0;

    cards.forEach(card => {
        let name = card.querySelector(".equip-name")?.textContent.toLowerCase() || "";
        let price = card.querySelector(".price")?.textContent.toLowerCase() || "";
        let location = card.querySelector(".location")?.textContent.toLowerCase() || "";

        let combined = name + " " + price + " " + location;

        if (combined.includes(input)) {
            card.style.display = "";
            visibleCount++;
        } else {
            card.style.display = "none";
        }
    });

    // 👉 Show "No equipment found" if nothing matches
    if (visibleCount === 0) {
        noResults.style.display = "block";
    } else {
        noResults.style.display = "none";
    }
});

let currentAction = ""; // To store which button was clicked

function openModal(card) {

    const modal = document.getElementById("detailModal");

    const isOwner = card.dataset.isOwner === "true";

    modal.style.display = "flex";

    document.getElementById("modalImg").src =
        card.dataset.img;

    document.getElementById("modalName").textContent =
        card.dataset.name;

    document.getElementById("modalQuantity").textContent =
        card.dataset.quantity;

    document.getElementById("modalProvidername").textContent =
        card.dataset.provider_name;

    document.getElementById("modalPrice").textContent =
        card.dataset.price;

    document.getElementById("modalAddress").textContent =
        card.dataset.location;

    document.getElementById("modalDescription").textContent =
        card.dataset.description;

    document.getElementById("modalReviews").textContent =
        card.dataset.reviews;

    document.getElementById("modalRents").textContent =
        card.dataset.rents;


    const id = card.dataset.id;

    const addToCartBtn =
        document.getElementById("addToCartBtn");

    const rentNowBtn =
        document.getElementById("rentNowBtn");


    /* ============================================
       USER OWNS THIS EQUIPMENT
    ============================================ */

    if (isOwner) {

        addToCartBtn.disabled = true;

        rentNowBtn.disabled = true;

        addToCartBtn.classList.add("disabled-owner");

        rentNowBtn.classList.add("disabled-owner");

        addToCartBtn.innerHTML =
            '<i class="fa-solid fa-lock"></i> Your Equipment';

        rentNowBtn.innerHTML =
            '<i class="fa-solid fa-lock"></i> Your Equipment';

        addToCartBtn.dataset.id = "";

        rentNowBtn.dataset.id = "";

    }

    /* ============================================
       EQUIPMENT BELONGS TO ANOTHER USER
    ============================================ */

    else {

        addToCartBtn.disabled = false;

        rentNowBtn.disabled = false;

        addToCartBtn.classList.remove("disabled-owner");

        rentNowBtn.classList.remove("disabled-owner");

        addToCartBtn.innerHTML =
            '<i class="fa-solid fa-cart-shopping"></i> Add to Cart';

        rentNowBtn.innerHTML =
            '<i class="fa-solid fa-bolt"></i> Rent Now';

        addToCartBtn.dataset.id = id;

        rentNowBtn.dataset.id = id;
    }
}

// Close modals
function closeModal() {
    document.getElementById("detailModal").style.display = "none";
}

let selectedEquipmentId = "";


function openActionModal(action, id) {
    if (!id) {
        showSuccess("You cannot rent or add your own equipment to the cart.");
        return;
    }

    const selectedCard = document.querySelector(`.rent-card[data-id="${id}"]`);

    if (selectedCard && selectedCard.dataset.isOwner === "true") {
        showSuccess("You cannot rent or add your own equipment to the cart.");
        return;
    }

    currentAction = action;
    selectedEquipmentId = id;

    const actionModal = document.getElementById("actionModal");
    const actionTitle = document.getElementById("actionModalTitle");
    const dateFields = document.getElementById("rentalDateFields");
    const hectareField = document.getElementById("hectareField");
    const hectareInput = document.getElementById("numberOfHectare");
    const confirmBtn = document.getElementById("confirmBtn");
    const qtyInput = document.getElementById("rentalQuantity");
    const qtyReminder = document.getElementById("qtyReminder");

    const rentalRateType =
        (selectedCard?.dataset.rentalrate_type || "per day").trim().toLowerCase();

    confirmBtn.dataset.userEquipmentId = id;
    confirmBtn.dataset.rentalRateType = rentalRateType;

    qtyInput.value = 1;
    qtyInput.dataset.available = "";
    qtyInput.removeAttribute("max");

    hectareInput.value = "";

    if (rentalRateType.includes("hectare")) {
        hectareField.style.display = "block";
        hectareInput.required = true;
    } else {
        hectareField.style.display = "none";
        hectareInput.required = false;
    }


    document.getElementById("startDateValue").value = "";
    document.getElementById("endDateValue").value = "";
    document.getElementById("startDate").value = "";
    document.getElementById("endDate").value = "";

    if (startCalendar) startCalendar.clear();
    if (endCalendar) {
        endCalendar.clear();
        endCalendar.set("minDate", "today");
    }

    qtyReminder.className = "";
    qtyReminder.innerHTML = "";

    if (action === "cart") {
        actionTitle.textContent = "Add to Cart";
        confirmBtn.textContent = "Add to Cart";
        confirmBtn.disabled = false;
        dateFields.style.display = "none";
        hectareField.style.display = "none";
        hectareInput.required = false;
        qtyReminder.style.display = "none";
        actionModal.style.display = "flex";
        return;
    }

    actionTitle.textContent = "Rental Details";
    confirmBtn.textContent = "Rent Now";
    confirmBtn.disabled = true;
    dateFields.style.display = "block";
    qtyReminder.style.display = "block";

    if (rentalRateType.includes("hour")) {
        qtyReminder.innerHTML =
            '<i class="fa-solid fa-clock"></i> Select the start and end date/time to check availability.';
    } else if (rentalRateType.includes("hectare")) {
        qtyReminder.innerHTML =
            '<i class="fa-solid fa-calendar-days"></i> Select the rental dates and enter the number of hectares.';
    } else {
        qtyReminder.innerHTML =
            '<i class="fa-solid fa-calendar-days"></i> Select the rental dates to check availability.';
    }

    actionModal.style.display = "flex";

    loadUnavailableDates(id).then(() => {
        initializeRentalCalendars(rentalRateType);

        const unavailableRule = function(date) {
            return isUnavailableDate(date);
        };

        if (startCalendar) {
            startCalendar.set("disable", [unavailableRule]);
            startCalendar.redraw();
        }

        if (endCalendar) {
            endCalendar.set("disable", [unavailableRule]);
            endCalendar.redraw();
        }
    });
}


let availabilityTimeout = null;

function checkEquipmentAvailability() {

    clearTimeout(availabilityTimeout);

    availabilityTimeout = setTimeout(() => {

        const startDate =
            document.getElementById("startDateValue").value;

        const endDate =
            document.getElementById("endDateValue").value;

        const qtyInput =
            document.getElementById("rentalQuantity");

        const qtyReminder =
            document.getElementById("qtyReminder");

        const confirmBtn =
            document.getElementById("confirmBtn");


        // No start date
        if (!startDate) {

            qtyInput.dataset.available = "";
            qtyInput.removeAttribute("max");

            confirmBtn.disabled = true;

            return;
        }


        // No end date
        if (!endDate) {

            qtyInput.dataset.available = "";
            qtyInput.removeAttribute("max");

            confirmBtn.disabled = true;

            return;
        }


        // Invalid date range
        if (endDate < startDate) {

            qtyInput.dataset.available = "";
            qtyInput.removeAttribute("max");

            qtyReminder.innerHTML =
                '<i class="fa-solid fa-triangle-exclamation"></i> ' +
                'End date cannot be earlier than the start date.';

            confirmBtn.disabled = true;

            return;
        }


        // Checking
        qtyReminder.innerHTML =
            '<i class="fa-solid fa-spinner fa-spin"></i> ' +
            'Checking equipment availability...';

        confirmBtn.disabled = true;


        const data = new FormData();

        data.append(
            "user_equipment_id",
            selectedEquipmentId
        );

        data.append(
            "start_date",
            startDate
        );

        data.append(
            "end_date",
            endDate
        );


        fetch("../php/renter/check_equipment_availability.php", {
            method: "POST",
            body: data
        })

        .then(response => {

            if (!response.ok) {
                throw new Error(
                    "HTTP " + response.status
                );
            }

            return response.json();
        })

        .then(result => {

            console.log("Availability response:", result);

            if (result.status !== "success") {

                qtyInput.dataset.available = "";
                qtyInput.removeAttribute("max");

                qtyReminder.innerHTML =
                    '<i class="fa-solid fa-triangle-exclamation"></i> ' +
                    (result.message ||
                    "Unable to check equipment availability.");

                confirmBtn.disabled = true;

                return;
            }


            const availableQty =
                parseInt(result.available_quantity, 10) || 0;

            qtyInput.dataset.available = availableQty;


            if (availableQty <= 0) {

                qtyInput.value = 0;
                qtyInput.max = 0;

                qtyReminder.className = "reminder-negative";

                qtyReminder.innerHTML =
                    '<i class="fa-solid fa-circle-xmark"></i> ' +
                    'Sorry! No units are available for the selected dates.';

                confirmBtn.disabled = true;

                return;
            }


            qtyInput.max = availableQty;


            let currentQty =
                parseInt(qtyInput.value, 10) || 1;

            if (currentQty < 1) {
                currentQty = 1;
            }

            if (currentQty > availableQty) {
                currentQty = availableQty;
            }

            qtyInput.value = currentQty;


            qtyReminder.className = "reminder-positive";

            qtyReminder.innerHTML =
                '<i class="fa-solid fa-circle-check"></i> ' +
                availableQty +
                (
                    availableQty === 1
                        ? ' unit is available.'
                        : ' units are available.'
                );


            confirmBtn.disabled = false;

        })

        .catch(error => {

            console.error(
                "Availability request failed:",
                error
            );

            qtyInput.dataset.available = "";
            qtyInput.removeAttribute("max");

            qtyReminder.innerHTML =
                '<i class="fa-solid fa-triangle-exclamation"></i> ' +
                'Unable to check equipment availability.';

            confirmBtn.disabled = true;
        });

    }, 300);
}


document.getElementById("rentalQuantity")
    .addEventListener("input", function () {

        const qtyInput = this;

        const enteredQty =
            parseInt(qtyInput.value, 10) || 0;

        const availableQty =
            parseInt(qtyInput.dataset.available, 10) || 0;

        const qtyReminder =
            document.getElementById("qtyReminder");

        const confirmBtn =
            document.getElementById("confirmBtn");


        // =====================================================
        // AVAILABILITY HAS NOT BEEN CHECKED
        // =====================================================

        if (qtyInput.dataset.available === "") {

            qtyReminder.innerHTML =
                '<i class="fa-solid fa-calendar-days" style="margin-right:5px;"></i>' +
                'Please select the rental dates first.';

            confirmBtn.disabled = true;

            return;
        }


        // =====================================================
        // NO AVAILABLE EQUIPMENT
        // =====================================================

        if (availableQty <= 0) {

            qtyReminder.innerHTML =
                '<i class="fa-solid fa-circle-xmark" style="margin-right:5px;"></i>' +
                'No units are available for the selected dates.';

            confirmBtn.disabled = true;

            return;
        }


        // =====================================================
        // QUANTITY IS EMPTY / LESS THAN 1
        // =====================================================

        if (enteredQty < 1) {

            qtyReminder.innerHTML =
                '<i class="fa-solid fa-triangle-exclamation" style="margin-right:5px;"></i>' +
                'Please select at least 1 unit.';

            confirmBtn.disabled = true;

            return;
        }


        // =====================================================
        // QUANTITY EXCEEDS AVAILABLE
        // =====================================================

        if (enteredQty > availableQty) {

            qtyReminder.className = "reminder-negative";

            qtyReminder.innerHTML =
                '<i class="fa-solid fa-triangle-exclamation" style="margin-right:5px;"></i>' +
                'Only ' +
                availableQty +
                (
                    availableQty === 1
                        ? ' unit is'
                        : ' units are'
                ) +
                ' available for the selected dates.';

            confirmBtn.disabled = true;

            return;
        }


        // =====================================================
        // VALID QUANTITY
        // =====================================================

        qtyReminder.className = "reminder-positive";

        qtyReminder.innerHTML =
            '<i class="fa-solid fa-circle-check" style="margin-right:5px;"></i>' +
            'Quantity available. ' +
            availableQty +
            (
                availableQty === 1
                    ? ' unit is'
                    : ' units are'
            ) +
            ' available for the selected dates.';

        confirmBtn.disabled = false;

    });


// Close action modal
function closeActionModal() {
    document.getElementById("actionModal").style.display = "none";
}

// Buttons in first modal
const addToCartBtn = document.getElementById("addToCartBtn");
const rentNowBtn = document.getElementById("rentNowBtn");

// When opening action modal from the first modal buttons
addToCartBtn.addEventListener("click", () => openActionModal("cart", addToCartBtn.dataset.id));
rentNowBtn.addEventListener("click", () => openActionModal("rent", rentNowBtn.dataset.id));



// Optional: Close modals when clicking outside
window.onclick = function(event) {
    const detailModal = document.getElementById("detailModal");
    const actionModal = document.getElementById("actionModal");

    if(event.target === detailModal) closeModal();
    if(event.target === actionModal) closeActionModal();
};

// Close detail modal
function closeModal() {
    document.getElementById("detailModal").style.display = "none";
}


document.getElementById("rentalForm").addEventListener("submit", function(e) {

    e.preventDefault();

    const userEquipmentId =
        document.getElementById("confirmBtn").dataset.userEquipmentId;

    const qtyInput =
        document.getElementById("rentalQuantity");

    const quantity =
        parseInt(qtyInput.value, 10) || 0;


    const rentalRateType =
        (document.getElementById("confirmBtn").dataset.rentalRateType || "per day")
        .toLowerCase();

    const hectareInput = document.getElementById("numberOfHectare");
    const numberOfHectare = hectareInput
        ? parseFloat(hectareInput.value)
        : 0;

    const qtyReminder =
        document.getElementById("qtyReminder");


    /* =====================================================
       VALIDATE EQUIPMENT ID
    ===================================================== */

    if (!userEquipmentId) {

        Swal.fire({
            icon: "error",
            title: "Invalid Equipment",
            text: "The selected equipment could not be identified.",
            confirmButtonColor: "#2e7d32"
        });

        return;
    }


    /* =====================================================
       VALIDATE QUANTITY
    ===================================================== */

    if (quantity < 1) {

        Swal.fire({
            icon: "warning",
            title: "Invalid Quantity",
            text: "Please select at least 1 unit.",
            confirmButtonColor: "#2e7d32"
        });

        qtyInput.focus();

        return;
    }



    /* =====================================================
    ADD TO CART
    DATES ARE NOT REQUIRED
    ===================================================== */

    if (currentAction === "cart") {

        const data = new FormData();

        data.append(
            "user_equipment_id",
            userEquipmentId
        );

        data.append(
            "quantity",
            quantity
        );


        /* =============================================
        DISABLE BUTTON WHILE PROCESSING
        ============================================= */

        const confirmBtn =
            document.getElementById("confirmBtn");

        confirmBtn.disabled = true;

        confirmBtn.innerHTML =
            '<i class="fa-solid fa-spinner fa-spin"></i> Adding...';


        /* =============================================
        SEND TO BACKEND
        ============================================= */

        fetch(
            "../php/renter/add_to_cart.php",
            {
                method: "POST",
                body: data,
                headers: {
                    "Accept": "application/json"
                }
            }
        )

        .then(async response => {

            const text =
                await response.text();

            console.log(
                "Add to Cart response:",
                text
            );

            let result;

            try {

                result =
                    JSON.parse(text);

            } catch (error) {

                console.error(
                    "Invalid Add to Cart response:",
                    text
                );

                throw new Error(
                    "The server returned an invalid response."
                );
            }


            if (!response.ok) {

                throw new Error(
                    result.message ||
                    "Unable to add equipment to cart."
                );
            }


            return result;
        })

        
        .then(result => {

            if (result.status === "success") {

                closeActionModal();
                closeModal();

                Swal.fire({
                    icon: "success",
                    title: "Added to Cart",
                    text:
                        result.message ||
                        "Equipment has been added to your cart.",
                    confirmButtonColor: "#2e7d32",
                    allowOutsideClick: false
                }).then(() => {

                    /*
                    * Refresh the dashboard after adding to cart.
                    *
                    * This reloads the PHP cart query so the
                    * newly added item immediately appears
                    * in the cart.
                    */
                    window.location.reload();

                });

            } else {

                throw new Error(
                    result.message ||
                    "Unable to add equipment to cart."
                );

            }

        })



        .catch(error => {

            console.error(
                "Add to Cart error:",
                error
            );

            Swal.fire({

                icon: "error",

                title: "Add to Cart Failed",

                text:
                    error.message ||
                    "Something went wrong while adding the equipment to your cart.",

                confirmButtonColor: "#2e7d32"

            });


            confirmBtn.disabled = false;

            confirmBtn.innerHTML =
                '<i class="fa-solid fa-cart-shopping"></i> Add to Cart';

        });

        return;
    }



    /* =====================================================
    RENT NOW
    DATES ARE REQUIRED
    ===================================================== */

    if (currentAction === "rent") {

        /* =============================================
        NUMBER OF HECTARES
        ============================================= */

        if (
            rentalRateType.includes("hectare") &&
            (!numberOfHectare || numberOfHectare <= 0)
        ) {

            qtyReminder.className =
                "reminder-negative";

            qtyReminder.style.display =
                "block";

            qtyReminder.innerHTML =
                '<i class="fa-solid fa-triangle-exclamation"></i> ' +
                'Please enter the number of hectares.';

            hectareInput.focus();

            return;
        }


        const startDate =
            document.getElementById(
                "startDateValue"
            ).value;

        const endDate =
            document.getElementById(
                "endDateValue"
            ).value;


        /* =============================================
        CHECK START DATE
        ============================================= */

        if (!startDate) {

            qtyReminder.className =
                "reminder-negative";

            qtyReminder.style.display =
                "block";

            qtyReminder.innerHTML =
                '<i class="fa-solid fa-triangle-exclamation"></i> ' +
                'Please select the start date.';

            return;
        }


        /* =============================================
        CHECK END DATE
        ============================================= */

        if (!endDate) {

            qtyReminder.className =
                "reminder-negative";

            qtyReminder.style.display =
                "block";

            qtyReminder.innerHTML =
                '<i class="fa-solid fa-triangle-exclamation"></i> ' +
                'Please select the end date.';

            return;
        }


        /* =============================================
        CHECK DATE RANGE
        ============================================= */

        if (endDate < startDate) {

            qtyReminder.className =
                "reminder-negative";

            qtyReminder.style.display =
                "block";

            qtyReminder.innerHTML =
                '<i class="fa-solid fa-triangle-exclamation"></i> ' +
                'End date cannot be earlier than start date.';

            return;
        }


        /* =============================================
        CHECK AVAILABLE QUANTITY
        ============================================= */

        const availableQty =
            parseInt(
                qtyInput.dataset.available,
                10
            ) || 0;


        if (availableQty <= 0) {

            qtyReminder.className =
                "reminder-negative";

            qtyReminder.style.display =
                "block";

            qtyReminder.innerHTML =
                '<i class="fa-solid fa-circle-xmark"></i> ' +
                'No units are available for the selected dates.';

            return;
        }


        if (quantity > availableQty) {

            qtyReminder.className =
                "reminder-negative";

            qtyReminder.style.display =
                "block";

            qtyReminder.innerHTML =
                '<i class="fa-solid fa-triangle-exclamation"></i> ' +
                'Only ' +
                availableQty +
                (
                    availableQty === 1
                        ? ' unit is'
                        : ' units are'
                ) +
                ' available for the selected dates.';

            qtyInput.focus();

            return;
        }


        /* =================================================
        RENT NOW REQUEST
        ================================================= */

        const data = new FormData();

        data.append(
            "start_date",
            startDate
        );

        data.append(
            "end_date",
            endDate
        );

        data.append(
            "quantity",
            quantity
        );

        data.append(
            "user_equipment_id",
            userEquipmentId
        );


        /* =============================================
        NUMBER OF HECTARES
        MUST MATCH THE ERD/BACKEND
        ============================================= */

        if (rentalRateType.includes("hectare")) {

            data.append(
                "number_of_hectares",
                numberOfHectare
            );
        }


        const landmarkInput =
            document.getElementById("landmarkDescription");

        if (landmarkInput) {
            data.append(
                "landmark_description",
                landmarkInput.value.trim()
            );
        }


        /* =============================================
        REMARKS
        ============================================= */

        const remarksInput =
            document.getElementById("rentalRemarks");

        if (remarksInput) {

            data.append(
                "remarks",
                remarksInput.value.trim()
            );
        }


        /* =============================================
        DISABLE BUTTON
        ============================================= */

        const confirmBtn =
            document.getElementById("confirmBtn");

        confirmBtn.disabled = true;

        confirmBtn.innerHTML =
            '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';


        /* =============================================
        SEND TO BACKEND
        ============================================= */

        fetch(
            "../php/renter/rent_now.php",
            {
                method: "POST",
                body: data,
                headers: {
                    "Accept": "application/json"
                }
            }
        )

        .then(async response => {

            const text =
                await response.text();

            console.log(
                "Rent Now response:",
                text
            );

            let result;

            try {

                result =
                    JSON.parse(text);

            } catch (error) {

                console.error(
                    "Invalid Rent Now response:",
                    text
                );

                throw new Error(
                    "The server returned an invalid response."
                );
            }


            if (!response.ok) {

                throw new Error(
                    result.message ||
                    "Rental request failed."
                );
            }


            return result;

        })

        .then(result => {

            if (result.status === "success") {

                showSuccess(
                    result.message ||
                    "Rental request submitted successfully."
                );

                closeActionModal();

                closeModal();


                setTimeout(() => {

                    window.location.href =
                        "account.php";

                }, 1500);

            } else {

                throw new Error(
                    result.message ||
                    "Unable to submit rental request."
                );
            }

        })

        .catch(error => {

            console.error(
                "Rent Now error:",
                error
            );

            Swal.fire({

                icon: "error",

                title: "Rental Failed",

                text:
                    error.message ||
                    "Something went wrong while processing your rental.",

                confirmButtonColor: "#2e7d32"

            });


            confirmBtn.disabled = false;

            confirmBtn.innerHTML =
                '<i class="fa-solid fa-bolt"></i> Rent Now';

        });

    }

});




/* =========================================================
   RENTAL CALENDAR VARIABLES
========================================================= */

let startCalendar = null;
let endCalendar = null;

let unavailableDates = new Set();


/* =========================================================
   FORMAT DATE AS YYYY-MM-DD

   This prevents problems caused by:
   2026-09-15 00:00:00
   2026-09-15T00:00:00
   2026-09-15

   Everything becomes:
   2026-09-15
========================================================= */

function normalizeDate(dateValue) {

    if (!dateValue) {
        return "";
    }

    return String(dateValue).substring(0, 10);
}


/* =========================================================
   CHECK IF DATE IS UNAVAILABLE
========================================================= */

function isUnavailableDate(date) {

    if (!(date instanceof Date)) {
        return false;
    }

    const dateString = flatpickr.formatDate(
        date,
        "Y-m-d"
    );

    return unavailableDates.has(dateString);
}


/* =========================================================
   LOAD APPROVED RESERVATION DATES
========================================================= */

async function loadUnavailableDates(userEquipmentId) {

    unavailableDates = new Set();

    if (!userEquipmentId) {
        console.error("Missing user equipment ID.");
        return;
    }

    try {

        const response = await fetch(
            "../php/renter/get_unavailable_dates.php?user_equipment_id=" +
            encodeURIComponent(userEquipmentId),
            {
                method: "GET",
                headers: {
                    "Accept": "application/json"
                },
                cache: "no-store"
            }
        );

        const text = await response.text();

        console.log(
            "Unavailable dates server response:",
            text
        );

        if (!response.ok) {
            throw new Error(
                "HTTP " + response.status
            );
        }

        let result;

        try {

            result = JSON.parse(text);

        } catch (jsonError) {

            console.error(
                "Invalid JSON:",
                text
            );

            throw new Error(
                "Server did not return valid JSON."
            );
        }

        console.log(
            "Parsed unavailable dates:",
            result
        );

        if (result.status !== "success") {

            console.error(
                result.message ||
                "Unable to load unavailable dates."
            );

            return;
        }

        if (Array.isArray(result.dates)) {

            result.dates.forEach(function(date) {

                const normalized =
                    normalizeDate(date);

                if (normalized) {
                    unavailableDates.add(normalized);
                }

            });
        }

        console.log(
            "Approved reservation dates:",
            Array.from(unavailableDates)
        );

    } catch (error) {

        console.error(
            "Unable to load unavailable dates:",
            error
        );

        unavailableDates = new Set();
    }
}


/* =========================================================
   APPLY UNAVAILABLE DATES TO CALENDAR
========================================================= */

function getUnavailableDatesForFlatpickr() {

    return [
        function(date) {
            return isUnavailableDate(date);
        }
    ];
}


/* =========================================================
   ADD RED CIRCLE TO APPROVED RESERVATION DATES
========================================================= */

function markUnavailableDay(
    dObj,
    dStr,
    fp,
    dayElem
) {

    if (!dayElem || !dayElem.dateObj) {
        return;
    }

    if (isUnavailableDate(dayElem.dateObj)) {

        dayElem.classList.add(
            "unavailable-date"
        );

        dayElem.setAttribute(
            "title",
            "Unavailable — Approved reservation"
        );

        dayElem.setAttribute(
            "aria-label",
            "Unavailable — Approved reservation"
        );
    }
}


/* =========================================================
   INITIALIZE START DATE CALENDAR
========================================================= */

function initializeStartCalendar(rentalRateType = "per day") {
    if (startCalendar) startCalendar.destroy();

    const isHourly = String(rentalRateType).toLowerCase().includes("hour");

    startCalendar = flatpickr("#startDate", {
        enableTime: isHourly,
        time_24hr: true,
        dateFormat: isHourly ? "Y-m-d H:i" : "Y-m-d",
        minDate: "today",
        disable: getUnavailableDatesForFlatpickr(),
        onDayCreate: markUnavailableDay,

        onChange: function(selectedDates) {
            if (!selectedDates.length) {
                document.getElementById("startDateValue").value = "";
                checkEquipmentAvailability();
                return;
            }

            const selectedDate = selectedDates[0];
            document.getElementById("startDateValue").value =
                flatpickr.formatDate(
                    selectedDate,
                    isHourly ? "Y-m-d H:i" : "Y-m-d"
                );

            if (endCalendar) endCalendar.set("minDate", selectedDate);
            checkEquipmentAvailability();
        }
    });
}


function initializeEndCalendar(rentalRateType = "per day") {
    if (endCalendar) endCalendar.destroy();

    const isHourly = String(rentalRateType).toLowerCase().includes("hour");

    endCalendar = flatpickr("#endDate", {
        enableTime: isHourly,
        time_24hr: true,
        dateFormat: isHourly ? "Y-m-d H:i" : "Y-m-d",
        minDate: "today",
        disable: getUnavailableDatesForFlatpickr(),
        onDayCreate: markUnavailableDay,

        onChange: function(selectedDates) {
            if (!selectedDates.length) {
                document.getElementById("endDateValue").value = "";
                checkEquipmentAvailability();
                return;
            }

            const selectedDate = selectedDates[0];
            document.getElementById("endDateValue").value =
                flatpickr.formatDate(
                    selectedDate,
                    isHourly ? "Y-m-d H:i" : "Y-m-d"
                );

            checkEquipmentAvailability();
        }
    });
}


function initializeRentalCalendars(rentalRateType = "per day") {
    initializeStartCalendar(rentalRateType);
    initializeEndCalendar(rentalRateType);
}


function refreshRentalCalendars() {

    if (startCalendar) {

        startCalendar.set(
            "disable",
            getUnavailableDatesForFlatpickr()
        );

        startCalendar.redraw();
    }

    if (endCalendar) {

        endCalendar.set(
            "disable",
            getUnavailableDatesForFlatpickr()
        );

        endCalendar.redraw();
    }
}


function openCartModal() {
    document.getElementById("cartModal").style.display = "flex";
}

function closeCartModal() {
    document.getElementById("cartModal").style.display = "none";
}

function editCartItem(id) {

    if (!id) {

        alert("Invalid cart item.");

        return;
    }


    fetch(
        "../php/renter/get_cart_equip.php?id=" +
        encodeURIComponent(id),
        {
            method: "GET",
            headers: {
                "Accept": "application/json"
            }
        }
    )

    .then(async response => {

        const text = await response.text();

        let data;

        try {

            data = JSON.parse(text);

        } catch (error) {

            throw new Error(
                "Server did not return valid JSON."
            );

        }


        if (!response.ok) {

            throw new Error(
                data.message ||
                "Unable to load cart item."
            );

        }

        return data;

    })

    .then(response => {

        if (response.status !== "success") {

            alert(
                response.message ||
                "Unable to load cart item."
            );

            return;
        }


        if (!response.data) {

            alert(
                "Cart item data is missing."
            );

            return;
        }


        const data = response.data;


        document.getElementById(
            "editItemId"
        ).value = data.cart_id;


        document.getElementById(
            "editQuantity"
        ).value = data.quantity;


        document
            .getElementById("editCartModal")
            .classList.add("active");

    })

    .catch(error => {

        console.error(
            "Edit cart error:",
            error
        );

        alert(
            "Failed to load cart item.\n\n" +
            error.message
        );

    });

}

function closeEditModal() {
    document.getElementById('editCartModal').classList.remove('active');
}


function updateCartItem() {

    const id =
        document.getElementById(
            "editItemId"
        ).value;

    const quantity =
        parseInt(
            document.getElementById(
                "editQuantity"
            ).value,
            10
        );


    if (!id) {

        alert(
            "Invalid cart item."
        );

        return;
    }


    if (!quantity || quantity < 1) {

        alert(
            "Quantity must be at least 1."
        );

        return;
    }


    fetch(
        "../php/renter/update_cart_equip.php",
        {
            method: "POST",

            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json"
            },

            body: JSON.stringify({

                id: id,

                quantity: quantity

            })
        }
    )

    .then(async response => {

        const text =
            await response.text();

        let result;

        try {

            result =
                JSON.parse(text);

        } catch (error) {

            throw new Error(
                "The server did not return valid JSON."
            );

        }


        if (!response.ok) {

            throw new Error(
                result.message ||
                "Unable to update cart item."
            );

        }


        return result;

    })

    .then(data => {

        if (data.status === "success") {

            closeEditModal();

            location.reload();

        } else {

            alert(
                data.message ||
                "Unable to update cart item."
            );

        }

    })

    .catch(error => {

        console.error(
            "Update cart error:",
            error
        );

        alert(
            "Failed to update cart item.\n\n" +
            error.message
        );

    });

}

function deleteCartItem(id) {
    document.getElementById('deleteItemId').value = id;
    document.getElementById('deleteCartModal').classList.add('active');
}

function closeDeleteModal() {
    document.getElementById('deleteCartModal').classList.remove('active');
}

function confirmDelete() {
    const id = document.getElementById('deleteItemId').value;

    fetch('../php/renter/delete_cart_equip.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            closeDeleteModal();
            location.reload();
        } else {
            alert(data.message);
        }
    });
}
function toggleProvider(checkbox) {
    const group = checkbox.closest('.cart-provider-group');

    group.querySelectorAll('.item-check').forEach(item => {
        item.checked = checkbox.checked;
    });
}

// =========================================================
// CHECKOUT CALENDAR VARIABLES
// =========================================================

let checkoutStartCalendar = null;
let checkoutEndCalendar = null;


function checkoutCart() {

    selectedCheckoutItems = [];

    const reviewBody =
        document.getElementById("checkoutReviewBody");

    reviewBody.innerHTML = "";

    let hasHourly = false;
    let hasHectare = false;


    /* =====================================================
       GET SELECTED CART ITEMS
    ===================================================== */

    document
        .querySelectorAll(".item-check:checked")
        .forEach(item => {

            const rentalRateType =
                (item.dataset.rentalrateType || "per day")
                .trim()
                .toLowerCase();

            selectedCheckoutItems.push({
                cart_id: item.dataset.id,
                rentalrate_type: rentalRateType,
                quantity: parseInt(item.dataset.qty, 10) || 1
            });


            /* =================================================
               DETECT RENTAL RATE TYPE
            ================================================= */

            if (rentalRateType.includes("hour")) {
                hasHourly = true;
            }

            if (rentalRateType.includes("hectare")) {
                hasHectare = true;
            }


            /* =================================================
               REVIEW ITEM
            ================================================= */

            let rateLabel = "Per Day";

            if (rentalRateType.includes("hour")) {
                rateLabel = "Per Hour";
            }
            else if (rentalRateType.includes("hectare")) {
                rateLabel = "Per Hectare";
            }

            reviewBody.innerHTML += `

                <div class="checkout-review-item">

                    <h4>
                        ${item.dataset.name}
                    </h4>

                    <p>
                        <strong>Provider:</strong>
                        ${item.dataset.provider}
                    </p>

                    <p>
                        <strong>Quantity:</strong>
                        ${item.dataset.qty}
                    </p>

                    <p>
                        <strong>Price:</strong>
                        ₱${item.dataset.price}
                    </p>

                    <p>
                        <strong>Rental Rate:</strong>
                        ${rateLabel}
                    </p>

                    <hr>

                </div>

            `;

        });


    /* =====================================================
       NO ITEMS SELECTED
    ===================================================== */

    if (selectedCheckoutItems.length === 0) {

        Swal.fire({
            icon: "warning",
            title: "No Items Selected",
            text: "Please select at least one item to checkout.",
            confirmButtonColor: "#2e7d32"
        });

        return;
    }


    /* =====================================================
       RESET DATES
    ===================================================== */

    document.getElementById(
        "checkoutStartDateValue"
    ).value = "";

    document.getElementById(
        "checkoutEndDateValue"
    ).value = "";

    document.getElementById(
        "checkoutStartDate"
    ).value = "";

    document.getElementById(
        "checkoutEndDate"
    ).value = "";


    /* =====================================================
       RESET HECTARE FIELD
    ===================================================== */

    const checkoutHectareField =
        document.getElementById("checkoutHectareField");

    const checkoutHectareInput =
        document.getElementById("checkoutNumberOfHectares");

    if (checkoutHectareField) {
        checkoutHectareField.style.display =
            hasHectare ? "block" : "none";
    }

    if (checkoutHectareInput) {
        checkoutHectareInput.value = "";
        checkoutHectareInput.required = hasHectare;
    }

    document.getElementById("checkoutLandmarkDescription").value = "";
    document.getElementById("checkoutRemarks").value = "";


    /* =====================================================
       RESET AVAILABILITY MESSAGE
    ===================================================== */

    const message =
        document.getElementById(
            "checkoutAvailabilityMessage"
        );

    message.className = "";

    if (hasHourly) {

        message.innerHTML =
            '<i class="fa-solid fa-clock"></i> ' +
            'Select the start and end date/time for the selected equipment.';

    }
    else if (hasHectare) {

        message.innerHTML =
            '<i class="fa-solid fa-calendar-days"></i> ' +
            'Select the rental dates and enter the number of hectares.';

    }
    else {

        message.innerHTML =
            '<i class="fa-solid fa-calendar-days"></i> ' +
            'Select the rental dates for the selected equipment.';

    }


    document.getElementById(
        "checkoutProceedBtn"
    ).disabled = true;


    /* =====================================================
       INITIALIZE CHECKOUT CALENDARS
    ===================================================== */

    initializeCheckoutCalendars(hasHourly);


    document
        .getElementById("checkoutReviewModal")
        .classList.add("active");
}

function initializeCheckoutCalendars(hasHourly = false) {

    if (checkoutStartCalendar) {
        checkoutStartCalendar.destroy();
    }

    if (checkoutEndCalendar) {
        checkoutEndCalendar.destroy();
    }


    const dateFormat =
        hasHourly
            ? "Y-m-d H:i"
            : "Y-m-d";


    /* =====================================================
       START CALENDAR
    ===================================================== */

    checkoutStartCalendar = flatpickr(
        "#checkoutStartDate",
        {

            enableTime: hasHourly,

            time_24hr: true,

            dateFormat: dateFormat,

            minDate: "today",

            onChange: function(selectedDates) {

                if (!selectedDates.length) {

                    document.getElementById(
                        "checkoutStartDateValue"
                    ).value = "";

                    checkCheckoutAvailability();

                    return;
                }


                const formattedDate =
                    flatpickr.formatDate(
                        selectedDates[0],
                        dateFormat
                    );


                document.getElementById(
                    "checkoutStartDateValue"
                ).value = formattedDate;


                if (checkoutEndCalendar) {

                    checkoutEndCalendar.set(
                        "minDate",
                        selectedDates[0]
                    );

                }


                checkCheckoutAvailability();

            }

        }
    );


    /* =====================================================
       END CALENDAR
    ===================================================== */

    checkoutEndCalendar = flatpickr(
        "#checkoutEndDate",
        {

            enableTime: hasHourly,

            time_24hr: true,

            dateFormat: dateFormat,

            minDate: "today",

            onChange: function(selectedDates) {

                if (!selectedDates.length) {

                    document.getElementById(
                        "checkoutEndDateValue"
                    ).value = "";

                    checkCheckoutAvailability();

                    return;
                }


                const formattedDate =
                    flatpickr.formatDate(
                        selectedDates[0],
                        dateFormat
                    );


                document.getElementById(
                    "checkoutEndDateValue"
                ).value = formattedDate;


                checkCheckoutAvailability();

            }

        }
    );
}

function proceedCheckout() {

    if (
        !Array.isArray(selectedCheckoutItems) ||
        selectedCheckoutItems.length === 0
    ) {

        Swal.fire({
            icon: "warning",
            title: "No Items Selected",
            text: "Please select at least one item to checkout.",
            confirmButtonColor: "#2e7d32"
        });

        return;
    }


    const startDate =
        document.getElementById(
            "checkoutStartDateValue"
        ).value;

    const endDate =
        document.getElementById(
            "checkoutEndDateValue"
        ).value;


    if (!startDate || !endDate) {

        Swal.fire({
            icon: "warning",
            title: "Rental Dates Required",
            text: "Please select the start date and end date.",
            confirmButtonColor: "#2e7d32"
        });

        return;
    }


    if (endDate < startDate) {

        Swal.fire({
            icon: "warning",
            title: "Invalid Date Range",
            text: "End date cannot be earlier than start date.",
            confirmButtonColor: "#2e7d32"
        });

        return;
    }


    Swal.fire({

        title: "Confirm Checkout?",

        text:
            "Are you sure you want to submit these rental requests?",

        icon: "question",

        showCancelButton: true,

        confirmButtonText: "Yes, Proceed",

        cancelButtonText: "Cancel",

        confirmButtonColor: "#2e7d32",

        cancelButtonColor: "#6c757d",

        customClass: {
            container: "checkout-swal-container"
        },

        allowOutsideClick: false

    }).then((result) => {

        if (!result.isConfirmed) {

            return;

        }


        Swal.fire({

            title: "Processing Checkout...",

            text:
                "Please wait while your reservation request is being submitted.",

            allowOutsideClick: false,

            allowEscapeKey: false,

            showConfirmButton: false,

            customClass: {
                container: "checkout-swal-container"
            },

            didOpen: () => {

                Swal.showLoading();

            }

        });

        const hasHectare =
            selectedCheckoutItems.some(item =>
                String(item.rentalrate_type)
                    .toLowerCase()
                    .includes("hectare")
            );

        let numberOfHectares = 0;

        if (hasHectare) {

            numberOfHectares =
                parseFloat(
                    document.getElementById(
                        "checkoutNumberOfHectares"
                    )?.value
                ) || 0;


            if (numberOfHectares <= 0) {

                Swal.fire({
                    icon: "warning",
                    title: "Number of Hectares Required",
                    text: "Please enter the number of hectares.",
                    confirmButtonColor: "#2e7d32"
                });

                return;
            }
        }

        const checkoutLandmark =
            document.getElementById("checkoutLandmarkDescription")?.value.trim() || "";

        const checkoutRemarks =
            document.getElementById("checkoutRemarks")?.value.trim() || "";


        fetch(
            "../php/renter/checkout.php",
            {
                method: "POST",

                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json"
                },

                body: JSON.stringify({
                    items: selectedCheckoutItems.map(item =>
                        parseInt(item.cart_id, 10)
                    ),
                    start_date: startDate,
                    end_date: endDate,
                    number_of_hectares: numberOfHectares,
                    landmark_description: checkoutLandmark,
                    remarks: checkoutRemarks
                })
            }
        )

        .then(async response => {

            const text =
                await response.text();


            let data;


            try {

                data =
                    JSON.parse(text);

            } catch (error) {

                throw new Error(
                    "The server returned an invalid response. Please check checkout.php."
                );

            }


            if (!response.ok) {

                throw new Error(
                    data.message ||
                    "Checkout request failed."
                );

            }


            return data;

        })

        .then(data => {

            Swal.close();


            if (data.status === "success") {

                Swal.fire({

                    icon: "success",

                    title: "Checkout Successful!",

                    text:
                        "Your reservation request has been submitted successfully.",

                    confirmButtonText: "OK",

                    confirmButtonColor: "#2e7d32",

                    allowOutsideClick: false,

                    customClass: {
                        container: "checkout-swal-container"
                    }

                }).then((result) => {

                    if (result.isConfirmed) {

                        closeCheckoutReview();

                        selectedCheckoutItems = [];

                        setTimeout(() => {

                            location.reload();

                        }, 400);

                    }

                });

            } else {

                Swal.fire({

                    icon: "error",

                    title: "Checkout Failed",

                    text:
                        data.message ||
                        "Unable to complete checkout.",

                    confirmButtonText: "OK",

                    confirmButtonColor: "#2e7d32"

                });

            }

        })

        .catch(error => {

            console.error(
                "Checkout Error:",
                error
            );

            Swal.close();


            Swal.fire({

                icon: "error",

                title: "Checkout Error",

                text:
                    error.message ||
                    "Something went wrong while processing your checkout.",

                confirmButtonText: "OK",

                confirmButtonColor: "#2e7d32"

            });

        });

    });

}



function closeCheckoutReview() {
    document
        .getElementById("checkoutReviewModal")
        .classList.remove("active");
}


function loadCartCount() {
    fetch('../php/renter/fetch_cart_count.php')
    .then(res => res.json())
    .then(data => {
        document.getElementById('cartCount').innerText = data.count;
    });
}

document.addEventListener("DOMContentLoaded", function() {
    loadCartCount();
});

async function checkCheckoutAvailability() {

    const startDate =
        document.getElementById(
            "checkoutStartDateValue"
        ).value;

    const endDate =
        document.getElementById(
            "checkoutEndDateValue"
        ).value;

    const message =
        document.getElementById(
            "checkoutAvailabilityMessage"
        );

    const proceedBtn =
        document.getElementById(
            "checkoutProceedBtn"
        );


    proceedBtn.disabled = true;


    /* =====================================================
       CHECK SELECTED ITEMS
    ===================================================== */

    if (
        !Array.isArray(selectedCheckoutItems) ||
        selectedCheckoutItems.length === 0
    ) {

        message.className = "reminder-negative";

        message.innerHTML =
            '<i class="fa-solid fa-triangle-exclamation"></i> ' +
            'No equipment selected.';

        return;
    }


    /* =====================================================
       CHECK DATES
    ===================================================== */

    if (!startDate || !endDate) {

        message.className = "";

        message.innerHTML =
            '<i class="fa-solid fa-calendar-days"></i> ' +
            'Please select both start and end dates.';

        return;
    }


    /* =====================================================
       DETERMINE RENTAL TYPES
    ===================================================== */

    const hasHourly =
        selectedCheckoutItems.some(item =>
            String(item.rentalrate_type)
                .toLowerCase()
                .includes("hour")
        );

    const hasHectare =
        selectedCheckoutItems.some(item =>
            String(item.rentalrate_type)
                .toLowerCase()
                .includes("hectare")
        );


    /* =====================================================
       CHECK DATE/TIME RANGE
    ===================================================== */

    if (hasHourly) {

        const start =
            new Date(
                startDate.replace(" ", "T")
            );

        const end =
            new Date(
                endDate.replace(" ", "T")
            );

        if (
            isNaN(start.getTime()) ||
            isNaN(end.getTime())
        ) {

            message.className =
                "reminder-negative";

            message.innerHTML =
                '<i class="fa-solid fa-triangle-exclamation"></i> ' +
                'Invalid date or time.';

            return;
        }

        if (end <= start) {

            message.className =
                "reminder-negative";

            message.innerHTML =
                '<i class="fa-solid fa-triangle-exclamation"></i> ' +
                'End date/time must be later than start date/time.';

            return;
        }

    }
    else {

        if (endDate < startDate) {

            message.className =
                "reminder-negative";

            message.innerHTML =
                '<i class="fa-solid fa-triangle-exclamation"></i> ' +
                'End date cannot be earlier than start date.';

            return;
        }

    }


    /* =====================================================
       CHECK HECTARES
    ===================================================== */

    let numberOfHectares = 0;

    if (hasHectare) {

        const hectareInput =
            document.getElementById(
                "checkoutNumberOfHectares"
            );

        numberOfHectares =
            parseFloat(
                hectareInput?.value
            ) || 0;


        if (numberOfHectares <= 0) {

            message.className =
                "reminder-negative";

            message.innerHTML =
                '<i class="fa-solid fa-triangle-exclamation"></i> ' +
                'Please enter the number of hectares.';

            proceedBtn.disabled = true;

            return;
        }
    }


    /* =====================================================
       CHECKING AVAILABILITY
    ===================================================== */

    message.className = "";

    message.innerHTML =
        '<i class="fa-solid fa-spinner fa-spin"></i> ' +
        'Checking availability for selected equipment...';


    try {

        for (
            const item
            of selectedCheckoutItems
        ) {

            const cartId =
                item.cart_id;


            /* =============================================
               GET CART ITEM
            ============================================= */

            const cartResponse =
                await fetch(
                    "../php/renter/get_cart_equip.php?id=" +
                    encodeURIComponent(cartId),
                    {
                        method: "GET",
                        headers: {
                            "Accept": "application/json"
                        },
                        cache: "no-store"
                    }
                );


            const cartText =
                await cartResponse.text();


            let cartData;

            try {

                cartData =
                    JSON.parse(cartText);

            }
            catch (error) {

                throw new Error(
                    "Invalid response from get_cart_equip.php."
                );

            }


            if (
                !cartResponse.ok ||
                cartData.status !== "success" ||
                !cartData.data
            ) {

                throw new Error(
                    cartData.message ||
                    "Unable to load selected cart item."
                );

            }


            const cartItem =
                cartData.data;


            const userEquipmentId =
                cartItem.user_equipment_id;


            const quantity =
                parseInt(
                    cartItem.quantity,
                    10
                ) || 0;


            if (
                !userEquipmentId ||
                quantity < 1
            ) {

                throw new Error(
                    "Invalid equipment or quantity in cart."
                );

            }


            /* =============================================
               CHECK AVAILABILITY
            ============================================= */

            const formData =
                new FormData();


            formData.append(
                "user_equipment_id",
                userEquipmentId
            );

            formData.append(
                "start_date",
                startDate
            );

            formData.append(
                "end_date",
                endDate
            );

            formData.append(
                "rentalrate_type",
                item.rentalrate_type
            );


            if (hasHectare) {

                formData.append(
                    "number_of_hectares",
                    numberOfHectares
                );

            }


            const availabilityResponse =
                await fetch(
                    "../php/renter/check_equipment_availability.php",
                    {
                        method: "POST",
                        body: formData,
                        cache: "no-store"
                    }
                );


            const availabilityText =
                await availabilityResponse.text();


            let availability;

            try {

                availability =
                    JSON.parse(
                        availabilityText
                    );

            }
            catch (error) {

                throw new Error(
                    "Invalid availability response."
                );

            }


            if (
                !availabilityResponse.ok ||
                availability.status !== "success"
            ) {

                throw new Error(
                    availability.message ||
                    "Unable to check equipment availability."
                );

            }


            const availableQuantity =
                parseInt(
                    availability.available_quantity,
                    10
                ) || 0;


            if (
                availableQuantity < quantity
            ) {

                throw new Error(
                    `${cartItem.equipment_name || "Selected equipment"} ` +
                    `has only ${availableQuantity} ` +
                    `unit${availableQuantity === 1 ? "" : "s"} ` +
                    `available for the selected dates.`
                );

            }

        }


        /* =================================================
           EVERYTHING AVAILABLE
        ================================================= */

        message.className =
            "reminder-positive";

        if (hasHourly) {

            message.innerHTML =
                '<i class="fa-solid fa-circle-check"></i> ' +
                'All selected equipment are available for the chosen date/time.';

        }
        else if (hasHectare) {

            message.innerHTML =
                '<i class="fa-solid fa-circle-check"></i> ' +
                'All selected equipment are available for the chosen dates and hectares.';

        }
        else {

            message.innerHTML =
                '<i class="fa-solid fa-circle-check"></i> ' +
                'All selected equipment are available for the chosen dates.';

        }


        proceedBtn.disabled = false;


    }
    catch (error) {

        console.error(
            "Checkout availability error:",
            error
        );


        message.className =
            "reminder-negative";

        message.innerHTML =
            '<i class="fa-solid fa-circle-xmark"></i> ' +
            error.message;


        proceedBtn.disabled = true;

    }

}


</script>

</body>
</html>