<?php
echo "<h1>Testing .htaccess</h1>";
echo "<p>If you can see this page, .htaccess is working correctly.</p>";

// Test PHP error display
echo "<h2>PHP Error Test:</h2>";
echo "Display Errors: " . ini_get('display_errors') . "<br>";
echo "Error Reporting: " . ini_get('error_reporting') . "<br>";

// Test some PHP errors (for demonstration)
// Uncomment to test error display:
// echo $undefined_variable; // This would cause a notice
// include 'nonexistent_file.php'; // This would cause a warning
?>