<?php

/* ===========================
   RATING DISTRIBUTION
=========================== */

$stmt = $pdo->prepare("
    SELECT
        r.ratings,
        COUNT(*) AS total

    FROM reservation r

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    WHERE ue.user_id = ?
      AND r.ratings > 0

    GROUP BY r.ratings

    ORDER BY r.ratings
");

$stmt->execute([$user_id]);

$ratings = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ===========================
   TOP RATED EQUIPMENT
=========================== */

$stmt = $pdo->prepare("
    SELECT
        e.equipment_name,

        ROUND(AVG(r.ratings), 2) AS average_rating,

        COUNT(r.ratings) AS reviews

    FROM reservation r

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    INNER JOIN equipment e
        ON ue.equipment_id = e.equipment_id

    WHERE ue.user_id = ?
      AND r.ratings > 0

    GROUP BY
        ue.user_equipment_id,
        e.equipment_name

    ORDER BY average_rating DESC

    LIMIT 5
");

$stmt->execute([$user_id]);

$topRated = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ===========================
   LATEST REVIEWS
=========================== */

$stmt = $pdo->prepare("
    SELECT
        r.reservation_id,

        -- Renter full name
        TRIM(CONCAT_WS(' ',
            NULLIF(u.firstname, ''),
            NULLIF(u.middlename, ''),
            NULLIF(u.lastname, ''),
            NULLIF(u.suffix, '')
        )) AS name,

        -- Renter address
        TRIM(CONCAT_WS(', ',
            NULLIF(u.barangay, ''),
            NULLIF(u.municipality, ''),
            NULLIF(u.province, '')
        )) AS address,

        u.contact_no,
        u.email,

        e.equipment_name,

        r.ratings,
        r.review,

        r.start_date,
        r.end_date

    FROM reservation r

    INNER JOIN `user` u
        ON r.user_id = u.user_id

    INNER JOIN user_equipment ue
        ON r.user_equipment_id = ue.user_equipment_id

    INNER JOIN equipment e
        ON ue.equipment_id = e.equipment_id

    WHERE ue.user_id = ?
      AND r.ratings > 0
      AND r.review IS NOT NULL
      AND TRIM(r.review) != ''

    ORDER BY r.reservation_id DESC

    LIMIT 10
");

$stmt->execute([$user_id]);

$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<h2>Ratings Analytics</h2>

<div class="analytics-grid">

<div class="chart-card">

<h3>Ratings Distribution</h3>

<canvas id="ratingChart"></canvas>

</div>

<div class="table-card">

<h3>Top Rated Equipment</h3>

<table>

<tr>

<th>Equipment</th>

<th>Average</th>

<th>Reviews</th>

</tr>

<?php foreach($topRated as $row): ?>

<tr>

<td><?= htmlspecialchars($row['equipment_name']) ?></td>

<td><?= $row['average_rating'] ?></td>

<td><?= $row['reviews'] ?></td>

</tr>

<?php endforeach; ?>

</table>

</div>

</div>

<div class="table-card">

<h3>Latest Reviews</h3>

<table>

<tr>

<th>Renter</th>

<th>Equipment</th>

<th>Rating</th>

<th>Review</th>

</tr>

<?php foreach($reviews as $row): ?>

<tr>

<td><?= htmlspecialchars($row['name']) ?></td>

<td><?= htmlspecialchars($row['equipment_name']) ?></td>

<td>⭐ <?= $row['ratings'] ?></td>

<td><?= htmlspecialchars($row['review']) ?></td>

</tr>

<?php endforeach; ?>

</table>

</div>