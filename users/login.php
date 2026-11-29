<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AniHub Login</title>

<!-- Bootstrap & Font Awesome -->
<link rel="stylesheet" href="../styles/Bootstrap/bootstrap-5.3.3-dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
    body {
      margin: 0;
      padding: 0;
      background: #f4f6f4;
      font-family: 'Poppins', sans-serif;
      color: #333;
    }

    /* HEADER */
    .header {
      background: linear-gradient(90deg, #2e7d32, #388e3c);
      padding: 15px 30px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      color: #fff;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
      position: sticky;
      top: 0;
      z-index: 1000;
    }
    .header-left {
      display: flex;
      align-items: center;
      gap: 15px;
    }
    .header-left a {
      color: #fff;
      text-decoration: none;
      font-weight: 500;
      background: rgba(255,255,255,0.2);
      padding: 6px 12px;
      border-radius: 6px;
      transition: background 0.3s, transform 0.2s;
    }
    .header-left a:hover {
      background: rgba(255,255,255,0.35);
      transform: translateX(-2px);
    }


    .frm-text {
      font-size: 1.0rem;
      font-weight: 700;
      color: #2e7d32;
      text-align: center;
      margin-bottom: 20px;
    }

    /* FORM */
    main {
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 50px 20px;
    }
    form {
      background: #fff;
      max-width: 400px;
      width: 100%;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 6px 20px rgba(0,0,0,0.1);
      transition: transform 0.2s, box-shadow 0.3s;
    }
    form:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    }

    form .selectionuser {
      display: flex;
      justify-content: center;
    }

    form .selectionuser select {
      padding: 6px 12px;
      border-radius: 6px;
      border: 1px #1b5e20 solid;
      font-weight: 500;
      outline: none;
      background: #fff;
      color: #2e7d32;
      cursor: pointer;
      transition: box-shadow 0.3s;
    }
    .selectionuser select:hover { 
      box-shadow: 0 0 6px rgba(255,255,255,0.6); 
    }
    .form-logo {
        text-align: center;
        margin-bottom: 5px;
    }
    .form-logo img {
        height: 100px;
    }
    .form-group { display: flex; flex-direction: column; margin-bottom: 15px; }
    label { font-weight: 500; margin-bottom: 6px; }
    input {
      padding: 10px;
      border-radius: 6px;
      border: 1px solid #ccc;
      transition: border-color 0.3s, box-shadow 0.3s;
    }
    input:focus {
      border-color: #2e7d32;
      outline: none;
      box-shadow: 0 0 6px rgba(46,125,50,0.4);
    }

    /* BUTTON */
    button {
      width: 100%;
      padding: 10px;
      border: none;
      border-radius: 6px;
      background: #2e7d32;
      color: #fff;
      font-weight: 600;
      cursor: pointer;
      transition: background 0.3s, transform 0.2s;
    }
    button:hover {
      background: #1b5e20;
      transform: scale(1.02);
    }

    /* LINKS */
    .login-link {
      margin-top: 15px;
      text-align: center;
    }
    .login-link a {
      color: #2e7d32;
      font-weight: 600;
      text-decoration: none;
    }
    .login-link a:hover { text-decoration: underline; }

    /* Warning */
    .warning-message {
      display: none;
      padding: 12px;
      border-radius: 6px;
      background: #fff3cd;
      color: #856404;
      font-weight: 500;
      text-align: center;
      border: 1px solid #ffeeba;
      margin-bottom: 15px;
    }

    @media (max-width: 768px) {
      form { max-width: 95%; padding: 25px 20px; }
      .header { flex-direction: column; gap: 10px; text-align: center; }
    }

    footer {
        margin-top: 40px;
        background: linear-gradient(90deg, #2e7d32, #388e3c);
        color: #fff;
        text-align: center;
        padding: 20px;
        font-size: 0.9rem;
        box-shadow: 0 -4px 8px rgba(0,0,0,0.1);
        }
    .success-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.4);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 9999;
}

.success-box {
    background: #fff;
    padding: 25px 35px;
    border-radius: 12px;
    text-align: center;
    box-shadow: 0 6px 20px rgba(0,0,0,0.2);
    animation: popIn 0.3s ease;
}

.success-box i {
    font-size: 50px;
    color: #2e7d32;
    margin-bottom: 10px;
}

.success-box h3 {
    margin: 10px 0 5px;
    color: #2e7d32;
}

.success-box p {
    margin-bottom: 15px;
    color: #555;
}

.success-box button {
    background: #2e7d32;
    color: #fff;
    border: none;
    padding: 10px 20px;
    border-radius: 6px;
    cursor: pointer;
}

/* =========================================================
   ANIHub PRIVACY & TERMS AGREEMENT
========================================================= */

.agreement-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 16, 0.68);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
    z-index: 10000;
    backdrop-filter: blur(3px);
}

