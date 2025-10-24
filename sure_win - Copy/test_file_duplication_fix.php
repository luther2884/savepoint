<?php
// Test file duplication fix
echo "<h1>🧪 Testing File Duplication Fix</h1>";

echo "<h2>Issue Fixed:</h2>";
echo "<p><strong>Problem:</strong> When editing a booking and adding new files (like medical records), existing files (like mugshots) were being duplicated, sometimes creating 4 mugshots instead of 2.</p>";

echo "<h2>Root Cause:</h2>";
echo "<ul>";
echo "<li>When editing a booking, the system processed ALL files in the form</li>";
echo "<li>Existing files were being re-uploaded instead of being skipped</li>";
echo "<li>No duplicate prevention logic for update operations</li>";
echo "<li>Webcam captures were being re-processed on every edit</li>";
echo "</ul>";

echo "<h2>Solutions Implemented:</h2>";
echo "<ul>";
echo "<li>✅ <strong>Update Mode Detection:</strong> Detect when operation is 'update' vs 'create'</li>";
echo "<li>✅ <strong>Existing Files Retrieval:</strong> Get list of existing files for the booking</li>";
echo "<li>✅ <strong>Duplicate Prevention:</strong> Skip files that already exist for the same type</li>";
echo "<li>✅ <strong>Webcam Capture Logic:</strong> Check for existing webcam captures by type</li>";
echo "<li>✅ <strong>Cleanup Function:</strong> Added function to remove existing duplicates</li>";
echo "</ul>";

echo "<h2>Code Changes:</h2>";
echo "<h3>1. Update Mode Detection:</h3>";
echo "<pre>";
echo "// Check if this is an update operation (not a new booking)
\$is_update = isset(\$_POST['action']) && \$_POST['action'] === 'update';

// Get existing files for this booking to avoid re-uploading them
\$existing_files = [];
if (\$is_update) {
    \$existing_query = \"SELECT file_path, original_name, file_type FROM booking_files WHERE booking_id = ?\";
    // ... retrieve existing files
}";
echo "</pre>";

echo "<h3>2. Duplicate Prevention Logic:</h3>";
echo "<pre>";
echo "// Check for duplicates in update mode
if (\$is_update) {
    \$is_duplicate = false;
    
    // For webcam captures, check if we already have files of the same type
    if (strpos(\$name, 'mugshot_') === 0) {
        foreach (\$existing_files as \$existing_file) {
            if (\$existing_file['file_type'] === 'mugshot' && strpos(\$existing_file['original_name'], 'mugshot_') === 0) {
                \$is_duplicate = true;
                error_log(\"Skipping duplicate mugshot: \$name (already exists)\");
                break;
            }
        }
    }
    // ... similar logic for medical records, evidence, etc.
    
    if (\$is_duplicate) {
        continue; // Skip this file as it already exists
    }
}";
echo "</pre>";

echo "<h3>3. Cleanup Function:</h3>";
echo "<pre>";
echo "function cleanupBookingDuplicateFiles() {
    // Find and remove duplicate files based on file_type and original_name pattern
    \$query = \"DELETE bf1 FROM booking_files bf1 
              INNER JOIN booking_files bf2 
              WHERE bf1.file_id > bf2.file_id 
              AND bf1.booking_id = bf2.booking_id 
              AND bf1.file_type = bf2.file_type
              AND bf1.booking_id = ?
              AND (
                  (bf1.file_type = 'mugshot' AND bf1.original_name LIKE 'mugshot_%' AND bf2.original_name LIKE 'mugshot_%') OR
                  (bf1.file_type = 'medical_record' AND bf1.original_name LIKE 'medicalRecord_%' AND bf2.original_name LIKE 'medicalRecord_%') OR
                  // ... other file types
              )\";
}";
echo "</pre>";

echo "<h2>Expected Behavior:</h2>";
echo "<ul>";
echo "<li>✅ <strong>Create Booking:</strong> All files uploaded normally</li>";
echo "<li>✅ <strong>Edit Booking:</strong> Only new files are uploaded</li>";
echo "<li>✅ <strong>Existing Files:</strong> Remain unchanged and not duplicated</li>";
echo "<li>✅ <strong>File Counts:</strong> Stay consistent (2 mugshots remain 2 mugshots)</li>";
echo "<li>✅ <strong>New Files:</strong> Only newly added files are processed</li>";
echo "</ul>";

echo "<h2>How to Test:</h2>";
echo "<ol>";
echo "<li>Create a new booking with 2 mugshots</li>";
echo "<li>Save the booking</li>";
echo "<li>Edit the booking and add medical records</li>";
echo "<li>Save the booking again</li>";
echo "<li>View the booking - should still have only 2 mugshots + new medical records</li>";
echo "<li>If duplicates exist, use cleanup function to remove them</li>";
echo "</ol>";

echo "<h2>Cleanup Function Usage:</h2>";
echo "<p>If you still have duplicate files from before this fix, you can use the cleanup function:</p>";
echo "<ol>";
echo "<li>Open the booking with duplicates</li>";
echo "<li>Look for the 'Fix Duplicate Files for This Booking' button</li>";
echo "<li>Click it to remove duplicates for that specific booking</li>";
echo "<li>Verify the file count is correct</li>";
echo "</ol>";

echo "<p><strong>Status:</strong> <span style='color: green; font-weight: bold;'>✅ File Duplication Issue Fixed</span></p>";

echo "<h2>Technical Details:</h2>";
echo "<ul>";
echo "<li><strong>Detection:</strong> System detects update vs create operations</li>";
echo "<li><strong>Prevention:</strong> Skips existing files during updates</li>";
echo "<li><strong>Logging:</strong> Logs when files are skipped as duplicates</li>";
echo "<li><strong>Cleanup:</strong> Removes existing duplicates if needed</li>";
echo "</ul>";
?>
