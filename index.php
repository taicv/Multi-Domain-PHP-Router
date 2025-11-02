<?php
/**
 * Multi-Domain Router Script
 * Routes requests to appropriate domain directories based on HTTP_HOST
 */

// Get the requested domain
$host = $_SERVER['HTTP_HOST'] ?? '';
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';

// Remove port number if present (e.g., localhost:8080 becomes localhost)
$host = preg_replace('/:\d+$/', '', $host);

// Function to load aliases from .alias file
function loadAliases() {
    $aliases = [];
    $aliasFile = __DIR__ . '/.alias';
    
    if (file_exists($aliasFile)) {
        $lines = file($aliasFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || $line[0] === '#') {
                continue; // Skip empty lines and comments
            }
            
            $parts = explode('|', $line);
            if (count($parts) === 2) {
                $alias = trim($parts[0]);
                $target = trim($parts[1]);
                $aliases[$alias] = $target;
            }
        }
    }
    
    return $aliases;
}

// Function to find the target directory for a domain
function findTargetDirectory($host) {
    $baseDir = __DIR__;
    
    // First, check if directory exists for the exact domain
    $domainDir = $baseDir . '/' . $host;
    if (is_dir($domainDir)) {
        return $host;
    }
    
    // If not found, check aliases
    $aliases = loadAliases();
    if (isset($aliases[$host])) {
        $targetDir = $baseDir . '/' . $aliases[$host];
        if (is_dir($targetDir)) {
            return $aliases[$host];
        }
    }
    
    return null;
}

// Find the target directory
$targetDomain = findTargetDirectory($host);

if ($targetDomain === null) {
    // No matching directory found
    header("HTTP/1.0 404 Not Found");
    echo "<!DOCTYPE html>
<html>
<head>
    <title>404 - Domain Not Found</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 100px auto;
            text-align: center;
            padding: 20px;
        }
        h1 { color: #333; }
        p { color: #666; }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
        }
    </style>
</head>
<body>
    <h1>404 - Domain Not Found</h1>
    <p>No directory found for domain: <code>{$host}</code></p>
    <p>Please create a directory named <code>{$host}</code> or add an alias in <code>.alias</code> file.</p>
</body>
</html>";
    exit;
}

// Build the full path to the requested file
$targetDir = __DIR__ . '/' . $targetDomain;
$requestPath = parse_url($requestUri, PHP_URL_PATH);

// Remove leading slash
$requestPath = ltrim($requestPath, '/');

// If path is empty, default to index
if (empty($requestPath)) {
    $requestPath = 'index.php';
    if (!file_exists($targetDir . '/index.php')) {
        $requestPath = 'index.html';
    }
}

$targetFile = $targetDir . '/' . $requestPath;

// Security check: prevent directory traversal
$realTargetDir = realpath($targetDir);
$realTargetFile = realpath($targetFile);

if ($realTargetFile === false || strpos($realTargetFile, $realTargetDir) !== 0) {
    // Attempted directory traversal or file doesn't exist
    if (!file_exists($targetFile)) {
        // File doesn't exist, return 404
        header("HTTP/1.0 404 Not Found");
        echo "<!DOCTYPE html>
<html>
<head>
    <title>404 - File Not Found</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 100px auto;
            text-align: center;
            padding: 20px;
        }
        h1 { color: #333; }
        p { color: #666; }
    </style>
</head>
<body>
    <h1>404 - File Not Found</h1>
    <p>The requested file was not found.</p>
</body>
</html>";
        exit;
    }
}

// Handle the request based on file type
if (is_dir($targetFile)) {
    // If it's a directory, look for index files
    $indexFiles = ['index.php', 'index.html', 'index.htm'];
    $found = false;
    
    foreach ($indexFiles as $indexFile) {
        $indexPath = $targetFile . '/' . $indexFile;
        if (file_exists($indexPath)) {
            $targetFile = $indexPath;
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        header("HTTP/1.0 403 Forbidden");
        echo "<!DOCTYPE html>
<html>
<head>
    <title>403 - Forbidden</title>
</head>
<body>
    <h1>403 - Forbidden</h1>
    <p>Directory listing is not allowed.</p>
</body>
</html>";
        exit;
    }
}

// Check if file exists
if (!file_exists($targetFile)) {
    header("HTTP/1.0 404 Not Found");
    echo "<!DOCTYPE html>
<html>
<head>
    <title>404 - File Not Found</title>
</head>
<body>
    <h1>404 - File Not Found</h1>
</body>
</html>";
    exit;
}

// Get file extension
$extension = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

// Handle different file types
if ($extension === 'php') {
    // Execute PHP file
    // Change working directory to the target domain directory
    chdir($targetDir);
    
    // Include the PHP file
    include $targetFile;
    
} else {
    // Serve static files (HTML, CSS, JS, images, etc.)
    $mimeTypes = [
        'html' => 'text/html',
        'htm' => 'text/html',
        'css' => 'text/css',
        'js' => 'application/javascript',
        'json' => 'application/json',
        'xml' => 'application/xml',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
        'pdf' => 'application/pdf',
        'txt' => 'text/plain',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'eot' => 'application/vnd.ms-fontobject',
    ];
    
    $mimeType = $mimeTypes[$extension] ?? 'application/octet-stream';
    
    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . filesize($targetFile));
    
    readfile($targetFile);
}

