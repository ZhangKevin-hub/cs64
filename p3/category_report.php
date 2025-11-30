<?php
// category_report.php
// Report 2 - Category Report

include('lib/common.php');

// SQL：按类别汇总
// 对每个 category：
//  - 产品总数（去重 productID）
//  - 厂商总数（去重 manufacturerID）
//  - 平均零售价
//  - 总收入（考虑打折价）
$query = "
SELECT
    pc.category_name AS category_name,
    COUNT(DISTINCT p.productID) AS product_count,
    COUNT(DISTINCT p.manufacturerID) AS manufacturer_count,
    ROUND(AVG(p.retail_price), 2) AS avg_retail_price,
    COALESCE(
        ROUND(
            SUM(
                s.quantity *
                (CASE
                    WHEN o.productID IS NOT NULL
                        THEN p.retail_price * (1 - o.discount / 100.0)
                    ELSE p.retail_price
                 END)
            ), 2
        ),
        0
    ) AS total_revenue
FROM ProductCategory pc
JOIN Categorize c
    ON c.category_name = pc.category_name
JOIN Product p
    ON p.productID = c.productID
LEFT JOIN Sold s
    ON s.productID = p.productID
LEFT JOIN OnSale o
    ON o.productID = s.productID
   AND o.date = s.date
GROUP BY pc.category_name
ORDER BY pc.category_name ASC
";

$result = mysqli_query($db, $query);
include('lib/show_queries.php');

if ($result === false) {
    array_push($error_msg, "SQL ERROR: Category Report query failed... <br>" . __FILE__ . " line:" . __LINE__ . "<br>" . mysqli_error($db));
}

// 把结果先拉到数组里，方便后面用 mysqli_free_result()
$rows = [];
if (!empty($result) && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
        $rows[] = $row;
    }
} else {
    // 没有数据也加一个提示信息
    array_push($error_msg, "No category data found for Category Report.<br>" . __FILE__ . " line:" . __LINE__);
}

if (!empty($result)) {
    mysqli_free_result($result);
}
?>

<?php include("lib/header.php"); ?>
    <title>Category Report</title>
</head>

<body>
<div id="main_container">
    <?php include("lib/menu.php"); ?>

    <div class="center_content">
        <div class="center_left">
            <div class="title_name">Category Report</div>

            <div class="features">
                <div class="profile_section">
                    <div class="subtitle">Category-Level Sales Summary</div>

                    <?php if (count($rows) == 0) { ?>
                        <p>No category statistics found.</p>
                    <?php } else { ?>
                        <table>
                            <tr>
                                <td class="heading">Category Name</td>
                                <td class="heading"># Products</td>
                                <td class="heading"># Manufacturers</td>
                                <td class="heading">Avg Retail Price</td>
                                <td class="heading">Total Revenue</td>
                            </tr>

                            <?php foreach ($rows as $row) { ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['product_count']); ?></td>
                                    <td><?php echo htmlspecialchars($row['manufacturer_count']); ?></td>
                                    <td>
                                        <?php
                                        // 两位小数显示
                                        echo '$' . number_format((float)$row['avg_retail_price'], 2);
                                        ?>
                                    </td>
                                    <td>
                                        <?php
                                        echo '$' . number_format((float)$row['total_revenue'], 2);
                                        ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        </table>
                    <?php } ?>

                    <br/>
                    <form action="dashboard.php" method="get">
                        <input type="submit" value="Back to Dashboard" class="button"/>
                    </form>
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
