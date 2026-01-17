<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");
date_default_timezone_set('Asia/Kolkata');
if (isset($_POST['submit_opening_cash'])) {
    $opening_cash = floatval($_POST['opening_cash']); // Get input value safely
    $report_date = date("Y-m-d"); // Get today's date

    // Get the last recorded date
    $last_date_query = mysqli_query($conn, "SELECT report_date FROM daily_sale_report ORDER BY report_date DESC LIMIT 1");
    $last_date_row = mysqli_fetch_assoc($last_date_query);
    $last_report_date = $last_date_row ? $last_date_row['report_date'] : null;

    // If there's a last date, check for missing dates
    if ($last_report_date) {
        $current_date = new DateTime($report_date);
        $last_date = new DateTime($last_report_date);
        $last_date->modify('+1 day'); // Start from the next day

        // Loop to fill missing dates
        while ($last_date < $current_date) {
            $missing_date = $last_date->format("Y-m-d");
            mysqli_query($conn, "INSERT INTO daily_sale_report (report_date, opening_cash) VALUES ('$missing_date', 0)");
            $last_date->modify('+1 day');
        }
    }

    // Check if data already exists for today
    $check_existing = mysqli_query($conn, "SELECT * FROM daily_sale_report WHERE report_date = '$report_date'");
    
    if (mysqli_num_rows($check_existing) == 0) {
        // Insert the new record
        $insert_query = "INSERT INTO daily_sale_report (report_date, opening_cash) VALUES ('$report_date', '$opening_cash')";
        if (mysqli_query($conn, $insert_query)) {
            echo "<script>alert('Opening Cash Saved Successfully!'); window.location.href='dashboard.php';</script>";
        } else {
            echo "<script>alert('Error: " . mysqli_error($conn) . "');</script>";
        }
    } else {
        echo "<script>alert('Opening Cash Already Set for Today!'); window.location.href='dashboard.php';</script>";
    }
}
?>
