
<?php

require_once __DIR__ . '/../db_connect.php';

$search     = trim($_GET['search'] ?? '');
$status     = trim($_GET['status'] ?? '');
$start_date = trim($_GET['start_date'] ?? '');
$end_date   = trim($_GET['end_date'] ?? '');

try {

    // =========================================================
    // BASE QUERY
    // =========================================================

    $sql = "
        SELECT

            -- =================================================
            -- RESERVATION INFORMATION
            -- =================================================

            r.reservation_id,
            r.start_date,
            r.end_date,
            r.quantity,
            r.remarks,
            r.status,
            r.return_status,
            r.ratings,
            r.review,
            r.payment_status,

            -- =================================================
            -- RENTER INFORMATION
            -- reservation.user_id -> user.user_id
            -- =================================================

            renter.user_id AS renter_id,

            CONCAT(
                renter.firstname,
                CASE
                    WHEN renter.middlename IS NOT NULL
                         AND renter.middlename != ''
                    THEN CONCAT(' ', renter.middlename)
                    ELSE ''
                END,
                CASE
                    WHEN renter.lastname IS NOT NULL
                         AND renter.lastname != ''
                    THEN CONCAT(' ', renter.lastname)
                    ELSE ''
                END,
                CASE
                    WHEN renter.suffix IS NOT NULL
                         AND renter.suffix != ''
                    THEN CONCAT(' ', renter.suffix)
                    ELSE ''
                END
            ) AS renter_name,

            renter.email AS renter_email,
            renter.contact_no AS renter_contact,

            CONCAT(
                renter.barangay,
                CASE
                    WHEN renter.municipality IS NOT NULL
                         AND renter.municipality != ''
                    THEN CONCAT(', ', renter.municipality)
                    ELSE ''
                END,
                CASE
                    WHEN renter.province IS NOT NULL
                         AND renter.province != ''
                    THEN CONCAT(', ', renter.province)
                    ELSE ''
                END
            ) AS renter_address,

            -- =================================================
            -- USER EQUIPMENT INFORMATION
            -- =================================================

            ue.user_equipment_id,
            ue.description,
            ue.rental_price,
            ue.quantity AS equipment_quantity,
            ue.status AS equipment_status,

            -- =================================================
            -- PROVIDER INFORMATION
            -- user_equipment.user_id -> user.user_id
            -- =================================================

            provider.user_id AS provider_id,

            CONCAT(
                provider.firstname,
                CASE
                    WHEN provider.middlename IS NOT NULL
                         AND provider.middlename != ''
                    THEN CONCAT(' ', provider.middlename)
                    ELSE ''
                END,
                CASE
                    WHEN provider.lastname IS NOT NULL
                         AND provider.lastname != ''
                    THEN CONCAT(' ', provider.lastname)
                    ELSE ''
                END,
                CASE
                    WHEN provider.suffix IS NOT NULL
                         AND provider.suffix != ''
                    THEN CONCAT(' ', provider.suffix)
                    ELSE ''
                END
            ) AS provider_name,

            provider.email AS provider_email,
            provider.contact_no AS provider_contact,

            CONCAT(
                provider.barangay,
                CASE
                    WHEN provider.municipality IS NOT NULL
                         AND provider.municipality != ''
                    THEN CONCAT(', ', provider.municipality)
                    ELSE ''
                END,
                CASE
                    WHEN provider.province IS NOT NULL
                         AND provider.province != ''
                    THEN CONCAT(', ', provider.province)
                    ELSE ''
                END
            ) AS provider_address,

            provider.association_name,
            provider.contact_person,

            -- =================================================
            -- EQUIPMENT INFORMATION
            -- =================================================

            e.equipment_id,
            e.equipment_name,
            e.category,
            e.model,
            e.brand,
            e.equipment_img

        FROM reservation r

        -- =====================================================
        -- RENTER
        -- =====================================================

        LEFT JOIN `user` renter
            ON r.user_id = renter.user_id

        -- =====================================================
        -- USER EQUIPMENT
        -- =====================================================

        LEFT JOIN user_equipment ue
            ON r.user_equipment_id = ue.user_equipment_id

        -- =====================================================
        -- PROVIDER
        -- =====================================================

        LEFT JOIN `user` provider
            ON ue.user_id = provider.user_id

        -- =====================================================
        -- EQUIPMENT
        -- =====================================================

        LEFT JOIN equipment e
            ON ue.equipment_id = e.equipment_id

        WHERE 1 = 1
    ";


    // =========================================================
    // SEARCH FILTER
    // Renter / Equipment / Provider
    // =========================================================

    if ($search !== '') {

        $sql .= "
            AND (
                CONCAT(
                    renter.firstname, ' ',
                    renter.middlename, ' ',
                    renter.lastname, ' ',
                    renter.suffix
                ) LIKE :search

                OR e.equipment_name LIKE :search

                OR CONCAT(
                    provider.firstname, ' ',
                    provider.middlename, ' ',
                    provider.lastname, ' ',
                    provider.suffix
                ) LIKE :search

                OR e.category LIKE :search
                OR e.brand LIKE :search
                OR e.model LIKE :search
            )
        ";
    }


    // =========================================================
    // STATUS FILTER
    // =========================================================

    if ($status !== '') {

        $sql .= "
            AND LOWER(r.status) = LOWER(:status)
        ";
    }


    // =========================================================
    // DATE RANGE FILTER
    //
    // Finds reservations that overlap the selected dates.
    //
    // Example:
    // Search: September 10 - September 15
    //
    // A reservation from September 12 - September 14
    // will be included.
    // =========================================================

    if ($start_date !== '' && $end_date !== '') {

        $sql .= "
            AND r.start_date <= :end_date
            AND r.end_date >= :start_date
        ";
    }


    // =========================================================
    // ORDER
    //
    // reservation does not have created_at in the ERD.
    // =========================================================

    $sql .= "
        ORDER BY r.reservation_id DESC
    ";


    // =========================================================
    // PREPARE
    // =========================================================

    $stmt = $pdo->prepare($sql);


    // =========================================================
    // BIND SEARCH
    // =========================================================

    if ($search !== '') {

        $searchParam = '%' . $search . '%';

        $stmt->bindValue(
            ':search',
            $searchParam,
            PDO::PARAM_STR
        );
    }


    // =========================================================
    // BIND STATUS
    // =========================================================

    if ($status !== '') {

        $stmt->bindValue(
            ':status',
            $status,
            PDO::PARAM_STR
        );
    }


    // =========================================================
    // BIND DATES
    // =========================================================

    if ($start_date !== '' && $end_date !== '') {

        $stmt->bindValue(
            ':start_date',
            $start_date,
            PDO::PARAM_STR
        );

        $stmt->bindValue(
            ':end_date',
            $end_date,
            PDO::PARAM_STR
        );
    }


    // =========================================================
    // EXECUTE
    // =========================================================

    $stmt->execute();


    // =========================================================
    // FETCH RECORDS
    // =========================================================

    $rentalRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);


} catch (PDOException $e) {

    error_log(
        "Rental records query error: " .
        $e->getMessage()
    );

    die("Query failed. Please try again later.");
}

?>
