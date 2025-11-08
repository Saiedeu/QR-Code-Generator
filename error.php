<?php
/**
 * Error Page Handler
 */

// Set the content type
header('Content-Type: text/html; charset=utf-8');

// Get the error code from the query string
$errorCode = isset($_GET['code']) ? (int)$_GET['code'] : 500;

// Define error messages
$errorMessages = [
    400 => 'Bad Request',
    401 => 'Unauthorized',
    403 => 'Forbidden',
    404 => 'Page Not Found',
    500 => 'Internal Server Error'
];

// Set the response code
http_response_code($errorCode);

// Get the error message or default to 500
$errorMessage = $errorMessages[$errorCode] ?? 'An error occurred';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error <?php echo $errorCode; ?> - QR Code Generator</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
            color: #333;
        }
        .error-container {
            max-width: 600px;
            margin: 100px auto;
            padding: 20px;
            background: #fff;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        h1 {
            color: #e74c3c;
            margin-bottom: 20px;
        }
        .error-code {
            font-size: 4em;
            font-weight: bold;
            margin: 0;
            color: #e74c3c;
        }
        .error-message {
            font-size: 1.5em;
            margin-bottom: 20px;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #3498db;
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #2980b9;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <h1>Error <span class="error-code"><?php echo $errorCode; ?></span></h1>
        <p class="error-message"><?php echo $errorMessage; ?></p>
        <p>Sorry, an error occurred while processing your request.</p>
        <p>
            <a href="/" class="btn">Go to Homepage</a>
        </p>
    </div>
</body>
</html>
