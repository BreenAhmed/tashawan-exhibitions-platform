<?php
/**
 * Script to automatically set expired exhibitions to inactive
 * This script can be run manually or via cron job
 */

require_once __DIR__ . '/../includes/config.php';

// Run the update using the function from config.php
$updated = updateExpiredExhibitions($pdo);

if ($updated > 0) {
    echo "Successfully updated $updated expired exhibitions to inactive status.\n";
} else {
    echo "No expired exhibitions found to update.\n";
}

// Log the result
$log_message = date('Y-m-d H:i:s') . " - Updated $updated expired exhibitions\n";
file_put_contents('../logs/expired_exhibitions.log', $log_message, FILE_APPEND | LOCK_EX);

echo "Script completed at " . date('Y-m-d H:i:s') . "\n";
?>
