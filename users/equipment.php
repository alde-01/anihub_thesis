<?php

session_start();

require '../php/db_connect.php';

/* =========================================================
   CURRENT PAGE
========================================================= */
$current = basename($_SERVER['PHP_SELF']);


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
   BUILD USER ADDRESS
========================================================= */

if ($user) {

    $addressParts = array_filter([
        trim($user['barangay'] ?? ''),
        trim($user['municipality'] ?? ''),
        trim($user['province'] ?? '')
    ]);

    $userAddress = trim(implode(', ', $addressParts));

} else {

    $userAddress = '';

}


/* =========================================================
   PROFILE IMAGE
========================================================= */

$profileImg = $user['user_img'] ?? null;


/* =========================================================
   SAVE USER INFORMATION TO SESSION
========================================================= */

$_SESSION['user_name'] = $userName;
$_SESSION['user_address'] = $userAddress;


/* =========================================================
   FETCH PROVIDER EQUIPMENT
========================================================= */

$stmt = $pdo->prepare("
    SELECT
        ue.user_equipment_id,
        ue.description,
        ue.rental_price,
        ue.quantity,
        ue.status,

        e.equipment_id,
        e.equipment_name,
        e.equipment_img,
        e.category,
        e.model,
        e.brand

    FROM user_equipment ue

    INNER JOIN equipment e
        ON ue.equipment_id = e.equipment_id

    WHERE ue.user_id = ?

    ORDER BY ue.user_equipment_id DESC
");

$stmt->execute([$user_id]);

$equipments = $stmt->fetchAll(PDO::FETCH_ASSOC);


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

$countNotif = $countStmt->fetch(PDO::FETCH_ASSOC);

$unread = (int) ($countNotif['total'] ?? 0);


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

<?php include 'notifications.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Provider | Equipment</title>

<link rel="stylesheet" href="../styles/fontawesome/css/all.min.css">
<link rel="stylesheet" href="../styles/css/equipment.css">
<link rel="stylesheet" href="../styles/SweetAlert2/sweetalert2.min.css">
<script src="../styles/SweetAlert2/sweetalert2.all.min.js"></script>



</head>
<body>
<div id="successOverlay" class="success-overlay" style="display:none;">
    <div class="success-box">
        <i class="fa-solid fa-circle-check"></i>
        <h3>Success!</h3>
        <p id="successMessage"></p>
        <button onclick="closeSuccess()">OK</button>
    </div>
</div>

<!-- =====================================================
         TOPBAR
    ===================================================== -->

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

                <a href="dashboard.php">

                    <i class="fa fa-home"></i>
                    Home

                </a>


                <a href="equipment.php"  class="active">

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



<div class="toolbar">
    <!-- LEFT: ADD BUTTON -->
    <button class="add-btn" onclick="openAddModal()" >
        <i class="fa-solid fa-plus"></i> Add Equipment
    </button>


    <!-- SEARCH -->
        <div class="search-box">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" placeholder="Search equipment...">
        </div>

        <!-- FILTER -->
        <select class="filter-dropdown">
            <option value="">Select Category</option>
            <option value="Soil Cultivation / Tillage Equipment">
                Soil Cultivation / Tillage Equipment
            </option>
            <option value="Planting and Seeding Machinery">
                Planting and Seeding Machinery
            </option>
            <option value="Harvesting Equipment">
                Harvesting Equipment
            </option>
            <option value="Crop Protection and Fertilizing Machinery">
                Crop Protection and Fertilizing Machinery
            </option>
            <option value="Irrigation Equipment">
                Irrigation Equipment
            </option>
            <option value="Post-Harvest and Processing Machinery">
                Post-Harvest and Processing Machinery
            </option>
        </select>

        
</div>

<div class="equipment-container">
<?php if (count($equipments) > 0): ?>
    <?php foreach ($equipments as $row): ?>
    <div class="equipment-card"
         data-name="<?= htmlspecialchars($row['equipment_name']); ?>"
         data-category="<?= htmlspecialchars($row['category']); ?>"> <!-- make sure your DB has category -->
         
        <?php if (!empty($row['equipment_img'])): ?>
            <img
                src="../uploads/equipments/<?= htmlspecialchars($row['equipment_img']); ?>"
                alt="<?= htmlspecialchars($row['equipment_name']); ?>"
            >
        <?php else: ?>
            <img
                src="../uploads/default.png"
                alt="No image"
            >
        <?php endif; ?>

        <div class="equipment-info">
            <h4><?= htmlspecialchars($row['equipment_name']); ?></h4>
            <p>₱<?= htmlspecialchars($row['rental_price']); ?></p>

            <button class="edit-btn" onclick="openEditModal(<?= $row['user_equipment_id'] ?>)">
                <i class="fa-solid fa-pen-to-square"></i>
            </button>
            <button class="delete-btn" onclick="deleteEquipment(<?= $row['user_equipment_id'] ?>)" 
                title="Delete Equipment">
                <i class="fa-solid fa-trash"></i>
            </button>
            <button class="view-renters-btn"
                    onclick="viewRenters(<?= $row['user_equipment_id'] ?>)"
                    title="View Renter List">
                <i class="fa-solid fa-clipboard-list"></i>
            </button>

        </div>

        <span class="status <?= strtolower(str_replace(' ', '-', $row['status'])); ?>">
            <?= htmlspecialchars($row['status']); ?>
        </span>
    </div>
    <?php endforeach; ?>
<?php else: ?>
    <p style="text-align:center;">No equipment yet.</p>
<?php endif; ?>
</div>


<!-- DELETE CONFIRMATION OVERLAY -->
<div id="deleteConfirmOverlay">
    <div class="overlay-box">
        <p>Are you sure you want to delete this equipment?</p>
        <div class="overlay-buttons">
            <button class="btn-yes" id="confirmDeleteBtn">Yes, Delete</button>
            <button class="btn-no" id="cancelDeleteBtn">Cancel</button>
        </div>
    </div>
</div>


    <!-- Add Equipment Modal -->
    <div id="addEquipmentModal" class="modal-overlay" style="display: none;">
        <div class="modal-content">
            <span class="close-button" onclick="closeAddModal()">&times;</span>
            <p>Add New Equipment</p>
            <form id="addForm" enctype="multipart/form-data">
                <!-- Equipment Table Fields -->
                <label for="equipment_name">Equipment Name:</label>
                <input type="text" id="equipment_name" name="equipment_name" required>

                <label for="category">Category:</label>
                <label for="category">Category:</label>
                <select id="category" name="category" required>
                    <option value="">Select Category</option>
                    <option value="Soil Cultivation / Tillage Equipment">Soil Cultivation / Tillage Equipment</option>
                    <option value="Planting and Seeding Machinery">Planting and Seeding Machinery</option>
                    <option value="Harvesting Equipment">Harvesting Equipment</option>
                    <option value="Crop Protection and Fertilizing Machinery">Crop Protection and Fertilizing Machinery</option>
                    <option value="Irrigation Equipment">Irrigation Equipment</option>
                    <option value="Post-Harvest and Processing Machinery">Post-Harvest and Processing Machinery</option>
                </select>

                <label for="model">Model:</label>
                <input type="text" id="model" name="model">

                <label for="brand">Brand:</label>
                <input type="text" id="brand" name="brand">

                <label for="equipment_img">Upload Equipment Image:</label>
                <input type="file" id="equipment_img" name="equipment_img" accept="image/*">

                <!-- Provider_Equipment Table Fields -->
                <label for="description">Description:</label>
                <textarea id="description" name="description" required></textarea>

                <label for="rentalrate_type">Rental Rate Type:</label>
                <select id="rentalrate_type" name="rentalrate_type" required>
                    <option value="">Select rental rate type</option>
                    <option value="per_hour"> per hour </option>
                    <option value="per_day"> per day </option>
                    <option value="per_hectare"> per hectare </option>
                    
                </select>


                <label for="rental_price">Rental Price:</label>
                <input type="text" id="rental_price" name="rental_price" required>

                <label for="quantity">Quantity:</label>
                <input type="number" id="quantity" name="quantity" min="1" required>

                <label for="status">Status:</label>
                <select id="status" name="status" required>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                    <option value="Under Maintenance">Under Maintenance</option>
                </select>

                <button type="submit" class="submit-btn">Add Equipment</button>
            </form>
        </div>
    </div>


<div id="editModal" class="modal-edit-equipment">
  <div class="modal-content-edit">

    <span class="close-btn-edit" onclick="closeEditModal()">&times;</span>

    <h3 class="modal-title-edit">Edit Equipment</h3>

    <form id="editForm" enctype="multipart/form-data">

      <!-- Hidden IDs -->
      <input type="hidden" id="edit_user_equipment_id">
      <input type="hidden" id="edit_equipment_id">

      <!-- Equipment Name -->
      <label class="modal-label-edit" for="edit_equipment_name">
        Equipment Name:
      </label>
      <input
        type="text"
        id="edit_equipment_name"
        class="modal-input-edit"
        required
      >

      <!-- Category -->
      <label class="modal-label-edit" for="edit_category">
        Category:
    </label>

    <select
        id="edit_category"
        class="modal-select-edit"
        required
    >
        <option value="">Select Category</option>
        <option value="Soil Cultivation / Tillage Equipment">
            Soil Cultivation / Tillage Equipment
        </option>
        <option value="Planting and Seeding Machinery">
            Planting and Seeding Machinery
        </option>
        <option value="Harvesting Equipment">
            Harvesting Equipment
        </option>
        <option value="Crop Protection and Fertilizing Machinery">
            Crop Protection and Fertilizing Machinery
        </option>
        <option value="Irrigation Equipment">
            Irrigation Equipment
        </option>
        <option value="Post-Harvest and Processing Machinery">
            Post-Harvest and Processing Machinery
        </option>
    </select>
    
                
      <!-- Model -->
      <label class="modal-label-edit" for="edit_model">
        Model:
      </label>
      <input
        type="text"
        id="edit_model"
        class="modal-input-edit"
        required
      >

      <!-- Brand -->
      <label class="modal-label-edit" for="edit_brand">
        Brand:
      </label>
      <input
        type="text"
        id="edit_brand"
        class="modal-input-edit"
        required
      >

      <!-- Equipment Image -->
      <label class="modal-label-edit" for="edit_equipment_img">
        Equipment Image:
      </label>

      <div class="edit-image-preview">
        <img
          id="edit_image_preview"
          src=""
          alt="Equipment Image"
          style="display:none; max-width:150px; max-height:150px; object-fit:cover;"
        >
      </div>

      <input
        type="file"
        id="edit_equipment_img"
        class="modal-input-edit"
        accept="image/*"
      >

      <small class="image-note">
        Leave blank to keep the current image.
      </small>

      <!-- Description -->
      <label class="modal-label-edit" for="edit_description">
        Description:
      </label>
      <textarea
        id="edit_description"
        class="modal-input-edit"
        rows="4"
        required
      ></textarea>

      <!-- Rental Rate Type -->
      <label class="modal-label-edit" for="edit_rentalrate_type">
        Rental Rate Type:
      </label>
      <select
        id="edit_rentalrate_type"
        class="modal-select-edit"
        required
      >
        <option value="">Select Rental Rate Type</option>
        <option value="per hour">per hour</option>
        <option value="per day">per day</option>
        <option value="per hectare">per hectare</option>
      </select>

      <!-- Rental Price -->
      <label class="modal-label-edit" for="edit_rental_price">
        Rental Price:
      </label>
      <input
        type="number"
        id="edit_rental_price"
        class="modal-input-edit"
        min="0"
        step="0.01"
        required
      >

      <!-- Quantity -->
      <label class="modal-label-edit" for="edit_quantity">
        Quantity:
      </label>
      <input
        type="number"
        id="edit_quantity"
        class="modal-input-edit"
        min="1"
        required
      >

      <!-- Status -->
      <label class="modal-label-edit" for="edit_status">
        Status:
      </label>
      <select
        id="edit_status"
        class="modal-select-edit"
        required
      >
        <option value="Active">Active</option>
        <option value="Inactive">Inactive</option>
        <option value="Under Maintenance">Under Maintenance</option>
      </select>

      <!-- Save -->
      <button
        type="submit"
        class="modal-btn-edit"
      >
        Save Changes
      </button>

    </form>
  </div>
</div>

<div id="rentersModal" class="modal">
    <div class="modal-content renters-modal-content">

        <div class="modal-header">
            <h2>
                <i class="fa-solid fa-users"></i>
                Renters
            </h2>

            <button class="close-modal" onclick="closeRentersModal()">
                &times;
            </button>
        </div>

        <div id="rentersEquipmentName" class="equipment-renter-title">
            Renters for this equipment
        </div>

        <div id="rentersList" class="renters-list">
            <div class="loading-renters">
                Loading renters...
            </div>
        </div>

    </div>
</div>



<!-- ==========================================
     RENTAL POLICY MODAL
========================================== -->

<div id="rentalPolicyModal" class="rental-policy-modal">

    <div class="rental-policy-container">

        <!-- HEADER -->
        <div class="rental-policy-header">

            <div class="policy-title">

                <i class="fa-solid fa-file-contract"></i>

                <span id="policyModalTitle">
                    Rental Policy
                </span>

            </div>

            <button type="button"
                    class="policy-modal-close"
                    onclick="closeRentalPolicyModal()">

                &times;

            </button>

        </div>


        <!-- PROVIDER -->
        <div class="policy-provider-name">

            <i class="fa-solid fa-user"></i>

            <span>
                Your Rental Policy
            </span>

        </div>


        <!-- VIEW MODE -->
        <div id="policyViewMode"
             class="policy-view-mode">

            <div id="policyText"
                 class="policy-text">
            </div>

        </div>


        <!-- EDIT MODE -->
        <div id="policyEditMode"
             class="policy-edit-mode"
             style="display:none;">

            <label for="editRentalPolicy">
                Rental Policy
            </label>

            <textarea
                id="editRentalPolicy"
                name="rental_policy"
                maxlength="65000"
                placeholder="Enter your rental policy..."
            ></textarea>

            <div class="policy-character-count">
                <span id="policyCharCount">0</span> characters
            </div>

        </div>


        <!-- FOOTER -->
        <div class="rental-policy-footer">

            <!-- VIEW MODE BUTTONS -->

            <div id="viewPolicyButtons">

                <button type="button"
                        class="policy-edit-btn"
                        onclick="editRentalPolicy()">

                    <i class="fa-solid fa-pen"></i>

                    Edit Policy

                </button>

                <button type="button"
                        class="policy-close-btn"
                        onclick="closeRentalPolicyModal()">

                    Close

                </button>

            </div>


            <!-- EDIT MODE BUTTONS -->

            <div id="editPolicyButtons"
                 style="display:none;">

                <button type="button"
                        class="policy-cancel-btn"
                        onclick="cancelEditPolicy()">

                    Cancel

                </button>

                <button type="button"
                        class="policy-save-btn"
                        onclick="saveEditedPolicy()">

                    <i class="fa-solid fa-save"></i>

                    Save

                </button>

            </div>

        </div>

    </div>

</div>



<script>

const cards = document.querySelectorAll('.equipment-card');

const container = document.querySelector('.equipment-container');

// Create "Nothing is found" message if not already created
let noResult = document.querySelector('.no-result-message');
if (!noResult) {
    noResult = document.createElement('p');
    noResult.textContent = "Nothing is found.";
    noResult.classList.add('no-result-message'); // for future reference
    noResult.style.textAlign = "center";
    noResult.style.width = "100%";
    noResult.style.marginTop = "20px";
    noResult.style.fontSize = "14px";
    noResult.style.color = "#555";
    noResult.style.display = "none";
    container.appendChild(noResult);
}

function filterCards() {
    const searchValue = document.querySelector('.search-box input').value.toLowerCase();
    const filterValue = document.querySelector('.filter-dropdown').value;

    let anyVisible = false;

    cards.forEach(card => {
        const name = card.dataset.name.toLowerCase();
        const category = card.dataset.category || '';

        const matchesSearch = name.includes(searchValue);
        const matchesFilter = !filterValue || category === filterValue;

        if (matchesSearch && matchesFilter) {
            card.style.display = 'flex';
            anyVisible = true;
        } else {
            card.style.display = 'none';
        }
    });

    noResult.style.display = anyVisible ? 'none' : 'block';
}

document.querySelector('.search-box input').addEventListener('input', filterCards);
document.querySelector('.filter-dropdown').addEventListener('change', filterCards);

function openAddModal() {
    const modal = document.getElementById('addEquipmentModal');
    modal.style.display = 'flex'; // NOT 'block'
}

function closeAddModal() {
    document.getElementById('addEquipmentModal').style.display = 'none';
}

document.getElementById('addForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const form = document.getElementById('addForm');
    const formData = new FormData(form);

    fetch('../php/provider/add_equipmentv2.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(res => {
        if (res.status === 'success') {
            closeAddModal();
            showSuccess(res.message); // ✅ SAME OVERLAY

            setTimeout(() => {
                location.reload();
            }, 1500);

        } else {
            alert(res.message);
        }
    })
    .catch(err => console.error(err));
});