.agreement-modal {
    width: min(680px, 100%);
    max-height: calc(100vh - 40px);
    background: #ffffff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
    animation: agreementShow 0.25s ease;

    display: flex;
    flex-direction: column;
}

@keyframes agreementShow {
    from {
        opacity: 0;
        transform: translateY(15px) scale(0.98);
    }

    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}


/* HEADER */

.agreement-modal-header {
    padding: 24px 28px;
    background: linear-gradient(135deg, #1b5e20, #2e7d32);
    color: #ffffff;
}

.agreement-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 14px;
}

.agreement-brand-icon {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.agreement-brand-name {
    font-size: 19px;
    font-weight: 700;
}

.agreement-modal-header h2 {
    margin: 0;
    font-size: 24px;
    font-weight: 700;
}

.agreement-modal-header p {
    margin: 7px 0 0;
    font-size: 13px;
    line-height: 1.6;
    color: rgba(255, 255, 255, 0.9);
}


/* BODY */

.agreement-modal-body {
    padding: 24px 28px;
    max-height: 57vh;
    overflow-y: auto;
}

.agreement-modal-body::-webkit-scrollbar,
.document-viewer-content::-webkit-scrollbar {
    width: 7px;
}

.agreement-modal-body::-webkit-scrollbar-thumb,
.document-viewer-content::-webkit-scrollbar-thumb {
    background: #c7c7c7;
    border-radius: 10px;
}

.agreement-introduction {
    font-size: 14px;
    color: #555;
    line-height: 1.65;
    margin-bottom: 20px;
}


/* DOCUMENT CARDS */

.document-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 16px;
    margin-bottom: 12px;
    border: 1px solid #e2e5e2;
    border-radius: 10px;
    background: #ffffff;
    transition: 0.2s ease;
}

.document-card:hover {
    border-color: #a5c9a8;
    box-shadow: 0 4px 12px rgba(46, 125, 50, 0.08);
}

.document-card-left {
    display: flex;
    align-items: center;
    gap: 13px;
    min-width: 0;
}

.document-icon {
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    border-radius: 9px;
    background: #edf7ee;
    color: #2e7d32;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}

.document-info strong {
    display: block;
    color: #252525;
    font-size: 14px;
    margin-bottom: 3px;
}

.document-info span {
    color: #777;
    font-size: 12px;
}

.view-document {
    width: auto;
    flex-shrink: 0;
    border: 1px solid #2e7d32;
    background: #ffffff;
    color: #2e7d32;
    padding: 8px 13px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
}

.view-document:hover {
    background: #2e7d32;
    color: #ffffff;
    transform: none;
}


/* AGREEMENT SECTION */

.agreement-section {
    margin-top: 24px;
    padding: 18px;
    border-radius: 10px;
    background: #f7faf7;
    border: 1px solid #e1e8e1;
}

.agreement-section-title {
    margin-bottom: 13px;
    font-size: 14px;
    font-weight: 700;
    color: #1b5e20;
}

.agreement-check {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 13px;
}

.agreement-check:last-child {
    margin-bottom: 0;
}

.agreement-check input {
    width: 18px;
    height: 18px;
    margin-top: 2px;
    flex-shrink: 0;
    accent-color: #2e7d32;
    cursor: pointer;
}

.agreement-check label {
    margin: 0;
    font-size: 13px;
    line-height: 1.55;
    color: #444;
    cursor: pointer;
    font-weight: 400;
}


/* FOOTER */

.agreement-modal-footer {
    padding: 17px 28px 22px;
    border-top: 1px solid #eeeeee;
    background: #ffffff;
}

.agreement-note {
    margin: 0 0 13px;
    font-size: 11px;
    line-height: 1.5;
    color: #777;
    text-align: center;
}

.agreement-continue {
    width: 100%;
    padding: 12px;
    border-radius: 7px;
    border: none;
    background: #2e7d32;
    color: #ffffff;
    font-size: 14px;
    font-weight: 600;
    transition: 0.2s ease;
}

.agreement-continue:disabled {
    background: #c5c9c5;
    color: #ffffff;
    cursor: not-allowed;
    transform: none;
}

.agreement-continue:not(:disabled):hover {
    background: #1b5e20;
    transform: translateY(-1px);
}


/* =========================================================
   DOCUMENT VIEWER
========================================================= */

.document-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 16, 0.72);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    z-index: 11000;
}

.document-viewer {
    width: min(800px, 100%);
    max-height: 92vh;
    background: #ffffff;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

.document-viewer-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 17px 22px;
    background: #2e7d32;
    color: #ffffff;
}

.document-viewer-title {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}

.document-viewer-title h3 {
    margin: 0;
    font-size: 17px;
    font-weight: 700;
}

.document-close {
    width: auto;
    padding: 5px 8px;
    border: none;
    background: transparent;
    color: #ffffff;
    font-size: 21px;
}

.document-close:hover {
    background: transparent;
    transform: none;
}

