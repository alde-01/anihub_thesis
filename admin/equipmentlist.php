<?php
// Require backend functions
require_once '../php/admin/equipmentlist.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">

<link rel="stylesheet" href="../styles/fontawesome/css/all.min.css">

<title>AniHub - Admin - Equipment List</title>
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

/* EQUIPMENT CONTROLS */
.equipment-controls {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.equipment-controls input {
    flex: 1;
    padding: 10px 18px;
    border-radius: 25px;
    border: 1px solid #ccc;
    outline: none;
    transition: all 0.3s ease;
    font-size: 14px;
    background: #fff;
}

.equipment-controls input:focus {
    border-color: #2e7d32;
    box-shadow: 0 0 8px rgba(46,125,50,0.4);
    background: #f9fff9;
}

.equipment-controls select {
    padding: 10px;
    border-radius: 20px;
    border: 1px solid #ccc;
    cursor: pointer;
}

.equipment-controls button {
    padding: 10px 18px;
    border: none;
    border-radius: 20px;
    background: #2e7d32;
    color: white;
    cursor: pointer;
    transition: 0.3s;
}

.equipment-controls button:hover {
    background: #1b5e20;
}



/* TOP BAR */
.top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

/* SEARCH */
.search-box input {
    padding: 7px 12px;
    border-radius: 20px;
    border: 1px solid #ccc;
    outline: none;
}

/* TABLE DESIGN */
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
    text-align: left;
}

tbody tr {
    border-bottom: 1px solid #eee;
    transition: 0.2s;
}

tbody tr:hover {
    background: #8df0a9;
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
            <h1>List of Equipments</h1>
        </div>

        <form method="GET" id="filterForm" class="equipment-controls">

            <input type="text" 
                name="search" 
                id="searchInput"
                placeholder="Search equipment or provider..." 
                value="<?php echo htmlspecialchars($search); ?>"
                autocomplete="off">

            <select name="category">
                <option value="">All Category</option>

                <option value="soil_cultivation" <?php if($category=='soil_cultivation') echo 'selected'; ?>>
                    Soil Cultivation / Tillage Equipment
                </option>

                <option value="planting_seeding" <?php if($category=='planting_seeding') echo 'selected'; ?>>
                    Planting and Seeding Machinery
                </option>

                <option value="harvesting" <?php if($category=='harvesting') echo 'selected'; ?>>
                    Harvesting Equipment
                </option>

                <option value="crop_protection" <?php if($category=='crop_protection') echo 'selected'; ?>>
                    Crop Protection and Fertilizing Machinery
                </option>

                <option value="irrigation" <?php if($category=='irrigation') echo 'selected'; ?>>
                    Irrigation Equipment
                </option>

                <option value="post_harvest" <?php if($category=='post_harvest') echo 'selected'; ?>>
                    Post-Harvest and Processing Machinery
                </option>

            </select>

        </form>


        <table class="equipment-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Model</th>
                    <th>Brand</th>
                    <th>Image</th>
                    <th>Description</th>
                    <th>Provider</th>
                    <th>Location</th>
                    <th>Rental Price</th>
                    <th>Quantity</th>
                    <th>Equipment Status</th>
                </tr>
            </thead>
            <tbody>
        <?php foreach ($equipment as $eq): ?>
        <tr>
            <td><?php echo htmlspecialchars($eq['equipment_name']); ?></td>
            <td><?php echo htmlspecialchars($eq['model']); ?></td>
            <td><?php echo htmlspecialchars($eq['brand']); ?></td>

            <td>
                <?php if(!empty($eq['equipment_img'])): ?>
                    <img src="../uploads/equipments/<?php echo $eq['equipment_img']; ?>" width="60">
                <?php else: ?>
                    N/A
                <?php endif; ?>
            </td>

            <td><?php echo htmlspecialchars($eq['description']); ?></td>

            <td><?php echo htmlspecialchars($eq['provider_name']); ?></td>

            <td><?php echo htmlspecialchars($eq['provider_address']); ?></td>

            <td><?php echo htmlspecialchars($eq['rental_price']); ?></td>

            <td><?php echo $eq['quantity']; ?></td>

            <td><?php echo ucfirst($eq['status']); ?></td>
        </tr>
        <?php endforeach; ?>

        <?php if ($total == 0): ?>
        <tr>
            <td colspan="11" style="text-align:center; padding:20px;">
                ❌ No equipment found
            </td>
        </tr>
        <?php endif; ?>
        </tbody>
        </table>

    </div>
</div>


<script>
const form = document.getElementById('filterForm');
const searchInput = document.getElementById('searchInput');
const categorySelect = form.querySelector('select[name="category"]');

let timer;

// 🔍 Smart search (only triggers if user stops typing)
searchInput.addEventListener("input", function() {
    clearTimeout(timer);

    timer = setTimeout(() => {
        // Prevent empty spam reload
        if (this.value.length === 0 || this.value.length >= 2) {
            form.submit();
        }
    }, 400);
});

// 📂 Category auto submit
categorySelect.addEventListener("change", function() {
    form.submit();
});
</script>

</body>
</html>