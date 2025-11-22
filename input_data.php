<?php
require_once 'includes/auth.php';
requireLogin();

$pdo = getDBConnection();
$user_id = getCurrentUserId();
$today = date('Y-m-d');

$message = '';
$error = '';

// Get today's existing data if any
$stmt = $pdo->prepare("SELECT * FROM health_records WHERE user_id = ? AND record_date = ?");
$stmt->execute([$user_id, $today]);
$existing_record = $stmt->fetch(PDO::FETCH_ASSOC);

// Get existing meal photos for today - FIXED: Now properly handles separate meals
$stmt = $pdo->prepare("SELECT meal_type, photo_path, meal_description, calories, has_meal FROM meal_photos WHERE user_id = ? AND record_date = ?");
$stmt->execute([$user_id, $today]);
$existing_photos = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $existing_photos[$row['meal_type']] = $row;
}

if ($_POST) {
    try {
        // Validate required health metrics
        if (empty($_POST['steps']) || empty($_POST['morning_weight']) || empty($_POST['evening_weight'])) {
            throw new Exception('All health metrics (steps, morning weight, evening weight) are required.');
        }
        
        $steps = (int)$_POST['steps'];
        $morning_weight = (float)$_POST['morning_weight'];
        $evening_weight = (float)$_POST['evening_weight'];
        
        // Calculate total calories
        $breakfast_calories = isset($_POST['breakfast_calories']) ? (int)$_POST['breakfast_calories'] : 0;
        $lunch_calories = isset($_POST['lunch_calories']) ? (int)$_POST['lunch_calories'] : 0;
        $dinner_calories = isset($_POST['dinner_calories']) ? (int)$_POST['dinner_calories'] : 0;
        $total_calories = $breakfast_calories + $lunch_calories + $dinner_calories;
        
        // Insert or update health record
        if ($existing_record) {
            $stmt = $pdo->prepare("UPDATE health_records SET steps = ?, morning_weight = ?, evening_weight = ?, total_calories = ?, breakfast_calories = ?, lunch_calories = ?, dinner_calories = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ? AND record_date = ?");
            $stmt->execute([$steps, $morning_weight, $evening_weight, $total_calories, $breakfast_calories, $lunch_calories, $dinner_calories, $user_id, $today]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO health_records (user_id, record_date, steps, morning_weight, evening_weight, total_calories, breakfast_calories, lunch_calories, dinner_calories) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $today, $steps, $morning_weight, $evening_weight, $total_calories, $breakfast_calories, $lunch_calories, $dinner_calories]);
        }
        
        // FIXED: Handle each meal separately to prevent overwrites
        $meal_types = ['breakfast', 'lunch', 'dinner'];
        $upload_dir = 'uploads/';
        
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        foreach ($meal_types as $meal_type) {
            $has_meal = isset($_POST[$meal_type . '_has_meal']);
            $meal_description = trim($_POST[$meal_type . '_description'] ?? '');
            $meal_calories = isset($_POST[$meal_type . '_calories']) ? (int)$_POST[$meal_type . '_calories'] : 0;
            
            // Delete existing meal record if unchecking "had meal"
            if (!$has_meal) {
                if (isset($existing_photos[$meal_type])) {
                    $stmt = $pdo->prepare("DELETE FROM meal_photos WHERE user_id = ? AND record_date = ? AND meal_type = ?");
                    $stmt->execute([$user_id, $today, $meal_type]);
                    
                    // Delete old photo file if it exists and is not a placeholder
                    if ($existing_photos[$meal_type]['photo_path'] && 
                        file_exists($existing_photos[$meal_type]['photo_path']) && 
                        !strpos($existing_photos[$meal_type]['photo_path'], 'no_photo_')) {
                        unlink($existing_photos[$meal_type]['photo_path']);
                    }
                }
                continue;
            }
            
            // Handle photo upload - FIXED: Each meal type handled independently
            $photo_path = null;
            if (isset($_FILES[$meal_type]) && $_FILES[$meal_type]['error'] == UPLOAD_ERR_OK) {
                $file = $_FILES[$meal_type];
                $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    // Create unique filename for each meal type and date
                    $filename = $user_id . '_' . $today . '_' . $meal_type . '_' . time() . '.' . $file_extension;
                    $photo_path = $upload_dir . $filename;
                    
                    if (move_uploaded_file($file['tmp_name'], $photo_path)) {
                        // Delete old photo if exists (but keep record for different meals)
                        if (isset($existing_photos[$meal_type]) && 
                            $existing_photos[$meal_type]['photo_path'] && 
                            file_exists($existing_photos[$meal_type]['photo_path']) && 
                            !strpos($existing_photos[$meal_type]['photo_path'], 'no_photo_')) {
                            unlink($existing_photos[$meal_type]['photo_path']);
                        }
                    } else {
                        $photo_path = null;
                    }
                }
            } else {
                // Keep existing photo path if no new upload
                $photo_path = isset($existing_photos[$meal_type]) ? $existing_photos[$meal_type]['photo_path'] : null;
            }
            
            // FIXED: Use REPLACE INTO or INSERT...ON DUPLICATE KEY UPDATE for proper meal handling
            if (isset($existing_photos[$meal_type])) {
                // Update existing meal record
                if ($photo_path) {
                    $stmt = $pdo->prepare("UPDATE meal_photos SET has_meal = ?, meal_description = ?, calories = ?, photo_path = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ? AND record_date = ? AND meal_type = ?");
                    $stmt->execute([true, $meal_description, $meal_calories, $photo_path, $user_id, $today, $meal_type]);
                } else {
                    $stmt = $pdo->prepare("UPDATE meal_photos SET has_meal = ?, meal_description = ?, calories = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ? AND record_date = ? AND meal_type = ?");
                    $stmt->execute([true, $meal_description, $meal_calories, $user_id, $today, $meal_type]);
                }
            } else {
                // Insert new meal record
                if (!$photo_path) {
                    // Create placeholder for meals without photos
                    $placeholder_path = $upload_dir . 'no_photo_' . $user_id . '_' . $today . '_' . $meal_type . '.txt';
                    file_put_contents($placeholder_path, 'No photo uploaded for this meal');
                    $photo_path = $placeholder_path;
                }
                
                $stmt = $pdo->prepare("INSERT INTO meal_photos (user_id, record_date, meal_type, has_meal, meal_description, calories, photo_path) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $today, $meal_type, true, $meal_description, $meal_calories, $photo_path]);
            }
        }
        
        $message = 'Data saved successfully! Each meal is now stored separately.';
        
        // Refresh existing data
        $stmt = $pdo->prepare("SELECT * FROM health_records WHERE user_id = ? AND record_date = ?");
        $stmt->execute([$user_id, $today]);
        $existing_record = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->prepare("SELECT meal_type, photo_path, meal_description, calories, has_meal FROM meal_photos WHERE user_id = ? AND record_date = ?");
        $stmt->execute([$user_id, $today]);
        $existing_photos = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $existing_photos[$row['meal_type']] = $row;
        }
        
    } catch(Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Daily Data - Health Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Futuristic Meal Tracking Styles */
        .page-header {
            text-align: center;
            margin-bottom: var(--space-3xl);
            padding: var(--space-2xl) 0;
        }

        .page-header h2 {
            font-size: clamp(2rem, 5vw, 3rem);
            font-weight: 700;
            margin-bottom: var(--space-md);
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple), var(--accent-pink));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-header .date-display {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-lg);
            padding: var(--space-sm) var(--space-lg);
            font-size: 0.875rem;
            color: var(--text-tertiary);
            display: inline-block;
        }

        /* Enhanced Form Sections */
        .form-section {
            background: var(--glass-bg);
            backdrop-filter: blur(30px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-2xl);
            padding: var(--space-2xl);
            margin-bottom: var(--space-xl);
            position: relative;
            overflow: hidden;
            transition: all var(--transition-medium);
        }

        .form-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, var(--accent-blue), var(--accent-purple));
        }

        .form-section:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 40px rgba(0, 122, 255, 0.15);
        }

        .form-section h3 {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: var(--space-lg);
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: var(--space-md);
        }

        .section-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        /* Collapsible Meal Cards */
        .meal-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-xl);
            margin-bottom: var(--space-lg);
            overflow: hidden;
            transition: all var(--transition-medium);
            position: relative;
        }

        .meal-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
        }

        .meal-card.expanded {
            transform: scale(1.02);
            border-color: var(--accent-blue);
            box-shadow: 0 15px 30px rgba(0, 122, 255, 0.2);
        }

        .meal-card.expanded::before {
            background: linear-gradient(90deg, var(--accent-blue), var(--accent-purple), var(--accent-pink));
            height: 2px;
        }

        /* Meal Header */
        .meal-header {
            padding: var(--space-lg) var(--space-xl);
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: var(--space-lg);
            transition: all var(--transition-fast);
            position: relative;
        }

        .meal-header:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .meal-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            transition: all var(--transition-medium);
        }

        .meal-card.expanded .meal-icon {
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(0, 122, 255, 0.3);
        }

        .meal-title {
            flex: 1;
        }

        .meal-title h4 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: var(--space-xs);
        }

        .meal-status {
            font-size: 0.875rem;
            color: var(--text-tertiary);
        }

        .meal-toggle {
            display: flex;
            align-items: center;
            gap: var(--space-md);
        }

        /* Custom Checkbox */
        .custom-checkbox {
            position: relative;
            width: 24px;
            height: 24px;
        }

        .custom-checkbox input {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .checkbox-visual {
            width: 24px;
            height: 24px;
            border: 2px solid var(--glass-border);
            border-radius: var(--radius-sm);
            background: var(--glass-bg);
            backdrop-filter: blur(5px);
            transition: all var(--transition-medium);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .custom-checkbox input:checked + .checkbox-visual {
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            border-color: var(--accent-blue);
            box-shadow: 0 4px 15px rgba(0, 122, 255, 0.3);
        }

        .custom-checkbox input:checked + .checkbox-visual::after {
            content: '✓';
            color: white;
            font-weight: bold;
            font-size: 0.875rem;
        }

        /* Expand Arrow */
        .expand-arrow {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all var(--transition-medium);
        }

        .meal-card.expanded .expand-arrow {
            transform: rotate(180deg);
            background: var(--accent-blue);
        }

        /* Meal Details with Animation */
        .meal-details {
            max-height: 0;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            opacity: 0;
        }

        .meal-details.expanded {
            max-height: 800px;
            opacity: 1;
            padding: 0 var(--space-xl) var(--space-xl);
        }

        .meal-details-content {
            background: rgba(255, 255, 255, 0.03);
            border-radius: var(--radius-lg);
            padding: var(--space-lg);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Enhanced Form Elements */
        .form-row {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: var(--space-lg);
            margin-bottom: var(--space-lg);
            align-items: start;
        }

        .form-group label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-secondary);
            margin-bottom: var(--space-sm);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group textarea,
        .form-group input[type="number"],
        .form-group input[type="file"] {
            width: 100%;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-md);
            padding: var(--space-md);
            color: var(--text-primary);
            font-size: 1rem;
            transition: all var(--transition-medium);
            backdrop-filter: blur(10px);
            resize: vertical;
        }

        .form-group textarea:focus,
        .form-group input:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(0, 122, 255, 0.1);
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-1px);
        }

        .calories-input {
            max-width: 150px;
        }

        .calories-input input {
            text-align: right;
            font-weight: 600;
            font-size: 1.125rem;
        }

        /* Photo Upload Section */
        .photo-upload {
            margin-top: var(--space-lg);
            padding: var(--space-lg);
            background: rgba(0, 122, 255, 0.05);
            border: 2px dashed rgba(0, 122, 255, 0.3);
            border-radius: var(--radius-lg);
            text-align: center;
            transition: all var(--transition-medium);
        }

        .photo-upload:hover {
            border-color: var(--accent-blue);
            background: rgba(0, 122, 255, 0.1);
        }

        .photo-upload.has-photo {
            border-style: solid;
            border-color: var(--accent-green);
            background: rgba(50, 215, 75, 0.05);
        }

        .upload-icon {
            font-size: 3rem;
            margin-bottom: var(--space-md);
            opacity: 0.6;
        }

        .existing-photo {
            margin-bottom: var(--space-lg);
            text-align: center;
        }

        .meal-thumbnail {
            max-width: 200px;
            height: auto;
            border-radius: var(--radius-lg);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
            transition: transform var(--transition-medium);
        }

        .meal-thumbnail:hover {
            transform: scale(1.05);
        }

        /* Calories Summary */
        .calories-summary {
            background: linear-gradient(135deg, rgba(0, 122, 255, 0.1), rgba(88, 86, 214, 0.1));
            border: 1px solid rgba(0, 122, 255, 0.2);
            border-radius: var(--radius-xl);
            padding: var(--space-xl);
            margin-top: var(--space-xl);
            text-align: center;
        }

        .calories-summary h4 {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: var(--space-md);
            color: var(--accent-blue);
        }

        .total-calories {
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Enhanced Health Metrics */
        .health-metrics {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: var(--space-lg);
        }

        .metric-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-lg);
            padding: var(--space-lg);
            transition: all var(--transition-medium);
        }

        .metric-card:hover {
            transform: translateY(-2px);
            border-color: var(--accent-blue);
        }

        .metric-card .form-group input {
            font-size: 1.25rem;
            font-weight: 600;
            text-align: center;
        }

        .field-help {
            font-size: 0.75rem;
            color: var(--text-quaternary);
            margin-top: var(--space-xs);
            text-align: center;
        }

        /* Submit Button Enhancement */
        .submit-section {
            text-align: center;
            margin-top: var(--space-3xl);
        }

        .btn-large {
            padding: var(--space-lg) var(--space-3xl);
            font-size: 1.125rem;
            font-weight: 600;
            position: relative;
            overflow: hidden;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .health-metrics {
                grid-template-columns: 1fr;
            }
            
            .meal-header {
                padding: var(--space-md);
                flex-direction: column;
                text-align: center;
                gap: var(--space-md);
            }
            
            .meal-details.expanded {
                padding: 0 var(--space-md) var(--space-md);
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <nav>
            <h1>Health Tracker</h1>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="input_data.php" class="active">Input Data</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>
        
        <div class="content">
            <div class="page-header">
                <h2>Daily Health Tracking</h2>
                <div class="date-indicator"><?php echo date('l, F j, Y'); ?></div>
            </div>
            
            <?php if ($message): ?>
                <div class="success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data" class="data-form">
                <div class="form-section">
                    <h3><div class="section-icon">📊</div>Health Metrics</h3>
                    
                    <div class="health-metrics">
                        <div class="metric-card">
                            <div class="form-group required-field">
                                <label for="steps">Step Count</label>
                                <input type="number" id="steps" name="steps" min="0" 
                                       value="<?php echo $existing_record['steps'] ?? ''; ?>" 
                                       placeholder="10,000" required>
                                <div class="field-help">Enter your total steps for today</div>
                            </div>
                        </div>
                        
                        <div class="metric-card">
                            <div class="form-group required-field">
                                <label for="morning_weight">Morning Weight (kg)</label>
                                <input type="number" id="morning_weight" name="morning_weight" step="0.1" min="0" 
                                       value="<?php echo $existing_record['morning_weight'] ?? ''; ?>" 
                                       placeholder="70.5" required>
                                <div class="field-help">Weigh yourself first thing in the morning</div>
                            </div>
                        </div>
                        
                        <div class="metric-card">
                            <div class="form-group required-field">
                                <label for="evening_weight">Evening Weight (kg)</label>
                                <input type="number" id="evening_weight" name="evening_weight" step="0.1" min="0" 
                                       value="<?php echo $existing_record['evening_weight'] ?? ''; ?>" 
                                       placeholder="71.0" required>
                                <div class="field-help">Weigh yourself before bed</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3><div class="section-icon">🍽️</div>Meal Tracking</h3>
                    
                    <?php foreach (['breakfast', 'lunch', 'dinner'] as $meal): ?>
                        <?php 
                        $meal_data = $existing_photos[$meal] ?? null;
                        $has_meal = $meal_data && $meal_data['has_meal'];
                        $meal_description = $meal_data['meal_description'] ?? '';
                        $meal_calories = $meal_data['calories'] ?? '';
                        $meal_icons = ['breakfast' => '🌅', 'lunch' => '☀️', 'dinner' => '🌙'];
                        ?>
                        
                        <div class="meal-card <?php echo $has_meal ? 'expanded' : ''; ?>" data-meal="<?php echo $meal; ?>">
                            <div class="meal-header" onclick="toggleMealCard('<?php echo $meal; ?>')">
                                <div class="meal-icon"><?php echo $meal_icons[$meal]; ?></div>
                                <div class="meal-title">
                                    <h4><?php echo ucfirst($meal); ?></h4>
                                    <div class="meal-status">
                                        <?php if ($has_meal): ?>
                                            <?php echo $meal_calories ? $meal_calories . ' calories' : 'Meal recorded'; ?>
                                        <?php else: ?>
                                            Not recorded yet
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="meal-toggle">
                                    <div class="custom-checkbox">
                                        <input type="checkbox" name="<?php echo $meal; ?>_has_meal" 
                                               value="1" <?php echo $has_meal ? 'checked' : ''; ?>
                                               onchange="toggleMealDetails('<?php echo $meal; ?>')">
                                        <div class="checkbox-visual"></div>
                                    </div>
                                    <div class="expand-arrow">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <polyline points="6,9 12,15 18,9"></polyline>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="meal-details <?php echo $has_meal ? 'expanded' : ''; ?>" id="<?php echo $meal; ?>_details">
                                <div class="meal-details-content">
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="<?php echo $meal; ?>_description">What did you eat?</label>
                                            <textarea id="<?php echo $meal; ?>_description" 
                                                    name="<?php echo $meal; ?>_description" 
                                                    rows="3" 
                                                    placeholder="Describe your <?php echo $meal; ?>..."><?php echo htmlspecialchars($meal_description); ?></textarea>
                                        </div>
                                        
                                        <div class="form-group calories-input">
                                            <label for="<?php echo $meal; ?>_calories">Calories</label>
                                            <input type="number" id="<?php echo $meal; ?>_calories" 
                                                   name="<?php echo $meal; ?>_calories" 
                                                   min="0" max="5000"
                                                   value="<?php echo $meal_calories; ?>"
                                                   placeholder="0">
                                            <div class="field-help">Estimated calories</div>
                                        </div>
                                    </div>
                                    
                                    <?php if ($meal_data && $meal_data['photo_path'] && !strpos($meal_data['photo_path'], 'no_photo_')): ?>
                                        <div class="existing-photo">
                                            <img src="<?php echo htmlspecialchars($meal_data['photo_path']); ?>" 
                                                 alt="<?php echo ucfirst($meal); ?>" class="meal-thumbnail">
                                            <p style="margin-top: var(--space-sm); color: var(--text-tertiary); font-size: 0.875rem;">Current photo</p>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="photo-upload <?php echo ($meal_data && $meal_data['photo_path'] && !strpos($meal_data['photo_path'], 'no_photo_')) ? 'has-photo' : ''; ?>">
                                        <div class="upload-icon">📸</div>
                                        <label for="<?php echo $meal; ?>" style="cursor: pointer; font-weight: 600; color: var(--accent-blue);">
                                            <?php echo ($meal_data && $meal_data['photo_path'] && !strpos($meal_data['photo_path'], 'no_photo_')) ? 'Update Photo' : 'Upload Photo'; ?>
                                        </label>
                                        <input type="file" id="<?php echo $meal; ?>" name="<?php echo $meal; ?>" 
                                               accept="image/*" style="display: none;" onchange="handleFileUpload(this, '<?php echo $meal; ?>')">
                                        <p style="font-size: 0.75rem; color: var(--text-quaternary); margin-top: var(--space-sm);">JPG, PNG, GIF accepted</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <div class="calories-summary">
                        <h4>📊 Daily Calories Summary</h4>
                        <div class="total-calories" id="total-calories"><?php echo $existing_record['total_calories'] ?? 0; ?></div>
                        <p style="color: var(--text-secondary); margin-top: var(--space-sm);">Total calories consumed today</p>
                    </div>
                </div>
                
                <div class="submit-section">
                    <button type="submit" class="btn-primary btn-large">
                        <span>💾 Save Today's Data</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Enhanced meal card functionality
        function toggleMealCard(mealType) {
            const card = document.querySelector(`[data-meal="${mealType}"]`);
            const checkbox = document.querySelector(`input[name="${mealType}_has_meal"]`);
            const details = document.getElementById(`${mealType}_details`);
            
            // Toggle the checkbox
            checkbox.checked = !checkbox.checked;
            
            // Update card state
            toggleMealDetails(mealType);
        }
        
        function toggleMealDetails(mealType) {
            const card = document.querySelector(`[data-meal="${mealType}"]`);
            const checkbox = document.querySelector(`input[name="${mealType}_has_meal"]`);
            const details = document.getElementById(`${mealType}_details`);
            const status = card.querySelector('.meal-status');
            
            if (checkbox.checked) {
                card.classList.add('expanded');
                details.classList.add('expanded');
                status.textContent = 'Setting up meal...';
            } else {
                card.classList.remove('expanded');
                details.classList.remove('expanded');
                status.textContent = 'Not recorded yet';
                // Clear form data
                document.querySelector(`input[name="${mealType}_calories"]`).value = '';
                document.querySelector(`textarea[name="${mealType}_description"]`).value = '';
            }
            
            updateTotalCalories();
            updateMealStatus(mealType);
        }
        
        function updateMealStatus(mealType) {
            const card = document.querySelector(`[data-meal="${mealType}"]`);
            const status = card.querySelector('.meal-status');
            const checkbox = document.querySelector(`input[name="${mealType}_has_meal"]`);
            const caloriesInput = document.querySelector(`input[name="${mealType}_calories"]`);
            
            if (!checkbox.checked) {
                status.textContent = 'Not recorded yet';
                return;
            }
            
            const calories = parseInt(caloriesInput.value) || 0;
            if (calories > 0) {
                status.textContent = `${calories} calories`;
            } else {
                status.textContent = 'Meal recorded';
            }
        }
        
        function updateTotalCalories() {
            const breakfastCal = parseInt(document.querySelector('input[name="breakfast_calories"]').value) || 0;
            const lunchCal = parseInt(document.querySelector('input[name="lunch_calories"]').value) || 0;
            const dinnerCal = parseInt(document.querySelector('input[name="dinner_calories"]').value) || 0;
            
            const total = breakfastCal + lunchCal + dinnerCal;
            document.getElementById('total-calories').textContent = total;
        }
        
        function handleFileUpload(input, mealType) {
            const uploadArea = input.closest('.photo-upload');
            if (input.files && input.files[0]) {
                uploadArea.classList.add('has-photo');
                const fileName = input.files[0].name;
                const uploadIcon = uploadArea.querySelector('.upload-icon');
                uploadIcon.textContent = '✅';
                
                // Update label text
                const label = uploadArea.querySelector('label');
                label.textContent = `Selected: ${fileName}`;
            }
        }
        
        // Smooth scroll reveal animation
        function revealOnScroll() {
            const reveals = document.querySelectorAll('.form-section');
            
            reveals.forEach((element, index) => {
                const elementTop = element.getBoundingClientRect().top;
                const elementVisible = 150;
                
                if (elementTop < window.innerHeight - elementVisible) {
                    setTimeout(() => {
                        element.style.opacity = '1';
                        element.style.transform = 'translateY(0)';
                    }, index * 100);
                }
            });
        }
        
        // Enhanced form interactions
        function addInputAnimations() {
            const inputs = document.querySelectorAll('input, textarea');
            
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.style.transform = 'scale(1.02)';
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.style.transform = 'scale(1)';
                });
            });
        }
        
        // Initialize everything
        document.addEventListener('DOMContentLoaded', function() {
            // Set initial opacity for animations
            document.querySelectorAll('.form-section').forEach(section => {
                section.style.opacity = '0';
                section.style.transform = 'translateY(20px)';
                section.style.transition = 'all 0.6s ease-out';
            });
            
            // Add event listeners for calorie inputs
            const calorieInputs = document.querySelectorAll('input[name$="_calories"]');
            calorieInputs.forEach(input => {
                input.addEventListener('input', function() {
                    updateTotalCalories();
                    updateMealStatus(this.name.replace('_calories', ''));
                });
            });
            
            // Initialize animations
            setTimeout(revealOnScroll, 100);
            addInputAnimations();
            
            // Update initial meal statuses
            ['breakfast', 'lunch', 'dinner'].forEach(meal => {
                updateMealStatus(meal);
            });
        });
        
        // Scroll reveal on scroll
        window.addEventListener('scroll', revealOnScroll);
    </script>
</body>
</html>