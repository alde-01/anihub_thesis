<?php
session_start();

require_once '../php/db_connect.php';
?>

<!DOCTYPE html>

<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AniHub Register</title>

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

/* FORM */
main {
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 50px 20px;
}

form {
    background: #ffffff86;
    width: 100%;
    max-width: 1000px;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.1);
}

/* LOGO */
.form-logo {
    text-align: center;
    margin-bottom: 5px;
}

.form-logo img {
    height: 100px;
}

.frm-text {
    font-size: 1rem;
    font-weight: 700;
    color: #2e7d32;
    text-align: center;
}

/* FORM GRID */
.form-grid {
    display: grid;
    gap: 15px;
    margin-top: 10px;
}

/* SECTION TITLES */
.section-title {
    color: #1b5e20;
    font-size: 16px;
    font-weight: 700;
    margin-top: 15px;
    margin-bottom: 0;
    padding-bottom: 6px;
    border-bottom: 2px solid #e8f5e9;
}

.section-title:first-child {
    margin-top: 0;
}

/* NAME ROW */
.name-row {
    display: grid;
    grid-template-columns: 1.2fr 1.2fr 1.2fr 0.7fr;
    gap: 10px;
}

/* CONTACT ROW */
.contact-row {
    display: grid;
    grid-template-columns: 1fr 1.3fr 1fr;
    gap: 10px;
}

/* ADDRESS ROW */
.address-row {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 10px;
}

/* FORM GROUP */
.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    font-weight: 500;
    margin-top: 5px;
    margin-bottom: 5px;
    font-size: 14px;
}

.form-group input {
    padding: 10px;
    border-radius: 6px;
    border: 1px solid #ccc;
    transition: border-color 0.3s, box-shadow 0.3s;
}

.form-group input:focus {
    border-color: #2e7d32;
    outline: none;
    box-shadow: 0 0 6px rgba(46,125,50,0.4);
}

/* BUTTONS */
.btn-container {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
    margin-top: 20px;
}

.btn-container button {
    width: 130px;
    flex: none;
    padding: 10px;
    border: none;
    border-radius: 6px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.3s, transform 0.2s;
}

button[type="submit"] {
    background: #2e7d32;
    color: #fff;
}

button[type="submit"]:hover {
    background: #1b5e20;
    transform: scale(1.02);
}

.cancel-btn {
    background: #e0e0e0;
}

.cancel-btn:hover {
    background: #c7c7c7;
    transform: scale(1.02);
}

/* LOGIN LINK */
.login-link {
    margin-top: 20px;
    text-align: center;
}

.login-link a {
    color: #2e7d32;
    font-weight: 600;
    text-decoration: none;
}

.login-link a:hover {
    text-decoration: underline;
}

/* SUCCESS MODAL */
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

.success-box button:hover {
    background: #1b5e20;
}

/* FOOTER */
footer {
    margin-top: 50px;
    background: linear-gradient(90deg, #2e7d32, #388e3c);
    color: #fff;
    text-align: center;
    padding: 20px;
    font-size: 0.9rem;
    box-shadow: 0 -4px 8px rgba(0,0,0,0.1);
}

/* MOBILE */
@media (max-width: 768px) {

    form {
        max-width: 95%;
        padding: 25px 20px;
    }
    .contact-row {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr 1fr;
        gap: 10px;
    }
    .name-row,
    .address-row {
        grid-template-columns: 1fr;
    }
    .header {
        flex-direction: column;
        gap: 10px;
        text-align: center;
    }
}

/* ============================================
   PASSWORD INPUT
============================================ */

.password-input-wrapper {
    position: relative;
    width: 100%;
}

.password-input-wrapper input {
    width: 100%;
    padding-right: 45px;
}


/* ============================================
   SHOW / HIDE PASSWORD
============================================ */

.toggle-password {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);

    width: auto !important;
    padding: 5px !important;

    border: none !important;
    background: transparent !important;

    color: #777;
    cursor: pointer;

    display: flex;
    align-items: center;
    justify-content: center;
}

.toggle-password:hover {
    color: #2e7d32;
    background: transparent !important;
}


/* ============================================
   PASSWORD STRENGTH
============================================ */

.password-strength {
    margin-top: 8px;
}

.strength-bar {
    width: 100%;
    height: 7px;

    background: #e0e0e0;
    border-radius: 10px;

    overflow: hidden;
}

