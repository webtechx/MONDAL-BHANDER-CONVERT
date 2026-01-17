<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

try {
    require '../phpmailer/src/Exception.php';
    require '../phpmailer/src/PHPMailer.php';
    require '../phpmailer/src/SMTP.php';
    require_once '../db/conn.php';
} catch (Exception $e) {
    error_log("Failed to load required files: " . $e->getMessage());
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['status' => 'error', 'status_code' => 500, 'message' => 'Server error occurred.']);
    exit();
}

class LoginController {
    private $conn;

    public function __construct($dbConnection) {
        try {
            $this->conn = $dbConnection;
            if (!session_start()) {
                throw new Exception('Session initialization failed.');
            }
        } catch (Exception $e) {
            error_log("Constructor error: " . $e->getMessage());
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode(['status' => 'error', 'status_code' => 500, 'message' => 'Server error occurred.']);
            exit();
        }
    }

    public function login($data) {
        global $authentication_email, $authentication_password;
        try {
            error_log("Login action called with data: " . json_encode($data));
            header('Content-Type: application/json');

            $mobile_no = trim(mysqli_real_escape_string($this->conn, $data['mobile_no'] ?? ''));
            $client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            if ($client_ip === '::1') $client_ip = '127.0.0.1';

            $response = [];

            if (empty($mobile_no)) {
                throw new Exception('Mobile number is required.');
            }

            if (!preg_match('/^[0-9]{10}$/', $mobile_no)) {
                throw new Exception('Invalid mobile number. Must be 10 digits.');
            }

            $sql = "SELECT * FROM admin WHERE mobile_no = ?";
            $stmt = mysqli_prepare($this->conn, $sql);
            if (!$stmt) {
                throw new Exception('Database error: Failed to prepare statement.');
            }
            mysqli_stmt_bind_param($stmt, "s", $mobile_no);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Database error: Failed to execute statement.');
            }
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if ($user) {
                if ($user['ip_address'] === $client_ip || empty($user['ip_address'])) {
                    $sql = "UPDATE admin SET ip_address = ? WHERE id = ?";
                    $stmt = mysqli_prepare($this->conn, $sql);
                    if (!$stmt) {
                        throw new Exception('Database error: Failed to prepare update statement.');
                    }
                    mysqli_stmt_bind_param($stmt, "ss", $client_ip, $user['id']);
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Database error: Failed to update IP address.');
                    }
                    mysqli_stmt_close($stmt);

                    $_SESSION['admin_id'] = $user['id'];
                    $_SESSION['mobile_no'] = $user['mobile_no'];
                    $_SESSION['email'] = $user['email'];
                    $response = ['status' => 'success', 'status_code' => 200, 'message' => 'Login successful.'];
                    http_response_code(200);
                } else {
                    $current_time = date('Y-m-d H:i:s');
                    if (!empty($user['verify_otp']) && !empty($user['exp_time']) && $current_time <= $user['exp_time']) {
                        $response = ['status' => 'otp_required', 'status_code' => 200, 'message' => 'An OTP is already active. Please use the existing OTP.'];
                        http_response_code(200);
                    } else {
                        $otp_code = rand(100000, 999999);
                        $exp_time = date('Y-m-d H:i:s', strtotime('+5 minutes'));

                        $sql = "UPDATE admin SET verify_otp = ?, exp_time = ? WHERE id = ?";
                        $stmt = mysqli_prepare($this->conn, $sql);
                        if (!$stmt) {
                            throw new Exception('Database error: Failed to prepare OTP update statement.');
                        }
                        mysqli_stmt_bind_param($stmt, "sss", $otp_code, $exp_time, $user['id']);
                        if (!mysqli_stmt_execute($stmt)) {
                            throw new Exception('Database error: Failed to update OTP.');
                        }
                        mysqli_stmt_close($stmt);

                        $message = "Dear Customer,\nYour Invoice No. $otp_code dated 00-00-0000 has been dispatched to Kolkata, weighted 01 kg.\nRegards\n\nKrishna Vanijya.";
                        $message_encoded = rawurlencode($message);
                        $url = "https://103.229.250.200/smpp/sendsms?username=kvpldlapi&password=Sms@2024&to=91$mobile_no&from=KVPLDL&text=$message_encoded";
                        $response_sms = @file_get_contents($url);
                        if ($response_sms === false) {
                            throw new Exception('Failed to send SMS OTP.');
                        }

                        if (!empty($user['email'])) {
                            $mail = new PHPMailer(true);
                            try {
                                $mail->isSMTP();
                                $mail->Host = 'smtp.gmail.com';
                                $mail->SMTPAuth = true;
                                $mail->Username = $authentication_email;
                                $mail->Password = $authentication_password;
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
                                $response = ['status' => 'success', 'status_code' => 200, 'message' => 'An OTP has been sent to your mobile number and email.'];
                                http_response_code(200);
                            } catch (Exception $e) {
                                error_log("Email sending failed: " . $e->getMessage());
                                $response = ['status' => 'otp_required', 'status_code' => 200, 'message' => 'An OTP has been sent to your mobile number.'];
                                http_response_code(200);
                            }
                        } else {
                            $response = ['status' => 'otp_required', 'status_code' => 200, 'message' => 'An OTP has been sent to your mobile number.'];
                            http_response_code(200);
                        }
                    }
                }
            } else {
                throw new Exception('Mobile number not registered.');
            }

