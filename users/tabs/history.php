<?php

$stmt = $pdo->prepare("
    SELECT
        r.reservation_id,
        r.status,
        r.start_date,
        r.end_date,
        r.quantity,
        r.ratings,
        r.review,
        r.payment_status,

        ue.rental_price,
        (r.quantity * ue.rental_price) AS total_price,

        e.equipment_id,
        e.equipment_name,
        e.equipment_img,

        TRIM(CONCAT_WS(' ',
            NULLIF(u.firstname, ''),
            NULLIF(u.middlename, ''),
            NULLIF(u.lastname, ''),
            NULLIF(u.suffix, '')
        )) AS provider_name,

        TRIM(CONCAT_WS(', ',
            NULLIF(u.barangay, ''),
            NULLIF(u.municipality, ''),
            NULLIF(u.province, '')
        )) AS provider_address,

        u.contact_no,
        u.email,

        p.payment_method,
        p.payment_date,
        p.amount

    FROM reservation r

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    INNER JOIN equipment e
        ON ue.equipment_id = e.equipment_id

    INNER JOIN `user` u
        ON ue.user_id = u.user_id

    LEFT JOIN payment p
        ON r.reservation_id = p.reservation_id

    WHERE r.user_id = ?

      AND (
            (
                r.status = 'Approved'
                AND r.payment_status = 'Paid'
                AND r.end_date < CURDATE()
            )

            OR

            r.status IN ('Cancelled', 'Declined')
          )

    ORDER BY r.reservation_id DESC
");

$stmt->execute([$user_id]);

$historyReservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>


<style>

/* =========================================================
   HISTORY TABLE
========================================================= */

.history-table-container {
    width: 100%;
    background: #fff;
    border: 1px solid #e5e5e5;
    border-radius: 12px;
    overflow: hidden;
}

.history-table-responsive {
    width: 100%;
    overflow-x: auto;
}

.history-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: auto;
}

/* =========================================================
   TABLE HEADER
========================================================= */

.history-table thead {
    background: #f4f8f4;
}

.history-table th {
    padding: 14px 12px;
    text-align: center;
    vertical-align: middle;
    font-size: 12px;
    font-weight: 700;
    color: #355b38;
    border-bottom: 2px solid #dce8dc;
    white-space: nowrap;
}

/* =========================================================
   TABLE DATA
========================================================= */

.history-table td {
    padding: 13px 12px;
    text-align: center;
    vertical-align: middle;
    font-size: 13px;
    color: #444;
    border-bottom: 1px solid #eeeeee;
}

.history-table tbody tr {
    transition: background 0.15s ease;
}

.history-table tbody tr:hover {
    background: #f9fcf9;
}

.history-table tbody tr:last-child td {
    border-bottom: none;
}


/* =========================================================
   EQUIPMENT
========================================================= */

.history-equipment-cell {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-width: 190px;
}

.history-equipment-img {
    width: 52px;
    height: 52px;
    object-fit: cover;
    border-radius: 7px;
    border: 1px solid #ddd;
    flex-shrink: 0;
}

.history-equipment-name {
    font-weight: 700;
    color: #285b2b;
    line-height: 1.3;
    text-align: center;
}


/* =========================================================
   PROVIDER
========================================================= */

.history-provider {
    min-width: 140px;
    text-align: center;
}

.history-provider strong {
    color: #444;
}


/* =========================================================
   RENTAL DATE
========================================================= */

.history-date {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 2px;
    white-space: nowrap;
    text-align: center;
}

.history-date .date-to {
    color: #999;
    font-size: 10px;
}


/* =========================================================
   QUANTITY
========================================================= */

.history-quantity {
    text-align: center;
    font-weight: 700;
}


/* =========================================================
   TOTAL
========================================================= */

.history-total {
    display: inline-block;
    color: #256428;
    font-weight: 700;
    white-space: nowrap;
    text-align: center;
}


/* =========================================================
   STATUS
========================================================= */

