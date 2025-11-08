<?php
/**
 * Helper Functions
 */

// Get setting value
function getSetting($key, $default = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        return $result ? $result['setting_value'] : $default;
    } catch(Exception $e) {
        error_log("getSetting error: " . $e->getMessage());
        return $default;
    }
}

// Update setting value
function updateSetting($key, $value) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?, updated_at = CURRENT_TIMESTAMP");
        return $stmt->execute([$key, $value, $value]);
    } catch(Exception $e) {
        error_log("updateSetting error: " . $e->getMessage());
        return false;
    }
}

// Get SEO settings
function getSEOSettings() {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM seo_settings ORDER BY id DESC LIMIT 1");
        $stmt->execute();
        return $stmt->fetch() ?: [];
    } catch(Exception $e) {
        error_log("getSEOSettings error: " . $e->getMessage());
        return [];
    }
}

// Track QR code generation
function trackQRGeneration($qrType) {
    global $pdo;
    try {
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Get location data (you can integrate with IP geolocation service)
        $country = getCountryFromIP($ipAddress);
        $city = getCityFromIP($ipAddress);
        
        $stmt = $pdo->prepare("INSERT INTO qr_statistics (qr_type, ip_address, user_agent, country, city) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([$qrType, $ipAddress, $userAgent, $country, $city]);
    } catch(Exception $e) {
        error_log("trackQRGeneration error: " . $e->getMessage());
        return false;
    }
}

// Track barcode generation
function trackBarcodeGeneration($barcodeType) {
    global $pdo;
    try {
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Get location data (you can integrate with IP geolocation service)
        $country = getCountryFromIP($ipAddress);
        $city = getCityFromIP($ipAddress);
        
        $stmt = $pdo->prepare("INSERT INTO barcode_statistics (barcode_type, ip_address, user_agent, country, city) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([$barcodeType, $ipAddress, $userAgent, $country, $city]);
    } catch(Exception $e) {
        error_log("trackBarcodeGeneration error: " . $e->getMessage());
        return false;
    }
}

// Track page visit
function trackPageVisit($pageUrl = '') {
    global $pdo;
    try {
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $pageUrl = $pageUrl ?: $_SERVER['REQUEST_URI'] ?? '';
        
        $country = getCountryFromIP($ipAddress);
        $city = getCityFromIP($ipAddress);
        
        $visitDate = date('Y-m-d');
        $visitTime = date('H:i:s');
        
        $stmt = $pdo->prepare("INSERT INTO site_analytics (page_url, ip_address, user_agent, referer, country, city, visit_date, visit_time) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([$pageUrl, $ipAddress, $userAgent, $referer, $country, $city, $visitDate, $visitTime]);
    } catch(Exception $e) {
        error_log("trackPageVisit error: " . $e->getMessage());
        return false;
    }
}

// Simple IP geolocation (you can replace with better service)
function getCountryFromIP($ip) {
    // Basic implementation - you can integrate with services like IPInfo, MaxMind, etc.
    if ($ip === '127.0.0.1' || $ip === '::1') {
        return 'Local';
    }
    
    try {
        $data = @file_get_contents("http://ip-api.com/json/{$ip}?fields=country");
        if ($data) {
            $result = json_decode($data, true);
            return $result['country'] ?? 'Unknown';
        }
    } catch(Exception $e) {
        // Fallback
    }
    
    return 'Unknown';
}

function getCityFromIP($ip) {
    if ($ip === '127.0.0.1' || $ip === '::1') {
        return 'Local';
    }
    
    try {
        $data = @file_get_contents("http://ip-api.com/json/{$ip}?fields=city");
        if ($data) {
            $result = json_decode($data, true);
            return $result['city'] ?? 'Unknown';
        }
    } catch(Exception $e) {
        // Fallback
    }
    
    return 'Unknown';
}

// Upload file handler
function uploadFile($file, $destination, $allowedTypes = null) {
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error: ' . $file['error']];
    }
    
    $allowedTypes = $allowedTypes ?: ALLOWED_IMAGE_TYPES;
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($fileExtension, $allowedTypes)) {
        return ['success' => false, 'message' => 'Invalid file type. Allowed: ' . implode(', ', $allowedTypes)];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File too large. Max size: ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB'];
    }
    
    // Validate image file
    $imageInfo = getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        return ['success' => false, 'message' => 'Invalid image file'];
    }
    
    $fileName = uniqid() . '.' . $fileExtension;
    $filePath = rtrim($destination, '/') . '/' . $fileName;
    
    // Ensure destination directory exists
    if (!file_exists($destination)) {
        if (!mkdir($destination, 0755, true)) {
            return ['success' => false, 'message' => 'Failed to create upload directory'];
        }
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        // Verify file was actually uploaded and has content
        if (file_exists($filePath) && filesize($filePath) > 0) {
            return ['success' => true, 'filename' => $fileName, 'path' => $filePath];
        } else {
            return ['success' => false, 'message' => 'File upload completed but file is empty or missing'];
        }
    }
    
    return ['success' => false, 'message' => 'Failed to move uploaded file'];
}

