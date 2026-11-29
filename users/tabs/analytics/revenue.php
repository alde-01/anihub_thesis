<?php

/* ===========================
   MONTHLY REVENUE
=========================== */

$stmt = $pdo->prepare("
    SELECT
        MONTH(r.start_date) AS month_num,
        MONTHNAME(r.start_date) AS month_name,
        SUM(p.amount) AS total

    FROM payment AS p

    INNER JOIN reservation AS r
        ON p.reservation_id = r.reservation_id

    INNER JOIN user_equipment AS ue
        ON r.user_equipment_id = ue.user_equipment_id

    WHERE ue.user_id = ?
      AND r.payment_status = 'Paid'

    GROUP BY
        MONTH(r.start_date),
        MONTHNAME(r.start_date)

    ORDER BY MONTH(r.start_date)
");

$stmt->execute([$user_id]);

$monthlyRevenue = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ===========================
   PAYMENT METHODS
=========================== */

$stmt = $pdo->prepare("
    SELECT
        p.payment_method,
        COUNT(*) AS total

    FROM payment p

    INNER JOIN reservation r
        ON p.reservation_id = r.reservation_id

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    WHERE ue.user_id = ?
      AND r.payment_status = 'Paid'

    GROUP BY p.payment_method

    ORDER BY total DESC
");

$stmt->execute([$user_id]);

$paymentMethods = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ===========================
   RECENT PAYMENTS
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

        p.amount,
        p.payment_method,
        p.payment_date,

        r.payment_status

    FROM payment p

    INNER JOIN reservation r
        ON p.reservation_id = r.reservation_id

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    INNER JOIN equipment e
        ON ue.equipment_id = e.equipment_id

    INNER JOIN `user` u
        ON r.user_id = u.user_id

    WHERE ue.user_id = ?
      AND r.payment_status = 'Paid'

    ORDER BY p.payment_date DESC

    LIMIT 10
");

$stmt->execute([$user_id]);

$recentPayments = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<h2>Revenue Analytics</h2>

<div class="revenue-grid">

    <div class="revenue-card">

        <h3>
            <i class="fas fa-chart-line"></i>
            Monthly Revenue
        </h3>

        <div class="revenue-chart-container">
            <canvas id="revenueChart"></canvas>
        </div>

    </div>


    <div class="revenue-card">

        <h3>
            <i class="fas fa-credit-card"></i>
            Payment Methods
        </h3>

        <div class="payment-chart-wrapper">

            <div class="payment-chart-canvas">
                <canvas id="paymentMethodChart"></canvas>
            </div>

            <div class="payment-analysis">
                <h4>Payment Analysis</h4>
                <div id="paymentAnalysisContent"></div>
            </div>

        </div>

    </div>

</div>

<div class="table-card">

<h3>Recent Payments</h3>

<table>

<tr>
<th>Customer</th>
<th>Equipment</th>
<th>Amount</th>
<th>Method</th>
<th>Status</th>
<th>Date</th>
</tr>

<?php foreach($recentPayments as $row): ?>

<tr>

<td><?= htmlspecialchars($row['name']) ?></td>

<td><?= htmlspecialchars($row['equipment_name']) ?></td>

<td>₱<?= number_format($row['amount'],2) ?></td>

<td><?= htmlspecialchars($row['payment_method']) ?></td>

<td>
<span class="status-badge <?= strtolower($row['payment_status']) ?>">
<?= htmlspecialchars($row['payment_status']) ?>
</span>
</td>

<td><?= date("M d, Y",strtotime($row['payment_date'])) ?></td>

</tr>

<?php endforeach; ?>

</table>

</div>