function openEditModal(equipmentId) {

    fetch(`../php/provider/fetch_equipment.php?id=${equipmentId}`)
        .then(res => res.json())
        .then(res => {

            if (res.status === 'success') {

                const equipment = res.data;

                /* =====================================================
                   HIDDEN IDS
                ===================================================== */

                document.getElementById('edit_user_equipment_id').value =
                    equipment.user_equipment_id ?? '';

                document.getElementById('edit_equipment_id').value =
                    equipment.equipment_id ?? '';


                /* =====================================================
                   EQUIPMENT INFORMATION
                ===================================================== */

                document.getElementById('edit_equipment_name').value =
                    equipment.equipment_name ?? '';

                document.getElementById('edit_category').value =
                    equipment.category ?? '';

                document.getElementById('edit_model').value =
                    equipment.model ?? '';

                document.getElementById('edit_brand').value =
                    equipment.brand ?? '';


                /* =====================================================
                   EQUIPMENT IMAGE
                ===================================================== */

                const imagePreview =
                    document.getElementById('edit_image_preview');

                if (equipment.equipment_img) {

                    /*
                     * Your database stores only the filename.
                     * Change this path if your equipment images
                     * are located somewhere else.
                     */
                    imagePreview.src =
                        `../uploads/equipments/${equipment.equipment_img}`;

                    imagePreview.style.display = 'block';

                } else {

                    imagePreview.src = '';
                    imagePreview.style.display = 'none';
                }


                /* =====================================================
                   USER EQUIPMENT INFORMATION
                ===================================================== */

                document.getElementById('edit_description').value =
                    equipment.description ?? '';

                document.getElementById('edit_rentalrate_type').value =
                    equipment.rentalrate_type ?? '';

                document.getElementById('edit_rental_price').value =
                    equipment.rental_price ?? '';

                document.getElementById('edit_quantity').value =
                    equipment.quantity ?? '';

                document.getElementById('edit_status').value =
                    equipment.status ?? '';


                /* =====================================================
                   CLEAR NEW IMAGE SELECTION
                ===================================================== */

                document.getElementById('edit_equipment_img').value = '';


                /* =====================================================
                   SHOW MODAL
                ===================================================== */

                document.querySelector(
                    '.modal-edit-equipment'
                ).style.display = 'flex';


            } else {

                alert(
                    res.message ||
                    'Unable to load equipment.'
                );
            }
        })

        .catch(err => {

            console.error(
                'Fetch equipment error:',
                err
            );

            alert(
                'Unable to load equipment.'
            );
        });
}


