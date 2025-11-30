<?php
include('lib/common.php');

$user_name = "Guest User"; 

$query = "
    SELECT
        YEAR(D.date) AS Year,
        SUM(CASE 
            WHEN C.population < 3700000 
            THEN ROUND(D.quantity * (
                         CASE 
                             WHEN OS.discount IS NOT NULL 
                             THEN P.retail_price * (1 - OS.discount/100)
                             ELSE P.retail_price 
                         END
                     ), 2)
            ELSE 0
        END) AS Small,
        SUM(CASE 
            WHEN C.population >= 3700000 AND C.population < 6700000 
            THEN ROUND(D.quantity * (
                         CASE 
                             WHEN OS.discount IS NOT NULL 
                             THEN P.retail_price * (1 - OS.discount/100)
                             ELSE P.retail_price 
                         END
                     ), 2)
            ELSE 0
        END) AS Medium,
        SUM(CASE 
            WHEN C.population >= 6700000 AND C.population < 9000000 
            THEN ROUND(D.quantity * (
                         CASE 
                             WHEN OS.discount IS NOT NULL 
                             THEN P.retail_price * (1 - OS.discount/100)
                             ELSE P.retail_price 
                         END
                     ), 2)
            ELSE 0
        END) AS Large,
        SUM(CASE 
            WHEN C.population >= 9000000 
            THEN ROUND(D.quantity * (
                         CASE 
                             WHEN OS.discount IS NOT NULL 
                             THEN P.retail_price * (1 - OS.discount/100)
                             ELSE P.retail_price 
                         END
                     ), 2)
            ELSE 0
        END) AS Extra_Large
    FROM
        Sold D
    INNER JOIN
        Product P ON D.productID = P.productID
    LEFT JOIN
        OnSale OS ON D.date = OS.date AND D.productID = OS.productID
    INNER JOIN
        Store S ON D.storeID = S.storeID
    INNER JOIN
        City C ON S.city_name = C.city_name AND S.state = C.state
    GROUP BY
        YEAR(D.date)
    ORDER BY
        Year ASC";

$result = mysqli_query($db, $query);
include('lib/show_queries.php'); 

$data = [];
if (!$result) {
    array_push($error_msg, "Query ERROR: Failed to generate Population Revenue report<br>" . mysqli_error($db) . "<br>" . __FILE__ . " line:" . __LINE__);
} else {
    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }
}
?>

<?php include("lib/header.php"); ?>

<title>Revenue by Population Report (R7)</title>
</head>

<body>
<div id="main_container">
    <?php include("lib/menu.php"); ?>

    <div class="center_content">
        <div class="center_left">
            <div class="title_name"><?php print $user_name; ?></div>

            <div class="features">
                <div class="profile_section">
                    <div class="subtitle">Revenue by City Population Category (Yearly)</div>
                    
                    <?php 
                    if (!empty($data)) {
                        print '<br/>';
                        print "<h3>Yearly Revenue Categorized by City Population Size</h3>";
                        print '<table>';
                        print '<tr>';
                        print '<td class="heading">Year</td>';
                        print '<td class="heading">Small (< 3.7M)</td>';
                        print '<td class="heading">Medium (3.7M - 6.7M)</td>';
                        print '<td class="heading">Large (6.7M - 9M)</td>';
                        print '<td class="heading">Extra Large (> 9M)</td>';
                        print '</tr>';

                        foreach ($data as $row) {
                            print '<tr>';
                            print '<td>' . htmlspecialchars($row['Year']) . '</td>';
                            print '<td>$' . number_format($row['Small'], 2) . '</td>';
                            print '<td>$' . number_format($row['Medium'], 2) . '</td>';
                            print '<td>$' . number_format($row['Large'], 2) . '</td>';
                            print '<td>$' . number_format($row['Extra_Large'], 2) . '</td>';
                            print '</tr>';
                        }

                        print '</table>';
                    } else {
                        print "<br/>No compatible revenue data was found across any year or population category.";
                    }
                    ?>
                </div>
            </div>
            
            <div class="back_button_container">
                <form action="dashboard.php" method="get">
                    <input type="submit" value="Back to Dashboard" class="button"/>
                </form>
            </div>
        </div>

        <?php include("lib/error.php"); ?>
        <div class="clear"></div>
    </div>

    <?php include("lib/footer.php") ?>
</div>
</body>
</html>