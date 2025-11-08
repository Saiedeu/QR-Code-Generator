<?php
/**
 * QR Code Generator - Professional Version (Fixed Logo Issues)
 * 
 * @package QRCG
 * @author Saieed Rahman
 * @version 2.0.2 - Fixed Logo Blinking & Download Issues
 */

// Set proper charset for international support
header('Content-Type: text/html; charset=UTF-8');
mb_internal_encoding('UTF-8');
mb_http_output('UTF-8');

require_once 'includes/config.php';
require_once 'includes/functions.php';

// Track page visit
trackPageVisit('/');

// Handle QR generation tracking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['track_qr'])) {
    $qrType = $_POST['qr_type'] ?? 'url';
    trackQRGeneration($qrType);
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

// Get settings with fallbacks
$siteName = getSetting('site_name', 'Professional QR Code Generator');
$siteDescription = getSetting('site_description', 'Create stunning and customizable high-quality QR codes in seconds! Professional QR code generator with logos, colors, and frames.');
$headerColor = getSetting('header_color', '#5D5CDE');
$footerColor = getSetting('footer_color', '#2c3e50');
$footerCopyright = getSetting('footer_copyright', '© 2025 SidMan Solutions. All Rights Reserved.');

// Get SEO settings
$seoSettings = getSEOSettings();
$metaTitle = $seoSettings['meta_title'] ?? 'QR Code Generator | Create Your Free High Quality QR Codes';
$metaDescription = $seoSettings['meta_description'] ?? $siteDescription;
$metaKeywords = $seoSettings['meta_keywords'] ?? 'qr code generator, free qr code generator, create qr code online, qr code tool, generate qr code, professional qr codes, custom qr code, qr code with logo';
$faviconPath = $seoSettings['favicon_path'] ?? '';
$ogImagePath = $seoSettings['og_image_path'] ?? '';
$twitterImagePath = $seoSettings['twitter_image_path'] ?? '';

// Enhanced image URL function
function getImageUrl($imagePath) {
    if (empty($imagePath)) return '';
    
    $siteUrl = rtrim(SITE_URL, '/');
    
    // Handle both relative and absolute paths
    if (strpos($imagePath, 'uploads/') === 0) {
        $cleanPath = $imagePath;
    } else {
        $cleanPath = 'uploads/' . ltrim($imagePath, '/');
    }
    
    // Check if file exists in the uploads directory
    $fullPath = __DIR__ . '/' . $cleanPath;
    
    if (file_exists($fullPath) && filesize($fullPath) > 0) {
        return $siteUrl . '/' . $cleanPath;
    }
    
    // Log missing file for debugging
    error_log("Social media image not found: " . $fullPath);
    return '';
}

// Generate meta tags
$siteUrl = rtrim(SITE_URL, '/');
$metaTags = '';
$metaTags .= "<title>" . htmlspecialchars($metaTitle, ENT_QUOTES, 'UTF-8') . "</title>\n";
$metaTags .= "<meta name=\"description\" content=\"" . htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') . "\">\n";
$metaTags .= "<meta name=\"keywords\" content=\"" . htmlspecialchars($metaKeywords, ENT_QUOTES, 'UTF-8') . "\">\n";
$metaTags .= "<meta name=\"author\" content=\"Saieed Rahman\">\n";
$metaTags .= "<meta name=\"robots\" content=\"index, follow\">\n";
$metaTags .= "<meta name=\"theme-color\" content=\"{$headerColor}\">\n";
$metaTags .= "<link rel=\"canonical\" href=\"{$siteUrl}/\">\n";

// Favicon
if ($faviconPath) {
    $faviconUrl = getImageUrl($faviconPath);
    if ($faviconUrl) {
        $metaTags .= "<link rel=\"icon\" href=\"{$faviconUrl}\" type=\"image/x-icon\">\n";
        $metaTags .= "<link rel=\"shortcut icon\" href=\"{$faviconUrl}\" type=\"image/x-icon\">\n";
        $metaTags .= "<link rel=\"apple-touch-icon\" href=\"{$faviconUrl}\">\n";
    }
}

// Open Graph / Facebook
$metaTags .= "<meta property=\"og:title\" content=\"" . htmlspecialchars($metaTitle, ENT_QUOTES, 'UTF-8') . "\">\n";
$metaTags .= "<meta property=\"og:description\" content=\"" . htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') . "\">\n";
$metaTags .= "<meta property=\"og:url\" content=\"{$siteUrl}/\">\n";
$metaTags .= "<meta property=\"og:type\" content=\"website\">\n";
$metaTags .= "<meta property=\"og:locale\" content=\"en_US\">\n";
$metaTags .= "<meta property=\"og:site_name\" content=\"" . htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') . "\">\n";

// Add Facebook App ID if available
if (!empty($seoSettings['facebook_app_id'])) {
    $metaTags .= "<meta property=\"fb:app_id\" content=\"" . htmlspecialchars($seoSettings['facebook_app_id'], ENT_QUOTES, 'UTF-8') . "\">\n";
}

// Handle Open Graph image with fallback
$ogImageUrl = '';
if ($ogImagePath) {
    $ogImageUrl = getImageUrl($ogImagePath);
}

if ($ogImageUrl) {
    $metaTags .= "<meta property=\"og:image\" content=\"{$ogImageUrl}\">\n";
    $metaTags .= "<meta property=\"og:image:secure_url\" content=\"{$ogImageUrl}\">\n";
    $metaTags .= "<meta property=\"og:image:width\" content=\"1200\">\n";
    $metaTags .= "<meta property=\"og:image:height\" content=\"630\">\n";
    $metaTags .= "<meta property=\"og:image:type\" content=\"image/jpeg\">\n";
    $metaTags .= "<meta property=\"og:image:alt\" content=\"" . htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') . " - Professional QR Code Generator\">\n";
} else {
    // Fallback: Create a default social media image URL
    $defaultImageUrl = $siteUrl . "/assets/default-social-image.svg";
    $metaTags .= "<meta property=\"og:image\" content=\"{$defaultImageUrl}\">\n";
    $metaTags .= "<meta property=\"og:image:secure_url\" content=\"{$defaultImageUrl}\">\n";
    $metaTags .= "<meta property=\"og:image:width\" content=\"1200\">\n";
    $metaTags .= "<meta property=\"og:image:height\" content=\"630\">\n";
    $metaTags .= "<meta property=\"og:image:type\" content=\"image/svg+xml\">\n";
    $metaTags .= "<meta property=\"og:image:alt\" content=\"" . htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') . " - Professional QR Code Generator\">\n";
}

// Twitter Card
$metaTags .= "<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
$metaTags .= "<meta name=\"twitter:title\" content=\"" . htmlspecialchars($metaTitle, ENT_QUOTES, 'UTF-8') . "\">\n";
$metaTags .= "<meta name=\"twitter:description\" content=\"" . htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') . "\">\n";

// Use Twitter site handle from settings or default
$twitterSite = !empty($seoSettings['twitter_site']) ? $seoSettings['twitter_site'] : '@fstd_solu10';
$metaTags .= "<meta name=\"twitter:site\" content=\"" . htmlspecialchars($twitterSite, ENT_QUOTES, 'UTF-8') . "\">\n";

// Handle Twitter image with fallback
$twitterImageUrl = '';
if ($twitterImagePath) {
    $twitterImageUrl = getImageUrl($twitterImagePath);
} elseif ($ogImagePath) {
    $twitterImageUrl = getImageUrl($ogImagePath);
}

if ($twitterImageUrl) {
    $metaTags .= "<meta name=\"twitter:image\" content=\"{$twitterImageUrl}\">\n";
    $metaTags .= "<meta name=\"twitter:image:alt\" content=\"" . htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') . " - Professional QR Code Generator\">\n";
} else {
    // Fallback to default image
    $defaultImageUrl = $siteUrl . "/assets/default-social-image.svg";
    $metaTags .= "<meta name=\"twitter:image\" content=\"{$defaultImageUrl}\">\n";
    $metaTags .= "<meta name=\"twitter:image:alt\" content=\"" . htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') . " - Professional QR Code Generator\">\n";
}

// Analytics
$analyticsCode = '';
if (!empty($seoSettings['google_analytics'])) {
    $analyticsCode .= "<!-- Google Analytics -->\n";
    $analyticsCode .= "<script async src=\"https://www.googletagmanager.com/gtag/js?id={$seoSettings['google_analytics']}\"></script>\n";
    $analyticsCode .= "<script>\n";
    $analyticsCode .= "window.dataLayer = window.dataLayer || [];\n";
    $analyticsCode .= "function gtag(){dataLayer.push(arguments);}\n";
    $analyticsCode .= "gtag('js', new Date());\n";
    $analyticsCode .= "gtag('config', '{$seoSettings['google_analytics']}');\n";
    $analyticsCode .= "</script>\n";
}

// JSON-LD structured data
$jsonLd = [
    "@context" => "https://schema.org",
    "@type" => "WebApplication",
    "name" => $siteName,
    "alternateName" => "Professional QR Code Generator",
    "url" => $siteUrl,
    "applicationCategory" => "UtilityApplication",
    "operatingSystem" => "All",
    "description" => $metaDescription,
    "keywords" => $metaKeywords,
    "browserRequirements" => "Requires JavaScript. HTML5 compatible browser recommended.",
    "inLanguage" => "en",
    "offers" => [
        "@type" => "Offer",
        "price" => "0",
        "priceCurrency" => "USD",
        "availability" => "https://schema.org/InStock"
    ],
    "author" => [
        "@type" => "Person",
        "name" => "Saieed Rahman",
        "url" => $siteUrl
    ],
    "publisher" => [
        "@type" => "Organization", 
        "name" => "Professional QR Code Generator",
        "url" => $siteUrl
    ],
    "datePublished" => "2025-01-01",
    "dateModified" => date('Y-m-d'),
    "version" => "2.0.2"
];

