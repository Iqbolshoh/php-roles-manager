<?php
// Database connection: environment variables first, local XAMPP/MAMP defaults second.
define("DB_SERVER", getenv('DB_SERVER') ?: 'localhost');
define("DB_USERNAME", getenv('DB_USERNAME') ?: 'root');
define("DB_PASSWORD", getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '');
define("DB_NAME", getenv('DB_NAME') ?: 'roles');

// Every role and the page it lands on, relative to the project root.
const ROLES = [
    'admin' => 'admin/',
    'user' => '',
];

// How long the remember-me cookie keeps a browser signed in.
const REMEMBER_SECONDS = 86400 * 30;

// Key of the old HMAC password hashes; only used to upgrade them to password_hash() at login.
const LEGACY_HASH_KEY = 'iqbolshoh';

class Database
{
    private $conn;

    public function __construct()
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            $this->conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
            $this->conn->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $e) {
            error_log('Database connection error: ' . $e->getMessage());
            http_response_code(500);
            exit('The service is temporarily unavailable. Please try again later.');
        }
    }

    public function __destruct()
    {
        if ($this->conn) {
            $this->conn->close();
        }
    }

    /** Runs a prepared statement; returns the statement, or false after logging the error. */
    public function executeQuery($sql, $params = [], $types = "")
    {
        try {
            $statement = $this->conn->prepare($sql);

            if ($params) {
                $statement->bind_param($types, ...$params);
            }

            $statement->execute();

            return $statement;
        } catch (mysqli_sql_exception $e) {
            error_log('SQL error: ' . $e->getMessage());
            return false;
        }
    }

    /** Trims user input. Values are stored raw and escaped with e() when printed. */
    public function validate($value)
    {
        return is_string($value) ? trim($value) : '';
    }

    public function select($table, $columns = "*", $condition = "", $params = [], $types = "")
    {
        $sql = "SELECT $columns FROM $table" . ($condition ? " WHERE $condition" : "");
        $result = $this->executeQuery($sql, $params, $types);

        if ($result === false) {
            return false;
        }

        return $result->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function insert($table, $data)
    {
        $keys = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $sql = "INSERT INTO $table ($keys) VALUES ($placeholders)";
        $types = str_repeat('s', count($data));

        $result = $this->executeQuery($sql, array_values($data), $types);
        if ($result === false) {
            return false;
        }

        return $this->conn->insert_id;
    }

    public function update($table, $data, $condition = "", $params = [], $types = "")
    {
        $set = implode(", ", array_map(function ($k) {
            return "$k = ?";
        }, array_keys($data)));
        $sql = "UPDATE $table SET $set" . ($condition ? " WHERE $condition" : "");
        $types = str_repeat('s', count($data)) . $types;

        $result = $this->executeQuery($sql, array_merge(array_values($data), $params), $types);
        if ($result === false) {
            return false;
        }

        return $this->conn->affected_rows;
    }

    public function delete($table, $condition = "", $params = [], $types = "")
    {
        $sql = "DELETE FROM $table" . ($condition ? " WHERE $condition" : "");

        $result = $this->executeQuery($sql, $params, $types);
        if ($result === false) {
            return false;
        }

        return $this->conn->affected_rows;
    }

    public function hashPassword($password)
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    /** Checks a password; an old HMAC hash is accepted once and replaced by a password_hash() one. */
    public function verifyPassword(array $user, $password)
    {
        if (password_verify($password, $user['password'])) {
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $this->update('users', ['password' => $this->hashPassword($password)], 'id = ?', [$user['id']], 'i');
            }
            return true;
        }

        $legacy = hash_hmac('sha256', $password, LEGACY_HASH_KEY);
        if (strlen($user['password']) === 64 && hash_equals($user['password'], $legacy)) {
            $this->update('users', ['password' => $this->hashPassword($password)], 'id = ?', [$user['id']], 'i');
            return true;
        }

        return false;
    }

    /** Starts the PHP session with safe cookie settings. */
    public static function startSession()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    /** Signs the user in: new session id, session data and a remember-me token. */
    public function login(array $user)
    {
        session_regenerate_id(true);

        $_SESSION['loggedin'] = true;
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        $this->issueRememberToken((int) $user['id']);
    }

    /** The signed-in user, re-read from the database on every request, or null. */
    public function currentUser()
    {
        if (empty($_SESSION['loggedin']) || empty($_SESSION['user_id'])) {
            return $this->restoreFromRememberCookie();
        }

        $rows = $this->select('users', 'id, first_name, last_name, username, role', 'id = ?', [$_SESSION['user_id']], 'i');
        if (empty($rows)) {
            $this->logout();
            return null;
        }

        $_SESSION['role'] = $rows[0]['role'];

        return $rows[0];
    }

    /** Sends visitors without the given role away: guests to login/, other roles to their own home. */
    public function requireRole($role, $root)
    {
        $user = $this->currentUser();

        if (!$user) {
            redirect($root . 'login/');
        }

        if ($user['role'] !== $role) {
            redirect($root . home_path($user['role']));
        }

        return $user;
    }

    /** Sends a signed-in visitor to their home page (used by login/ and signup/). */
    public function redirectIfLoggedIn($root)
    {
        $user = $this->currentUser();

        if ($user) {
            redirect($root . home_path($user['role']));
        }
    }

    public function logout()
    {
        $cookie = $this->parseRememberCookie();
        if ($cookie) {
            $this->delete('remember_tokens', 'selector = ?', [$cookie[0]], 's');
        }
        set_app_cookie('remember_me', '', time() - 3600);

        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        set_app_cookie(session_name(), '', time() - 3600);
    }

    private function issueRememberToken($userId)
    {
        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));

        $this->delete('remember_tokens', 'expires_at < NOW()');
        // Expiry is computed by MySQL so PHP and database time zones cannot disagree.
        $this->executeQuery(
            'INSERT INTO remember_tokens (selector, token_hash, user_id, expires_at) VALUES (?, ?, ?, NOW() + INTERVAL ? SECOND)',
            [$selector, hash('sha256', $validator), $userId, REMEMBER_SECONDS],
            'ssii'
        );

        set_app_cookie('remember_me', $selector . ':' . $validator, time() + REMEMBER_SECONDS);
    }

    private function parseRememberCookie()
    {
        $value = $_COOKIE['remember_me'] ?? '';
        if (!is_string($value) || !preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $value, $m)) {
            return null;
        }

        return [$m[1], $m[2]];
    }

    /** Signs the browser back in only if its remember-me cookie matches a stored, unexpired token. */
    private function restoreFromRememberCookie()
    {
        $cookie = $this->parseRememberCookie();
        if (!$cookie) {
            return null;
        }

        [$selector, $validator] = $cookie;
        $rows = $this->select('remember_tokens', 'user_id, token_hash', 'selector = ? AND expires_at > NOW()', [$selector], 's');

        if (empty($rows) || !hash_equals($rows[0]['token_hash'], hash('sha256', $validator))) {
            set_app_cookie('remember_me', '', time() - 3600);
            return null;
        }

        $users = $this->select('users', 'id, first_name, last_name, username, role', 'id = ?', [$rows[0]['user_id']], 'i');
        if (empty($users)) {
            return null;
        }

        // Each token works once: it is swapped for a fresh one.
        $this->delete('remember_tokens', 'selector = ?', [$selector], 's');
        $this->login($users[0]);

        return $users[0];
    }
}

function is_https()
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
}

function set_app_cookie($name, $value, $expires)
{
    setcookie($name, $value, [
        'expires' => $expires,
        'path' => '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function home_path($role)
{
    return ROLES[$role] ?? '';
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

/** Escapes a value for HTML output. */
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid()
{
    return is_string($_POST['csrf_token'] ?? null)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

Database::startSession();
