<?php
ob_start(); // Start output buffering
include_once("./db/conn.php");
session_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'phpmailer/src/Exception.php';
require 'phpmailer/src/PHPMailer.php';
require 'phpmailer/src/SMTP.php';

// Set header for JSON response
header('Content-Type: application/json');

// Log request start
error_log("login_validation.php started for mobile: " . ($_POST['mobile_no'] ?? 'unknown'));

// Sanitize user input
$mobile_no = isset($_POST['mobile_no']) ? trim(mysqli_real_escape_string($conn, $_POST['mobile_no'])) : '';
$otp = isset($_POST['otp']) ? trim(mysqli_real_escape_string($conn, $_POST['otp'])) : '';

// Initialize response array
$response = [];

// Validate mobile number
if (empty($mobile_no)) {
    error_log("Validation failed: Mobile number is empty");
    $response = ['status' => 'error', 'message' => 'Mobile number is required.'];
    echo json_encode($response);
    ob_end_flush();
    exit();
}

// Validate mobile number format (10 digits for India)
if (!preg_match('/^[0-9]{10}$/', $mobile_no)) {
    error_log("Validation failed: Invalid mobile number format for $mobile_no");
    $response = ['status' => 'error', 'message' => 'Invalid mobile number. Must be 10 digits.'];
    echo json_encode($response);
    ob_end_flush();
    exit();
}

// Fetch user by mobile number
$stmt = $conn->prepare("SELECT id, user_name, email, mobile_no, verify_otp, otp_exp_time, remember_token, token_exp_time FROM admin WHERE mobile_no = ?");
if ($stmt === false) {
    error_log("User fetch query preparation failed: " . $conn->error);
    $response = ['status' => 'error', 'message' => 'Database error: Failed to prepare query.'];
    echo json_encode($response);
    ob_end_flush();
    exit();
}
$stmt->bind_param("s", $mobile_no);
if (!$stmt->execute()) {
    error_log("User fetch query execution failed: " . $stmt->error);
    $response = ['status' => 'error', 'message' => 'Database error: Failed to execute query.'];
    echo json_encode($response);
    ob_end_flush();
    exit();
}
$result = $stmt->get_result();