function closeEditModal() {
    document.querySelector('.modal-edit-equipment').style.display = 'none';
}

document.getElementById('editForm').addEventListener('submit', function(e) {

    e.preventDefault();

    const formData = new FormData();

    formData.append(
        'user_equipment_id',
        document.getElementById('edit_user_equipment_id').value
    );

    formData.append(
        'equipment_id',
        document.getElementById('edit_equipment_id').value
    );

    formData.append(
        'equipment_name',
        document.getElementById('edit_equipment_name').value
    );

    formData.append(
        'category',
        document.getElementById('edit_category').value
    );

    formData.append(
        'model',
        document.getElementById('edit_model').value
    );

    formData.append(
        'brand',
        document.getElementById('edit_brand').value
    );

    formData.append(
        'description',
        document.getElementById('edit_description').value
    );

    formData.append(
        'rentalrate_type',
        document.getElementById('edit_rentalrate_type').value
    );

    formData.append(
        'rental_price',
        document.getElementById('edit_rental_price').value
    );

    formData.append(
        'quantity',
        document.getElementById('edit_quantity').value
    );

    formData.append(
        'status',
        document.getElementById('edit_status').value
    );

    const imageFile =
        document.getElementById('edit_equipment_img').files[0];

    if (imageFile) {
        formData.append('equipment_img', imageFile);
    }


    // Show loading SweetAlert
    Swal.fire({
        title: 'Updating Equipment...',
        text: 'Please wait.',
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });


    fetch('../php/provider/save_changes.php', {
        method: 'POST',
        body: formData
    })

    .then(response => response.json())

    .then(res => {

        if (res.status === 'success') {

            // Close edit modal
            closeEditModal();


            Swal.fire({
                icon: 'success',
                title: 'Updated Successfully!',
                text: res.message || 'Equipment updated successfully.',
                confirmButtonText: 'OK',
                confirmButtonColor: '#256428'
            }).then(() => {

                // Reload after clicking OK
                location.reload();

            });

        } else {

            Swal.fire({
                icon: 'error',
                title: 'Update Failed',
                text: res.message || 'Unable to update equipment.',
                confirmButtonText: 'OK',
                confirmButtonColor: '#d33'
            });

        }

    })

    .catch(error => {

        console.error('Update equipment error:', error);

        Swal.fire({
            icon: 'error',
            title: 'Something Went Wrong',
            text: 'Unable to update the equipment. Please try again.',
            confirmButtonText: 'OK',
            confirmButtonColor: '#d33'
        });

    });

});

