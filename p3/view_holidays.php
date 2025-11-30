<?php

include('lib/common.php');
// written by GTusername4




if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_holiday'])) {
    $holiday_name = mysqli_real_escape_string($db, $_POST['holiday_name']);
    $date = mysqli_real_escape_string($db, $_POST['date']);

    if (!empty($holiday_name) && !empty($date)) {
        $is_holiday = isset($_POST['is_holiday']) ? intval($_POST['is_holiday']) : 0;
        
        if ($is_holiday == 0) {
            $holiday_name_sql = "NULL";
        } else {
            $holiday_name_sql = "'" . mysqli_real_escape_string($db, $holiday_name) . "'";
        }
        $query = "INSERT INTO Date (date, is_holiday, holiday_name) VALUES ('$date', '$is_holiday', $holiday_name_sql)";

        echo "DEBUG: $query<br>";
        $result = mysqli_query($db, $query);
        if ($result === false) {
            echo "MySQL error: " . mysqli_error($db) . "<br>";
            array_push($error_msg, "INSERT ERROR: Could not add holiday.<br>" . __FILE__ ." line:". __LINE__ );
        }
        include('lib/show_queries.php');
    } else {
        array_push($error_msg, "Please provide both a holiday name and date.");
    }
}

?>

<?php include("lib/header.php"); ?>

		<title>GTOnline Friend Requests</title>
	</head>
	
	<body>
		<div id="main_container">
    <?php include("lib/menu.php"); ?>
			
			<div class="center_content">	
				<div class="center_left">
					<div class="title_name"><?php print $user_name; ?></div>          
					<div class="features">   
						<div class="profile_section">						
							<div class="subtitle">View Holidays</div>
							
							<?php
                                $query = "SELECT date, holiday_name " .
                                         "FROM Date " .
                                         "WHERE is_holiday = 1 " .
                                         "ORDER BY date ASC";
                                
                                $result = mysqli_query($db, $query);
								include('lib/show_queries.php');

                                if (is_bool($result) && (mysqli_num_rows($result) == 0) ) {
                                      //false positive if no friends
                                     array_push($error_msg,  "Query ERROR: Failed to get friend request <br>" . __FILE__ ." line:". __LINE__ );
                                }
                                
                                $row = mysqli_fetch_array($result, MYSQLI_ASSOC);
                                $count = mysqli_num_rows($result);
                                if ($row) {
                                                        
                                    print '<table>';
                                    print '<tr>';
                                    print '<td class="heading">Date</td>';
                                    print '<td class="heading">Holiday_Name</td>';
                                    print '</tr>';
                                
                                    while ($row){
                                                            
                                        print '<tr>';
                                        print '<td>' . $row['date'] . '</td>';
                                        print '<td>' . $row['holiday_name'] . '</td>';
                                        print '</tr>';

                                        $row = mysqli_fetch_array($result, MYSQLI_ASSOC);   
                                    
                                    }
                                    print '</table>';
                                }
                                else {
                                    print "<br/>None!";
                                }
							?>
				
						</div>



                        <div class="profile_section">						
                            <div class="subtitle">Add Holiday</div>
                            <form name="addHolidayForm" action="view_holidays.php" method="POST">
                                <table>
                                    <tr>
                                        <td class="item_label">Holiday Name</td>
                                        <td><input type="text" name="holiday_name" required /></td>
                                    </tr>
                                    <tr>
                                        <td class="item_label">Date</td>
                                        <td><input type="date" name="date" required /></td>
                                    </tr>
                                    <tr>
                                        <td class="item_label">Is Holiday?</td>
                                        <td>
                                               
                                            <input type="hidden" name="is_holiday" value="0" />
                                            <input type="checkbox" name="is_holiday" value="1" />
                                        </td>
                                    </tr>
                                </table>
                                <button type="submit" class="fancy_button" name="add_holiday">Insert</button>
                            </form>

                            <br/>
                            <form action="dashboard.php" method="get">
                                <input type="submit" value="Back to Dashboard" class="button"/>
                            </form>
                        </div>


                    <div class="profile_section" style="display:none;">
							<div class="subtitle">Friend Requests Accepted</div>
							
							<?php			
                                $query = "SELECT first_name, last_name, home_town, relationship, User.email " .
                                         "FROM Friendship " .
                                         "INNER JOIN RegularUser ON RegularUser.email=Friendship.friend_email " .
                                         "INNER JOIN User ON User.email=RegularUser.email " .
                                         "WHERE Friendship.email='{$_SESSION['email']}' " .
                                         "AND date_connected IS NOT NULL " .
                                         "ORDER BY last_name, first_name";
                                
                                $result = mysqli_query($db, $query);
								
	 
                                if (is_bool($result) && (mysqli_num_rows($result) == 0) ) {
                                    //false positive if no friends
                                    array_push($error_msg,  "Query ERROR: Failed to get friend requests you accepted " . __FILE__ ." line:". __LINE__ );
                                }
                                
                                $row = mysqli_fetch_array($result, MYSQLI_ASSOC);
                                $count = mysqli_num_rows($result);
                                
                       
							?>												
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