if ($user = $result->fetch_assoc()) {
    error_log("User found: ID {$user['id']}, Mobile {$user['mobile_no']}");
    $current_time = date('Y-m-d H:i:s');
    // Check if a valid remember_token exists
    if (!empty($user['remember_token']) && $user['token_exp_time'] >= $current_time) {
        error_log("Valid remember_token found: {$user['remember_token']}");
        // Extend remember_token expiry
        $new_token_exp_time = date('Y-m-d H:i:s', strtotime('+30 days'));
        $stmt = $conn->prepare("UPDATE admin SET token_exp_time = ? WHERE id = ?");
        if ($stmt === false) {
            error_log("Token update query preparation failed: " . $conn->error);
            $response = ['status' => 'error', 'message' => 'Database error: Failed to prepare token update.'];
            echo json_encode($response);
            ob_end_flush();
            exit();
        }
        $stmt->bind_param("si", $new_token_exp_time, $user['id']);
        if (!$stmt->execute()) {
            error_log("Token update query execution failed: " . $stmt->error);
            $response = ['status' => 'error', 'message' => 'Database error: Failed to update token.'];
            echo json_encode($response);
            ob_end_flush();
            exit();
        }
        error_log("Token expiry extended for user ID: {$user['id']}");
        $stmt->close();

        // Set session variables
        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['mobile_no'] = $user['mobile_no'];
        $_SESSION['email'] = $user['email'];
        $response = ['status' => 'success', 'message' => 'Login successful.'];
    } 
    else {
        error_log("No valid remember_token or expired for user ID: {$user['id']}");
        // No valid remember_token or expired: handle OTP
        if (empty($otp)) {
            // Generate OTP and new remember_token
            $otp_code = rand(100000, 999999);
            $remember_token = bin2hex(random_bytes(16));
            $otp_exp_time = date('Y-m-d H:i:s', strtotime('+5 minutes'));
            $token_exp_time = date('Y-m-d H:i:s', strtotime('+30 days'));

            // Update OTP, remember_token, and expiry in database
            $stmt = $conn->prepare("UPDATE admin SET verify_otp = ?, remember_token = ?, otp_exp_time = ?, token_exp_time = ? WHERE id = ?");
            if ($stmt === false) {
                error_log("OTP update query preparation failed: " . $conn->error);
                $response = ['status' => 'error', 'message' => 'Database error: Failed to prepare OTP update.'];
                echo json_encode($response);
                ob_end_flush();
                exit();
            }
            $stmt->bind_param("ssssi", $otp_code, $remember_token, $otp_exp_time, $token_exp_time, $user['id']);
            if ($stmt->execute()) {
                error_log("Updated OTP and token for user ID: {$user['id']}, Token: $remember_token");

                
                // Set remember_token cookie
                // if (setcookie('remember_token', $remember_token, time() + (30 * 24 * 60 * 60), "/", "", false, true)) {
                //     error_log("Cookie set successfully: remember_token=$remember_token");
                // } else {
                //     error_log("Failed to set remember_token cookie for mobile: $mobile_no");
                //     $response = ['status' => 'error', 'message' => 'Failed to set cookie. Please try again.'];
                //     echo json_encode($response);
                //     ob_end_flush();
                //     exit();
                // }


                // Send OTP via SMS
                $message = "Dear Customer,\nYour Invoice No. $otp_code dated 00-00-0000 has been dispatched to Kolkata, weighted 01 kg.\nRegards\n\nKrishna Vanijya.";
                $message_encoded = rawurlencode($message);
                $url = "https://103.229.250.200/smpp/sendsms?username=kvpldlapi&password=Sms@2024&to=91$mobile_no&from=KVPLDL&text=$message_encoded";
                $response_sms = @file_get_contents($url);
                if ($response_sms === false) {
                    error_log("SMS sending failed for mobile: $mobile_no");
                    $response = ['status' => 'otp_required', 'message' => 'Failed to send OTP to mobile. Please try again.'];
                } else {
                    error_log("SMS sent successfully for mobile: $mobile_no");
                    // Send OTP via email (optional, if email is available)
                    if (!empty($user['email'])) {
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
                            $mail->addAddress($user['email']);

                            $mail->isHTML(true);
                            $mail->Subject = 'Your OTP for Login Verification';
                            $mail->Body = '
                                <!DOCTYPE html>
                                <html lang="en">
                                <head>
                                    <meta charset="UTF-8">
                                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                                    <title>Login Verification</title>
                                </head>
                                <body style="margin: 0; padding: 0; font-family: Arial, Helvetica, sans-serif; background-color: #f4f4f4;">
                                    <table role="presentation" align="center" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; margin: 20px auto; background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                        <tr>
                                            <td style="background-color: #e79a00; padding: 20px; text-align: center; border-top-left-radius: 8px; border-top-right-radius: 8px;">
                                                <img src="https://webtechx.in/mbshop/admin-source/images/logo.png" alt="MONDAL BHANDER Logo" style="max-width: 200px; height: auto; display: block; margin: 0 auto;">
                                                <p style="color: #ffffff; margin: 10px 0 0; font-size: 14px;">Secure Login</p>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 30px; text-align: center;">
                                                <h2 style="color: #333333; font-size: 22px; margin: 0 0 20px;">Login Verification</h2>
                                                <p style="color: #555555; font-size: 16px; line-height: 1.5; margin: 0 0 20px;">
                                                    Your OTP for login with MONDAL BHANDER is:
                                                </p>
                                                <div style="background-color: #e8f5e9; padding: 15px; border-radius: 5px; margin: 20px 0;">
                                                    <p style="font-size: 24px; font-weight: bold; color: #28a745; margin: 0; letter-spacing: 2px;">' . $otp_code . '</p>
                                                </div>
                                                <p style="color: #555555; font-size: 14px; line-height: 1.5; margin: 0 0 20px;">
                                                    This OTP is valid for <strong>5 minutes</strong>. Enter it on the login page to verify your account.
                                                </p>
                                                <p style="color: #555555; font-size: 14px; line-height: 1.5; margin: 0;">
                                                    If you did not request this, please contact our support team.
                                                </p>
                                            </td>
                                        </tr>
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
                            $mail->AltBody = "Your OTP for login with MONDAL BHANDER is: $otp_code\nThis OTP is valid for 5 minutes.";

                            $mail->send();
                            error_log("Email sent successfully for {$user['email']}");
                            $response = ['status' => 'otp_required', 'message' => 'An OTP has been sent to your mobile number and email.'];
                        } catch (Exception $e) {
                            error_log("Email sending failed for {$user['email']}: " . $e->getMessage());
                            $response = ['status' => 'otp_required', 'message' => 'An OTP has been sent to your mobile number.'];
                        }
                    } else {
                        error_log("No email provided for user ID: {$user['id']}");
                        $response = ['status' => 'otp_required', 'message' => 'An OTP has been sent to your mobile number.'];
                    }
                }
            } else {
                error_log("Failed to update OTP and token for user ID: {$user['id']}: " . $stmt->error);
                $response = ['status' => 'error', 'message' => 'Failed to process OTP. Please try again.'];
            }
            $stmt->close();
        } 
        else {
            // Verify OTP
            if ($otp === $user['verify_otp'] && $current_time <= $user['otp_exp_time']) {
                error_log("OTP verified for user ID: {$user['id']}, OTP: $otp");
                // Clear OTP
                $stmt = $conn->prepare("UPDATE admin SET verify_otp = NULL, otp_exp_time = NULL WHERE id = ?");
                if ($stmt === false) {
                    error_log("OTP clear query preparation failed: " . $conn->error);
                    $response = ['status' => 'error', 'message' => 'Database error: Failed to prepare OTP clear.'];
                    echo json_encode($response);
                    ob_end_flush();
                    exit();
                }
                $stmt->bind_param("i", $user['id']);
                if (!$stmt->execute()) {
                    error_log("OTP clear query execution failed: " . $stmt->error);
                    $response = ['status' => 'error', 'message' => 'Database error: Failed to clear OTP.'];
                    echo json_encode($response);
                    ob_end_flush();
                    exit();
                }
                $stmt->close();

                // Ensure remember_token is set and valid
                $remember_token = !empty($user['remember_token']) ? $user['remember_token'] : bin2hex(random_bytes(16));
                $new_token_exp_time = date('Y-m-d H:i:s', strtotime('+30 days'));

                // Update or set remember_token
                $stmt = $conn->prepare("UPDATE admin SET remember_token = ?, token_exp_time = ? WHERE id = ?");
                if ($stmt === false) {
                    error_log("Token update query preparation failed: " . $conn->error);
                    $response = ['status' => 'error', 'message' => 'Database error: Failed to prepare token update.'];
                    echo json_encode($response);
                    ob_end_flush();
                    exit();
                }
                $stmt->bind_param("ssi", $remember_token, $new_token_exp_time, $user['id']);
                if ($stmt->execute()) {
                    error_log("Updated remember_token for user ID: {$user['id']}, Token: $remember_token");
                    // Set remember_token cookie if not already set
                    if (empty($user['remember_token'])) {
                        if (setcookie('remember_token', $remember_token, time() + (30 * 24 * 60 * 60), "/", "", false, true)) {
                            error_log("Cookie set successfully after OTP: remember_token=$remember_token");
                        } else {
                            error_log("Failed to set remember_token cookie after OTP for user ID: {$user['id']}");
                            $response = ['status' => 'error', 'message' => 'Failed to set cookie after login. Please try again.'];
                            echo json_encode($response);
                            ob_end_flush();
                            exit();
                        }
                    }
 
                    // Set session variables
                    $_SESSION['admin_id'] = $user['id'];
                    $_SESSION['mobile_no'] = $user['mobile_no'];
                    $_SESSION['email'] = $user['email'];
                    $response = ['status' => 'success', 'message' => 'Login successful.'];
                } else {
                    error_log("Failed to update remember_token for user ID: {$user['id']}: " . $stmt->error);
                    $response = ['status' => 'error', 'message' => 'Failed to complete login. Please try again.'];
                }
                $stmt->close();
            } else {
                error_log("OTP verification failed for user ID: {$user['id']}, OTP: $otp");
                $response = ['status' => 'error', 'message' => 'Invalid or expired OTP.'];
            }
        }
    }
} else {
    error_log("No user found for mobile: $mobile_no");
    $response = ['status' => 'error', 'message' => 'Mobile number not registered.'];
}

mysqli_close($conn);
echo json_encode($response);
ob_end_flush();
exit();
?>