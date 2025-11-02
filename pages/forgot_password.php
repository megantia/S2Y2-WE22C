<?php
session_start();
include_once '../includes/db.php';

$success_message = '';
$error_message = '';
$reset_token = '';

$conn->query("UPDATE users SET reset_token = NULL, reset_token_expiry = NULL WHERE reset_token_expiry < NOW()");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $email = trim($_POST['email']);

    // Check if email exists
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Generate reset token
        $reset_token = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

        $update_stmt = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = DATE_ADD(NOW(), INTERVAL 24 HOUR) WHERE email = ?");
        $update_stmt->bind_param("ss", $reset_token, $email);

        if ($update_stmt->execute()) {
            $success_message = "Password reset token generated successfully! (Valid for 24 hours)";
        } else {
            $error_message = "Error generating reset token. Please try again.";
        }
        $update_stmt->close();
    } else {
        $error_message = "No account found with that email address.";
    }
    $stmt->close();
}

require_once '../includes/config.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="<?php echo $css_path; ?>?v=<?php echo time(); ?>">
</head>

<body>
    <div class="loginRegistration">
        <div class="loginContainer">
            <div class="form-box active">
                <form method="POST">
                    <h2>Forgot Password</h2>

                    <?php if ($success_message): ?>
                        <div class="success-message"><?php echo $success_message; ?></div>

                        <div class="demo-instructions">
                            <h4>Demo Instructions:</h4>
                            <p>Your reset token is:</p>
                            <div class="token-display">
                                <code id="resetToken"><?php echo htmlspecialchars($reset_token); ?></code>
                                <button type="button" class="copy-btn" onclick="copyToken()">Copy</button>
                            </div>
                            <p>
                                <a href="reset_password.php?token=<?php echo urlencode($reset_token); ?>"
                                    style="display: inline-block; background: #0074D9; color: white; padding: 10px 15px; border-radius: 5px; text-decoration: none;">
                                    Go to Reset Password Page (Auto-fill Token)
                                </a>
                            </p>
                            <p><small>Or manually go to Reset Password page and enter the token.</small></p>
                        </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                        <div class="error-message"><?php echo $error_message; ?></div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="email">Enter your email address:</label>
                        <input type="email" name="email" id="email" placeholder="Your email address" required>
                    </div>

                    <button type="submit" name="reset_password">Generate Reset Token</button>

                    <div style="text-align: center; margin-top: 20px;">
                        <a href="login.php">Back to Login</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="<?php echo $js_path; ?>forgotPassword.js"></script>
</body>

</html>