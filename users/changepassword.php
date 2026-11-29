
<style>


/* =========================================
   CHANGE PASSWORD MODAL
========================================= */

#changePasswordModal {
    z-index: 10000;
    display: none;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

#changePasswordModal .modal-content {
    background: #ffffff;
}

/* Main modal */
.password-modal {
    width: 400px;
    max-width: calc(100% - 30px);
    background: #ffffff;
    border-radius: 18px;
    overflow: hidden;
    animation: popup 0.25s ease;
    z-index: 10001;
    box-sizing: border-box;

    /* Prevent modal scrollbar */
    max-height: none;
    height: auto;
}

/* =========================================
   PASSWORD CONTENT
========================================= */

.password-content {
    padding: 22px 30px 4px;
    box-sizing: border-box;
}

.password-description {
    color: #666;
    font-size: 14px;
    line-height: 1.45;
    margin: 0 0 20px;
}

.password-content .form-group {
    margin-bottom: 16px;
}

.password-content .form-group:last-child {
    margin-bottom: 0;
}

/* =========================================
   PASSWORD INPUT
========================================= */

.password-input {
    position: relative;
}

.password-input input {
    width: 100%;
    height: 44px;
    padding: 10px 45px 10px 12px;
    border: 1px solid #d9d9d9;
    border-radius: 10px;
    font-size: 14px;
    box-sizing: border-box;
    background: #ffffff;
    transition:
        border-color 0.2s ease,
        box-shadow 0.2s ease;
}

.password-input input:focus {
    border-color: #2e7d32;
    outline: none;
    box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.10);
}

.password-toggle {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #777;
    cursor: pointer;
    font-size: 14px;
    transition: color 0.2s ease;
}

.password-toggle:hover {
    color: #2e7d32;
}

.password-content small {
    display: block;
    margin-top: 5px;
    color: #777;
    font-size: 11px;
}

/* =========================================
   BUTTON GROUP
========================================= */

.button-group {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 10px;
    padding: 18px 30px 20px;
    margin-top: 8px;
    border-top: 1px solid #edf1ed;
    background: #fafcfa;
    box-sizing: border-box;
}

/* =========================================
   CANCEL BUTTON
========================================= */

.cancel-btn {
    min-width: 105px;
    height: 42px;
    padding: 0 18px;
    border: 1px solid #d8dfd8;
    border-radius: 10px;
    background: #ffffff;
    color: #596259;
    font-size: 14px;
    font-weight: 600;
    font-family: inherit;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.04);
    transition:
        background-color 0.2s ease,
        border-color 0.2s ease,
        color 0.2s ease,
        box-shadow 0.2s ease,
        transform 0.15s ease;
}

.cancel-btn:hover {
    background: #f5f8f5;
    border-color: #bfcbbf;
    color: #3f4940;
    box-shadow: 0 4px 9px rgba(0, 0, 0, 0.07);
}

.cancel-btn:active {
    transform: translateY(1px);
}

/* =========================================
   CHANGE PASSWORD BUTTON
========================================= */

.save-btn {
    min-width: 175px;
    height: 42px;
    padding: 0 20px;
    border: 1px solid #2e7d32;
    border-radius: 10px;
    background: linear-gradient(
        135deg,
        #348a38 0%,
        #2e7d32 100%
    );
    color: #ffffff;
    font-size: 14px;
    font-weight: 600;
    font-family: inherit;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    white-space: nowrap;
    cursor: pointer;
    box-shadow: 0 4px 10px rgba(46, 125, 50, 0.20);
    transition:
        background 0.2s ease,
        box-shadow 0.2s ease,
        transform 0.15s ease;
}

.save-btn i {
    font-size: 13px;
    flex-shrink: 0;
}

.save-btn:hover {
    background: linear-gradient(
        135deg,
        #2e7d32 0%,
        #256428 100%
    );
    box-shadow: 0 6px 15px rgba(46, 125, 50, 0.28);
    transform: translateY(-1px);
}

.save-btn:active {
    transform: translateY(1px);
    box-shadow: 0 3px 8px rgba(46, 125, 50, 0.20);
}

/* =========================================
   FOCUS
========================================= */

.cancel-btn:focus-visible,
.save-btn:focus-visible {
    outline: 3px solid rgba(46, 125, 50, 0.18);
    outline-offset: 2px;
}

/* =========================================
   DISABLED
========================================= */

