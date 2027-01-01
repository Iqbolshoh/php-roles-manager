# 🛡️ PHP Roles Manager

A small **login / sign-up system with two roles** (`admin` and `user`) in plain PHP and MySQL. Each role lands on its own page, the other role is kept out, and a 30-day remember-me cookie brings you back in. No framework and no Composer: put the folder on any PHP + MySQL host and it runs. It is a starting point to copy into your own app.

![Login page](./screenshots/desktop-login.webp)

## 📑 Table of Contents

- [Features](#-features)
- [Screenshots](#-screenshots)
- [Getting Started](#-getting-started)
- [How It Works](#%EF%B8%8F-how-it-works)
- [Security](#%EF%B8%8F-security)
- [Project Structure](#-project-structure)
- [Tech Stack](#-tech-stack)
- [Contributing](#-contributing)
- [License](#-license)
- [Connect with Me](#-connect-with-me)

## ✨ Features

- 📝 **Sign up** with first name, last name, email, username and password. Email and username are checked live (`signup/check_availability.php`) while you type, and checked again on the server.
- 🔑 **Login** by username + password, with SweetAlert2 dialogs for success and errors.
- 🍪 **Remember me for 30 days**: the browser stays signed in after the PHP session ends.
- 🎭 **Two roles**: `admin` goes to `/admin/`, `user` goes to `/`. Every new account is a `user`; admins are set in the database.
- 🚪 **Role guard**: each protected page calls `requireRole()`. Guests go to the login page, and a signed-in user with the other role is sent to their own page.
- 👋 **Dashboards** greet the user by first name, show the role and have a Logout button.
- 🧱 **Tiny data layer**: a `Database` class in `config.php` wraps mysqli with `select`, `insert`, `update` and `delete`, all as prepared statements.

> ℹ️ The two dashboards are deliberately minimal placeholders (a greeting, the role and Logout). The `users` table has a `profile_picture` column that defaults to `src/images/default.png`, but there is no upload form; it is there for your own app to use.

## 📸 Screenshots

All screenshots were taken in headless Chrome from a local run of this code with the demo data from `database.sql`.

| 🔑 Login | ❌ Wrong password |
| :---: | :---: |
| ![Login](./screenshots/desktop-login.webp) | ![Wrong password](./screenshots/desktop-login-error.webp) |
| ✅ **Login successful** | 🧑‍💼 **Admin page** (`/admin/`) |
| ![Login successful](./screenshots/desktop-login-success.webp) | ![Admin page](./screenshots/desktop-admin-dashboard.webp) |
| 📝 **Sign up** | 🔎 **Live "already taken" check** |
| ![Sign up](./screenshots/desktop-signup.webp) | ![Taken email and username](./screenshots/desktop-signup-taken.webp) |
| 🎉 **Registration successful** | 👤 **New user's page** (`/`) |
| ![Registration successful](./screenshots/desktop-signup-success.webp) | ![New user page](./screenshots/desktop-new-user-dashboard.webp) |
| 👤 **Demo user's page** (`/`) | |
| ![User page](./screenshots/desktop-user-dashboard.webp) | |

### 📱 Mobile (390 px)

| Login | Wrong password | Logged in | Sign up | Taken check | Admin | User |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| <img src="./screenshots/mobile-login.webp" alt="Mobile: login" width="120"> | <img src="./screenshots/mobile-login-error.webp" alt="Mobile: wrong password" width="120"> | <img src="./screenshots/mobile-login-success.webp" alt="Mobile: login successful" width="120"> | <img src="./screenshots/mobile-signup.webp" alt="Mobile: sign up" width="120"> | <img src="./screenshots/mobile-signup-taken.webp" alt="Mobile: taken email and username" width="120"> | <img src="./screenshots/mobile-admin-dashboard.webp" alt="Mobile: admin page" width="120"> | <img src="./screenshots/mobile-user-dashboard.webp" alt="Mobile: user page" width="120"> |

## 🚀 Getting Started

### ✅ Requirements

- PHP 7.4 or newer with the `mysqli` extension
- MySQL 5.7+ or MariaDB 10.3+

The pages link to each other with relative paths, so the project works from the web root or from a sub-folder (for example `http://localhost/php-roles-manager/`).

### 1️⃣ Clone the repository

```bash
git clone https://github.com/Iqbolshoh/php-roles-manager.git
cd php-roles-manager
```

### 2️⃣ Create the database

```bash
mysql -u root -p < database.sql
```

This creates the `roles` database with the `users` and `remember_tokens` tables and two demo accounts. Running it again is safe: tables are created only if missing and the demo rows are inserted with `INSERT IGNORE`.

### 3️⃣ Configure the connection

`config.php` reads the connection from environment variables and falls back to a local XAMPP/MAMP setup:

| Variable | Default |
| --- | --- |
| `DB_SERVER` | `localhost` |
| `DB_USERNAME` | `root` |
| `DB_PASSWORD` | *(empty)* |
| `DB_NAME` | `roles` |

Set them in your web server / PHP-FPM pool, or edit the defaults in `config.php`.

### 4️⃣ Run it

```bash
php -S localhost:8000
```

Open <http://localhost:8000/login/>. Apache or nginx work the same way.

### 🔑 Demo accounts

| Role | Username | Password |
| --- | --- | --- |
| Admin | `iqbolshoh` | `IQBOLSHOH` |
| User | `user` | `IQBOLSHOH` |

⚠️ These are demo defaults from `database.sql`. Change the passwords or delete the rows before putting the app online.

## ⚙️ How It Works

1. **Sign up** (`signup/index.php`) validates every field on the server, refuses a taken email or username, stores the account with role `user` and signs it in.
2. **Login** (`login/index.php`) looks the user up by username and checks the password with `password_verify()`.
3. **Signing in** (`Database::login()`) regenerates the session id, stores the user id and role in `$_SESSION` and issues a remember-me token.
4. **Every protected page** starts with `$query->requireRole('admin', '../')` (or `'user'`). The user is read from the database again on each request, so a changed role or a deleted account takes effect immediately.
5. **Remember me**: the `remember_me` cookie holds `selector:validator`. Only the SHA-256 of the validator is stored in `remember_tokens`. When the session is gone, a matching, unexpired token signs the browser back in and is replaced by a new one (each token works once).
6. **Logout** (`logout/`, a POST form) deletes that browser's token, destroys the session and expires both cookies.

### ➕ Adding a role

1. Add it to the `role` `ENUM` in the `users` table, e.g. `ENUM('admin', 'manager', 'user')`.
2. Add it to `ROLES` in `config.php` with its home folder, e.g. `'manager' => 'manager/'`.
3. Create that folder with an `index.php` that starts like `admin/index.php`, calling `$query->requireRole('manager', '../')`.

## 🛡️ Security

- 🔒 Passwords hashed with `password_hash()` and checked with `password_verify()`. Hashes from older versions of this project (HMAC-SHA256) still work once and are rehashed on that login.
- 🍪 The remember-me cookie is a random token checked against a stored hash; a username in a cookie is never trusted.
- 🔄 Session id regenerated at login and sign-up (no session fixation). Cookies are HttpOnly and SameSite=Lax, and Secure when the site runs on HTTPS.
- 🎫 CSRF token on the login, sign-up and logout forms, compared with `hash_equals()`.
- 🧾 All queries use mysqli prepared statements.
- ✂️ Input is stored as typed and escaped with `htmlspecialchars()` (the `e()` helper) when printed.
- 🧯 Database errors are written to the PHP error log; visitors only see a generic message.

Not included (ideas for your app): login rate limiting, email verification and password reset.

## 🗂 Project Structure

```
php-roles-manager/
├── config.php                 # DB settings, ROLES, Database class, session/cookie/CSRF helpers
├── database.sql               # Schema (users, remember_tokens) + two demo accounts
├── index.php                  # User page (role: user)
├── admin/
│   └── index.php              # Admin page (role: admin)
├── login/
│   └── index.php              # Login form
├── signup/
│   ├── index.php              # Sign-up form
│   └── check_availability.php # Live email/username check (POST, JSON)
├── logout/
│   └── index.php              # POST-only logout
├── src/
│   ├── css/                   # Form styles + SweetAlert2 theme
│   ├── js/sweetalert2.js      # SweetAlert2 v11.12.4
│   └── images/default.png     # Default profile picture
├── screenshots/               # Images used in this README
├── favicon.ico
└── LICENSE
```

## 🛠 Tech Stack

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)

- 🐘 **PHP** (no framework) with **mysqli**
- 🎨 Hand-written CSS, **Font Awesome** icons from a CDN
- 💬 **SweetAlert2** (bundled in `src/js/`) for dialogs
- Nothing to build or install.

## 🤝 Contributing

Contributions are welcome! Some ideas:

- ⏳ login rate limiting;
- 📧 email verification and "forgot password";
- 🧑‍💼 an admin screen to list users and change their role;
- 🧪 an automated test suite.

1. Fork the repository.
2. Create a branch: `git checkout -b feature/my-idea`.
3. Commit your changes: `git commit -m "Add my idea"`.
4. Push the branch and open a pull request.

## 📄 License

This project is open source under the [MIT License](./LICENSE).

## 📬 Connect with Me

💬 I love meeting new people and talking about tech, business and creative ideas. You can reach me on any of these platforms:

<div align="center">

[![Website](https://img.shields.io/badge/Website-4285F4?style=for-the-badge&logo=googlechrome&logoColor=white)](https://iqbolshoh.uz)
[![Gmail](https://img.shields.io/badge/Gmail-EA4335?style=for-the-badge&logo=gmail&logoColor=white)](mailto:iilhomjonov777@gmail.com)
[![GitHub](https://img.shields.io/badge/GitHub-181717?style=for-the-badge&logo=github&logoColor=white)](https://github.com/iqbolshoh)
[![LinkedIn](https://img.shields.io/badge/LinkedIn-0A66C2?style=for-the-badge&logo=linkedin&logoColor=white)](https://linkedin.com/in/iqbolshoh)
[![Telegram](https://img.shields.io/badge/Telegram-26A5E4?style=for-the-badge&logo=telegram&logoColor=white)](https://t.me/+998997799333)
[![WhatsApp](https://img.shields.io/badge/WhatsApp-25D366?style=for-the-badge&logo=whatsapp&logoColor=white)](https://wa.me/998997799333)
[![Instagram](https://img.shields.io/badge/Instagram-E4405F?style=for-the-badge&logo=instagram&logoColor=white)](https://instagram.com/iqbolshoh.dev)
[![X](https://img.shields.io/badge/X-000000?style=for-the-badge&logo=x&logoColor=white)](https://x.com/iqbolshoh_dev)
[![YouTube](https://img.shields.io/badge/YouTube-FF0000?style=for-the-badge&logo=youtube&logoColor=white)](https://www.youtube.com/@iqbolshoh_dev)

</div>
