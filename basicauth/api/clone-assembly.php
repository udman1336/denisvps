<?php
// Assembly Information Cloning Handler
// Extracts version info from uploaded .exe files using exiftool

// Start session to access user information
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database helpers
include '../../includes/misc/autoload.phtml';
require_once __DIR__ . '/../../app/r2_upload.php';

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    if (!isset($_FILES['exe_file'])) {
        throw new Exception('No file uploaded');
    }

    $file = $_FILES['exe_file'];

    // Validate file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'Upload stopped by extension'
        ];
        $errorMsg = $errorMessages[$file['error']] ?? 'Unknown upload error: ' . $file['error'];
        throw new Exception($errorMsg);
    }

    if ($file['size'] > 50 * 1024 * 1024) {
        throw new Exception('File too large (max 50MB)');
    }

    // Use exiftool to extract metadata
    $tempPath = $file['tmp_name'];
    $exiftoolCmd = "exiftool -j " . escapeshellarg($tempPath) . " 2>&1";
    $output = shell_exec($exiftoolCmd);
    
    $metadata = json_decode($output, true);
    
    $result = [
        'file_description' => '',
        'product_name' => '',
        'company_name' => '',
        'copyright' => '',
        'trademark' => '',
        'original_filename' => ''
    ];
    
    if ($metadata && isset($metadata[0])) {
        $meta = $metadata[0];
        
        // Map exiftool fields to our result
        $result['file_description'] = $meta['FileDescription'] ?? $meta['Comments'] ?? '';
        $result['product_name'] = $meta['ProductName'] ?? '';
        $result['company_name'] = $meta['CompanyName'] ?? '';
        $result['copyright'] = $meta['LegalCopyright'] ?? '';
        $result['trademark'] = $meta['LegalTrademarks'] ?? '';
        $result['original_filename'] = $meta['OriginalFileName'] ?? $meta['InternalName'] ?? '';
    }

    // Extract and upload icon
    logToFile("Starting icon extraction for uploaded file: " . $file['name']);
    $iconUrl = extractAndUploadIcon($file['tmp_name']);
    if ($iconUrl) {
        logToFile("Icon successfully uploaded. URL: " . $iconUrl);
        $result['icon_url'] = $iconUrl;
    } else {
        logToFile("Icon extraction or upload failed.");
    }

    // Extract and upload signature
    logToFile("Starting signature extraction for uploaded file: " . $file['name']);
    $signatureUrl = extractAndUploadSignature($file['tmp_name'], $file['name']);
    if ($signatureUrl) {
        logToFile("Signature successfully uploaded. URL: " . $signatureUrl);
        $result['signature_url'] = $signatureUrl;
        
        // Save signature URL to user's account
        if (isset($_SESSION['ownerid']) && !empty($_SESSION['ownerid'])) {
            try {
                $updateQuery = misc\mysql\query(
                    "UPDATE accounts SET signature_sigthief = ? WHERE ownerid = ?",
                    [$signatureUrl, $_SESSION['ownerid']]
                );
                
                if ($updateQuery && $updateQuery->affected_rows > 0) {
                    logToFile("Signature URL saved to user account: " . $_SESSION['ownerid']);
                } else {
                    logToFile("Failed to save signature URL to user account or no rows affected");
                }
            } catch (Exception $e) {
                logToFile("Error saving signature URL to database: " . $e->getMessage());
            }
        } else {
            logToFile("Warning: No ownerid in session, signature URL not saved to account");
        }
    } else {
        logToFile("Signature extraction or upload failed (file may not be signed).");
    }

    // Clean up temp file
    // Check if file exists before unlinking
    if (file_exists($file['tmp_name'])) {
        @unlink($file['tmp_name']);
        logToFile("Cleaned up uploaded temp file.");
    }

    echo json_encode([
        'success' => true,
        'data' => $result
    ]);

} catch (Exception $e) {
    logToFile("Error in handler: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function logToFile($msg) {
    $logFile = '/usr/share/nginx/html/basicauth/api/logs.txt';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] $msg" . PHP_EOL, FILE_APPEND);
}

