<?php
session_start();

// Require backend functions
require_once '../php/provider/pdashboard.php';

// 🚨 Require login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT association_id
    FROM association
    WHERE provider_id = ?
");

$stmt->execute([$userId]);

$association = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$association) {
    die("Association not found.");
}

$associationId = $association['association_id'];



// Fetch members/renters of that association
$stmt = $pdo->prepare("
    SELECT
        rp.renter_id,
        rp.membership_status,
        u.name,
        u.address,
        u.valid_id,
        u.contact_no,
        u.email,
        u.profile_img

    FROM renter_profiles rp

    INNER JOIN users u
        ON rp.renter_id = u.user_id

    WHERE rp.association_id = ?

    ORDER BY rp.renter_id DESC
");

$stmt->execute([$associationId]);

$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch notifications
$notifStmt = $pdo->prepare("
    SELECT *
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
");

$notifStmt->execute([$userId]);

$notifications = $notifStmt->fetchAll(PDO::FETCH_ASSOC);


$countStmt = $pdo->prepare("
    SELECT COUNT(*) as total
    FROM notifications
    WHERE user_id = ?
    AND status = 'Unread'
");

$countStmt->execute([$userId]);

$countNotif = $countStmt->fetch(PDO::FETCH_ASSOC);

$unread = $countNotif['total'] ?? 0;

$pendingStmt = $pdo->prepare("
    SELECT COUNT(*) AS total
    FROM reservation r
    INNER JOIN provider_equipment pe
        ON r.provider_equipment_id = pe.provider_equipment_id
    WHERE pe.user_id = ?
    AND r.status = 'Pending'
");

$pendingStmt->execute([$userId]);

$pendingCount = $pendingStmt->fetchColumn();
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Provider | Members</title>

    <!-- ICONS -->
    <link rel="stylesheet" href="../styles/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="../styles/css/dashboard.css">

</head>

<style>
    /* MAIN CONTAINER */
    .members-container {
        padding: 30px 120px;
    }

    /* HEADER */
    .members-header h2 {
        margin: 0;
        font-size: 26px;
        color: #1b5e20;
    }

    .members-header p {
        font-size: 13px;
        color: #666;
        margin-top: 4px;
    }

    /* TABLE WRAPPER */
    .members-table-wrapper {
        background: #fff;
        border-radius: 12px;
        padding: 15px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.06);
        overflow-x: auto;
    }

    /* TABLE */
    .members-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
        min-width: 700px;
        /* compact */
    }

    /* TABLE HEADER */
    .members-table thead th {
        background: #2e7d32;
        color: #fff;
        padding: 10px;
        font-weight: 600;
        text-align: left;
        font-size: 12px;
        border-bottom: 2px solid #256428;
    }

    /* TABLE BODY */
    .members-table tbody td {
        padding: 8px 10px;
        border-bottom: 1px solid #f1f1f1;
        vertical-align: middle;
    }

    /* PROFILE PHOTO */
    .renter-photo {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #c8e6c9;
    }

    /* STATUS BADGES */
    .status {
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        display: inline-block;
        min-width: 65px;
        text-align: center;
    }

    .status.pending {
        background: #fff3cd;
        color: #856404;
    }

    .status.approved {
        background: #d4edda;
        color: #155724;
    }

    .status.declined {
        background: #f8d7da;
        color: #721c24;
    }

    /* ACTION BUTTONS */
    .approve-btn,
    .decline-btn {
        border: none;
        padding: 5px 8px;
        border-radius: 6px;
        font-size: 11px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .approve-btn {
        background: #2e7d32;
        color: #fff;
    }

    .approve-btn:hover {
        background: #256428;
    }

    .decline-btn {
        background: #e53935;
        color: #fff;
    }

    .decline-btn:hover {
        background: #c62828;
    }

    /* ICON LINKS (Email, Phone, ID) */
    .icon-link {
        color: #2e7d32;
        font-size: 13px;
        text-decoration: none;
    }

    .icon-link:hover {
        text-decoration: underline;
    }

    /* ZEBRA ROWS + HOVER */
    .members-table tbody tr:nth-child(even) {
        background: #f9f9f9;
    }

    .members-table tbody tr:hover {
        background: #e8f5e9;
        transition: 0.2s;
    }

    /* RESPONSIVE */
    @media (max-width: 768px) {
        .members-table {
            min-width: 600px;
            font-size: 12px;
        }

        .renter-photo {
            width: 35px;
            height: 35px;
        }

        .approve-btn,
        .decline-btn {
            padding: 4px 6px;
            font-size: 10px;
        }
    }
</style>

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

    <div class="topbar">

        <div class="logo">
            <img src="../uploads/logo.png">
        </div>

        <!-- RIGHT SIDE WRAPPER -->
        <div class="topbar-right">

            <!-- USERNAME ON TOP -->
            <div class="user-name">
                <img 
                    src="<?= !empty($user['profile_img']) 
                    ? '../uploads/profiles/' . $user['profile_img'] 
                    : '../uploads/profiles/default.png'; ?>" 
                    alt="User Avatar"
                    class="uimage">
                <?= isset($_SESSION['user_name']) 
                    ? strtoupper(htmlspecialchars($_SESSION['user_name'])) 
                    : 'GUEST'; ?>
            </div>

            <!-- NAV BELOW USERNAME -->
            <div class="nav-links">
                <a href="dashboard.php">
                    <i class="fa fa-home"></i> Home
                </a>

                <a href="notifications.php" class="notif-link">
                    <i class="fa fa-bell"></i>

                    <?php if($unread > 0): ?>
                        <span class="notif-badge">
                            <?= $unread ?>
                        </span>
                    <?php endif; ?>

                    Notifications
                </a>

                <?php if ($_SESSION['provider_type'] === 'Association Owner'): ?>
                    <a href="members.php"  class="active">
                        <i class="fa fa-users"></i> Members
                    </a>
                <?php endif; ?>


                <a href="equipment.php">
                    <i class="fa fa-tools"></i> Equipment
                </a>

                <a href="rental_requests.php" class="request-link active">

                    <i class="fa-solid fa-file-signature"></i>

                    <?php if($pendingCount > 0): ?>
                        <span class="request-badge">
                            <?= $pendingCount ?>
                        </span>
                    <?php endif; ?>

                    Rental Requests
                </a>

                <a href="account.php">
                    <i class="fa fa-user"></i> Account
                </a>

                <a href="../php/logout.php" class="logout-btn">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </a>
            </div>

        </div>
    </div>

    <!-- PAGE CONTENT -->
    <div class="members-container">

        <div class="members-header">
            <h2>Association Members</h2>
            <p>Manage renter membership requests and approvals</p>
        </div>

        <div class="members-table-wrapper">
            <table class="members-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Address</th>
                        <th>Valid ID</th>
                        <th>Contact No</th>
                        <th>Email</th>
                        <th>Renter Photo</th>
                        <th>Membership Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($members as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= htmlspecialchars($row['address']) ?></td>

                            <td>
                               <a href="../../uploads/valid_ids/<?= htmlspecialchars($row['valid_id']) ?>" target="_blank">
                                    View ID
                                </a>
                            </td>

                            <td><?= htmlspecialchars($row['contact_no']) ?></td>
                            <td><?= htmlspecialchars($row['email']) ?></td>

                            <td>
                                <img src="../uploads/profile/<?= htmlspecialchars($row['profile_img']) ?>"
                                width="60"
                                height="60"
                                class="renter-photo">
                            </td>

                            <td>
                                <?php if ($row['membership_status'] == 'pending'): ?>
                                    <span class="status pending">Pending</span>
                                <?php elseif ($row['membership_status'] == 'approved'): ?>
                                    <span class="status approved">Approved</span>
                                <?php else: ?>
                                    <span class="status declined">Declined</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($row['membership_status'] == 'pending'): ?>
                                    <button class="approve-btn"
                                        onclick="updateStatus(<?php echo $row['renter_id']; ?>, 'approved', this)">
                                        <i class="fa-solid fa-check"></i>
                                    </button>
                                    <button class="decline-btn"
                                        onclick="updateStatus(<?php echo $row['renter_id']; ?>, 'declined', this)">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                <?php else: ?>
                                    <!-- If already processed, keep it blank -->
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>

    <script>
       
            function updateStatus(memberId, status, btn) {
                fetch('../../php/provider/update_membership_status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ member_id: memberId, status: status })
                })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            // Remove all buttons in the same cell
                            const cell = btn.closest('td');
                            cell.innerHTML = ''; // Makes the cell blank

                            // Update status badge in the row
                            const row = btn.closest('tr');
                            const statusCell = row.querySelector('.status');
                            statusCell.textContent = status.charAt(0).toUpperCase() + status.slice(1);

                            // Update badge class
                            if (status === 'approved') {
                                statusCell.className = 'status approved';
                            }
                            else if (status === 'declined') {
                                statusCell.className = 'status declined';
                            }
                        } else {
                            alert("Failed to update.");
                        }
                    });
}
    </script>

</body>

</html>