<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');

include_once("./db/conn.php");
session_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'phpmailer/src/Exception.php';
require 'phpmailer/src/PHPMailer.php';
require 'phpmailer/src/SMTP.php';

// Set header for JSON response
header('Content-Type: application/json');

// Sanitize user input
$userid = trim(mysqli_real_escape_string($conn, $_POST['userid']));
$email = trim(mysqli_real_escape_string($conn, $_POST['email']));
$mobile_no = trim(mysqli_real_escape_string($conn, $_POST['mobile_no']));
$password = trim($_POST['password']);
$confirm_password = trim($_POST['confirm_password']);
$otp = isset($_POST['otp']) ? trim(mysqli_real_escape_string($conn, $_POST['otp'])) : '';

// Get client IP address and normalize
$client_ip = $_SERVER['REMOTE_ADDR'];
if ($client_ip === '::1') $client_ip = '127.0.0.1'; // Normalize localhost IPv6 to IPv4

// Initialize response array
$response = [];

// Debug: Log incoming data

// Validate inputs
if (empty($userid) || empty($email) || empty($mobile_no) || empty($password) || empty($confirm_password)) {
    $response = ['status' => 'error', 'message' => 'All fields are required.'];

    echo json_encode($response);
    exit();
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $response = ['status' => 'error', 'message' => 'Invalid email format.'];

    echo json_encode($response);
    exit();
}

// Validate mobile number format (basic: digits only, 10-15 characters)
if (!preg_match('/^[0-9]{10,15}$/', $mobile_no)) {
    $response = ['status' => 'error', 'message' => 'Invalid mobile number format. Use 10-15 digits only.'];

    echo json_encode($response);
    exit();
}

// Check if passwords match
if ($password !== $confirm_password) {
    $response = ['status' => 'error', 'message' => 'Passwords do not match.'];

    echo json_encode($response);
    exit();
}


