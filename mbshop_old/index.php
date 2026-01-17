<?php
session_start();
include_once("./db/conn.php");

// Handle "Remember Me" token check
if (isset($_COOKIE['remember_token'])) {
    $token = $_COOKIE['remember_token'];
    error_log("Checking remember_token: $token");
    $stmt = $conn->prepare("SELECT id, user_name, mobile_no, email, token_exp_time FROM admin WHERE remember_token = ?");
    if ($stmt === false) {
        error_log("Token check query preparation failed: " . $conn->error);
    } else {
        $stmt->bind_param("s", $token);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            error_log("Token check rows: " . $result->num_rows);
            if ($result->num_rows > 0) {
                $fetch = $result->fetch_assoc();
                $current_time = date('Y-m-d H:i:s');
                if ($fetch['token_exp_time'] >= $current_time) {
                    // Valid token, set session and redirect
                    $_SESSION['admin_id'] = $fetch['id'];
                    $_SESSION['mobile_no'] = $fetch['mobile_no'];
                    $_SESSION['email'] = $fetch['email'];
                    $stmt->close();
                    header("Location: dashboard.php");
                    exit();
                } else {
                    error_log("Token expired for user ID: {$fetch['id']}");
                }
            } else {
                error_log("No user found for token: $token");
            }
        } else {
            error_log("Token check query execution failed: " . $stmt->error);
        }
        $stmt->close();
    }
}

// If already logged in, redirect to dashboard
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Login</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="dashboard-source/assets/img/favicon.png"/>
    <link rel="stylesheet" type="text/css" href="admin-source/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="admin-source/fonts/font-awesome-4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" type="text/css" href="admin-source/vendor/animate/animate.css">
    <link rel="stylesheet" type="text/css" href="admin-source/vendor/css-hamburgers/hamburgers.min.css">
    <link rel="stylesheet" type="text/css" href="admin-source/vendor/select2/select2.min.css">
    <link rel="stylesheet" type="text/css" href="admin-source/css/util.css">
    <link rel="stylesheet" type="text/css" href="admin-source/css/main.css">
</head>
<body>
    <div class="limiter">
        <div class="container-login100">
            <div class="wrap-login100">
                <div class="login100-pic">
                    <img src="admin-source/images/logo.png" width="100%" alt="IMG">
                </div>
                <form id="loginForm" class="login100-form validate-form">
                    <span class="login100-form-title">
                        Log In
                    </span>
                    <div class="wrap-input100 validate-input" data-validate="Valid Mobile No. is required!">
                        <input class="input100" type="text" name="mobile_no" id="mobile_no" placeholder="Mobile No.">
                        <span class="focus-input100"></span>
                        <span class="symbol-input100">
                            <i class="fa fa-mobile" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div id="otp-section" class="wrap-input100 validate-input" style="display: none;" data-validate="OTP is required">
                        <input class="input100" type="text" name="otp" id="otp" placeholder="Enter OTP">
                        <span class="focus-input100"></span>
                        <span class="symbol-input100">
                            <i class="fa fa-key" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div id="error-message" class="text-center text-danger p-t-12" style="display: none;"></div>
                    <div class="container-login100-form-btn">
                        <button type="submit" class="login100-form-btn" id="login-btn">
                            Submit
                        </button>
                    </div>
                    <div class="text-center p-t-136">
                        <!-- Optional register link -->
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script src="admin-source/vendor/jquery/jquery-3.2.1.min.js"></script>
    <script src="admin-source/vendor/bootstrap/js/popper.js"></script>
    <script src="admin-source/vendor/bootstrap/js/bootstrap.min.js"></script>
    <script src="admin-source/vendor/select2/select2.min.js"></script>
    <script src="admin-source/vendor/tilt/tilt.jquery.min.js"></script>
    <script>
        $('.js-tilt').tilt({
            scale: 1.1
        });
    </script>
    <script src="admin-source/js/main.js"></script>
    <script>
        $(document).ready(function() {
            // Restrict mobile_no input to numbers only
            $('#mobile_no').on('input', function() {
                this.value = this.value.replace(/[^0-9]/g, '');
                if (this.value.length > 10) {
                    this.value = this.value.slice(0, 10);
                }
            });
            $('#loginForm').on('submit', function(e) {
                e.preventDefault();
                $('#error-message').hide().text('');
                var formData = {
                    mobile_no: $('#mobile_no').val(),
                    otp: $('#otp').val()
                };
                $('#login-btn').prop('disabled', true).text('Processing...');
                $.ajax({
                    type: 'POST',
                    url: 'login_validation.php',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            window.location.href = 'dashboard.php';
                        } else if (response.status === 'otp_required') {
                            $('#otp-section').show();
                            $('#login-btn').text('Verify OTP');
                            $('#error-message').text(response.message).show();
                        } else {
                            $('#error-message').text(response.message).show();
                        }
                    },
                    error: function(xhr, status, error) {
                        var errorMsg = xhr.responseJSON?.message || 'An error occurred. Please try again.';
                        $('#error-message').text('Error: ' + errorMsg).show();
                        console.error('AJAX error:', {
                            status: status,
                            error: error,
                            responseText: xhr.responseText,
                            statusCode: xhr.status
                        });
                    },
                    complete: function() {
                        $('#login-btn').prop('disabled', false).text($('#otp-section').is(':visible') ? 'Verify OTP' : 'Submit');
                    }
                });
            });
        });
    </script>
</body>
</html>