#strengthFill {
    display: block;

    width: 0%;
    height: 100%;

    border-radius: 10px;

    transition:
        width 0.3s ease,
        background 0.3s ease;
}

#strengthText {
    display: block;

    margin-top: 5px;

    font-size: 12px;
    font-weight: 600;

    color: #777;
}


/* ============================================
   PASSWORD REQUIREMENTS
============================================ */

.password-requirements {
    display: grid;

    grid-template-columns: 1fr 1fr;

    gap: 5px 15px;

    margin-top: 8px;
}

.password-requirements small {
    font-size: 12px;
}


/* INVALID */

.password-requirements small.invalid {
    color: #777;
}

.password-requirements small.invalid i {
    color: #dc3545;
}


/* VALID */

.password-requirements small.valid {
    color: #2e7d32;
}

.password-requirements small.valid i {
    color: #2e7d32;
}


/* ============================================
   MOBILE
============================================ */

@media (max-width: 768px) {

    .password-requirements {
        grid-template-columns: 1fr;
    }

}




</style>

</head>

<body>

<?php if (isset($_SESSION['success_message'])): ?>

<div class="success-overlay">
    <div class="success-box">

    <i class="fa-solid fa-circle-check"></i>

    <h3>Success!</h3>

    <p>
        <?= htmlspecialchars($_SESSION['success_message']); ?>
    </p>

    <button type="button" onclick="closeSuccess()">OK</button>

