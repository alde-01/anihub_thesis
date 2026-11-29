<?php
session_start();


// Require backend functions
require_once '../../php/provider/pdashboard.php';

// 🚨 Require login
if (!isset($_SESSION['provider_id'])) {
    header("Location: ../login.php");
    exit;
}
$providerId = $_SESSION['provider_id'];
$providerName = $_SESSION['provider_name'] ?? getProviderName($providerId);
$providerType = $_SESSION['provider_type'] ?? null;

// Get stats and transactions
$stats = getProviderStats($providerId);
$transactions = getRecentTransactions($providerId);

$allStmt = $pdo->prepare("
    SELECT renter.name, renter.address, r.status, e.equipment_name
    FROM reservation r
    JOIN renter ON r.renter_id = renter.renter_id
    JOIN provider_equipment pe ON r.provider_equipment_id = pe.provider_equipment_id
    JOIN equipment e ON pe.equipment_id = e.equipment_id
    WHERE pe.provider_id = ?
    ORDER BY r.reservation_id DESC
");

$allStmt->execute([$providerId]);
$all_transactions = $allStmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT provider_type FROM provider WHERE provider_id = ?");
$stmt->execute([$providerId]);

$providerData = $stmt->fetch(PDO::FETCH_ASSOC);

$_SESSION['provider_type'] = $providerData['provider_type'] ?? null;
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Provider | Dashboard</title>

    <!-- ICONS -->
    <link rel="stylesheet" href="../../styles/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="../../styles/css/pdashboard.css">

</head>

<body>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="success-overlay">
            <div class="success-box">
                <i class="fa-solid fa-circle-check"></i>
                <h3>Success!</h3>
                <p><?= $_SESSION['success_message']; ?></p>
                <button onclick="closeSuccess()">OK</button>
            </div>
        </div>

        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>

    <!-- TOPBAR -->
    <div class="topbar">
        <div class="logo">
            <img src="../../uploads/logo.png">
            <span>Provider Dashboard</span>
        </div>

        <div class="nav-links">
            <a href="pdashboard.php" class="active">
                <i class="fa fa-home"></i> Home
            </a>

            <?php
            $providerType = strtolower(trim($_SESSION['provider_type'] ?? ''));
            ?>

            <?php if ($providerType === 'association owner'): ?>
                <a href="members.php">
                    <i class="fa fa-users"></i> Members
                </a>
            <?php endif; ?>

            <a href="equipment.php">
                <i class="fa fa-tools"></i> Equipment
            </a>

            <a href="notifications.php">
                <i class="fa fa-bell"></i> Notifications
            </a>

            <a href="account.php">
                <i class="fa fa-user"></i> Account
            </a>

            <a href="../../php/logout.php" class="logout-btn">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>

        </div>
    </div>

    <!-- HEADER -->
    <div class="header">
        <div class="header-left">
            <i class="fa-solid fa-user"></i>
            <span>Welcome <?= htmlspecialchars($providerName) ?>!</span>
        </div>
    </div>

    <!-- HOME -->
    <div class="container tab" id="homeTab">

        <!-- STATS -->
        <div class="stats">
            <div class="card">
                <i class="fa-solid fa-list icon-green"></i>
                <div class="card-text">
                    <h4>Total Rentals</h4>
                    <strong><?= $stats['totalRentals'] ?></strong>
                </div>
            </div>

            <div class="card">
                <i class="fa-solid fa-tractor icon-blue"></i>
                <div class="card-text">
                    <h4>Currently Rented</h4>
                    <strong><?= $stats['currentRented'] ?></strong>
                </div>
            </div>

            <div class="card">
                <i class="fa-solid fa-clock icon-orange"></i>
                <div class="card-text">
                    <h4>Pending Requests</h4>
                    <strong><?= $stats['pendingRequests'] ?></strong>
                </div>
            </div>

            <div class="card">
                <i class="fa-solid fa-peso-sign icon-purple"></i>
                <div class="card-text">
                    <h4>Total Earnings</h4>
                    <strong>₱<?= number_format($stats['totalEarnings'], 2) ?></strong>
                </div>
            </div>
        </div>

        <!-- ACTIONS -->
        <div class="actions">
            <!-- Add Equipment Button -->
            <button class="add-equipment-btn" onclick="openAddModal()"><i class="fa-solid fa-square-plus"></i> Add
                Equipment</button>

            <!-- Add Equipment Modal -->
            <div id="addEquipmentModal" class="modal-overlay" style="display: none;">
                <div class="modal-content">
                    <span class="close-button" onclick="closeAddModal()">&times;</span>
                    <p>Add New Equipment</p>
                    <form method="POST" action="../../php/provider/add_equipmentv1.php" enctype="multipart/form-data">
                        <!-- Equipment Table Fields -->
                        <label for="equipment_name">Equipment Name:</label>
                        <input type="text" id="equipment_name" name="equipment_name" required>

                        <label for="category">Category:</label>
                        <select id="category" name="category" required>
                            <option value="">Select Category</option>
                            <option value="soil_cultivation"> Soil Cultivation / Tillage Equipment</option>
                            <option value="planting_seeding"> Planting and Seeding Machinery</option>
                            <option value="harvesting"> Harvesting Equipment</option>
                            <option value="crop_protection"> Crop Protection and Fertilizing Machinery</option>
                            <option value="irrigation"> Irrigation Equipment</option>
                            <option value="post_harvest"> Post-Harvest and Processing Machinery</option>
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

                        <label for="rentalprice_type">Type of Rental Price:</label>
                        <select id="rentalprice_type" name="rentalprice_type" required>
                            <option value="Money">Money</option>
                            <option value="Sack">Sack</option>
                            <option value="Both">Both</option>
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

            <button><i class="fa fa-chart-line"></i> Reports</button>
            <button><i class="fa fa-map-location-dot"></i> Track</button>
        </div>

        <!-- TRANSACTIONS -->
        <div class="transactions">
            <div class="transactions-header">
                <h3>
                    <i class="fa fa-clock-rotate-left"></i> Recent Transactions
                </h3>

                <button class="all-transactions-btn" onclick="openReservationModal()">
                    <i class="fa-solid fa-list"> </i> View All
                </button>
            </div>      

            <div class="reservation-list">
                <table class="reservation-table">
                    <thead>
                        <tr>
                            <th>Renter</th>
                            <th>Address</th>
                            <th>Type</th>
                            <th>Association</th>
                            <th>Equipment</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <!-- This tbody will be filled by JS -->
                    <tbody class="recent-transactions-body">
                        <!-- JS inserts rows here -->
                    </tbody>
                </table>
            </div>       
        </div>
    </div>

    <div id="reservationModal" class="modal-overlay-reservation">
    <div class="modal-content-reservations">
        <span class="close-btn" onclick="closeReservationModal()">&times;</span>
        <h3>
            <i class="fa fa-list"></i>
            All Transactions
            (<span id="totalCount">0</span>)
            <span style="color:green;"> Approved 
                (<span id="approvedCount" style="color:green;">0</span>)
            </span>
            <span style="color:red;">Cancelled 
                (<span id="cancelledCount" style="color:red;">0</span>)
            </span>
        </h3>
        <div class="reservation-list">
            <table class="reservation-table">
                <thead>
                    <tr>
                        <th>Renter</th>
                        <th>Address</th>
                        <th>Type</th>
                        <th>Association</th>
                        <th>Equipment</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="allReservationTableBody">
                    <!-- JS will populate all reservations -->
                </tbody>
            </table>
        </div>  
    </div>
</div>
    <script>
        
        function showTab(tabId, el) {
            document.querySelectorAll('.tab').forEach(tab => tab.style.display = 'none');
            document.getElementById(tabId).style.display = 'block';

            document.querySelectorAll('.navbar button').forEach(btn => btn.classList.remove('active'));
            el.classList.add('active');
        }

        function openAddModal() {
            const modal = document.getElementById('addEquipmentModal');
            modal.style.display = 'flex'; // NOT 'block'
        }

        function closeAddModal() {
            document.getElementById('addEquipmentModal').style.display = 'none';
        }

        setTimeout(() => {
            const modal = document.querySelector('.success-overlay');
            if (modal) modal.style.display = 'none';
        }, 2000);

        function openReservationModal() {
            document.getElementById('reservationModal').style.display = 'flex';
            loadReservations(); // load table content
        }

        function closeReservationModal() {
            document.getElementById('reservationModal').style.display = 'none';
        }

        function loadRecentTransactions() {
            fetch('../../php/provider/reservations.php')
                .then(res => res.json())
                .then(res => {
                    const tbody = document.querySelector('.transactions .reservation-table tbody');
                    tbody.innerHTML = '';

                    if (res.status !== 'success' || !res.data.length) {
                        tbody.innerHTML = `<tr><td colspan="9" style="text-align:center;">No transactions found.</td></tr>`;
                        return;
                    }

                    // Only take top 3
                    const recent = res.data.slice(0, 3);

                    recent.forEach(r => {
                        const status = r.status.toLowerCase();
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td>${r.renter_name}</td>
                            <td>${r.renter_address}</td>
                            <td>${r.renter_type ?? 'N/A'}</td>
                            <td>${r.association_name ?? 'N/A'}</td>
                            <td>${r.equipment_name}</td>
                            <td>${r.start_date ?? 'N/A'}</td>
                            <td>${r.end_date ?? 'N/A'}</td>
                            <td><span class="status-${status}">${status}</span></td>
                            <td>
                                ${status === 'pending' ? `
                                <button class="btn-accept" onclick="updateReservation(${r.reservation_id}, 'approved')">
                                    <i class="fa-solid fa-check"></i>
                                </button>
                                <button class="btn-decline" onclick="updateReservation(${r.reservation_id}, 'cancelled')">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>` : '-'}
                            </td>
                        `;
                        tbody.appendChild(row);
                    });
                })
                .catch(err => console.error(err));
        }

        // Call on page load
        loadRecentTransactions();
        

        function loadReservations() {
            fetch('../../php/provider/reservations.php')
                .then(res => res.json())
                .then(res => {
                    const tbody = document.getElementById('allReservationTableBody');
                    tbody.innerHTML = '';

                    if (res.status !== 'success') {
                        tbody.innerHTML = `<tr><td colspan="9" style="text-align:center;">Failed to load requests.</td></tr>`;
                        return;
                    }

                    if (res.data.length === 0) {
                        tbody.innerHTML = `<tr><td colspan="9" style="text-align:center;">No requests found.</td></tr>`;

                        document.getElementById('totalCount').textContent = 0;
                        document.getElementById('approvedCount').textContent = 0;
                        document.getElementById('cancelledCount').textContent = 0;
                        return;
                    }

                    // COUNT VARIABLES
                    let total = res.data.length;
                    let approved = 0;
                    let cancelled = 0;

                    res.data.forEach(r => {
                        const row = document.createElement('tr');
                        const status = (r.status || '').toLowerCase();

                        // Count statuses
                        if (status === 'approved') approved++;
                        if (status === 'cancelled') cancelled++;

                        row.innerHTML = `
                            <td>${r.renter_name}</td>
                            <td>${r.renter_address}</td>
                            <td>${r.renter_type || 'N/A'}</td>
                            <td>${r.association_name || 'N/A'}</td>
                            <td>${r.equipment_name}</td>
                            <td>${r.start_date}</td>
                            <td>${r.end_date}</td>
                            <td><span class="status-${status}">${status}</span></td>
                            <td>
                                ${status === 'pending' ? `
                                    <button class="btn-accept" onclick="updateReservation(${r.reservation_id}, 'approved')">
                                        <i class="fa-solid fa-check"></i>
                                    </button>
                                    <button class="btn-decline" onclick="updateReservation(${r.reservation_id}, 'cancelled')">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                ` : '-'}
                            </td>
                        `;
                        tbody.appendChild(row);
                    });

                    // UPDATE COUNTS
                    document.getElementById('totalCount').textContent = total;
                    document.getElementById('approvedCount').textContent = approved;
                    document.getElementById('cancelledCount').textContent = cancelled;
                })
                .catch(err => {
                    console.error(err);
                    document.getElementById('allReservationTableBody').innerHTML =
                        `<tr><td colspan="9" style="text-align:center;">Error loading data.</td></tr>`;
                });
        }


    
    </script>



</body>

</html>