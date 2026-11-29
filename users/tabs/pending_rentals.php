<?php

$stmt = $pdo->prepare("

    SELECT

        /* =========================
           RESERVATION
        ========================= */

        r.reservation_id,
        r.status,
        r.start_date,
        r.end_date,
        r.quantity,
        r.payment_status,
        r.return_status,

        /* =========================
           RENTAL PRICE
        ========================= */

        ue.rental_price,

        (r.quantity * ue.rental_price) AS total_price,

        /* =========================
           EQUIPMENT
        ========================= */

        e.equipment_id,
        e.equipment_name,
        e.equipment_img,
        e.category,
        e.model,
        e.brand,

        /* =========================
           PROVIDER
        ========================= */

        TRIM(CONCAT_WS(' ',
            NULLIF(u.firstname, ''),
            NULLIF(u.middlename, ''),
            NULLIF(u.lastname, ''),
            NULLIF(u.suffix, '')
        )) AS provider_name,

        /* =========================
           PROVIDER ADDRESS
        ========================= */

        TRIM(CONCAT_WS(', ',
            NULLIF(u.barangay, ''),
            NULLIF(u.municipality, ''),
            NULLIF(u.province, '')
        )) AS provider_address,

        u.contact_no,
        u.email

    FROM reservation r

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    INNER JOIN equipment e
        ON ue.equipment_id = e.equipment_id

    INNER JOIN `user` u
        ON ue.user_id = u.user_id

    WHERE r.user_id = ?
      AND r.status = 'Pending'

    ORDER BY r.reservation_id DESC

");

$stmt->execute([$user_id]);

$pendingReservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<style>
/* ======================================
   RESERVATION CARDS
====================================== */

.reservation-cards-container {
    display: grid;
    grid-template-columns: repeat(8, 1fr);
    gap: 12px;
    margin-top: 20px;
}

/* ========================= */

.reservation-card-pending {
    background: #fafacd;
    border-radius: 10px;
    padding: 10px;

    display: flex;
    flex-direction: column;

    min-height: 340px;

    box-shadow: 0 2px 8px rgba(0,0,0,.08);
}

.reservation-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, .15);
}

/* ========================= */

.card-left {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
}

.card-left img {
    width: 95px;
    height: 95px;
    object-fit: cover;
    border-radius: 8px;
    border: #1b5e20 solid 1px;
    margin-bottom: 10px;
}

/* ========================= */

.equipment-info {
    width: 100%;
}

.equipment-info h3 {
    margin: 0 0 8px;
    color: #1b5e20;
    font-size: 13px;
    font-weight: 600;
    line-height: 1.3;

    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.equipment-info p {
    margin: 3px 0;
    font-size: 11px;
    color: #555;
    margin-left: 30px;
    line-height: 1.4;
    text-align: left;
}

/* ========================= */

.tab-wrapper .status.pending {
    display: inline-block;
    margin-top: 8px;
    padding: 4px 10px;
    border-radius: 10px;

    color: #d0bc06;
    font-size: 10px;
    font-weight: 600;
    text-transform: uppercase;
}

.tab-wrapper .status.pending {
    background: #ded1a6;

}


/* ========================= */

.card-right {
    margin-top: auto;          /* Pushes to bottom */
    display: flex;
    justify-content: flex-end; /* Pushes buttons to the right */
    align-items: center;
    gap: 6px;
}

.card-right button {
    padding: 7px 14px;

    border: none;
    border-radius: 6px;

    cursor: pointer;

    font-size: 11px;
    font-weight: 600;

    transition: .2s;

    width: auto; /* Don't use width:100% */
}

/* ========================= */

.cancel-btn {
    width: auto;
    background: #c62828;
    color: white;
}

.cancel-btn:hover {
    background: #8e0000;
}

/* ======================================
   EMPTY STATE
====================================== */

.empty-state {
    grid-column: 1 / -1;

    background: white;
    padding: 60px;

    text-align: center;

    border-radius: 10px;

    box-shadow: 0 2px 8px rgba(0,0,0,.08);
}

.empty-state i {
    font-size: 55px;
    color: #ccc;
    margin-bottom: 15px;
}

.empty-state h3 {
    color: #2e7d32;
    margin-bottom: 10px;
}

.empty-state p {
    color: #666;
}

/* ======================================
   RESPONSIVE
====================================== */

@media (max-width: 1800px) {
    .reservation-cards-container {
        grid-template-columns: repeat(6, 1fr);
    }
}

@media (max-width: 1600px) {
    .reservation-cards-container {
        grid-template-columns: repeat(5, 1fr);
    }
}

@media (max-width: 1400px) {
    .reservation-cards-container {
        grid-template-columns: repeat(4, 1fr);
    }
}

@media (max-width: 1100px) {
    .reservation-cards-container {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 768px) {
    .reservation-cards-container {
        grid-template-columns: repeat(2, 1fr);
    }

    .reservation-card {
        min-height: 300px;
    }
}

@media (max-width: 500px) {
    .reservation-cards-container {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="reservation-cards-container">

<?php if(count($pendingReservations) > 0): ?>

    <?php foreach($pendingReservations as $row): ?>

        <div class="reservation-card-pending">

            <div class="card-left">

                <img
                    src="/AnihubThesis/anihub_php/uploads/equipments/<?= htmlspecialchars($row['equipment_img']); ?>">
                    alt="<?= htmlspecialchars($row['equipment_name']) ?>">

                <div class="equipment-info">

                    <h3><?= htmlspecialchars($row['equipment_name']) ?></h3>

                    <p>
                        Provider:
                        <strong><?= htmlspecialchars($row['provider_name']) ?></strong>
                    </p>

                    <p>
                        Rental Date:
                        <?= htmlspecialchars($row['start_date']) ?>
                        to
                        <?= htmlspecialchars($row['end_date']) ?>
                    </p>

                    <p>
                        Quantity:
                        <?= $row['quantity'] ?>
                    </p>

                    <p>
                        Total Payment:
                        ₱<?= number_format($row['total_price'],2) ?>
                    </p>

                    <span class="status pending">
                        Pending
                    </span>

                </div>

            </div>

            <div class="card-right">

                <button
                    class="cancel-btn"
                    onclick="cancelReservation(<?= $row['reservation_id'] ?>)">

                    Cancel

                </button>

            </div>

        </div>

    <?php endforeach; ?>

<?php else: ?>

<div class="empty-state">

    <i class="fa-solid fa-clock"></i>

    <h3>No Pending Rentals</h3>

    <p>
        You don't have any pending rental requests.
    </p>

</div>

<?php endif; ?>

</div>

<script>
function cancelReservation(reservationId){

    Swal.fire({

        title: "Cancel Reservation?",

        text: "Are you sure you want to cancel this reservation?",

        icon: "warning",

        showCancelButton: true,

        confirmButtonText: "Yes",

        cancelButtonText: "No",

        confirmButtonColor: "#c62828",

        cancelButtonColor: "#2e7d32"

    }).then((result)=>{

        if(result.isConfirmed){

            window.location.href =
                "../php/renter/cancel_reservation.php?reservation_id="
                + reservationId;

        }

    });

}
</script>