.document-viewer-content {
    padding: 28px;
    max-height: 76vh;
    overflow-y: auto;
    color: #333;
    font-size: 13px;
    line-height: 1.7;
}

.document-viewer-content .document-title {
    margin: 0 0 5px;
    color: #1b5e20;
    font-size: 21px;
    font-weight: 700;
}

.document-viewer-content .effective-date {
    margin-bottom: 22px;
    color: #777;
}

.document-viewer-content h4 {
    margin: 23px 0 8px;
    color: #1b5e20;
    font-size: 15px;
    font-weight: 700;
}

.document-viewer-content h4:first-of-type {
    margin-top: 0;
}

.document-viewer-content p {
    margin: 0 0 11px;
}

.document-viewer-content ul {
    margin-top: 5px;
    margin-bottom: 15px;
    padding-left: 22px;
}

.document-viewer-content li {
    margin-bottom: 6px;
}


/* MOBILE */

@media (max-width: 600px) {

    .agreement-overlay,
    .document-overlay {
        padding: 10px;
    }

    .agreement-modal {
        max-height: 96vh;
        border-radius: 12px;
    }

    .agreement-modal-header {
        padding: 19px;
    }

    .agreement-modal-header h2 {
        font-size: 21px;
    }

    .agreement-modal-body {
        padding: 18px;
        max-height: 59vh;
    }

    .agreement-modal-footer {
        padding: 15px 18px 18px;
    }

    .document-viewer-content {
        padding: 20px;
        max-height: 78vh;
    }

    .document-card {
        align-items: flex-start;
    }

    .view-document {
        padding: 7px 10px;
    }
}
</style>
</head>
<body>
<?php
/* =========================================================
   ONE-TIME SESSION MESSAGES
========================================================= */

$successMessage = $_SESSION['success_message'] ?? null;
$errorMessage   = $_SESSION['error'] ?? null;
$showAgreement  = !empty($_SESSION['show_agreement']);

/*
 * Consume the session values immediately.
 * They will NOT be available again after this page request.
 */
unset(
    $_SESSION['success_message'],
    $_SESSION['error'],
    $_SESSION['show_agreement']
);
?>

<?php if ($successMessage): ?>

<div class="success-overlay" id="successModal">
    <div class="success-box">
        <i class="fa-solid fa-circle-check"></i>

        <h3>Success!</h3>

        <p>
            <?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?>
        </p>

        <button
            type="button"
            onclick="closeSuccess()">
            OK
        </button>
    </div>
</div>

<?php endif; ?>


<?php if ($errorMessage): ?>

<div class="success-overlay" id="errorModal">
    <div
        class="success-box"
        style="background:#f8d7da;color:#842029;">

        <i class="fa-solid fa-circle-xmark"></i>

        <h3>Error!</h3>

        <p>
            <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
        </p>

        <button
            type="button"
            onclick="closeError()">
            OK
        </button>

    </div>
</div>

<?php endif; ?>

<?php if ($showAgreement): ?>

<!-- =========================================================
     ANIHub PRIVACY & TERMS AGREEMENT MODAL
========================================================= -->

<div class="agreement-overlay" id="agreementModal" style="display:none;">

    <div class="agreement-modal">

        <div class="agreement-modal-header">

            <div class="agreement-brand">

                <div class="agreement-brand-icon">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>

                <div class="agreement-brand-name">
                    AniHub
                </div>

            </div>

            <h2>Privacy & Terms</h2>

            <p>
                Please review the following documents before
                continuing to your AniHub account.
            </p>

        </div>


        <div class="agreement-modal-body">

            <p class="agreement-introduction">
                Your registration has been successfully submitted.
                Before continuing, please review the AniHub Privacy
                Notice and Terms and Conditions. These documents
                explain how AniHub handles user information and the
                rules that apply when using the system.
            </p>


            <!-- PRIVACY NOTICE CARD -->

            <div class="document-card">

                <div class="document-card-left">

                    <div class="document-icon">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>

                    <div class="document-info">

                        <strong>
                            AniHub Privacy Notice
                        </strong>

                        <span>
                            Privacy and personal data information
                        </span>

                    </div>

                </div>


                <button
                    type="button"
                    class="view-document"
                    onclick="openPrivacyNotice()">

                    <i class="fa-solid fa-book-open"></i>
                    View

                </button>

            </div>


            <!-- TERMS CARD -->

            <div class="document-card">

                <div class="document-card-left">

                    <div class="document-icon">
                        <i class="fa-solid fa-file-contract"></i>
                    </div>

                    <div class="document-info">

                        <strong>
                            AniHub Terms and Conditions
                        </strong>

                        <span>
                            Rules and conditions for using AniHub
                        </span>

                    </div>

                </div>


                <button
                    type="button"
                    class="view-document"
                    onclick="openTermsConditions()">

                    <i class="fa-solid fa-book-open"></i>
                    View

                </button>

            </div>


            <!-- AGREEMENT -->

            <div class="agreement-section">

                <div class="agreement-section-title">

                    <i class="fa-solid fa-circle-check"></i>
                    Agreement

                </div>


                <div class="agreement-check">

                    <input
                        type="checkbox"
                        id="privacyAgreement">

                    <label for="privacyAgreement">

                        I have read and agree to the
                        <strong>AniHub Privacy Notice</strong>.

                    </label>

                </div>


                <div class="agreement-check">

                    <input
                        type="checkbox"
                        id="termsAgreement">

                    <label for="termsAgreement">

                        I have read and agree to the
                        <strong>AniHub Terms and Conditions</strong>.

                    </label>

                </div>

            </div>

        </div>


        <div class="agreement-modal-footer">

            <p class="agreement-note">
                Please select both agreements to continue.
            </p>

            <button
                type="button"
                id="agreementContinue"
                class="agreement-continue"
                disabled
                onclick="continueAfterAgreement()">

                Continue

            </button>

        </div>

    </div>

