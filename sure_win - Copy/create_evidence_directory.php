<?php
// Script to create evidence_files directory with proper permissions
echo "<h1>🔧 Creating Evidence Files Directory</h1>";

$upload_dir = 'uploads/';
$evidence_dir = $upload_dir . 'evidence_files/';

echo "<h2>Directory Creation:</h2>";

// Create main uploads directory if it doesn't exist
if (!is_dir($upload_dir)) {
    if (mkdir($upload_dir, 0777, true)) {
        echo "<p style='color: green;'>✅ Created main uploads directory: $upload_dir</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to create main uploads directory: $upload_dir</p>";
    }
} else {
    echo "<p style='color: blue;'>ℹ️ Main uploads directory already exists: $upload_dir</p>";
}

// Create evidence_files directory
if (!is_dir($evidence_dir)) {
    if (mkdir($evidence_dir, 0777, true)) {
        echo "<p style='color: green;'>✅ Created evidence_files directory: $evidence_dir</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to create evidence_files directory: $evidence_dir</p>";
    }
} else {
    echo "<p style='color: blue;'>ℹ️ Evidence_files directory already exists: $evidence_dir</p>";
}

// Check permissions
echo "<h2>Permission Check:</h2>";
echo "<p><strong>Evidence directory exists:</strong> " . (is_dir($evidence_dir) ? 'Yes' : 'No') . "</p>";
echo "<p><strong>Evidence directory writable:</strong> " . (is_writable($evidence_dir) ? 'Yes' : 'No') . "</p>";

if (is_dir($evidence_dir)) {
    $perms = fileperms($evidence_dir);
    echo "<p><strong>Directory permissions:</strong> " . substr(sprintf('%o', $perms), -4) . "</p>";
}

// Try to create a test file
echo "<h2>Test File Creation:</h2>";
$test_file = $evidence_dir . 'test.txt';
if (file_put_contents($test_file, 'test') !== false) {
    echo "<p style='color: green;'>✅ Successfully created test file in evidence directory</p>";
    unlink($test_file); // Clean up test file
} else {
    echo "<p style='color: red;'>❌ Failed to create test file in evidence directory</p>";
}

echo "<h2>Directory Structure:</h2>";
echo "<pre>";
if (is_dir($upload_dir)) {
    $dirs = glob($upload_dir . '*', GLOB_ONLYDIR);
    foreach ($dirs as $dir) {
        echo basename($dir) . "/\n";
    }
} else {
    echo "Uploads directory not found\n";
}
echo "</pre>";

echo "<p><strong>Status:</strong> <span style='color: green; font-weight: bold;'>✅ Evidence Directory Setup Complete</span></p>";
?>
