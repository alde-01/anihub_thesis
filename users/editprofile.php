<style>

/* =========================================================
   EDIT PROFILE MODAL
========================================================= */

.edit-profile-overlay {
    position: fixed;
    inset: 0;

    z-index: 5000;

    display: none;
    align-items: center;
    justify-content: center;

    padding: 20px;

    background: rgba(0, 0, 0, 0.48);

    overflow-y: auto;
}

.edit-profile-overlay.show {
    display: flex;
}


/* =========================================================
   MODAL
========================================================= */

.edit-profile-modal {
    width: 620px;
    max-width: 100%;

    max-height: calc(100vh - 40px);

    background: #ffffff;

    border-radius: 14px;

    overflow: hidden;

    box-shadow:
        0 15px 50px rgba(0, 0, 0, 0.20);

    animation: editProfilePopup 0.22s ease;
}

@keyframes editProfilePopup {

    from {
        opacity: 0;
        transform: translateY(-18px) scale(0.98);
    }

    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }

}


/* =========================================================
   HEADER
========================================================= */

.edit-header {
    display: flex;

    align-items: center;
    justify-content: space-between;

    padding: 17px 22px;

    background: #256428;

    color: #ffffff;
}

.edit-header h2 {
    margin: 0;

    display: flex;
    align-items: center;

    gap: 9px;

    font-size: 18px;
    font-weight: 700;
}

.edit-header h2 i {
    font-size: 16px;
}

.edit-close {
    width: 32px;
    height: 32px;

    border: none;
    border-radius: 50%;

    background: transparent;

    color: #ffffff;

    font-size: 24px;

    line-height: 1;

    cursor: pointer;

    display: flex;
    align-items: center;
    justify-content: center;

    transition: background 0.2s ease;
}

.edit-close:hover {
    background: rgba(255, 255, 255, 0.15);
}


/* =========================================================
   MODAL BODY
========================================================= */

.edit-profile-body {
    max-height: calc(100vh - 125px);

    overflow-y: auto;

    padding-bottom: 4px;
}


/* =========================================================
   PROFILE PHOTO
========================================================= */

.edit-photo-section {
    display: flex;

    flex-direction: column;
    align-items: center;

    padding: 22px 20px 18px;

    background: #f8fcf8;

    border-bottom: 1px solid #e4eee4;
}

.edit-profile-preview {
    width: 105px;
    height: 105px;

    object-fit: cover;

    border-radius: 50%;

    border: 4px solid #b7f2b7;

    background: #ffffff;

    display: block;
}

.edit-photo-label {
    margin-top: 10px;

    display: inline-flex;
    align-items: center;

    gap: 7px;

    padding: 8px 14px;

    border-radius: 7px;

    background: #256428;

    color: #ffffff;

    font-size: 11px;
    font-weight: 700;

    cursor: pointer;

    transition:
        background 0.2s ease,
        transform 0.2s ease;
}

.edit-photo-label:hover {
    background: #1e5121;

    transform: translateY(-1px);
}

.edit-photo-label input {
    display: none;
}

.edit-photo-note {
    margin: 7px 0 0;

    color: #7a847a;

    font-size: 10px;

    text-align: center;
}


/* =========================================================
   SECTION
========================================================= */

.edit-section {
    padding: 18px 24px 0;
}

.edit-section-title {
    display: flex;
    align-items: center;

    gap: 8px;

    margin-bottom: 13px;

    padding-bottom: 9px;

    border-bottom: 1px solid #e8eee8;

    color: #256428;

    font-size: 14px;
    font-weight: 700;
}

.edit-section-title i {
    font-size: 13px;
}


/* =========================================================
   FORM GRID
========================================================= */

.edit-form-grid {
    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 12px;
}

.edit-form-group {
    min-width: 0;
}

.edit-form-group.full {
    grid-column: 1 / -1;
}

.edit-form-group label {
    display: block;

    margin-bottom: 5px;

    color: #4d574d;

    font-size: 11px;
    font-weight: 700;
}

.edit-form-group input,
.edit-form-group select,
.edit-form-group textarea {
    width: 100%;

    min-height: 38px;

    padding: 9px 11px;

    border: 1px solid #d8e2d8;

    border-radius: 7px;

    outline: none;

    background: #ffffff;

    color: #263326;

    font-size: 12px;

    box-sizing: border-box;

    transition:
        border-color 0.2s ease,
        box-shadow 0.2s ease;
}

.edit-form-group textarea {
    min-height: 75px;

    resize: vertical;
}