</div>


<!-- =========================================================
     PRIVACY NOTICE VIEWER
========================================================= -->
<div class="document-overlay" id="privacyModal">

    <div class="document-viewer">

        <!-- HEADER -->
        <div class="document-viewer-header">

            <div class="document-viewer-title">

                <i class="fa-solid fa-shield-halved"></i>

                <h3>
                    AniHub Privacy Notice
                </h3>

            </div>

            <button
                type="button"
                class="document-close"
                onclick="closePrivacyNotice()">

                <i class="fa-solid fa-xmark"></i>

            </button>

        </div>


        <!-- CONTENT -->
        <div class="document-viewer-content">

            <h3 class="document-title">
                AniHub Privacy Notice
            </h3>

            <p>
                <strong>
                    Anihub: Development of an Online Marketplace for Farm Equipment Rental with Data Analytics
                </strong>
            </p>

            <p>
                We, the developers of AniHub, value and respect your privacy.
                We are committed to protecting your personal data and ensuring
                that it is handled securely and responsibly in accordance with
                applicable data protection laws.
            </p>


            <h4>1. General Information</h4>

            <p>
                This Privacy Notice explains how we collect, use, and protect
                your personal data when you use the AniHub platform, including
                its mobile application, website, and related services.
            </p>

            <p>
                This policy applies to all users accessing AniHub through
                different platforms such as mobile phones, tablets, or desktop
                computers.
            </p>

            <p>
                By using AniHub, you agree to the collection and use of your
                information as described in this Privacy Notice.
            </p>


            <h4>2. What is Personal Data?</h4>

            <p>
                Personal data refers to any information that can identify you
                directly or indirectly. This includes:
            </p>

            <ul>
                <li>Your full name, date of birth, gender, and preferred language</li>
                <li>Contact details such as phone number and email address</li>
                <li>Financial information like bank account or mobile payment details</li>
                <li>Government-issued ID or identification numbers</li>
                <li>Your preferences, feedback, or opinions about our services</li>
                <li>Account login details and registration information</li>
            </ul>

            <p>
                We also collect technical data such as:
            </p>

            <ul>
                <li>IP address</li>
                <li>Device information (model, operating system)</li>
                <li>Location data (GPS coordinates)</li>
                <li>SIM card or device identifiers</li>
            </ul>

            <p>
                Even if some data does not directly identify you, we still
                treat it as personal data if it can be linked to you.
            </p>


            <h4>3. How Do We Collect Your Data?</h4>

            <p>
                We collect your data in the following ways:
            </p>

            <ul>
                <li>When you create an account on AniHub</li>
                <li>When you use the mobile app or website</li>
                <li>When you allow access to your location</li>
                <li>When you browse, search, or post equipment listings</li>
                <li>When you book or rent farm equipment</li>
                <li>When you make payments or transactions</li>
                <li>When you contact support or answer surveys</li>
                <li>When you interact with our platform even without registering</li>
            </ul>


            <h4>4. Types of Data We Collect</h4>

            <p>
                We collect different types of information to improve our
                services:
            </p>

            <p>
                <strong>a. Account Information</strong>
            </p>

            <p>
                Email address, phone number, location, and account details
            </p>

            <p>
                <strong>b. Device Information</strong>
            </p>

            <p>
                Device type, operating system, and unique identifiers
            </p>

            <p>
                <strong>c. Transaction Information</strong>
            </p>

            <p>
                Rental history, payments, and booking details
            </p>

            <p>
                <strong>d. Usage Data</strong>
            </p>

            <p>
                Search history, app activity, and user behavior
            </p>

            <p>
                <strong>e. User Feedback</strong>
            </p>

            <p>
                Reviews, survey responses, and suggestions
            </p>


            <h4>5. How We Use Your Data</h4>

            <p>
                We use your personal data to:
            </p>

            <ul>
                <li>Provide and improve AniHub services</li>
                <li>Match users with nearby farm equipment listings</li>
                <li>Process bookings and payments</li>
                <li>Send notifications and updates</li>
                <li>Analyze usage trends through data analytics</li>
                <li>Ensure security and prevent fraud</li>
            </ul>


            <h4>6. Data Sharing and Disclosure</h4>

            <p>
                We do not sell your personal data. However, we may share your
                data with:
            </p>

            <ul>
                <li>Service providers (e.g., payment processors)</li>
                <li>Legal authorities when required by law</li>
                <li>System partners for operational purposes</li>
            </ul>

            <p>
                All shared data is protected and used only for legitimate
                purposes.
            </p>


            <h4>7. Data Security</h4>

            <p>
                We take appropriate technical and organizational measures to
                protect your personal data against:
            </p>

            <ul>
                <li>Unauthorized access</li>
                <li>Data loss or misuse</li>
                <li>Security breaches</li>
            </ul>


            <h4>8. Your Rights</h4>

            <p>
                As a user, you have the right to:
            </p>

            <ul>
                <li>Access your personal data</li>
                <li>Correct inaccurate information</li>
                <li>Request deletion of your data</li>
                <li>Withdraw your consent</li>
            </ul>


            <h4>9. Updates to This Privacy Notice</h4>

            <p>
                We may update this Privacy Notice from time to time. Any
                changes will be posted within the AniHub platform.
            </p>


            <h4>10. Contact Us</h4>

            <p>
                If you have questions or concerns about this Privacy Notice,
                you may contact us through:
            </p>

            <p>
                <strong>Email:</strong>
                anihub.scal@gmail.com 
            </p>

            <p>
                <strong>Phone:</strong>
                +63 916 732 6373 
            </p>

        </div>

    </div>

