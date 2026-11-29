<?php

/* =========================================================
   EQUIPMENT BY CATEGORY
========================================================= */

$stmt = $pdo->prepare("
    SELECT
        e.category,
        COUNT(*) AS total
    FROM user_equipment ue
    INNER JOIN equipment e
        ON ue.equipment_id = e.equipment_id
    WHERE ue.user_id = ?
    GROUP BY e.category
    ORDER BY total DESC
");

$stmt->execute([$user_id]);
$categoryData = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   EQUIPMENT STATUS
========================================================= */

$stmt = $pdo->prepare("
    SELECT
        status,
        COUNT(*) AS total
    FROM user_equipment
    WHERE user_id = ?
    GROUP BY status
");

$stmt->execute([$user_id]);
$statusData = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   TOP EQUIPMENT
========================================================= */

$stmt = $pdo->prepare("
    SELECT
        e.equipment_name,
        COUNT(r.reservation_id) AS rentals
    FROM user_equipment ue
    INNER JOIN equipment e
        ON ue.equipment_id = e.equipment_id
    INNER JOIN reservation r
        ON ue.user_equipment_id = r.user_equipment_id
    WHERE ue.user_id = ?
    GROUP BY
        ue.user_equipment_id,
        e.equipment_name
    HAVING COUNT(r.reservation_id) > 0
    ORDER BY rentals DESC
    LIMIT 5
");

$stmt->execute([$user_id]);
$topEquipment = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   EQUIPMENT INVENTORY
========================================================= */

$stmt = $pdo->prepare("
    SELECT
        e.equipment_name,
        e.category,
        ue.status
    FROM user_equipment ue
    INNER JOIN equipment e
        ON ue.equipment_id = e.equipment_id
    WHERE ue.user_id = ?
    ORDER BY e.equipment_name
");

$stmt->execute([$user_id]);
$equipmentList = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   EQUIPMENT RENTAL SCHEDULE
========================================================= */

$reservations = [];

try {

    $stmt = $pdo->prepare("
        SELECT
            r.reservation_id,

            e.equipment_name,

            r.start_date,
            r.end_date,
            r.status,

            /* RENTER FULL NAME */
            TRIM(
                CONCAT_WS(
                    ' ',
                    NULLIF(TRIM(u.firstname), ''),
                    NULLIF(TRIM(u.middlename), ''),
                    NULLIF(TRIM(u.lastname), ''),
                    NULLIF(TRIM(u.suffix), '')
                )
            ) AS renter_name,

            /* RENTER ADDRESS */
            TRIM(
                CONCAT_WS(
                    ', ',
                    NULLIF(TRIM(u.barangay), ''),
                    NULLIF(TRIM(u.municipality), ''),
                    NULLIF(TRIM(u.province), '')
                )
            ) AS address,

            u.contact_no,
            u.email

        FROM reservation r

        INNER JOIN user_equipment ue
            ON r.user_equipment_id = ue.user_equipment_id

        INNER JOIN equipment e
            ON ue.equipment_id = e.equipment_id

        INNER JOIN `user` u
            ON r.user_id = u.user_id

        /* ONLY EQUIPMENT OWNED BY THIS PROVIDER */
        WHERE ue.user_id = ?

        AND r.status IN (
            'Approved',
            'Ongoing'
        )

        ORDER BY r.start_date ASC
    ");

    $stmt->execute([$user_id]);

    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log(
        "Error loading equipment schedule: " .
        $e->getMessage()
    );

    $reservations = [];
}


/* =========================================================
   CONVERT RESERVATIONS INTO FULLCALENDAR EVENTS
========================================================= */

$calendarEvents = [];

foreach ($reservations as $row) {

    /* RENTER NAME */
    $renterName = trim($row['renter_name'] ?? '');

    if ($renterName === '') {
        $renterName = 'Unknown Renter';
    }


    /* EQUIPMENT NAME */
    $equipmentName = trim($row['equipment_name'] ?? '');

    if ($equipmentName === '') {
        $equipmentName = 'Unknown Equipment';
    }


    /* ADDRESS */
    $address = trim($row['address'] ?? '');

    if ($address === '') {
        $address = 'Address not provided';
    }


    /* FULLCALENDAR END DATE
       FullCalendar uses an exclusive end date,
       so add 1 day to include the actual end date.
    */
    $calendarEndDate = date(
        'Y-m-d',
        strtotime($row['end_date'] . ' +1 day')
    );


    /* =====================================================
       DISPLAY RENTER + EQUIPMENT + ADDRESS
       INSIDE THE BLUE CALENDAR EVENT
    ===================================================== */

    $eventTitle =
        $renterName .
        ' - ' .
        $equipmentName .
        ' - ' .
        $address;


    $calendarEvents[] = [

        'id' => (string) $row['reservation_id'],

        /* Text displayed in the blue highlight */
        'title' => $eventTitle,

        'start' => $row['start_date'],

        'end' => $calendarEndDate,

        'extendedProps' => [

            'reservation_id' =>
                (string) $row['reservation_id'],

            'renter' =>
                $renterName,

            'renter_name' =>
                $renterName,

            'equipment' =>
                $equipmentName,

            'equipment_name' =>
                $equipmentName,

            'address' =>
                $address,

            'contact_no' =>
                $row['contact_no'] ?? '',

            'email' =>
                $row['email'] ?? '',

            'status' =>
                $row['status'] ?? '',

            'start_date' =>
                $row['start_date'],

            'end_date' =>
                $row['end_date']
        ]
    ];
}
?>

<style>
.no-data {
    text-align: center;
    padding: 20px;
    color: #777;
    font-style: italic;
}

/* =========================================
   TABLE LEFT + CALENDAR RIGHT LAYOUT
========================================= */

.schedule-layout {
    display: grid;
    grid-template-columns: 35% 65%;
    gap: 20px;
    align-items: start;
    margin-top: 20px;
}

/* Left side table */
.schedule-layout .table-card {
    margin: 0;
    width: 100%;
    box-sizing: border-box;
}

/* Right side calendar */
.schedule-layout .calendar-container {
    margin: 0;
    width: 100%;
    max-width: none;
    box-sizing: border-box;
}

/* Make table responsive */
.schedule-layout table {
    width: 100%;
}

/* Tablet and mobile */
@media (max-width: 1000px) {
    .schedule-layout {
        grid-template-columns: 1fr;
    }

    .schedule-layout .table-card,
    .schedule-layout .calendar-container {
        width: 100%;
    }
}

.schedule-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    justify-content: center;
    align-items: center;
    z-index: 9999;
}

.schedule-modal-content {
    position: relative;
    background: white;
    width: 85%;
    max-width: 420px;
    padding: 20px;
    border-radius: 12px;
}

.close-schedule {
    position: absolute;
    top: 8px;
    right: 12px;
    border: none;
    background: none;
    font-size: 26px;
    cursor: pointer;
}

.schedule-info p {
    padding: 8px 0;
    border-bottom: 1px solid #eee;
    font-size: 14px;
}
</style>

<h2>Equipment Analytics</h2>

<div class="analytics-grid">

    <div class="chart-card">
        <h3>Equipment by Category</h3>
        <canvas id="categoryChart"></canvas>
    </div>

    <div class="chart-card">
        <h3>Equipment Status</h3>
        <canvas id="statusChart"></canvas>
    </div>

</div>

<!-- =========================================
     TABLE LEFT + CALENDAR RIGHT
========================================= -->

<div class="schedule-layout">

    <!-- LEFT SIDE -->
    <div class="table-card">

        <h3>Top 5 Most Rented Equipment</h3>

        <?php if (!empty($topEquipment)): ?>

            <table>
                <tr>
                    <th>Equipment</th>
                    <th>Rentals</th>
                </tr>

                <?php foreach ($topEquipment as $row): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($row['equipment_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['rentals']) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

            </table>

        <?php else: ?>

            <p class="no-data">
                No top rented equipment.
            </p>

        <?php endif; ?>

    </div>


    <!-- RIGHT SIDE -->
    <div class="calendar-container">

        <div class="calendar-header">

            <div>
                <h2>Equipment Schedule</h2>

                <p>
                    Monitor your equipment reservations and locations.
                </p>
            </div>

        </div>

        <div id="equipmentCalendar"></div>

    </div>

</div>

<!-- Reservation Details Modal -->

<div id="scheduleModal" class="schedule-modal">

    <div class="schedule-modal-content">

        <button
            class="close-schedule"
            onclick="closeScheduleModal()"
        >
            ×
        </button>

        <h2>Reservation Details</h2>

        <div class="schedule-info">

            <p>
                <strong>Equipment:</strong>
                <span id="modalEquipment"></span>
            </p>

            <p>
                <strong>Renter:</strong>
                <span id="modalRenter"></span>
            </p>

            <p>
                <strong>Address:</strong>
                <span id="modalBarangay"></span>
            </p>

            <p>
                <strong>Schedule:</strong>
                <span id="modalSchedule"></span>
            </p>

            <p>
                <strong>Status:</strong>
                <span id="modalStatus"></span>
            </p>

        </div>

    </div>

</div>





<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
window.categoryData = <?= json_encode($categoryData) ?>;
window.statusData = <?= json_encode($statusData) ?>;


const calendarEvents =
    <?= json_encode($calendarEvents) ?>;


document.addEventListener("DOMContentLoaded", function () {

    const calendarEl =
        document.getElementById("equipmentCalendar");


    const calendar = new FullCalendar.Calendar(
        calendarEl,
        {

            initialView: "dayGridMonth",

            headerToolbar: {

                left: "prev,next today",

                center: "title",

                right:
                    "dayGridMonth,timeGridWeek,listWeek"

            },

            events: calendarEvents,


            eventClick: function(info) {

                const event = info.event;


                document.getElementById(
                    "modalEquipment"
                ).textContent =
                    event.extendedProps.equipment;


                document.getElementById(
                    "modalRenter"
                ).textContent =
                    event.extendedProps.renter;


                document.getElementById(
                    "modalBarangay"
                ).textContent =
                    event.extendedProps.address;

                document.getElementById(
                    "modalSchedule"
                ).textContent =
                    event.start.toLocaleDateString()
                    + " - " +
                    new Date(
                        event.end.getTime()
                        - 86400000
                    ).toLocaleDateString();


                document.getElementById(
                    "modalStatus"
                ).textContent =
                    event.extendedProps.status;


                document.getElementById(
                    "scheduleModal"
                ).style.display = "flex";

            }

        }
    );


    calendar.render();

});


function closeScheduleModal() {

    document.getElementById(
        "scheduleModal"
    ).style.display = "none";

}
</script>

