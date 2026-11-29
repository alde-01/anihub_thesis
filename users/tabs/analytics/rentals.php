<?php

/* ===========================
   MONTHLY RENTALS
=========================== */

$stmt = $pdo->prepare("
    SELECT
        MONTH(r.start_date) AS month_num,
        MONTHNAME(r.start_date) AS month_name,
        COUNT(*) AS total

    FROM reservation r

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    WHERE ue.user_id = ?

    GROUP BY
        MONTH(r.start_date),
        MONTHNAME(r.start_date)

    ORDER BY MONTH(r.start_date)
");

$stmt->execute([$user_id]);

$monthlyRentals = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ===========================
   RENTALS BY STATUS
=========================== */

$stmt = $pdo->prepare("
    SELECT
        r.status,
        COUNT(*) AS total

    FROM reservation r

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    WHERE ue.user_id = ?

    GROUP BY r.status

    ORDER BY total DESC
");

$stmt->execute([$user_id]);

$statusRentals = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ===========================
   TOP RENTED EQUIPMENT
=========================== */

$stmt = $pdo->prepare("
    SELECT
        e.equipment_name,
        COUNT(r.reservation_id) AS rentals

    FROM reservation r

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    INNER JOIN equipment e
        ON ue.equipment_id = e.equipment_id

    WHERE ue.user_id = ?

    GROUP BY
        ue.user_equipment_id,
        e.equipment_name

    ORDER BY rentals DESC

    LIMIT 5
");

$stmt->execute([$user_id]);

$topRentals = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ===========================
   RECENT RENTALS
=========================== */

$stmt = $pdo->prepare("
    SELECT
        r.reservation_id,

        -- Renter full name
        TRIM(CONCAT_WS(' ',
            NULLIF(u.firstname, ''),
            NULLIF(u.middlename, ''),
            NULLIF(u.lastname, ''),
            NULLIF(u.suffix, '')
        )) AS fullname,

        -- Renter address
        TRIM(CONCAT_WS(', ',
            NULLIF(u.barangay, ''),
            NULLIF(u.municipality, ''),
            NULLIF(u.province, '')
        )) AS address,

        u.contact_no,
        u.email,

        e.equipment_name,

        r.status,
        r.start_date,
        r.end_date

    FROM reservation r

    INNER JOIN `user` u
        ON r.user_id = u.user_id

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    INNER JOIN equipment e
        ON ue.equipment_id = e.equipment_id

    WHERE ue.user_id = ?

    ORDER BY r.start_date DESC

    LIMIT 10
");

$stmt->execute([$user_id]);

$recentRentals = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<h2>Rental Analytics</h2>

<div class="analytics-grid">

    <div class="chart-card">
        <h3>Monthly Rentals</h3>
        <canvas id="monthlyRentalChart"></canvas>
    </div>

    <div class="chart-card">
        <h3>Rental Status</h3>
        <canvas id="statusRentalChart"></canvas>
    </div>

</div>

<div class="table-card">

    <h3>Top 5 Most Rented Equipment</h3>

    <table>

        <thead>

            <tr>

                <th>Equipment</th>

                <th>Total Rentals</th>

            </tr>

        </thead>

        <tbody>

        <?php foreach($topRentals as $row): ?>

            <tr>

                <td><?= htmlspecialchars($row['equipment_name']) ?></td>

                <td><?= $row['rentals'] ?></td>

            </tr>

        <?php endforeach; ?>

        </tbody>

    </table>

</div>


<div class="table-card">

    <h3>Recent Rentals</h3>

    <table>

        <thead>

        <tr>

            <th>Renter</th>

            <th>Equipment</th>

            <th>Status</th>

            <th>Date</th>

        </tr>

        </thead>

        <tbody>

            <?php foreach($recentRentals as $row): ?>

            <tr>

                <td><?= htmlspecialchars($row['fullname']) ?></td>

                <td><?= htmlspecialchars($row['equipment_name']) ?></td>

                <td>

                <span class="status-badge <?= strtolower($row['status']) ?>">
                <?= htmlspecialchars($row['status']) ?>
                </span>

                </td>

                <td>
                    <?= date('M d, Y', strtotime($row['start_date'])) ?>
                    -
                    <?= date('M d, Y', strtotime($row['end_date'])) ?>
                </td>

            </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

</div>

<script>



</script>