</div>


<!-- =========================================================
     TERMS AND CONDITIONS VIEWER
========================================================= -->

<div class="document-overlay" id="termsModal">

    <div class="document-viewer">

        <div class="document-viewer-header">

            <div class="document-viewer-title">

                <i class="fa-solid fa-file-contract"></i>

                <h3>
                    AniHub Terms and Conditions
                </h3>

            </div>

            <button
                type="button"
                class="document-close"
                onclick="closeTermsConditions()">

                <i class="fa-solid fa-xmark"></i>

            </button>

        </div>


        <div class="document-viewer-content">

            <h3 class="document-title">
                ANIHUB TERMS AND CONDITIONS
            </h3>

            <p class="effective-date">
                <strong>Effective Date:</strong>
                January 2026
            </p>


            <p>
                Welcome to AniHub, an online marketplace for farm
                equipment rentals that connects farmers and other
                renters with equipment owners or providers. By
                registering for an account, accessing, or using the
                AniHub website or mobile application, you agree to
                follow these Terms and Conditions.
            </p>

            <p>
                Please read these Terms and Conditions carefully
                before using the system.
            </p>


            <h4>1. Acceptance of Terms</h4>

            <p>
                By using AniHub, you confirm that you understand and
                agree to these Terms and Conditions. If you do not
                agree with any part of these terms, you should not
                use the AniHub system.
            </p>

            <p>
                AniHub reserves the right to update or modify these
                Terms and Conditions when necessary. Users may be
                informed of important changes through the system.
            </p>


            <h4>2. User Registration and Account</h4>

            <p>
                Users must provide accurate and complete information
                when creating an AniHub account. Users are responsible
                for keeping their account information and login
                credentials secure. Each user is responsible for
                activities performed using their account. Users must
                immediately report any unauthorized access or suspicious
                activity involving their account.
            </p>

            <p>Users must not:</p>

            <ul>
                <li>Create an account using false or misleading information.</li>
                <li>Use another person's account without permission.</li>
                <li>Share their password or login credentials with unauthorized persons.</li>
                <li>Use AniHub for illegal or fraudulent activities.</li>
            </ul>

            <p>
                AniHub may suspend or terminate an account if a user
                violates these Terms and Conditions.
            </p>


            <h4>3. Users of AniHub</h4>

            <p>
                AniHub may have different types of users, including:
            </p>


            <h4>3.1 Renters</h4>

            <p>
                Renters are farmers or other authorized users who
                browse, request, and rent farm equipment listed on
                AniHub.
            </p>

            <p>Renters are responsible for:</p>

            <ul>
                <li>Providing accurate information when making a rental request.</li>
                <li>Reviewing the equipment details before booking.</li>
                <li>Following the agreed rental schedule.</li>
                <li>Using rented equipment properly and responsibly.</li>
                <li>Returning the equipment according to the agreed terms.</li>
                <li>Reporting equipment problems or damage to the provider as soon as possible.</li>
            </ul>


            <h4>3.2 Equipment Owners/Providers</h4>

            <p>
                Providers are individuals, organizations, or groups
                that list farm equipment for rental through AniHub.
            </p>

            <p>Providers are responsible for:</p>

            <ul>
                <li>Providing accurate equipment information.</li>
                <li>Uploading clear and appropriate equipment details and images.</li>
                <li>Providing accurate rental rates and availability.</li>
                <li>Keeping their equipment in safe and usable condition.</li>
                <li>Responding to rental requests appropriately.</li>
                <li>Honoring confirmed rental schedules whenever reasonably possible.</li>
                <li>Informing renters about relevant equipment rules and requirements.</li>
            </ul>


            <h4>4. Equipment Listings</h4>

            <p>
                Providers must ensure that all equipment information
                posted on AniHub is accurate and up to date.
            </p>

            <p>Equipment listings may include:</p>

            <ul>
                <li>Equipment name and description</li>
                <li>Equipment category</li>
                <li>Rental price</li>
                <li>Availability</li>
                <li>Equipment images</li>
                <li>Rental terms and conditions</li>
            </ul>

            <p>
                AniHub may remove or restrict listings that contain
                false, misleading, inappropriate, or prohibited
                information.
            </p>


            <h4>5. Rental Requests and Booking</h4>

            <p>
                Renters may browse available equipment and submit
                rental requests through AniHub.
            </p>

            <p>
                A rental request does not automatically guarantee a
                rental unless it has been accepted or confirmed by
                the provider through the system.
            </p>

            <p>Users should carefully review the:</p>

            <ul>
                <li>Equipment details</li>
                <li>Rental price</li>
                <li>Rental date and schedule</li>
                <li>Rental duration</li>
                <li>Additional requirements</li>
                <li>Other agreed rental conditions</li>
            </ul>

            <p>
                Users are responsible for following the confirmed
                rental schedule.
            </p>


            <h4>6. Cancellation and Changes</h4>

            <p>
                Users should communicate promptly if they need to
                cancel or change a rental request.
            </p>

            <p>
                Cancellation policies may depend on the agreement
                between the renter and provider. Repeated cancellations,
                failure to appear, or failure to comply with confirmed
                rental agreements may result in restrictions on an
                account.
            </p>

            <p>
                AniHub may provide cancellation records to help users
                maintain a record of rental transactions.
            </p>


            <h4>7. Payments</h4>

            <p>
                Where payment features are available, users must
                provide accurate payment information and follow the
                payment instructions provided by AniHub.
            </p>

            <p>
                The rental price is determined by the provider unless
                otherwise specified.
            </p>

            <p>
                Users should verify the rental amount and payment
                details before completing a transaction.
            </p>

            <p>
                AniHub may record payment and transaction information
                for system management and record-keeping purposes.
            </p>

            <p>
                AniHub does not guarantee or assume responsibility for
                payment arrangements made outside the system between
                users.
            </p>


            <h4>8. Equipment Use and Responsibility</h4>

            <p>
                Renters must use rented equipment only for its intended
                agricultural purpose and according to the provider's
                instructions.
            </p>

            <p>
                Renters must take reasonable care of the equipment
                during the rental period.
            </p>

            <p>
                If equipment is damaged, lost, or improperly used during
                a rental period, the renter and provider may discuss the
                appropriate resolution based on their rental agreement
                and applicable rules.
            </p>

            <p>
                AniHub serves as a platform for connecting renters and
                providers and does not automatically assume responsibility
                for disputes concerning physical equipment.
            </p>


            <h4>9. Reviews and Feedback</h4>

            <p>
                Users may be allowed to submit reviews or feedback
                regarding their rental experience.
            </p>

            <p>Reviews and feedback must be:</p>

            <ul>
                <li>Honest and based on the user's actual experience.</li>
                <li>Relevant to the rental transaction.</li>
                <li>Free from abusive, threatening, discriminatory, or inappropriate content.</li>
                <li>Free from false or intentionally misleading information.</li>
            </ul>

            <p>
                AniHub may remove content that violates these
                requirements.
            </p>


            <h4>10. Data Analytics and Demand Forecasting</h4>

            <p>
                AniHub may use rental and transaction data to generate
                reports, analytics, and demand forecasts.
            </p>

            <p>
                The demand forecasting feature may analyze historical
                rental patterns to help identify equipment that may
                experience higher demand during certain periods.
            </p>

            <p>
                Forecast results are intended to support planning and
                decision-making. Forecasts are estimates and do not
                guarantee future rental demand, availability, or income.
            </p>


            <h4>11. Privacy and User Information</h4>

            <p>
                AniHub collects and processes information necessary for
                account registration, equipment rental, scheduling,
                transactions, system management, and analytics.
            </p>

            <p>
                Users are expected to provide accurate information and
                should avoid sharing unnecessary personal information
                through public areas of the system.
            </p>

            <p>
                AniHub will handle user information according to its
                applicable privacy policies and relevant Philippine laws
                and regulations.
            </p>


            <h4>12. Prohibited Activities</h4>

            <p>Users must not use AniHub to:</p>

            <ul>
                <li>Conduct fraudulent or illegal transactions.</li>
                <li>Post false equipment information.</li>
                <li>Misrepresent the ownership or availability of equipment.</li>
                <li>Use the system to harass, threaten, or abuse other users.</li>
                <li>Attempt to access another user's account.</li>
                <li>Interfere with or damage the AniHub system.</li>
                <li>Upload malicious software or harmful content.</li>
                <li>Use AniHub for purposes unrelated to legitimate farm equipment rental activities.</li>
            </ul>


            <h4>13. System Availability</h4>

            <p>
                AniHub aims to provide reliable access to its services.
                However, temporary interruptions may occur because of
                maintenance, technical problems, internet connectivity,
                server issues, or other circumstances beyond the
                system's control.
            </p>

            <p>
                AniHub does not guarantee that the system will always
                be available without interruption or errors.
            </p>


            <h4>14. Intellectual Property</h4>

            <p>
                The AniHub name, system design, interface, software,
                database structure, and other original system materials
                are protected by applicable intellectual property laws.
            </p>

            <p>
                Users may use the system only for its intended purpose
                and must not copy, modify, distribute, sell, or reproduce
                the system or its components without proper authorization.
            </p>

            <p>
                Equipment photos, descriptions, and other content
                uploaded by users remain the responsibility of the users
                who upload them.
            </p>


            <h4>15. Disputes Between Users</h4>

            <p>
                AniHub provides a platform for renters and equipment
                providers to connect and arrange equipment rentals.
            </p>

            <p>
                If a disagreement occurs regarding equipment condition,
                payment, cancellation, damage, rental schedules, or
                other rental matters, the parties involved should first
                communicate and attempt to resolve the issue.
            </p>

            <p>
                AniHub may assist by providing available transaction
                records or relevant system information when appropriate,
                but it does not automatically guarantee resolution of
                disputes between users.
            </p>


            <h4>16. Account Suspension or Termination</h4>

            <p>
                AniHub may suspend, restrict, or terminate an account
                when there is reasonable evidence of:
            </p>

            <ul>
                <li>Violation of these Terms and Conditions.</li>
                <li>Fraudulent or illegal activity.</li>
                <li>Repeated misuse of the system.</li>
                <li>Providing false information.</li>
                <li>Actions that may harm other users or the AniHub system.</li>
            </ul>

            <p>
                Users may also stop using the service and request
                account-related assistance through the appropriate
                AniHub administrator.
            </p>


            <h4>17. Limitation of Responsibility</h4>

            <p>
                AniHub is intended to provide an online platform for
                farm equipment rental transactions. AniHub does not own
                or directly operate all equipment listed by providers.
            </p>

            <p>AniHub is not responsible for:</p>

            <ul>
                <li>The physical condition of equipment beyond information provided through the system.</li>
                <li>Actions or misconduct of individual users.</li>
                <li>Agreements made outside the system.</li>
                <li>Delays caused by circumstances beyond the system's control.</li>
                <li>Incorrect information provided by users.</li>
                <li>Inaccuracies or limitations of demand forecasts.</li>
            </ul>

            <p>
                Users are responsible for reviewing rental information
                and making appropriate arrangements before completing a
                transaction.
            </p>


            <h4>18. Changes to the Terms and Conditions</h4>

            <p>
                AniHub may revise these Terms and Conditions when
                necessary to improve the system, address operational
                requirements, or comply with applicable laws and
                regulations.
            </p>

            <p>
                Users are encouraged to review the Terms and Conditions
                regularly for updates.
            </p>


            <h4>19. Contact and Support</h4>

            <p>
                For questions, concerns, account problems, or reports
                regarding AniHub, users may contact the designated AniHub
                administrator or system support personnel through the
                contact information provided within the system.
            </p>


            <h4>20. Agreement</h4>

            <p>
                By creating an account or using AniHub, you acknowledge
                that you have read, understood, and agreed to these Terms
                and Conditions.
            </p>

        </div>

    </div>

