<?php

include('lib/common.php');
// written by Team 65

// No login required - direct access

// Determine which view to display
$viewStores = false;
$viewCities = false;
$viewYears = true;

$selectedYear = null;
$selectedCity = null;
$selectedState = null;

// Check for store drill-down (deepest level)
if (isset($_GET['year']) && isset($_GET['city']) && isset($_GET['state'])) {
    $selectedYear = mysqli_real_escape_string($db, $_GET['year']);
    $selectedCity = mysqli_real_escape_string($db, $_GET['city']);
    $selectedState = mysqli_real_escape_string($db, $_GET['state']);

    // Validate year
    if (!is_numeric($selectedYear) || $selectedYear != intval($selectedYear)) {
        array_push($error_msg, "Invalid selection");
    } else {
        $viewStores = true;
        $viewCities = false;
        $viewYears = false;
    }
}
// Check for city drill-down (middle level)
elseif (isset($_GET['year']) && !empty($_GET['year'])) {
    $selectedYear = mysqli_real_escape_string($db, $_GET['year']);

    // Validate year
    if (!is_numeric($selectedYear) || $selectedYear != intval($selectedYear)) {
        array_push($error_msg, "Invalid year selection");
    } else {
        $viewCities = true;
        $viewYears = false;
    }
}

// Arrays to store results
$years = array();
$topCities = array();
$bottomCities = array();
$stores = array();
$storeCount = array();

// View 1: Year Report (Main View)
if ($viewYears) {
    $query = "SELECT
        YEAR(m.signup_date) AS year,
        COUNT(m.membershipID) AS total_memberships
    FROM Membership AS m
    WHERE m.signup_date IS NOT NULL
    GROUP BY YEAR(m.signup_date)
    ORDER BY year DESC";

    $result = mysqli_query($db, $query);
    include('lib/show_queries.php');

    if (!is_bool($result) && (mysqli_num_rows($result) > 0)) {
        while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
            $years[] = $row;
        }
    } else {
        array_push($error_msg, "No membership data available");
    }
}

// View 2: City Details (Drill-down by Year)
if ($viewCities) {
    // Get top 25 cities by membership count
    $query = "SELECT
        c.city_name,
        c.state,
        COUNT(m.membershipID) AS membership_count
    FROM `Membership` AS m
    JOIN `Store` AS s
        ON m.storeID = s.storeID
    JOIN `City` AS c
        ON s.city_name = c.city_name AND s.state = c.state
    WHERE YEAR(m.signup_date) = '$selectedYear'
    GROUP BY c.city_name, c.state
    ORDER BY membership_count DESC, c.city_name ASC
    LIMIT 25";

    $result = mysqli_query($db, $query);
    include('lib/show_queries.php');

    if (!is_bool($result) && (mysqli_num_rows($result) > 0)) {
        while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
            $topCities[] = $row;
        }
    } else {
        array_push($error_msg, "No membership data found for selected year");
        $viewCities = false;
        $viewYears = true;
    }

    // Get bottom 25 cities by membership count
    if ($viewCities) {
        $query = "SELECT
            c.city_name,
            c.state,
            COUNT(m.membershipID) AS membership_count
        FROM `Membership` AS m
        JOIN `Store` AS s
            ON m.storeID = s.storeID
        JOIN `City` AS c
            ON s.city_name = c.city_name AND s.state = c.state
        WHERE YEAR(m.signup_date) = '$selectedYear'
        GROUP BY c.city_name, c.state
        ORDER BY membership_count ASC, c.city_name ASC
        LIMIT 25";

        $result = mysqli_query($db, $query);
        include('lib/show_queries.php');

        if (!is_bool($result) && (mysqli_num_rows($result) > 0)) {
            while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
                $bottomCities[] = $row;
            }
        }
    }

    // Check which cities have multiple stores
    if ($viewCities) {
        foreach (array_merge($topCities, $bottomCities) as $city) {
            $cityName = mysqli_real_escape_string($db, $city['city_name']);
            $stateName = mysqli_real_escape_string($db, $city['state']);

            $query = "SELECT COUNT(DISTINCT s.storeID) AS store_count
            FROM `Store` AS s
            WHERE s.city_name = '$cityName' AND s.state = '$stateName'";

            $result = mysqli_query($db, $query);

            if (!is_bool($result) && (mysqli_num_rows($result) > 0)) {
                $row = mysqli_fetch_array($result, MYSQLI_ASSOC);
                $key = $cityName . '|' . $stateName;
                $storeCount[$key] = $row['store_count'];
            }
        }
    }
}