.edit-form-group input:focus,
.edit-form-group select:focus,
.edit-form-group textarea:focus {
    border-color: #256428;

    box-shadow:
        0 0 0 3px rgba(37, 100, 40, 0.08);
}

.edit-form-group input::placeholder {
    color: #a0aaa0;
}


/* =========================================================
   READ-ONLY FIELD
========================================================= */

.edit-readonly {
    background: #f3f6f3 !important;

    color: #788078 !important;

    cursor: not-allowed;
}


/* =========================================================
   FOOTER BUTTONS
========================================================= */

.edit-button-group {
    display: flex;

    align-items: center;
    justify-content: flex-end;

    gap: 9px;

    margin-top: 20px;

    padding: 15px 24px 20px;

    border-top: 1px solid #edf1ed;

    background: #ffffff;
}

.edit-cancel-btn,
.edit-save-btn {
    min-height: 37px;

    padding: 0 16px;

    border-radius: 7px;

    border: none;

    font-size: 11px;
    font-weight: 700;

    cursor: pointer;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    gap: 6px;

    transition:
        background 0.2s ease,
        transform 0.2s ease;
}

.edit-cancel-btn {
    background: #eeeeee;

    color: #555555;
}

.edit-cancel-btn:hover {
    background: #e1e1e1;
}

.edit-save-btn {
    background: #256428;

    color: #ffffff;
}

.edit-save-btn:hover {
    background: #1e5121;

    transform: translateY(-1px);
}

.edit-save-btn:disabled {
    opacity: 0.65;

    cursor: not-allowed;

    transform: none;
}


/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 650px) {

    .edit-profile-overlay {
        padding: 10px;
    }

    .edit-profile-modal {
        max-height: calc(100vh - 20px);

        border-radius: 11px;
    }

    .edit-profile-body {
        max-height: calc(100vh - 90px);
    }

    .edit-header {
        padding: 14px 16px;
    }

    .edit-header h2 {
        font-size: 16px;
    }

    .edit-section {
        padding: 16px 17px 0;
    }

    .edit-form-grid {
        grid-template-columns: 1fr;

        gap: 11px;
    }

    .edit-form-group.full {
        grid-column: auto;
    }

    .edit-button-group {
        padding: 14px 17px 17px;
    }

    .edit-cancel-btn,
    .edit-save-btn {
        flex: 1;
    }

}

</style>


<!-- =========================================================
     EDIT PROFILE MODAL
========================================================= -->

<div
    id="editProfileModal"
    class="edit-profile-overlay"
    aria-hidden="true"
