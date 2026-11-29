<?php

/* ==========================================
   ACTIVE RENTALS BY EQUIPMENT
========================================== */

$stmt = $pdo->prepare("
    SELECT
        e.equipment_name,
        COUNT(*) AS total
    FROM reservation r

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    INNER JOIN equipment e
        ON ue.equipment_id = e.equipment_id

    WHERE ue.user_id = ?
      AND r.status IN ('Approved', 'Ongoing')

    GROUP BY
        ue.user_equipment_id,
        e.equipment_name

    ORDER BY total DESC
    LIMIT 10
");

$stmt->execute([$user_id]);

$equipmentActive = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ==========================================
   ACTIVE RENTALS BY STATUS
========================================== */

$stmt = $pdo->prepare("
    SELECT
        r.status,
        COUNT(*) AS total
    FROM reservation r

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    WHERE ue.user_id = ?
      AND r.status IN ('Approved', 'Ongoing')

    GROUP BY r.status
    ORDER BY total DESC
");

$stmt->execute([$user_id]);

$activeStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ==========================================
   ACTIVE RENTALS LIST
========================================== */

$stmt = $pdo->prepare("
    SELECT
        r.reservation_id,

        -- Renter full name
        TRIM(CONCAT_WS(' ',
            NULLIF(u.firstname, ''),
            NULLIF(u.middlename, ''),
            NULLIF(u.lastname, ''),
            NULLIF(u.suffix, '')
        )) AS name,

        -- Renter address
        TRIM(CONCAT_WS(', ',
            NULLIF(u.barangay, ''),
            NULLIF(u.municipality, ''),
            NULLIF(u.province, '')
        )) AS address,

        u.contact_no,
        u.email,

        e.equipment_name,

        r.start_date,
        r.end_date,
        r.status

    FROM reservation r

    INNER JOIN `user` u
        ON r.user_id = u.user_id

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    INNER JOIN equipment e
        ON ue.equipment_id = e.equipment_id

    WHERE ue.user_id = ?
      AND r.status IN ('Approved', 'Ongoing')

    ORDER BY r.end_date ASC
");

$stmt->execute([$user_id]);

$activeRentals = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>


<h2>Active Rentals Analytics</h2>

<div class="analytics-grid">

    <div class="chart-card">
        <h3>Active Rentals by Equipment</h3>
        <canvas id="activeEquipmentChart"></canvas>
    </div>

    <div class="chart-card">
        <h3>Active Rental Status</h3>
        <canvas id="activeStatusChart"></canvas>
    </div>

</div>


<div class="table-card">

    <h3>Current Active Rentals</h3>

    <table>

        <thead>
            <tr>
                <th>Renter</th>
                <th>Equipment</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Status</th>
            </tr>
        </thead>

        <tbody>

            <?php if (!empty($activeRentals)): ?>

                <?php foreach ($activeRentals as $row): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars($row['name'] ?? 'Unknown Renter') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['equipment_name'] ?? 'Unknown Equipment') ?>
                        </td>

                        <td>
                            <?= !empty($row['start_date'])
                                ? date('M d, Y', strtotime($row['start_date']))
                                : 'N/A'
                            ?>
                        </td>

                        <td>
                            <?= !empty($row['end_date'])
                                ? date('M d, Y', strtotime($row['end_date']))
                                : 'N/A'
                            ?>
                        </td>

                        <td>

                            <span class="status-badge <?= strtolower(htmlspecialchars($row['status'] ?? '')) ?>">

                                <?= htmlspecialchars($row['status'] ?? 'Unknown') ?>

                            </span>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5" style="text-align: center;">
                        No active rentals found.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</div>

