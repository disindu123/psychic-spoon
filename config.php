<?php
/**
 * config.php
 * ----------------------------------------------------
 * Secure database connection + helpers
 * Compatible with older PHP (fallbacks included)
 * Uses PDO (recommended)
 * ----------------------------------------------------
 */

/* ----------------------------------------------------
   SESSION (start safely)
---------------------------------------------------- */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$conn = new mysqli("127.0.0.1", "root", "", "testdb");

if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}
/* ----------------------------------------------------
   DATABASE CONFIG
---------------------------------------------------- */
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'testdb');
define('DB_USER', 'root');
define('DB_PASS', ''); // XAMPP/WAMP default

/* ----------------------------------------------------
   PDO CONNECTION
---------------------------------------------------- */
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // Never expose DB details in production
    exit('Database connection failed.');
}

/* ----------------------------------------------------
   ESCAPE OUTPUT (XSS SAFE)
---------------------------------------------------- */
function e($value) {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* ----------------------------------------------------
   PASSWORD HELPERS
   - Uses password_hash if available
   - Falls back to SHA256 for old PHP
---------------------------------------------------- */
function password_make($password) {
    if (function_exists('password_hash')) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
    return hash('sha256', $password);
}

function password_check($password, $hash) {
    if (function_exists('password_verify')) {
        return password_verify($password, $hash);
    }
    return hash('sha256', $password) === $hash;
}

/* ----------------------------------------------------
   CSRF PROTECTION
---------------------------------------------------- */
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true));
}

function csrf_token() {
    return $_SESSION['csrf_token'];
}

function csrf_check($token) {
    return isset($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/* ----------------------------------------------------
   AUTH HELPERS
---------------------------------------------------- */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}