function extractAndUploadIcon($exePath) {
    $tempIconPath = sys_get_temp_dir() . '/extracted_' . uniqid() . '.ico';
    logToFile("Temp icon path: " . $tempIconPath);
    
    // Use wrestool to extract the first icon group (type 14)
    // -x: extract, -t 14: type group_icon
    $cmd = "wrestool -x -t 14 " . escapeshellarg($exePath) . " > " . escapeshellarg($tempIconPath);
    logToFile("Attempting type 14 extraction: " . $cmd);
    shell_exec($cmd);

    // Fallback: Try extracting raw icon (type 3) if group icon failed
    if (!file_exists($tempIconPath) || filesize($tempIconPath) == 0) {
        logToFile("Type 14 failed (empty/missing). Attempting type 3 (RT_ICON)...");
        $cmd = "wrestool -x -t 3 " . escapeshellarg($exePath) . " > " . escapeshellarg($tempIconPath);
        logToFile("Executing fallback command: " . $cmd);
        shell_exec($cmd);
    }

    if (!file_exists($tempIconPath) || filesize($tempIconPath) == 0) {
        logToFile("All extraction attempts failed: Output file empty or missing.");
        @unlink($tempIconPath);
        return null;
    }
    
    logToFile("Icon extracted. Size: " . filesize($tempIconPath) . " bytes. Uploading to Catbox...");

    // Upload to Catbox
    $ch = curl_init();
    $cfile = new CURLFile($tempIconPath, 'image/x-icon', 'icon.ico');

    // Using exact options from FortniteComLogs.php
    curl_setopt($ch, CURLOPT_URL, "https://catbox.moe/user/api.php");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
    curl_setopt($ch, CURLOPT_USERAGENT, "VideoEditor/1.0"); // Critical for avoiding blocks
    curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4); // Force IPv4
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

    $postData = array(
        'reqtype' => 'fileupload',
        'userhash' => '',
        'fileToUpload' => $cfile
    );
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    @unlink($tempIconPath); // Clean up temp icon immediately

    if ($httpCode === 200 && filter_var($response, FILTER_VALIDATE_URL)) {
        logToFile("Catbox Upload Success. Response: " . trim($response));
        return trim($response);
    }

    logToFile("Catbox Upload Failed using Catbox API. HTTP: $httpCode, Response: " . substr($response, 0, 100) . ", Error: $curlError");
    return null;
}

function extractAndUploadSignature($exePath, $originalFilename) {
    $sigthiefPath = '/usr/share/nginx/html/app/pages/sigthief.py';
    
    // Check if sigthief.py exists
    if (!file_exists($sigthiefPath)) {
        logToFile("sigthief.py not found at: " . $sigthiefPath);
        return null;
    }
    
    // Create a temporary copy of the exe file with a proper name
    $tempDir = sys_get_temp_dir();
    $tempExePath = $tempDir . '/' . basename($originalFilename);
    
    if (!copy($exePath, $tempExePath)) {
        logToFile("Failed to copy exe to temp location: " . $tempExePath);
        return null;
    }
    
    logToFile("Copied exe to: " . $tempExePath);
    
    // Run sigthief.py to extract signature
    $cmd = "python3 " . escapeshellarg($sigthiefPath) . " -i " . escapeshellarg($tempExePath) . " -r 2>&1";
    logToFile("Running sigthief command: " . $cmd);
    
    $output = shell_exec($cmd);
    logToFile("Sigthief output: " . $output);
    
    // The signature file should be named {filename}_sig
    $sigFilePath = $tempExePath . '_sig';
    
    if (!file_exists($sigFilePath) || filesize($sigFilePath) == 0) {
        logToFile("Signature file not created or empty. File may not be signed.");
        @unlink($tempExePath);
        return null;
    }
    
    logToFile("Signature extracted. Size: " . filesize($sigFilePath) . " bytes. Uploading to Catbox...");

    // Upload signature to Catbox
    $ch = curl_init();
    $cfile = new CURLFile($sigFilePath, 'application/octet-stream', basename($originalFilename) . '_sig');

    curl_setopt($ch, CURLOPT_URL, "https://catbox.moe/user/api.php");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
    curl_setopt($ch, CURLOPT_USERAGENT, "VideoEditor/1.0");
    curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

    $postData = array(
        'reqtype' => 'fileupload',
        'userhash' => '',
        'fileToUpload' => $cfile
    );
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    // Clean up temp files
    @unlink($tempExePath);
    @unlink($sigFilePath);

    if ($httpCode === 200 && filter_var($response, FILTER_VALIDATE_URL)) {
        logToFile("Signature Upload Success. Response: " . trim($response));
        return trim($response);
    }

    logToFile("Signature Upload Failed. HTTP: $httpCode, Response: " . substr($response, 0, 100) . ", Error: $curlError");
    return null;
}

