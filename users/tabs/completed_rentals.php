<?php

$stmt = $pdo->prepare("
    SELECT
        r.reservation_id,
        r.status,
        r.return_status,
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

        -- Provider full name
        TRIM(CONCAT_WS(' ',
            NULLIF(u.firstname, ''),
            NULLIF(u.middlename, ''),
            NULLIF(u.lastname, ''),
            NULLIF(u.suffix, '')
        )) AS provider_name,

        -- Provider address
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
        AND r.payment_status = 'Paid'
        AND r.end_date < CURDATE()

    ORDER BY r.reservation_id DESC
");

$stmt->execute([$user_id]);

$completedReservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<style>
/* =========================================================
   COMPLETED RENTALS - TABLE
========================================================= */

.reservation-table-container {
    width: 100%;
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    border: 1px solid #e5e5e5;
}

.table-responsive {
    width: 100%;
    overflow-x: auto;
}

.reservation-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: auto;
}

.reservation-table thead {
    background: #f4f8f4;
}

.reservation-table th {
    padding: 14px 12px;
    text-align: left;
    font-size: 12px;
    font-weight: 700;
    color: #355b38;
    border-bottom: 2px solid #dce8dc;
    white-space: nowrap;
}

.reservation-table td {
    padding: 13px 12px;
    font-size: 13px;
    color: #444;
    border-bottom: 1px solid #eeeeee;
    vertical-align: middle;
}

.reservation-table tbody tr {
    transition: background 0.15s ease;
}

.reservation-table tbody tr:hover {
    background: #f9fcf9;
}

.reservation-table tbody tr:last-child td {
    border-bottom: none;
}


/* =========================================================
   EQUIPMENT
========================================================= */

.equipment-cell {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 180px;
}

.equipment-thumb {
    width: 52px;
    height: 52px;
    object-fit: cover;
    border-radius: 7px;
    border: 1px solid #ddd;
    flex-shrink: 0;
}

.equipment-name {
    font-weight: 700;
    color: #285b2b;
    line-height: 1.3;
}


/* =========================================================
   DATE
========================================================= */

.date-cell {
    display: flex;
    flex-direction: column;
    gap: 2px;
    white-space: nowrap;
}

.date-separator {
    font-size: 10px;
    color: #999;
}


/* =========================================================
   QUANTITY
========================================================= */

.quantity-cell {
    text-align: center;
    font-weight: 700;
}


/* =========================================================
   PAYMENT
========================================================= */

.payment-amount {
    color: #256428;
    white-space: nowrap;
}


/* =========================================================
   STATUS
========================================================= */

.reservation-table .status {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.reservation-table .status.completed {
    background: #e8f5e9;
    color: #2e7d32;
}


/* =========================================================
   ACTION BUTTONS
========================================================= */

.action-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    min-width: 190px;
}

.table-action {
    border: none;
    border-radius: 5px;
    padding: 6px 9px;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    white-space: nowrap;
    transition: 0.2s ease;
}

.table-action i {
    font-size: 10px;
}


/* Receipt */
.reservation-table .receipt-btn {
    background: #eef5ee;
    color: #256428;
}

.reservation-table .receipt-btn:hover {
    background: #dcebdc;
}


/* Return */
.reservation-table .return-button {
    background: #fff3cd;
    color: #856404;
}

.reservation-table .return-button:hover {
    background: #ffe69c;
}


/* Rating */
.reservation-table .rate-btn {
    background: #e8f5e9;
    color: #2e7d32;
}

.reservation-table .rate-btn:hover {
    background: #d4ead5;
}


/* =========================================================
   EMPTY STATE
========================================================= */

.empty-state {
    text-align: center;
    padding: 50px 20px;
}

.empty-state i {
    font-size: 42px;
    color: #2e7d32;
    margin-bottom: 12px;
}

.empty-state h3 {
    margin: 0 0 6px;
    color: #333;
    font-size: 18px;
}

.empty-state p {
    margin: 0;
    color: #888;
    font-size: 13px;
}

.modal{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,.5);
    justify-content:center;
    align-items:center;
    z-index:9999;
}

.modal-content{
    background:#fff;
    border-radius:12px;
    padding:25px;
    width:500px;
    max-width:95%;
    position:relative;
}

.close{
    position:absolute;
    top:12px;
    right:18px;
    cursor:pointer;
    font-size:28px;
}

.rating-modal{

    width:500px;
    max-width:95%;

}

.rating-modal h2{

    color:#2e7d32;
    text-align:center;
    margin-bottom:8px;

}

.rating-modal h3{

    text-align:center;
    margin-bottom:20px;
    color:#555;

}

.star-rating{

    display:flex;
    justify-content:center;
    gap:10px;

    margin:20px 0;

}

.star{

    font-size:34px;
    color:#ccc;

    cursor:pointer;

    transition:.2s;

}

.star:hover{

    transform:scale(1.15);

}

.star.active{

    color:#ffc107;

}

#review{

    width:100%;
    height:120px;

    padding:12px;

    border:1px solid #ccc;
    border-radius:8px;

    resize:none;

    font-size:14px;

    box-sizing:border-box;

}