            echo json_encode($response);
            error_log("Login response: " . json_encode($response));
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode(['status' => 'error', 'status_code' => 400, 'message' => $e->getMessage()]);
        } finally {
            ob_end_flush();
        }
        exit();
    }

    public function verify($data) {
        try {
            header('Content-Type: application/json');
            error_log("Verify action called with data: " . json_encode($data));

            $mobile_no = trim(mysqli_real_escape_string($this->conn, $data['mobile_no'] ?? ''));
            $otp = trim(mysqli_real_escape_string($this->conn, $data['otp'] ?? ''));

            $client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            if ($client_ip === '::1') $client_ip = '127.0.0.1';

            $response = [];

            if (empty($mobile_no) || empty($otp)) {
                throw new Exception('Mobile number and OTP are required.');
            }

            if (!preg_match('/^[0-9]{10}$/', $mobile_no)) {
                throw new Exception('Invalid mobile number. Must be 10 digits.');
            }

            $sql = "SELECT * FROM `admin` WHERE mobile_no = ?";
            $stmt = mysqli_prepare($this->conn, $sql);
            if (!$stmt) {
                throw new Exception('Database error: Failed to prepare statement.');
            }
            mysqli_stmt_bind_param($stmt, "s", $mobile_no);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Database error: Failed to execute statement.');
            }
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if ($user) {
                error_log("Stored OTP: {$user['verify_otp']}, Expiry: {$user['exp_time']}, Provided OTP: $otp");
                $current_time = date('Y-m-d H:i:s');
                if ($otp == $user['verify_otp']) 
                {
                    if ($current_time <= $user['exp_time']) 
                    {
                        $sql = "UPDATE admin SET ip_address = ?, verify_otp = NULL, exp_time = NULL WHERE id = ?";
                        $stmt = mysqli_prepare($this->conn, $sql);
                        if (!$stmt) {
                            throw new Exception('Database error: Failed to prepare update statement.');
                        }
                        mysqli_stmt_bind_param($stmt, "ss", $client_ip, $user['id']);
                        if (!mysqli_stmt_execute($stmt)) {
                            throw new Exception('Database error: Failed to update user data.');
                        }
                        mysqli_stmt_close($stmt);

                        $_SESSION['admin_id'] = $user['id'];
                        $_SESSION['mobile_no'] = $user['mobile_no'];
                        $_SESSION['email'] = $user['email'];
                        $response = ['status' => 'success', 'status_code' => 200, 'session_user_id' => $_SESSION['admin_id'], 'message' => 'Login successful.'];
                        http_response_code(200);
                    } 
                    else {
                        throw new Exception('Expired OTP');
                    }
                } 
                else {
                    throw new Exception('Invalid OTP');
                }
            } else {
                throw new Exception('Mobile number not registered.');
            }

            echo json_encode($response);
            error_log("Verify response: " . json_encode($response));
        } catch (Exception $e) {
            error_log("Verify error: " . $e->getMessage());
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode(['status' => 'error', 'status_code' => 400, 'message' => $e->getMessage()]);
        } finally {
            ob_end_flush();
        }
        exit();
    }

    public function logout() {
        try {
            header('Content-Type: application/json');
            error_log("Logout action called");

            if (isset($_SESSION['admin_id'])) {
                session_unset();
                session_destroy();
                $response = ['status' => 'success', 'status_code' => 200, 'message' => 'Logout successful.'];
                http_response_code(200);
            } else {
                throw new Exception('No active session to logout.');
            }

            echo json_encode($response);
            error_log("Logout response: " . json_encode($response));
        } catch (Exception $e) {
            error_log("Logout error: " . $e->getMessage());
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode(['status' => 'error', 'status_code' => 400, 'message' => $e->getMessage()]);
        } finally {
            ob_end_flush();
        }
        exit();
    }
}

try {
    $controller = new LoginController($conn);
    $method = $_SERVER['REQUEST_METHOD'];
    $action = isset($_GET['action']) ? $_GET['action'] : '';
    error_log("Action received: $action");

    switch ($action) {
        case 'login':
            $controller->login($_POST);
            break;
        case 'verify':
            $controller->verify($_POST);
            break;
        case 'logout':
            $controller->logout();
            break;
        default:
            throw new Exception('Invalid action.');
    }
} catch (Exception $e) {
    error_log("Main execution error: " . $e->getMessage());
    header('Content-Type: application/json');
    http_response_code(400);
    echo json_encode(['status' => 'error', 'status_code' => 400, 'message' => 'Invalid action.']);
    ob_end_flush();
    exit();
}
?>