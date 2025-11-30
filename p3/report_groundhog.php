<?php
// Groundhog Day Report (R5) - 简化版

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include('lib/common.php');

$user_name = 'Groundhog Day Report';

// 为了避免多行语法问题，这里把 SQL 写成一行
$query = "SELECT YEAR(s.date) AS Year, "
       . "SUM(s.quantity) AS TotalUnitsSold, "
       . "ROUND(SUM(s.quantity) / 365.0, 2) AS AvgUnitsPerDay, "
       . "SUM(CASE WHEN MONTH(s.date) = 2 AND DAY(s.date) = 2 THEN s.quantity ELSE 0 END) AS GroundhogDayUnits "
       . "FROM Sold s "
       . "JOIN Categorize c ON c.productID = s.productID "
       . "WHERE c.category_name = 'Air Conditioning' "
       . "GROUP BY YEAR(s.date) "
       . "ORDER BY Year ASC";

$result = mysqli_query($db, $query);
if ($result === false) {
    die("SQL ERROR: " . mysqli_error($db));
}

$row_count = mysqli_num_rows($result);
?>
<!DOCTYPE html>
<html>
  <head>
    <meta charset="utf-8" />
    <title>Groundhog Day Report</title>
  </head>
  <body>
    <h1><?php echo htmlspecialchars($user_name); ?></h1>

    <?php if ($row_count == 0) { ?>
      <p>No sales data found for category "Air Conditioning".</p>
    <?php } else { ?>
      <table border="1" cellpadding="4" cellspacing="0">
        <tr>
          <th>Year</th>
          <th>Total Units Sold</th>
          <th>Average Units per Day</th>
          <th>Groundhog Day Units</th>
        </tr>
        <?php while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) { ?>
          <tr>
            <td><?php echo htmlspecialchars($row['Year']); ?></td>
            <td><?php echo htmlspecialchars($row['TotalUnitsSold']); ?></td>
            <td><?php echo htmlspecialchars($row['AvgUnitsPerDay']); ?></td>
            <td><?php echo htmlspecialchars($row['GroundhogDayUnits']); ?></td>
          </tr>
        <?php } ?>
      </table>
    <?php } ?>

    <br/>
    <form action="dashboard.php" method="get">
      <input type="submit" value="Back to Dashboard" class="button"/>
    </form>
  </body>
</html>