.submit-rating{

    width:100%;

    margin-top:20px;

    padding:12px;

    border:none;
    border-radius:8px;

    background:#2e7d32;
    color:#fff;

    font-size:15px;
    font-weight:bold;

    cursor:pointer;

}

.submit-rating:hover{

    background:#1b5e20;

}

#viewStars{
    display:flex;
    justify-content:center;
    margin:20px 0;
    gap:8px;
}

#viewStars .fa-star{
    font-size:34px;
}

#viewStars .checked{
    color:#ffc107;
}

#viewStars .unchecked{
    color:#ccc;
}

/* ======================================
   RESPONSIVE
====================================== */

@media (max-width: 768px) {

    .reservation-table {
        min-width: 900px;
    }

    .reservation-table th,
    .reservation-table td {
        padding: 10px 8px;
    }

    .equipment-thumb {
        width: 45px;
        height: 45px;
    }

    .equipment-name {
        font-size: 12px;
    }

    .action-buttons {
        min-width: 180px;
    }
}


/* Returned Status */
.reservation-table .returned-status {
    background: #e8f5e9;
    color: #2e7d32;
    cursor: default;
}
</style>

<div class="reservation-table-container">

    <?php if (count($completedReservations) > 0): ?>

        <div class="table-responsive">
            <table class="reservation-table completed-table">

                <thead>
                    <tr>
                        <th>Equipment</th>
                        <th>Provider</th>
                        <th>Rental Date</th>
                        <th>Qty.</th>
                        <th>Total Payment</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($completedReservations as $row): ?>

                        <tr>

                            <!-- EQUIPMENT -->
                            <td>
                                <div class="equipment-cell">

                                    <img
                                        src="/AnihubThesis/anihub_php/uploads/equipments/<?= htmlspecialchars($row['equipment_img']); ?>">
                                        alt="<?= htmlspecialchars($row['equipment_name']) ?>"
                                        class="equipment-thumb"
                                    >

                                    <div class="equipment-name">
                                        <?= htmlspecialchars($row['equipment_name']) ?>
                                    </div>

                                </div>
                            </td>

                            <!-- PROVIDER -->
                            <td>
                                <strong>
                                    <?= htmlspecialchars($row['provider_name']) ?>
                                </strong>
                            </td>

                            <!-- RENTAL DATE -->
                            <td>
                                <div class="date-cell">
                                    <span>
                                        <?= date('M d, Y', strtotime($row['start_date'])) ?>
                                    </span>

                                    <span class="date-separator">to</span>

                                    <span>
                                        <?= date('M d, Y', strtotime($row['end_date'])) ?>
                                    </span>
                                </div>
                            </td>

                            <!-- QUANTITY -->
                            <td class="quantity-cell">
                                <?= (int)$row['quantity'] ?>
                            </td>

                            <!-- TOTAL PAYMENT -->
                            <td>
                                <strong class="payment-amount">
                                    ₱<?= number_format($row['total_price'], 2) ?>
                                </strong>
                            </td>

                            <!-- STATUS -->
                            <td>
                                <span class="status completed">
                                    Completed
                                </span>
                            </td>

                            <!-- ACTIONS -->
                            <td>
                            <div class="action-buttons">

                                <?php if (($row['payment_status'] ?? '') === 'Paid'): ?>

                                    <button
                                        type="button"
                                        class="table-action receipt-btn"
                                        onclick='showReceipt(<?= json_encode($row) ?>)'
                                    >
                                        <i class="fa-solid fa-receipt"></i>
                                        Receipt
                                    </button>

                                <?php endif; ?>


                                <?php if (strtolower(trim($row['return_status'] ?? '')) === 'returned'): ?>

                                    <span class="table-action returned-status">
                                        <i class="fa-solid fa-circle-check"></i>
                                        Returned
                                    </span>

                                <?php else: ?>

                                    <button
                                        type="button"
                                        class="table-action return-button"
                                        onclick="requestReturn(<?= (int)$row['reservation_id'] ?>)"
                                    >
                                        <i class="fa-solid fa-rotate-left"></i>
                                        Return
                                    </button>

                                <?php endif; ?>


                                <?php if (
                                    isset($row['ratings']) &&
                                    $row['ratings'] !== null &&
                                    $row['ratings'] !== '' &&
                                    (float)$row['ratings'] > 0
                                ): ?>

                                    <button
                                        type="button"
                                        class="table-action rate-btn"
                                        onclick='viewRating(<?= htmlspecialchars(json_encode($row), ENT_QUOTES, "UTF-8") ?>)'
                                    >
                                        <i class="fa-solid fa-star"></i>
                                        View Rating
                                    </button>

                                <?php else: ?>

                                    <button
                                        type="button"
                                        class="table-action rate-btn"
                                        onclick='goToRatings(<?= htmlspecialchars(json_encode($row), ENT_QUOTES, "UTF-8") ?>)'
                                    >
                                        <i class="fa-solid fa-star"></i>
                                        Rate
                                    </button>

                                <?php endif; ?>

                            </div>


                            </td>


                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>
        </div>

    <?php else: ?>

        <div class="empty-state">

            <i class="fa-solid fa-circle-check"></i>

            <h3>No Completed Rentals</h3>

            <p>
                You don't have any completed rentals yet.
            </p>

        </div>

    <?php endif; ?>