</div>

<?php endif; ?>

<!-- HEADER -->
<div class="header">
  <div class="header-left">
    <a href="javascript:history.back()"><i class="fas fa-arrow-left"></i> Back</a>
  </div>
</div>

<!-- LOGIN FORM -->
<main>
  <form id="loginForm" method="POST" action="../php/login.php">

  <div class="form-logo">
    <img src="../uploads/logo.png" alt="AniHub Logo" style="height:100px;">
  </div>
  <h4 class="frm-text">Login Account</h4>

  <div class="form-group">
    <label> <i class="fa-solid fa-envelope"></i> Email</label>
    <input type="email" name="email" id="email" required>
  </div>

  <div class="form-group">
    <label> <i class="fa-solid fa-lock"></i> Password</label>
    <input type="password" name="password" id="password" required>
  </div>

  <button type="submit"><i class="fas fa-right-to-bracket"></i> Login</button>

  <div class="login-link">
    Don't have an account? <a href="./register.php">Register</a>
  </div>

</form>
</main>

<!-- FOOTER -->
<footer>
  <p>© 2026 AniHub. All rights reserved.</p>
</footer>

<script>

/* =========================================================
   LOGIN FORM
========================================================= */

document.getElementById('loginForm').addEventListener('submit', function(e) {

    const email =
        document.getElementById('email').value.trim();

    const password =
        document.getElementById('password').value.trim();

    if (email === '' || password === '') {

        e.preventDefault();

        alert('Please fill in all fields.');

    }

});

