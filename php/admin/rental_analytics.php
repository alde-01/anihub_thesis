<?php

require_once __DIR__ . '/../db_connect.php';

header('Content-Type: application/json; charset=utf-8');

try {

    /* =========================================================
       HELPER FUNCTIONS
    ========================================================= */

    /**
     * Safely convert a value to an integer.
     */
    function toInt($value): int
    {
        return (int) round((float) $value);
    }


    /**
     * Calculate the initial level.
     *
     * Uses the average of the first complete season.
     */
    function initialLevel(array $values, int $seasonLength): float
    {
        $count = count($values);

        if ($count === 0) {
            return 0.0;
        }

        $limit = min($count, $seasonLength);

        if ($limit <= 0) {
            return 0.0;
        }

        $sum = 0.0;

        for ($i = 0; $i < $limit; $i++) {
            $sum += (float) $values[$i];
        }

        return $sum / $limit;
    }


    /**
     * Calculate the initial trend.
     *
     * Uses the difference between the average
     * of the first two seasons.
     */
    function initialTrend(array $values, int $seasonLength): float
    {
        $count = count($values);

        if ($count < ($seasonLength * 2)) {
            return 0.0;
        }

        $firstSeasonAverage = 0.0;
        $secondSeasonAverage = 0.0;

        for ($i = 0; $i < $seasonLength; $i++) {

            $firstSeasonAverage +=
                (float) $values[$i];

            $secondSeasonAverage +=
                (float) $values[$seasonLength + $i];
        }

        $firstSeasonAverage /=
            $seasonLength;

        $secondSeasonAverage /=
            $seasonLength;

        return (
            $secondSeasonAverage -
            $firstSeasonAverage
        ) / $seasonLength;
    }


    /**
     * Calculate initial additive seasonal indices.
     */
    function initialSeasonalIndices(
        array $values,
        int $seasonLength
    ): array {

        $count = count($values);

        $seasonal = array_fill(
            0,
            $seasonLength,
            0.0
        );

        if ($count < $seasonLength) {
            return $seasonal;
        }

        $numberOfSeasons =
            intdiv($count, $seasonLength);

        if ($numberOfSeasons <= 0) {
            return $seasonal;
        }

        $seasonAverages = [];

        /*
         * Calculate the average of each complete season.
         */
        for (
            $season = 0;
            $season < $numberOfSeasons;
            $season++
        ) {

            $sum = 0.0;

            for (
                $i = 0;
                $i < $seasonLength;
                $i++
            ) {

                $index =
                    ($season * $seasonLength) + $i;

                $sum +=
                    (float) $values[$index];
            }

            $seasonAverages[$season] =
                $sum / $seasonLength;
        }


        /*
         * Calculate additive seasonal effects.
         */
        for (
            $i = 0;
            $i < $seasonLength;
            $i++
        ) {

            $indices = [];

            for (
                $season = 0;
                $season < $numberOfSeasons;
                $season++
            ) {

                $index =
                    ($season * $seasonLength) + $i;

                $seasonAverage =
                    $seasonAverages[$season];

                if ($seasonAverage !== 0.0) {

                    $indices[] =
                        (float) $values[$index] -
                        $seasonAverage;
                }
            }

            if (!empty($indices)) {

                $seasonal[$i] =
                    array_sum($indices) /
                    count($indices);

            } else {

                $seasonal[$i] = 0.0;
            }
        }

        return $seasonal;
    }


    /**
     * Holt-Winters additive seasonal forecasting.
     *
     * seasonLength = 12 months.
     */
    function holtWintersForecast(
        array $values,
        int $seasonLength,
        float $alpha,
        float $beta,
        float $gamma,
        int $forecastPeriods
    ): array {

        $n = count($values);

        /*
         * Holt-Winters requires at least two
         * complete seasons.
         */
        if ($n < ($seasonLength * 2)) {

            return [
                'forecast' => array_fill(
                    0,
                    $forecastPeriods,
                    0
                ),
                'fitted' => [],
                'level' => 0.0,
                'trend' => 0.0,
                'seasonal' => array_fill(
                    0,
                    $seasonLength,
                    0.0
                )
            ];
        }


        $level =
            initialLevel(
                $values,
                $seasonLength
            );

        $trend =
            initialTrend(
                $values,
                $seasonLength
            );

        $seasonal =
            initialSeasonalIndices(
                $values,
                $seasonLength
            );


        $fitted = [];


        /*
         * Process historical observations.
         */
        for ($t = 0; $t < $n; $t++) {

            $seasonIndex =
                $t % $seasonLength;

            $actual =
                (float) $values[$t];

            $previousLevel =
                $level;

            $previousTrend =
                $trend;


            /*
             * First season is used primarily
             * for initialization.
             */
            if ($t < $seasonLength) {

                $fitted[$t] =
                    $level +
                    $seasonal[$seasonIndex];

                continue;
            }


            /*
             * Historical fitted value.
             */
            $fitted[$t] =
                $level +
                $trend +
                $seasonal[$seasonIndex];


            /*
             * Update level.
             */
            $level =
                $alpha *
                (
                    $actual -
                    $seasonal[$seasonIndex]
                )
                +
                (1 - $alpha) *
                (
                    $previousLevel +
                    $previousTrend
                );


            /*
             * Update trend.
             */
            $trend =
                $beta *
                (
                    $level -
                    $previousLevel
                )
                +
                (1 - $beta) *
                $previousTrend;


            /*
             * Update seasonal component.
             */
            $seasonal[$seasonIndex] =
                $gamma *
                (
                    $actual -
                    $level
                )
                +
                (1 - $gamma) *
                $seasonal[$seasonIndex];
        }


        /*
         * Generate future forecasts.
         */
        $forecast = [];

        for (
            $h = 1;
            $h <= $forecastPeriods;
            $h++
        ) {

            $seasonIndex =
                ($n + $h - 1) %
                $seasonLength;

            $prediction =
                $level +
                ($h * $trend) +
                $seasonal[$seasonIndex];


            /*
             * Rental quantity cannot be negative.
             */
            $prediction =
                max(0, $prediction);


            $forecast[] =
                (int) round($prediction);
        }


        return [
            'forecast' => $forecast,
            'fitted' => $fitted,
            'level' => $level,
            'trend' => $trend,
            'seasonal' => $seasonal
        ];
    }


    /**
     * Calculate RMSE.
     */
    function calculateRMSE(
        array $actual,
        array $predicted
    ): float {

        $count =
            min(
                count($actual),
                count($predicted)
            );

        if ($count <= 0) {
            return INF;
        }

        $sumSquaredError = 0.0;

        for ($i = 0; $i < $count; $i++) {

            $error =
                (float) $actual[$i] -
                (float) $predicted[$i];

            $sumSquaredError +=
                $error * $error;
        }

        return sqrt(
            $sumSquaredError / $count
        );
    }


    /**
     * Optimize Holt-Winters parameters.
     *
     * Tests alpha, beta and gamma from 0.1
     * through 0.9.
     */
    function optimizeHoltWinters(
        array $values,
        int $seasonLength
    ): array {

        $bestAlpha = 0.3;
        $bestBeta = 0.1;
        $bestGamma = 0.3;

        $bestError = INF;


        $parameters = [
            0.1,
            0.2,
            0.3,
            0.4,
            0.5,
            0.6,
            0.7,
            0.8,
            0.9
        ];


        /*
         * Do not optimize if there are not
         * enough observations.
         */
        if (
            count($values) <
            ($seasonLength * 2)
        ) {

            return [
                'alpha' => $bestAlpha,
                'beta' => $bestBeta,
                'gamma' => $bestGamma,
                'rmse' => null
            ];
        }


        foreach ($parameters as $alpha) {

            foreach ($parameters as $beta) {

                foreach ($parameters as $gamma) {

                    $model =
                        holtWintersForecast(
                            $values,
                            $seasonLength,
                            $alpha,
                            $beta,
                            $gamma,
                            1
                        );


                    $fitted =
                        $model['fitted'];


                    /*
                     * Evaluate only observations
                     * after the first 12 months.
                     */
                    $actualForError =
                        array_slice(
                            $values,
                            $seasonLength
                        );

                    $predictedForError =
                        array_slice(
                            $fitted,
                            $seasonLength
                        );


                    $error =
                        calculateRMSE(
                            $actualForError,
                            $predictedForError
                        );


                    if ($error < $bestError) {

                        $bestError =
                            $error;

                        $bestAlpha =
                            $alpha;

                        $bestBeta =
                            $beta;

                        $bestGamma =
                            $gamma;
                    }
                }
            }
        }


        return [
            'alpha' =>
                $bestAlpha,

            'beta' =>
                $bestBeta,

            'gamma' =>
                $bestGamma,

            'rmse' =>
                is_finite($bestError)
                    ? round($bestError, 4)
                    : null
        ];
    }


    /* =========================================================
       1. MOST RENTED EQUIPMENT BY BARANGAY
    ========================================================= */

    $stmt = $pdo->prepare("
        SELECT
            u.barangay,
            e.equipment_id,
            e.equipment_name,
            e.category,
            SUM(r.quantity) AS total_rented

        FROM reservation r

        INNER JOIN user_equipment ue
            ON r.user_equipment_id =
               ue.user_equipment_id

        INNER JOIN equipment e
            ON ue.equipment_id =
               e.equipment_id

        INNER JOIN user u
            ON ue.user_id =
               u.user_id

        WHERE r.status IN ('Approved', 'Ongoing', 'Completed')

          AND u.barangay IS NOT NULL

          AND TRIM(u.barangay) != ''

          AND r.start_date IS NOT NULL

        GROUP BY
            u.barangay,
            e.equipment_id,
            e.equipment_name,
            e.category

        ORDER BY
            u.barangay ASC,
            total_rented DESC
    ");

    $stmt->execute();

    $equipmentData =
        $stmt->fetchAll(PDO::FETCH_ASSOC);


    /* =========================================================
       2. GET TOP EQUIPMENT PER BARANGAY
    ========================================================= */

    $barangayTopEquipment = [];


    foreach ($equipmentData as $row) {

        $barangay =
            trim($row['barangay']);


        if (
            !isset(
                $barangayTopEquipment[$barangay]
            )
        ) {

            $barangayTopEquipment[$barangay] = [

                'barangay' =>
                    $barangay,

                'equipment_id' =>
                    (int) $row['equipment_id'],

                'equipment_name' =>
                    $row['equipment_name'],

                'category' =>
                    $row['category'],

                'total_rented' =>
                    (int) $row['total_rented']
            ];
        }
    }


    /* =========================================================
       3. GET MONTHLY RENTAL DATA
       
       Historical period:
       January 2024 - December 2026
    ========================================================= */

    $monthlyStmt = $pdo->prepare("
        SELECT
            MIN(e.equipment_id) AS equipment_id,
            e.equipment_name,
            e.category,
            YEAR(r.start_date) AS rental_year,
            MONTH(r.start_date) AS rental_month,
            COUNT(r.reservation_id) AS total_rentals

        FROM reservation r

        INNER JOIN user_equipment ue
            ON r.user_equipment_id =
               ue.user_equipment_id

        INNER JOIN equipment e
            ON ue.equipment_id =
               e.equipment_id

        WHERE r.status IN ('Approved', 'Ongoing', 'Completed')

          AND r.start_date IS NOT NULL

          AND YEAR(r.start_date)
              BETWEEN 2024 AND 2026

        GROUP BY
            e.equipment_name,
            e.category,
            YEAR(r.start_date),
            MONTH(r.start_date)

        ORDER BY
            e.equipment_name ASC,
            e.category ASC,
            rental_year ASC,
            rental_month ASC
    ");

    $monthlyStmt->execute();

    $monthlyRows =
        $monthlyStmt->fetchAll(PDO::FETCH_ASSOC);


    /* =========================================================
       4. GET ALL EQUIPMENT
       
       Includes equipment with zero rentals.
    ========================================================= */

    $equipmentStmt = $pdo->prepare("
        SELECT
            MIN(e.equipment_id) AS equipment_id,
            e.equipment_name,
            e.category

        FROM equipment e

        GROUP BY
            e.equipment_name,
            e.category

        ORDER BY
            e.equipment_name ASC,
            e.category ASC
    ");

    $equipmentStmt->execute();

    $allEquipment =
        $equipmentStmt->fetchAll(PDO::FETCH_ASSOC);


    /* =========================================================
       5. ORGANIZE MONTHLY EQUIPMENT DATA
    ========================================================= */

    $monthlyData = [];


    foreach ($monthlyRows as $row) {

        $equipmentName =
            (string) $row['equipment_name'];

        $equipmentCategory =
            (string) ($row['category'] ?? '');

        // Group identity is equipment name + category, never owner or equipment ID.
        $equipmentKey = json_encode([$equipmentName, $equipmentCategory]);

        $year =
            (int) $row['rental_year'];

        $month =
            (int) $row['rental_month'];

        $rentals =
            (int) $row['total_rentals'];


        if (
            !isset(
                $monthlyData[$equipmentKey]
            )
        ) {

            $monthlyData[$equipmentKey] = [];
        }


        if (
            !isset(
                $monthlyData[$equipmentKey][$year]
            )
        ) {

            $monthlyData[$equipmentKey][$year] = [];
        }


        if (!isset($monthlyData[$equipmentKey][$year][$month])) {
            $monthlyData[$equipmentKey][$year][$month] = 0;
        }

        $monthlyData[$equipmentKey][$year][$month] += $rentals;
    }


    /* =========================================================
       6. CREATE COMPLETE 36-MONTH HISTORY
       
       2024 = 12 months
       2025 = 12 months
       2026 = 12 months
    ========================================================= */

    $historicalMonths = [];


    for (
        $year = 2024;
        $year <= 2026;
        $year++
    ) {

        for (
            $month = 1;
            $month <= 12;
            $month++
        ) {

            $historicalMonths[] = [

                'year' =>
                    $year,

                'month' =>
                    $month
            ];
        }
    }


    /* =========================================================
       7. CREATE COMPLETE MONTHLY TOTALS
       
       This is the total number of rentals across
       ALL equipment for each month.
    ========================================================= */

    $monthlyTotals = [];


    foreach (
        $historicalMonths as $period
    ) {

        $year =
            $period['year'];

        $month =
            $period['month'];

        $monthlyTotals[] = [

            'year' =>
                $year,

            'month' =>
                $month,

            'rentals' =>
                0
        ];
    }


    /*
     * Convert the monthly total list into a lookup.
     */
    $monthlyTotalsLookup = [];


    foreach ($monthlyTotals as $index => $period) {

        $key =
            $period['year'] .
            '-' .
            str_pad(
                $period['month'],
                2,
                '0',
                STR_PAD_LEFT
            );

        $monthlyTotalsLookup[$key] =
            $index;
    }


    /*
     * Add all equipment rental quantities.
     */
    foreach ($monthlyRows as $row) {

        $year =
            (int) $row['rental_year'];

        $month =
            (int) $row['rental_month'];

        $key =
            $year .
            '-' .
            str_pad(
                $month,
                2,
                '0',
                STR_PAD_LEFT
            );


        if (
            isset(
                $monthlyTotalsLookup[$key]
            )
        ) {

            $index =
                $monthlyTotalsLookup[$key];

            $monthlyTotals[$index]['rentals'] +=
                (int) $row['total_rentals'];
        }
    }


    /* =========================================================
       8. CREATE OVERALL HISTORICAL VALUE ARRAY
    ========================================================= */

    $overallHistoricalValues = [];


    foreach ($monthlyTotals as $row) {

        $overallHistoricalValues[] =
            (int) $row['rentals'];
    }


    /* =========================================================
       9. FORECAST OVERALL MONTHLY RENTALS
       
       This produces:
       January 2027
       February 2027
       ...
       December 2027
    ========================================================= */

    $overallForecastParameters =
        optimizeHoltWinters(
            $overallHistoricalValues,
            12
        );


    $overallForecastModel =
        holtWintersForecast(
            $overallHistoricalValues,
            12,
            $overallForecastParameters['alpha'],
            $overallForecastParameters['beta'],
            $overallForecastParameters['gamma'],
            12
        );


    $monthlyForecastTotals = [];


    for (
        $month = 1;
        $month <= 12;
        $month++
    ) {

        $monthlyForecastTotals[] = [

            'year' =>
                2027,

            'month' =>
                $month,

            'predicted_rentals' =>
                (int)
                $overallForecastModel[
                    'forecast'
                ][$month - 1]
        ];
    }


    /* =========================================================
       10. CREATE EQUIPMENT FORECASTS
       
       Every equipment gets its own
       36-month historical series and
       12-month 2027 forecast.
    ========================================================= */

    $equipmentForecasts = [];


    foreach ($allEquipment as $equipment) {

        $equipmentId =
            (int) $equipment['equipment_id'];

        $equipmentName =
            (string) $equipment['equipment_name'];

        $equipmentCategory =
            (string) ($equipment['category'] ?? '');

        $equipmentKey = json_encode([$equipmentName, $equipmentCategory]);

        $values = [];

        $historical = [];


        /*
         * Create exactly 36 observations.
         *
         * Missing months = 0.
         */
        foreach (
            $historicalMonths as $period
        ) {

            $year =
                $period['year'];

            $month =
                $period['month'];

            $rentalCount = 0;


            if (
                isset(
                    $monthlyData[$equipmentKey]
                )
                &&
                isset(
                    $monthlyData[$equipmentKey][$year]
                )
                &&
                isset(
                    $monthlyData[$equipmentKey][$year][$month]
                )
            ) {

                $rentalCount =
                    (int)
                    $monthlyData[
                        $equipmentKey
                    ][$year][$month];
            }


            $values[] =
                $rentalCount;


            $historical[] = [

                'year' =>
                    $year,

                'month' =>
                    $month,

                'rentals' =>
                    $rentalCount
            ];
        }


        /*
         * Equipment with no rentals at all
         * is not forecasted.
         */
        $totalHistorical =
            array_sum($values);


        /*
         * Keep equipment with zero rentals in the response too,
         * so the equipment filter can include every equipment item.
         */

        /*
         * Optimize Holt-Winters parameters.
         */
        $parameters =
            optimizeHoltWinters(
                $values,
                12
            );


        /*
         * Run the final model.
         */
        $model =
            holtWintersForecast(
                $values,
                12,
                $parameters['alpha'],
                $parameters['beta'],
                $parameters['gamma'],
                12
            );


        /*
         * Build 2027 predictions.
         */
        $predictions = [];


        for (
            $month = 1;
            $month <= 12;
            $month++
        ) {

            $predictions[] = [

                'year' =>
                    2027,

                'month' =>
                    $month,

                'predicted_rentals' =>
                    (int)
                    $model['forecast'][
                        $month - 1
                    ]
            ];
        }


        $equipmentForecasts[] = [

            'equipment_id' =>
                $equipmentId,

            'equipment_name' =>
                $equipment['equipment_name'],

            'category' =>
                $equipment['category'],

            'total_historical_rentals' =>
                (int) $totalHistorical,

            'historical' =>
                $historical,

            'predictions' =>
                $predictions,

            'parameters' => [

                'alpha' =>
                    $parameters['alpha'],

                'beta' =>
                    $parameters['beta'],

                'gamma' =>
                    $parameters['gamma'],

                'rmse' =>
                    $parameters['rmse']
            ]
        ];
    }


    /* =========================================================
       11. MONTHLY ACTUAL EQUIPMENT RANKING
       
       Finds the equipment with the highest
       actual rental quantity for every month
       from 2024-2026.
    ========================================================= */

    $monthlyActualTop = [];


    foreach (
        $historicalMonths as $period
    ) {

        $year =
            $period['year'];

        $month =
            $period['month'];

        $ranking = [];


        foreach (
            $equipmentForecasts as $equipment
        ) {

            $value = 0;


            foreach (
                $equipment['historical']
                as $row
            ) {

                if (
                    (int) $row['year'] === $year
                    &&
                    (int) $row['month'] === $month
                ) {

                    $value =
                        (int) $row['rentals'];

                    break;
                }
            }


            /*
             * Only equipment that has
             * actual rentals is useful in
             * the monthly ranking.
             */
            if ($value > 0) {

                $ranking[] = [

                    'equipment_id' =>
                        $equipment['equipment_id'],

                    'equipment_name' =>
                        $equipment['equipment_name'],

                    'category' =>
                        $equipment['category'],

                    'rentals' =>
                        $value
                ];
            }
        }


        /*
         * Highest rental quantity first.
         */
        usort(
            $ranking,
            function ($a, $b) {

                return
                    $b['rentals'] <=>
                    $a['rentals'];
            }
        );


        $top =
            $ranking[0] ?? null;


        $monthlyActualTop[] = [

            'year' =>
                $year,

            'month' =>
                $month,

            'equipment_id' =>
                $top
                    ? $top['equipment_id']
                    : null,

            'equipment_name' =>
                $top
                    ? $top['equipment_name']
                    : null,

            'category' =>
                $top
                    ? $top['category']
                    : null,

            'rentals' =>
                $top
                    ? (int) $top['rentals']
                    : 0
        ];
    }


    /* =========================================================
       12. MONTHLY 2027 FORECAST EQUIPMENT RANKING
       
       Finds the equipment predicted to have
       the highest demand for every month
       of 2027.
    ========================================================= */

    $monthlyForecastTop = [];


    for (
        $month = 1;
        $month <= 12;
        $month++
    ) {

        $ranking = [];


        foreach (
            $equipmentForecasts as $equipment
        ) {

            $prediction = 0;


            foreach (
                $equipment['predictions']
                as $row
            ) {

                if (
                    (int) $row['month'] ===
                    $month
                ) {

                    $prediction =
                        (int)
                        $row['predicted_rentals'];

                    break;
                }
            }


            if ($prediction > 0) {

                $ranking[] = [

                    'equipment_id' =>
                        $equipment['equipment_id'],

                    'equipment_name' =>
                        $equipment['equipment_name'],

                    'category' =>
                        $equipment['category'],

                    'predicted_rentals' =>
                        $prediction
                ];
            }
        }


        usort(
            $ranking,
            function ($a, $b) {

                return
                    $b['predicted_rentals']
                    <=>
                    $a['predicted_rentals'];
            }
        );


        $top =
            $ranking[0] ?? null;


        $monthlyForecastTop[] = [

            'year' =>
                2027,

            'month' =>
                $month,

            'equipment_id' =>
                $top
                    ? $top['equipment_id']
                    : null,

            'equipment_name' =>
                $top
                    ? $top['equipment_name']
                    : null,

            'category' =>
                $top
                    ? $top['category']
                    : null,

            'predicted_rentals' =>
                $top
                    ? (int)
                      $top['predicted_rentals']
                    : 0
        ];
    }


    /* =========================================================
       13. BAR CHART DATA
       
       One top equipment per barangay.
    ========================================================= */

    $barangayChart = [];


    foreach (
        $barangayTopEquipment as $item
    ) {

        $barangayChart[] = [

            'barangay' =>
                $item['barangay'],

            'equipment_id' =>
                (int)
                $item['equipment_id'],

            'equipment_name' =>
                $item['equipment_name'],

            'category' =>
                $item['category'],

            'total_rented' =>
                (int)
                $item['total_rented']
        ];
    }


    /*
     * Sort barangays alphabetically.
     */
    usort(
        $barangayChart,
        function ($a, $b) {

            return strcasecmp(
                $a['barangay'],
                $b['barangay']
            );
        }
    );


    /* =========================================================
       14. YEARLY TOTALS
       
       Useful for admin dashboard summaries.
    ========================================================= */

    $yearlyTotals = [

        2024 => 0,
        2025 => 0,
        2026 => 0,
        2027 => 0
    ];


    foreach (
        $monthlyTotals as $row
    ) {

        $year =
            (int) $row['year'];

        if (
            isset(
                $yearlyTotals[$year]
            )
        ) {

            $yearlyTotals[$year] +=
                (int) $row['rentals'];
        }
    }


    foreach (
        $monthlyForecastTotals as $row
    ) {

        $yearlyTotals[2027] +=
            (int)
            $row['predicted_rentals'];
    }


    /* =========================================================
       15. TOTAL HISTORICAL RENTALS
    ========================================================= */

    $totalHistoricalRentals =
        array_sum(
            $overallHistoricalValues
        );


    /* =========================================================
       16. TOTAL FORECAST RENTALS
    ========================================================= */

    $totalForecastRentals = 0;


    foreach (
        $monthlyForecastTotals as $row
    ) {

        $totalForecastRentals +=
            (int)
            $row['predicted_rentals'];
    }


    /* =========================================================
       17. RESPONSE
    ========================================================= */

    echo json_encode(

        [

            'success' =>
                true,


            /*
             * Most rented equipment by barangay.
             */
            'barangay_equipment' =>
                array_values(
                    $barangayChart
                ),


            /*
             * Individual equipment forecasts.
             */
            'equipment_forecasts' =>
                $equipmentForecasts,


            /*
             * Actual monthly rental totals:
             * 2024-01 through 2026-12.
             */
            'monthly_rentals' =>
                $monthlyTotals,


            /*
             * Forecast monthly rental totals:
             * 2027-01 through 2027-12.
             */
            'monthly_forecast' =>
                $monthlyForecastTotals,


            /*
             * Actual highest-demand equipment
             * for each month from 2024-2026.
             */
            'monthly_actual_top' =>
                $monthlyActualTop,


            /*
             * Predicted highest-demand equipment
             * for each month of 2027.
             */
            'monthly_forecast_top' =>
                $monthlyForecastTop,


            /*
             * Yearly totals.
             */
            'yearly_totals' =>
                $yearlyTotals,


            /*
             * Overall totals.
             */
            'total_historical_rentals' =>
                (int)
                $totalHistoricalRentals,

            'total_forecast_rentals' =>
                (int)
                $totalForecastRentals,


            /*
             * Overall Holt-Winters parameters.
             */
            'overall_forecast_parameters' => [

                'alpha' =>
                    $overallForecastParameters[
                        'alpha'
                    ],

                'beta' =>
                    $overallForecastParameters[
                        'beta'
                    ],

                'gamma' =>
                    $overallForecastParameters[
                        'gamma'
                    ],

                'rmse' =>
                    $overallForecastParameters[
                        'rmse'
                    ]
            ],


            /*
             * Forecast metadata.
             */
            'forecast_info' => [

                'algorithm' =>
                    'Holt-Winters Triple Exponential Smoothing',

                'seasonality' =>
                    'Additive',

                'seasonal_period' =>
                    12,

                'historical_start' =>
                    '2024-01',

                'historical_end' =>
                    '2026-12',

                'forecast_start' =>
                    '2027-01',

                'forecast_end' =>
                    '2027-12',

                'historical_months' =>
                    36,

                'forecast_months' =>
                    12
            ]
        ],

        JSON_UNESCAPED_UNICODE |
        JSON_INVALID_UTF8_SUBSTITUTE
    );


} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode(
        [
            'success' =>
                false,

            'message' =>
                'Database error: ' .
                $e->getMessage()
        ],
        JSON_UNESCAPED_UNICODE
    );


} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode(
        [
            'success' =>
                false,

            'message' =>
                'Server error: ' .
                $e->getMessage()
        ],
        JSON_UNESCAPED_UNICODE
    );
}

?>