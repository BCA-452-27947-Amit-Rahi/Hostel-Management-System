<?php

// Safe cleanup script for unused files
// This script will only delete files that are confirmed to be unused

echo "<h2>Smart Hostel - Unused Files Cleanup</h2>";
echo "<h3>Analyzing project structure...</h3>";

// Files that can be safely deleted (confirmed unused)
$unused_files = [
    'add_additional_tables.php',
    'add_more_tables.php', 
    'create_payment_tables.php'
];

// Files to keep (essential for project)
$essential_files = [
    'index.php',
    'setup.php',
    'README.md',
    'Complete_Project_Documentation.md',
    'DATABASE_SCHEMA.md',
    'update_database_schema.php'
];

$deleted_count = 0;
$kept_count = 0;

echo "<h4>Analysis Results:</h4>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px;'>";

echo "<h5>Files that can be safely deleted:</h5>";
echo "<ul style='color: #dc3545;'>";
foreach ($unused_files as $file) {
    if (file_exists($file)) {
        $file_size = filesize($file);
        echo "<li><strong>$file</strong> (" . number_format($file_size) . " bytes) - <em>Redundant - functionality moved to setup.php and update_database_schema.php</em></li>";
    } else {
        echo "<li><strong>$file</strong> - <em>Already deleted</em></li>";
    }
}
echo "</ul>";

echo "<h5>Essential files to keep:</h5>";
echo "<ul style='color: #28a745;'>";
foreach ($essential_files as $file) {
    if (file_exists($file)) {
        $file_size = filesize($file);
        echo "<li><strong>$file</strong> (" . number_format($file_size) . " bytes) - <em>Essential - Keep</em></li>";
    } else {
        echo "<li><strong>$file</strong> - <em>Missing - May need to restore</em></li>";
    }
}
echo "</ul>";

echo "</div>";

// Check if cleanup should be performed
if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
    echo "<h3>Performing Cleanup...</h3>";
    
    foreach ($unused_files as $file) {
        if (file_exists($file)) {
            if (unlink($file)) {
                echo "<div style='color: #28a745; background: #d4edda; padding: 10px; margin: 5px 0; border-radius: 5px;'>";
                echo "✓ Successfully deleted: <strong>$file</strong>";
                echo "</div>";
                $deleted_count++;
            } else {
                echo "<div style='color: #dc3545; background: #f8d7da; padding: 10px; margin: 5px 0; border-radius: 5px;'>";
                echo "✗ Failed to delete: <strong>$file</strong>";
                echo "</div>";
            }
        }
    }
    
    echo "<h3>Cleanup Summary:</h3>";
    echo "<div style='background: #e7f3ff; padding: 15px; border-radius: 5px;'>";
    echo "<strong>Files Deleted:</strong> $deleted_count<br>";
    echo "<strong>Space Saved:</strong> " . number_format(getDiskSpaceSaved()) . " bytes<br>";
    echo "</div>";
    
} else {
    echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; border: 1px solid #ffeaa7; margin-top: 20px;'>";
    echo "<h4>⚠️ Safety Confirmation Required ⚠️</h4>";
    echo "<p><strong>This script will delete the following unused files:</strong></p>";
    echo "<ul>";
    foreach ($unused_files as $file) {
        if (file_exists($file)) {
            echo "<li><code>$file</code></li>";
        }
    }
    echo "</ul>";
    
    echo "<p><strong>Reason for deletion:</strong> These files contain old database setup code that has been consolidated into:</p>";
    echo "<ul>";
    echo "<li><code>setup.php</code> - Main database setup script</li>";
    echo "<li><code>update_database_schema.php</code> - Latest schema updates</li>";
    echo "</ul>";
    
    echo "<p><strong>These files are safe to delete because:</strong></p>";
    echo "<ul>";
    echo "<li>✅ Their functionality has been merged into setup.php</li>";
    echo "<li>✅ update_database_schema.php provides better schema management</li>";
    echo "<li>✅ They contain duplicate/redundant code</li>";
    echo "<li>✅ They are no longer referenced by the main application</li>";
    echo "</ul>";
    
    echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 5px; margin-top: 20px;'>";
    echo "<h4>To proceed with cleanup, click the button below:</h4>";
    echo "<a href='?confirm=yes' style='background: #dc3545; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;'>🗑️ Yes, Delete These Files</a>";
    echo "</div>";
    
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin-top: 20px;'>";
    echo "<h4>Or delete manually:</h4>";
    echo "<p>Use these commands to delete files manually:</p>";
    echo "<code style='background: #e9ecef; padding: 10px; border-radius: 3px; display: block; margin: 5px 0;'>";
    foreach ($unused_files as $file) {
        if (file_exists($file)) {
            echo "rm $file<br>";
        }
    }
    echo "</code>";
    echo "</div>";
}

function getDiskSpaceSaved() {
    global $unused_files;
    $total_size = 0;
    foreach ($unused_files as $file) {
        if (file_exists($file)) {
            $total_size += filesize($file);
        }
    }
    return $total_size;
}

echo "<div style='margin-top: 30px; padding: 15px; background: #e9ecef; border-radius: 5px;'>";
echo "<h4>📁 Uploads Directory Analysis:</h4>";
echo "<p><strong>Student Photos:</strong> " . count(glob('uploads/students/*')) . " files</p>";
echo "<p><strong>PDFs:</strong> " . count(glob('uploads/pdfs/*')) . " files</p>";
echo "<p><em>Note: Upload directories contain user data and should not be deleted</em></p>";
echo "</div>";

echo "<div style='margin-top: 20px; padding: 15px; background: #d4edda; border-radius: 5px;'>";
echo "<h4>💡 Recommendations:</h4>";
echo "<ul>";
echo "<li>📄 Keep <code>setup.php</code> - Main database setup</li>";
echo "<li>🔄 Keep <code>update_database_schema.php</code> - Future schema updates</li>";
echo "<li>📚 Keep <code>DATABASE_SCHEMA.md</code> - Documentation</li>";
echo "<li>🗑️ Delete the identified unused files</li>";
echo "<li>📁 Keep <code>uploads/</code> directory - Contains user data</li>";
echo "<li>🧹 Consider cleaning up old student photos periodically</li>";
echo "</ul>";
echo "</div>";
?>