// View 3: Store Details (Drill-down by City)
if ($viewStores) {
    $query = "SELECT
        s.storeID,
        s.street_address,
        s.zip_code,
        c.city_name,
        c.state,
        COUNT(m.membershipID) AS membership_count
    FROM `Membership` AS m
    JOIN `Store` AS s
        ON m.storeID = s.storeID
    JOIN `City` AS c
        ON s.city_name = c.city_name AND s.state = c.state
    WHERE YEAR(m.signup_date) = '$selectedYear'
        AND c.city_name = '$selectedCity'
        AND c.state = '$selectedState'
    GROUP BY
        s.storeID, s.street_address, s.zip_code, c.city_name, c.state
    ORDER BY membership_count DESC";

    $result = mysqli_query($db, $query);
    include('lib/show_queries.php');

    if (!is_bool($result) && (mysqli_num_rows($result) > 0)) {
        while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
            $stores[] = $row;
        }
    } else {
        array_push($error_msg, "No store data found for selected city");
        $viewStores = false;
        $viewCities = true;
    }
}

?>

<?php include("lib/header.php"); ?>
<title>Membership Trends Report</title>
<style>
.highlight_green {
    background-color: #90EE90 !important;
}
.highlight_red {
    background-color: #FFB6C6 !important;
}
</style>
</head>

