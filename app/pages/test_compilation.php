<?php
/**
 * Test script to verify compilation setup
 * Run: php test_compilation.php
 */

// Check if compiler exists
$compiler = '';
$compilers = [
    'x86_64-w64-mingw32-g++',
    'i686-w64-mingw32-g++',
    'mingw32-g++'
];

foreach ($compilers as $comp) {
    $whichCmd = "which $comp 2>/dev/null";
    $compilerPath = trim(shell_exec($whichCmd));
    if (!empty($compilerPath) && file_exists($compilerPath)) {
        $compiler = $compilerPath;
        break;
    }
}

if (empty($compiler)) {
    die("ERROR: MinGW-w64 compiler not found!\nInstall with: apt-get install g++-mingw-w64-x86-64\n");
}

echo "✓ Compiler found: $compiler\n";

// Check if github_source exists
$githubSourceDir = __DIR__ . '/github_source';
if (!is_dir($githubSourceDir)) {
    die("ERROR: github_source directory not found!\nRun: php fetch_github_source.php\n");
}

echo "✓ GitHub source directory exists\n";

// Check for entry.cpp
$entryCpp = $githubSourceDir . '/entry/entry.cpp';
if (!file_exists($entryCpp)) {
    die("ERROR: entry/entry.cpp not found!\n");
}

echo "✓ entry.cpp found (" . number_format(filesize($entryCpp)) . " bytes)\n";

// Count source files
$cppFiles = [];
$sourceDirs = ['entry', 'pe-memory', 'Protection', 'WNetWrapper', 'EXEInfector', 'Persistence'];

foreach ($sourceDirs as $dir) {
    $dirPath = $githubSourceDir . '/' . $dir;
    if (is_dir($dirPath)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dirPath, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'cpp') {
                $cppFiles[] = $file->getPathname();
            }
        }
    }
}

echo "✓ Found " . count($cppFiles) . " source files:\n";
foreach ($sourceDirs as $dir) {
    $count = count(array_filter($cppFiles, function($f) use ($dir, $githubSourceDir) {
        return strpos($f, $githubSourceDir . '/' . $dir) === 0;
    }));
    if ($count > 0) {
        echo "  - $dir: $count files\n";
    }
}

// Check include directories
$includeDirs = [];
$possibleIncludeDirs = [
    $githubSourceDir . '/include',
    $githubSourceDir . '/entry',
    $githubSourceDir . '/pe-memory',
    $githubSourceDir . '/Protection',
    $githubSourceDir . '/WNetWrapper',
    $githubSourceDir . '/EXEInfector',
    $githubSourceDir . '/Persistence',
    $githubSourceDir
];

foreach ($possibleIncludeDirs as $incDir) {
    if (is_dir($incDir)) {
        $includeDirs[] = $incDir;
    }
}

echo "✓ Found " . count($includeDirs) . " include directories\n";

// Check for AUTHENTICATION_HERE placeholder
$entryContent = file_get_contents($entryCpp);
if (strpos($entryContent, 'AUTHENTICATION_HERE') === false) {
    echo "⚠ WARNING: AUTHENTICATION_HERE placeholder not found in entry.cpp\n";
} else {
    echo "✓ AUTHENTICATION_HERE placeholder found\n";
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "COMPILATION SETUP LOOKS GOOD!\n";
echo str_repeat("=", 60) . "\n\n";
echo "The stub builder should work correctly.\n";
echo "To test, click 'Build Stub' on your website.\n";
echo "\nExpected behavior:\n";
echo "1. Finds all " . count($cppFiles) . " source files\n";
echo "2. Replaces AUTHENTICATION_HERE with user's ID\n";
echo "3. Compiles with " . count($includeDirs) . " include directories\n";
echo "4. Creates Windows .exe file\n";
