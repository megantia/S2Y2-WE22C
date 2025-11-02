<?php
session_start();
include_once '../includes/db.php';

$error_message = '';
$success_message = '';
$valid_token = false;
$token_input = '';

// Handle token from URL or form
if (isset($_GET['token'])) {
    $token_input = trim($_GET['token']);
    // Store the token from URL in session for the form
    $_SESSION['url_token'] = $token_input;
} elseif (isset($_POST['token'])) {
    $token_input = trim($_POST['token']);
} elseif (isset($_SESSION['url_token'])) {
    // Use the token from session if available
    $token_input = $_SESSION['url_token'];
}

// If we have a token, validate it
if (!empty($token_input)) {
    // Clean the token - remove any spaces or special characters
    $token_input = preg_replace('/[^A-Za-z0-9]/', '', $token_input);

    $stmt = $conn->prepare("SELECT user_id, reset_token, reset_token_expiry FROM users WHERE reset_token = ? AND reset_token_expiry > NOW()");
    $stmt->bind_param("s", $token_input);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $valid_token = true;
        $user_id = $user['user_id'];
        $_SESSION['reset_user_id'] = $user_id;
        $_SESSION['reset_token'] = $token_input;
        unset($_SESSION['url_token']);
    } else {
        $error_message = "Invalid or expired reset token. Please check that you entered the token correctly.";
        $error_message .= "<br><small>Token attempted: '" . htmlspecialchars($token_input) . "'</small>";

        $debug_stmt = $conn->prepare("SELECT reset_token, reset_token_expiry FROM users WHERE reset_token IS NOT NULL");
        $debug_stmt->execute();
        $debug_result = $debug_stmt->get_result();
        if ($debug_result->num_rows > 0) {
            $error_message .= "<br><small>Tokens in DB: ";
            while ($row = $debug_result->fetch_assoc()) {
                $error_message .= "['{$row['reset_token']}' until {$row['reset_token_expiry']}] ";
            }
            $error_message .= "</small>";
        }
        $debug_stmt->close();
    }
    $stmt->close();
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Make sure to still have the user ID in session
    if (!isset($_SESSION['reset_user_id'])) {
        $error_message = "Session expired. Please start the reset process again.";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } elseif (strlen($new_password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $user_id = $_SESSION['reset_user_id'];

        $update_stmt = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE user_id = ?");
        $update_stmt->bind_param("si", $hashed_password, $user_id);

        if ($update_stmt->execute()) {
            $success_message = "Password reset successfully! You can now login with your new password.";
            $valid_token = false;
            unset($_SESSION['reset_user_id'], $_SESSION['reset_token']);
        } else {
            $error_message = "Error resetting password. Please try again.";
        }
        $update_stmt->close();
    }
}

require_once '../includes/config.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <link rel="stylesheet" href="<?php echo $css_path; ?>?v=<?php echo time(); ?>">
</head>

<body>
    <div class="loginRegistration">
        <div class="loginContainer">
            <div class="form-box active">
                <form method="POST" id="resetForm">
                    <h2>Reset Password</h2>

                    <?php if ($error_message): ?>
                        <div class="error-message"><?php echo $error_message; ?></div>
                    <?php endif; ?>

                    <?php if ($success_message): ?>
                        <div class="success-message"><?php echo $success_message; ?></div>
                        <div style="text-align: center; margin-top: 20px;">
                            <a href="login.php">Go to Login</a>
                        </div>
                    <?php elseif (!$valid_token): ?>
                        <div class="token-form">
                            <h3>Enter Reset Token</h3>

                            <?php if (isset($_GET['token'])): ?>
                                <div class="current-token">
                                    <strong>Token from URL detected!</strong><br>
                                    Token: <?php echo htmlspecialchars($_GET['token']); ?>
                                </div>
                                <button type="button" class="auto-submit" onclick="autoVerifyToken()">
                                    Click here to automatically verify this token
                                </button>
                            <?php endif; ?>

                            <div class="demo-hint">
                                <strong>Demo Tip:</strong> Get your token from the Forgot Password page
                            </div>

                            <div class="form-group">
                                <label for="token">Reset Token:</label>
                                <input type="text" name="token" id="token"
                                    value="<?php echo htmlspecialchars($token_input); ?>"
                                    placeholder="Enter your reset token" required>
                            </div>

                            <button type="submit" name="check_token">Verify Token</button>
                        </div>

                        <div style="text-align: center; margin-top: 20px;">
                            <a href="forgot_password.php">Get a New Token</a> |
                            <a href="login.php">Back to Login</a>
                        </div>

                    <?php elseif ($valid_token): ?>
                        <div class="demo-hint">
                            <strong>Token Verified!</strong> You can now set your new password.
                        </div>

                        <form method="POST" id="passwordResetForm">
                            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token_input); ?>">

                            <div class="form-group">
                                <label for="new_password">New Password:</label>
                                <input type="password" name="new_password" id="new_password"
                                    placeholder="Enter new password" minlength="6" required>
                            </div>

                            <div class="form-group">
                                <label for="confirm_password">Confirm Password:</label>
                                <input type="password" name="confirm_password" id="confirm_password"
                                    placeholder="Confirm new password" minlength="6" required>
                            </div>

                            <button type="submit" name="reset_password" class="btn-reset">Reset Password</button>
                        </form>

                        <div style="text-align: center; margin-top: 20px;">
                            <a href="reset_password.php">Use Different Token</a>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    

    <script src="<?php echo $js_path; ?>verifyToken.js"></script>
</body>

</html>