<body>
	<div id="main_container">
    <?php include("lib/menu.php"); ?>

    <div class="center_content">
        <div class="center_left">

            <?php if ($viewStores): ?>
                <!-- Store Details View (Third Level Drill-down) -->
                <div class="title_name">Store Membership Details</div>

                <div class="features">
                    <div class="profile_section">
                        <div class="subtitle">Store Memberships for <?php print htmlspecialchars($selectedCity) . ', ' . htmlspecialchars($selectedState); ?> (<?php print htmlspecialchars($selectedYear); ?>)</div>

                        <?php if (count($stores) > 0): ?>
                        <table class="data_table">
                            <tr>
                                <th>Store ID</th>
                                <th>Street Address</th>
                                <th>Zip Code</th>
                                <th>City</th>
                                <th>State</th>
                                <th>Membership Count</th>
                            </tr>
                            <?php foreach ($stores as $store): ?>
                            <tr>
                                <td><?php print $store['storeID']; ?></td>
                                <td><?php print htmlspecialchars($store['street_address']); ?></td>
                                <td><?php print htmlspecialchars($store['zip_code']); ?></td>
                                <td><?php print htmlspecialchars($store['city_name']); ?></td>
                                <td><?php print htmlspecialchars($store['state']); ?></td>
                                <td><?php print $store['membership_count']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                        <?php endif; ?>
                    </div>

                    <div class="profile_section">
                        <form action="membership_trends.php" method="get">
                            <input type="hidden" name="year" value="<?php print htmlspecialchars($selectedYear); ?>"/>
                            <input type="submit" value="Back to Cities" class="button"/>
                        </form>
                    </div>
                </div>

            <?php elseif ($viewCities): ?>
                <!-- City Details View (Second Level Drill-down) -->
                <div class="title_name">City Membership Details</div>

                <div class="features">
                    <div class="profile_section">
                        <div class="subtitle">Top 25 Cities by Membership (<?php print htmlspecialchars($selectedYear); ?>)</div>

                        <?php if (count($topCities) > 0): ?>
                        <table class="data_table">
                            <tr>
                                <th>City</th>
                                <th>State</th>
                                <th>Membership Count</th>
                                <th>Action</th>
                            </tr>
                            <?php foreach ($topCities as $city): ?>
                            <?php
                                $rowClass = '';
                                if ($city['membership_count'] >= 250) {
                                    $rowClass = 'highlight_green';
                                } elseif ($city['membership_count'] <= 30) {
                                    $rowClass = 'highlight_red';
                                }
                                $key = $city['city_name'] . '|' . $city['state'];
                                $hasMultipleStores = isset($storeCount[$key]) && $storeCount[$key] > 1;
                            ?>
                            <tr class="<?php print $rowClass; ?>">
                                <td><?php print htmlspecialchars($city['city_name']); ?></td>
                                <td><?php print htmlspecialchars($city['state']); ?></td>
                                <td><?php print $city['membership_count']; ?></td>
                                <td>
                                    <?php if ($hasMultipleStores): ?>
                                    <form action="membership_trends.php" method="get" style="display:inline;">
                                        <input type="hidden" name="year" value="<?php print htmlspecialchars($selectedYear); ?>"/>
                                        <input type="hidden" name="city" value="<?php print htmlspecialchars($city['city_name']); ?>"/>
                                        <input type="hidden" name="state" value="<?php print htmlspecialchars($city['state']); ?>"/>
                                        <input type="submit" value="View Stores" class="button"/>
                                    </form>
                                    <?php else: ?>
                                    -
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                        <?php endif; ?>
                    </div>

                    <div class="profile_section">
                        <div class="subtitle">Bottom 25 Cities by Membership (<?php print htmlspecialchars($selectedYear); ?>)</div>

                        <?php if (count($bottomCities) > 0): ?>
                        <table class="data_table">
                            <tr>
                                <th>City</th>
                                <th>State</th>
                                <th>Membership Count</th>
                                <th>Action</th>
                            </tr>
                            <?php foreach ($bottomCities as $city): ?>
                            <?php
                                $rowClass = '';
                                if ($city['membership_count'] >= 250) {
                                    $rowClass = 'highlight_green';
                                } elseif ($city['membership_count'] <= 30) {
                                    $rowClass = 'highlight_red';
                                }
                                $key = $city['city_name'] . '|' . $city['state'];
                                $hasMultipleStores = isset($storeCount[$key]) && $storeCount[$key] > 1;
                            ?>
                            <tr class="<?php print $rowClass; ?>">
                                <td><?php print htmlspecialchars($city['city_name']); ?></td>
                                <td><?php print htmlspecialchars($city['state']); ?></td>
                                <td><?php print $city['membership_count']; ?></td>
                                <td>
                                    <?php if ($hasMultipleStores): ?>
                                    <form action="membership_trends.php" method="get" style="display:inline;">
                                        <input type="hidden" name="year" value="<?php print htmlspecialchars($selectedYear); ?>"/>
                                        <input type="hidden" name="city" value="<?php print htmlspecialchars($city['city_name']); ?>"/>
                                        <input type="hidden" name="state" value="<?php print htmlspecialchars($city['state']); ?>"/>
                                        <input type="submit" value="View Stores" class="button"/>
                                    </form>
                                    <?php else: ?>
                                    -
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                        <?php endif; ?>
                    </div>

                    <div class="profile_section">
                        <form action="membership_trends.php" method="get">
                            <input type="submit" value="Back to Report" class="button"/>
                        </form>
                    </div>

                    <div class="profile_section">
                        <form action="dashboard.php" method="get">
                            <input type="submit" value="Back to Dashboard" class="button"/>
                        </form>
                    </div>
                </div>

            <?php else: ?>
                <!-- Year Report View (Main View) -->
                <div class="title_name">Membership Trends Report</div>

                <div class="features">
                    <div class="profile_section">
                        <div class="subtitle">Membership Trends by Year</div>

                        <?php if (count($years) > 0): ?>
                        <table class="data_table">
                            <tr>
                                <th>Year</th>
                                <th>Total Memberships</th>
                                <th>Action</th>
                            </tr>
                            <?php foreach ($years as $year): ?>
                            <tr>
                                <td><?php print $year['year']; ?></td>
                                <td><?php print $year['total_memberships']; ?></td>
                                <td>
                                    <form action="membership_trends.php" method="get" style="display:inline;">
                                        <input type="hidden" name="year" value="<?php print $year['year']; ?>"/>
                                        <input type="submit" value="View Cities" class="button"/>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                        <?php endif; ?>
                    </div>

                    <div class="profile_section">
                        <form action="dashboard.php" method="get">
                            <input type="submit" value="Back to Dashboard" class="button"/>
                        </form>
                    </div>
                </div>

            <?php endif; ?>

        </div>

        <?php include("lib/error.php"); ?>

        <div class="clear"></div>
    </div>

    <?php include("lib/footer.php"); ?>

    </div>
</body>
</html>