function showSuccess(message) {
    document.getElementById("successMessage").textContent = message;
    document.getElementById("successOverlay").style.display = "flex";
}

function closeSuccess() {
    document.getElementById("successOverlay").style.display = "none";
}


let equipmentToDelete = null;

function deleteEquipment(id) {
    equipmentToDelete = id;
    document.getElementById('deleteConfirmOverlay').style.display = 'flex';
}

document.getElementById('cancelDeleteBtn').addEventListener('click', () => {
    equipmentToDelete = null;
    document.getElementById('deleteConfirmOverlay').style.display = 'none';
});

document.getElementById('confirmDeleteBtn').addEventListener('click', () => {
    if (!equipmentToDelete) return;

    const formData = new FormData();
    formData.append('user_equipment_id',equipmentToDelete);

    fetch('../php/provider/delete_equipment.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(res => {
        document.getElementById('deleteConfirmOverlay').style.display = 'none';
        showSuccess(res.message || "Deleted successfully");
        location.reload();
    })
    .catch(err => console.error(err));
});



let providerRentalPolicy = <?= json_encode($rentalPolicy ?? '') ?>;


/* ==========================================
   OPEN VIEW MODAL
========================================== */

function openViewPolicyModal() {

    const modal = document.getElementById("rentalPolicyModal");

    const policyText = document.getElementById("policyText");

    policyText.textContent =
        providerRentalPolicy || "No rental policy has been added yet.";

    // Show VIEW mode
    document.getElementById("policyViewMode").style.display = "block";
    document.getElementById("policyEditMode").style.display = "none";

    document.getElementById("viewPolicyButtons").style.display = "flex";
    document.getElementById("editPolicyButtons").style.display = "none";

    document.getElementById("policyModalTitle").textContent =
        "Rental Policy";

    modal.style.display = "flex";

    document.body.style.overflow = "hidden";
}