.history-table .status {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}


/* Completed */

.history-table .status.completed {
    background: #d4edda;
    color: #155724;
}


/* Cancelled */

.history-table .status.cancelled {
    background: #f8d7da;
    color: #721c24;
}


/* Declined */

.history-table .status.declined {
    background: #f5c6cb;
    color: #721c24;
}


/* =========================================================
   VIEW BUTTON
========================================================= */

.history-view-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: none;
    background: #1565c0;
    color: #fff;
    padding: 7px 11px;
    border-radius: 5px;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    transition: 0.2s ease;
}

.history-view-btn:hover {
    background: #0d47a1;
}


/* =========================================================
   EMPTY STATE
========================================================= */

.history-empty-state {
    text-align: center;
    padding: 50px 20px;
}

.history-empty-state i {
    display: block;
    font-size: 42px;
    color: #2e7d32;
    margin-bottom: 12px;
}

.history-empty-state h3 {
    margin: 0 0 6px;
    color: #333;
    font-size: 18px;
}

.history-empty-state p {
    margin: 0;
    color: #888;
    font-size: 13px;
}


/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 768px) {

    .history-table {
        min-width: 850px;
    }

    .history-table th,
    .history-table td {
        padding: 10px 8px;
    }

    .history-equipment-img {
        width: 45px;
        height: 45px;
    }

    .history-equipment-name {
        font-size: 12px;
    }
}



</style>

<div class="history-table-container">

    <?php if (count($historyReservations) > 0): ?>

        <div class="history-table-responsive">

            <table class="history-table">

                <thead>
                    <tr>
                        <th>Equipment</th>
                        <th>Provider</th>
                        <th>Rental Date</th>
                        <th>Qty.</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($historyReservations as $row): ?>

                        <?php

                        /* Determine status class */
                        $statusClass = 'completed';

                        if (strcasecmp($row['status'], 'Cancelled') === 0) {
                            $statusClass = 'cancelled';
                        } elseif (strcasecmp($row['status'], 'Declined') === 0) {
                            $statusClass = 'declined';
                        }

                        ?>

                        <tr>

                            <!-- EQUIPMENT -->
                            <td>

                                <div class="history-equipment-cell">

                                    <img
                                        src="/AnihubThesis/anihub_php/uploads/equipments/<?= htmlspecialchars($row['equipment_img']); ?>">
                                        alt="<?= htmlspecialchars($row['equipment_name']) ?>"
                                        class="history-equipment-img"
                                    >

                                    <div class="history-equipment-name">
                                        <?= htmlspecialchars($row['equipment_name']) ?>
                                    </div>

                                </div>

                            </td>


                            <!-- PROVIDER -->
                            <td class="history-provider">

                                <strong>
                                    <?= htmlspecialchars($row['provider_name']) ?>
                                </strong>

                            </td>


                            <!-- RENTAL DATE -->
                            <td>

                                <div class="history-date">

                                    <span>
                                        <?= date('M d, Y', strtotime($row['start_date'])) ?>
                                    </span>

                                    <span class="date-to">
                                        to
                                    </span>

                                    <span>
                                        <?= date('M d, Y', strtotime($row['end_date'])) ?>
                                    </span>

                                </div>

                            </td>


                            <!-- QUANTITY -->
                            <td class="history-quantity">

                                <?= (int)$row['quantity'] ?>

                            </td>


                            <!-- TOTAL -->
                            <td>

                                <span class="history-total">
                                    ₱<?= number_format($row['total_price'], 2) ?>
                                </span>

                            </td>


                            <!-- STATUS -->
                            <td>

                                <span class="status <?= $statusClass ?>">
                                    <?= htmlspecialchars($row['status']) ?>
                                </span>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <div class="history-empty-state">

            <i class="fa-solid fa-clock-rotate-left"></i>

            <h3>No History Yet</h3>

            <p>
                No completed or cancelled transactions.
            </p>

        </div>

    <?php endif; ?>

</div>