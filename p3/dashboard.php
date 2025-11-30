<?php

include('lib/common.php');
// Dashboard / View Statistics - Report 8
// written by Team 65

// No login required - direct access to dashboard

// Query counts for Store, Manufacturer, Product, and Membership tables
$storeCount = 0;
$manufacturerCount = 0;
$productCount = 0;
$membershipCount = 0;

// Get Store count
$query_store = "SELECT COUNT(storeID) AS StoreCount FROM Store";
$result_store = mysqli_query($db, $query_store);
include('lib/show_queries.php');

if (!is_bool($result_store) && (mysqli_num_rows($result_store) > 0)) {
    $row = mysqli_fetch_array($result_store, MYSQLI_ASSOC);
    $storeCount = $row['StoreCount'];
} else {
    $storeCount = 0;
}

// Get Manufacturer count
$query_manufacturer = "SELECT COUNT(manufacturerID) AS ManufacturerCount FROM Manufacturer";
$result_manufacturer = mysqli_query($db, $query_manufacturer);
include('lib/show_queries.php');

if (!is_bool($result_manufacturer) && (mysqli_num_rows($result_manufacturer) > 0)) {
    $row = mysqli_fetch_array($result_manufacturer, MYSQLI_ASSOC);
    $manufacturerCount = $row['ManufacturerCount'];
} else {
    $manufacturerCount = 0;
}

// Get Product count
$query_product = "SELECT COUNT(productID) AS ProductCount FROM Product";
$result_product = mysqli_query($db, $query_product);
include('lib/show_queries.php');

if (!is_bool($result_product) && (mysqli_num_rows($result_product) > 0)) {
    $row = mysqli_fetch_array($result_product, MYSQLI_ASSOC);
    $productCount = $row['ProductCount'];
} else {
    $productCount = 0;
}

// Get Membership count
$query_membership = "SELECT COUNT(membershipID) AS MembershipCount FROM Membership";
$result_membership = mysqli_query($db, $query_membership);
include('lib/show_queries.php');

if (!is_bool($result_membership) && (mysqli_num_rows($result_membership) > 0)) {
    $row = mysqli_fetch_array($result_membership, MYSQLI_ASSOC);
    $membershipCount = $row['MembershipCount'];
} else {
    $membershipCount = 0;
}

?>

<?php include("lib/header.php"); ?>

<title>Dashboard - Peachtree Savings Club</title>
</head>

<body>
    <div id="main_container">
        <?php include("lib/menu.php"); ?>

        <div class="center_content">
            <div class="center_left">
                <div class="title_name">Dashboard / View Statistics</div>
                <div class="features">
                    <div class="profile_section">

                        <?php
                        // Display any error messages
                        if (isset($error_msg) && count($error_msg) > 0) {
                            echo '<div class="error_message">';
                            foreach($error_msg as $err) {
                                echo $err . '<br>';
                            }
                            echo '</div>';
                        }
                        ?>

                        <div class="profile_section_title">System Statistics</div>
                        <div class="profile_section_content">
                            <table class="data_table" style="width: 100%; margin-top: 20px;">
                                <tr>
                                    <th style="width: 50%; text-align: left; padding: 10px; background-color: #f0f0f0;">Category</th>
                                    <th style="width: 50%; text-align: right; padding: 10px; background-color: #f0f0f0;">Count</th>
                                </tr>
                                <tr>
                                    <td style="padding: 10px; border-bottom: 1px solid #ddd;">Total Stores</td>
                                    <td style="padding: 10px; border-bottom: 1px solid #ddd; text-align: right; font-weight: bold;"><?php echo number_format($storeCount); ?></td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px; border-bottom: 1px solid #ddd;">Total Manufacturers</td>
                                    <td style="padding: 10px; border-bottom: 1px solid #ddd; text-align: right; font-weight: bold;"><?php echo number_format($manufacturerCount); ?></td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px; border-bottom: 1px solid #ddd;">Total Products</td>
                                    <td style="padding: 10px; border-bottom: 1px solid #ddd; text-align: right; font-weight: bold;"><?php echo number_format($productCount); ?></td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px; border-bottom: 1px solid #ddd;">Total Memberships</td>
                                    <td style="padding: 10px; border-bottom: 1px solid #ddd; text-align: right; font-weight: bold;"><?php echo number_format($membershipCount); ?></td>
                                </tr>
                            </table>
                        </div>

                        <div class="profile_section_title" style="margin-top: 30px;">Reports</div>
                        <div class="profile_section_content">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px;">

                                <a href="manufacturer_report.php" class="dashboard_button" style="display: block; padding: 15px; background-color: #4CAF50; color: white; text-decoration: none; border-radius: 5px; text-align: center; font-weight: bold;">
                                    Generate Manufacturer Report (R1)
                                </a>

                                <a href="category_report.php" class="dashboard_button" style="display: block; padding: 15px; background-color: #2196F3; color: white; text-decoration: none; border-radius: 5px; text-align: center; font-weight: bold;">
                                    Generate Category Report (R2)
                                </a>

                                <a href="Calculate_Speaker_Revenue.php" class="dashboard_button" style="display: block; padding: 15px; background-color: #FF9800; color: white; text-decoration: none; border-radius: 5px; text-align: center; font-weight: bold;">
                                    Calculate Speaker Revenue (R3)
                                </a>

                                <a href="revenueperstate.php" class="dashboard_button" style="display: block; padding: 15px; background-color: #9C27B0; color: white; text-decoration: none; border-radius: 5px; text-align: center; font-weight: bold;">
                                    Generate Store Revenue by State (R4)
                                </a>

                                <a href="report_groundhog.php" class="dashboard_button" style="display: block; padding: 15px; background-color: #F44336; color: white; text-decoration: none; border-radius: 5px; text-align: center; font-weight: bold;">
                                    Calculate Groundhog Day Sales (R5)
                                </a>

                                <a href="topstatevolume.php" class="dashboard_button" style="display: block; padding: 15px; background-color: #009688; color: white; text-decoration: none; border-radius: 5px; text-align: center; font-weight: bold;">
                                    Find Top State Volume by Category (R6)
                                </a>

                                <a href="revenuebypop.php" class="dashboard_button" style="display: block; padding: 15px; background-color: #607D8B; color: white; text-decoration: none; border-radius: 5px; text-align: center; font-weight: bold;">
                                    Calculate Population Revenue (R7)
                                </a>

                                <a href="membership_trends.php" class="dashboard_button" style="display: block; padding: 15px; background-color: #795548; color: white; text-decoration: none; border-radius: 5px; text-align: center; font-weight: bold;">
                                    Generate Membership Trends (R8)
                                </a>
                            </div>
                        </div>

                        <div class="profile_section_title" style="margin-top: 30px;">Administration</div>
                        <div class="profile_section_content">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px;">

                                <a href="view_holidays.php" class="dashboard_button" style="display: block; padding: 15px; background-color: #3F51B5; color: white; text-decoration: none; border-radius: 5px; text-align: center; font-weight: bold;">
                                    Holiday Management
                                </a>

                                <a href="update_city_population.php" class="dashboard_button" style="display: block; padding: 15px; background-color: #00BCD4; color: white; text-decoration: none; border-radius: 5px; text-align: center; font-weight: bold;">
                                    Update City Population
                                </a>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <?php include("lib/error.php"); ?>
            <div class="clear"></div>
        </div>

        <?php include("lib/footer.php"); ?>
    </div>
</body>
</html>
