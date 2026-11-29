
<?php

require_once __DIR__ . '/../db_connect.php';

// GET values from URL

$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');

try {

    // ==========================================
    // BASE QUERY
    // ==========================================
    //
    // New ERD relationship:
    //
    // user
    //   ↓ user_id
    // user_equipment
    //   ↓ equipment_id
    // equipment
    //
    // ==========================================

    $sql = "
        SELECT

            ue.user_equipment_id AS id,

            -- ==========================================
            -- EQUIPMENT INFORMATION
            -- ==========================================

            e.equipment_id,
            e.equipment_name,
            e.model,
            e.brand,
            e.category,
            e.equipment_img,

            -- ==========================================
            -- USER EQUIPMENT INFORMATION
            -- ==========================================

            ue.description,
            ue.rental_price,
            ue.quantity,
            ue.status,

            -- ==========================================
            -- PROVIDER INFORMATION
            -- ==========================================

            u.user_id AS provider_id,

            CONCAT(
                u.firstname,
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
            ) AS provider_name,

            CONCAT(
                u.barangay,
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
            ) AS provider_address,

            u.contact_no AS provider_contact,
            u.user_img AS provider_image,
            u.association_name,
            u.contact_person

        FROM user_equipment ue

        -- Connect user_equipment to equipment
        INNER JOIN equipment e
            ON ue.equipment_id = e.equipment_id

        -- Connect user_equipment to provider/user
        INNER JOIN `user` u
            ON ue.user_id = u.user_id

        WHERE 1 = 1
    ";


    // ==========================================
    // SEARCH
    // ==========================================
    // Search by:
    // - Equipment name
    // - Provider name
    // - Model
    // - Brand
    // ==========================================

    if ($search !== '') {

        $sql .= "
            AND (
                e.equipment_name LIKE :search
                OR CONCAT(
                    u.firstname, ' ',
                    u.middlename, ' ',
                    u.lastname, ' ',
                    u.suffix
                ) LIKE :search
                OR e.model LIKE :search
                OR e.brand LIKE :search
            )
        ";
    }


    // ==========================================
    // CATEGORY FILTER
    // ==========================================

    if ($category !== '') {

        $sql .= "
            AND e.category = :category
        ";
    }


    // ==========================================
    // ONLY ACTIVE EQUIPMENT
    // ==========================================

    $sql .= "
        AND ue.status = 'Active'
    ";


    // ==========================================
    // ONLY EQUIPMENT WITH AVAILABLE QUANTITY
    // ==========================================

    $sql .= "
        AND ue.quantity > 0
    ";


    // ==========================================
    // ORDER
    // ==========================================

    $sql .= "
        ORDER BY e.equipment_name ASC
    ";


    // ==========================================
    // PREPARE
    // ==========================================

    $stmt = $pdo->prepare($sql);


    // ==========================================
    // BIND SEARCH
    // ==========================================

    if ($search !== '') {

        $stmt->bindValue(
            ':search',
            '%' . $search . '%',
            PDO::PARAM_STR
        );
    }


    // ==========================================
    // BIND CATEGORY
    // ==========================================

    if ($category !== '') {

        $stmt->bindValue(
            ':category',
            $category,
            PDO::PARAM_STR
        );
    }


    // ==========================================
    // EXECUTE
    // ==========================================

    $stmt->execute();


    // ==========================================
    // FETCH RESULTS
    // ==========================================

    $equipment = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // ==========================================
    // TOTAL RESULTS
    // ==========================================

    $total = count($equipment);


} catch (PDOException $e) {

    http_response_code(500);

    die("Query failed: " . $e->getMessage());
}

?>

