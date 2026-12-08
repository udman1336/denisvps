<?php
/**
 * GitHub Source Fetcher - Full Repository Sync
 * Fetches entire Visual Studio project structure from a private GitHub repository
 * Run this script via cron every hour to keep the source updated
 */

// Configuration - UPDATE THESE VALUES
$GITHUB_TOKEN = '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'; // GitHub Personal Access Token with repo access
$GITHUB_OWNER = 'udman1336';   // GitHub username or organization
$GITHUB_REPO = 'pl';          // Repository name
$GITHUB_BRANCH = 'master';      // Branch name (main, master, etc.)
$OUTPUT_DIR = __DIR__ . '/github_source'; // Where to save the fetched files
$MAIN_CPP_FILE = 'entry/entry.cpp'; // Main C++ file to use for compilation

// Log file for debugging
$logFile = __DIR__ . '/github_fetch.log';

function logMessage($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[{$timestamp}] {$message}\n", FILE_APPEND);
    echo "[{$timestamp}] {$message}\n";
}

// Create output directory if it doesn't exist
if (!is_dir($OUTPUT_DIR)) {
    mkdir($OUTPUT_DIR, 0755, true);
    logMessage("Created output directory: {$OUTPUT_DIR}");
}

/**
 * Fetch file contents from GitHub API
 */
function fetchFileFromGitHub($owner, $repo, $path, $token, $branch = 'main') {
    $apiUrl = "https://api.github.com/repos/{$owner}/{$repo}/contents/" . urlencode($path) . "?ref=" . urlencode($branch);
    
    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: token ' . $token,
            'User-Agent: PHP-GitHub-Fetcher',
            'Accept: application/vnd.github.v3.raw'
        ],
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 30
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        logMessage("cURL Error for {$path}: {$error}");
        return false;
    }
    
    if ($httpCode !== 200) {
        logMessage("GitHub API Error for {$path}: HTTP {$httpCode}");
        return false;
    }
    
    return $response;
}

/**
 * Get repository tree recursively using GitHub API
 */
function getRepoTree($owner, $repo, $token, $branch = 'main') {
    // First, get the commit SHA for the branch
    $refUrl = "https://api.github.com/repos/{$owner}/{$repo}/git/ref/heads/" . urlencode($branch);
    
    $ch = curl_init($refUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: token ' . $token,
            'User-Agent: PHP-GitHub-Fetcher',
            'Accept: application/vnd.github.v3+json'
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 30
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        logMessage("Failed to get branch reference: HTTP {$httpCode}");
        return false;
    }
    
    $refData = json_decode($response, true);
    $commitSha = $refData['object']['sha'];
    
    // Get the tree recursively
    $treeUrl = "https://api.github.com/repos/{$owner}/{$repo}/git/trees/{$commitSha}?recursive=1";
    
    $ch = curl_init($treeUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: token ' . $token,
            'User-Agent: PHP-GitHub-Fetcher',
            'Accept: application/vnd.github.v3+json'
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 60 // Longer timeout for large repos
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        logMessage("Failed to get repository tree: HTTP {$httpCode}");
        return false;
    }
    
    $treeData = json_decode($response, true);
    return $treeData['tree'] ?? false;
}

/**
 * Download repository as ZIP archive (faster for large repos)
 */
