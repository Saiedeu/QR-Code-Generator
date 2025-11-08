<?php
/**
 * Authentication Functions
 */

// Check if admin is logged in
function isAdminLoggedIn() {
    // Basic session check
    $loggedIn = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
    
    // Additional security checks
    if ($loggedIn) {
        // Check if user agent matches
        if (!isset($_SESSION['user_agent']) || $_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
            return false;
        }
        
        // Check IP address (optional, can be commented out if users have dynamic IPs)
        // if (!isset($_SESSION['ip_address']) || $_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
        //     return false;
        // }
        
        // Check remember me token if session is expired but cookie exists
        if (isset($_COOKIE['remember_token']) && !isset($_SESSION['last_activity'])) {
            return validateRememberToken();
        }
        
        // Update last activity time
        $_SESSION['last_activity'] = time();
        return true;
    }
    
    // Check remember me cookie
    if (isset($_COOKIE['remember_token'])) {
        return validateRememberToken();
    }
    
    return false;
}

// Validate remember me token
function validateRememberToken() {
    global $pdo;
    
    if (!isset($_COOKIE['remember_token'])) {
        return false;
    }
    
    try {
        // Clean up expired tokens
        $pdo->exec("DELETE FROM remember_tokens WHERE expires_at < NOW()");
        
        // Find valid token
        $stmt = $pdo->prepare("
            SELECT u.* FROM admin_users u
            JOIN remember_tokens rt ON u.id = rt.user_id
            WHERE rt.token = ? AND u.is_active = 1
        ");
        $stmt->execute([$_COOKIE['remember_token']]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Log the user in
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_email'] = $user['email'];
            $_SESSION['admin_login_time'] = time();
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
            $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
            
            return true;
        }
    } catch (Exception $e) {
        error_log("validateRememberToken error: " . $e->getMessage());
    }
    
    // Clear invalid cookie
    setcookie('remember_token', '', time() - 3600, '/');
    return false;
}

// Get current admin user
function getCurrentAdmin() {
    if (!isAdminLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['admin_id'] ?? 0,
        'username' => $_SESSION['admin_username'] ?? '',
        'email' => $_SESSION['admin_email'] ?? ''
    ];
}

// Login admin user
function loginAdmin($username, $password, $remember = false) {
    global $pdo;
    
    try {
        // Check login attempts
        $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE (username = ? OR email = ?) AND is_active = 1");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => 'Invalid credentials'];
        }
        
        // Check login attempts
        if ($user['login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
            return ['success' => false, 'message' => 'Account locked due to too many failed attempts'];
        }
        
        // Verify password
        if (password_verify($password, $user['password'])) {
            // Reset login attempts
            $stmt = $pdo->prepare("UPDATE admin_users SET login_attempts = 0, last_login = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            // Regenerate session ID to prevent session fixation
            session_regenerate_id(true);
            
            // Set session data
            $_SESSION = []; // Clear existing session data
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_email'] = $user['email'];
            $_SESSION['admin_login_time'] = time();
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
            $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
            
            // Set remember me cookie if requested
            if ($remember) {
                $token = bin2hex(random_bytes(32));
                $expires = time() + (30 * 24 * 60 * 60); // 30 days
                setcookie('remember_token', $token, [
                    'expires' => $expires,
                    'path' => '/',
                    'domain' => '',
                    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
                    'httponly' => true,
                    'samesite' => 'Lax'
                ]);
                
                // Store token in database (you'll need to add a remember_tokens table)
                $stmt = $pdo->prepare("INSERT INTO remember_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
                $stmt->execute([$user['id'], $token, date('Y-m-d H:i:s', $expires)]);
            }
            
            return ['success' => true, 'message' => 'Login successful'];
        } else {
            // Increment login attempts
            $stmt = $pdo->prepare("UPDATE admin_users SET login_attempts = login_attempts + 1 WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            return ['success' => false, 'message' => 'Invalid credentials'];
        }
        
    } catch(Exception $e) {
        error_log("loginAdmin error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Login error occurred'];
    }
}

// Logout admin user
function logoutAdmin() {
    global $pdo;
    
    // Clear remember me token if exists
    if (isset($_COOKIE['remember_token'])) {
        try {
            $stmt = $pdo->prepare("DELETE FROM remember_tokens WHERE token = ?");
            $stmt->execute([$_COOKIE['remember_token']]);
        } catch (Exception $e) {
            error_log("logoutAdmin error: " . $e->getMessage());
        }
        
        // Clear the cookie
        setcookie('remember_token', '', time() - 3600, '/');
    }
    
    // Clear all session data
    $_SESSION = [];
    
    // Delete the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy the session
    session_destroy();
    
    return true;
}

// Check session timeout
function checkSessionTimeout() {
    if (!isAdminLoggedIn()) {
        return false;
    }
    
    $currentTime = time();
    $lastActivity = $_SESSION['last_activity'] ?? 0;
    $loginTime = $_SESSION['admin_login_time'] ?? 0;
    
    // Check absolute session timeout (e.g., 8 hours since login)
    $maxSessionTime = 8 * 60 * 60; // 8 hours
    if (($currentTime - $loginTime) > $maxSessionTime) {
        logoutAdmin();
        return false;
    }
    
    // Check idle timeout (e.g., 1 hour of inactivity)
    $idleTimeout = 60 * 60; // 1 hour
    if (($currentTime - $lastActivity) > $idleTimeout) {
        // Check if remember me is set
        if (!isset($_COOKIE['remember_token'])) {
            logoutAdmin();
            return false;
        }
        // If remember me is set, just update the session
        $_SESSION['last_activity'] = $currentTime;
    } else {
        // Update last activity time
        $_SESSION['last_activity'] = $currentTime;
    }
    
    return true;
}

// Require admin login
function requireAdminLogin() {
    if (!checkSessionTimeout() || !isAdminLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}
?>