
<?php

require_once __DIR__ . '/../db_connect.php';

try {

    // =========================================================
    // TOTAL FARMERS / RENTERS
    // =========================================================

    $farmerCountStmt = $pdo->query("
        SELECT COUNT(*) AS total
        FROM `user`
    ");

    $totalFarmers = (int) $farmerCountStmt
        ->fetch(PDO::FETCH_ASSOC)['total'];


    // =========================================================
    // TOTAL PROVIDERS
    // =========================================================
    // A provider is a user who has at least one equipment
    // listing in user_equipment.
    // =========================================================

    $providerCountStmt = $pdo->query("
        SELECT COUNT(DISTINCT user_id) AS total
        FROM user_equipment
        WHERE user_id IS NOT NULL
    ");

    $totalProviders = (int) $providerCountStmt
        ->fetch(PDO::FETCH_ASSOC)['total'];


    // =========================================================
    // FETCH ALL RENTERS / USERS
    // =========================================================
    //
    // Includes:
    // - user_id
    // - fullname
    // - email
    // - contact
    // - address
    // - valid_id
    // - registration_status
    //
    // These are needed by the Admin Users page.
    // =========================================================

    $renterStmt = $pdo->prepare("

        SELECT

            u.user_id,

            CONCAT(
                COALESCE(u.firstname, ''),

                CASE
                    WHEN u.middlename IS NOT NULL
                         AND u.middlename != ''
                    THEN CONCAT(' ', u.middlename)
                    ELSE ''
                END,

                CASE
                    WHEN u.lastname IS NOT NULL
                         AND u.lastname != ''
                    THEN CONCAT(' ', u.lastname)
                    ELSE ''
                END,

                CASE
                    WHEN u.suffix IS NOT NULL
                         AND u.suffix != ''
                    THEN CONCAT(' ', u.suffix)
                    ELSE ''
                END
            ) AS fullname,

            u.email,

            u.contact_no,

            CONCAT(
                COALESCE(u.barangay, ''),

                CASE
                    WHEN u.municipality IS NOT NULL
                         AND u.municipality != ''
                    THEN CONCAT(', ', u.municipality)
                    ELSE ''
                END,

                CASE
                    WHEN u.province IS NOT NULL
                         AND u.province != ''
                    THEN CONCAT(', ', u.province)
                    ELSE ''
                END
            ) AS address,

            u.valid_id,

            COALESCE(
                NULLIF(u.registration_status, ''),
                'pending'
            ) AS registration_status,

            u.association_name,

            u.contact_person,

            u.user_img,

            u.created_at

        FROM `user` u

        ORDER BY fullname ASC

    ");

    $renterStmt->execute();

    $renters = $renterStmt->fetchAll(PDO::FETCH_ASSOC);


    // =========================================================
    // FETCH PROVIDERS
    // =========================================================
    //
    // A provider is a user who has at least one equipment
    // listing in user_equipment.
    //
    // DISTINCT/GROUP BY prevents the same provider from
    // appearing multiple times when they have several
    // equipment listings.
    // =========================================================

    $providerStmt = $pdo->prepare("

        SELECT

            u.user_id,

            CONCAT(
                COALESCE(u.firstname, ''),

                CASE
                    WHEN u.middlename IS NOT NULL
                         AND u.middlename != ''
                    THEN CONCAT(' ', u.middlename)
                    ELSE ''
                END,

                CASE
                    WHEN u.lastname IS NOT NULL
                         AND u.lastname != ''
                    THEN CONCAT(' ', u.lastname)
                    ELSE ''
                END,

                CASE
                    WHEN u.suffix IS NOT NULL
                         AND u.suffix != ''
                    THEN CONCAT(' ', u.suffix)
                    ELSE ''
                END
            ) AS fullname,

            u.email,

            u.contact_no,

            CONCAT(
                COALESCE(u.barangay, ''),

                CASE
                    WHEN u.municipality IS NOT NULL
                         AND u.municipality != ''
                    THEN CONCAT(', ', u.municipality)
                    ELSE ''
                END,

                CASE
                    WHEN u.province IS NOT NULL
                         AND u.province != ''
                    THEN CONCAT(', ', u.province)
                    ELSE ''
                END
            ) AS address,

            u.valid_id,

            COALESCE(
                NULLIF(u.registration_status, ''),
                'pending'
            ) AS registration_status,

            u.association_name,

            u.contact_person,

            u.user_img,

            u.created_at,

            COUNT(ue.user_equipment_id) AS equipment_count

        FROM `user` u

        INNER JOIN user_equipment ue
            ON u.user_id = ue.user_id

        GROUP BY

            u.user_id,
            u.firstname,
            u.middlename,
            u.lastname,
            u.suffix,
            u.email,
            u.contact_no,
            u.barangay,
            u.municipality,
            u.province,
            u.valid_id,
            u.registration_status,
            u.association_name,
            u.contact_person,
            u.user_img,
            u.created_at

        ORDER BY fullname ASC

    ");

    $providerStmt->execute();

    $providers = $providerStmt->fetchAll(PDO::FETCH_ASSOC);


} catch (PDOException $e) {

    // =========================================================
    // DATABASE ERROR HANDLING
    // =========================================================

    $totalFarmers = 0;
    $totalProviders = 0;

    $renters = [];
    $providers = [];

    error_log(
        "Admin user/provider query error: " .
        $e->getMessage()
    );

    die("Database error. Please try again later.");

}

?>