.save-btn:disabled,
.cancel-btn:disabled {
    opacity: 0.55;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

/* =========================================
   MOBILE
========================================= */

@media (max-width: 480px) {

    .password-modal {
        width: calc(100% - 24px);
        max-width: 400px;
    }

    .password-content {
        padding: 20px 20px 3px;
    }

    .button-group {
        flex-direction: column-reverse;
        gap: 9px;
        padding: 16px 20px 18px;
    }

    .cancel-btn,
    .save-btn {
        width: 100%;
        min-width: 0;
    }
}

/* =========================================
   PREVENT PAGE SCROLL WHILE MODAL IS OPEN
========================================= */

body:has(#changePasswordModal[style*="display: flex"]) {
    overflow: hidden;
}




</style>


<!-- =====================================================
     CHANGE PASSWORD MODAL
====================================================== -->

<div id="changePasswordModal" class="modal">

    <div class="modal-content password-modal">

        <!-- HEADER -->
        <div class="edit-header">

            <h2>
                <i class="fa-solid fa-lock"></i>
                Change Password
            </h2>

            <span
                class="close"
                onclick="closeChangePassword()"
                title="Close"
            >
                &times;
            </span>

        </div>


        <!-- FORM -->
        <form
            action="../php/change_password.php"
            method="POST"
            id="changePasswordForm"
            autocomplete="off"
        >

            <!-- Username / Email for browser password manager -->
            <input
                type="text"
                name="username"
                value="<?= htmlspecialchars(
                    $user['email'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
                autocomplete="username"
                tabindex="-1"
                aria-hidden="true"
                style="
                    position:absolute;
                    width:1px;
                    height:1px;
                    opacity:0;
                    pointer-events:none;
                "
            >


            <div class="password-content">

                <p class="password-description">
                    For your security, enter your current password
                    before creating a new one.
                </p>


                <!-- CURRENT PASSWORD -->
                <div class="form-group">

                    <label for="currentPassword">
                        Current Password
                    </label>

                    <div class="password-input">

                        <input
                            type="password"
                            id="currentPassword"
                            name="current_password"
                            placeholder="Enter current password"
                            autocomplete="current-password"
                            required
                        >

                        <i
                            class="fa-solid fa-eye password-toggle"
                            onclick="togglePassword(
                                'currentPassword',
                                this
                            )"
                            title="Show password"
                        ></i>

                    </div>

                </div>


                <!-- NEW PASSWORD -->
                <div class="form-group">

                    <label for="newPassword">
                        New Password
                    </label>

                    <div class="password-input">

                        <input
                            type="password"
                            id="newPassword"
                            name="new_password"
                            placeholder="Enter new password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <i
                            class="fa-solid fa-eye password-toggle"
                            onclick="togglePassword(
                                'newPassword',
                                this
                            )"
                            title="Show password"
                        ></i>

                    </div>

                    <small>
                        Password must be at least 8 characters.
                    </small>

                </div>


                <!-- CONFIRM PASSWORD -->
                <div class="form-group">

                    <label for="confirmPassword">
                        Confirm New Password
                    </label>

                    <div class="password-input">

                        <input
                            type="password"
                            id="confirmPassword"
                            name="confirm_password"
                            placeholder="Confirm new password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <i
                            class="fa-solid fa-eye password-toggle"
                            onclick="togglePassword(
                                'confirmPassword',
                                this
                            )"
                            title="Show password"
                        ></i>

                    </div>

                </div>

            </div>


            <!-- BUTTONS -->
            <div class="button-group">

                <button
                    type="button"
                    class="cancel-btn"
                    onclick="closeChangePassword()"
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    class="save-btn"
                    id="changePasswordSubmit"
                >
                    <i class="fa-solid fa-key"></i>
                    Change Password
                </button>

            </div>

        </form>

    </div>

</div>


<script>

/* =========================================================
   OPEN CHANGE PASSWORD
   NOTE:
   account.php already contains this function.
   This fallback only defines it if it does not already exist.
========================================================= */

if (typeof window.openChangePassword !== "function") {

    window.openChangePassword = function () {

        const modal =
            document.getElementById("changePasswordModal");

        if (!modal) {
            console.error(
                "Change Password modal was not found."
            );
            return;
        }

        modal.style.display = "flex";
    };

}


/* =========================================================
   CLOSE CHANGE PASSWORD
========================================================= */

window.closeChangePassword = function () {

    const modal =
        document.getElementById("changePasswordModal");

    const form =
        document.getElementById("changePasswordForm");

    if (!modal) {
        return;
    }

    modal.style.display = "none";

    if (form) {
        form.reset();
    }

    /*
     * Only reset the three password fields.
     * Do NOT change the hidden username field.
     */
    const passwordFields = [
        "currentPassword",
        "newPassword",
        "confirmPassword"
    ];

    passwordFields.forEach(function (id) {

        const input =
            document.getElementById(id);

        if (input) {
            input.type = "password";
        }

    });


    /* Reset eye icons */
    document
        .querySelectorAll(
            "#changePasswordModal .password-toggle"
        )
        .forEach(function (icon) {

            icon.classList.remove("fa-eye-slash");
            icon.classList.add("fa-eye");

            icon.setAttribute(
                "title",
                "Show password"
            );

        });


    /* Restore submit button */
    const submitButton =
        document.getElementById(
            "changePasswordSubmit"
        );

    if (submitButton) {

        submitButton.disabled = false;

        submitButton.innerHTML =
            '<i class="fa-solid fa-key"></i> ' +
            'Change Password';

    }

};


/* =========================================================
   TOGGLE PASSWORD
========================================================= */

window.togglePassword = function (
    inputId,
    icon
) {

    const input =
        document.getElementById(inputId);

    if (!input || !icon) {
        return;
    }

    if (input.type === "password") {

        input.type = "text";

        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");

        icon.setAttribute(
            "title",
            "Hide password"
        );

    } else {

        input.type = "password";

        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");

        icon.setAttribute(
            "title",
            "Show password"
        );

    }

};