// Generate sitemap
function generateSitemap() {
    $siteUrl = SITE_URL;
    $lastmod = date('Y-m-d');
    
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;
    
    // Homepage
    $xml .= '<url>' . PHP_EOL;
    $xml .= '<loc>' . $siteUrl . '</loc>' . PHP_EOL;
    $xml .= '<lastmod>' . $lastmod . '</lastmod>' . PHP_EOL;
    $xml .= '<changefreq>daily</changefreq>' . PHP_EOL;
    $xml .= '<priority>1.0</priority>' . PHP_EOL;
    $xml .= '</url>' . PHP_EOL;
    
    $xml .= '</urlset>';
    
    file_put_contents(__DIR__ . '/../sitemap.xml', $xml);
    return true;
}

// Get dashboard statistics
function getDashboardStats() {
    global $pdo;
    
    try {
        // Total QR codes generated
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM qr_statistics");
        $stmt->execute();
        $totalQR = $stmt->fetch()['total'];
        
        // Today's QR codes
        $stmt = $pdo->prepare("SELECT COUNT(*) as today FROM qr_statistics WHERE DATE(created_at) = CURDATE()");
        $stmt->execute();
        $todayQR = $stmt->fetch()['today'];
        
        // Total visits
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM site_analytics");
        $stmt->execute();
        $totalVisits = $stmt->fetch()['total'];
        
        // Today's visits
        $stmt = $pdo->prepare("SELECT COUNT(*) as today FROM site_analytics WHERE visit_date = CURDATE()");
        $stmt->execute();
        $todayVisits = $stmt->fetch()['today'];
        
        // QR types distribution
        $stmt = $pdo->prepare("SELECT qr_type, COUNT(*) as count FROM qr_statistics GROUP BY qr_type ORDER BY count DESC");
        $stmt->execute();
        $qrTypes = $stmt->fetchAll();
        
        // Recent activity
        $stmt = $pdo->prepare("SELECT qr_type, country, city, created_at FROM qr_statistics ORDER BY created_at DESC LIMIT 10");
        $stmt->execute();
        $recentActivity = $stmt->fetchAll();
        
        return [
            'total_qr' => $totalQR,
            'today_qr' => $todayQR,
            'total_visits' => $totalVisits,
            'today_visits' => $todayVisits,
            'qr_types' => $qrTypes,
            'recent_activity' => $recentActivity
        ];
        
    } catch(Exception $e) {
        error_log("getDashboardStats error: " . $e->getMessage());
        return [
            'total_qr' => 0,
            'today_qr' => 0,
            'total_visits' => 0,
            'today_visits' => 0,
            'qr_types' => [],
            'recent_activity' => []
        ];
    }
}

// Security function to sanitize output
function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Format number for display
function formatNumber($number) {
    if ($number >= 1000000) {
        return round($number / 1000000, 1) . 'M';
    } elseif ($number >= 1000) {
        return round($number / 1000, 1) . 'K';
    }
    return $number;
}
?>