<?php
// Fix password hashes for all users
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Password Fix Script</h2>";

try {
    require_once 'config/database.php';
    $pdo = getDBConnection();
    
    echo "1. Updating passwords for all users...<br><br>";
    
    // Fix admin password
    $admin_hash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE username = 'admin'");
    $stmt->execute([$admin_hash]);
    echo "✓ Updated admin password to: admin123<br>";
    
    // Fix john_doe password
    $user_hash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE username = 'john_doe'");
    $stmt->execute([$user_hash]);
    echo "✓ Updated john_doe password to: admin123<br>";
    
    // Fix jane_smith password
    $jane_hash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE username = 'jane_smith'");
    $stmt->execute([$jane_hash]);
    echo "✓ Updated jane_smith password to: admin123<br><br>";
    
    echo "2. Testing password verification...<br>";
    
    // Test admin login
    $stmt = $pdo->prepare("SELECT username, password_hash FROM users WHERE username = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin && password_verify('admin123', $admin['password_hash'])) {
        echo "✓ Admin password verification: SUCCESS<br>";
    } else {
        echo "✗ Admin password verification: FAILED<br>";
    }
    
    // Test john_doe login
    $stmt = $pdo->prepare("SELECT username, password_hash FROM users WHERE username = 'john_doe'");
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify('admin123', $user['password_hash'])) {
        echo "✓ john_doe password verification: SUCCESS<br>";
    } else {
        echo "✗ john_doe password verification: FAILED<br>";
    }
    
    echo "<br><strong>🎉 All passwords have been fixed!</strong><br><br>";
    
    echo "<h3>Login Credentials:</h3>";
    echo "<div style='background: #f0f0f0; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    echo "<strong>Admin Account:</strong><br>";
    echo "Username: <code>admin</code><br>";
    echo "Password: <code>admin123</code><br><br>";
    
    echo "<strong>Regular User Account:</strong><br>";
    echo "Username: <code>john_doe</code><br>";
    echo "Password: <code>admin123</code><br><br>";
    
    echo "<strong>Another User Account:</strong><br>";
    echo "Username: <code>jane_smith</code><br>";
    echo "Password: <code>admin123</code><br>";
    echo "</div>";
    
    echo "<br><a href='login.php' style='background: #007AFF; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px;'>Go to Login Page</a>";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
    echo "File: " . $e->getFile() . "<br>";
    echo "Line: " . $e->getLine() . "<br>";
}
?>