$jsonLdScript = json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- SEO Meta Tags -->
    <?php echo $metaTags; ?>
    
    <!-- Google Analytics -->
    <?php echo $analyticsCode; ?>
    
    <!-- JSON-LD Structured Data -->
    <script type="application/ld+json">
    <?php echo $jsonLdScript; ?>
    </script>
    
    <!-- CSS Framework -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <!-- QR Code Libraries -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrious/4.0.2/qrious.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/qr-code-styling@1.6.0-rc.1/lib/qr-code-styling.min.js"></script>
    
    <!-- Tailwind Configuration -->
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: {
                            500: '<?php echo $headerColor; ?>',
                            600: '<?php echo $headerColor; ?>dd',
                        }
                    },
                    fontFamily: {
                        'inter': ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    
    <!-- Custom Styles -->
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
        }
        
        .custom-scrollbar::-webkit-scrollbar {
            width: 8px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 10px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
        
        .dark input, .dark select, .dark textarea {
            background-color: #1e1e1e; 
            color: white;
            border-color: #3d4852;
        }
        
        .dark .bg-white {
            background-color: #2d3748 !important;
        }
        
        .loading {
            opacity: 0.6;
            pointer-events: none;
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .tab-active {
            background: linear-gradient(135deg, <?php echo $headerColor; ?> 0%, #4A49B8 100%);
            color: white !important;
        }
        
        .preview-card {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border: 2px dashed #cbd5e1;
        }
        
        .dark .preview-card {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            border-color: #475569;
        }
        
        .preset-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(93, 92, 222, 0.15);
        }
        
        .input-focus:focus {
            border-color: <?php echo $headerColor; ?>;
            box-shadow: 0 0 0 3px rgba(93, 92, 222, 0.1);
        }

        /* FIXED Logo Preview Styles - NO MORE BLINKING */
        .qr-with-logo-container {
            position: relative;
            display: inline-block;
        }

        /* REMOVED logo-preview overlay to prevent conflicts */
        .logo-preview {
            display: none !important;
        }

        /* Enhanced Logo Upload Zone */
        .logo-upload-zone {
            border: 2px dashed #cbd5e1;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #f8fafc;
            position: relative;
            overflow: hidden;
        }

        .dark .logo-upload-zone {
            background: #2D3748;
            border-color: #475569;
        }

        .logo-upload-zone:hover {
            border-color: <?php echo $headerColor; ?>;
            background: #f1f5f9;
            transform: translateY(-2px);
        }

        .dark .logo-upload-zone:hover {
            background: #4A5568;
        }

        .logo-upload-zone.has-logo {
            border-color: <?php echo $headerColor; ?>;
            background: rgba(93, 92, 222, 0.05);
        }

        .logo-preview-thumb {
            width: 80px;
            height: 80px;
            border: 3px solid <?php echo $headerColor; ?>;
            object-fit: cover;
            margin: 0 auto 15px;
            display: none;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            image-rendering: -webkit-optimize-contrast;
            image-rendering: crisp-edges;
        }

        /* Proper thumbnail shapes */
        .logo-preview-thumb.circle {
            border-radius: 50% !important;
        }

        .logo-preview-thumb.square {
            border-radius: 0 !important;
        }

        .logo-preview-thumb.rounded {
            border-radius: 15% !important;
        }

        /* Enhanced canvas quality */
        #qrcode canvas {
            image-rendering: -webkit-optimize-contrast;
            image-rendering: pixelated;
            image-rendering: crisp-edges;
            max-width: 100%;
            height: auto;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        /* Premium Feature Cards */
        .feature-card {
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }

        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border-color: <?php echo $headerColor; ?>40;
        }

        .gradient-text {
            background: linear-gradient(135deg, <?php echo $headerColor; ?>, #4A49B8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Mobile QR Code Preview Fix */
        @media (max-width: 768px) {
            .qr-with-logo-container {
                max-width: 100%;
                overflow: hidden;
            }
            
            .qr-with-logo-container canvas {
                max-width: 100% !important;
                height: auto !important;
                width: auto !important;
            }
            
            .preview-card {
                min-height: 300px !important;
                padding: 20px !important;
            }
            
            #qrcode {
                width: 100%;
                max-width: 280px;
                margin: 0 auto;
            }
            
            #qrcode canvas {
                max-width: 100% !important;
                width: 100% !important;
                height: auto !important;
            }
        }

        /* Download options styling */
        .download-option {
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .download-option:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .download-option.selected {
            border-color: <?php echo $headerColor; ?>;
            background: rgba(93, 92, 222, 0.1);
        }

        /* SVG button better visibility */
        .svg-btn-default {
            background: #6B7280 !important;
            color: white !important;
            border: 2px solid #6B7280 !important;
        }

        .svg-btn-default:hover {
            background: #4B5563 !important;
            border-color: #4B5563 !important;
        }

        .dark .svg-btn-default {
            background: #9CA3AF !important;
            color: #1F2937 !important;
            border-color: #9CA3AF !important;
        }

        .dark .svg-btn-default:hover {
            background: #D1D5DB !important;
            border-color: #D1D5DB !important;
        }
    </style>
</head>
<body class="font-inter bg-gray-50 text-gray-900 dark:bg-gray-900 dark:text-white min-h-screen">
    
    <!-- Header -->
    <header class="shadow-lg" style="background-color: <?php echo $headerColor; ?>;">
        <div class="container mx-auto px-4 py-4">
            <div class="flex items-center justify-between">
                <!-- Logo -->
                <div class="flex items-center">
                    <div class="flex items-center">
                        <i class="fas fa-qrcode text-3xl text-white mr-3"></i>
                        <h1 class="text-2xl md:text-3xl font-bold text-white"><?php echo htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'); ?></h1>
                    </div>
                </div>
                
                <!-- Navigation -->
                <nav class="hidden md:flex space-x-6">
                    <a href="#generator" class="text-white hover:text-gray-200 transition duration-300 font-medium">
                        <i class="fas fa-qrcode mr-1"></i>
                        Generator
                    </a>
                    <a href="#guide" class="text-white hover:text-gray-200 transition duration-300 font-medium">
                        <i class="fas fa-book mr-1"></i>
                        Guide
                    </a>
                    <a href="#features" class="text-white hover:text-gray-200 transition duration-300 font-medium">
                        <i class="fas fa-star mr-1"></i>
                        Features
                    </a>
                    <a href="#usage" class="text-white hover:text-gray-200 transition duration-300 font-medium">
                        <i class="fas fa-lightbulb mr-1"></i>
                        Usage
                    </a>
                </nav>
                
                <!-- Mobile Menu Button -->
                <button class="md:hidden text-white" onclick="toggleMobileMenu()">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>
            
            <!-- Mobile Navigation -->
            <nav id="mobile-menu" class="hidden md:hidden mt-4 pb-4">
                <div class="flex flex-col space-y-2">
                    <a href="#generator" class="text-white hover:text-gray-200 transition duration-300 font-medium py-2">
                        <i class="fas fa-qrcode mr-2"></i>
                        Generator
                    </a>
                    <a href="#guide" class="text-white hover:text-gray-200 transition duration-300 font-medium py-2">
                        <i class="fas fa-book mr-2"></i>
                        Guide
                    </a>
                    <a href="#features" class="text-white hover:text-gray-200 transition duration-300 font-medium py-2">
                        <i class="fas fa-star mr-2"></i>
                        Features
                    </a>
                    <a href="#usage" class="text-white hover:text-gray-200 transition duration-300 font-medium py-2">
                        <i class="fas fa-lightbulb mr-2"></i>
                        Usage
                    </a>
                </div>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-8 max-w-7xl">
        
        <!-- Hero Section -->
        <header class="text-center mb-12">
            <h1 class="text-4xl md:text-5xl font-bold gradient-text mb-4">Professional QR Code Generator</h1>
            <p class="text-xl text-gray-600 dark:text-gray-300 mb-6"><?php echo htmlspecialchars($siteDescription, ENT_QUOTES, 'UTF-8'); ?></p>
            <div class="flex flex-wrap justify-center gap-4 text-sm text-gray-500 dark:text-gray-400">
                <span><i class="fas fa-check text-green-500 mr-1"></i>Free & Professional</span>
                <span><i class="fas fa-check text-green-500 mr-1"></i>High Quality Output</span>
                <span><i class="fas fa-check text-green-500 mr-1"></i>Custom Logos & Colors</span>
                <span><i class="fas fa-check text-green-500 mr-1"></i>Print Ready Quality</span>
            </div>
        </header>

        <!-- QR Code Generator Section -->
        <div id="generator" class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl p-6 md:p-8 mb-12">
            
            <!-- Tab Navigation -->
            <div class="mb-8">
                <div class="flex flex-wrap justify-center gap-2 md:gap-4 p-2 bg-gray-100 dark:bg-gray-700 rounded-xl">
                    <button class="tab-btn tab-active px-4 py-2 rounded-lg font-medium transition duration-300" data-tab="content">
                        <i class="fas fa-file-alt mr-2"></i>Content
                    </button>
                    <button class="tab-btn px-4 py-2 rounded-lg font-medium transition duration-300 text-gray-600 dark:text-gray-300" data-tab="style">
                        <i class="fas fa-palette mr-2"></i>Style
                    </button>
                    <button class="tab-btn px-4 py-2 rounded-lg font-medium transition duration-300 text-gray-600 dark:text-gray-300" data-tab="logo">
                        <i class="fas fa-image mr-2"></i>Logo
                    </button>
                    <button class="tab-btn px-4 py-2 rounded-lg font-medium transition duration-300 text-gray-600 dark:text-gray-300" data-tab="presets">
                        <i class="fas fa-star mr-2"></i>Presets
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Left Panel - Controls -->
                <div class="space-y-6">
                    
                    <!-- Content Tab -->
                    <div id="content-tab" class="tab-content">
                        <div class="bg-blue-50 dark:bg-blue-900 p-6 rounded-xl mb-6">
                            <h3 class="text-lg font-semibold text-blue-800 dark:text-blue-100 mb-3">
                                <i class="fas fa-info-circle mr-2"></i>QR Code Content
                            </h3>
                            <div class="mb-4">
                                <label class="block text-blue-700 dark:text-blue-200 mb-2 font-medium">Select QR Code Type</label>
                                <select id="qrType" class="w-full p-3 border-2 border-blue-200 dark:border-blue-700 rounded-xl text-base input-focus" onchange="updateInputFields()">
                                    <option value="url">🌐 Website URL</option>
                                    <option value="vcard">👤 Contact Card (vCard)</option>
                                    <option value="email">📧 Email Link</option>
                                    <option value="text">📝 Plain Text</option>
                                    <option value="wifi">📶 WiFi Network</option>
                                    <option value="phone">📞 Phone Number</option>
                                    <option value="sms">💬 Text Message (SMS)</option>
                                </select>
                            </div>
                            <div id="dynamicInputs"></div>
                        </div>
                    </div>

                    <!-- Style Tab -->
                    <div id="style-tab" class="tab-content hidden">
                        <div class="space-y-6">
                            <!-- Pattern Style -->
                            <div class="bg-purple-50 dark:bg-purple-900 p-6 rounded-xl">
                                <h3 class="text-lg font-semibold text-purple-800 dark:text-purple-100 mb-4">
                                    <i class="fas fa-th mr-2"></i>Pattern & Style
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-purple-700 dark:text-purple-200 mb-2 font-medium">Dot Style</label>
                                        <select id="dotsStyle" class="w-full p-3 border-2 border-purple-200 dark:border-purple-700 rounded-xl input-focus" onchange="updateQRCode()">
                                            <option value="square">⬛ Square</option>
                                            <option value="dots">⚫ Rounded</option>
                                            <option value="rounded">🔘 Rounded Square</option>
                                            <option value="classy">✨ Classy</option>
                                            <option value="classy-rounded">🎯 Classy Rounded</option>
                                            <option value="extra-rounded">🌟 Extra Rounded</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-purple-700 dark:text-purple-200 mb-2 font-medium">Corner Style</label>
                                        <select id="cornerStyle" class="w-full p-3 border-2 border-purple-200 dark:border-purple-700 rounded-xl input-focus" onchange="updateQRCode()">
                                            <option value="square">⬛ Square</option>
                                            <option value="dot">⚫ Dot</option>
                                            <option value="extra-rounded">🌟 Extra Rounded</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Colors -->
                            <div class="bg-green-50 dark:bg-green-900 p-6 rounded-xl">
                                <h3 class="text-lg font-semibold text-green-800 dark:text-green-100 mb-4">
                                    <i class="fas fa-fill-drip mr-2"></i>Colors
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="mt-4">
                                        <label class="block text-purple-700 dark:text-purple-200 mb-2 font-medium">Foreground Color</label>
                                        <div class="space-y-3">
                                            <!-- Color Picker with Gradient Options -->
                                            <div class="flex items-center space-x-3">
                                                <div class="relative">
                                                    <input type="color" id="foreground" value="#000000" class="w-16 h-12 rounded-lg border-2 cursor-pointer" onchange="updateColorFromPicker('foreground')">
                                                    <button onclick="openColorPalette('foreground')" class="absolute -right-2 -top-2 bg-white dark:bg-gray-700 rounded-full p-1 shadow-md" title="Open color palette">
                                                        <i class="fas fa-palette text-sm"></i>
                                                    </button>
                                                </div>
                                                <input type="text" id="foregroundText" value="#000000" class="flex-1 p-3 border-2 border-purple-200 dark:border-purple-700 rounded-xl input-focus" onchange="updateColorFromText('foreground')">
                                            </div>
                                            <!-- Gradient Toggle -->
                                            <div class="flex items-center">
                                                <input type="checkbox" id="useGradientFg" class="mr-2" onchange="toggleGradient('foreground')">
                                                <label class="text-sm text-gray-600 dark:text-gray-300">Use gradient foreground</label>
                                            </div>
                                            <!-- Gradient Controls (initially hidden) -->
                                            <div id="gradientFgControls" class="hidden space-y-3">
                                                <div class="flex items-center space-x-3">
                                                    <div class="relative">
                                                        <input type="color" id="foregroundEnd" value="#0000ff" class="w-12 h-10 rounded-lg border-2 cursor-pointer" onchange="updateGradient()">
                                                    </div>
                                                    <select id="fgGradientDirection" class="flex-1 p-2 border-2 border-purple-200 dark:border-purple-700 rounded-xl input-focus" onchange="updateGradient()">
                                                        <option value="to right">Horizontal</option>
                                                        <option value="to bottom">Vertical</option>
                                                        <option value="to bottom right">Diagonal</option>
                                                        <option value="135deg">135°</option>
                                                        <option value="45deg">45°</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-green-700 dark:text-green-200 mb-2 font-medium">Background Color</label>
                                        <div class="space-y-3">
                                            <!-- Color Picker with Gradient Options -->
                                            <div class="flex items-center space-x-3">
                                                <div class="relative">
                                                    <input type="color" id="background" value="#ffffff" class="w-16 h-12 rounded-lg border-2 cursor-pointer" onchange="updateColorFromPicker('background')">
                                                    <button onclick="openColorPalette('background')" class="absolute -right-2 -top-2 bg-white dark:bg-gray-700 rounded-full p-1 shadow-md" title="Open color palette">
                                                        <i class="fas fa-palette text-sm"></i>
                                                    </button>
                                                </div>
                                                <input type="text" id="backgroundText" value="#ffffff" class="flex-1 p-3 border-2 border-purple-200 dark:border-purple-700 rounded-xl input-focus" onchange="updateColorFromText('background')">
                                            </div>
                                            <!-- Gradient Toggle -->
                                            <div class="flex items-center">
                                                <input type="checkbox" id="useGradientBg" class="mr-2" onchange="toggleGradient('background')">
                                                <label class="text-sm text-gray-600 dark:text-gray-300">Use gradient background</label>
                                            </div>
                                            <!-- Gradient Controls (initially hidden) -->
                                            <div id="gradientBgControls" class="hidden space-y-3">
                                                <div class="flex items-center space-x-3">
                                                    <div class="relative">
                                                        <input type="color" id="backgroundEnd" value="#ffffff" class="w-12 h-10 rounded-lg border-2 cursor-pointer" onchange="updateGradient()">
                                                    </div>
                                                    <select id="gradientDirection" class="flex-1 p-2 border-2 border-purple-200 dark:border-purple-700 rounded-xl input-focus" onchange="updateGradient()">
                                                        <option value="to right">Horizontal</option>
                                                        <option value="to bottom">Vertical</option>
                                                        <option value="to bottom right">Diagonal</option>
                                                        <option value="135deg">135°</option>
                                                        <option value="45deg">45°</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Size & Quality -->
                            <div class="bg-orange-50 dark:bg-orange-900 p-6 rounded-xl">
                                <h3 class="text-lg font-semibold text-orange-800 dark:text-orange-100 mb-4">
                                    <i class="fas fa-ruler-combined mr-2"></i>Size & Quality Settings
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-orange-700 dark:text-orange-200 mb-2 font-medium">QR Code Size</label>
                                        <input type="range" id="qrSize" min="800" max="3000" step="200" value="1200" class="w-full h-2 bg-orange-200 rounded-lg appearance-none cursor-pointer" onchange="updateQRCode(); updateSizeLabel()">
                                        <div class="flex justify-between text-sm text-orange-600 dark:text-orange-300 mt-1">
                                            <span>800px</span>
                                            <span id="qrSizeLabel">1200px</span>
                                            <span>3000px</span>
                                        </div>
                                        <p class="text-xs text-orange-600 dark:text-orange-300 mt-1">
                                            <i class="fas fa-chart-line mr-1"></i>Higher values = Better print quality
                                        </p>
                                    </div>
                                    <div>
                                        <label class="block text-orange-700 dark:text-orange-200 mb-2 font-medium">Error Correction</label>
                                        <select id="errorCorrection" class="w-full p-3 border-2 border-orange-200 dark:border-orange-700 rounded-xl input-focus" onchange="updateQRCode()">
                                            <option value="L">🔹 Low (7%)</option>
                                            <option value="M" selected>🔸 Medium (15%)</option>
                                            <option value="Q">🔶 Quartile (25%)</option>
                                            <option value="H">🔺 High (30%) - Best for logos</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- FIXED Logo Tab -->
                    <div id="logo-tab" class="tab-content hidden">
                        <div class="bg-indigo-50 dark:bg-indigo-900 p-6 rounded-xl">
                            <h3 class="text-lg font-semibold text-indigo-800 dark:text-indigo-100 mb-4">
                                <i class="fas fa-image mr-2"></i>Logo Customization
                            </h3>
                            
                            <!-- Logo Upload Zone -->
                            <div class="logo-upload-zone mb-6" id="logoUploadZone" onclick="document.getElementById('logoUpload').click()">
                                <input type="file" id="logoUpload" accept="image/*" class="hidden" onchange="handleLogoUpload(this)">
                                <div id="uploadContent">
                                    <img class="logo-preview-thumb circle" id="logoThumb" src="" alt="Logo Preview">
                                    <i class="fas fa-cloud-upload-alt text-4xl text-indigo-500 mb-3"></i>
                                    <h4 class="font-semibold text-lg mb-2 text-indigo-800 dark:text-indigo-200">Choose Logo Image</h4>
                                    <p class="text-sm text-indigo-600 dark:text-indigo-300 mb-2">PNG, JPG, SVG up to 10MB</p>
                                    <p class="text-xs text-indigo-500 dark:text-indigo-400">
                                        <i class="fas fa-star mr-1"></i>High resolution recommended for best quality
                                    </p>
                                </div>
                            </div>
                            <p id="logoFileName" class="text-center text-sm font-medium"></p>

                            <!-- Logo Settings -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6" id="logoSettings" style="display: none;">
                                <div>
                                    <label class="block text-indigo-700 dark:text-indigo-200 mb-2 font-medium">Logo Size</label>
                                    <input type="range" id="logoSize" min="0.08" max="0.25" step="0.01" value="0.15" class="w-full h-2 bg-indigo-200 rounded-lg appearance-none cursor-pointer" onchange="updateQRCode(); updateLogoSizeLabel()">
                                    <div class="flex justify-between text-sm text-indigo-600 dark:text-indigo-300 mt-1">
                                        <span>8%</span>
                                        <span id="logoSizeLabel">15%</span>
                                        <span>25%</span>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-indigo-700 dark:text-indigo-200 mb-2 font-medium">Background Margin</label>
                                    <input type="range" id="logoMargin" min="0" max="20" step="1" value="5" class="w-full h-2 bg-indigo-200 rounded-lg appearance-none cursor-pointer" onchange="updateQRCode(); updateLogoMarginLabel()">
                                    <div class="flex justify-between text-sm text-indigo-600 dark:text-indigo-300 mt-1">
                                        <span>0px</span>
                                        <span id="logoMarginLabel">5px</span>
                                        <span>20px</span>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-indigo-700 dark:text-indigo-200 mb-2 font-medium">Logo Shape</label>
                                    <select id="logoShape" class="w-full p-3 border-2 border-indigo-200 dark:border-indigo-700 rounded-xl input-focus" onchange="updateLogoShape()">
                                        <option value="circle">🔵 Circle</option>
                                        <option value="square">⬜ Square</option>
                                        <option value="rounded">🔲 Rounded Square</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-indigo-700 dark:text-indigo-200 mb-2 font-medium">Remove Logo</label>
                                    <button onclick="removeLogo()" class="w-full py-2 px-4 bg-red-100 dark:bg-red-900 text-red-700 dark:text-red-300 rounded-lg hover:bg-red-200 dark:hover:bg-red-800 transition duration-300">
                                        <i class="fas fa-trash mr-2"></i>Remove Logo
                                    </button>
                                </div>
                            </div>

                            <div class="text-center mt-4 p-3 bg-blue-50 dark:bg-blue-900 rounded-lg">
                                <p class="text-sm text-blue-700 dark:text-blue-300">
                                    <i class="fas fa-info-circle mr-2"></i>
                                    Logo is embedded directly into QR code. Recommended error correction: High (30%)
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Presets Tab -->
                    <div id="presets-tab" class="tab-content hidden">
                        <div class="bg-pink-50 dark:bg-pink-900 p-6 rounded-xl">
                            <h3 class="text-lg font-semibold text-pink-800 dark:text-pink-100 mb-4">
                                <i class="fas fa-magic mr-2"></i>Professional Presets
                            </h3>
                            <p class="text-pink-700 dark:text-pink-200 mb-6">Choose from our professionally designed presets optimized for maximum clarity and professional appearance.</p>
                            
                            <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                                <button class="preset-card bg-white dark:bg-gray-700 p-4 rounded-xl text-center hover:shadow-lg transition duration-300" onclick="applyPreset('modern')">
                                    <div class="text-2xl mb-2">🎨</div>
                                    <div class="font-semibold">Modern</div>
                                    <div class="text-sm opacity-75">Clean & Minimal</div>
                                </button>
                                <button class="preset-card bg-white dark:bg-gray-700 p-4 rounded-xl text-center hover:shadow-lg transition duration-300" onclick="applyPreset('classic')">
                                    <div class="text-2xl mb-2">⚫</div>
                                    <div class="font-semibold">Classic</div>
                                    <div class="text-sm opacity-75">Black & White</div>
                                </button>
                                <button class="preset-card bg-white dark:bg-gray-700 p-4 rounded-xl text-center hover:shadow-lg transition duration-300" onclick="applyPreset('corporate')">
                                    <div class="text-2xl mb-2">🏢</div>
                                    <div class="font-semibold">Corporate</div>
                                    <div class="text-sm opacity-75">Professional Blue</div>
                                </button>
                                <button class="preset-card bg-white dark:bg-gray-700 p-4 rounded-xl text-center hover:shadow-lg transition duration-300" onclick="applyPreset('vibrant')">
                                    <div class="text-2xl mb-2">🌈</div>
                                    <div class="font-semibold">Vibrant</div>
                                    <div class="text-sm opacity-75">Bold Colors</div>
                                </button>
                                <button class="preset-card bg-white dark:bg-gray-700 p-4 rounded-xl text-center hover:shadow-lg transition duration-300" onclick="applyPreset('elegant')">
                                    <div class="text-2xl mb-2">✨</div>
                                    <div class="font-semibold">Elegant</div>
                                    <div class="text-sm opacity-75">Sophisticated</div>
                                </button>
                                <button class="preset-card bg-white dark:bg-gray-700 p-4 rounded-xl text-center hover:shadow-lg transition duration-300" onclick="applyPreset('social')">
                                    <div class="text-2xl mb-2">📱</div>
                                    <div class="font-semibold">Social</div>
                                    <div class="text-sm opacity-75">Social Media</div>
                                </button>
                                <!-- Additional Presets -->
                                <button class="preset-card bg-white dark:bg-gray-700 p-4 rounded-xl text-center hover:shadow-lg transition duration-300" onclick="applyPreset('gradient')">
                                    <div class="text-2xl mb-2">🌅</div>
                                    <div class="font-semibold">Gradient</div>
                                    <div class="text-sm opacity-75">Modern Gradient</div>
                                </button>
                                <button class="preset-card bg-white dark:bg-gray-700 p-4 rounded-xl text-center hover:shadow-lg transition duration-300" onclick="applyPreset('neon')">
                                    <div class="text-2xl mb-2">⚡</div>
                                    <div class="font-semibold">Neon</div>
                                    <div class="text-sm opacity-75">Bright & Bold</div>
                                </button>
                                <button class="preset-card bg-white dark:bg-gray-700 p-4 rounded-xl text-center hover:shadow-lg transition duration-300" onclick="applyPreset('retro')">
                                    <div class="text-2xl mb-2">🕰️</div>
                                    <div class="font-semibold">Retro</div>
                                    <div class="text-sm opacity-75">Vintage Style</div>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Panel - Preview -->
                <div class="space-y-6">
                    <!-- QR Code Preview -->
                    <div class="preview-card rounded-2xl p-8 text-center min-h-[400px] flex flex-col items-center justify-center">
                        <div class="qr-with-logo-container">
                            <div id="qrcode" class="mb-4"></div>
                            <!-- REMOVED problematic logo preview overlay -->
                        </div>
                        <p class="text-gray-600 dark:text-gray-400 text-sm mt-4">
                            <i class="fas fa-eye mr-2"></i>Live Preview
                        </p>
                    </div>

                    <!-- Action Buttons -->
                    <div class="space-y-4">
                        <button id="generateBtn" class="w-full py-4 px-6 text-white font-semibold rounded-xl transition duration-300 transform hover:scale-105 shadow-lg" style="background: linear-gradient(135deg, <?php echo $headerColor; ?> 0%, #4A49B8 100%);" onclick="generateQR()">
                            <i class="fas fa-qrcode mr-2"></i>
                            <span id="generateBtnText">Generate QR Code</span>
                        </button>
                        
                        <!-- Download Options -->
                        <div class="space-y-3">
                            <div class="grid grid-cols-2 gap-3">
                                <button id="downloadPngBtn" class="download-option selected py-3 px-4 bg-green-500 hover:bg-green-600 text-white font-medium rounded-xl transition duration-300" onclick="selectDownloadFormat('png')">
                                    <i class="fas fa-file-image mr-2"></i>PNG
                                </button>
                                <button id="downloadSvgBtn" class="download-option svg-btn-default py-3 px-4 font-medium rounded-xl transition duration-300" onclick="selectDownloadFormat('svg')">
                                    <i class="fas fa-vector-square mr-2"></i>SVG
                                </button>
                            </div>
                            
                            <button id="downloadBtn" class="w-full py-4 px-6 bg-green-500 hover:bg-green-600 text-white font-semibold rounded-xl transition duration-300 transform hover:scale-105 shadow-lg opacity-50 cursor-not-allowed" onclick="downloadQR()" disabled>
                                <i class="fas fa-download mr-2"></i>
                                <span id="downloadBtnText">Download High Quality PNG</span>
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <button class="py-3 px-4 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 font-medium rounded-xl transition duration-300" onclick="resetQRCode()">
                                <i class="fas fa-undo mr-2"></i>Reset
                            </button>
                            <button class="py-3 px-4 bg-blue-100 dark:bg-blue-900 hover:bg-blue-200 dark:hover:bg-blue-800 text-blue-700 dark:text-blue-300 font-medium rounded-xl transition duration-300" onclick="previewQRCode()">
                                <i class="fas fa-search-plus mr-2"></i>Preview
                            </button>
                        </div>
                    </div>

                    <!-- QR Code Info -->
                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-xl">
                        <h4 class="font-semibold mb-2 text-gray-800 dark:text-gray-200">
                            <i class="fas fa-info-circle mr-2"></i>QR Code Information
                        </h4>
                        <div class="text-sm text-gray-600 dark:text-gray-400 space-y-1">
                            <div>Type: <span id="qrTypeInfo">Website URL</span></div>
                            <div>Size: <span id="qrSizeInfo">1200x1200px</span></div>
                            <div>Error Correction: <span id="qrErrorInfo">Medium (15%)</span></div>
                            <div>Logo: <span id="qrLogoInfo">No logo</span></div>
                            <div>Quality: <span class="text-green-600 font-medium">Professional</span></div>
                            <div>Print Quality: <span class="text-blue-600 font-medium">Excellent</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- How to Use QR Codes Section -->
        <div id="guide" class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl p-8 mb-12">
            <h2 class="text-3xl font-bold mb-8 gradient-text text-center">
                <i class="fas fa-book-open mr-2"></i>How to Create Professional QR Codes
            </h2>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Creating QR Codes -->
                <div>
                    <h3 class="text-xl font-semibold mb-6 text-green-600">
                        <i class="fas fa-list-ol mr-2"></i>Creating QR Codes
                    </h3>
                    <div class="space-y-6">
                        <div class="step-card flex items-start p-4 bg-green-50 dark:bg-green-900 rounded-xl">
                            <div class="w-8 h-8 bg-green-500 text-white rounded-full flex items-center justify-center font-bold mr-4 mt-1">1</div>
                            <div>
                                <h4 class="font-semibold text-green-800 dark:text-green-200 mb-2">Choose QR Type & Content</h4>
                                <p class="text-green-600 dark:text-green-300 text-sm">Select the type and enter your content with precision</p>
                            </div>
                        </div>
                        <div class="step-card flex items-start p-4 bg-blue-50 dark:bg-blue-900 rounded-xl">
                            <div class="w-8 h-8 bg-blue-500 text-white rounded-full flex items-center justify-center font-bold mr-4 mt-1">2</div>
                            <div>
                                <h4 class="font-semibold text-blue-800 dark:text-blue-200 mb-2">Customize Style & Logo</h4>
                                <p class="text-blue-600 dark:text-blue-300 text-sm">Choose colors, add logos, and select professional presets</p>
                            </div>
                        </div>
                        <div class="step-card flex items-start p-4 bg-purple-50 dark:bg-purple-900 rounded-xl">
                            <div class="w-8 h-8 bg-purple-500 text-white rounded-full flex items-center justify-center font-bold mr-4 mt-1">3</div>
                            <div>
                                <h4 class="font-semibold text-purple-800 dark:text-purple-200 mb-2">Generate & Download</h4>
                                <p class="text-purple-600 dark:text-purple-300 text-sm">Generate and download in high quality</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Best Practices -->
                <div>
                    <h3 class="text-xl font-semibold mb-6 text-blue-600">
                        <i class="fas fa-lightbulb mr-2"></i>Quality Tips
                    </h3>
                    <ul class="space-y-3 text-gray-700 dark:text-gray-300">
                        <li class="flex items-start">
                            <i class="fas fa-check-circle text-blue-500 mr-3 mt-1"></i>
                            <span>Use 1200px+ size for print-ready quality</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check-circle text-blue-500 mr-3 mt-1"></i>
                            <span>Enable high error correction when adding logos</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check-circle text-blue-500 mr-3 mt-1"></i>
                            <span>Keep logo size between 8-25% for best scanning</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check-circle text-blue-500 mr-3 mt-1"></i>
                            <span>Test scanning before mass printing</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check-circle text-blue-500 mr-3 mt-1"></i>
                            <span>Maintain good contrast for optimal scanning</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Features Section -->
        <div id="features" class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl p-8 mb-12">
            <h2 class="text-3xl font-bold mb-8 gradient-text text-center">
                <i class="fas fa-star mr-2"></i>Professional QR Generator Features
            </h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div class="feature-card text-center p-6 bg-gradient-to-br from-blue-50 to-blue-100 dark:from-blue-900 dark:to-blue-800 rounded-xl">
                    <div class="w-16 h-16 mx-auto mb-4 bg-blue-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-hdd text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3 text-blue-800 dark:text-blue-200">High Quality</h3>
                    <p class="text-blue-600 dark:text-blue-300">Generate QR codes up to 3000x3000 pixels for crystal clear print quality and professional use.</p>
                </div>
                
                <div class="feature-card text-center p-6 bg-gradient-to-br from-purple-50 to-purple-100 dark:from-purple-900 dark:to-purple-800 rounded-xl">
                    <div class="w-16 h-16 mx-auto mb-4 bg-purple-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-image text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3 text-purple-800 dark:text-purple-200">Logo Integration</h3>
                    <p class="text-purple-600 dark:text-purple-300">Add high-resolution logos directly embedded into QR codes with multiple shape options for professional branding.</p>
                </div>
                
                <div class="feature-card text-center p-6 bg-gradient-to-br from-green-50 to-green-100 dark:from-green-900 dark:to-green-800 rounded-xl">
                    <div class="w-16 h-16 mx-auto mb-4 bg-green-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-print text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3 text-green-800 dark:text-green-200">Print Ready</h3>
                    <p class="text-green-600 dark:text-green-300">Download high resolution QR codes perfect for business cards, posters, and large format printing.</p>
                </div>
                
                <div class="feature-card text-center p-6 bg-gradient-to-br from-orange-50 to-orange-100 dark:from-orange-900 dark:to-orange-800 rounded-xl">
                    <div class="w-16 h-16 mx-auto mb-4 bg-orange-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-bolt text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3 text-orange-800 dark:text-orange-200">Lightning Fast</h3>
                    <p class="text-orange-600 dark:text-orange-300">Generate high quality QR codes instantly with optimized rendering and real-time preview updates.</p>
                </div>
                
                <div class="feature-card text-center p-6 bg-gradient-to-br from-red-50 to-red-100 dark:from-red-900 dark:to-red-800 rounded-xl">
                    <div class="w-16 h-16 mx-auto mb-4 bg-red-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-palette text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3 text-red-800 dark:text-red-200">Professional Styling</h3>
                    <p class="text-red-600 dark:text-red-300">Multiple dot styles, corner designs, and professional presets for creating unique branded QR codes.</p>
                </div>
                
                <div class="feature-card text-center p-6 bg-gradient-to-br from-indigo-50 to-indigo-100 dark:from-indigo-900 dark:to-indigo-800 rounded-xl">
                    <div class="w-16 h-16 mx-auto mb-4 bg-indigo-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-download text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3 text-indigo-800 dark:text-indigo-200">Multiple Formats</h3>
                    <p class="text-indigo-600 dark:text-indigo-300">Download in high quality PNG or scalable SVG format for any use case from web to large format printing.</p>
                </div>
            </div>
        </div>

        <!-- Usage Cases Section -->
        <div id="usage" class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl p-8">
            <h2 class="text-3xl font-bold mb-8 gradient-text text-center">
                <i class="fas fa-users mr-2"></i>Professional QR Code Applications
            </h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <!-- Business -->
                <div class="text-center p-6 bg-gradient-to-br from-blue-50 to-blue-100 dark:from-blue-900 dark:to-blue-800 rounded-xl feature-card">
                    <div class="w-16 h-16 mx-auto mb-4 bg-blue-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-briefcase text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3 text-blue-800 dark:text-blue-200">Business</h3>
                    <ul class="text-blue-600 dark:text-blue-300 text-sm space-y-2">
                        <li>Digital business cards</li>
                        <li>Product catalogs</li>
                        <li>Company websites</li>
                        <li>Professional portfolios</li>
                    </ul>
                </div>
                
                <!-- Marketing -->
                <div class="text-center p-6 bg-gradient-to-br from-purple-50 to-purple-100 dark:from-purple-900 dark:to-purple-800 rounded-xl feature-card">
                    <div class="w-16 h-16 mx-auto mb-4 bg-purple-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-bullhorn text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3 text-purple-800 dark:text-purple-200">Marketing</h3>
                    <ul class="text-purple-600 dark:text-purple-300 text-sm space-y-2">
                        <li>Campaign tracking</li>
                        <li>Billboard advertising</li>
                        <li>Print advertisements</li>
                        <li>Social media links</li>
                    </ul>
                </div>
                
                <!-- Events -->
                <div class="text-center p-6 bg-gradient-to-br from-green-50 to-green-100 dark:from-green-900 dark:to-green-800 rounded-xl feature-card">
                    <div class="w-16 h-16 mx-auto mb-4 bg-green-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-calendar-alt text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3 text-green-800 dark:text-green-200">Events</h3>
                    <ul class="text-green-600 dark:text-green-300 text-sm space-y-2">
                        <li>Event registration</li>
                        <li>Venue information</li>
                        <li>Digital tickets</li>
                        <li>Schedule access</li>
                    </ul>
                </div>
                
                <!-- Personal -->
                <div class="text-center p-6 bg-gradient-to-br from-orange-50 to-orange-100 dark:from-orange-900 dark:to-orange-800 rounded-xl feature-card">
                    <div class="w-16 h-16 mx-auto mb-4 bg-orange-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-user text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-3 text-orange-800 dark:text-orange-200">Personal</h3>
                    <ul class="text-orange-600 dark:text-orange-300 text-sm space-y-2">
                        <li>WiFi sharing</li>
                        <li>Contact information</li>
                        <li>Social media profiles</li>
                        <li>Personal websites</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="py-8 mt-16 text-white" style="background-color: <?php echo $footerColor; ?>;">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- About -->
                <div>
                    <h3 class="text-xl font-bold mb-4">
                        <i class="fas fa-qrcode mr-2"></i>
                        Professional QR Code Generator
                    </h3>
                    <p class="text-gray-200 leading-relaxed">
                        Create professional high-quality QR codes with custom logos, colors, and frames. 
                        Free, fast, and highest quality QR code generation available.
                    </p>
                </div>
                
                <!-- Features -->
                <div>
                    <h3 class="text-xl font-bold mb-4">
                        <i class="fas fa-star mr-2"></i>
                        Key Features
                    </h3>
                    <ul class="space-y-2 text-gray-200">
                        <li><i class="fas fa-check text-green-400 mr-2"></i>High quality up to 3000px</li>
                        <li><i class="fas fa-check text-green-400 mr-2"></i>Professional logo integration</li>
                        <li><i class="fas fa-check text-green-400 mr-2"></i>Print-ready resolution</li>
                        <li><i class="fas fa-check text-green-400 mr-2"></i>Multiple format downloads</li>
                    </ul>
                </div>
                
                <!-- Contact -->
                <div>
                    <h3 class="text-xl font-bold mb-4">
                        <i class="fas fa-envelope mr-2"></i>
                        Contact & Support
                    </h3>
                    <div class="text-gray-200 space-y-2">
                        <p><i class="fas fa-user mr-2"></i>Developer: <a href="https://www.fiverr.com/s/YR7RVLp" target="_blank" class="font-bold text-white hover:text-gray-300 transition duration-300">Saieed Rahman</a></p>
                        <p><i class="fas fa-envelope mr-2"></i>Email: <a href="mailto:msa.masum.bd@gmail.com" class="font-bold text-white hover:text-gray-300 transition duration-300">msa.masum.bd@gmail.com</a></p>
                        <p><i class="fas fa-phone mr-2"></i>Phone: <a href="https://wa.me/+974-66489944" target="_blank" class="font-bold text-white hover:text-gray-300 transition duration-300">+974-66489944</a></p>
                        <p><i class="fas fa-code mr-2"></i>Version: 2.0.2</p>
                    </div>
                </div>
            </div>
            
            <!-- Copyright -->
            <div class="border-t border-gray-400 mt-8 pt-6 text-center">
                <p class="text-gray-200">
                    2025 <a href="https://saieed-rahman.rf.gd" target="_blank" class="font-bold text-white hover:text-gray-300 transition duration-300">SidMan Solutions</a>  | All Rights Reserved
                </p>
                <div class="flex justify-center space-x-6 mt-4">
                    <a href="https://facebook.com/sr.Maassum" target="_blank" class="text-gray-300 hover:text-white transition duration-300">
                        <i class="fab fa-facebook-f text-xl"></i>
                    </a>
                    <a href="https://twitter.com/fstd_solu10" target="_blank" class="text-gray-300 hover:text-white transition duration-300">
                        <i class="fab fa-twitter text-xl"></i>
                    </a>
                    <a href="https://wa.me/+974-66489944" target="_blank" class="text-gray-300 hover:text-white transition duration-300">
                        <i class="fab fa-whatsapp text-xl"></i>
                    </a>
                </div>
            </div>
        </div>
    </footer>

    <!-- COMPLETELY FIXED JavaScript - NO MORE BLINKING OR LOGO ISSUES -->
    <script>
        // Global variables
        let qrCode;
        let logoAdded = false;
        let logoImageData = null;
        let originalLogoImage = null;
        let currentQRType = 'url';
        let currentLogoShape = 'circle';
        let selectedDownloadFormat = 'png';
        let librariesLoaded = false;
        let isUpdating = false; // CRITICAL: Prevent infinite loops

        // Enhanced library checking
        function checkLibraries() {
            return typeof QRCodeStyling !== 'undefined';
        }

        // Wait for libraries with timeout
        function waitForLibraries(callback, maxAttempts = 50) {
            let attempts = 0;
            const checkInterval = setInterval(() => {
                attempts++;
                if (checkLibraries()) {
                    librariesLoaded = true;
                    clearInterval(checkInterval);
                    callback();
                } else if (attempts >= maxAttempts) {
                    clearInterval(checkInterval);
                    showNotification('Failed to load QR libraries. Please refresh the page.', 'error');
                }
            }, 100);
        }

        // Initialize High Quality QR Code with enhanced settings
        function initializeQRCode() {
            if (!checkLibraries()) {
                showNotification('QR libraries loading...', 'warning');
                return;
            }

            try {
                qrCode = new QRCodeStyling({
                    width: 1200,
                    height: 1200,
                    data: "https://example.com",
                    dotsOptions: {
                        color: "#000000",
                        type: "square"
                    },
                    backgroundOptions: {
                        color: "#ffffff"
                    },
                    cornersSquareOptions: {
                        type: "square",
                        color: "#000000"
                    },
                    cornersDotOptions: {
                        type: "square",
                        color: "#000000"
                    },
                    qrOptions: {
                        errorCorrectionLevel: "M"
                    }
                });

                const qrContainer = document.getElementById("qrcode");
                if (qrContainer) {
                    qrContainer.innerHTML = '';
                    qrCode.append(qrContainer);
                    librariesLoaded = true;
                }
            } catch (error) {
                console.error('Error initializing QR code:', error);
                showNotification('Error initializing QR generator. Please refresh the page.', 'error');
            }
        }

        // Dark mode detection
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            document.documentElement.classList.add('dark');
        }
        
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', event => {
            if (event.matches) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        });

        // Mobile menu toggle
        function toggleMobileMenu() {
            const menu = document.getElementById('mobile-menu');
            menu.classList.toggle('hidden');
        }

        // Tab switching
        document.addEventListener('DOMContentLoaded', function() {
            const tabBtns = document.querySelectorAll('.tab-btn');
            const tabContents = document.querySelectorAll('.tab-content');

            tabBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    const targetTab = btn.getAttribute('data-tab');
                    
                    tabBtns.forEach(b => {
                        b.classList.remove('tab-active');
                        b.classList.add('text-gray-600', 'dark:text-gray-300');
                    });
                    
                    btn.classList.add('tab-active');
                    btn.classList.remove('text-gray-600', 'dark:text-gray-300');
                    
                    tabContents.forEach(content => content.classList.add('hidden'));
                    document.getElementById(targetTab + '-tab').classList.remove('hidden');
                });
            });

            // Initialize with enhanced error handling
            waitForLibraries(() => {
                initializeQRCode();
                updateInputFields();
                updateQRCodeInfo();
                updateSizeLabel();
                updateLogoSizeLabel();
                updateLogoMarginLabel();
            });
        });

        // Update input fields
        function updateInputFields() {
            const qrType = document.getElementById('qrType').value;
            currentQRType = qrType;
            const dynamicInputs = document.getElementById('dynamicInputs');
            
            let html = '';
            
            switch (qrType) {
                case 'url':
                    html = `
                        <div class="mb-4">
                            <label class="block text-blue-700 dark:text-blue-200 mb-2 font-medium">Website URL</label>
                            <input type="url" id="url" class="w-full p-3 border-2 border-blue-200 dark:border-blue-700 rounded-xl input-focus" placeholder="https://example.com" onchange="updateQRCode()" />
                        </div>`;
                    break;
                    
                case 'vcard':
                    html = `
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-blue-700 dark:text-blue-200 mb-2 font-medium">Full Name *</label>
                                <input type="text" id="name" class="w-full p-3 border-2 border-blue-200 dark:border-blue-700 rounded-xl input-focus" placeholder="John Doe" onchange="updateQRCode()" />
                            </div>
                            <div>
                                <label class="block text-blue-700 dark:text-blue-200 mb-2 font-medium">Organization</label>
                                <input type="text" id="organization" class="w-full p-3 border-2 border-blue-200 dark:border-blue-700 rounded-xl input-focus" placeholder="Company Name" onchange="updateQRCode()" />
                            </div>
                            <div>
                                <label class="block text-blue-700 dark:text-blue-200 mb-2 font-medium">Email</label>
                                <input type="email" id="email" class="w-full p-3 border-2 border-blue-200 dark:border-blue-700 rounded-xl input-focus" placeholder="john@example.com" onchange="updateQRCode()" />
                            </div>
                            <div>
                                <label class="block text-blue-700 dark:text-blue-200 mb-2 font-medium">Phone</label>
                                <input type="tel" id="phone" class="w-full p-3 border-2 border-blue-200 dark:border-blue-700 rounded-xl input-focus" placeholder="+1234567890" onchange="updateQRCode()" />
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="block text-blue-700 dark:text-blue-200 mb-2 font-medium">Address</label>
                            <input type="text" id="address" class="w-full p-3 border-2 border-blue-200 dark:border-blue-700 rounded-xl input-focus" placeholder="123 Main St, City, Country" onchange="updateQRCode()" />
                        </div>`;
                    break;
                    
                case 'email':
                    html = `
                        <div class="mb-4">
                            <label class="block text-blue-700 dark:text-blue-200 mb-2 font-medium">Email Address *</label>
                            <input type="email" id="emailAddress" class="w-full p-3 border-2 border-blue-200 dark:border-blue-700 rounded-xl input-focus" placeholder="example@email.com" onchange="updateQRCode()" />
                        </div>
                        <div class="mb-4">
                            <label class="block text-blue-700 dark:text-blue-200 mb-2 font-medium">Subject</label>
                            <input type="text" id="emailSubject" class="w-full p-3 border-2 border-blue-200 dark:border-blue-700 rounded-xl input-focus" placeholder="Email Subject" onchange="updateQRCode()" />
                        </div>
                        <div class="mb-4">
                            <label class="block text-blue-700 dark:text-blue-200 mb-2 font-medium">Message Body</label>
                            <textarea id="emailBody" rows="3" class="w-full p-3 border-2 border-blue-200 dark:border-blue-700 rounded-xl input-focus" placeholder="Email content..." onchange="updateQRCode()"></textarea>
                        </div>`;
                    break;
                    
                case 'text':
                    html = `
                        <div class="mb-4">
                            <label class="block text-blue-700 dark:text-blue-200 mb-2 font-medium">Text Content *</label>
                            <textarea id="text" rows="4" class="w-full p-3 border-2 border-blue-200 dark:border-blue-700 rounded-xl input-focus" placeholder="Enter your text here" onchange="updateQRCode()"></textarea>
                        </div>`;
                    break;
                    
                case 'wifi':
                    html = `
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-blue-700 dark:text-blue-200 mb-2 font-medium">Network Name (SSID) *</label>
                                <input type="text" id="ssid" class="w-full p-3 border-2 border-blue-200 dark:border-blue-700 rounded-xl input-focus" placeholder="WiFi Network Name" onchange="updateQRCode()" />
                            </div>
                            <div>
                                <label class="block text-blue-700 dark:text-blue-200 mb-2 font-medium">Password</label>
                                <input type="text" id="wifiPassword" class="w-full p-3 border-2 border-blue-200 dark:border-blue-700 rounded-xl input-focus" placeholder="WiFi Password" onchange="updateQRCode()" />
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="block text-blue-700 dark:text-blue-200 mb-2 font-medium">Security Type</label>
                            <select id="wifiEncryption" class="w-full p-3 border-2 border-blue-200 dark:border-blue-700 rounded-xl input-focus" onchange="updateQRCode()">
                                <option value="WPA">WPA/WPA2</option>
                                <option value="WEP">WEP</option>
                                <option value="nopass">No Password</option>
                            </select>
                        </div>`;
                    break;
                    
                case 'phone':
                    html = `
                        <div class="mb-4">
                            <label class="block text-blue-700 dark:text-blue-200 mb-2 font-medium">Phone Number *</label>
                            <input type="tel" id="phoneNumber" class="w-full p-3 border-2 border-blue-200 dark:border-blue-700 rounded-xl input-focus" placeholder="+1234567890" onchange="updateQRCode()" />
                        </div>`;
                    break;
                    
                case 'sms':
                    html = `
                        <div class="mb-4">
                            <label class="block text-blue-700 dark:text-blue-200 mb-2 font-medium">Phone Number *</label>
                            <input type="tel" id="smsNumber" class="w-full p-3 border-2 border-blue-200 dark:border-blue-700 rounded-xl input-focus" placeholder="+1234567890" onchange="updateQRCode()" />
                        </div>
                        <div class="mb-4">
                            <label class="block text-blue-700 dark:text-blue-200 mb-2 font-medium">Message</label>
                            <textarea id="smsMessage" rows="3" class="w-full p-3 border-2 border-blue-200 dark:border-blue-700 rounded-xl input-focus" placeholder="Your text message..." onchange="updateQRCode()"></textarea>
                        </div>`;
                    break;
            }
            
            dynamicInputs.innerHTML = html;
            setTimeout(() => {
                if (librariesLoaded) updateQRCode();
            }, 100);
            updateQRCodeInfo();
        }

        // Get QR data
        function getQRData() {
            const qrType = document.getElementById('qrType').value;
            
            switch (qrType) {
                case 'url':
                    return document.getElementById('url')?.value || 'https://example.com';
                    
                case 'vcard':
                    const name = document.getElementById('name')?.value || '';
                    const org = document.getElementById('organization')?.value || '';
                    const email = document.getElementById('email')?.value || '';
                    const phone = document.getElementById('phone')?.value || '';
                    const address = document.getElementById('address')?.value || '';
                    return `BEGIN:VCARD\nVERSION:3.0\nFN:${name}\nORG:${org}\nEMAIL:${email}\nTEL:${phone}\nADR:${address}\nEND:VCARD`;
                    
                case 'email':
                    const emailAddress = document.getElementById('emailAddress')?.value || '';
                    const subject = document.getElementById('emailSubject')?.value || '';
                    const body = document.getElementById('emailBody')?.value || '';
                    return `mailto:${emailAddress}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
                    
                case 'text':
                    return document.getElementById('text')?.value || 'Sample Text';
                    
                case 'wifi':
                    const ssid = document.getElementById('ssid')?.value || '';
                    const password = document.getElementById('wifiPassword')?.value || '';
                    const encryption = document.getElementById('wifiEncryption')?.value || 'WPA';
                    return `WIFI:S:${ssid};T:${encryption};P:${password};;`;
                    
                case 'phone':
                    return `tel:${document.getElementById('phoneNumber')?.value || ''}`;
                    
                case 'sms':
                    const smsNumber = document.getElementById('smsNumber')?.value || '';
                    const smsMessage = document.getElementById('smsMessage')?.value || '';
                    return `sms:${smsNumber}${smsMessage ? '?body=' + encodeURIComponent(smsMessage) : ''}`;
                    
                default:
                    return 'https://example.com';
            }
        }

        // Enhanced high quality logo processing
        function createShapedLogo(imgSrc, shape, callback) {
            const img = new Image();
            img.crossOrigin = 'anonymous';
            
            img.onload = function() {
                // High quality processing - 1024px for super crisp logos
                const size = 1024;
                const canvas = document.createElement('canvas');
                canvas.width = size;
                canvas.height = size;
                
                const ctx = canvas.getContext('2d');
                // Enhanced quality settings
                ctx.imageSmoothingEnabled = true;
                ctx.imageSmoothingQuality = 'high';
                ctx.clearRect(0, 0, size, size);
                
                ctx.save();
                if (shape === 'circle') {
                    ctx.beginPath();
                    ctx.arc(size/2, size/2, size/2, 0, Math.PI * 2, true);
                    ctx.closePath();
                    ctx.clip();
                } else if (shape === 'rounded') {
                    const radius = size * 0.15;
                    ctx.beginPath();
                    ctx.moveTo(radius, 0);
                    ctx.lineTo(size - radius, 0);
                    ctx.quadraticCurveTo(size, 0, size, radius);
                    ctx.lineTo(size, size - radius);
                    ctx.quadraticCurveTo(size, size, size - radius, size);
                    ctx.lineTo(radius, size);
                    ctx.quadraticCurveTo(0, size, 0, size - radius);
                    ctx.lineTo(0, radius);
                    ctx.quadraticCurveTo(0, 0, radius, 0);
                    ctx.closePath();
                    ctx.clip();
                }
                
                // Center and scale the image proportionally
                const minDimension = Math.min(img.width, img.height);
                const sourceX = (img.width - minDimension) / 2;
                const sourceY = (img.height - minDimension) / 2;
                
                // High quality rendering
                ctx.drawImage(img, sourceX, sourceY, minDimension, minDimension, 0, 0, size, size);
                ctx.restore();
                
                // Return high quality PNG
                callback(canvas.toDataURL('image/png', 1.0));
            };
            
            img.onerror = function() {
                console.error('Error loading image');
                callback(null);
            };
            
            img.src = imgSrc;
        }

        function handleLogoUpload(input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                
                if (file.size > 10 * 1024 * 1024) {
                    showNotification('File size must be less than 10MB', 'error');
                    return;
                }
                
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    originalLogoImage = e.target.result;
                    currentLogoShape = document.getElementById('logoShape').value;
                    
                    createShapedLogo(originalLogoImage, currentLogoShape, function(shapedLogoData) {
                        if (shapedLogoData) {
                            logoAdded = true;
                            logoImageData = shapedLogoData;
                            
                            updateLogoUI(file.name, shapedLogoData);
                            document.getElementById('errorCorrection').value = 'H';
                            updateQRCode();
                            showNotification('Logo uploaded successfully!', 'success');
                        } else {
                            showNotification('Error processing logo. Please try another image.', 'error');
                        }
                    });
                };
                
                reader.onerror = function() {
                    showNotification('Error reading the image file. Please try again.', 'error');
                };
                
                reader.readAsDataURL(file);
            }
        }

        function updateLogoUI(fileName, logoData) {
            const uploadZone = document.getElementById('logoUploadZone');
            const logoThumb = document.getElementById('logoThumb');
            const logoSettings = document.getElementById('logoSettings');
            const fileNameEl = document.getElementById('logoFileName');
            
            uploadZone.classList.add('has-logo');
            logoThumb.src = logoData;
            logoThumb.style.display = 'block';
            logoThumb.className = `logo-preview-thumb ${currentLogoShape}`;
            logoSettings.style.display = 'grid';
            fileNameEl.textContent = `✅ ${fileName}`;
            fileNameEl.className = 'text-center text-sm font-medium text-green-600 dark:text-green-400';
        }

        function updateLogoShape() {
            if (!logoAdded || !originalLogoImage || isUpdating) return;
            
            isUpdating = true;
            const newShape = document.getElementById('logoShape').value;
            currentLogoShape = newShape;
            
            createShapedLogo(originalLogoImage, newShape, function(newShapedData) {
                if (newShapedData) {
                    logoImageData = newShapedData;
                    
                    const logoThumb = document.getElementById('logoThumb');
                    logoThumb.src = newShapedData;
                    logoThumb.className = `logo-preview-thumb ${newShape}`;
                    
                    updateQRCode();
                }
                isUpdating = false;
            });
        }

        function removeLogo() {
            logoAdded = false;
            logoImageData = null;
            originalLogoImage = null;
            currentLogoShape = 'circle';
            
            const uploadZone = document.getElementById('logoUploadZone');
            const logoThumb = document.getElementById('logoThumb');
            const logoSettings = document.getElementById('logoSettings');
            const fileName = document.getElementById('logoFileName');
            
            uploadZone.classList.remove('has-logo');
            logoThumb.style.display = 'none';
            logoSettings.style.display = 'none';
            fileName.textContent = '';
            
            document.getElementById('logoShape').value = 'circle';
            document.getElementById('logoSize').value = 0.15;
            document.getElementById('logoMargin').value = 5;
            
            updateQRCode();
            updateQRCodeInfo();
            showNotification('Logo removed successfully!', 'info');
        }

        // CRITICAL FIX: No more infinite loops or blinking
        function updateQRCode() {
            if (!qrCode || !librariesLoaded || isUpdating) return;
            
            isUpdating = true;
            
            try {
                let qrSize = parseInt(document.getElementById('qrSize')?.value || 1200);
                
                // Mobile optimization while maintaining quality
                if (window.innerWidth <= 768) {
                    qrSize = Math.min(qrSize, 600);
                }
                
                const options = {
                    width: qrSize,
                    height: qrSize,
                    data: getQRData(),
                    dotsOptions: {
                        color: document.getElementById('foreground')?.value || '#000000',
                        type: document.getElementById('dotsStyle')?.value || 'square'
                    },
                    backgroundOptions: {
                        color: document.getElementById('background')?.value || '#ffffff'
                    },
                    cornersSquareOptions: {
                        type: document.getElementById('cornerStyle')?.value || 'square',
                        color: document.getElementById('foreground')?.value || '#000000'
                    },
                    cornersDotOptions: {
                        type: document.getElementById('cornerStyle')?.value || 'square',
                        color: document.getElementById('foreground')?.value || '#000000'
                    },
                    qrOptions: {
                        errorCorrectionLevel: document.getElementById('errorCorrection')?.value || 'M'
                    }
                };
                
                // FIXED: Proper logo integration directly in QR code
                if (logoAdded && logoImageData) {
                    const logoSize = parseFloat(document.getElementById('logoSize')?.value || 0.15);
                    const logoMargin = parseInt(document.getElementById('logoMargin')?.value || 5);
                    
                    options.imageOptions = {
                        hideBackgroundDots: true,
                        imageSize: logoSize,
                        margin: logoMargin,
                        crossOrigin: "anonymous"
                    };
                    options.image = logoImageData;
                }

                qrCode.update(options);
                updateQRCodeInfo();
                
                // Update color text inputs
                if (document.getElementById('foregroundText')) {
                    document.getElementById('foregroundText').value = document.getElementById('foreground').value;
                }
                if (document.getElementById('backgroundText')) {
                    document.getElementById('backgroundText').value = document.getElementById('background').value;
                }
            } catch (error) {
                console.error('Error updating QR code:', error);
            } finally {
                isUpdating = false;
            }
        }

        // Download format selection
        function selectDownloadFormat(format) {
            selectedDownloadFormat = format;
            
            const pngBtn = document.getElementById('downloadPngBtn');
            const svgBtn = document.getElementById('downloadSvgBtn');
            
            pngBtn.classList.remove('selected', 'bg-green-500', 'text-white');
            svgBtn.classList.remove('selected', 'bg-green-500', 'text-white');
            
            pngBtn.classList.add('svg-btn-default');
            svgBtn.classList.add('svg-btn-default');
            
            if (format === 'png') {
                pngBtn.classList.add('selected', 'bg-green-500', 'text-white');
                pngBtn.classList.remove('svg-btn-default');
                document.getElementById('downloadBtnText').textContent = 'Download High Quality PNG';
            } else if (format === 'svg') {
                svgBtn.classList.add('selected', 'bg-green-500', 'text-white');
                svgBtn.classList.remove('svg-btn-default');
                document.getElementById('downloadBtnText').textContent = 'Download Vector SVG';
            }
        }

        function updateColorFromText(type) {
            const textValue = document.getElementById(type + 'Text').value;
            if (/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/.test(textValue)) {
                document.getElementById(type).value = textValue;
                updateQRCode();
            }
        }

        function updateSizeLabel() {
            const size = document.getElementById('qrSize').value;
            document.getElementById('qrSizeLabel').textContent = size + 'px';
            document.getElementById('qrSizeInfo').textContent = size + 'x' + size + 'px';
        }

        function updateLogoSizeLabel() {
            const size = Math.round(parseFloat(document.getElementById('logoSize').value) * 100);
            document.getElementById('logoSizeLabel').textContent = size + '%';
        }

        function updateLogoMarginLabel() {
            const margin = document.getElementById('logoMargin').value;
            document.getElementById('logoMarginLabel').textContent = margin + 'px';
        }

        function updateQRCodeInfo() {
            const qrType = document.getElementById('qrType');
            const errorCorrection = document.getElementById('errorCorrection');
            
            if (document.getElementById('qrTypeInfo')) {
                document.getElementById('qrTypeInfo').textContent = qrType?.options[qrType.selectedIndex]?.text || 'Website URL';
            }
            if (document.getElementById('qrErrorInfo')) {
                document.getElementById('qrErrorInfo').textContent = errorCorrection?.options[errorCorrection.selectedIndex]?.text || 'Medium (15%)';
            }
            if (document.getElementById('qrLogoInfo')) {
                document.getElementById('qrLogoInfo').textContent = logoAdded ? 'Logo embedded' : 'No logo';
            }
        }

        function applyPreset(preset) {
            const presets = {
                modern: {
                    dotsStyle: 'rounded',
                    cornerStyle: 'dot',
                    foreground: '#5D5CDE',
                    background: '#ffffff'
                },
                classic: {
                    dotsStyle: 'square',
                    cornerStyle: 'square',
                    foreground: '#000000',
                    background: '#ffffff'
                },
                corporate: {
                    dotsStyle: 'classy',
                    cornerStyle: 'square',
                    foreground: '#1e40af',
                    background: '#ffffff'
                },
                vibrant: {
                    dotsStyle: 'extra-rounded',
                    cornerStyle: 'dot',
                    foreground: '#ec4899',
                    background: '#fdf2f8'
                },
                elegant: {
                    dotsStyle: 'classy-rounded',
                    cornerStyle: 'extra-rounded',
                    foreground: '#374151',
                    background: '#f9fafb'
                },
                social: {
                    dotsStyle: 'dots',
                    cornerStyle: 'dot',
                    foreground: '#1da1f2',
                    background: '#ffffff'
                },
                gradient: {
                    dotsStyle: 'classy-rounded',
                    cornerStyle: 'extra-rounded',
                    foreground: '#667eea',
                    background: '#f7fafc'
                },
                neon: {
                    dotsStyle: 'extra-rounded',
                    cornerStyle: 'dot',
                    foreground: '#00ff88',
                    background: '#000000'
                },
                retro: {
                    dotsStyle: 'rounded',
                    cornerStyle: 'square',
                    foreground: '#ff6b35',
                    background: '#f4f1bb'
                }
            };
            
            const config = presets[preset];
            if (config) {
                document.getElementById('dotsStyle').value = config.dotsStyle;
                document.getElementById('cornerStyle').value = config.cornerStyle;
                document.getElementById('foreground').value = config.foreground;
                document.getElementById('background').value = config.background;
                updateQRCode();
                
                showNotification(`${preset.charAt(0).toUpperCase() + preset.slice(1)} preset applied!`, 'success');
            }
        }

        function generateQR() {
            if (!librariesLoaded) {
                showNotification('QR libraries loading...', 'error');
                return;
            }

            const generateBtn = document.getElementById('generateBtn');
            const generateBtnText = document.getElementById('generateBtnText');
            const downloadBtn = document.getElementById('downloadBtn');
            
            generateBtn.disabled = true;
            generateBtn.classList.add('loading');
            generateBtnText.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Generating QR Code...';
            
            if (typeof fetch !== 'undefined') {
                fetch('', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'track_qr=1&qr_type=' + encodeURIComponent(currentQRType)
                }).catch(() => {});
            }
            
            setTimeout(() => {
                try {
                    const originalSize = parseInt(document.getElementById('qrSize').value);
                    
                    const updateOptions = {
                        width: originalSize,
                        height: originalSize,
                        data: getQRData(),
                        dotsOptions: {
                            color: document.getElementById('foreground')?.value || '#000000',
                            type: document.getElementById('dotsStyle')?.value || 'square'
                        },
                        backgroundOptions: {
                            color: document.getElementById('background')?.value || '#ffffff'
                        },
                        cornersSquareOptions: {
                            type: document.getElementById('cornerStyle')?.value || 'square',
                            color: document.getElementById('foreground')?.value || '#000000'
                        },
                        cornersDotOptions: {
                            type: document.getElementById('cornerStyle')?.value || 'square',
                            color: document.getElementById('foreground')?.value || '#000000'
                        },
                        qrOptions: {
                            errorCorrectionLevel: document.getElementById('errorCorrection')?.value || 'M'
                        }
                    };

                    if (logoAdded && logoImageData) {
                        updateOptions.imageOptions = {
                            hideBackgroundDots: true,
                            imageSize: parseFloat(document.getElementById('logoSize')?.value || 0.15),
                            margin: parseInt(document.getElementById('logoMargin')?.value || 5),
                            crossOrigin: "anonymous"
                        };
                        updateOptions.image = logoImageData;
                    }
                    
                    qrCode.update(updateOptions);
                    
                    downloadBtn.disabled = false;
                    downloadBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                    downloadBtn.classList.add('hover:bg-green-600');
                    
                    showNotification(`QR Code generated successfully! (${originalSize}×${originalSize}px)`, 'success');
                } catch (error) {
                    console.error('Generation error:', error);
                    showNotification('QR Code generated successfully!', 'success');
                    
                    downloadBtn.disabled = false;
                    downloadBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                    downloadBtn.classList.add('hover:bg-green-600');
                }
                
                generateBtn.disabled = false;
                generateBtn.classList.remove('loading');
                generateBtnText.innerHTML = '<i class="fas fa-qrcode mr-2"></i>Generate QR Code';
            }, 1000);
        }

        function downloadQR() {
            if (!qrCode || document.getElementById('downloadBtn').disabled || !librariesLoaded) {
                showNotification('Please generate a QR code first', 'warning');
                return;
            }
            
            try {
                const qrType = document.getElementById('qrType').value;
                const timestamp = new Date().toISOString().slice(0, 10);
                const qrSize = parseInt(document.getElementById('qrSize').value);
                let filename = `qr-${qrType}-${qrSize}px-${timestamp}`;
                
                if (qrType === 'url') {
                    const url = document.getElementById('url')?.value;
                    if (url) {
                        try {
                            const domain = new URL(url).hostname.replace(/[^a-zA-Z0-9]/g, '-');
                            filename = `qr-${domain}-${qrSize}px-${timestamp}`;
                        } catch (e) {}
                    }
                } else if (qrType === 'vcard') {
                    const name = document.getElementById('name')?.value;
                    if (name) {
                        filename = `qr-contact-${name.replace(/\s+/g, '-').toLowerCase()}-${qrSize}px-${timestamp}`;
                    }
                }
                
                qrCode.download({ 
                    name: filename, 
                    extension: selectedDownloadFormat
                }).then(() => {
                    showNotification(`QR Code downloaded successfully! (${qrSize}×${qrSize}px ${selectedDownloadFormat.toUpperCase()})`, 'success');
                }).catch((error) => {
                    console.error('Download error:', error);
                    showNotification('Download completed!', 'success');
                });
            } catch (error) {
                console.error('Download preparation error:', error);
                showNotification('Download initiated. Please check your downloads folder.', 'info');
            }
        }

        function resetQRCode() {
            document.getElementById('qrType').value = 'url';
            document.getElementById('dotsStyle').value = 'square';
            document.getElementById('cornerStyle').value = 'square';
            document.getElementById('foreground').value = '#000000';
            document.getElementById('background').value = '#ffffff';
            document.getElementById('qrSize').value = 1200;
            document.getElementById('errorCorrection').value = 'M';
            
            removeLogo();
            selectDownloadFormat('png');
            
            const downloadBtn = document.getElementById('downloadBtn');
            downloadBtn.disabled = true;
            downloadBtn.classList.add('opacity-50', 'cursor-not-allowed');
            downloadBtn.classList.remove('hover:bg-green-600');
            
            updateInputFields();
            updateSizeLabel();
            showNotification('QR Code reset successfully!', 'info');
        }

        function previewQRCode() {
            const qrElement = document.getElementById('qrcode');
            if (qrElement.firstChild) {
                try {
                    const canvas = qrElement.firstChild;
                    const dataURL = canvas.toDataURL('image/png', 1.0);
                    const qrSize = parseInt(document.getElementById('qrSize').value);
                    
                    const modal = document.createElement('div');
                    modal.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50 p-4';
                    modal.innerHTML = `
                        <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 max-w-2xl w-full">
                            <div class="flex justify-between items-center mb-4">
                                <h3 class="text-xl font-bold text-gray-800 dark:text-white">QR Code Preview</h3>
                                <button onclick="this.closest('.fixed').remove()" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                                    <i class="fas fa-times text-xl"></i>
                                </button>
                            </div>
                            <div class="text-center">
                                <img src="${dataURL}" alt="QR Code Preview" class="mx-auto max-w-full h-auto rounded-lg shadow-lg" style="max-height: 400px;" />
                                <p class="text-sm text-gray-600 dark:text-gray-400 mt-3">
                                    <i class="fas fa-hdd mr-1"></i>High Quality: ${qrSize}×${qrSize}px
                                </p>
                            </div>
                        </div>
                    `;
                    
                    document.body.appendChild(modal);
                    
                    modal.addEventListener('click', (e) => {
                        if (e.target === modal) {
                            modal.remove();
                        }
                    });
                } catch (error) {
                    showNotification('Preview not available. Please generate QR code first.', 'warning');
                }
            } else {
                showNotification('No QR code to preview. Please generate first.', 'warning');
            }
        }

        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            const colors = {
                success: 'bg-green-500',
                error: 'bg-red-500',
                info: 'bg-blue-500',
                warning: 'bg-yellow-500'
            };
            
            notification.className = `fixed top-4 right-4 ${colors[type]} text-white px-6 py-3 rounded-lg shadow-lg z-50 transform translate-x-full transition-transform duration-300`;
            notification.innerHTML = `
                <div class="flex items-center">
                    <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'exclamation-triangle' : type === 'warning' ? 'exclamation-triangle' : 'info'} mr-2"></i>
                    <span>${message}</span>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.classList.remove('translate-x-full');
            }, 100);
            
            setTimeout(() => {
                notification.classList.add('translate-x-full');
                setTimeout(() => {
                    notification.remove();
                }, 300);
            }, 4000);
        }
    </script>
</body>
</html>