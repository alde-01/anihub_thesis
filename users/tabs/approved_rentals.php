<?php

$stmt = $pdo->prepare("
    SELECT
        r.reservation_id,
        r.status,
        r.start_date,
        r.end_date,
        r.quantity,
        r.payment_status,
        r.extend_status,
        r.requested_end_date,

        ue.rental_price,
        ue.rentalrate_type,
        r.number_of_hectares,

        CASE
            WHEN LOWER(ue.rentalrate_type) = 'per hectare' THEN
                COALESCE(r.number_of_hectares, 0)
                * ue.rental_price
                * r.quantity

            WHEN LOWER(ue.rentalrate_type) = 'per day' THEN
                (DATEDIFF(r.end_date, r.start_date) + 1)
                * ue.rental_price
                * r.quantity

            WHEN LOWER(ue.rentalrate_type) = 'per hour' THEN
                TIMESTAMPDIFF(HOUR, r.start_date, r.end_date)
                * ue.rental_price
                * r.quantity

            ELSE
                ue.rental_price * r.quantity
        END AS total_price,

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
        AND r.status = 'Approved'
        AND r.end_date >= CURDATE()

    ORDER BY r.reservation_id DESC
");

$stmt->execute([$user_id]);

$approvedReservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

.reservation-card-approved {
    background: #d7e3f8;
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

.tab-wrapper .status.approved {
    display: inline-block;
    margin-top: 8px;
    padding: 4px 10px;
    border-radius: 10px;

    color: #004085;
    font-size: 10px;
    font-weight: 600;
    text-transform: uppercase;
}

.tab-wrapper .status.approved {
    background: #a8bbd0;

}

/* ========================= */

/* ======================================
   CARD ACTIONS
====================================== */

.card-right {
    margin-top: auto;
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 6px;
    padding-top: 10px;
}

.card-right button {
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 10px;
    font-weight: 600;
    transition: all 0.2s ease;
    white-space: nowrap;
}

/* Process Payment */
.payment-btn {
    background: #2e3b7d;
    color: #fff;
    padding: 7px 11px;
    font-size: 10px;
    font-weight: 600;
    border-radius: 6px;
    border: none;
    cursor: pointer;
    white-space: nowrap;
}

.payment-btn:hover {
    background: #1b215e;
    transform: translateY(-1px);
}

/* Receipt */
.receipt-btn {
    background: #5e73ad;
    color: #fff;
    padding: 7px 12px;
    border-radius: 6px;
}

.receipt-btn:hover {
    background: #5a648d;
    transform: translateY(-1px);
}

/* Extend */
.extend-btn {
    background: #061790;
    color: #fff;
    padding: 7px 12px;
    border-radius: 6px;
}

.extend-btn:hover {
    background: #1034d6;
    transform: translateY(-1px);
}

.card-right button:active {
    transform: scale(0.97);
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

.payment-btn {
    background: #2e3b7d;
    color: white;
    border: none;

    padding: 6px;
    font-size: 8px;
    font-weight: bolder;
    


    border-radius: 6px;
    cursor: pointer;

    width: auto;       /* remove stretching */

    margin-top: 0;
    white-space: nowrap;
}

.payment-btn:hover{
    background: #1b215e;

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

/* =====================================
   COMMON MODAL
===================================== */

.modal{
    display:none;
    position:fixed;
    inset:0;

    background:rgba(0,0,0,.55);

    justify-content:center;
    align-items:center;

    z-index:9999;

    animation:fadeIn .2s ease;
}

@keyframes fadeIn{
    from{opacity:0;}
    to{opacity:1;}
}

/* =====================================
   MODAL BOX
===================================== */

.modal-content{

    width:420px;
    max-width:95%;

    background:#fff;

    border-radius:15px;

    padding:25px;

    position:relative;

    box-shadow:0 15px 40px rgba(0,0,0,.25);

    animation:pop .25s ease;
}

@keyframes pop{

    from{
        opacity:0;
        transform:scale(.9);
    }

    to{
        opacity:1;
        transform:scale(1);
    }
}

.modal-content h2{

    margin:0 0 20px;

    color:#1b5e20;

    text-align:center;
}

/* =====================================
   CLOSE BUTTON
===================================== */

.close{

    position:absolute;

    top:15px;
    right:18px;

    font-size:26px;

    cursor:pointer;

    color:#777;

    transition:.2s;
}

.close:hover{
    color:#c62828;
}

/* =====================================
   PAYMENT OPTIONS
===================================== */

.payment-options{

    display:flex;
    flex-direction:column;

    gap:12px;

    margin:20px 0;
}

.payment-options label{

    display:flex;
    align-items:center;

    gap:12px;

    padding:12px 15px;

    border:1px solid #ddd;

    border-radius:10px;

    cursor:pointer;

    transition:.25s;
}

.payment-options label:hover{

    border-color:#2e7d32;

    background:#f3faf4;
}

.payment-options input[type=radio]{

    transform:scale(1.2);

    accent-color:#2e7d32;
}

/* =====================================
   ACTION BUTTONS
===================================== */

.modal-action{

    display:flex;

    justify-content:flex-end;

    gap:10px;

    margin-top:25px;
}

.modal-action button{

    border:none;

    border-radius:8px;

    padding:10px 20px;

    font-weight:bold;

    cursor:pointer;

    transition:.25s;
}

.modal-action button:first-child{

    background:#2e7d32;
    color:#fff;
}

.modal-action button:first-child:hover{

    background:#1b5e20;
}

.modal-action button:last-child{

    background:#e0e0e0;
    color:#333;
}

.modal-action button:last-child:hover{

    background:#cfcfcf;
}

/* ================================
   RECEIPT MODAL
================================ */
.modal-content.receipt {
    width:350px;
    max-width: 95%;

    background: #fff;
    border-radius: 15px;

    padding: 30px;

    box-shadow: 0 10px 30px rgba(0,0,0,.25);

    animation: receiptPop .25s ease;
}

@keyframes receiptPop{
    from{
        transform:scale(.9);
        opacity:0;
    }
    to{
        transform:scale(1);
        opacity:1;
    }
}

.modal-content.receipt h2{
    margin:0;
    text-align:center;
    color:#2e7d32;
    font-size:26px;
}

.receipt-title{
    display:block;
    text-align:center;
    color:#777;
    margin-top:8px;
    margin-bottom:20px;
    font-size:14px;
}

.modal-content.receipt hr{
    border:none;
    border-top:1px dashed #ccc;
    margin:18px 0;
}

.modal-content.receipt p{
    display:flex;
    justify-content:space-between;
    align-items:center;

    margin:10px 0;

    font-size:15px;
    color:#444;
}

.modal-content.receipt p strong{
    color:#222;
}

.modal-content.receipt p span{
    margin:0;
    text-align:right;
    display:inline;
    color:#2e7d32;
    font-weight:600;
}

.receipt-note{
    text-align:center !important;
    display:block !important;

    margin-top:20px !important;

    font-size:13px !important;
    color:#777 !important;
}

.modal-content.receipt button{

    width:100%;

    padding:12px;

    border:none;
    border-radius:8px;

    cursor:pointer;

    font-size:15px;
    font-weight:bold;

    transition:.25s;

    margin-top:12px;
}

.modal-content.receipt button:first-of-type{
    background:#2e7d32;
    color:#fff;
}

.modal-content.receipt button:first-of-type:hover{
    background:#1b5e20;
}

.modal-content.receipt button:last-of-type{
    background:#ececec;
    color:#333;
}

.modal-content.receipt button:last-of-type:hover{
    background:#dcdcdc;
}

.receipt-total{

    margin-top:20px!important;

    padding-top:15px;

    border-top:2px dashed #ccc;

    font-size:18px!important;

    font-weight:bold;
}

.receipt-total span{

    color:#2e7d32!important;

    font-size:22px;
}


/* =========================================================
   REQUEST EXTENSION MODAL
========================================================= */

.extension-modal-overlay {
    position: fixed;
    inset: 0;
    width: 100%;
    height: 100%;

    background: rgba(0, 0, 0, 0.58);

    display: none;

    align-items: center;
    justify-content: center;

    padding: 25px;

    z-index: 99999;
}

.extension-modal-overlay.show {
    display: flex;
}


/* =========================================================
   MODAL BOX
========================================================= */

.extension-modal {
    position: relative;

    width: 100%;
    max-width: 620px;

    max-height: 90vh;
    overflow-y: auto;

    background: #ffffff;

    border-radius: 18px;

    padding: 32px 38px 30px;

    box-shadow:
        0 20px 60px rgba(0, 0, 0, 0.25);

    animation: extensionModalShow 0.22s ease;
}


@keyframes extensionModalShow {

    from {
        opacity: 0;
        transform: translateY(-15px) scale(0.98);
    }

    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}


/* =========================================================
   CLOSE BUTTON
========================================================= */

.extension-close {
    position: absolute;

    top: 16px;
    right: 18px;

    width: 38px;
    height: 38px;

    border: none;

    background: transparent;

    color: #777;

    font-size: 18px;

    cursor: pointer;

    border-radius: 50%;

    display: flex;
    align-items: center;
    justify-content: center;

    transition: all 0.2s ease;
}

.extension-close:hover {
    background: #f1f7f2;
    color: #1b5e20;
}


/* =========================================================
   HEADER
========================================================= */

.extension-modal-header {
    margin-bottom: 20px;

    padding-right: 40px;
}

.extension-modal-header h2 {
    margin: 0;

    font-size: 28px;
    font-weight: 700;

    color: #171717;
}


/* =========================================================
   EQUIPMENT NAME
========================================================= */

.extension-equipment-name {
    font-size: 20px;
    font-weight: 700;

    color: #222;

    margin-bottom: 24px;
}


/* =========================================================
   LABEL
========================================================= */

.extension-label {
    display: block;

    font-size: 13px;
    font-weight: 600;

    color: #9a9f9b;

    margin-bottom: 6px;
}


/* =========================================================
   CURRENT INFORMATION
========================================================= */

.extension-info-grid {
    display: grid;

    grid-template-columns: 1fr 1fr;

    gap: 28px;

    margin-bottom: 22px;
}

.extension-info-item strong {
    display: block;

    font-size: 16px;
    font-weight: 700;

    color: #222;

    line-height: 1.4;
}


/* =========================================================
   REQUESTED NEW END
========================================================= */

.extension-requested-end {
    margin-bottom: 25px;

    padding: 14px 16px;

    background: #f4faf5;

    border-radius: 10px;

    border-left: 4px solid #2e7d32;
}

.extension-requested-end strong {
    display: block;

    font-size: 17px;
    font-weight: 700;

    color: #2e8b3c;

    line-height: 1.4;
}


/* =========================================================
   DATE / TIME
========================================================= */

.extension-input-grid {
    display: grid;

    grid-template-columns: 1fr 1fr;

    gap: 16px;

    margin-bottom: 24px;
}


.extension-input-box {
    position: relative;
}


.extension-input-box label {
    display: flex;

    align-items: center;

    gap: 8px;

    position: absolute;

    left: 18px;
    top: 50%;

    transform: translateY(-50%);

    color: #2e7d32;

    font-size: 14px;
    font-weight: 600;

    pointer-events: none;

    z-index: 1;
}


.extension-input-box input {
    width: 100%;

    height: 56px;

    border: 1.5px solid #a0a5a1;

    border-radius: 30px;

    background: #fff;

    color: #222;

    font-size: 14px;
    font-weight: 600;

    padding: 0 15px 0 90px;

    outline: none;

    cursor: pointer;

    transition: all 0.2s ease;
}


.extension-input-box input:hover {
    border-color: #2e7d32;
}


.extension-input-box input:focus {
    border-color: #2e7d32;

    box-shadow:
        0 0 0 3px rgba(46, 125, 50, 0.10);
}


/* =========================================================
   INFORMATION NOTE
========================================================= */

.extension-note {
    display: flex;

    align-items: flex-start;

    gap: 10px;

    margin-bottom: 27px;

    color: #8e938f;
}


.extension-note i {
    color: #2e7d32;

    font-size: 15px;

    margin-top: 3px;

    flex-shrink: 0;
}


.extension-note p {
    margin: 0;

    font-size: 13px;

    line-height: 1.55;

    font-weight: 500;
}


/* =========================================================
   ACTIONS
========================================================= */

.extension-actions {
    display: flex;

    justify-content: flex-end;

    align-items: center;

    gap: 12px;
}


.extension-cancel {
    border: none;

    background: transparent;

    color: #2e7d32;

    font-size: 15px;
    font-weight: 700;

    padding: 12px 20px;

    cursor: pointer;

    border-radius: 8px;

    transition: all 0.2s ease;
}


.extension-cancel:hover {
    background: #f1f8f2;
}


.extension-send {
    min-width: 180px;

    height: 50px;

    border: none;

    border-radius: 28px;

    background: #2e7d32;

    color: #fff;

    font-size: 15px;
    font-weight: 700;

    padding: 0 24px;

    cursor: pointer;

    box-shadow:
        0 4px 10px rgba(46, 125, 50, 0.22);

    transition: all 0.2s ease;
}


.extension-send:hover {
    background: #1b5e20;

    transform: translateY(-1px);

    box-shadow:
        0 6px 14px rgba(46, 125, 50, 0.28);
}


.extension-send:disabled {
    opacity: 0.65;

    cursor: not-allowed;

    transform: none;

    box-shadow: none;
}


.extension-send i {
    margin-right: 7px;
}


/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 700px) {

    .extension-modal-overlay {
        padding: 15px;
    }

    .extension-modal {
        max-width: 500px;

        max-height: 92vh;

        padding: 26px 22px 23px;

        border-radius: 16px;
    }

    .extension-modal-header h2 {
        font-size: 25px;
    }

    .extension-equipment-name {
        font-size: 18px;
    }

    .extension-info-grid {
        grid-template-columns: 1fr;

        gap: 15px;
    }

    .extension-input-grid {
        grid-template-columns: 1fr;

        gap: 12px;
    }

    .extension-actions {
        flex-direction: column-reverse;

        align-items: stretch;

        width: 100%;
    }

    .extension-cancel,
    .extension-send {
        width: 100%;
    }

}


/* =========================================================
   VERY SMALL MOBILE
========================================================= */

@media (max-width: 400px) {

    .extension-modal {
        padding: 23px 17px 20px;
    }

    .extension-modal-header h2 {
        font-size: 23px;
    }

    .extension-equipment-name {
        font-size: 17px;
    }

    .extension-info-item strong {
        font-size: 15px;
    }

    .extension-input-box input {
        height: 52px;

        padding-left: 80px;

        font-size: 13px;
    }

}

/* Keep SweetAlert above the custom Extend modal */
.swal2-container {
    z-index: 99999 !important;
}
</style>

<div class="reservation-cards-container">

<?php if(count($approvedReservations) > 0): ?>

<?php foreach($approvedReservations as $row): ?>

<div class="reservation-card-approved">

    <div class="card-left">

        <img
            src="../uploads/equipments/<?= htmlspecialchars($row['equipment_img']) ?>"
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

            <span class="status approved">
                Approved
            </span>

        </div>

    </div>

    <div class="card-right">

        <?php if (empty($row['payment_method'])): ?>

            <button
                class="payment-btn"
                onclick='processPayment(<?= json_encode($row) ?>)'>
                Process Payment
            </button>

        <?php else: ?>

            <button
                class="receipt-btn"
                onclick='showReceipt(<?= json_encode($row) ?>)'>
                Receipt
            </button>

            <button
                class="extend-btn"
                onclick='showExtendModal(<?= json_encode($row) ?>)'>
                Extend
            </button>

        <?php endif; ?>

    </div>

</div>

<?php endforeach; ?>

<?php else: ?>

<div class="empty-state">

    <i class="fa-solid fa-circle-check"></i>

    <h3>No Approved Rentals</h3>

    <p>
        You don't have any approved rentals.
    </p>

</div>

<?php endif; ?>

</div>


<!-- PAYMENT MODAL -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">

            <span class="close" onclick="closePaymentModal()">&times;</span>

            <h2>Select Payment Method</h2>

            <div>

                <input type="hidden" name="reservation_id" id="reservationId">

                <div class="payment-options">

                    <label>
                        <input type="radio" name="payment_method" value="Cash" required>
                        Cash
                    </label>

                    <label>
                        <input type="radio" name="payment_method" value="Online Payment">
                        Online Payment
                    </label>

                </div>

                <div class="modal-action">
                    <button onclick="continuePayment()">
                        Continue
                    </button>

                    <button type="button" onclick="closePaymentModal()">
                        Cancel
                    </button>
                </div>

            </div>

        </div>
    </div>

    <div id="receiptModal" class="modal">

        <div class="modal-content receipt" id="receiptContent">
            <h2>
                <i class="fa-solid fa-receipt"></i>
                AniHub
            </h2>

            <span class="receipt-title">
                Equipment Rental Receipt
            </span>

            <hr>

            <p>
                <strong>Renter:</strong>
                <span id="receiptCustomer"></span>
            </p>

            <p>
                <strong>Equipment:</strong>
                <span id="receiptEquipment"></span>
            </p>

            <p>
                <strong>Quantity:</strong>
                <span id="receiptQuantity"></span>
            </p>

            <p>
                <strong>Rental Date:</strong>
                <span id="receiptStart"></span>
            </p>

            <p>
                <strong>Return Date:</strong>
                <span id="receiptEnd"></span>
            </p>

            <p>
                <strong>Provider:</strong>
                <span id="receiptProvider"></span>
            </p>

            <p>
                <strong>Payment Method:</strong>
                <span id="receiptPaymentMethod"></span>
            </p>

            <p>
                <strong>Payment Date:</strong>
                <span id="receiptPaymentDate"></span>
            </p>

            <p>
                <strong>Payment Status:</strong>
                <span id="receiptPaymentStatus"></span>
            </p>

            <p class="receipt-total">
                <strong>Total Amount</strong>
                <span>₱<span id="receiptTotal"></span></span>
            </p>

            <hr>

            <p class="receipt-note">
                This serves as proof of payment for your equipment rental.
            </p>

            <button id="receiptActionBtn">
                Download PDF
            </button>

            <button
                type="button"
                class="no-pdf"
                onclick="closeReceiptModal()">

                Close

            </button>

        </div>

    </div>

<!-- =========================================================
     REQUEST EXTENSION MODAL
========================================================= -->

<div id="extendModal" class="extension-modal-overlay">

    <div class="extension-modal">

        <!-- CLOSE -->
        <button
            type="button"
            class="extension-close"
            onclick="closeExtendModal()"
            aria-label="Close"
        >
            <i class="fas fa-times"></i>
        </button>


        <!-- HEADER -->
        <div class="extension-modal-header">

            <h2>
                Request Extension
            </h2>

        </div>


        <!-- EQUIPMENT -->
        <div
            class="extension-equipment-name"
            id="extendEquipmentName"
        >
            Equipment
        </div>


        <!-- CURRENT RENTAL INFORMATION -->
        <div class="extension-info-grid">

            <div class="extension-info-item">

                <span class="extension-label">
                    Start (unchanged)
                </span>

                <strong id="extendStartDate">
                    -
                </strong>

            </div>


            <div class="extension-info-item">

                <span class="extension-label">
                    Current end
                </span>

                <strong id="currentEndDate">
                    -
                </strong>

            </div>

        </div>


        <!-- REQUESTED NEW END -->
        <div class="extension-requested-end">

            <span class="extension-label">
                Requested new end
            </span>

            <strong id="requestedNewEnd">
                Select a new date and time
            </strong>

        </div>


        <!-- HIDDEN RESERVATION ID -->
        <input
            type="hidden"
            id="extendReservationId"
        >


        <!-- DATE / TIME -->
        <div class="extension-input-grid">

            <!-- DATE -->
            <div class="extension-input-box">

                <label for="extendDate">

                    <i class="fas fa-calendar"></i>

                    Date

                </label>

                <input
                    type="date"
                    id="extendDate"
                    onchange="updateRequestedEnd()"
                >

            </div>


            <!-- TIME -->
            <div class="extension-input-box">

                <label for="extendTime">

                    <i class="far fa-clock"></i>

                    Time

                </label>

                <input
                    type="time"
                    id="extendTime"
                    onchange="updateRequestedEnd()"
                >

            </div>

        </div>


        <!-- INFORMATION -->
        <div class="extension-note">

            <i class="fas fa-info-circle"></i>

            <p>
                The equipment provider must approve this request
                before the new return time takes effect.
                Any additional rental payment will be settled
                directly with the equipment provider.
            </p>

        </div>


        <!-- ACTIONS -->
        <div class="extension-actions">

            <button
                type="button"
                class="extension-cancel"
                onclick="closeExtendModal()"
            >
                Cancel
            </button>


            <button
                type="button"
                class="extension-send"
                onclick="submitExtension()"
            >
                <i class="fas fa-paper-plane"></i>
                Send Request
            </button>

        </div>

    </div>

</div>


<script>
    let selectedReservation = null;

        function processPayment(data) {

            selectedReservation = data;

            document.getElementById("paymentModal")
                .style.display = "flex";
        }

        function closePaymentModal() {
            document.getElementById('paymentModal').style.display = 'none';
        }

        window.addEventListener("click", function(event){

            if(event.target === document.getElementById("paymentModal")){
                closePaymentModal();
            }

            if(event.target === document.getElementById("receiptModal")){
                closeReceiptModal();
            }

        });

        function continuePayment() {
            const selected = document.querySelector(
                'input[name="payment_method"]:checked'
            );

            if (!selected) {
                alert("Please select a payment method.");
                return;
            }

            // Save the selected payment method
            selectedReservation.payment_method = selected.value;

            if (selected.value === "Online Payment") {

                window.location.href =
                    "../php/renter/paymongo_checkout.php?reservation_id=" +
                    selectedReservation.reservation_id;

            } else if (
                selected.value === "Cash"
            ) {

                // Hide the payment modal
                document.getElementById("paymentModal").style.display = "none";

                // Temporary values for the receipt preview
                selectedReservation.payment_status = "Pending";
                selectedReservation.payment_date = new Date().toLocaleDateString();

                // Show receipt in confirmation mode
                showReceipt(selectedReservation, true);

            }

        }

        function showReceipt(data, isConfirm = false) {

            document.getElementById("receiptCustomer").textContent =
                <?= json_encode($userName) ?>;

            document.getElementById("receiptEquipment").textContent =
                data.equipment_name;

            document.getElementById("receiptQuantity").textContent =
                data.quantity;

            document.getElementById("receiptStart").textContent =
                data.start_date;

            document.getElementById("receiptEnd").textContent =
                data.end_date;

            document.getElementById("receiptProvider").textContent =
                data.provider_name;

            document.getElementById("receiptPaymentMethod").textContent =
                data.payment_method ?? "-";

            document.getElementById("receiptPaymentDate").textContent =
                data.payment_date ?? "-";

            document.getElementById("receiptPaymentStatus").textContent =
                data.payment_status ?? "Pending";

            document.getElementById("receiptTotal").textContent =
                parseFloat(
                    data.amount ?? data.total_price
                ).toLocaleString("en-PH", {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });

            const actionBtn =
                document.getElementById("receiptActionBtn");

            if (isConfirm) {

                actionBtn.textContent = "Confirm";

                actionBtn.onclick = function () {
                    confirmPayment(data);
                };

            } else {

                actionBtn.textContent = "Download PDF";

                actionBtn.onclick = function () {
                    downloadReceiptPDF(data);
                };

            }

            document.getElementById("receiptModal")
                .style.display = "flex";
        }

    async function downloadReceiptPDF(data) {

    const receipt = document.getElementById("receiptContent");

    try {

        // ==========================================
        // CREATE COPY OF RECEIPT
        // ==========================================

        const receiptClone = receipt.cloneNode(true);


        // ==========================================
        // REMOVE BUTTONS
        // ==========================================

        receiptClone.querySelectorAll("button").forEach(button => {
            button.remove();
        });


        // ==========================================
        // MAKE SURE ICON APPEARS IN PDF
        // ==========================================

        const icon = receiptClone.querySelector(
            ".fa-receipt"
        );

        if (icon) {

            const receiptIcon =
                document.createElement("span");

            receiptIcon.innerHTML = "🧾";

            receiptIcon.style.fontSize = "28px";
            receiptIcon.style.marginRight = "8px";

            icon.replaceWith(receiptIcon);

        }


        // ==========================================
        // PREPARE RECEIPT FOR CAPTURE
        // ==========================================

        receiptClone.style.position = "fixed";
        receiptClone.style.left = "-9999px";
        receiptClone.style.top = "0";

        receiptClone.style.display = "block";
        receiptClone.style.width = "350px";
        receiptClone.style.maxWidth = "none";

        receiptClone.style.background = "#ffffff";


        document.body.appendChild(receiptClone);


        // Wait for rendering
        await new Promise(resolve =>
            setTimeout(resolve, 200)
        );


        // ==========================================
        // CAPTURE RECEIPT
        // ==========================================

        const canvas = await html2canvas(receiptClone, {

            scale: 2,

            useCORS: true,

            backgroundColor: "#ffffff",

            width: receiptClone.scrollWidth,

            height: receiptClone.scrollHeight

        });


        // Remove temporary copy
        document.body.removeChild(receiptClone);


        // ==========================================
        // CREATE PDF
        // ==========================================

        const { jsPDF } = window.jspdf;

        const pdf = new jsPDF({

            orientation: "portrait",

            unit: "mm",

            format: "a4"

        });


        const pageWidth =
            pdf.internal.pageSize.getWidth();

        const pageHeight =
            pdf.internal.pageSize.getHeight();


        // Small receipt size
        let imgWidth = 90;

        let imgHeight =
            (canvas.height * imgWidth) /
            canvas.width;


        // Keep it on one paper
        const maxHeight =
            pageHeight - 40;


        if (imgHeight > maxHeight) {

            imgHeight = maxHeight;

            imgWidth =
                (canvas.width * imgHeight) /
                canvas.height;

        }


        // Center receipt
        const x =
            (pageWidth - imgWidth) / 2;

        const y =
            (pageHeight - imgHeight) / 2;


        // Add image to PDF
        pdf.addImage(

            canvas.toDataURL("image/png"),

            "PNG",

            x,

            y,

            imgWidth,

            imgHeight

        );


        // ==========================================
        // DOWNLOAD
        // ==========================================

        pdf.save(
            "AniHub_Receipt_" +
            data.reservation_id +
            ".pdf"
        );


    } catch (error) {

        console.error("PDF Error:", error);

        alert("Unable to generate PDF receipt.");

    }

}

        function closeReceiptModal() {
            document.getElementById('receiptModal').style.display = 'none';
        }


        function confirmPayment(data){

            fetch("../php/renter/save_manual_payment.php",{

                method:"POST",

                headers:{
                    "Content-Type":"application/json"
                },

                body:JSON.stringify({

                    reservation_id:data.reservation_id,
                    payment_method:data.payment_method

                })

            })
            .then(response => response.json())
            .then(result => {

                if(result.success){

                    // Close modals
                    closeReceiptModal();
                    closePaymentModal();

                    Swal.fire({
                        icon: "success",
                        title: "Payment Submitted",
                        text: "Your payment has been submitted."
                    }).then(() => {

                        location.reload();

                    });

                }else{

                    Swal.fire({
                        icon:"error",
                        title:"Error",
                        text:result.message
                    });

                }

            })
            .catch(error => {

                console.error(error);

            });

        }


/* =========================================================
   EXTEND RENTAL
========================================================= */

let selectedExtension = null;


/* =========================================================
   OPEN EXTENSION MODAL
========================================================= */

function showExtendModal(row) {

    const modal = document.getElementById('extendModal');

    if (!row || !row.reservation_id) {
        Swal.fire({
            icon: 'error',
            title: 'Unable to Extend',
            text: 'Reservation information is missing.',
            confirmButtonColor: '#2e7d32'
        });
        return;
    }

    selectedExtension = row;

    const reservationId = row.reservation_id;
    const equipmentName = row.equipment_name || 'Equipment';
    const startDate = row.start_date;
    const currentEndDate = row.end_date;

    /* -----------------------------------------
       Set hidden reservation ID
    ----------------------------------------- */

    document.getElementById('extendReservationId').value =
        reservationId;


    /* -----------------------------------------
       Equipment name
    ----------------------------------------- */

    document.getElementById('extendEquipmentName').textContent =
        equipmentName;


    /* -----------------------------------------
       Start date
    ----------------------------------------- */

    document.getElementById('extendStartDate').textContent =
        formatExtensionDate(startDate);


    /* -----------------------------------------
       Current end date
    ----------------------------------------- */

    document.getElementById('currentEndDate').textContent =
        formatExtensionDate(currentEndDate);


    /* -----------------------------------------
       Reset requested end
    ----------------------------------------- */

    document.getElementById('requestedNewEnd').textContent =
        'Select a new date and time';


    /* -----------------------------------------
       Clear inputs
    ----------------------------------------- */

    const dateInput = document.getElementById('extendDate');
    const timeInput = document.getElementById('extendTime');

    dateInput.value = '';
    timeInput.value = '';


    /* -----------------------------------------
       Set minimum date

       The selected date cannot be earlier
       than the current rental end date.
    ----------------------------------------- */

    const currentDate = parseMySQLDate(currentEndDate);

    if (currentDate) {

        const year = currentDate.getFullYear();

        const month = String(
            currentDate.getMonth() + 1
        ).padStart(2, '0');

        const day = String(
            currentDate.getDate()
        ).padStart(2, '0');

        dateInput.min =
            `${year}-${month}-${day}`;
    }


    /* -----------------------------------------
       Show modal
    ----------------------------------------- */

    modal.classList.add('show');

    document.body.classList.add(
        'extend-modal-open'
    );
}


/* =========================================================
   CLOSE EXTENSION MODAL
========================================================= */

function closeExtendModal() {

    const modal =
        document.getElementById('extendModal');

    modal.classList.remove('show');

    document.body.classList.remove(
        'extend-modal-open'
    );

    selectedExtension = null;
}


/* =========================================================
   PARSE MYSQL DATETIME

   Converts:
   2026-10-02 12:30:00

   into JavaScript Date
========================================================= */

function parseMySQLDate(dateString) {

    if (!dateString) {
        return null;
    }

    const parsed =
        new Date(
            dateString.replace(' ', 'T')
        );

    if (isNaN(parsed.getTime())) {
        return null;
    }

    return parsed;
}


/* =========================================================
   FORMAT DATE

   Example:
   Oct 2, 2026, 12:30 PM
========================================================= */

function formatExtensionDate(dateString) {

    if (!dateString) {
        return '-';
    }

    const date =
        parseMySQLDate(dateString);

    if (!date) {
        return dateString;
    }

    return date.toLocaleString(
        'en-US',
        {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
            hour: 'numeric',
            minute: '2-digit'
        }
    );
}


/* =========================================================
   UPDATE REQUESTED END DISPLAY
========================================================= */

function updateRequestedEnd() {

    const date =
        document.getElementById('extendDate').value;

    const time =
        document.getElementById('extendTime').value;

    const display =
        document.getElementById('requestedNewEnd');

    if (!date || !time) {

        display.textContent =
            'Select a new date and time';

        display.style.color =
            '#999';

        return;
    }

    const requested =
        `${date} ${time}:00`;

    /* -----------------------------------------
       Validate against current end
    ----------------------------------------- */

    if (selectedExtension) {

        const currentEnd =
            parseMySQLDate(
                selectedExtension.end_date
            );

        const requestedDate =
            parseMySQLDate(requested);

        if (
            currentEnd &&
            requestedDate &&
            requestedDate <= currentEnd
        ) {

            display.textContent =
                'New end must be later than current end';

            display.style.color =
                '#c62828';

            return;
        }
    }

    display.textContent =
        formatExtensionDate(requested);

    display.style.color =
        '#2e8b3c';
}


async function submitExtension() {

    if (!selectedExtension) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'No reservation selected.',
            confirmButtonColor: '#2e7d32'
        });
        return;
    }

    const reservationId =
        document.getElementById('extendReservationId').value;

    const date =
        document.getElementById('extendDate').value;

    const time =
        document.getElementById('extendTime').value;

    /* ==========================================
       VALIDATE INPUTS
    ========================================== */

    if (!reservationId) {
        Swal.fire({
            icon: 'error',
            title: 'Missing Reservation',
            text: 'Reservation ID is missing.',
            confirmButtonColor: '#2e7d32'
        });
        return;
    }

    if (!date || !time) {
        Swal.fire({
            icon: 'warning',
            title: 'Incomplete Request',
            text: 'Please select both a new date and time.',
            confirmButtonColor: '#2e7d32'
        });
        return;
    }

    /* ==========================================
       CREATE DATETIME
    ========================================== */

    const requestedEndDate = `${date} ${time}:00`;

    /* ==========================================
       VALIDATE AGAINST CURRENT END
    ========================================== */

    const currentEnd =
        parseMySQLDate(selectedExtension.end_date);

    const requestedEnd =
        parseMySQLDate(requestedEndDate);

    if (!requestedEnd) {
        Swal.fire({
            icon: 'error',
            title: 'Invalid Date',
            text: 'The selected date and time is invalid.',
            confirmButtonColor: '#2e7d32'
        });
        return;
    }

    if (currentEnd && requestedEnd <= currentEnd) {

        Swal.fire({
            icon: 'warning',
            title: 'Invalid Extension Time',
            text: 'The new return date and time must be later than the current return date and time.',
            confirmButtonColor: '#2e7d32'
        });

        return;
    }

    /* ==========================================
       CONFIRM
    ========================================== */

    const confirmation = await Swal.fire({

        icon: 'question',

        title: 'Send Extension Request?',

        html: `
            <div style="text-align:center;">

                <p style="margin-bottom:6px;">
                    Current return:
                </p>

                <strong>
                    ${formatExtensionDate(selectedExtension.end_date)}
                </strong>

                <p style="margin:15px 0 6px;">
                    Requested new return:
                </p>

                <strong style="color:#2e7d32;">
                    ${formatExtensionDate(requestedEndDate)}
                </strong>

            </div>
        `,

        showCancelButton: true,

        confirmButtonText: 'Send Request',

        cancelButtonText: 'Cancel',

        confirmButtonColor: '#2e7d32',

        cancelButtonColor: '#777'

    });

    if (!confirmation.isConfirmed) {
        return;
    }

    /* ==========================================
       BUTTON
    ========================================== */

    const sendButton =
        document.querySelector('.extension-send');

    if (sendButton) {

        sendButton.disabled = true;

        sendButton.innerHTML =
            '<i class="fas fa-spinner fa-spin"></i> Sending...';
    }

    /* ==========================================
       SEND REQUEST
    ========================================== */

    try {

    const response = await fetch(
        '../php/renter/request_extension.php',
        {
            method: 'POST',

            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },

            body: JSON.stringify({
                reservation_id: parseInt(reservationId, 10),
                requested_end_date: requestedEndDate
            })
        }
    );

    const responseText = await response.text();

    console.log(
        'request_extension.php HTTP:',
        response.status
    );

    console.log(
        'request_extension.php RESPONSE:',
        responseText
    );

    let result;

    try {
        result = JSON.parse(responseText);
    } catch (jsonError) {

        console.error(
            'PHP returned invalid JSON:',
            responseText
        );

        throw new Error(
            'The PHP server returned an invalid response. Open the browser console to see the actual error.'
        );
    }

    if (result.success) {

        closeExtendModal();

        await Swal.fire({
            icon: 'success',
            title: 'Request Sent',
            text: 'Your extension request has been sent to the equipment provider.',
            confirmButtonColor: '#2e7d32'
        });

        location.reload();

        return;
    }

    Swal.fire({
        icon: 'error',
        title: 'Request Failed',
        text: result.message || 'Unable to submit the extension request.',
        confirmButtonColor: '#2e7d32'
    });

} catch (error) {

    console.error(
        'Extension Request Error:',
        error
    );

    Swal.fire({
        icon: 'error',
        title: 'Request Error',
        text: error.message || 'Unable to submit the extension request.',
        confirmButtonColor: '#2e7d32'
    });

} finally {

    if (sendButton) {

        sendButton.disabled = false;

        sendButton.innerHTML =
            '<i class="fas fa-paper-plane"></i> Send Request';
    }
}
}

/* =========================================================
   CLOSE WHEN CLICKING OUTSIDE
========================================================= */

document.addEventListener(
    'click',
    function(event) {

        const modal =
            document.getElementById(
                'extendModal'
            );

        if (
            event.target === modal
        ) {

            closeExtendModal();
        }
    }
);



</script>