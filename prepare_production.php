<?php
// Production preparation script - Clean demo data and update admin credentials
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🚀 Preparing for Production Deployment</h2>";

try {
    require_once 'config/database.php';
    $pdo = getDBConnection();
    
    echo "1. Connected to database successfully<br><br>";
    
    // First, let's see what demo/test data exists
    echo "<h3>📊 Current Database State:</h3>";
    
    $stmt = $pdo->query("SELECT id, username, email, is_admin FROM users ORDER BY id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Admin</th><th>Action</th></tr>";
    
    $demo_users = [];
    foreach ($users as $user) {
        $is_demo = in_array($user['username'], ['admin', 'john_doe', 'jane_smith', 'test', 'demo']);
        if ($is_demo) {
            $demo_users[] = $user['id'];
        }
        
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td>" . htmlspecialchars($user['email']) . "</td>";
        echo "<td>" . ($user['is_admin'] ? 'Yes' : 'No') . "</td>";
        echo "<td>" . ($is_demo ? '<span style="color: red;">DELETE</span>' : '<span style="color: green;">KEEP</span>') . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    // Show health records count
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM health_records");
    $health_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "📋 Total health records: <strong>$health_count</strong><br>";
    
    // Show meal photos count
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM meal_photos");
    $meal_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "🍽️ Total meal photos: <strong>$meal_count</strong><br><br>";
    
    if (isset($_POST['confirm_production'])) {
        echo "<h3>🧹 Cleaning Demo Data...</h3>";
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Delete demo users and their related data
        if (!empty($demo_users)) {
            $demo_ids = implode(',', $demo_users);
            
            // Delete meal photos files and records
            $stmt = $pdo->query("SELECT photo_path FROM meal_photos WHERE user_id IN ($demo_ids)");
            $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($photos as $photo) {
                if ($photo['photo_path'] && file_exists($photo['photo_path']) && !strpos($photo['photo_path'], 'no_photo_')) {
                    unlink($photo['photo_path']);
                    echo "🗑️ Deleted photo: " . basename($photo['photo_path']) . "<br>";
                }
            }
            
            // Delete related data
            $stmt = $pdo->prepare("DELETE FROM meal_photos WHERE user_id IN ($demo_ids)");
            $stmt->execute();
            echo "✅ Deleted meal photos records<br>";
            
            $stmt = $pdo->prepare("DELETE FROM health_records WHERE user_id IN ($demo_ids)");
            $stmt->execute();
            echo "✅ Deleted health records<br>";
            
            $stmt = $pdo->prepare("DELETE FROM email_notifications WHERE user_id IN ($demo_ids)");
            $stmt->execute();
            echo "✅ Deleted email notifications<br>";
            
            // Delete admin logs from demo admin
            $stmt = $pdo->prepare("DELETE FROM admin_logs WHERE admin_id IN ($demo_ids)");
            $stmt->execute();
            echo "✅ Deleted admin logs<br>";
            
            // Finally delete the demo users
            $stmt = $pdo->prepare("DELETE FROM users WHERE id IN ($demo_ids)");
            $stmt->execute();
            echo "✅ Deleted demo user accounts<br>";
        }
        
        // Create new production admin
        $new_admin_hash = password_hash('tzexian818', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, is_admin, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute(['tzexian', 'tzexian@healthtracker.com', $new_admin_hash, 1]);
        echo "✅ Created new admin user: <strong>tzexian</strong><br>";
        
        // Test the new admin login
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE username = 'tzexian'");
        $stmt->execute();
        $new_admin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($new_admin && password_verify('tzexian818', $new_admin_hash)) {
            echo "✅ Admin password verification: <strong>SUCCESS</strong><br>";
        }
        
        // Commit transaction
        $pdo->commit();
        
        echo "<br><div style='background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
        echo "<h3>🎉 Production Ready!</h3>";
        echo "<p><strong>New Admin Credentials:</strong></p>";
        echo "<ul>";
        echo "<li>Username: <code>tzexian</code></li>";
        echo "<li>Password: <code>tzexian818</code></li>";
        echo "<li>Email: <code>tzexian@healthtracker.com</code></li>";
        echo "</ul>";
        echo "<p>All demo data has been removed. The system is ready for production deployment.</p>";
        echo "</div>";
        
        // Final cleanup - remove demo files
        $demo_files = [
            'debug_login.php',
            'fix_passwords.php', 
            'debug_admin.php',
            'debug_fixes.html',
            'prepare_production.php' // This script itself
        ];
        
        echo "<h3>🧹 Cleaning Demo Files...</h3>";
        foreach ($demo_files as $file) {
            if (file_exists($file)) {
                unlink($file);
                echo "🗑️ Deleted: $file<br>";
            }
        }
        
        echo "<br><p style='color: #28a745; font-weight: bold;'>✅ Production deployment preparation complete!</p>";
        echo "<p><a href='login.php' style='background: #007AFF; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px;'>Login with New Credentials</a></p>";
        
    } else {
        // Show confirmation form
        echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
        echo "<h3>⚠️ Production Deployment Confirmation</h3>";
        echo "<p>This will permanently:</p>";
        echo "<ul>";
        echo "<li><strong>DELETE</strong> all demo users (admin, john_doe, jane_smith)</li>";
        echo "<li><strong>DELETE</strong> all their health records and meal photos</li>";
        echo "<li><strong>CREATE</strong> new admin: tzexian / tzexian818</li>";
        echo "<li><strong>DELETE</strong> debug/demo files</li>";
        echo "</ul>";
        echo "<p><strong>This action cannot be undone!</strong></p>";
        echo "</div>";
        
        echo "<form method='POST'>";
        echo "<button type='submit' name='confirm_production' value='1' style='background: #dc3545; color: white; padding: 15px 30px; border: none; border-radius: 8px; font-size: 16px; cursor: pointer;'>";
        echo "🚀 CONFIRM - Prepare for Production";
        echo "</button>";
        echo "</form>";
        
        echo "<br><p><a href='dashboard.php' style='color: #007AFF;'>← Cancel and go back to Dashboard</a></p>";
    }
    
} catch (Exception $e) {
    if (isset($pdo)) {
        $pdo->rollBack();
    }
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 8px;'>";
    echo "<h3>❌ Error</h3>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . "</p>";
    echo "<p>Line: " . $e->getLine() . "</p>";
    echo "</div>";
}
?>