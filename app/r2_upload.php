<?php
// Cloudflare R2 Upload Function
// Replaces Catbox.moe for file uploads

function UploadToR2($filePath, $fileName, $contentType = 'application/octet-stream') {
    $logFilePath = '/usr/share/nginx/html/app/pages/logs.txt';
    
    // R2 Configuration - Update these with your credentials
    $r2AccountId = 'c70235c4752e73b04811e659c260af4f';
    $r2AccessKey = '25272fb1ff78467cef710e9fe23c002f';
    $r2SecretKey = 'f210bfd9f29ce6bdd7e785f948898ddee0d8d44d503a6a02e1e7c59f564ed8aa';
    $r2Bucket = 'udloga';
    $r2CustomDomain = 'https://pub-543555f929b8414e8352b2a0af8a15ef.r2.dev';
    
    // Debug logging
    $logMessage = date('Y-m-d H:i:s') . " - Uploading $fileName to R2...\n";
    file_put_contents($logFilePath, $logMessage, FILE_APPEND | LOCK_EX);
    
    // Check file exists
    if (!file_exists($filePath)) {
        $logMessage = date('Y-m-d H:i:s') . " - ERROR: File does not exist at path: $filePath\n";
        file_put_contents($logFilePath, $logMessage, FILE_APPEND | LOCK_EX);
        return false;
    }
    
    $fileSize = filesize($filePath);
    $logMessage = date('Y-m-d H:i:s') . " - DEBUG: File path: $filePath, File size: $fileSize bytes\n";
    file_put_contents($logFilePath, $logMessage, FILE_APPEND | LOCK_EX);
    
    if ($fileSize === 0) {
        $logMessage = date('Y-m-d H:i:s') . " - ERROR: File is empty (0 bytes)\n";
        file_put_contents($logFilePath, $logMessage, FILE_APPEND | LOCK_EX);
        return false;
    }
    
    // Generate unique object key with random filename
    $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
    $randomName = bin2hex(random_bytes(16));
    $objectKey = 'uploads/' . date('Y/m/d') . '/' . $randomName . '.' . $fileExtension;
    
    // R2 endpoint
    $endpoint = "https://{$r2AccountId}.r2.cloudflarestorage.com/{$r2Bucket}/{$objectKey}";
    
    // Prepare file content
    $fileContent = file_get_contents($filePath);
    
    // AWS Signature V4
    $service = 's3';
    $region = 'auto';
    $algorithm = 'AWS4-HMAC-SHA256';
    $now = time();
    $amzDate = gmdate('Ymd\THis\Z', $now);
    $dateStamp = gmdate('Ymd', $now);
    
    // Canonical request
    $method = 'PUT';
    $canonicalUri = '/' . $r2Bucket . '/' . $objectKey;
    $canonicalQueryString = '';
    $canonicalHeaders = "content-type:{$contentType}\n" .
                        "host:{$r2AccountId}.r2.cloudflarestorage.com\n" .
                        "x-amz-content-sha256:" . hash('sha256', $fileContent) . "\n" .
                        "x-amz-date:{$amzDate}\n";
    $signedHeaders = 'content-type;host;x-amz-content-sha256;x-amz-date';
    $payloadHash = hash('sha256', $fileContent);
    
    $canonicalRequest = $method . "\n" .
                       $canonicalUri . "\n" .
                       $canonicalQueryString . "\n" .
                       $canonicalHeaders . "\n" .
                       $signedHeaders . "\n" .
                       $payloadHash;
    
    // String to sign
    $credentialScope = $dateStamp . '/' . $region . '/' . $service . '/aws4_request';
    $stringToSign = $algorithm . "\n" .
                   $amzDate . "\n" .
                   $credentialScope . "\n" .
                   hash('sha256', $canonicalRequest);
    
    // Calculate signature
    $kSecret = 'AWS4' . $r2SecretKey;
    $kDate = hash_hmac('sha256', $dateStamp, $kSecret, true);
    $kRegion = hash_hmac('sha256', $region, $kDate, true);
    $kService = hash_hmac('sha256', $service, $kRegion, true);
    $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
    $signature = hash_hmac('sha256', $stringToSign, $kSigning);
    
    // Authorization header
    $authorizationHeader = $algorithm . ' ' .
                          'Credential=' . $r2AccessKey . '/' . $credentialScope . ', ' .
                          'SignedHeaders=' . $signedHeaders . ', ' .
                          'Signature=' . $signature;
    
    // Upload to R2
    $logMessage = date('Y-m-d H:i:s') . " - R2 Upload: Starting upload to $endpoint\n";
    file_put_contents($logFilePath, $logMessage, FILE_APPEND | LOCK_EX);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $endpoint);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
    curl_setopt($ch, CURLOPT_POSTFIELDS, $fileContent);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: ' . $contentType,
        'Host: ' . $r2AccountId . '.r2.cloudflarestorage.com',
        'x-amz-content-sha256: ' . $payloadHash,
        'x-amz-date: ' . $amzDate,
        'Authorization: ' . $authorizationHeader,
        'Content-Length: ' . strlen($fileContent)
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 120);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 60);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

    $logMessage = date('Y-m-d H:i:s') . " - R2 Upload: Executing cURL request...\n";
    file_put_contents($logFilePath, $logMessage, FILE_APPEND | LOCK_EX);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    $logMessage = date('Y-m-d H:i:s') . " - R2 response - HTTP: $httpCode, Error: $curlError, Response: " . substr($response, 0, 200) . "\n";
    file_put_contents($logFilePath, $logMessage, FILE_APPEND | LOCK_EX);
    
    if ($httpCode === 200) {
        // Return public URL
        if (!empty($r2CustomDomain)) {
            $publicUrl = rtrim($r2CustomDomain, '/') . '/' . $objectKey;
        } else {
            // R2 endpoint URLs require authentication - you need to set up a custom domain
            $publicUrl = $endpoint;
            $logMessage = date('Y-m-d H:i:s') . " - WARNING: No custom domain set. R2 endpoint URL requires authentication. Set up a custom domain in Cloudflare R2 for public access.\n";
            file_put_contents($logFilePath, $logMessage, FILE_APPEND | LOCK_EX);
        }

        $logMessage = date('Y-m-d H:i:s') . " - R2 Upload Success. URL: $publicUrl\n";
        file_put_contents($logFilePath, $logMessage, FILE_APPEND | LOCK_EX);

        return $publicUrl;
    }
    
    $logMessage = date('Y-m-d H:i:s') . " - R2 Upload Failed. HTTP: $httpCode, Response: " . substr($response, 0, 200) . "\n";
    file_put_contents($logFilePath, $logMessage, FILE_APPEND | LOCK_EX);
    
    return false;
}
?>
