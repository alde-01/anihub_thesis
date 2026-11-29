<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AniHub</title>
  <!-- Font Awesome for icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    body {
      margin: 0;
      font-family: Arial, sans-serif;
    }

    /* NAVBAR */
    nav {
      background-color: green;
      color: white;
      padding: 15px 30px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    nav img {
      height: 40px;
      margin-right: 10px;
    }
    nav .logo {
      display: flex;
      align-items: center;
      font-weight: bold;
      font-size: 1.3rem;
    }
    nav a {
      color: white;
      text-decoration: none;
      margin-left: 20px;
      font-weight: 500;
    }
    nav a:hover {
      text-decoration: underline;
    }

    /* HERO */
    .hero {
      background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('uploads/bg2.jpg') center/cover no-repeat;
      color: white;
      text-align: center;
      padding: 100px 20px;
    }
    .hero h1 {
      font-size: 2.5rem;
      margin: 0;
    }
    .hero p {
      font-size: 1.2rem;
      margin-top: 10px;
    }

    /* SECTION */
    section {
      padding: 40px 20px;
      text-align: center;
    }
    section h2 {
      color: green;
      margin-bottom: 20px;
    }

    /* CARDS */
    .card {
      border: 1px solid #ccc;
      padding: 20px;
      margin: 10px;
      display: inline-block;
      width: 250px;
      border-radius: 8px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }
    .card i {
      font-size: 2rem;
      color: green;
      margin-bottom: 10px;
    }

    /* FOOTER */
    footer {
      background-color: green;
      color: white;
      text-align: center;
      padding: 15px;
      margin-top: 20px;
    }


/* ==============================
   POLICY MODAL
============================== */

.policy-modal {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 9999;

    background: rgba(0, 0, 0, 0.55);

    align-items: center;
    justify-content: center;

    padding: 20px;
}


/* ==============================
   MODAL CONTENT
============================== */

.policy-modal-content {
    width: 650px;
    max-width: 95%;
    max-height: 85vh;

    background: #fff;
    border-radius: 14px;

    overflow: hidden;

    box-shadow: 0 10px 35px rgba(0,0,0,0.25);

    animation: policyPopup 0.25s ease;
}

@keyframes policyPopup {

    from {
        opacity: 0;
        transform: translateY(-25px) scale(0.98);
    }

    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}


/* ==============================
   HEADER
============================== */

.policy-header {
    background: linear-gradient(135deg, #1b5e20, #2e7d32);

    color: white;

    padding: 17px 22px;

    display: flex;
    align-items: center;
    justify-content: space-between;
}

.policy-header h2 {
    margin: 0;
    font-size: 20px;
}

.policy-header h2 i {
    margin-right: 8px;
}

.policy-close {
    border: none;
    background: transparent;
    color: white;

    font-size: 30px;
    line-height: 1;

    cursor: pointer;

    padding: 0 5px;
}

.policy-close:hover {
    opacity: 0.75;
}


/* ==============================
   POLICY BODY
============================== */

.policy-body {
    padding: 22px 25px;

    max-height: 60vh;
    overflow-y: auto;

    color: #333;
    font-size: 14px;
    line-height: 1.6;
}

.policy-body h3 {
    color: #1b5e20;
    font-size: 16px;

    margin-top: 20px;
    margin-bottom: 7px;
}

.policy-body p {
    margin: 7px 0;
}

.policy-date {
    color: #666;
    font-size: 13px;
}

.policy-body ul {
    padding-left: 22px;
}

.policy-body li {
    margin-bottom: 6px;
}


/* ==============================
   AGREEMENT BOX
============================== */

.policy-agreement {
    margin-top: 22px;

    padding: 12px 15px;

    background: #e8f5e9;
    border-left: 4px solid #2e7d32;

    border-radius: 6px;

    color: #1b5e20;
    font-weight: 600;
}

.policy-agreement i {
    margin-right: 7px;
}


/* ==============================
   FOOTER
============================== */

.policy-footer {
    padding: 14px 22px;

    border-top: 1px solid #eee;

    display: flex;
    justify-content: flex-end;
}

.policy-ok-btn {
    background: #2e7d32;
    color: white;

    border: none;
    border-radius: 7px;

    padding: 10px 22px;

    font-weight: 600;

    cursor: pointer;
}

.policy-ok-btn:hover {
    background: #1b5e20;
}


/* ==============================
   MOBILE
============================== */

@media (max-width: 600px) {

    .policy-modal {
        padding: 10px;
    }

    .policy-modal-content {
        max-width: 100%;
        max-height: 90vh;
    }

    .policy-header h2 {
        font-size: 17px;
    }

    .policy-body {
        padding: 18px;
        font-size: 13px;
    }

    .policy-footer {
        padding: 12px 18px;
    }

}


  </style>
</head>
<body>

<!-- NAVBAR -->
<nav>
  <div class="logo">
    <img src="uploads/logo.png" alt="AniHub Logo">
    AniHub
  </div>
  <div>
    <a href="javascript:void(0);" onclick="openPolicyModal()"> <i class="fa-solid fa-file-contract"></i> Policy </a>
    <a href="#services"><i class="fa-solid fa-tractor"></i> Services</a>
    <a href="#blog"><i class="fa-solid fa-newspaper"></i> Blog</a>
    <a href="#contact"><i class="fa-solid fa-envelope"></i> Contact</a>
    <a href="./users/login.php"><i class="fas fa-sign-in-alt"></i> Get Started</a>
  </div>
</nav>

<!-- HERO -->
<div class="hero">
  <h1>Grow Together, Share Resources</h1>
  <p>Connecting farmers and providers through smart sharing</p>
</div>

<!-- SERVICES -->
<section id="services">
  <h2>Our Services</h2>
  <div class="card">
    <i class="fa-solid fa-tractor"></i>
    <h3>Equipment Rental</h3>
    <p>Rent farm equipment easily and efficiently.</p>
  </div>
  <div class="card">
    <i class="fa-solid fa-chart-line"></i>
    <h3>Data Analytics</h3>
    <p>Track usage, demand, and performance insights.</p>
  </div>
  <div class="card">
    <i class="fa-solid fa-users"></i>
    <h3>User Management</h3>
    <p>Admin, Farmer, and Provider role management.</p>
  </div>
</section>

<!-- BLOG -->
<section id="blog">
  <h2>Latest Blog</h2>
  <div class="card">
    <i class="fa-solid fa-lightbulb"></i>
    <h3>Smart Farming Tips</h3>
    <p>How shared equipment boosts farm productivity.</p>
  </div>
  <div class="card">
    <i class="fa-solid fa-microchip"></i>
    <h3>Technology in Agriculture</h3>
    <p>Using analytics to make better decisions.</p>
  </div>
</section>

<!-- CONTACT -->
<section id="contact">
  <h2>Contact Us</h2>
  <p><i class="fa-solid fa-envelope"></i> support@AniHub.com</p>
  <p><i class="fa-solid fa-phone"></i> +63 900 000 0000</p>
</section>

<!-- FOOTER -->
<footer>
  <p>&copy; 2025 AniHub. All rights reserved.</p>
</footer>



<!-- RENTAL POLICY MODAL -->
<div id="policyModal" class="policy-modal">

    <div class="policy-modal-content">

        <div class="policy-header">
            <h2>
                <i class="fas fa-file-contract"></i>
                AniHub Rental Equipment Policy
            </h2>

            <button type="button" class="policy-close" onclick="closePolicyModal()">
                &times;
            </button>
        </div>

        <div class="policy-body">

            <p class="policy-date">
                <strong>Effective Date:</strong> August 9, 2026
            </p>

            <p>
                Welcome to <strong>AniHub</strong>, an online platform designed
                to make farm equipment rental easier, safer, and more convenient.
                By using AniHub, all renters and equipment providers agree to
                follow the policies below.
            </p>

            <h3>1. Account Responsibility</h3>
            <p>
                Users must provide accurate and complete information when creating
                an account. Each user is responsible for keeping their account
                credentials secure and for all activities performed through their
                account.
            </p>

            <h3>2. Equipment Rental</h3>
            <p>
                Renters must select the equipment, rental dates, and quantity
                carefully before submitting a reservation. Equipment availability
                is subject to the provider's inventory and approval.
            </p>

            <p>
                Rented equipment must only be used for its intended agricultural
                purpose and according to the provider's instructions.
            </p>

            <h3>3. Reservation and Approval</h3>
            <p>
                Submitting a rental request does not automatically guarantee
                approval. Reservations are subject to confirmation by the
                equipment provider.
            </p>

            <h3>4. Payment</h3>
            <p>
                Renters are responsible for paying the applicable rental fees
                associated with their reservation. Available payment methods may
                include online payment, cash, or other payment options provided
                through AniHub.
            </p>

            <h3>5. Equipment Care and Responsibility</h3>
            <p>
                Renters are responsible for taking reasonable care of rented
                equipment while it is in their possession. Equipment should be
                returned in the same condition in which it was received, except
                for normal wear and tear.
            </p>

            <p>
                Damage, loss, or misuse may result in additional charges or other
                actions in accordance with the provider's rental terms.
            </p>

            <h3>6. Cancellation and Changes</h3>
            <p>
                Users should carefully review their reservation details before
                confirming a rental. Cancellation or changes may be subject to
                the provider's terms and the status of the reservation.
            </p>

            <h3>7. Provider Responsibilities</h3>
            <p>
                Equipment providers are responsible for ensuring that their listed
                equipment is accurately described, available for rental, and
                reasonably suitable for its intended agricultural purpose.
            </p>

            <h3>8. Prohibited Activities</h3>

            <ul>
                <li>Providing false or misleading information.</li>
                <li>Using another person's account without permission.</li>
                <li>Misusing, damaging, or intentionally modifying rented equipment.</li>
                <li>Using rented equipment for unlawful activities.</li>
                <li>Manipulating reservations, payments, ratings, or reviews.</li>
                <li>Attempting to compromise the security of AniHub.</li>
            </ul>

            <h3>9. Ratings and Reviews</h3>
            <p>
                Renters may provide honest ratings and reviews based on their
                actual rental experience. Reviews must not contain false
                information, abusive language, threats, or unrelated content.
            </p>

            <h3>10. Privacy and Information</h3>
            <p>
                AniHub may collect and process information necessary to provide
                account management, reservations, payments, notifications, and
                other application services.
            </p>

            <h3>11. Policy Violations</h3>
            <p>
                AniHub may restrict, suspend, or terminate accounts that violate
                these policies, engage in fraudulent activities, or misuse the
                platform.
            </p>

            <h3>12. Acceptance of Policy</h3>
            <p>
                By creating an account or using AniHub, users acknowledge that
                they have read, understood, and agreed to comply with this
                Rental Equipment Policy.
            </p>

            <div class="policy-agreement">
                <i class="fas fa-check-circle"></i>
                By using AniHub, you agree to follow this Rental Equipment Policy.
            </div>

        </div>

        <div class="policy-footer">
            <button type="button" class="policy-ok-btn" onclick="closePolicyModal()">
                I Understand
            </button>
        </div>

    </div>

</div>


<script>
function openPolicyModal() {
    document.getElementById("policyModal").style.display = "flex";
    document.body.style.overflow = "hidden";
}

function closePolicyModal() {
    document.getElementById("policyModal").style.display = "none";
    document.body.style.overflow = "";
}

/* Close when clicking outside the modal */
document.getElementById("policyModal").addEventListener("click", function(e) {
    if (e.target === this) {
        closePolicyModal();
    }
});

/* Close with ESC key */
document.addEventListener("keydown", function(e) {
    if (e.key === "Escape") {
        closePolicyModal();
    }
});
</script>



</body>
</html>
