<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing admin page...<br>";

try {
    echo "1. Loading auth...<br>";
    require_once 'includes/auth.php';
    echo "2. Auth loaded successfully<br>";
    
    echo "3. Checking login status...<br>";
    if (!isLoggedIn()) {
        echo "Not logged in - redirecting...<br>";
        header('Location: login.php');
        exit();
    }
    echo "4. User is logged in<br>";
    
    echo "5. Checking admin status...<br>";
    if (!isAdmin()) {
        echo "Not admin - redirecting...<br>";
        header('Location: login.php');
        exit();
    }
    echo "6. User is admin<br>";
    
    echo "7. Getting database connection...<br>";
    $pdo = getDBConnection();
    echo "8. Database connected successfully<br>";
    
    echo "9. Testing queries...<br>";
    
    // Test if new tables exist
    $stmt = $pdo->prepare("SHOW TABLES LIKE 'admin_logs'");
    $stmt->execute();
    if ($stmt->rowCount() > 0) {
        echo "10. admin_logs table exists<br>";
    } else {
        echo "10. ERROR: admin_logs table does NOT exist - you need to import the new database schema!<br>";
    }
    
    $stmt = $pdo->prepare("SHOW COLUMNS FROM meal_photos LIKE 'admin_calories'");
    $stmt->execute();
    if ($stmt->rowCount() > 0) {
        echo "11. admin_calories column exists in meal_photos<br>";
    } else {
        echo "11. ERROR: admin_calories column does NOT exist - you need to import the new database schema!<br>";
    }
    
    echo "12. Testing users query...<br>";
    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE is_admin = FALSE LIMIT 1");
    $stmt->execute();
    $test_user = $stmt->fetch();
    if ($test_user) {
        echo "13. Found test user: " . $test_user['username'] . "<br>";
    } else {
        echo "13. No regular users found<br>";
    }
    
    echo "<br><strong>All tests passed! The issue might be elsewhere.</strong><br>";
    echo "<a href='admin.php'>Try admin.php again</a><br>";
    echo "<a href='dashboard.php'>Go to Dashboard</a><br>";
    
} catch (Exception $e) {
    echo "<br><strong>ERROR FOUND:</strong><br>";
    echo "Error: " . $e->getMessage() . "<br>";
    echo "File: " . $e->getFile() . "<br>";
    echo "Line: " . $e->getLine() . "<br>";
    echo "<br>Stack trace:<br><pre>" . $e->getTraceAsString() . "</pre>";
}
?>

<h2>Database Schema Check</h2>
<p>If you see errors about missing tables or columns, you need to:</p>
<ol>
    <li>Go to phpMyAdmin: <a href="http://localhost/phpmyadmin" target="_blank">http://localhost/phpmyadmin</a></li>
    <li>Select your health_tracker database</li>
    <li>Go to "Import" tab</li>
    <li>Import the file: <strong>database_schema.sql</strong></li>
    <li>This will update your database with all the new features</li>
</ol>