/* ==========================================
   OPEN ADD MODAL
========================================== */

function openAddPolicyModal() {

    const modal = document.getElementById("rentalPolicyModal");

    const textarea = document.getElementById("editRentalPolicy");

    textarea.value = "";

    updatePolicyCharacterCount();

    // Show EDIT mode
    document.getElementById("policyViewMode").style.display = "none";
    document.getElementById("policyEditMode").style.display = "block";

    document.getElementById("viewPolicyButtons").style.display = "none";
    document.getElementById("editPolicyButtons").style.display = "flex";

    document.getElementById("policyModalTitle").textContent =
        "Add Rental Policy";

    modal.style.display = "flex";

    document.body.style.overflow = "hidden";
}


/* ==========================================
   EDIT EXISTING POLICY
========================================== */

function editRentalPolicy() {

    const textarea =
        document.getElementById("editRentalPolicy");

    textarea.value = providerRentalPolicy;

    updatePolicyCharacterCount();

    document.getElementById("policyViewMode").style.display = "none";

    document.getElementById("policyEditMode").style.display = "block";

    document.getElementById("viewPolicyButtons").style.display = "none";

    document.getElementById("editPolicyButtons").style.display = "flex";

    document.getElementById("policyModalTitle").textContent =
        "Edit Rental Policy";
}


