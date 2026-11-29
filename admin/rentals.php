<?php
// Require backend functions
require_once '../php/admin/rentals.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">

<link rel="stylesheet" href="../styles/fontawesome/css/all.min.css">

<title>AniHub - Admin - Rentals List</title>
<style>
/* Reset & Base */
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', sans-serif; }
body { display:flex; min-height:100vh; background: #b7f2b7; }

/* Sidebar */
.sidebar {
    width:220px;
    background: #ccffcc;
    color:#fff;
    display:flex;
    flex-direction:column;
    padding-top:20px;
}
.sidebar .logo {
    text-align:center;
    margin-bottom:20px;
}
.sidebar .logo img {
    height:120px;
}
.sidebar nav a {
    display:flex;
    align-items:center;
    padding:12px 20px;
    color:#2e7d32;
    text-decoration:none;
    margin-bottom:5px;
    border-radius:6px;
    transition: background 0.3s;
}
.sidebar nav a.active, .sidebar nav a:hover { background:#256628; margin: 10px; color: #fff}
.sidebar nav a i { margin-right:10px; }

/* MAIN CONTENT FIX */
.main {
    flex:1;
    padding:40px 40px;
}

.card {
    width: 100%;
    max-width: 1400px; /* increase width */
    margin: 0 auto; /* center it */
    border: 1px solid #1b5e20;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.1);
}

/* TITLE */
.header {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-top: 40px;
    margin-bottom:40px;
    font-size:10px;
    color:#2e7d32;
}

/* TOGGLE BUTTONS */
.toggle-buttons {
    margin-bottom: 15px;
}

.toggle-buttons button {
    padding: 8px 18px;
    border: none;
    border-radius: 20px;
    background: #e0e0e0;
    margin-right: 8px;
    cursor: pointer;
    transition: 0.3s;
}

.toggle-buttons button.active {
    background: #2e7d32;
    color: white;
}

/* TOP BAR CONTAINER */
.top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

/* SEARCH BOX */
.search-box {
    display: flex;
    align-items: center;
    background: white;
    padding: 8px 12px;
    border-radius: 25px;
    border: 1px solid #c8e6c9;
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    width: 320px;
}

.search-box i {
    color: #2e7d32;
    margin-right: 8px;
}

.search-box input {
    border: none;
    outline: none;
    width: 100%;
    font-size: 14px;
}

/* FILTER FORM */
.filter-form {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

/* INPUTS & SELECT */
.filter-form select,
.filter-form input[type="date"] {
    padding: 8px 10px;
    border-radius: 10px;
    border: 1px solid #c8e6c9;
    background: white;
    outline: none;
    font-size: 13px;
    transition: 0.2s;
}

.filter-form select:focus,
.filter-form input:focus {
    border-color: #2e7d32;
    box-shadow: 0 0 5px rgba(46,125,50,0.3);
}

/* APPLY BUTTON */
.btn-filter {
    background: #2e7d32;
    color: white;
    border: none;
    padding: 8px 14px;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 500;
    transition: 0.3s;
}

.btn-filter:hover {
    background: #1b5e20;
}

/* RESET BUTTON */
.btn-reset {
    background: #f44336;
    color: white;
    padding: 8px 14px;
    border-radius: 10px;
    text-decoration: none;
    font-size: 13px;
    transition: 0.3s;
}

.btn-reset:hover {
    background: #c62828;
}

table {
    border-collapse: collapse;
    border-radius: 10px;
    overflow: hidden;
    width: 100%;
    min-width: 1100px;
    background: #abe8b3;
}

thead {
    background: #2e7d32;
    color: white;
}

th, td {
    padding: 12px;
    text-align: center;
}

tbody tr {
    border-bottom: 1px solid #eee;
    transition: 0.2s;
}

tbody tr:hover {
    background: #8df0a9;
    width: 100%;
}

.status {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    display: inline-block;
    text-align: center;
}

/* APPROVED */
.status-approved {
    background: #c1ecc5;
    color: #28A745;
    border: 1px solid #28A745;
}

/* PENDING */
.status-pending {
    background: #fdf5db;
    color: #FFC107;
    border: 1px solid #FFC107;
}

/* CANCELLED */
.status-cancelled {
    background: #f8d5db;
    color: #DC3545;
    border: 1px solid #DC3545;
}

.status-declined {
    background: #f6d1ca;
    color: #FD7E14;
    border: 1px solid #FD7E14;
}

/* ONGOING */
.status-ongoing {
    background: #b6d9f1;
    color: #1565c0;
    border: 1px solid #1565c0;
}

.status-active {
    color: #2e7d32;
    font-weight: 600;
}

/* BUTTON */
.btn-view {
    background: #2e7d32;
    color: white;
    border: none;
    padding: 6px 12px;
    border-radius: 6px;
    cursor: pointer;
}

.btn-view:hover {
    background: #1b5e20;
}

/* HIDDEN TABLE */
.hidden {
    display: none;
}

.logout-btn {
    display: flex;
    align-items: center;
    padding: 12px 20px;
    background: #e53935 !important;
    color: #fff !important;
    text-decoration: none;
    margin: 5px 10px;
    border-radius: 6px;
    transition: 0.3s ease;
}

.logout-btn i {
    margin-right: 10px;
}

.logout-btn:hover {
    background: #c62828 !important;
    color: #fff !important;
}
</style>
</head>

<body>


<!-- Sidebar -->
<div class="sidebar">

    <div class="logo">
        <img src="../uploads/logo-wobg.png" alt="AniHub Logo">
    </div>

    <nav>
        <a href="admin_dashboard.php" class="active">
            <i class="fa-solid fa-gauge-high"></i>
            Dashboard
        </a>

        <a href="userlist.php">
            <i class="fa-solid fa-user"></i>
            Manage Users
        </a>

        <a href="equipmentlist.php">
            <i class="fa-solid fa-tractor"></i>
            Equipment
        </a>

        <a href="rentals.php">
            <i class="fa-solid fa-calendar-check"></i>
            Rentals
        </a>

        <a href="reports.php">
            <i class="fa-solid fa-chart-line"></i>
            Reports
        </a>

        <!-- LOGOUT DIRECTLY BELOW REPORTS -->
        <a href="../php/admin/logout.php" class="logout-btn">
            <i class="fa-solid fa-right-from-bracket"></i>
            Logout
        </a>
    </nav>

</div>

    <div class="main">
    <div class="card">
        <div class="header">
            <h1>Rental Records</h1>
        </div>

        <!-- TOGGLE BUTTONS -->
        <div class="toggle-buttons">
            <button id="reservationBtn" class="active">
                All Rentals (<?= count($rentalRecords) ?>)
            </button>
        </div>

        <!-- TOP BAR -->
        <div class="top-bar">

            <!-- LEFT: SEARCH -->
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="searchInput" name="search"
                    placeholder="Search renter, equipment, provider..."
                    value="<?= $_GET['search'] ?? '' ?>">
            </div>

            <!-- RIGHT: FILTERS -->
            <form method="GET" class="filter-form">

                <select name="status" id="statusFilter">
                    <option value="">All Status</option>
                    <option value="pending" <?= ($_GET['status'] ?? '') == 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="approved" <?= ($_GET['status'] ?? '') == 'approved' ? 'selected' : '' ?>>Approved</option>
                    <option value="cancelled" <?= ($_GET['status'] ?? '') == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>

                <input type="date" name="start_date" value="<?= $_GET['start_date'] ?? '' ?>">
                <input type="date" name="end_date" value="<?= $_GET['end_date'] ?? '' ?>">

                <button type="submit" class="btn-filter">
                    <i class="fa-solid fa-filter"></i> Apply
                </button>

                <a href="rentals.php" class="btn-reset">
                    <i class="fa-solid fa-rotate-left"></i> Reset
                </a>

            </form>

        </div>

        <!-- RENTERS TABLE -->
        <table id="rentersTable">
            <thead>
                <tr>
                    <th>Renter</th>
                    <th>Equipment</th>
                    <th>Provider</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Quantity</th>
                    <th>Rental Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($rentalRecords)) : ?>
                <?php foreach ($rentalRecords as $row) : ?>
                    <tr>
                        <td><?= $row['renter_name']; ?></td>
                        <td><?= $row['equipment_name']; ?></td>
                        <td><?= $row['provider_name']; ?></td>
                        <td><?= $row['start_date']; ?></td>
                        <td><?= $row['end_date']; ?></td>
                        <td><?= $row['quantity']; ?></td>
                        <td>
                        <?php
                        $status = strtolower(trim($row['status']));

                        $class = "status-ongoing";

                        if ($status == 'approved') $class = "status-approved";
                        elseif ($status == 'pending') $class = "status-pending";
                        elseif ($status == 'cancelled') $class = "status-cancelled";
                        elseif ($status == 'declined') $class = "status-declined";

                        echo "<span class='status $class'>" . ucfirst($status) . "</span>";
                        ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr>
                    <td colspan="7" style="text-align:center;">No rental records found</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.getElementById("searchInput").addEventListener("keyup", function () {
    const filter = this.value.toLowerCase();
    const rows = document.querySelectorAll("#rentersTable tbody tr");

    rows.forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(filter) ? "" : "none";
    });
});
</script>

</body>
</html>