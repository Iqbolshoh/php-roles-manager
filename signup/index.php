<?php
include '../config.php';
$query = new Database();

$query->redirectIfLoggedIn('../');

$flash = null;
$errors = [];
$old = ['first_name' => '', 'last_name' => '', 'email' => '', 'username' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'first_name' => $query->validate($_POST['first_name'] ?? ''),
        'last_name' => $query->validate($_POST['last_name'] ?? ''),
        'email' => strtolower($query->validate($_POST['email'] ?? '')),
        'username' => strtolower($query->validate($_POST['username'] ?? '')),
    ];
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    }
    if ($old['first_name'] === '' || mb_strlen($old['first_name']) > 30) {
        $errors[] = 'First name is required (up to 30 characters).';
    }
    if ($old['last_name'] === '' || mb_strlen($old['last_name']) > 30) {
        $errors[] = 'Last name is required (up to 30 characters).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 100) {
        $errors[] = 'Email format is incorrect!';
    }
    if (!preg_match('/^[a-z0-9_]{1,30}$/', $old['username'])) {
        $errors[] = 'Username can only contain letters, numbers, and underscores!';
    }
    if (strlen($password) < 8 || strlen($password) > 255) {
        $errors[] = 'Password must be 8 to 255 characters long.';
    }

    if (!$errors) {
        if ($query->select('users', 'id', 'email = ?', [$old['email']], 's')) {
            $errors[] = 'This email exists!';
        }
        if ($query->select('users', 'id', 'username = ?', [$old['username']], 's')) {
            $errors[] = 'This username exists!';
        }
    }

    if (!$errors) {
        $data = [
            'first_name' => $old['first_name'],
            'last_name' => $old['last_name'],
            'email' => $old['email'],
            'username' => $old['username'],
            'password' => $query->hashPassword($password),
            'role' => 'user', // everyone who signs up is a regular user
        ];

        $userId = $query->insert('users', $data);

        if ($userId) {
            $query->login(['id' => $userId, 'username' => $data['username'], 'role' => $data['role']]);
            // Clear the form: re-checking the just-registered values would show "exists".
            $old = array_fill_keys(array_keys($old), '');
            $flash = [
                'icon' => 'success',
                'title' => 'Registration successful',
                'redirect' => '../' . home_path($data['role']),
            ];
        } else {
            $errors[] = 'Registration failed. Please try again later.';
        }
    }

    if ($errors) {
        http_response_code(422);
        $flash = ['icon' => 'error', 'title' => 'Oops...', 'html' => implode('<br>', array_map('e', $errors))];
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../favicon.ico">
    <title>Sign Up · PHP Roles Manager</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../src/css/login_signup.css">
    <link rel="stylesheet" href="../src/css/sweetalert2.css">
</head>

<body>
    <div class="form-container">
        <h1>Sign Up</h1>
        <form id="signupForm" method="post" action="">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="first_name">First Name</label>
                <input type="text" id="first_name" name="first_name" required maxlength="30"
                    autocomplete="given-name" value="<?= e($old['first_name']) ?>">
            </div>
            <div class="form-group">
                <label for="last_name">Last Name</label>
                <input type="text" id="last_name" name="last_name" required maxlength="30"
                    autocomplete="family-name" value="<?= e($old['last_name']) ?>">
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required maxlength="100" autocomplete="email"
                    value="<?= e($old['email']) ?>">
                <p id="email-message"></p>
            </div>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required maxlength="30"
                    autocomplete="username" value="<?= e($old['username']) ?>">
                <p id="username-message"></p>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-container">
                    <input type="password" id="password" name="password" required minlength="8" maxlength="255"
                        autocomplete="new-password">
                    <button type="button" id="toggle-password" class="password-toggle" aria-label="Show password"><i
                            class="fas fa-eye"></i></button>
                </div>
            </div>
            <div class="form-group">
                <button type="submit" id="submit">Sign Up</button>
            </div>
        </form>
        <div class="text-center">
            <p>Already have an account? <a href="../login/">Login</a></p>
        </div>
    </div>


    <script src="../src/js/sweetalert2.js"></script>

    <script>
        let isEmailAvailable = false;
        let isUsernameAvailable = false;

        function validateUsernameFormat(username) {
            const usernamePattern = /^[a-zA-Z0-9_]+$/;
            return usernamePattern.test(username);
        }

        // Live availability check; a counter drops answers that arrive after a newer request.
        const availabilityRequests = { email: 0, username: 0 };

        function checkAvailability(field, value, onResult) {
            const request = ++availabilityRequests[field];
            fetch('check_availability.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `${field}=${encodeURIComponent(value)}`
            })
                .then(response => response.json())
                .then(data => {
                    if (request === availabilityRequests[field]) {
                        onResult(Boolean(data.exists));
                    }
                });
        }

        function checkEmail() {
            const email = document.getElementById('email').value;
            const messageElement = document.getElementById('email-message');
            if (email.length === 0) {
                messageElement.textContent = '';
                isEmailAvailable = false;
                return;
            }
            checkAvailability('email', email, exists => {
                messageElement.textContent = exists ? 'This email exists!' : '';
                isEmailAvailable = !exists;
            });
        }

        function checkUsername() {
            const username = document.getElementById('username').value;
            const messageElement = document.getElementById('username-message');

            if (username.length === 0) {
                messageElement.textContent = '';
                isUsernameAvailable = false;
                return;
            }

            if (!validateUsernameFormat(username)) {
                availabilityRequests.username++;
                messageElement.textContent = 'Username can only contain letters, numbers, and underscores!';
                isUsernameAvailable = false;
                return;
            }

            checkAvailability('username', username, exists => {
                messageElement.textContent = exists ? 'This username exists!' : '';
                isUsernameAvailable = !exists;
            });
        }

        document.getElementById('email').addEventListener('input', checkEmail);
        document.getElementById('username').addEventListener('input', checkUsername);

        // Values kept after a failed submit are checked right away.
        checkEmail();
        checkUsername();

        function validateEmailFormat(email) {
            const emailPattern = /^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,6}$/;
            return emailPattern.test(email);
        }

        document.getElementById('signupForm').addEventListener('submit', function (event) {
            let email = document.getElementById('email').value;
            const emailMessageElement = document.getElementById('email-message');
            let username = document.getElementById('username').value;
            const usernameMessageElement = document.getElementById('username-message');

            if (!validateEmailFormat(email)) {
                emailMessageElement.textContent = 'Email format is incorrect!';
                event.preventDefault();
                return;
            }

            if (!validateUsernameFormat(username)) {
                usernameMessageElement.textContent = 'Username can only contain letters, numbers, and underscores!';
                event.preventDefault();
                return;
            }

            if (isEmailAvailable === false) {
                emailMessageElement.textContent = 'This email exists!';
                event.preventDefault();
            }

            if (isUsernameAvailable === false) {
                usernameMessageElement.textContent = 'This username exists!';
                event.preventDefault();
            }
        });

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
                    position: flash.redirect ? 'top-end' : 'center',
                    heightAuto: false,
                    icon: flash.icon,
                    title: flash.title,
                    html: flash.html || '',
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