// Handle OTP verification
if (empty($otp)) {
    // Generate OTP as string
    $otp_code = (string) rand(100000, 999999);
    $exp_time = date('Y-m-d H:i:s', strtotime('+5 minutes'));
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert user data with OTP into database
    $esc_userid = mysqli_real_escape_string($conn, $userid);
    $esc_email = mysqli_real_escape_string($conn, $email);
    $esc_mobile_no = mysqli_real_escape_string($conn, $mobile_no);
    $esc_password = mysqli_real_escape_string($conn, $hashed_password);
    $esc_ip = mysqli_real_escape_string($conn, $client_ip);
    $esc_otp = mysqli_real_escape_string($conn, $otp_code);
    $esc_time = mysqli_real_escape_string($conn, $exp_time);

    $sql = "INSERT INTO admin (user_name, email, mobile_no, password, ip_address, verify_otp, exp_time) 
            VALUES ('$esc_userid', '$esc_email', '$esc_mobile_no', '$esc_password', '$esc_ip', '$esc_otp', '$esc_time')";
    
    if (mysqli_query($conn, $sql)) {
        // Debug: Log insertion
    


        
        $message = "Dear Customer,\nYour Invoice No. $esc_otp dated 00-00-0000 has been dispatched to Kolkata, weighted 01 kg.\nRegards\n\nKrishna Vanijya.";
        $message_encoded = rawurlencode($message);

        $url = "https://103.229.250.200/smpp/sendsms?username=kvpldlapi&password=Sms@2024&to=91$mobile_no&from=KVPLDL&text=$message_encoded";
        $response = @file_get_contents($url);

        
        // Send OTP via email
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = $authentication_email; // Replace with your Gmail address
            $mail->Password = $authentication_password; // Replace with your App Password
            $mail->SMTPSecure = 'ssl';
            $mail->Port = 465;

            $mail->setFrom($authentication_email, 'MONDAL BHANDER');
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'Your OTP for Registration Verification';
            $mail->Body = '
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Registration Verification</title>
                </head>
                <body style="margin: 0; padding: 0; font-family: Arial, Helvetica, sans-serif; background-color: #f4f4f4;">
                    <table role="presentation" align="center" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; margin: 20px auto; background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                        <!-- Header -->
                        <tr>
                            <td style="background-color: #e79a00; padding: 20px; text-align: center; border-top-left-radius: 8px; border-top-right-radius: 8px;">
                                <img src="https://webtechx.in/mbshop/admin-source/images/logo.png" alt="MONDAL BHANDER Logo" style="max-width: 200px; height: auto; display: block; margin: 0 auto;">
                                <p style="color: #ffffff; margin: 10px 0 0; font-size: 14px;">Secure Registration</p>
                            </td>
                        </tr>
                        <!-- Content -->
                        <tr>
                            <td style="padding: 30px; text-align: center;">
                                <h2 style="color: #333333; font-size: 22px; margin: 0 0 20px;">Registration Verification</h2>
                                <p style="color: #555555; font-size: 16px; line-height: 1.5; margin: 0 0 20px;">
                                    Thank you for registering with MONDAL BHANDER. Please use the OTP below to complete your registration.
                                </p>
                                <div style="background-color: #e8f5e9; padding: 15px; border-radius: 5px; margin: 20px 0;">
                                    <p style="font-size: 24px; font-weight: bold; color: #28a745; margin: 0; letter-spacing: 2px;">' . $otp_code . '</p>
                                </div>
                                <p style="color: #555555; font-size: 14px; line-height: 1.5; margin: 0 0 20px;">
                                    This OTP is valid for <strong>5 minutes</strong>. Enter it on the registration page to verify your account.
                                </p>
                                <p style="color: #555555; font-size: 14px; line-height: 1.5; margin: 0;">
                                    If you did not request this, please ignore this email or contact our support team.
                                </p>
                            </td>
                        </tr>
                        <!-- Footer -->
                        <tr>
                            <td style="background-color: #f8f9fa; padding: 20px; text-align: center; border-bottom-left-radius: 8px; border-bottom-right-radius: 8px;">
                                <p style="color: #777777; font-size: 12px; margin: 0;">
                                    © ' . date('Y') . ' MONDAL BHANDER. All rights reserved.
                                </p>
                               
                            </td>
                        </tr>
                    </table>
                </body>
                </html>
            ';
            $mail->AltBody = "Your OTP for registration with MONDAL BHANDER is: $otp_code\nThis OTP is valid for 5 minutes.\nIf you did not request this, please ignore this email or contact support at support@mondalbhander.com.";

            $mail->send();
            $response = ['status' => 'otp_required', 'message' => 'An OTP has been sent to your email.'];
        
        } catch (Exception $e) {
            // Delete the inserted user if email fails
            mysqli_query($conn, "DELETE FROM admin WHERE user_name = '$esc_userid'");
            $response = ['status' => 'error', 'message' => 'Failed to send OTP: ' . $mail->ErrorInfo];
        
        }
    } else {
        $response = ['status' => 'error', 'message' => 'Failed to register user.'];
    
    }
} else {
    // Verify OTP based on user_name
    $esc_userid = mysqli_real_escape_string($conn, $userid);
    $sql = "SELECT * FROM admin WHERE user_name = '$esc_userid'";
    $result = mysqli_query($conn, $sql);

    if ($user = mysqli_fetch_assoc($result)) {
        $current_time = date('Y-m-d H:i:s');
    

        if ((string) $otp === (string) $user['verify_otp'] && $current_time <= $user['exp_time']) {
            // Clear OTP and expiration time
            mysqli_query($conn, "UPDATE admin SET verify_otp = NULL, exp_time = NULL WHERE user_name = '$esc_userid'");

            // Set session variables
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['email'] = $user['email'];

            $response = ['status' => 'success', 'message' => 'Registration successful.'];
        
        } 
        else {
            $response = ['status' => 'error', 'message' => 'Invalid or expired OTP.'];
        
        }
    } else {
        $response = ['status' => 'error', 'message' => 'No pending registration found for this User ID.'];
    
    }
}

// Close connection
mysqli_close($conn);

echo json_encode($response);
ob_end_flush();
exit();
?>