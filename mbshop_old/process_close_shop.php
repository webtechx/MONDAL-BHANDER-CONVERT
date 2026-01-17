<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

if (isset($_POST['submit_closing_shop'])) {
    $closing_cash = floatval($_POST['closing_cash']); // Get input value safely
    $report_date = date("Y-m-d"); // Get today's date
    $next_day = date("Y-m-d", strtotime("+1 day")); // Get next day's date

    // Check if today's record exists
    $check_existing = mysqli_query($conn, "SELECT * FROM daily_sale_report WHERE report_date = '$report_date'");
    
    if (mysqli_num_rows($check_existing) > 0) {
        // Update closing cash for today
        $update_query = "UPDATE daily_sale_report SET closing_cash = '$closing_cash' WHERE report_date = '$report_date'";
        
        if (mysqli_query($conn, $update_query)) {
            // Check if next day's record already exists
            $check_next_day = mysqli_query($conn, "SELECT * FROM daily_sale_report WHERE report_date = '$next_day'");
            
            if (mysqli_num_rows($check_next_day) == 0) {
                // Insert closing_cash as opening_cash for next day
                $insert_query = "INSERT INTO daily_sale_report (report_date, opening_cash) VALUES ('$next_day', '$closing_cash')";
                
                if (mysqli_query($conn, $insert_query)) {
                    echo "<script>alert('Shop Closed Successfully! Next day opening cash set.'); window.location.href='dashboard.php';</script>";
                } else {
                    echo "<script>alert('Error setting next day opening cash: " . mysqli_error($conn) . "');</script>";
                }
            } else {
                // Next day's record already exists, update opening_cash
                $update_next_day = "UPDATE daily_sale_report SET opening_cash = '$closing_cash' WHERE report_date = '$next_day'";
                if (mysqli_query($conn, $update_next_day)) {
                    echo "<script>alert('Shop Closed Successfully! Next day opening cash updated.'); window.location.href='dashboard.php';</script>";
                } else {
                    echo "<script>alert('Error updating next day opening cash: " . mysqli_error($conn) . "');</script>";
                }
            }
        } else {
            echo "<script>alert('Error updating closing cash: " . mysqli_error($conn) . "');</script>";
        }
    } else {
        // No record for today, insert new record for today with closing_cash
        $insert_today_query = "INSERT INTO daily_sale_report (report_date, closing_cash) VALUES ('$report_date', '$closing_cash')";
        
        if (mysqli_query($conn, $insert_today_query)) {

            // Check if next day's record already exists
            $check_next_day = mysqli_query($conn, "SELECT * FROM daily_sale_report WHERE report_date = '$next_day'");

            if (mysqli_num_rows($check_next_day) == 0) {
                // Insert closing_cash as opening_cash for next day
                $insert_query = "INSERT INTO daily_sale_report (report_date, opening_cash) VALUES ('$next_day', '$closing_cash')";
                
                if (mysqli_query($conn, $insert_query)) {
                    echo "<script>alert('Shop Closed Successfully! Next day opening cash set.'); window.location.href='dashboard.php';</script>";
                } else {
                    echo "<script>alert('Error setting next day opening cash: " . mysqli_error($conn) . "');</script>";
                }
            } else {
                // Next day's record already exists, update opening_cash
                $update_next_day = "UPDATE daily_sale_report SET opening_cash = '$closing_cash' WHERE report_date = '$next_day'";
                if (mysqli_query($conn, $update_next_day)) {
                    echo "<script>alert('Shop Closed Successfully! Next day opening cash updated.'); window.location.href='dashboard.php';</script>";
                } else {
                    echo "<script>alert('Error updating next day opening cash: " . mysqli_error($conn) . "');</script>";
                }
            }

        } else {
            echo "<script>alert('Error creating today\\'s record: " . mysqli_error($conn) . "');</script>";
        }
    }
}
?>