<?php
session_start();

$success_message = $_SESSION['success_message'] ?? '';
$errors = [
    'login' => $_SESSION['login_error'] ?? '',
    'register' => $_SESSION['register_error'] ?? ''
];
$activeForm = $_SESSION['active_form'] ?? 'login';

unset($_SESSION['success_message'], $_SESSION['login_error'], $_SESSION['register_error'], $_SESSION['active_form']);

function showMessage($message, $type = 'success')
{
    return !empty($message) ? "<p class='{$type}-message'>$message</p>" : "";
}
function showError($error)
{
    return !empty($error) ? "<p class='error-message'>$error</p>" : "";
}

function isActiveForm($formName, $activeForm)
{
    return $formName === $activeForm ? 'active' : '';
}

require_once '../includes/config.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login/Registration</title>
    <link rel="stylesheet" href="<?php echo $css_path; ?>?v=<?php echo time(); ?>">
</head>

<body>

    <main class="loginRegistration">

        <div class="loginContainer">
            <div class="form-box <?= isActiveForm('login', $activeForm); ?>" id="login-form">
                <form action="login_register.php" method="post">
                    <h2>Login</h2>
                    <?= showMessage($success_message); ?>
                    <?= showError($errors['login']); ?>
                    <input type="email" name="email" placeholder="Email" required>
                    <input type="password" name="password" placeholder="Password" required>
                    <button type="submit" name="login">Login</button>
                    <p>Don't have an account? <a href="#" onclick="showForm('registration-form')">Register</a></p>
                    <p><a href="forgot_password.php" style="color: #0074D9; text-decoration: none;">Forgot your
                            password?</a></p>
                </form>
            </div>
            <div class="form-box <?= isActiveForm('register', $activeForm); ?>" id="registration-form">
                <form action="login_register.php" method="post">
                    <h2>Register</h2>
                    <?= showError($errors['register']); ?>
                    <input type="text" name="username" placeholder="Name" required>
                    <input type="email" name="email" placeholder="Email" required>
                    <input type="password" name="password" placeholder="Password" required>
                    <select name="role" required>
                        <option value="">Select Role</option>
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                    <button type="submit" name="register">Register</button>
                    <p>Already have an account? <a href="#" onclick="showForm('login-form')">Login</a></p>
                </form>
            </div>
        </div>

    </main>

    <script src="<?php echo $js_path; ?>log_reg.js"></script>

</body>

</html>