</div>
```

</div>

<?php unset($_SESSION['success_message']); ?>

<?php endif; ?>

<!-- HEADER -->

<div class="header">

<div class="header-left">

    <a href="javascript:history.back()">
        <i class="fas fa-arrow-left"></i> Back
    </a>

</div>


</div>

<!-- REGISTER FORM -->

<main>

<form
    id="registerForm"
    method="POST"
    action="../php/register.php"
    enctype="multipart/form-data"
>


<!-- LOGO -->
<div class="form-logo">

    <img
        src="../uploads/logo-wobg.png"
        alt="AniHub Logo"
    >

</div>


<h3 class="frm-text">
    Create Account
</h3>


<div class="form-grid">

<!-- ==============================
     PERSONAL INFORMATION
=============================== -->
<h5 class="section-title">
    <i class="fa-solid fa-user"></i>
    Personal Information
</h5>

<!-- NAME -->
<div class="name-row">

    <div class="form-group">
        <label>Firstname</label>
        <input
            type="text"
            name="firstname"
            id="firstname"
            required
        >
    </div>

    <div class="form-group">
        <label>Middlename</label>
        <input
            type="text"
            name="middlename"
            id="middlename"
        >
    </div>

    <div class="form-group">
        <label>Lastname</label>
        <input
            type="text"
            name="lastname"
            id="lastname"
            required
        >
    </div>

    <!-- OPTIONAL -->
    <div class="form-group suffix-field">
        <label>Suffix</label>
        <input
            type="text"
            name="suffix"
            id="suffix"
            placeholder="Jr."
        >
    </div>

</div>


<!-- ==============================
     CONTACT INFORMATION
=============================== -->
<h5 class="section-title">
    <i class="fa-solid fa-address-book"></i>
    Contact Information
</h5>

<div class="contact-row">

    <div class="form-group">
        <label>
            <i class="fa-solid fa-phone"></i>
            Contact Number
        </label>

        <input
            type="tel"
            name="contact_no"
            id="contact_no"
            required
        >
    </div>


    <div class="form-group">
        <label>
            <i class="fa-solid fa-envelope"></i>
            Email
        </label>

        <input
            type="email"
            name="email"
            id="email"
            required
        >
    </div>


    <div class="form-group">
        <label>
            <i class="fa-solid fa-user-tie"></i>
            Contact Person
        </label>

        <input
            type="text"
            name="contact_person"
            id="contact_person"
            required
        >
    </div>


    <!-- OPTIONAL ASSOCIATION NAME -->
    <div class="form-group">
        <label>
            <i class="fa-solid fa-building"></i>
            Association Name
        </label>

        <input
            type="text"
            name="association_name"
            id="association_name"
            placeholder="Optional"
        >
    </div>

</div>


<!-- ==============================
     VALID ID
=============================== -->

<div class="form-group" style="margin-top: 15px;">

    <label>
        <i class="fa-solid fa-id-card"></i>
        Valid ID
    </label>

    <input
        type="file"
        name="valid_id"
        id="valid_id"
        accept=".jpg,.jpeg,.png,.pdf"
        required
    >

    <small style="color:#666; margin-top:4px;">
        Accepted formats: JPG, JPEG, PNG, PDF
    </small>

</div>




    <!-- ==============================
         ADDRESS
    =============================== -->

    <h5 class="section-title">

        <i class="fa-solid fa-location-dot"></i>
        Address

    </h5>


    <div class="address-row">

        <div class="form-group">

            <label>
                <i class="fa-solid fa-location-dot"></i>
                Barangay
            </label>

            <input
                type="text"
                name="barangay"
                id="barangay"
                required
            >

        </div>


        <div class="form-group">

            <label>
                <i class="fa-solid fa-city"></i>
                Municipality
            </label>

            <input
                type="text"
                name="municipality"
                id="municipality"
                required
            >

        </div>


        <div class="form-group">

            <label>
                <i class="fa-solid fa-map"></i>
                Province
            </label>

            <input
                type="text"
                name="province"
                id="province"
                required
            >

        </div>

    </div>


<!-- ==============================
     ACCOUNT INFORMATION
=============================== -->
<h5 class="section-title">
    <i class="fa-solid fa-lock"></i>
    Account Information
</h5>

<div class="form-group password-group">

    <label for="password">
        <i class="fa-solid fa-lock"></i>
        Password
    </label>

    <!-- PASSWORD INPUT -->
    <div class="password-input-wrapper">

        <input
            type="password"
            name="password"
            id="password"
            minlength="8"
            autocomplete="new-password"
            required
        >

        <button
            type="button"
            class="toggle-password"
            id="togglePassword"
            aria-label="Show password"
        >
        </button>

    </div>

    <!-- PASSWORD STRENGTH -->
    <div class="password-strength">

        <div class="strength-bar">
            <span id="strengthFill"></span>
        </div>

        <small id="strengthText">
            Password strength
        </small>

    </div>

    <!-- PASSWORD REQUIREMENTS -->
    <div class="password-requirements">

        <small id="lengthCheck" class="invalid">
            <i class="fa-solid fa-circle-xmark"></i>
            At least 8 characters
        </small>

        <small id="lowercaseCheck" class="invalid">
            <i class="fa-solid fa-circle-xmark"></i>
            Lowercase letter
        </small>

        <small id="uppercaseCheck" class="invalid">
            <i class="fa-solid fa-circle-xmark"></i>
            Uppercase letter
        </small>

        <small id="numberCheck" class="invalid">
            <i class="fa-solid fa-circle-xmark"></i>
            Number
        </small>

        <small id="specialCheck" class="invalid">
            <i class="fa-solid fa-circle-xmark"></i>
            Special character
        </small>

    </div>

</div>



</div>


<!-- BUTTONS -->
<div class="btn-container">

    <button type="submit">

        <i class="fas fa-user-plus"></i>
        Register

    </button>


    <button
        type="reset"
        class="cancel-btn"
    >

        Cancel

    </button>

</div>


<!-- LOGIN -->
<div class="login-link">

    Already have an account?

    <a href="login.php">
        Login
    </a>

</div>


</form>

</main>

<!-- FOOTER -->

<footer>


<p>
    © 2026 AniHub. All rights reserved.
</p>


</footer>


<script>
/* =========================================================
   REGISTRATION FORM SCRIPT
   ========================================================= */

document.addEventListener("DOMContentLoaded", function () {

    const form = document.getElementById("registerForm");

    if (!form) {
        return;
    }

    /* =========================================================
       PASSWORD ELEMENTS
       ========================================================= */

    const passwordInput = document.getElementById("password");
    const strengthFill = document.getElementById("strengthFill");
    const strengthText = document.getElementById("strengthText");
    const togglePassword = document.getElementById("togglePassword");

    /* =========================================================
       UPDATE PASSWORD REQUIREMENT
       ========================================================= */

    function updateRequirement(elementId, isValid) {

        const element = document.getElementById(elementId);

        if (!element) {
            return;
        }

        const icon = element.querySelector("i");

        if (isValid) {

            element.classList.remove("invalid");
            element.classList.add("valid");

            if (icon) {
                icon.className = "fa-solid fa-circle-check";
            }

        } else {

            element.classList.remove("valid");
            element.classList.add("invalid");

            if (icon) {
                icon.className = "fa-solid fa-circle-xmark";
            }
        }
    }

    /* =========================================================
       PASSWORD STRENGTH CHECK
       ========================================================= */

    function checkPasswordStrength() {

        if (!passwordInput) {
            return false;
        }

        const password = passwordInput.value;

        /* Password requirements */
        const hasLength = password.length >= 8;
        const hasLowercase = /[a-z]/.test(password);
        const hasUppercase = /[A-Z]/.test(password);
        const hasNumber = /[0-9]/.test(password);
        const hasSpecial = /[^A-Za-z0-9]/.test(password);

        /* Update requirement indicators */
        updateRequirement("lengthCheck", hasLength);
        updateRequirement("lowercaseCheck", hasLowercase);
        updateRequirement("uppercaseCheck", hasUppercase);
        updateRequirement("numberCheck", hasNumber);
        updateRequirement("specialCheck", hasSpecial);

        /* =====================================================
           CALCULATE PASSWORD SCORE
           ===================================================== */

        let score = 0;

        if (hasLength) {
            score++;
        }

        if (hasLowercase) {
            score++;
        }

        if (hasUppercase) {
            score++;
        }

        if (hasNumber) {
            score++;
        }

        if (hasSpecial) {
            score++;
        }

        /* =====================================================
           EMPTY PASSWORD
           ===================================================== */

        if (password.length === 0) {

            strengthFill.style.width = "0%";
            strengthFill.style.background = "#e0e0e0";

            strengthText.textContent = "Password strength";
            strengthText.style.color = "#777";

            return false;
        }

        /* =====================================================
           VERY WEAK
           ===================================================== */

        if (score === 1) {

            strengthFill.style.width = "20%";
            strengthFill.style.background = "#dc3545";

            strengthText.textContent = "Very Weak";
            strengthText.style.color = "#dc3545";
        }

        /* =====================================================
           WEAK
           ===================================================== */

        else if (score === 2) {

            strengthFill.style.width = "40%";
            strengthFill.style.background = "#e67e22";

            strengthText.textContent = "Weak";
            strengthText.style.color = "#e67e22";
        }

        /* =====================================================
           MEDIUM
           ===================================================== */

        else if (score === 3) {

            strengthFill.style.width = "60%";
            strengthFill.style.background = "#f0ad4e";

            strengthText.textContent = "Medium";
            strengthText.style.color = "#f0ad4e";
        }

        /* =====================================================
           STRONG
           ===================================================== */

        else if (score === 4) {

            strengthFill.style.width = "80%";
            strengthFill.style.background = "#2e7d32";

            strengthText.textContent = "Strong";
            strengthText.style.color = "#2e7d32";
        }

        /* =====================================================
           VERY STRONG
           ===================================================== */

        else if (score === 5) {

            strengthFill.style.width = "100%";
            strengthFill.style.background = "#1b5e20";

            strengthText.textContent = "Very Strong";
            strengthText.style.color = "#1b5e20";
        }

        /* Password is valid only if ALL requirements are met */
        return (
            hasLength &&
            hasLowercase &&
            hasUppercase &&
            hasNumber &&
            hasSpecial
        );
    }

    /* =========================================================
       PASSWORD INPUT EVENT
       ========================================================= */

    if (passwordInput) {

        passwordInput.addEventListener("input", function () {
            checkPasswordStrength();
        });
    }

    /* =========================================================
       SHOW / HIDE PASSWORD
       ========================================================= */

    if (togglePassword && passwordInput) {

        togglePassword.addEventListener("click", function () {

            const icon = togglePassword.querySelector("i");

            if (passwordInput.type === "password") {

                passwordInput.type = "text";

                if (icon) {
                    icon.className = "fa-solid fa-eye-slash";
                }

                togglePassword.setAttribute(
                    "aria-label",
                    "Hide password"
                );

            } else {

                passwordInput.type = "password";

                if (icon) {
                    icon.className = "fa-solid fa-eye";
                }

                togglePassword.setAttribute(
                    "aria-label",
                    "Show password"
                );
            }
        });
    }

    /* =========================================================
       FORM SUBMISSION VALIDATION
       ========================================================= */

    form.addEventListener("submit", function (e) {

        /* =====================================================
           GET FORM VALUES
           ===================================================== */

        const firstnameInput =
            document.querySelector("input[name='firstname']");

        const lastnameInput =
            document.querySelector("input[name='lastname']");

        const emailInput =
            document.querySelector("input[name='email']");

        const contactInput =
            document.querySelector("input[name='contact_no']");

        const validId =
            document.querySelector("input[name='valid_id']");

        const firstname =
            firstnameInput ? firstnameInput.value.trim() : "";

        const lastname =
            lastnameInput ? lastnameInput.value.trim() : "";

        const email =
            emailInput ? emailInput.value.trim() : "";

        const contact =
            contactInput ? contactInput.value.trim() : "";

        const password =
            passwordInput ? passwordInput.value : "";

        /* =====================================================
           REQUIRED FIELD VALIDATION
           ===================================================== */

        if (
            !firstname ||
            !lastname ||
            !email ||
            !password ||
            !contact
        ) {

            e.preventDefault();

            alert("Please fill in all required fields.");

            return;
        }

        /* =====================================================
           PASSWORD VALIDATION
           ===================================================== */

        if (password.length < 8) {

            e.preventDefault();

            alert(
                "Password must be at least 8 characters."
            );

            passwordInput.focus();

            return;
        }

        if (!/[a-z]/.test(password)) {

            e.preventDefault();

            alert(
                "Password must contain at least one lowercase letter."
            );

            passwordInput.focus();

            return;
        }

        if (!/[A-Z]/.test(password)) {

            e.preventDefault();

            alert(
                "Password must contain at least one uppercase letter."
            );

            passwordInput.focus();

            return;
        }

        if (!/[0-9]/.test(password)) {

            e.preventDefault();

            alert(
                "Password must contain at least one number."
            );

            passwordInput.focus();

            return;
        }

        if (!/[^A-Za-z0-9]/.test(password)) {

            e.preventDefault();

            alert(
                "Password must contain at least one special character."
            );

            passwordInput.focus();

            return;
        }

        /* =====================================================
           VALID ID REQUIRED
           ===================================================== */

        if (!validId || validId.files.length === 0) {

            e.preventDefault();

            alert("Please upload a valid ID.");

            return;
        }

        /* =====================================================
           VALID ID FILE TYPE
           ===================================================== */

        const allowedTypes = [
            "image/jpeg",
            "image/png",
            "application/pdf"
        ];

        const selectedFile = validId.files[0];

        if (!allowedTypes.includes(selectedFile.type)) {

            e.preventDefault();

            alert(
                "Please upload a JPG, JPEG, PNG, or PDF file."
            );

            validId.value = "";

            return;
        }

        /* =====================================================
           VALID ID FILE SIZE
           Maximum: 5 MB
           ===================================================== */

        const maxFileSize = 5 * 1024 * 1024;

        if (selectedFile.size > maxFileSize) {

            e.preventDefault();

            alert(
                "Valid ID file is too large. Maximum size is 5 MB."
            );

            validId.value = "";

            return;
        }

        /* =====================================================
           CONTACT NUMBER VALIDATION
           ===================================================== */

        const contactPattern = /^[0-9+\-\s()]+$/;

        if (!contactPattern.test(contact)) {

            e.preventDefault();

            alert("Please enter a valid contact number.");

            if (contactInput) {
                contactInput.focus();
            }

            return;
        }

        /* =====================================================
           EMAIL VALIDATION
           ===================================================== */

        const emailPattern =
            /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (!emailPattern.test(email)) {

            e.preventDefault();

            alert("Please enter a valid email address.");

            if (emailInput) {
                emailInput.focus();
            }

            return;
        }

        /* =====================================================
           ALL VALIDATIONS PASSED
           FORM WILL SUBMIT NORMALLY
           ===================================================== */

    });

    /* =========================================================
       SUCCESS MODAL
       ========================================================= */

    window.closeSuccess = function () {

        const modal =
            document.querySelector(".success-overlay");

        if (modal) {
            modal.style.display = "none";
        }
    };

    /* =========================================================
       AUTO-HIDE SUCCESS MODAL
       ========================================================= */

    const successModal =
        document.querySelector(".success-overlay");

    if (successModal) {

        setTimeout(() => {
        const successModal = document.querySelector('.success-overlay');

        if (successModal) {
            closeSuccess();
        }
    }, 5000);
    }

});
</script>


</body>
</html>
