<?php
// Debug login issues
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Login Debug Information</h2>";

try {
    echo "1. Testing database connection...<br>";
    require_once 'config/database.php';
    $pdo = getDBConnection();
    echo "✓ Database connection successful<br><br>";
    
    echo "2. Checking if users table exists...<br>";
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() > 0) {
        echo "✓ Users table exists<br><br>";
        
        echo "3. Checking users in database...<br>";
        $stmt = $pdo->query("SELECT id, username, email, is_admin FROM users");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($users) > 0) {
            echo "✓ Found " . count($users) . " users:<br>";
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Is Admin</th></tr>";
            foreach ($users as $user) {
                echo "<tr>";
                echo "<td>" . $user['id'] . "</td>";
                echo "<td>" . htmlspecialchars($user['username']) . "</td>";
                echo "<td>" . htmlspecialchars($user['email']) . "</td>";
                echo "<td>" . ($user['is_admin'] ? 'Yes' : 'No') . "</td>";
                echo "</tr>";
            }
            echo "</table><br>";
            
            echo "4. Testing sample login credentials...<br>";
            echo "Try these credentials:<br>";
            echo "<strong>Admin user:</strong> admin / admin123<br>";
            echo "<strong>Regular user:</strong> john_doe / admin123<br><br>";
            
            // Test password hashing
            echo "5. Testing password verification...<br>";
            $stmt = $pdo->prepare("SELECT username, password_hash FROM users WHERE username = ?");
            $stmt->execute(['admin']);
            $admin_user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($admin_user) {
                $test_password = 'admin123';
                $is_valid = password_verify($test_password, $admin_user['password_hash']);
                echo "Password verification for 'admin' with 'admin123': " . ($is_valid ? "✓ VALID" : "✗ INVALID") . "<br>";
                echo "Stored hash: " . substr($admin_user['password_hash'], 0, 50) . "...<br>";
            }
            
        } else {
            echo "✗ No users found in database<br>";
            echo "<strong>You need to create users first!</strong><br><br>";
            
            echo "6. Creating sample users...<br>";
            
            // Create admin user
            $admin_hash = password_hash('admin123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, is_admin) VALUES (?, ?, ?, ?)");
            $stmt->execute(['admin', 'admin@example.com', $admin_hash, 1]);
            echo "✓ Created admin user: admin / admin123<br>";
            
            // Create regular user
            $user_hash = password_hash('admin123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, is_admin) VALUES (?, ?, ?, ?)");
            $stmt->execute(['john_doe', 'john@example.com', $user_hash, 0]);
            echo "✓ Created regular user: john_doe / admin123<br>";
            
            echo "<br><strong>Users created! You can now login.</strong><br>";
        }
        
    } else {
        echo "✗ Users table does not exist<br>";
        echo "<strong>You need to import the database schema!</strong><br>";
        echo "Go to phpMyAdmin and import database_schema.sql<br>";
    }
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
    echo "File: " . $e->getFile() . "<br>";
    echo "Line: " . $e->getLine() . "<br>";
}

echo "<br><a href='login.php'>← Back to Login</a>";
?>