/* ==========================================
   CANCEL EDIT
========================================== */

function cancelEditPolicy() {

    document.getElementById("policyViewMode").style.display = "block";

    document.getElementById("policyEditMode").style.display = "none";

    document.getElementById("viewPolicyButtons").style.display = "flex";

    document.getElementById("editPolicyButtons").style.display = "none";

    document.getElementById("policyModalTitle").textContent =
        "Rental Policy";
}


/* ==========================================
   SAVE POLICY
========================================== */

function saveEditedPolicy() {

    const policy = document
        .getElementById("editRentalPolicy")
        .value
        .trim();

    if (policy === "") {

        Swal.fire({
            icon: "warning",
            title: "Policy Required",
            text: "Please enter your rental policy.",
            confirmButtonColor: "#2e7d32"
        });

        return;
    }

    fetch("../php/provider/save_rental_policy.php", {

        method: "POST",

        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },

        body: new URLSearchParams({
            rental_policy: policy
        })

    })

    .then(response => {

        console.log("HTTP Status:", response.status);

        return response.text();

    })

    .then(text => {

        console.log("Server Response:", text);

        let data;

        try {

            data = JSON.parse(text);

        } catch (error) {

            console.error("Invalid JSON:", text);

            Swal.fire({
                icon: "error",
                title: "Server Error",
                text: "The server did not return a valid response.",
                confirmButtonColor: "#d33"
            });

            return;
        }


        if (data.success) {

            // Close rental policy modal first
            closeRentalPolicyModal();

            Swal.fire({
                icon: "success",
                title: "Policy Saved!",
                text: data.message || "Your rental policy has been successfully saved.",
                confirmButtonText: "OK",
                confirmButtonColor: "#2e7d32"
            }).then(() => {

                // Refresh page after OK
                window.location.reload();

            });

        } else {

            closeRentalPolicyModal();

            Swal.fire({
                icon: "error",
                title: "Save Failed",
                text: data.message || "Unable to save your rental policy.",
                confirmButtonText: "OK",
                confirmButtonColor: "#d33"
            });

        }

    })

    .catch(error => {

        console.error("Fetch Error:", error);

        Swal.fire({
            icon: "error",
            title: "Something Went Wrong",
            text: "Unable to connect to the server.",
            confirmButtonColor: "#d33"
        });

    });
}