/* =========================================================
   REGISTRATION SUCCESS
========================================================= */

const successModal =
    document.getElementById('successModal');

const errorModal =
    document.getElementById('errorModal');

const agreementModal =
    document.getElementById('agreementModal');


function closeSuccess() {

    /* Close success message */
    if (successModal) {
        successModal.style.display = 'none';
    }

    /*
     * Open Privacy & Terms ONLY after
     * the user clicks OK on the success message.
     */
    if (agreementModal) {
        agreementModal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    } else {
        document.body.style.overflow = '';
    }
}


function closeError() {

    if (errorModal) {
        errorModal.style.display = 'none';
    }

    document.body.style.overflow = '';
}

/* =========================================================
   AGREEMENT CHECKBOXES
========================================================= */

const privacyAgreement =
    document.getElementById('privacyAgreement');

const termsAgreement =
    document.getElementById('termsAgreement');

const agreementContinue =
    document.getElementById('agreementContinue');


function updateAgreementButton() {

    if (
        !privacyAgreement ||
        !termsAgreement ||
        !agreementContinue
    ) {
        return;
    }

    agreementContinue.disabled =
        !privacyAgreement.checked ||
        !termsAgreement.checked;
}


if (privacyAgreement) {

    privacyAgreement.addEventListener(
        'change',
        updateAgreementButton
    );

}


