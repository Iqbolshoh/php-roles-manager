<?php
include '../config.php';
$query = new Database();

$query->redirectIfLoggedIn('../');

$flash = null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = strtolower($query->validate($_POST['username'] ?? ''));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!csrf_valid()) {
        http_response_code(419);
        $flash = ['icon' => 'error', 'title' => 'Session expired', 'text' => 'Please try again.'];
    } else {
        $rows = $username !== '' ? $query->select('users', 'id, username, password, role', 'username = ?', [$username], 's') : [];
        $user = $rows[0] ?? null;

        if ($user && $query->verifyPassword($user, $password)) {
            $query->login($user);
            $flash = [
                'icon' => 'success',
                'title' => 'Login successful',
                'redirect' => '../' . home_path($user['role']),
            ];
        } else {
            http_response_code(401);
            $flash = ['icon' => 'error', 'title' => 'Incorrect information', 'text' => 'Login or password is incorrect'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../favicon.ico">
    <title>Login · PHP Roles Manager</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../src/css/login_signup.css">
    <link rel="stylesheet" href="../src/css/sweetalert2.css">
</head>

<body>

    <div class="form-container">

        <h1>Login</h1>

        <form method="post" action="">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required maxlength="30" autocomplete="username"
                    value="<?= e($username) ?>">
                <small id="username-error" style="color: red;"></small>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-container">
                    <input type="password" id="password" name="password" required maxlength="255"
                        autocomplete="current-password">
                    <button type="button" id="toggle-password" class="password-toggle" aria-label="Show password"><i
                            class="fas fa-eye"></i></button>
                </div>
            </div>
            <div class="form-group">
                <button type="submit" name="submit" id="submit">Login</button>
            </div>
        </form>

        <div class="text-center">
            <p>Don't have an account? <a href="../signup/">Sign Up</a></p>
        </div>

    </div>

    <script src="../src/js/sweetalert2.js"></script>
    <script>
        const usernameField = document.getElementById('username');
        const usernameError = document.getElementById('username-error');
        const submitButton = document.getElementById('submit');

        function validateForm() {
            const username = usernameField.value;
            const usernamePattern = /^[a-zA-Z0-9_]+$/;
            if (username !== '' && !usernamePattern.test(username)) {
                usernameError.textContent = "Username can only contain letters, numbers, and underscores!";
                submitButton.disabled = true;
            } else {
                usernameError.textContent = "";
                submitButton.disabled = false;
            }
        }

        usernameField.addEventListener('input', validateForm);
        usernameField.addEventListener('change', validateForm);
        validateForm();

        document.getElementById('toggle-password').addEventListener('click', function () {
            const passwordField = document.getElementById('password');
            const toggleIcon = this.querySelector('i');

            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        });
    </script>
    <?php if ($flash): ?>
        <script>
            (function (flash) {
                Swal.fire({
                    position: 'top-end',
                    heightAuto: false,
                    icon: flash.icon,
                    title: flash.title,
                    text: flash.text || '',
                    showConfirmButton: !flash.redirect,
                    timer: flash.redirect ? 1500 : undefined
                }).then(() => {
                    if (flash.redirect) window.location.href = flash.redirect;
                });
            })(<?= json_encode($flash, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
        </script>
    <?php endif; ?>

</body>

</html>