</div>

<div id="ratingModal" class="modal">

    <div class="modal-content rating-modal">

        <span class="close" onclick="closeRatingModal()">
            &times;
        </span>

        <h2>Rate Your Rental</h2>

        <h3 id="equipmentName"></h3>

        <div class="star-rating">

            <i class="fa-solid fa-star star" data-value="1"></i>
            <i class="fa-solid fa-star star" data-value="2"></i>
            <i class="fa-solid fa-star star" data-value="3"></i>
            <i class="fa-solid fa-star star" data-value="4"></i>
            <i class="fa-solid fa-star star" data-value="5"></i>

        </div>

        <textarea
            id="review"
            placeholder="Share your rental experience..."></textarea>

        <button
            class="submit-rating"
            onclick="submitRating()">

            Submit Review

        </button>

    </div>

</div>

<div id="viewRatingModal" class="modal">

    <div class="modal-content rating-modal">

        <span class="close"
              onclick="closeViewRatingModal()">
            &times;
        </span>

        <h2>Your Rating</h2>

        <h3 id="viewEquipmentName"></h3>

        <div id="viewStars"></div>

        <textarea
            id="viewReview"
            readonly>
        </textarea>

    </div>

</div>

<script>
    let ratingReservation = null;
    let selectedStars = 0;

    function goToRatings(data){

        ratingReservation = data;

        document.getElementById("equipmentName").textContent =
            data.equipment_name;

        document.getElementById("review").value = "";

        selectedStars = 0;

        document.querySelectorAll(".star").forEach(star=>{
            star.classList.remove("active");
        });

        document.getElementById("ratingModal").style.display = "flex";
    }
    function closeRatingModal(){

        document.getElementById("ratingModal").style.display = "none";

    }

    window.addEventListener("click", function(e){

        if(e.target === document.getElementById("ratingModal")){
            closeRatingModal();
        }

        if(e.target === document.getElementById("viewRatingModal")){
            closeViewRatingModal();
        }

    });
    
    document.querySelectorAll(".star").forEach(star=>{

        star.onclick=function(){

            selectedStars=this.dataset.value;

            document.querySelectorAll(".star").forEach(s=>{

                if(Number(s.dataset.value) <= Number(selectedStars)){
                    s.classList.add("active");
                }else{
                    s.classList.remove("active");
                }

            });

        };

    });

    function submitRating(){

        if(selectedStars == 0){

            Swal.fire(
                "Rating Required",
                "Please select a star rating.",
                "warning"
            );

            return;
        }

        fetch("../php/renter/save_rating.php",{

            method:"POST",

            headers:{
                "Content-Type":"application/json"
            },

            body:JSON.stringify({

                reservation_id:ratingReservation.reservation_id,

                rating:selectedStars,

                review:document.getElementById("review").value

            })

        })
        .then(response => response.json())
        .then(result => {

            if(result.success){
                closeRatingModal();
                Swal.fire({
                    icon:"success",
                    title:"Thank You!",
                    text:"Your review has been submitted."
                }).then(()=>{
                    location.reload();

                });

            }else{
                closeRatingModal();
                Swal.fire(
                    "Error",
                    result.message,
                    "error"
                );

            }

        })
        .catch(error=>{

            console.log(error);

        });

    }

    function viewRating(data){

        document.getElementById("viewEquipmentName").textContent =
            data.equipment_name;

        const rating = parseInt(data.ratings) || 0;

        let stars = "";

        for(let i = 1; i <= 5; i++){

            stars += `
                <i class="fa-solid fa-star ${i <= rating ? 'checked' : 'unchecked'}"></i>
            `;

        }

        document.getElementById("viewStars").innerHTML = stars;

        document.getElementById("viewReview").value = data.review ?? "";

        document.getElementById("viewRatingModal").style.display = "flex";
    }

    function closeViewRatingModal(){

        document.getElementById("viewRatingModal").style.display =
            "none";
    }

    function requestReturn(reservationId) {

        Swal.fire({
            title: 'Return Equipment?',
            text: 'Are you ready to return this equipment? Your return request will be sent to the provider for review and confirmation.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, Request Return',
            cancelButtonText: 'Cancel',
            reverseButtons: true
        }).then((result) => {

            if (!result.isConfirmed) {
                return;
            }

            fetch('../php/renter/request_return.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'reservation_id=' + encodeURIComponent(reservationId)
            })
            .then(response => response.json())
            .then(data => {

                if (data.success) {

                    Swal.fire({
                        title: 'Return Request Submitted!',
                        text: 'Your return request has been sent to the provider. Please wait for confirmation.',
                        icon: 'success',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        location.reload();
                    });

                } else {

                    Swal.fire({
                        title: 'Unable to Submit',
                        text: data.message,
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });

                }

            })
            .catch(error => {

                console.error(error);

                Swal.fire({
                    title: 'Something Went Wrong',
                    text: 'Unable to submit your return request. Please try again.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });

            });

        });
    }



</script>