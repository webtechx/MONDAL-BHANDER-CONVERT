<!DOCTYPE html>
<html lang="en">
<head>
    <title>Register</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!--===============================================================================================-->
    <link rel="icon" type="image/png" href="../assets/img/favicon.png"/>
    <!--===============================================================================================-->
    <link rel="stylesheet" type="text/css" href="admin-source/vendor/bootstrap/css/bootstrap.min.css">
    <!--===============================================================================================-->
    <link rel="stylesheet" type="text/css" href="admin-source/fonts/font-awesome-4.7.0/css/font-awesome.min.css">
    <!--===============================================================================================-->
    <link rel="stylesheet" type="text/css" href="admin-source/vendor/animate/animate.css">
    <!--===============================================================================================-->
    <link rel="stylesheet" type="text/css" href="admin-source/vendor/css-hamburgers/hamburgers.min.css">
    <!--===============================================================================================-->
    <link rel="stylesheet" type="text/css" href="admin-source/vendor/select2/select2.min.css">
    <!--===============================================================================================-->
    <link rel="stylesheet" type="text/css" href="admin-source/css/util.css">
    <link rel="stylesheet" type="text/css" href="admin-source/css/main.css">
    <!--===============================================================================================-->
</head>
<body>
    <div class="limiter">
        <div class="container-login100">
            <div class="wrap-login100">
                <div class="login100-pic">
                    <img src="admin-source/images/logo.png" width="100%" alt="IMG">
                </div>

                <form id="registerForm" class="login100-form validate-form">
                    <span class="login100-form-title">
                        Register
                    </span>

                    <div class="wrap-input100 validate-input" data-validate="Valid user ID is required">
                        <input class="input100" type="text" name="userid" id="userid" placeholder="User ID">
                        <span class="focus-input100"></span>
                        <span class="symbol-input100">
                            <i class="fa fa-user" aria-hidden="true"></i>
                        </span>
                    </div>

                    <div class="wrap-input100 validate-input" data-validate="Valid email is required: ex@abc.xyz">
                        <input class="input100" type="email" name="email" id="email" placeholder="Email">
                        <span class="focus-input100"></span>
                        <span class="symbol-input100">
                            <i class="fa fa-envelope" aria-hidden="true"></i>
                        </span>
                    </div>

                    <div class="wrap-input100 validate-input" data-validate="Valid mobile number is required">
                        <input class="input100" type="text" name="mobile_no" id="mobile_no" placeholder="Mobile Number">
                        <span class="focus-input100"></span>
                        <span class="symbol-input100">
                            <i class="fa fa-phone" aria-hidden="true"></i>
                        </span>
                    </div>

                    <div class="wrap-input100 validate-input" data-validate="Password is required">
                        <input class="input100" type="password" name="password" id="password" placeholder="Password">
                        <span class="focus-input100"></span>
                        <span class="symbol-input100">
                            <i class="fa fa-lock" aria-hidden="true"></i>
                        </span>
                    </div>

                    <div class="wrap-input100 validate-input" data-validate="Please confirm your password">
                        <input class="input100" type="password" name="confirm_password" id="confirm_password" placeholder="Confirm Password">
                        <span class="focus-input100"></span>
                        <span class="symbol-input100">
                            <i class="fa fa-lock" aria-hidden="true"></i>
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
                    <div id="success-message" class="text-center text-success p-t-12" style="display: none;"></div>

                    <div class="container-login100-form-btn">
                        <button type="submit" class="login100-form-btn" id="register-btn">
                            Register
                        </button>
                    </div>

                    <div class="text-center p-t-136">
                        <a class="txt2" href="index.php">
                            Already have an account? Login
                            <i class="fa fa-long-arrow-right m-l-5" aria-hidden="true"></i>
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!--===============================================================================================-->
    <script src="admin-source/vendor/jquery/jquery-3.2.1.min.js"></script>
    <!--===============================================================================================-->
    <script src="admin-source/vendor/bootstrap/js/popper.js"></script>
    <script src="admin-source/vendor/bootstrap/js/bootstrap.min.js"></script>
    <!--===============================================================================================-->
    <script src="admin-source/vendor/select2/select2.min.js"></script>
    <!--===============================================================================================-->
    <script src="admin-source/vendor/tilt/tilt.jquery.min.js"></script>
    <script>
        $('.js-tilt').tilt({
            scale: 1.1
        });
    </script>
    <!--===============================================================================================-->
    <script src="admin-source/js/main.js"></script>
    <!-- AJAX Register Script -->
    <script>
        $(document).ready(function() {
            $('#registerForm').on('submit', function(e) {
                e.preventDefault(); // Prevent default form submission

                // Clear previous messages
                $('#error-message').hide().text('');
                $('#success-message').hide().text('');

                // Get form data
                var formData = {
                    userid: $('#userid').val(),
                    email: $('#email').val(),
                    mobile_no: $('#mobile_no').val(),
                    password: $('#password').val(),
                    confirm_password: $('#confirm_password').val(),
                    otp: $('#otp').val() || '' // Ensure OTP is sent even if empty
                };

                // Log form data for debugging
                console.log('Form Data:', formData);

                // Disable button to prevent multiple submissions
                $('#register-btn').prop('disabled', true).text('Processing...');

                // Send AJAX request
                $.ajax({
                    type: 'POST',
                    url: 'register_validation.php',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        console.log('Server Response:', response);
                        if (response.status === 'success') {
                            $('#success-message').text(response.message).show();
                            $('#registerForm')[0].reset();
                            $('#otp-section').hide();
                            setTimeout(function() {
                                window.location.href = 'index.php';
                            }, 2000);
                        } else if (response.status === 'otp_required') {
                            $('#otp-section').show();
                            $('#register-btn').text('Verify OTP');
                            $('#error-message').text(response.message).show();
                        } else {
                            $('#error-message').text(response.message).show();
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', status, error);
                        $('#error-message').text('An error occurred. Please try again.').show();
                    },
                    complete: function() {
                        // Re-enable button
                        $('#register-btn').prop('disabled', false);
                    }
                });
            });
        });
    </script>
</body>
</html>