function downloadRepoAsZip($owner, $repo, $token, $outputDir, $branch = 'main') {
    $zipUrl = "https://api.github.com/repos/{$owner}/{$repo}/zipball/" . urlencode($branch);
    $zipFile = $outputDir . '/repo.zip';
    
    $ch = curl_init($zipUrl);
    $fp = fopen($zipFile, 'w');
    
    curl_setopt_array($ch, [
        CURLOPT_FILE => $fp,
        CURLOPT_HTTPHEADER => [
            'Authorization: token ' . $token,
            'User-Agent: PHP-GitHub-Fetcher',
            'Accept: application/vnd.github.v3.raw'
        ],
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 300 // 5 minutes for large repos
    ]);
    
    $success = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    fclose($fp);
    
    if (!$success || $httpCode !== 200) {
        logMessage("Failed to download ZIP: HTTP {$httpCode}");
        if (file_exists($zipFile)) {
            unlink($zipFile);
        }
        return false;
    }
    
    // Extract ZIP file
    $zip = new ZipArchive();
    if ($zip->open($zipFile) === TRUE) {
        // Extract to temp directory first
        $tempDir = $outputDir . '/temp_extract';
        if (is_dir($tempDir)) {
            // Remove old temp directory
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($tempDir, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($files as $fileinfo) {
                $todo = ($fileinfo->isDir() ? 'rmdir' : 'unlink');
                $todo($fileinfo->getRealPath());
            }
            rmdir($tempDir);
        }
        mkdir($tempDir, 0755, true);
        
        $zip->extractTo($tempDir);
        $zip->close();
        unlink($zipFile);
        
        // Find the extracted folder (GitHub adds owner-repo-SHA prefix)
        $extractedDirs = array_filter(glob($tempDir . '/*'), 'is_dir');
        if (empty($extractedDirs)) {
            logMessage("No directories found in extracted ZIP");
            return false;
        }
        
        $extractedDir = reset($extractedDirs);
        
        // Move contents to output directory (excluding the temp folder)
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($extractedDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        
        foreach ($files as $file) {
            $targetPath = $outputDir . '/' . substr($file->getPathname(), strlen($extractedDir) + 1);
            
            if ($file->isDir()) {
                if (!is_dir($targetPath)) {
                    mkdir($targetPath, 0755, true);
                }
            } else {
                $targetDir = dirname($targetPath);
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0755, true);
                }
                copy($file->getPathname(), $targetPath);
            }
        }
        
        // Clean up temp directory
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($tempDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $fileinfo) {
            $todo = ($fileinfo->isDir() ? 'rmdir' : 'unlink');
            $todo($fileinfo->getRealPath());
        }
        rmdir($tempDir);
        
        logMessage("Successfully extracted repository");
        return true;
    } else {
        logMessage("Failed to open ZIP file");
        if (file_exists($zipFile)) {
            unlink($zipFile);
        }
        return false;
    }
}

// Main execution
logMessage("Starting GitHub repository sync...");

// Try ZIP download first (faster for large repos)
logMessage("Attempting to download repository as ZIP...");
if (downloadRepoAsZip($GITHUB_OWNER, $GITHUB_REPO, $GITHUB_TOKEN, $OUTPUT_DIR, $GITHUB_BRANCH)) {
    logMessage("Repository downloaded and extracted successfully");
    
    // Copy main C++ file to stub_template.cpp for compilation
    $mainCppPath = $OUTPUT_DIR . '/' . $MAIN_CPP_FILE;
    $stubTemplatePath = __DIR__ . '/stub_template.cpp';
    
    if (file_exists($mainCppPath)) {
        if (copy($mainCppPath, $stubTemplatePath)) {
            logMessage("Copied {$MAIN_CPP_FILE} to stub_template.cpp");
        } else {
            logMessage("Warning: Failed to copy main C++ file to stub_template.cpp");
        }
    } else {
        logMessage("Warning: Main C++ file not found at {$mainCppPath}");
    }
    
    logMessage("Sync completed successfully. Total files: " . countFilesRecursive($OUTPUT_DIR));
    exit(0);
} else {
    logMessage("ZIP download failed, trying individual file fetch...");
    
    // Fallback: fetch files individually
    $tree = getRepoTree($GITHUB_OWNER, $GITHUB_REPO, $GITHUB_TOKEN, $GITHUB_BRANCH);
    
    if (!$tree) {
        logMessage("Failed to get repository tree");
        exit(1);
    }
    
    $fileCount = 0;
    foreach ($tree as $item) {
        if ($item['type'] === 'blob' && $item['size'] < 10485760) { // Skip files larger than 10MB
            $filePath = $item['path'];
            $localPath = $OUTPUT_DIR . '/' . $filePath;
            $localDir = dirname($localPath);
            
            // Create directory if it doesn't exist
            if (!is_dir($localDir)) {
                mkdir($localDir, 0755, true);
            }
            
            // Fetch file content
            $content = fetchFileFromGitHub($GITHUB_OWNER, $GITHUB_REPO, $filePath, $GITHUB_TOKEN, $GITHUB_BRANCH);
            if ($content !== false) {
                file_put_contents($localPath, $content);
                $fileCount++;
                
                // Copy main C++ file to stub_template.cpp
                if ($filePath === $MAIN_CPP_FILE) {
                    copy($localPath, __DIR__ . '/stub_template.cpp');
                    logMessage("Copied {$MAIN_CPP_FILE} to stub_template.cpp");
                }
            }
        }
    }
    
    logMessage("Fetched {$fileCount} files");
    exit(0);
}

function countFilesRecursive($dir) {
    $count = 0;
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $count++;
        }
    }
    return $count;
}