/* =========================================================
   SUBMIT CHANGE PASSWORD
========================================================= */

document.addEventListener(
    "DOMContentLoaded",
    function () {

        const form =
            document.getElementById(
                "changePasswordForm"
            );

        if (!form) {
            return;
        }


        form.addEventListener(
            "submit",
            async function (event) {

                event.preventDefault();


                const currentPassword =
                    document.getElementById(
                        "currentPassword"
                    ).value.trim();

                const newPassword =
                    document.getElementById(
                        "newPassword"
                    ).value;

                const confirmPassword =
                    document.getElementById(
                        "confirmPassword"
                    ).value;


                /* ==============================
                   FRONTEND VALIDATION
                ============================== */

                if (currentPassword === "") {

                    Swal.fire({
                        icon: "warning",
                        title: "Current Password Required",
                        text:
                            "Please enter your current password.",
                        confirmButtonColor: "#2e7d32"
                    });

                    return;
                }


                if (newPassword.length < 8) {

                    Swal.fire({
                        icon: "warning",
                        title: "Password Too Short",
                        text:
                            "Your new password must be at least 8 characters.",
                        confirmButtonColor: "#2e7d32"
                    });

                    return;
                }


                if (newPassword !== confirmPassword) {

                    Swal.fire({
                        icon: "error",
                        title: "Passwords Do Not Match",
                        text:
                            "The new password and confirmation password must match.",
                        confirmButtonColor: "#d32f2f"
                    });

                    return;
                }


                if (
                    currentPassword === newPassword
                ) {

                    Swal.fire({
                        icon: "warning",
                        title: "Same Password",
                        text:
                            "Your new password must be different from your current password.",
                        confirmButtonColor: "#2e7d32"
                    });

                    return;
                }


                /* ==============================
                   DISABLE BUTTON
                ============================== */

                const submitButton =
                    document.getElementById(
                        "changePasswordSubmit"
                    );

                if (submitButton) {

                    submitButton.disabled = true;

                    submitButton.innerHTML =
                        '<i class="fa-solid fa-spinner fa-spin"></i> ' +
                        'Changing...';

                }


                /* ==============================
                   SEND REQUEST
                ============================== */

                try {

                    const formData =
                        new FormData(form);

                    const response =
                        await fetch(
                            form.action,
                            {
                                method: "POST",
                                body: formData,
                                credentials: "same-origin",
                                headers: {
                                    "X-Requested-With":
                                        "XMLHttpRequest",
                                    "Accept":
                                        "application/json"
                                }
                            }
                        );


                    const text =
                        await response.text();


                    let result;

                    try {

                        result =
                            JSON.parse(text);

                    } catch (jsonError) {

                        console.error(
                            "Invalid JSON response:",
                            text
                        );

                        throw new Error(
                            "The server returned an invalid response."
                        );

                    }


                    /* ==============================
                       SUCCESS
                    ============================== */

                    if (
                        result.success === true
                    ) {

                        closeChangePassword();


                        Swal.fire({
                            icon: "success",
                            title: "Password Changed!",
                            text:
                                result.message ||
                                "Your password has been changed successfully.",
                            confirmButtonColor:
                                "#2e7d32",
                            confirmButtonText:
                                "OK"
                        });


                        return;
                    }


                    /* ==============================
                       SERVER ERROR
                    ============================== */

                    Swal.fire({
                        icon: "error",
                        title: "Password Change Failed",
                        text:
                            result.message ||
                            "Unable to change your password.",
                        confirmButtonColor:
                            "#d32f2f",
                        confirmButtonText:
                            "OK"
                    });


                } catch (error) {

                    console.error(
                        "Change password error:",
                        error
                    );

                    Swal.fire({
                        icon: "error",
                        title: "Something Went Wrong",
                        text:
                            error.message ||
                            "Unable to connect to the server.",
                        confirmButtonColor:
                            "#d32f2f"
                    });


                } finally {

                    /* ==============================
                       RESTORE BUTTON
                    ============================== */

                    if (submitButton) {

                        submitButton.disabled = false;

                        submitButton.innerHTML =
                            '<i class="fa-solid fa-key"></i> ' +
                            'Change Password';

                    }

                }

            }
        );

    }
);


/* =========================================================
   CLOSE WHEN CLICKING OUTSIDE
========================================================= */

window.addEventListener(
    "click",
    function (event) {

        const modal =
            document.getElementById(
                "changePasswordModal"
            );

        if (
            modal &&
            event.target === modal
        ) {

            closeChangePassword();

        }

    }
);


/* =========================================================
   ESCAPE KEY
========================================================= */

document.addEventListener(
    "keydown",
    function (event) {

        if (event.key !== "Escape") {
            return;
        }

        const modal =
            document.getElementById(
                "changePasswordModal"
            );

        if (
            modal &&
            modal.style.display === "flex"
        ) {

            closeChangePassword();

        }

    }
);

</script>