if (termsAgreement) {

    termsAgreement.addEventListener(
        'change',
        updateAgreementButton
    );

}


/* =========================================================
   PRIVACY NOTICE
========================================================= */

function openPrivacyNotice() {

    const modal =
        document.getElementById('privacyModal');

    if (!modal) {
        console.error(
            'Privacy Notice modal was not found.'
        );
        return;
    }

    modal.style.display = 'flex';

    document.body.style.overflow = 'hidden';
}


function closePrivacyNotice() {

    const modal =
        document.getElementById('privacyModal');

    if (modal) {
        modal.style.display = 'none';
    }

    const agreementModal =
        document.getElementById('agreementModal');

    if (
        agreementModal &&
        agreementModal.style.display !== 'none'
    ) {
        document.body.style.overflow = 'hidden';
    } else {
        document.body.style.overflow = '';
    }
}


/* =========================================================
   TERMS AND CONDITIONS
========================================================= */

function openTermsConditions() {

    const modal =
        document.getElementById('termsModal');

    if (!modal) {
        console.error(
            'Terms and Conditions modal was not found.'
        );
        return;
    }

    modal.style.display = 'flex';

    document.body.style.overflow = 'hidden';
}


function closeTermsConditions() {

    const modal =
        document.getElementById('termsModal');

    if (modal) {
        modal.style.display = 'none';
    }

    const agreementModal =
        document.getElementById('agreementModal');

    if (
        agreementModal &&
        agreementModal.style.display !== 'none'
    ) {
        document.body.style.overflow = 'hidden';
    } else {
        document.body.style.overflow = '';
    }
}


/* =========================================================
   CONTINUE AFTER AGREEMENT
========================================================= */

function continueAfterAgreement() {

    if (!privacyAgreement || !termsAgreement) {
        return;
    }

    /*
     * Both agreements must be checked.
     */
    if (
        !privacyAgreement.checked ||
        !termsAgreement.checked
    ) {
        return;
    }

    /*
     * Close the main agreement modal.
     */
    if (agreementModal) {
        agreementModal.style.display = 'none';
    }

    /*
     * Close Privacy Notice viewer.
     */
    const privacyModal =
        document.getElementById('privacyModal');

    if (privacyModal) {
        privacyModal.style.display = 'none';
    }

    /*
     * Close Terms viewer.
     */
    const termsModal =
        document.getElementById('termsModal');

    if (termsModal) {
        termsModal.style.display = 'none';
    }

    /*
     * Restore normal page scrolling.
     */
    document.body.style.overflow = '';
}


/* =========================================================
   CLOSE DOCUMENT VIEWER WHEN CLICKING OUTSIDE
========================================================= */

document.addEventListener('click', function(e) {

    const privacyModal =
        document.getElementById('privacyModal');

    const termsModal =
        document.getElementById('termsModal');


    if (
        privacyModal &&
        e.target === privacyModal
    ) {
        closePrivacyNotice();
    }


    if (
        termsModal &&
        e.target === termsModal
    ) {
        closeTermsConditions();
    }

});




</script>


</body>
</html>