>

    <div
        class="edit-profile-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="editProfileTitle"
    >

        <!-- HEADER -->

        <div class="edit-header">

            <h2 id="editProfileTitle">

                <i class="fa-solid fa-user-pen"></i>

                Edit Profile

            </h2>


            <button
                type="button"
                class="edit-close"
                onclick="closeEditProfile()"
                aria-label="Close"
            >

                &times;

            </button>

        </div>


        <!-- BODY -->

        <div class="edit-profile-body">

            <form
                id="editProfileForm"
                action="../php/update_profile.php"
                method="POST"
                enctype="multipart/form-data"
            >

                <!-- PROFILE PHOTO -->

                <div class="edit-photo-section">

                    <img
                        id="profilePreview"
                        class="edit-profile-preview"
                        src="<?= !empty($user['user_img'])
                            ? '../uploads/profiles/' . htmlspecialchars($user['user_img'])
                            : '../uploads/profiles/default.png'; ?>"
                        alt="Profile Picture"
                    >


                    <label class="edit-photo-label">

                        <i class="fa-solid fa-camera"></i>

                        Change Photo

                        <input
                            type="file"
                            name="user_img"
                            id="profileImageInput"
                            accept="image/jpeg,image/png,image/jpg"
                            onchange="previewProfile(event)"
                        >

                    </label>


                    <p class="edit-photo-note">
                        JPG or PNG only. Maximum 5 MB.
                    </p>

                </div>


                <!-- PERSONAL INFORMATION -->

                <section class="edit-section">

                    <div class="edit-section-title">

                        <i class="fa-solid fa-user"></i>

                        Personal Information

                    </div>


                    <div class="edit-form-grid">

                        <!-- FIRST NAME -->

                        <div class="edit-form-group">

                            <label for="editFirstname">
                                First Name
                            </label>

                            <input
                                type="text"
                                id="editFirstname"
                                name="firstname"
                                value="<?= htmlspecialchars(
                                    $user['firstname'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>"
                                required
                            >

                        </div>


                        <!-- MIDDLE NAME -->

                        <div class="edit-form-group">

                            <label for="editMiddlename">
                                Middle Name
                            </label>

                            <input
                                type="text"
                                id="editMiddlename"
                                name="middlename"
                                value="<?= htmlspecialchars(
                                    $user['middlename'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>"
                            >

                        </div>


                        <!-- LAST NAME -->

                        <div class="edit-form-group">

                            <label for="editLastname">
                                Last Name
                            </label>

                            <input
                                type="text"
                                id="editLastname"
                                name="lastname"
                                value="<?= htmlspecialchars(
                                    $user['lastname'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>"
                                required
                            >

                        </div>


                        <!-- SUFFIX -->

                        <div class="edit-form-group">

                            <label for="editSuffix">
                                Suffix
                            </label>

                            <input
                                type="text"
                                id="editSuffix"
                                name="suffix"
                                placeholder="Jr., Sr., III"
                                value="<?= htmlspecialchars(
                                    $user['suffix'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>"
                            >

                        </div>


                        <div class="edit-form-group">

                            <label for="editContact">
                                Contact Number
                            </label>

                            <input
                                type="text"
                                id="editContact"
                                name="contact_no"
                                value="<?= htmlspecialchars(
                                    $user['contact_no'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>"
                                required
                            >

                        </div>


                        <!-- EMAIL -->

                        <div class="edit-form-group">

                            <label for="editEmail">
                                Email Address
                            </label>

                            <input
                                type="email"
                                id="editEmail"
                                class="edit-readonly"
                                value="<?= htmlspecialchars(
                                    $user['email'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>"
                                readonly
                            >

                        </div>

                    </div>

                </section>


                <!-- ADDRESS -->

                <section class="edit-section">

                    <div class="edit-section-title">

                        <i class="fa-solid fa-location-dot"></i>

                        Address

                    </div>


                    <div class="edit-form-grid">

                        <!-- BARANGAY -->

                        <div class="edit-form-group">

                            <label for="editBarangay">
                                Barangay
                            </label>

                            <input
                                type="text"
                                id="editBarangay"
                                name="barangay"
                                value="<?= htmlspecialchars(
                                    $user['barangay'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>"
                                required
                            >

                        </div>


                        <!-- MUNICIPALITY -->

                        <div class="edit-form-group">

                            <label for="editMunicipality">
                                Municipality
                            </label>

                            <input
                                type="text"
                                id="editMunicipality"
                                name="municipality"
                                value="<?= htmlspecialchars(
                                    $user['municipality'] ?? 'Calinog',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>"
                                class="edit-readonly"
                                readonly
                            >

                        </div>


                        <!-- PROVINCE -->

                        <div class="edit-form-group full">

                            <label for="editProvince">
                                Province
                            </label>

                            <input
                                type="text"
                                id="editProvince"
                                name="province"
                                value="<?= htmlspecialchars(
                                    $user['province'] ?? 'Iloilo',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>"
                                class="edit-readonly"
                                readonly
                            >

                        </div>

                    </div>

                </section>


                <!-- ASSOCIATION INFORMATION -->

                <section class="edit-section">

                <div class="edit-section-title">
                    <i class="fa-solid fa-people-group"></i>
                    Association Information
                </div>

                <div class="edit-form-grid">

                    <!-- ASSOCIATION NAME -->
                    <div class="edit-form-group">

                        <label for="editAssociation">
                            Association Name
                        </label>

                        <input
                            type="text"
                            id="editAssociation"
                            name="association_name"
                            placeholder="Enter association name"
                            value="<?= htmlspecialchars(
                                $user['association_name'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                        >

                    </div>

                    <!-- CONTACT PERSON -->
                    <div class="edit-form-group">

                        <label for="editContactPerson">
                            Contact Person
                        </label>

                        <input
                            type="text"
                            id="editContactPerson"
                            name="contact_person"
                            placeholder="Enter contact person"
                            value="<?= htmlspecialchars(
                                $user['contact_person'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                        >

                    </div>

                </div>

                </section>



                <!-- BUTTONS -->

                <div class="edit-button-group">

                    <button
                        type="button"
                        class="edit-cancel-btn"
                        onclick="closeEditProfile()"
                    >

                        Cancel

                    </button>


                    <button
                        type="submit"
                        class="edit-save-btn"
                        id="saveProfileBtn"
                    >

                        <i class="fa-solid fa-floppy-disk"></i>

                        Save Changes

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<script>

/* =========================================================
   EDIT PROFILE MODAL
========================================================= */

function openEditProfile() {

    const modal = document.getElementById('editProfileModal');

    if (!modal) {
        console.error('Edit Profile modal was not found.');
        return;
    }

    modal.classList.add('show');
    modal.setAttribute('aria-hidden', 'false');

    document.body.style.overflow = 'hidden';
}


function closeEditProfile() {

    const modal = document.getElementById('editProfileModal');

    if (!modal) {
        return;
    }

    modal.classList.remove('show');
    modal.setAttribute('aria-hidden', 'true');

    document.body.style.overflow = '';
}


/* =========================================================
   PROFILE IMAGE PREVIEW
========================================================= */

function previewProfile(event) {

    const file =
        event.target.files &&
        event.target.files[0];

    const preview =
        document.getElementById('profilePreview');

    if (!file || !preview) {
        return;
    }

    const allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/jpg'
    ];

    if (!allowedTypes.includes(file.type)) {

        Swal.fire({
            icon: 'error',
            title: 'Invalid Image',
            text: 'Please select a JPG or PNG image.',
            confirmButtonColor: '#256428'
        });

        event.target.value = '';
        return;
    }

    if (file.size > 5 * 1024 * 1024) {

        Swal.fire({
            icon: 'error',
            title: 'File Too Large',
            text: 'Profile image must not exceed 5 MB.',
            confirmButtonColor: '#256428'
        });

        event.target.value = '';
        return;
    }

    const reader = new FileReader();

    reader.onload = function (e) {

        preview.src = e.target.result;

    };

    reader.onerror = function () {

        Swal.fire({
            icon: 'error',
            title: 'Preview Error',
            text: 'Unable to preview the selected image.',
            confirmButtonColor: '#256428'
        });

        event.target.value = '';
    };

    reader.readAsDataURL(file);
}


/* =========================================================
   CLICK OUTSIDE MODAL
========================================================= */

document.addEventListener('click', function (event) {

    const modal =
        document.getElementById('editProfileModal');

    if (!modal) {
        return;
    }

    if (
        event.target === modal &&
        modal.classList.contains('show')
    ) {
        closeEditProfile();
    }

});


/* =========================================================
   ESC KEY
========================================================= */

document.addEventListener('keydown', function (event) {

    if (event.key !== 'Escape') {
        return;
    }

    const modal =
        document.getElementById('editProfileModal');

    if (
        modal &&
        modal.classList.contains('show')
    ) {
        closeEditProfile();
    }

});


/* =========================================================
   RESET SAVE BUTTON
========================================================= */

function resetSaveButton() {

    const saveButton =
        document.getElementById('saveProfileBtn');

    if (!saveButton) {
        return;
    }

    saveButton.disabled = false;

    saveButton.innerHTML =
        '<i class="fa-solid fa-floppy-disk"></i> Save Changes';
}


/* =========================================================
   SUBMIT EDIT PROFILE
========================================================= */

document.addEventListener('DOMContentLoaded', function () {

    const form =
        document.getElementById('editProfileForm');

    const saveButton =
        document.getElementById('saveProfileBtn');

    if (!form || !saveButton) {

        console.error(
            'Edit profile form or save button not found.'
        );

        return;
    }


    /* =====================================================
       SUBMIT
    ===================================================== */

    form.addEventListener('submit', async function (event) {

        event.preventDefault();


        /* -------------------------------------------------
           PREVENT DOUBLE SUBMISSION
        ------------------------------------------------- */

        if (saveButton.disabled) {
            return;
        }


        /* -------------------------------------------------
           VALIDATE
        ------------------------------------------------- */

        if (!form.checkValidity()) {

            form.reportValidity();

            return;
        }


        /* -------------------------------------------------
           DISABLE BUTTON
        ------------------------------------------------- */

        saveButton.disabled = true;

        saveButton.innerHTML =
            '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';


        /* -------------------------------------------------
           FORM DATA
        ------------------------------------------------- */

        const formData =
            new FormData(form);


        /* -------------------------------------------------
           ABORT CONTROLLER
        ------------------------------------------------- */

        const controller =
            new AbortController();

        const timeout =
            setTimeout(function () {

                controller.abort();

            }, 30000);


        try {

            /* ---------------------------------------------
               SEND REQUEST
            --------------------------------------------- */

            const response =
                await fetch(
                    form.action,
                    {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'Accept': 'application/json'
                        },
                        credentials: 'same-origin',
                        signal: controller.signal
                    }
                );


            clearTimeout(timeout);


            /* ---------------------------------------------
               READ RESPONSE
            --------------------------------------------- */

            const responseText =
                await response.text();


            console.log(
                'Update profile status:',
                response.status
            );

            console.log(
                'Update profile response:',
                responseText
            );


            if (!responseText.trim()) {

                throw new Error(
                    'The server returned an empty response.'
                );
            }


            /* ---------------------------------------------
               PARSE JSON
            --------------------------------------------- */

            let result;

            try {

                result =
                    JSON.parse(responseText);

            } catch (error) {

                console.error(
                    'Invalid JSON response:',
                    responseText
                );

                throw new Error(
                    'The server returned an invalid response.'
                );
            }


            /* ---------------------------------------------
               SUCCESS
            --------------------------------------------- */

            if (
                response.ok &&
                result.success === true
            ) {

                /* -----------------------------------------
                   UPDATE PROFILE IMAGE
                ----------------------------------------- */

                if (
                    result.user &&
                    result.user.user_img
                ) {

                    const imagePath =
                        '../uploads/profiles/' +
                        result.user.user_img +
                        '?v=' +
                        Date.now();


                    document
                        .querySelectorAll(
                            '.profile-image, ' +
                            '.user-profile-image, ' +
                            '.account-profile-image, ' +
                            '.uimage'
                        )
                        .forEach(function (img) {

                            img.src = imagePath;

                        });


                    const preview =
                        document.getElementById(
                            'profilePreview'
                        );

                    if (preview) {

                        preview.src =
                            imagePath;
                    }
                }


                /* -----------------------------------------
                   UPDATE USERNAME
                ----------------------------------------- */

                if (
                    result.user &&
                    typeof result.user.firstname !== 'undefined'
                ) {

                    const fullName =
                        [
                            result.user.firstname,
                            result.user.middlename,
                            result.user.lastname,
                            result.user.suffix
                        ]
                        .filter(function (value) {
                            return value &&
                                value.trim() !== '';
                        })
                        .join(' ');


                    document
                        .querySelectorAll(
                            '.username, ' +
                            '.user-name, ' +
                            '#userName'
                        )
                        .forEach(function (element) {

                            /*
                             * Do not replace the entire user-name
                             * container if it contains an image.
                             *
                             * Only update text nodes where possible.
                             */
                            if (
                                element.classList.contains(
                                    'user-name'
                                )
                            ) {

                                const image =
                                    element.querySelector(
                                        'img'
                                    );

                                if (image) {

                                    Array
                                        .from(element.childNodes)
                                        .forEach(function (node) {

                                            if (
                                                node.nodeType ===
                                                Node.TEXT_NODE
                                            ) {

                                                node.textContent =
                                                    ' ' +
                                                    fullName.toUpperCase();
                                            }

                                        });

                                } else {

                                    element.textContent =
                                        fullName.toUpperCase();
                                }

                            } else {

                                element.textContent =
                                    fullName.toUpperCase();
                            }

                        });
                }


                /* -----------------------------------------
                   CLOSE MODAL FIRST
                ----------------------------------------- */

                closeEditProfile();

                resetSaveButton();


                /* -----------------------------------------
                   SUCCESS MESSAGE
                ----------------------------------------- */

                await Swal.fire({

                    icon: 'success',

                    title: 'Profile Updated!',

                    text:
                        result.message ||
                        'Your profile has been updated successfully.',

                    confirmButtonColor:
                        '#256428',

                    confirmButtonText:
                        'OK',

                    allowOutsideClick:
                        false

                });


                return;
            }


            /* ---------------------------------------------
               SERVER ERROR
            --------------------------------------------- */

            Swal.fire({

                icon: 'error',

                title: 'Update Failed',

                text:
                    result.message ||
                    'Unable to update your profile. Please try again.',

                confirmButtonColor:
                    '#256428',

                confirmButtonText:
                    'OK'

            });


            resetSaveButton();


        } catch (error) {

            clearTimeout(timeout);


            console.error(
                'Profile update error:',
                error
            );


            let message =
                'Unable to update your profile right now. Please try again.';


            if (error.name === 'AbortError') {

                message =
                    'The request took too long to complete. Please try again.';

            } else if (error.message) {

                message =
                    error.message;
            }


            Swal.fire({

                icon: 'error',

                title: 'Something Went Wrong',

                text: message,

                confirmButtonColor:
                    '#256428',

                confirmButtonText:
                    'OK'

            });


            resetSaveButton();
        }

    });

});


/* =========================================================
   RESET SAVE BUTTON
========================================================= */

function resetSaveButton() {

    const saveButton =
        document.getElementById('saveProfileBtn');

    if (!saveButton) {
        return;
    }

    saveButton.disabled = false;

    saveButton.innerHTML =
        '<i class="fa-solid fa-floppy-disk"></i> Save Changes';
}





</script>


