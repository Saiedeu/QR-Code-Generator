<?php
/**
 * QR Code Generator - Configuration
 * 
 * @package QRCG
 * @author Saieed Rahman
 * @version 1.0.0
 */

// Set proper charset for Bangla support
header('Content-Type: text/html; charset=UTF-8');
ini_set('default_charset', 'UTF-8');
mb_internal_encoding('UTF-8');

// Database configuration
define('DB_HOST', 'sql204.infinityfree.com');
define('DB_NAME', 'if0_38846720_QRCG');
define('DB_USER', 'if0_38846720');
define('DB_PASS', 'MasumAhmed10');

// Site configuration
define('SITE_URL', 'https://create-qrcode.rf.gd');
define('ADMIN_PATH', '/admin');
define('UPLOAD_PATH', '/uploads');
define('ADMIN_EMAIL', 'msa.masum.bd@gmail.com');

// Security
define('SESSION_TIMEOUT', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);

// File upload settings
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// Database connection with UTF-8 support
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", 
        DB_USER, 
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ]
    );
} catch(PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Database connection failed. Please try again later.");
}

// Start session with cross-device compatible settings
if (session_status() === PHP_SESSION_NONE) {
    // Session cookie settings
    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
    $samesite = 'Lax'; // Can be 'Lax' or 'None' if using HTTPS
    
    // Set session cookie parameters before starting the session
    $cookieParams = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => 30 * 24 * 60 * 60, // 30 days
        'path' => '/',
        'domain' => '', // Leave empty for cross-subdomain support
        'secure' => $secure,
        'httponly' => true,
        'samesite' => $samesite
    ]);
    
    // Additional session settings
    ini_set('session.use_only_cookies', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', $secure ? 1 : 0);
    ini_set('session.cookie_samesite', $samesite);
    
    // Set a custom session name
    session_name('qrcg_session');
    
    session_start();
    
    // Regenerate session ID periodically for security
    if (!isset($_SESSION['last_regeneration'])) {
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    } elseif (time() - $_SESSION['last_regeneration'] > 1800) { // 30 minutes
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }
}

// Set timezone
date_default_timezone_set('Asia/Dhaka');

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Create logs directory if not exists
if (!file_exists(__DIR__ . '/../logs')) {
    mkdir(__DIR__ . '/../logs', 0755, true);
}
?>