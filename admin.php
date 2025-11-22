<?php
require_once 'includes/auth.php';
requireAdmin();

$pdo = getDBConnection();
$message = '';
$error = '';

// Handle admin actions
if ($_POST) {
    try {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'update_calories':
                $meal_photo_id = (int)$_POST['meal_photo_id'];
                $admin_calories = (int)$_POST['admin_calories'];
                $admin_notes = trim($_POST['admin_notes'] ?? '');
                
                $stmt = $pdo->prepare("UPDATE meal_photos SET admin_calories = ?, admin_notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$admin_calories, $admin_notes, $meal_photo_id]);
                
                // Log admin action
                $stmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, action, details) VALUES (?, 'update_calories', ?)");
                $stmt->execute([getCurrentUserId(), "Updated calories for meal photo ID $meal_photo_id to $admin_calories"]);
                
                $message = 'Calories updated successfully!';
                break;
                
            case 'update_health_record':
                $record_id = (int)$_POST['record_id'];
                $steps = (int)$_POST['steps'];
                $morning_weight = (float)$_POST['morning_weight'];
                $evening_weight = (float)$_POST['evening_weight'];
                $admin_notes = trim($_POST['admin_notes'] ?? '');
                
                $stmt = $pdo->prepare("UPDATE health_records SET steps = ?, morning_weight = ?, evening_weight = ?, admin_notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$steps, $morning_weight, $evening_weight, $admin_notes, $record_id]);
                
                // Log admin action
                $stmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, action, details) VALUES (?, 'update_health_record', ?)");
                $stmt->execute([getCurrentUserId(), "Updated health record ID $record_id"]);
                
                $message = 'Health record updated successfully!';
                break;
                
            case 'send_email':
                $user_id = $_POST['user_id'] ? (int)$_POST['user_id'] : null;
                $email_type = $_POST['email_type'];
                $subject = trim($_POST['subject']);
                $email_message = trim($_POST['message']);
                
                // Get recipient(s)
                if ($user_id) {
                    $stmt = $pdo->prepare("SELECT email, username FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $recipients = [$stmt->fetch(PDO::FETCH_ASSOC)];
                } else {
                    $stmt = $pdo->prepare("SELECT email, username FROM users WHERE is_admin = FALSE");
                    $stmt->execute();
                    $recipients = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                
                // Send emails (simplified - in production use proper SMTP)
                $sent_count = 0;
                foreach ($recipients as $recipient) {
                    $to = $recipient['email'];
                    $full_message = "Dear " . $recipient['username'] . ",\n\n" . $email_message . "\n\nBest regards,\nHealth Tracker Admin";
                    
                    // Use mail() function (configure your server for actual sending)
                    if (mail($to, $subject, $full_message, "From: admin@healthtracker.com")) {
                        $sent_count++;
                        
                        // Log email
                        $stmt = $pdo->prepare("INSERT INTO email_notifications (user_id, email_type, subject, message, sent_by) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$user_id, $email_type, $subject, $email_message, getCurrentUserId()]);
                    }
                }
                
                $message = "Email sent to $sent_count recipient(s)!";
                break;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get all users and their latest data
$stmt = $pdo->prepare("
    SELECT u.id, u.username, u.email, u.created_at,
           COUNT(hr.id) as total_records,
           MAX(hr.record_date) as last_record_date,
           AVG(hr.steps) as avg_steps,
           AVG((hr.morning_weight + hr.evening_weight) / 2) as avg_weight,
           SUM(hr.total_calories) as total_calories_consumed
    FROM users u
    LEFT JOIN health_records hr ON u.id = hr.user_id
    WHERE u.is_admin = FALSE
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user details if selected
$selected_user = null;
$user_records = [];
$user_photos = [];

if (isset($_GET['user_id'])) {
    $user_id = (int)$_GET['user_id'];
    
    // Get user info
    $stmt = $pdo->prepare("SELECT username, email FROM users WHERE id = ? AND is_admin = FALSE");
    $stmt->execute([$user_id]);
    $selected_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($selected_user) {
        // Get user's health records with IDs for editing
        $stmt = $pdo->prepare("
            SELECT id, record_date, steps, morning_weight, evening_weight, 
                   total_calories, breakfast_calories, lunch_calories, dinner_calories, admin_notes
            FROM health_records 
            WHERE user_id = ? 
            ORDER BY record_date DESC 
            LIMIT 30
        ");
        $stmt->execute([$user_id]);
        $user_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get user's meal photos with admin fields
        $stmt = $pdo->prepare("
            SELECT id, record_date, meal_type, photo_path, meal_description, 
                   calories, admin_calories, admin_notes, has_meal
            FROM meal_photos 
            WHERE user_id = ? 
            AND record_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ORDER BY record_date DESC, meal_type
        ");
        $stmt->execute([$user_id]);
        $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Organize photos by date
        foreach ($photos as $photo) {
            $user_photos[$photo['record_date']][] = $photo;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enhanced Admin Panel - Health Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Futuristic Admin Panel Styles */
        .admin-content {
            display: flex;
            gap: var(--space-xl);
            min-height: calc(100vh - 150px);
        }

        /* Advanced Glassmorphism Sidebar */
        .admin-sidebar {
            width: 350px;
            background: var(--glass-bg);
            backdrop-filter: blur(30px);
            -webkit-backdrop-filter: blur(30px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-2xl);
            padding: var(--space-xl);
            position: relative;
            overflow: hidden;
            box-shadow: var(--glass-shadow);
        }

        .admin-sidebar::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, var(--accent-blue), var(--accent-purple), var(--accent-pink));
        }

        .admin-sidebar h3 {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: var(--space-lg);
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Enhanced User List */
        .users-list {
            margin-bottom: var(--space-xl);
            max-height: 400px;
            overflow-y: auto;
            padding-right: var(--space-sm);
        }

        .user-item {
            margin-bottom: var(--space-md);
            transition: all var(--transition-medium);
        }

        .user-item a {
            display: block;
            padding: var(--space-lg);
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--radius-lg);
            text-decoration: none;
            color: var(--text-primary);
            transition: all var(--transition-medium);
            position: relative;
            overflow: hidden;
        }

        .user-item a::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(0, 122, 255, 0.1), transparent);
            transition: left 0.5s ease;
        }

        .user-item:hover a::before {
            left: 100%;
        }

        .user-item:hover a {
            transform: translateY(-2px);
            border-color: var(--accent-blue);
            box-shadow: 0 8px 25px rgba(0, 122, 255, 0.2);
        }

        .user-item.active a {
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            border-color: var(--accent-blue);
            box-shadow: 0 8px 25px rgba(0, 122, 255, 0.4);
            transform: translateY(-2px);
        }

        .user-item a strong {
            font-size: 1rem;
            font-weight: 600;
            display: block;
            margin-bottom: var(--space-xs);
        }

        .user-item a small {
            color: var(--text-tertiary);
            font-size: 0.875rem;
            display: block;
            margin-bottom: var(--space-sm);
        }

        .user-stats {
            display: flex;
            flex-wrap: wrap;
            gap: var(--space-sm);
            font-size: 0.75rem;
            color: var(--text-quaternary);
        }

        .user-stats span {
            background: rgba(255, 255, 255, 0.1);
            padding: var(--space-xs) var(--space-sm);
            border-radius: var(--radius-sm);
            backdrop-filter: blur(5px);
        }

        /* Modern Email Section */
        .quick-email {
            background: rgba(0, 122, 255, 0.1);
            border: 1px solid rgba(0, 122, 255, 0.2);
            border-radius: var(--radius-lg);
            padding: var(--space-lg);
            margin-top: var(--space-xl);
        }

        .quick-email h4 {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: var(--space-md);
            color: var(--accent-blue);
        }

        .quick-email select,
        .quick-email input,
        .quick-email textarea {
            width: 100%;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-md);
            padding: var(--space-sm) var(--space-md);
            color: var(--text-primary);
            font-size: 0.875rem;
            margin-bottom: var(--space-sm);
            transition: all var(--transition-fast);
            backdrop-filter: blur(10px);
        }

        .quick-email select:focus,
        .quick-email input:focus,
        .quick-email textarea:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(0, 122, 255, 0.1);
        }

        /* Enhanced Main Content */
        .admin-main {
            flex: 1;
            background: var(--glass-bg);
            backdrop-filter: blur(30px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-2xl);
            padding: var(--space-xl);
            position: relative;
            overflow: hidden;
        }

        .admin-main::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, var(--accent-purple), var(--accent-pink), var(--accent-blue));
        }

        /* Futuristic Tabs */
        .admin-tabs {
            display: flex;
            margin-bottom: var(--space-xl);
            background: rgba(255, 255, 255, 0.05);
            padding: var(--space-xs);
            border-radius: var(--radius-lg);
            backdrop-filter: blur(10px);
        }

        .admin-tab {
            padding: var(--space-md) var(--space-lg);
            background: transparent;
            border: none;
            cursor: pointer;
            border-radius: var(--radius-md);
            margin-right: var(--space-xs);
            color: var(--text-secondary);
            font-weight: 500;
            transition: all var(--transition-medium);
            position: relative;
            overflow: hidden;
        }

        .admin-tab::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            opacity: 0;
            transition: opacity var(--transition-medium);
        }

        .admin-tab span {
            position: relative;
            z-index: 1;
        }

        .admin-tab:hover::before {
            opacity: 0.1;
        }

        .admin-tab.active {
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            color: white;
            box-shadow: 0 4px 15px rgba(0, 122, 255, 0.3);
        }

        .admin-tab.active::before {
            opacity: 1;
        }

        /* Tab Content */
        .tab-content {
            display: none;
            opacity: 0;
            transform: translateY(10px);
            transition: all var(--transition-medium);
        }

        .tab-content.active {
            display: block;
            opacity: 1;
            transform: translateY(0);
        }

        /* System Stats Cards */
        .system-stats .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: var(--space-lg);
            margin-top: var(--space-xl);
        }

        .system-stats .stat-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-xl);
            padding: var(--space-xl);
            text-align: center;
            transition: all var(--transition-medium);
            position: relative;
            overflow: hidden;
        }

        .system-stats .stat-card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: conic-gradient(from 0deg, transparent, rgba(0, 122, 255, 0.1), transparent);
            animation: rotate 6s linear infinite;
            opacity: 0;
            transition: opacity var(--transition-medium);
        }

        .system-stats .stat-card:hover::before {
            opacity: 1;
        }

        .system-stats .stat-card:hover {
            transform: translateY(-4px) scale(1.02);
            border-color: var(--accent-blue);
            box-shadow: 0 20px 40px rgba(0, 122, 255, 0.2);
        }

        /* Photo Grid Enhancement */
        .photo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: var(--space-lg);
            margin: var(--space-xl) 0;
        }

        .photo-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-lg);
            overflow: hidden;
            transition: all var(--transition-medium);
            position: relative;
        }

        .photo-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, var(--accent-blue), var(--accent-purple));
            transform: scaleX(0);
            transition: transform var(--transition-medium);
        }

        .photo-card:hover::before {
            transform: scaleX(1);
        }

        .photo-card:hover {
            transform: translateY(-4px);
            border-color: var(--accent-blue);
            box-shadow: 0 15px 30px rgba(0, 122, 255, 0.2);
        }

        .photo-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            cursor: pointer;
            transition: transform var(--transition-medium);
        }

        .photo-card:hover img {
            transform: scale(1.05);
        }

        .photo-card .info {
            padding: var(--space-lg);
        }

        .photo-card h5 {
            margin: 0 0 var(--space-sm) 0;
            color: var(--accent-blue);
            font-weight: 600;
        }

        /* Enhanced Edit Forms */
        .edit-form {
            background: rgba(0, 122, 255, 0.05);
            border: 1px solid rgba(0, 122, 255, 0.1);
            border-radius: var(--radius-lg);
            padding: var(--space-lg);
            margin: var(--space-md) 0;
            backdrop-filter: blur(10px);
        }

        .edit-form input,
        .edit-form textarea {
            width: 100%;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-md);
            padding: var(--space-sm) var(--space-md);
            color: var(--text-primary);
            margin-bottom: var(--space-sm);
            transition: all var(--transition-fast);
            backdrop-filter: blur(5px);
        }

        .edit-form input:focus,
        .edit-form textarea:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(0, 122, 255, 0.1);
            background: rgba(255, 255, 255, 0.1);
        }

        /* Enhanced Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(10px);
        }

        .modal-content {
            margin: 5% auto;
            display: block;
            max-width: 90%;
            max-height: 80%;
            border-radius: var(--radius-lg);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
        }

        .close {
            position: absolute;
            top: 20px;
            right: 30px;
            color: var(--text-primary);
            font-size: 2.5rem;
            font-weight: 300;
            cursor: pointer;
            transition: all var(--transition-fast);
            z-index: 2001;
        }

        .close:hover {
            color: var(--accent-red);
            transform: scale(1.1);
        }

        /* Scrollbar Styling */
        .users-list::-webkit-scrollbar {
            width: 6px;
        }

        .users-list::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 3px;
        }

        .users-list::-webkit-scrollbar-thumb {
            background: var(--accent-blue);
            border-radius: 3px;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .admin-content {
                flex-direction: column;
            }
            
            .admin-sidebar {
                width: 100%;
                margin-bottom: var(--space-lg);
            }
            
            .users-list {
                max-height: 300px;
            }
        }

        @media (max-width: 768px) {
            .admin-tabs {
                flex-wrap: wrap;
                gap: var(--space-xs);
            }
            
            .admin-tab {
                flex: 1;
                text-align: center;
                margin-right: 0;
            }
            
            .photo-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <nav>
            <h1>Health Tracker - Enhanced Admin Panel</h1>
            <div class="nav-links">
                <span>Admin: <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="dashboard.php">My Dashboard</a>
                <a href="admin.php" class="active">Admin Panel</a>
                <a href="export_excel.php" target="_blank">Export Data</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>
        
        <div class="content">
            <div class="admin-content">
            <div class="admin-sidebar">
                <h3>All Users (<?php echo count($users); ?>)</h3>
                <div class="users-list">
                    <?php foreach ($users as $user): ?>
                        <div class="user-item <?php echo isset($_GET['user_id']) && $_GET['user_id'] == $user['id'] ? 'active' : ''; ?>">
                            <a href="?user_id=<?php echo $user['id']; ?>">
                                <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                <small><?php echo htmlspecialchars($user['email']); ?></small>
                                <div class="user-stats">
                                    <span><?php echo $user['total_records']; ?> records</span>
                                    <span><?php echo number_format($user['total_calories_consumed']); ?> total calories</span>
                                    <?php if ($user['last_record_date']): ?>
                                        <span>Last: <?php echo date('M j', strtotime($user['last_record_date'])); ?></span>
                                    <?php endif; ?>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Quick Email Section -->
                <div class="quick-email">
                    <h4>📧 Quick Email</h4>
                    <form method="POST">
                        <input type="hidden" name="action" value="send_email">
                        <select name="email_type" required>
                            <option value="reminder">📅 Reminder</option>
                            <option value="weekly_summary">📊 Weekly Summary</option>
                            <option value="custom">✉️ Custom</option>
                        </select>
                        <input type="text" name="subject" placeholder="Email subject" required>
                        <textarea name="message" placeholder="Your message..." rows="3" required></textarea>
                        <button type="submit" class="btn-primary btn-small">Send to All Users</button>
                    </form>
                </div>
            </div>
            
            <div class="admin-main">
                <?php if ($message): ?>
                    <div class="success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($selected_user): ?>
                    <h2><?php echo htmlspecialchars($selected_user['username']); ?>'s Health Data</h2>
                    
                    <!-- Admin Tabs -->
                    <div class="admin-tabs">
                        <button class="admin-tab active" onclick="showTab('overview')"><span>📊 Overview</span></button>
                        <button class="admin-tab" onclick="showTab('photos')"><span>🍽️ Photos & Calories</span></button>
                        <button class="admin-tab" onclick="showTab('records')"><span>✏️ Edit Records</span></button>
                        <button class="admin-tab" onclick="showTab('charts')"><span>📈 Charts</span></button>
                    </div>
                    
                    <!-- Overview Tab -->
                    <div id="overview" class="tab-content active">
                        <?php if (!empty($user_records)): ?>
                            <div class="user-overview">
                                <div class="stats-grid">
                                    <div class="stat-card">
                                        <h4>Total Records</h4>
                                        <div class="stat-value"><?php echo count($user_records); ?> days</div>
                                    </div>
                                    <div class="stat-card">
                                        <h4>Average Steps</h4>
                                        <div class="stat-value"><?php echo number_format(array_sum(array_column($user_records, 'steps')) / count($user_records)); ?></div>
                                    </div>
                                    <div class="stat-card">
                                        <h4>Total Calories</h4>
                                        <div class="stat-value"><?php echo number_format(array_sum(array_column($user_records, 'total_calories'))); ?></div>
                                    </div>
                                    <div class="stat-card">
                                        <h4>Latest Record</h4>
                                        <div class="stat-value"><?php echo date('M j, Y', strtotime($user_records[0]['record_date'])); ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Photos & Calories Tab -->
                    <div id="photos" class="tab-content">
                        <h3>Meal Photos & Calorie Management</h3>
                        <?php if (!empty($user_photos)): ?>
                            <?php foreach ($user_photos as $date => $daily_photos): ?>
                                <div style="margin-bottom: 2rem;">
                                    <h4><?php echo date('F j, Y', strtotime($date)); ?></h4>
                                    <div class="photo-grid">
                                        <?php foreach ($daily_photos as $photo): ?>
                                            <div class="photo-card">
                                                <?php if ($photo['photo_path'] && !strpos($photo['photo_path'], 'no_photo_')): ?>
                                                    <img src="<?php echo htmlspecialchars($photo['photo_path']); ?>" 
                                                         alt="<?php echo ucfirst($photo['meal_type']); ?>" 
                                                         onclick="openModal('<?php echo htmlspecialchars($photo['photo_path']); ?>')">
                                                <?php else: ?>
                                                    <div style="height: 150px; background: #f0f0f0; display: flex; align-items: center; justify-content: center; color: #666;">
                                                        No Photo
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <div class="info">
                                                    <h5><?php echo ucfirst($photo['meal_type']); ?></h5>
                                                    <p style="font-size: 0.9rem; margin: 0.25rem 0;"><?php echo htmlspecialchars($photo['meal_description']); ?></p>
                                                    <p style="font-size: 0.8rem; color: #666; margin: 0.25rem 0;">
                                                        User Calories: <?php echo $photo['calories'] ?: 'Not set'; ?><br>
                                                        Admin Calories: <strong><?php echo $photo['admin_calories'] ?: 'Not set'; ?></strong>
                                                    </p>
                                                    
                                                    <!-- Admin Calorie Edit Form -->
                                                    <form method="POST" class="edit-form">
                                                        <input type="hidden" name="action" value="update_calories">
                                                        <input type="hidden" name="meal_photo_id" value="<?php echo $photo['id']; ?>">
                                                        <input type="number" name="admin_calories" placeholder="Admin calories" 
                                                               value="<?php echo $photo['admin_calories']; ?>" class="calories-input">
                                                        <textarea name="admin_notes" placeholder="Admin notes" rows="2"><?php echo htmlspecialchars($photo['admin_notes']); ?></textarea>
                                                        <button type="submit" class="btn-primary btn-small">Update</button>
                                                    </form>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>No meal photos found for this user.</p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Edit Records Tab -->
                    <div id="records" class="tab-content">
                        <h3>Edit Health Records</h3>
                        <?php if (!empty($user_records)): ?>
                            <div style="max-height: 600px; overflow-y: auto;">
                                <?php foreach ($user_records as $record): ?>
                                    <div class="edit-form" style="margin-bottom: 1rem;">
                                        <h4><?php echo date('F j, Y', strtotime($record['record_date'])); ?></h4>
                                        <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem;">
                                            <input type="hidden" name="action" value="update_health_record">
                                            <input type="hidden" name="record_id" value="<?php echo $record['id']; ?>">
                                            
                                            <div>
                                                <label>Steps:</label>
                                                <input type="number" name="steps" value="<?php echo $record['steps']; ?>" required>
                                            </div>
                                            
                                            <div>
                                                <label>Morning Weight (kg):</label>
                                                <input type="number" name="morning_weight" step="0.1" value="<?php echo $record['morning_weight']; ?>" required>
                                            </div>
                                            
                                            <div>
                                                <label>Evening Weight (kg):</label>
                                                <input type="number" name="evening_weight" step="0.1" value="<?php echo $record['evening_weight']; ?>" required>
                                            </div>
                                            
                                            <div style="grid-column: 1 / -1;">
                                                <label>Admin Notes:</label>
                                                <textarea name="admin_notes" rows="2"><?php echo htmlspecialchars($record['admin_notes']); ?></textarea>
                                            </div>
                                            
                                            <div>
                                                <button type="submit" class="btn-primary btn-small">Update Record</button>
                                            </div>
                                        </form>
                                        
                                        <div style="margin-top: 0.5rem; font-size: 0.9rem; color: #666;">
                                            Total Calories: <?php echo $record['total_calories']; ?> 
                                            (B: <?php echo $record['breakfast_calories']; ?>, 
                                             L: <?php echo $record['lunch_calories']; ?>, 
                                             D: <?php echo $record['dinner_calories']; ?>)
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p>No health records found for this user.</p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Charts Tab -->
                    <div id="charts" class="tab-content">
                        <h3>User Progress Charts</h3>
                        <?php if (!empty($user_records)): ?>
                            <div class="charts-container">
                                <div class="chart-section">
                                    <h4>Steps & Calories Trend</h4>
                                    <canvas id="userStepsCaloriesChart"></canvas>
                                </div>
                                
                                <div class="chart-section">
                                    <h4>Weight Trend</h4>
                                    <canvas id="userWeightChart"></canvas>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php else: ?>
                    <div class="admin-welcome">
                        <h2>Welcome to the Enhanced Admin Panel</h2>
                        <p>Select a user from the sidebar to access:</p>
                        <ul>
                            <li><strong>Photos & Calories:</strong> View all meal photos with zoom functionality, add admin calorie values</li>
                            <li><strong>Edit Records:</strong> Modify user health data (steps, weight, notes)</li>
                            <li><strong>Charts:</strong> Visual analytics including calorie trends</li>
                            <li><strong>Email System:</strong> Send notifications to users</li>
                            <li><strong>Export Data:</strong> Download Excel reports</li>
                        </ul>
                        
                        <div class="system-stats">
                            <h3>System Overview</h3>
                            <div class="stats-grid">
                                <div class="stat-card">
                                    <h4>Total Users</h4>
                                    <div class="stat-value"><?php echo count($users); ?></div>
                                </div>
                                <div class="stat-card">
                                    <h4>Active Users</h4>
                                    <div class="stat-value"><?php echo count(array_filter($users, function($u) { return $u['total_records'] > 0; })); ?></div>
                                </div>
                                <div class="stat-card">
                                    <h4>Total Records</h4>
                                    <div class="stat-value"><?php echo array_sum(array_column($users, 'total_records')); ?></div>
                                </div>
                                <div class="stat-card">
                                    <h4>Total Calories Tracked</h4>
                                    <div class="stat-value"><?php echo number_format(array_sum(array_column($users, 'total_calories_consumed'))); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    </div>

    <!-- Photo Modal -->
    <div id="photoModal" class="modal">
        <span class="close" onclick="closeModal()">&times;</span>
        <img class="modal-content" id="modalImage">
    </div>

    <script>
        // Tab functionality
        function showTab(tabName) {
            const tabs = document.querySelectorAll('.admin-tab');
            const contents = document.querySelectorAll('.tab-content');
            
            tabs.forEach(tab => tab.classList.remove('active'));
            contents.forEach(content => content.classList.remove('active'));
            
            // Find the clicked button (handle both button and span clicks)
            const clickedButton = event.target.closest('.admin-tab');
            if (clickedButton) {
                clickedButton.classList.add('active');
            }
            
            // Show the corresponding tab content
            const targetContent = document.getElementById(tabName);
            if (targetContent) {
                targetContent.classList.add('active');
            }
        }
        
        // Photo modal functionality
        function openModal(photoPath) {
            document.getElementById('photoModal').style.display = 'block';
            document.getElementById('modalImage').src = photoPath;
        }
        
        function closeModal() {
            document.getElementById('photoModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('photoModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
        
        // Charts (if user selected)
        <?php if ($selected_user && !empty($user_records)): ?>
        const userRecords = <?php echo json_encode(array_reverse($user_records)); ?>;
        const dates = userRecords.map(r => new Date(r.record_date).toLocaleDateString('en-US', {month: 'short', day: 'numeric'}));
        const steps = userRecords.map(r => parseInt(r.steps));
        const calories = userRecords.map(r => parseInt(r.total_calories));
        const morningWeights = userRecords.map(r => r.morning_weight ? parseFloat(r.morning_weight) : null);
        const eveningWeights = userRecords.map(r => r.evening_weight ? parseFloat(r.evening_weight) : null);

        // Steps & Calories Chart
        const userStepsCaloriesCtx = document.getElementById('userStepsCaloriesChart').getContext('2d');
        new Chart(userStepsCaloriesCtx, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [{
                    label: 'Daily Steps',
                    data: steps,
                    borderColor: '#4CAF50',
                    backgroundColor: 'rgba(76, 175, 80, 0.1)',
                    borderWidth: 2,
                    yAxisID: 'y'
                }, {
                    label: 'Daily Calories',
                    data: calories,
                    borderColor: '#FF9800',
                    backgroundColor: 'rgba(255, 152, 0, 0.1)',
                    borderWidth: 2,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        beginAtZero: true,
                        title: { display: true, text: 'Steps' }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        beginAtZero: true,
                        title: { display: true, text: 'Calories' },
                        grid: { drawOnChartArea: false }
                    }
                }
            }
        });

        // Weight Chart
        const userWeightCtx = document.getElementById('userWeightChart').getContext('2d');
        new Chart(userWeightCtx, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [{
                    label: 'Morning Weight (kg)',
                    data: morningWeights,
                    borderColor: '#2196F3',
                    backgroundColor: 'rgba(33, 150, 243, 0.1)',
                    borderWidth: 2,
                    fill: false
                }, {
                    label: 'Evening Weight (kg)',
                    data: eveningWeights,
                    borderColor: '#FF9800',
                    backgroundColor: 'rgba(255, 152, 0, 0.1)',
                    borderWidth: 2,
                    fill: false
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: false }
                }
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>