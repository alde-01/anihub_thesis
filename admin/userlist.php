<?php

// Require backend functions
require_once '../php/admin/userlist.php';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <link rel="stylesheet" href="../styles/fontawesome/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <title>AniHub - Admin - Users List</title>

    <style>

        /* ================================
           RESET & BASE
        ================================= */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            display: flex;
            min-height: 100vh;
            background: #b7f2b7;
        }

        /* ================================
           SIDEBAR
        ================================= */

        .sidebar {
            width: 220px;
            background: #ccffcc;
            color: #fff;
            display: flex;
            flex-direction: column;
            padding-top: 20px;
            flex-shrink: 0;
        }

        .sidebar .logo {
            text-align: center;
            margin-bottom: 20px;
        }

        .sidebar .logo img {
            height: 120px;
        }

        .sidebar nav a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #2e7d32;
            text-decoration: none;
            margin-bottom: 5px;
            border-radius: 6px;
            transition: background 0.3s;
        }

        .sidebar nav a.active,
        .sidebar nav a:hover {
            background: #256628;
            margin: 10px;
            color: #fff;
        }

        .sidebar nav a i {
            margin-right: 10px;
        }

        /* ================================
           MAIN CONTENT
        ================================= */

        .main {
            flex: 1;
            padding: 40px;
            min-width: 0;
        }

        .card {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            border: 1px solid #1b5e20;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
            background: #ffffff;
        }

        /* ================================
           HEADER
        ================================= */

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
            margin-bottom: 30px;
            color: #2e7d32;
        }

        .header h1 {
            font-size: 28px;
        }

        /* ================================
           TOGGLE BUTTONS
        ================================= */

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

        /* ================================
           TOP BAR
        ================================= */

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        #tableTitle {
            color: #2e7d32;
            font-size: 17px;
        }

        /* ================================
           SEARCH
        ================================= */

        .search-box input {
            padding: 8px 14px;
            border-radius: 20px;
            border: 1px solid #ccc;
            outline: none;
            width: 240px;
        }

        .search-box input:focus {
            border-color: #2e7d32;
        }

        /* ================================
           TABLE WRAPPER
        ================================= */

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            border-radius: 10px;
        }

        /* ================================
           TABLE
        ================================= */

        table {
            border-collapse: collapse;
            width: 100%;
            min-width: 1100px;
            background: #abe8b3;
            border-radius: 10px;
            overflow: hidden;
        }

        thead {
            background: #2e7d32;
            color: white;
        }

        th,
        td {
            padding: 12px;
            text-align: center;
            vertical-align: middle;
        }

        th {
            font-size: 14px;
        }

        td {
            font-size: 14px;
        }

        tbody tr {
            border-bottom: 1px solid #eee;
            transition: 0.2s;
        }

        tbody tr:hover {
            background: #8df0a9;
        }

        /* ================================
           STATUS
        ================================= */

        .status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-approved {
            background: #d4edda;
            color: #155724;
        }

        .status-declined {
            background: #f8d7da;
            color: #721c24;
        }

        /* ================================
           VIEW BUTTON
        ================================= */

        .btn-view {
            background: #2e7d32;
            color: white;
            border: none;
            padding: 7px 14px;
            border-radius: 6px;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-view:hover {
            background: #1b5e20;
        }

        .btn-view i {
            margin-right: 5px;
        }

        /* ================================
           ACTION BUTTONS
        ================================= */

        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 6px;
        }

        .btn-approve,
        .btn-decline {
            border: none;
            padding: 7px 12px;
            border-radius: 6px;
            cursor: pointer;
            color: white;
            font-size: 12px;
        }

        .btn-approve {
            background: #2e7d32;
        }

        .btn-approve:hover {
            background: #1b5e20;
        }

        .btn-decline {
            background: #e53935;
        }

        .btn-decline:hover {
            background: #c62828;
        }

        /* ================================
           NO DATA
        ================================= */

        .no-data {
            text-align: center;
            padding: 25px;
            color: #666;
        }

        /* ================================
           HIDDEN
        ================================= */

        .hidden {
            display: none !important;
        }

        /* ================================
           LOGOUT
        ================================= */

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

        /* ================================
           VALID ID MODAL
        ================================= */

        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            inset: 0;
            background: rgba(0, 0, 0, 0.65);
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: #fff;
            width: 100%;
            max-width: 700px;
            max-height: 90vh;
            border-radius: 12px;
            padding: 20px;
            position: relative;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .modal-content h2 {
            color: #2e7d32;
            margin-bottom: 15px;
        }

        .valid-id-image {
            max-width: 100%;
            max-height: 65vh;
            object-fit: contain;
            border-radius: 8px;
            border: 1px solid #ddd;
        }

        .close-modal {
            position: absolute;
            right: 15px;
            top: 10px;
            border: none;
            background: transparent;
            font-size: 28px;
            cursor: pointer;
            color: #555;
        }

        .close-modal:hover {
            color: #e53935;
        }

        .no-id {
            padding: 40px;
            color: #777;
        }

        /* ================================
           RESPONSIVE
        ================================= */

        @media (max-width: 900px) {

            .sidebar {
                width: 180px;
            }

            .main {
                padding: 20px;
            }

            .top-bar {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .search-box input {
                width: 100%;
            }
        }

    </style>

</head>

<body>

<!-- ================================
     SIDEBAR
================================= -->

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


<!-- ================================
     MAIN
================================= -->

<div class="main">

    <div class="card">

        <div class="header">
            <h1>List of Users</h1>
        </div>


        <!-- ================================
             TOGGLE BUTTONS
        ================================= -->

        <div class="toggle-buttons">

            <button id="renterBtn" class="active">
                Renters (<?= count($renters) ?>)
            </button>

            <button id="providerBtn">
                Providers (<?= count($providers) ?>)
            </button>

        </div>


        <!-- ================================
             TOP BAR
        ================================= -->

        <div class="top-bar">

            <strong id="tableTitle">
                Registered Renters
            </strong>

            <div class="search-box">

                <input
                    type="text"
                    id="searchInput"
                    placeholder="Search..."
                >

            </div>

        </div>


        <!-- ================================
             RENTERS TABLE
        ================================= -->

        <div class="table-wrapper">

            <table id="rentersTable">

                <thead>

                    <tr>

                        <th>Name</th>

                        <th>Address</th>

                        <th>Contact</th>

                        <th>Email</th>

                        <th>Valid ID</th>

                        <th>Registration Status</th>

                        <th>Action</th>

                    </tr>

                </thead>

                <tbody>

                <?php if (!empty($renters)): ?>

                    <?php foreach ($renters as $row): ?>

                        <?php
                        $status = strtolower(
                            trim($row['registration_status'] ?? 'pending')
                        );
                        ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars($row['fullname'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['address'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['contact_no'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['email'] ?? '') ?>
                            </td>


                            <!-- VALID ID -->

                            <td>

                                <?php if (!empty($row['valid_id'])): ?>

                                    <button
                                        type="button"
                                        class="btn-view"
                                        onclick="viewValidID(
                                            '<?= htmlspecialchars($row['valid_id'], ENT_QUOTES) ?>'
                                        )"
                                    >
                                        <i class="fa-solid fa-eye"></i>
                                        View
                                    </button>

                                <?php else: ?>

                                    <span style="color:#777;">
                                        No ID
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- REGISTRATION STATUS -->

                            <td>

                                <?php if ($status === 'approved'): ?>

                                    <span class="status status-approved">
                                        Approved
                                    </span>

                                <?php elseif ($status === 'declined'): ?>

                                    <span class="status status-declined">
                                        Declined
                                    </span>

                                <?php else: ?>

                                    <span class="status status-pending">
                                        Pending
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- ACTION -->

                            <td>

                                <?php if ($status === 'pending'): ?>

                                    <div class="action-buttons">

                                        <button
                                            type="button"
                                            class="btn-approve"
                                            onclick="updateRegistrationStatus(
                                                <?= (int)$row['user_id'] ?>,
                                                'approved'
                                            )"
                                        >
                                            <i class="fa-solid fa-check"></i>
                                        </button>

                                        <button
                                            type="button"
                                            class="btn-decline"
                                            onclick="updateRegistrationStatus(
                                                <?= (int)$row['user_id'] ?>,
                                                'declined'
                                            )"
                                        >
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>

                                    </div>

                                <?php else: ?>

                                    <span style="color:#777;">
                                        No Action
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="no-data">
                            No renters found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>


        <!-- ================================
             PROVIDERS TABLE
        ================================= -->

        <div class="table-wrapper">

            <table id="providersTable" class="hidden">

                <thead>

                    <tr>

                        <th>Name</th>

                        <th>Address</th>

                        <th>Contact No.</th>

                        <th>Contact Person</th>

                        <th>Email</th>

                        <th>Valid ID</th>

                        <th>Registration Status</th>

                        <th>Action</th>

                    </tr>

                </thead>

                <tbody>

                <?php if (!empty($providers)): ?>

                    <?php foreach ($providers as $row): ?>

                        <?php
                        $status = strtolower(
                            trim($row['registration_status'] ?? 'pending')
                        );
                        ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars($row['fullname'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['address'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['contact_no'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['contact_person'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['email'] ?? '') ?>
                            </td>


                            <!-- VALID ID -->

                            <td>

                                <?php if (!empty($row['valid_id'])): ?>

                                    <button
                                        type="button"
                                        class="btn-view"
                                        onclick="viewValidID(
                                            '<?= htmlspecialchars($row['valid_id'], ENT_QUOTES) ?>'
                                        )"
                                    >
                                        <i class="fa-solid fa-eye"></i>
                                        View
                                    </button>

                                <?php else: ?>

                                    <span style="color:#777;">
                                        No ID
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- REGISTRATION STATUS -->

                            <td>

                                <?php if ($status === 'approved'): ?>

                                    <span class="status status-approved">
                                        Approved
                                    </span>

                                <?php elseif ($status === 'declined'): ?>

                                    <span class="status status-declined">
                                        Declined
                                    </span>

                                <?php else: ?>

                                    <span class="status status-pending">
                                        Pending
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- ACTION -->

                            <td>

                                <?php if ($status === 'pending'): ?>

                                    <div class="action-buttons">

                                        <button
                                            type="button"
                                            class="btn-approve"
                                            onclick="updateRegistrationStatus(
                                                <?= (int)$row['user_id'] ?>,
                                                'approved'
                                            )"
                                        >
                                            <i class="fa-solid fa-check"></i>
                                            Approve
                                        </button>

                                        <button
                                            type="button"
                                            class="btn-decline"
                                            onclick="updateRegistrationStatus(
                                                <?= (int)$row['user_id'] ?>,
                                                'declined'
                                            )"
                                        >
                                            <i class="fa-solid fa-xmark"></i>
                                            Decline
                                        </button>

                                    </div>

                                <?php else: ?>

                                    <span style="color:#777;">
                                        No Action
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="no-data">
                            No providers found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<!-- ================================
     VALID ID MODAL
================================= -->

<div id="validIDModal" class="modal">

    <div class="modal-content">

        <button
            type="button"
            class="close-modal"
            onclick="closeValidIDModal()"
        >
            &times;
        </button>

        <h2>Valid ID</h2>

        <div id="validIDContainer"></div>

    </div>

</div>


<script>

/* ============================================
   DOM READY
============================================ */

document.addEventListener("DOMContentLoaded", function () {

    const renterBtn = document.getElementById("renterBtn");
    const providerBtn = document.getElementById("providerBtn");

    const rentersTable = document.getElementById("rentersTable");
    const providersTable = document.getElementById("providersTable");

    const title = document.getElementById("tableTitle");

    const searchInput = document.getElementById("searchInput");


    /* ============================================
       SWITCH TO RENTERS
    ============================================ */

    renterBtn.addEventListener("click", function () {

        renterBtn.classList.add("active");
        providerBtn.classList.remove("active");

        rentersTable.classList.remove("hidden");
        providersTable.classList.add("hidden");

        title.textContent = "Registered Renters";

        searchInput.value = "";

        clearSearch();

    });


    /* ============================================
       SWITCH TO PROVIDERS
    ============================================ */

    providerBtn.addEventListener("click", function () {

        providerBtn.classList.add("active");
        renterBtn.classList.remove("active");

        providersTable.classList.remove("hidden");
        rentersTable.classList.add("hidden");

        title.textContent = "Registered Providers";

        searchInput.value = "";

        clearSearch();

    });


    /* ============================================
       SEARCH
    ============================================ */

    searchInput.addEventListener("keyup", function () {

        const filter = this.value.toLowerCase();

        const activeTable =
            rentersTable.classList.contains("hidden")
                ? providersTable
                : rentersTable;

        const rows = activeTable.querySelectorAll("tbody tr");

        rows.forEach(function (row) {

            const text = row.textContent.toLowerCase();

            row.style.display =
                text.includes(filter) ? "" : "none";

        });

    });


    /* ============================================
       CLOSE MODAL WHEN CLICKING OUTSIDE
    ============================================ */

    const validIDModal =
        document.getElementById("validIDModal");

    validIDModal.addEventListener("click", function (event) {

        if (event.target === validIDModal) {
            closeValidIDModal();
        }

    });

});


/* ============================================
   CLEAR SEARCH
============================================ */

function clearSearch() {

    const tables = [
        document.getElementById("rentersTable"),
        document.getElementById("providersTable")
    ];

    tables.forEach(function (table) {

        if (!table) return;

        table.querySelectorAll("tbody tr").forEach(function (row) {

            row.style.display = "";

        });

    });

}


/* ============================================
   VIEW VALID ID
============================================ */

function viewValidID(filename) {

    const modal =
        document.getElementById("validIDModal");

    const container =
        document.getElementById("validIDContainer");

    if (!filename) {

        container.innerHTML = `
            <div class="no-id">
                No valid ID uploaded.
            </div>
        `;

        modal.classList.add("show");

        return;
    }


    /*
     * valid_id is stored as a filename.
     *
     * Adjust this folder only if your actual
     * upload folder is different.
     */

    const imagePath =
        "/AnihubThesis/anihub_php/uploads/valid_ids/" +
        encodeURIComponent(filename);


    container.innerHTML = `
        <img
            src="${imagePath}"
            class="valid-id-image"
            alt="Valid ID"
            onerror="this.style.display='none'; document.getElementById('idErrorMessage').style.display='block';"
        >

        <div
            id="idErrorMessage"
            class="no-id"
            style="display:none;"
        >
            Unable to display this valid ID.
        </div>
    `;

    modal.classList.add("show");
}


/* ============================================
   CLOSE VALID ID MODAL
============================================ */

function closeValidIDModal() {

    const modal =
        document.getElementById("validIDModal");

    modal.classList.remove("show");

}


/* ============================================
   UPDATE REGISTRATION STATUS
============================================ */

function updateRegistrationStatus(userId, status) {

    const isApproved = status === "approved";

    const actionText = isApproved
        ? "Approve Registration"
        : "Decline Registration";

    const titleText = isApproved
        ? "Approve this registration?"
        : "Decline this registration?";

    const confirmText = isApproved
        ? "Yes, Approve"
        : "Yes, Decline";

    const successTitle = isApproved
        ? "Registration Approved!"
        : "Registration Declined!";

    Swal.fire({
        title: titleText,

        text: isApproved
            ? "The user will be notified through email after approval."
            : "The user will be notified through email about the declined registration.",

        icon: isApproved
            ? "question"
            : "warning",

        showCancelButton: true,

        confirmButtonText: confirmText,

        cancelButtonText: "Cancel",

        confirmButtonColor: isApproved
            ? "#2e7d32"
            : "#e53935",

        cancelButtonColor: "#757575",

        reverseButtons: true

    }).then((result) => {

        if (!result.isConfirmed) {
            return;
        }


        /* ============================================
           SHOW PROCESSING
        ============================================ */

        Swal.fire({
            title: isApproved
                ? "Approving..."
                : "Declining...",

            text: "Please wait while we update the registration.",

            allowOutsideClick: false,

            allowEscapeKey: false,

            didOpen: () => {

                Swal.showLoading();

            }

        });


        /* ============================================
           SEND REQUEST
        ============================================ */

        fetch("../php/admin/update_registration_status.php", {

            method: "POST",

            headers: {
                "Content-Type": "application/json"
            },

            body: JSON.stringify({

                user_id: userId,

                registration_status: status

            })

        })

        .then(response => {

            if (!response.ok) {

                throw new Error(
                    "Server returned HTTP " + response.status
                );

            }

            return response.json();

        })

        .then(data => {

            if (data.success) {

                /* ====================================
                   EMAIL SENT
                ==================================== */

                if (data.email_sent !== false) {

                    Swal.fire({

                        icon: "success",

                        title: successTitle,

                        text: isApproved
                            ? "The account has been approved and an email notification has been sent."
                            : "The registration has been declined and an email notification has been sent.",

                        confirmButtonColor: "#2e7d32",

                        confirmButtonText: "OK"

                    }).then(() => {

                        location.reload();

                    });

                }

                /* ====================================
                   STATUS UPDATED BUT EMAIL FAILED
                ==================================== */

                else {

                    Swal.fire({

                        icon: "warning",

                        title: successTitle,

                        text: data.message,

                        confirmButtonColor: "#2e7d32",

                        confirmButtonText: "OK"

                    }).then(() => {

                        location.reload();

                    });

                }

            }

            else {

                Swal.fire({

                    icon: "error",

                    title: "Update Failed",

                    text:
                        data.message ||
                        "Unable to update the registration status.",

                    confirmButtonColor: "#2e7d32"

                });

            }

        })

        .catch(error => {

            console.error(
                "Registration status error:",
                error
            );

            Swal.fire({

                icon: "error",

                title: "Something Went Wrong",

                text:
                    "Unable to process the registration. Please try again.",

                confirmButtonColor: "#2e7d32"

            });

        });

    });

}



</script>

</body>
</html>