/* ==========================================
   CHARACTER COUNT
========================================== */

function updatePolicyCharacterCount() {

    const textarea =
        document.getElementById("editRentalPolicy");

    const counter =
        document.getElementById("policyCharCount");

    counter.textContent =
        textarea.value.length;
}


document.getElementById("editRentalPolicy")
.addEventListener("input", updatePolicyCharacterCount);


/* ==========================================
   CLOSE MODAL
========================================== */

function closeRentalPolicyModal() {

    document.getElementById("rentalPolicyModal").style.display =
        "none";

    document.body.style.overflow = "";
}


/* ==========================================
   CLICK OUTSIDE
========================================== */

document.getElementById("rentalPolicyModal")
.addEventListener("click", function(event) {

    if (event.target === this) {

        closeRentalPolicyModal();

    }

});


/* ==========================================
   ESC KEY
========================================== */

document.addEventListener("keydown", function(event) {

    if (event.key === "Escape") {

        closeRentalPolicyModal();

    }

});


function viewRenters(userEquipmentId) {

    const modal = document.getElementById('rentersModal');
    const rentersList = document.getElementById('rentersList');

    modal.style.display = 'flex';

    rentersList.innerHTML = `
        <div class="loading-renters">
            <i class="fa-solid fa-spinner fa-spin"></i>
            Loading renters...
        </div>
    `;

    fetch('../php/provider/get_equipment_renters.php?user_equipment_id=' + userEquipmentId)
        .then(response => response.json())
        .then(data => {

            if (!data.success) {
                rentersList.innerHTML = `
                    <div class="no-renters">
                        ${data.message || 'Unable to load renters.'}
                    </div>
                `;
                return;
            }

            if (!data.renters || data.renters.length === 0) {
                rentersList.innerHTML = `
                    <div class="no-renters">
                        <i class="fa-solid fa-users"></i>
                        <p>No renters yet.</p>
                    </div>
                `;
                return;
            }

            document.getElementById('rentersEquipmentName').textContent =
                data.equipment_name || 'Renters for this equipment';

            rentersList.innerHTML = data.renters.map(renter => `
                <div class="renter-item">

                    <div class="renter-info">
                        <div class="renter-name">
                            ${escapeHtml(renter.renter_name)}
                        </div>

                        <div class="renter-email">
                            ${escapeHtml(renter.email)}
                        </div>
                    </div>

                    <div class="renter-rental-info">

                        <div>
                            <strong>Rental Date:</strong>
                            ${escapeHtml(renter.start_date)}
                            -
                            ${escapeHtml(renter.end_date)}
                        </div>

                        <div>
                            <strong>Quantity:</strong>
                            ${escapeHtml(renter.quantity)}
                        </div>

                        <div>
                            <strong>Status:</strong>
                            <span class="renter-status ${String(renter.status).toLowerCase()}">
                                ${escapeHtml(renter.status)}
                            </span>
                        </div>

                    </div>

                </div>
            `).join('');
        })
        .catch(error => {

            console.error(error);

            rentersList.innerHTML = `
                <div class="no-renters">
                    Something went wrong while loading renters.
                </div>
            `;
        });
}


function closeRentersModal() {
    document.getElementById('rentersModal').style.display = 'none';
}


window.addEventListener('click', function(event) {

    const modal = document.getElementById('rentersModal');

    if (event.target === modal) {
        closeRentersModal();
    }

});


function escapeHtml(value) {

    if (value === null || value === undefined) {
        return '';
    }

    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

</script>
</body>
</html>



