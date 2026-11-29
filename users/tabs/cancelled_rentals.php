
<?php

$stmt = $pdo->prepare("
    SELECT
        r.reservation_id,
        r.status,
        r.start_date,
        r.end_date,
        r.quantity,
        r.payment_status,

        ue.rental_price,
        (r.quantity * ue.rental_price) AS total_price,

        e.equipment_name,
        e.equipment_img,

        /* Provider full name */
        TRIM(CONCAT_WS(' ',
            NULLIF(u.firstname, ''),
            NULLIF(u.middlename, ''),
            NULLIF(u.lastname, ''),
            NULLIF(u.suffix, '')
        )) AS provider_name,

        /* Provider address */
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

    WHERE
        r.user_id = ?
        AND r.status IN ('Cancelled', 'Declined')

    ORDER BY r.reservation_id DESC
");

$stmt->execute([$user_id]);

$cancelledReservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<style>

/* =========================================================
   CANCELLED RESERVATION TABLE
========================================================= */

.cancelled-table-container {
    width: 100%;
    background: #fff;
    border: 1px solid #e5e5e5;
    border-radius: 12px;
    overflow: hidden;
}

.cancelled-table-responsive {
    width: 100%;
    overflow-x: auto;
}

.cancelled-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: auto;
}


/* =========================================================
   TABLE HEADER
========================================================= */

.cancelled-table thead {
    background: #f4f8f4;
}

.cancelled-table th {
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

.cancelled-table td {
    padding: 13px 12px;
    text-align: center;
    vertical-align: middle;
    font-size: 13px;
    color: #444;
    border-bottom: 1px solid #eeeeee;
}

.cancelled-table tbody tr {
    transition: background 0.15s ease;
}

.cancelled-table tbody tr:hover {
    background: #f9fcf9;
}

.cancelled-table tbody tr:last-child td {
    border-bottom: none;
}


/* =========================================================
   EQUIPMENT
========================================================= */

.cancelled-equipment-cell {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-width: 190px;
    text-align: center;
}

.cancelled-equipment-cell img {
    width: 52px;
    height: 52px;
    object-fit: cover;
    border-radius: 7px;
    border: 1px solid #ddd;
    flex-shrink: 0;
}

.cancelled-equipment-cell span {
    font-weight: 700;
    color: #285b2b;
    line-height: 1.3;
    text-align: center;
}


/* =========================================================
   PROVIDER
========================================================= */

.cancelled-provider {
    min-width: 140px;
    text-align: center;
}

.cancelled-provider strong {
    color: #444;
}


/* =========================================================
   RENTAL DATE
========================================================= */

.cancelled-date {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 2px;
    white-space: nowrap;
    text-align: center;
}

.cancelled-date .cancelled-date-to {
    color: #999;
    font-size: 10px;
}


/* =========================================================
   QUANTITY
========================================================= */

.cancelled-quantity {
    text-align: center;
    font-weight: 700;
}


/* =========================================================
   TOTAL PAYMENT
========================================================= */

.cancelled-total {
    display: inline-block;
    color: #256428;
    font-weight: 700;
    white-space: nowrap;
    text-align: center;
}


/* =========================================================
   STATUS
========================================================= */

.cancelled-status-badge {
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


/* =========================================================
   CANCELLED STATUS
========================================================= */

.tab-wrapper .cancelled-status-badge.cancelled {
    background: #f8d7da;
    color: #721c24;
}


/* =========================================================
   DECLINED STATUS
========================================================= */

.tab-wrapper .cancelled-status-badge.declined {
    background: #f5c6cb;
    color: #721c24;
}


/* =========================================================
   EMPTY STATE
========================================================= */

.cancelled-empty-state {
    width: 100%;
    text-align: center;
    padding: 50px 20px;
}

.cancelled-empty-state i {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    margin: 0 auto 12px;
    font-size: 42px;
    color: #2e7d32;
    text-align: center;
}

.cancelled-empty-state h3 {
    margin: 0 0 6px;
    color: #333;
    font-size: 18px;
    text-align: center;
}

.cancelled-empty-state p {
    margin: 0;
    color: #888;
    font-size: 13px;
    text-align: center;
}

/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 768px) {

    .cancelled-table {
        min-width: 850px;
    }

    .cancelled-table th,
    .cancelled-table td {
        padding: 10px 8px;
    }

    .cancelled-equipment-cell {
        min-width: 170px;
    }

    .cancelled-equipment-cell img {
        width: 45px;
        height: 45px;
    }

    .cancelled-equipment-cell span {
        font-size: 12px;
    }
}

</style>


<div class="cancelled-table-container">

    <?php if (count($cancelledReservations) > 0): ?>

        <div class="cancelled-table-responsive">

            <table class="cancelled-table">

                <thead>
                    <tr>
                        <th>Equipment</th>
                        <th>Provider</th>
                        <th>Rental Date</th>
                        <th>Quantity</th>
                        <th>Total Payment</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($cancelledReservations as $row): ?>

                        <tr>

                            <!-- Equipment -->
                            <td>
                                <div class="cancelled-equipment-cell">

                                    <img
                                        src="/AnihubThesis/anihub_php/uploads/equipments/<?= htmlspecialchars($row['equipment_img']); ?>">
                                        alt="<?= htmlspecialchars($row['equipment_name']) ?>"
                                    >

                                    <span>
                                        <?= htmlspecialchars($row['equipment_name']) ?>
                                    </span>

                                </div>
                            </td>


                            <!-- Provider -->
                            <td>
                                <div class="cancelled-provider">

                                    <strong>
                                        <?= htmlspecialchars($row['provider_name']) ?>
                                    </strong>

                                </div>
                            </td>


                            <!-- Rental Date -->
                            <td>

                                <div class="cancelled-date">

                                    <span>
                                        <?= date('M d, Y', strtotime($row['start_date'])) ?>
                                    </span>

                                    <span class="cancelled-date-to">
                                        to
                                    </span>

                                    <span>
                                        <?= date('M d, Y', strtotime($row['end_date'])) ?>
                                    </span>

                                </div>

                            </td>


                            <!-- Quantity -->
                            <td>

                                <span class="cancelled-quantity">
                                    <?= htmlspecialchars($row['quantity']) ?>
                                </span>

                            </td>


                            <!-- Total Payment -->
                            <td>

                                <span class="cancelled-total">
                                    ₱<?= number_format((float)$row['total_price'], 2) ?>
                                </span>

                            </td>


                            <!-- Status -->
                            <td>

                                <span class="cancelled-status-badge <?= strtolower($row['status']) ?>">
                                    <?= htmlspecialchars($row['status']) ?>
                                </span>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <div class="cancelled-empty-state">

            <i class="fa-solid fa-ban"></i>

            <h3>No Cancelled Rentals</h3>

            <p>
                You don't have any cancelled or declined rental transactions.
            </p>

        </div>

    <?php endif; ?>

</div>

