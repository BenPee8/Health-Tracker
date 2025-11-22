<?php
require_once 'includes/auth.php';
requireLogin();

$pdo = getDBConnection();
$user_id = getCurrentUserId();

// Get user's health data for the last 30 days
$stmt = $pdo->prepare("
    SELECT record_date, steps, morning_weight, evening_weight, 
           total_calories, breakfast_calories, lunch_calories, dinner_calories
    FROM health_records 
    WHERE user_id = ? 
    ORDER BY record_date DESC 
    LIMIT 30
");
$stmt->execute([$user_id]);
$health_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get today's data
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT * FROM health_records WHERE user_id = ? AND record_date = ?");
$stmt->execute([$user_id, $today]);
$today_data = $stmt->fetch(PDO::FETCH_ASSOC);

// Get today's meal photos and details
$stmt = $pdo->prepare("
    SELECT meal_type, photo_path, meal_description, calories, admin_calories, has_meal 
    FROM meal_photos 
    WHERE user_id = ? AND record_date = ?
");
$stmt->execute([$user_id, $today]);
$today_photos = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $today_photos[$row['meal_type']] = $row;
}

// Prepare chart data
$chart_dates = [];
$chart_steps = [];
$chart_morning_weights = [];
$chart_evening_weights = [];
$chart_calories = [];

foreach (array_reverse($health_data) as $record) {
    $chart_dates[] = date('M j', strtotime($record['record_date']));
    $chart_steps[] = (int)$record['steps'];
    $chart_morning_weights[] = $record['morning_weight'] ? (float)$record['morning_weight'] : null;
    $chart_evening_weights[] = $record['evening_weight'] ? (float)$record['evening_weight'] : null;
    $chart_calories[] = (int)$record['total_calories'];
}

// Calculate statistics
$total_days = count($health_data);
$avg_steps = $total_days > 0 ? round(array_sum($chart_steps) / $total_days) : 0;
$avg_calories = $total_days > 0 ? round(array_sum($chart_calories) / $total_days) : 0;

$weights = array_filter(array_merge($chart_morning_weights, $chart_evening_weights));
$avg_weight = count($weights) > 0 ? round(array_sum($weights) / count($weights), 1) : 0;

// Weight trend (last 7 days vs previous 7 days)
$recent_weights = array_slice($weights, -14, 7);
$previous_weights = array_slice($weights, -21, 7);
$weight_trend = '';
if (count($recent_weights) > 0 && count($previous_weights) > 0) {
    $recent_avg = array_sum($recent_weights) / count($recent_weights);
    $previous_avg = array_sum($previous_weights) / count($previous_weights);
    $diff = $recent_avg - $previous_avg;
    $weight_trend = $diff > 0 ? '+' . round($diff, 1) . ' kg' : round($diff, 1) . ' kg';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - HealthTracker</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Navigation -->
    <nav>
        <div class="container">
            <h1><a href="dashboard.php" style="text-decoration: none; color: inherit;">HealthTracker</a></h1>
            <div class="nav-links">
                <span class="welcome-text">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="input_data.php">Input Data</a>
                <?php if (isAdmin()): ?>
                    <a href="admin.php">Admin Panel</a>
                <?php endif; ?>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="content">
        <div class="container">
            <!-- Dashboard Header -->
            <div class="dashboard-header animate-fade-in-up">
                <h1>Your Health Journey</h1>
                <p class="dashboard-subtitle">Track your progress with precision and style</p>
                <div class="date-indicator"><?php echo date('l, F j, Y'); ?></div>
            </div>
            
            <!-- Today's Summary -->
            <section class="today-summary scroll-reveal">
                <h2 class="section-title">Today's Progress</h2>
                <div class="hero-stats animate-stagger-1">
                    <div class="hero-stat-card animate-scale-in">
                        <div class="stat-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
                            </svg>
                        </div>
                        <div class="stat-info">
                            <h4>Steps</h4>
                            <div class="stat-value"><?php echo $today_data ? number_format($today_data['steps']) : '0'; ?></div>
                            <div class="stat-progress">
                                <?php 
                                $step_goal = 10000;
                                $steps_today = $today_data ? $today_data['steps'] : 0;
                                $step_percentage = min(100, ($steps_today / $step_goal) * 100);
                                ?>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $step_percentage; ?>%;"></div>
                                </div>
                                <small><?php echo round($step_percentage); ?>% of <?php echo number_format($step_goal); ?> goal</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="hero-stat-card animate-scale-in animate-stagger-2">
                        <div class="stat-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 2L2 7l10 5 10-5-10-5z"/>
                                <path d="M2 17l10 5 10-5M2 12l10 5 10-5"/>
                            </svg>
                        </div>
                        <div class="stat-info">
                            <h4>Morning Weight</h4>
                            <div class="stat-value">
                                <?php echo $today_data && $today_data['morning_weight'] ? $today_data['morning_weight'] . ' kg' : 'Not recorded'; ?>
                                <?php if ($weight_trend): ?>
                                    <span class="trend-indicator <?php echo strpos($weight_trend, '+') === 0 ? 'trend-up' : 'trend-down'; ?>">
                                        <?php echo $weight_trend; ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="hero-stat-card animate-scale-in animate-stagger-3">
                        <div class="stat-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="1"/>
                                <path d="M20.2 20.2c2.04-2.03.02-7.36-4.5-11.9-4.54-4.52-9.87-6.54-11.9-4.5-2.04 2.03-.02 7.36 4.5 11.9 4.54 4.52 9.87 6.54 11.9 4.5z"/>
                            </svg>
                        </div>
                        <div class="stat-info">
                            <h4>Evening Weight</h4>
                            <div class="stat-value"><?php echo $today_data && $today_data['evening_weight'] ? $today_data['evening_weight'] . ' kg' : 'Not recorded'; ?></div>
                        </div>
                    </div>
                    
                    <div class="hero-stat-card animate-scale-in animate-stagger-4">
                        <div class="stat-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M18.36 6.64A9 9 0 1 1 5.64 19.36"/>
                                <path d="M15.53 8.47A6 6 0 1 1 8.47 15.53"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </div>
                        <div class="stat-info">
                            <h4>Total Calories</h4>
                            <div class="stat-value"><?php echo $today_data ? number_format($today_data['total_calories']) : '0'; ?></div>
                            <?php if ($today_data): ?>
                                <div class="calorie-breakdown">
                                    <span>B: <?php echo $today_data['breakfast_calories']; ?></span>
                                    <span>L: <?php echo $today_data['lunch_calories']; ?></span>
                                    <span>D: <?php echo $today_data['dinner_calories']; ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Today's Meals -->
            <section class="today-meals scroll-reveal">
                <h2 class="section-title">Today's Meals</h2>
                <div class="meals-grid">
                    <?php foreach (['breakfast', 'lunch', 'dinner'] as $meal): ?>
                        <div class="meal-card animate-scale-in">
                            <div class="meal-header">
                                <div class="meal-icon">
                                    <?php if ($meal === 'breakfast'): ?>
                                        🌅
                                    <?php elseif ($meal === 'lunch'): ?>
                                        ☀️
                                    <?php else: ?>
                                        🌙
                                    <?php endif; ?>
                                </div>
                                <h4><?php echo ucfirst($meal); ?></h4>
                            </div>
                            
                            <?php if (isset($today_photos[$meal]) && $today_photos[$meal]['has_meal']): ?>
                                <div class="meal-photo">
                                    <?php if ($today_photos[$meal]['photo_path'] && !strpos($today_photos[$meal]['photo_path'], 'no_photo_')): ?>
                                        <img src="<?php echo htmlspecialchars($today_photos[$meal]['photo_path']); ?>" 
                                             alt="<?php echo ucfirst($meal); ?>">
                                    <?php else: ?>
                                        <div class="no-photo">
                                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                                <circle cx="9" cy="9" r="2"/>
                                                <path d="M21 15l-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                                            </svg>
                                            <span>No Photo</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="meal-info">
                                    <?php if ($today_photos[$meal]['meal_description']): ?>
                                        <p class="meal-description"><?php echo htmlspecialchars($today_photos[$meal]['meal_description']); ?></p>
                                    <?php endif; ?>
                                    
                                    <div class="calorie-badge">
                                        <?php echo $today_photos[$meal]['admin_calories'] ?: $today_photos[$meal]['calories'] ?: 0; ?> cal
                                    </div>
                                    
                                    <?php if ($today_photos[$meal]['admin_calories'] && $today_photos[$meal]['calories'] != $today_photos[$meal]['admin_calories']): ?>
                                        <small class="admin-adjusted">Admin adjusted from <?php echo $today_photos[$meal]['calories']; ?></small>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="no-meal">
                                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                        <circle cx="12" cy="12" r="10"/>
                                        <path d="M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/>
                                    </svg>
                                    <span>No meal recorded</span>
                                    <a href="input_data.php" class="btn-small btn-secondary">Add Meal</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Statistics Overview -->
            <section class="stats-overview scroll-reveal">
                <h2 class="section-title">30-Day Overview</h2>
                <div class="stats-grid">
                    <div class="stat-card animate-scale-in animate-stagger-1">
                        <div class="stat-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                                <line x1="16" y1="2" x2="16" y2="6"/>
                                <line x1="8" y1="2" x2="8" y2="6"/>
                                <line x1="3" y1="10" x2="21" y2="10"/>
                            </svg>
                        </div>
                        <h4>Total Records</h4>
                        <div class="stat-value"><?php echo $total_days; ?></div>
                        <div class="stat-unit">days tracked</div>
                    </div>
                    
                    <div class="stat-card animate-scale-in animate-stagger-2">
                        <div class="stat-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
                            </svg>
                        </div>
                        <h4>Average Steps</h4>
                        <div class="stat-value"><?php echo number_format($avg_steps); ?></div>
                        <div class="stat-unit">steps/day</div>
                    </div>
                    
                    <div class="stat-card animate-scale-in animate-stagger-3">
                        <div class="stat-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 2L2 7l10 5 10-5-10-5z"/>
                                <path d="M2 17l10 5 10-5M2 12l10 5 10-5"/>
                            </svg>
                        </div>
                        <h4>Average Weight</h4>
                        <div class="stat-value"><?php echo $avg_weight ? $avg_weight : 'No data'; ?></div>
                        <div class="stat-unit"><?php echo $avg_weight ? 'kg' : ''; ?></div>
                    </div>
                    
                    <div class="stat-card animate-scale-in animate-stagger-4">
                        <div class="stat-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="3"/>
                                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1 1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                            </svg>
                        </div>
                        <h4>Average Calories</h4>
                        <div class="stat-value"><?php echo number_format($avg_calories); ?></div>
                        <div class="stat-unit">cal/day</div>
                    </div>
                </div>
            </section>

            <!-- Analytics Charts -->
            <?php if ($total_days > 0): ?>
                <section class="analytics-section scroll-reveal">
                    <h2 class="section-title">Analytics Dashboard</h2>
                    
                    <div class="charts-grid">
                        <div class="chart-card animate-scale-in animate-stagger-1">
                            <div class="chart-header">
                                <div class="chart-icon">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M3 3v18h18"/>
                                        <path d="M18.7 8l-5.1 5.2-2.8-2.7L7 14.3"/>
                                    </svg>
                                </div>
                                <h3>Daily Steps & Calories</h3>
                                <div class="chart-indicator">Trending data</div>
                            </div>
                            <div class="chart-container">
                                <canvas id="stepsCaloriesChart"></canvas>
                            </div>
                        </div>
                        
                        <div class="chart-card animate-scale-in animate-stagger-2">
                            <div class="chart-header">
                                <div class="chart-icon">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                                        <polyline points="7.5,8 12,5 16.5,8"/>
                                        <polyline points="7.5,16 12,19 16.5,16"/>
                                    </svg>
                                </div>
                                <h3>Weight Progress</h3>
                                <div class="chart-indicator">Body composition</div>
                            </div>
                            <div class="chart-container">
                                <canvas id="weightChart"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <div class="chart-card full-width animate-scale-in animate-stagger-3">
                        <div class="chart-header">
                            <div class="chart-icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="3"/>
                                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1 1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                                </svg>
                            </div>
                            <h3>Nutrition Breakdown</h3>
                            <div class="chart-indicator">Meal distribution</div>
                        </div>
                        <div class="chart-container">
                            <canvas id="calorieBreakdownChart"></canvas>
                        </div>
                    </div>
                </section>
            <?php else: ?>
                <section class="no-data-section scroll-reveal">
                    <div class="no-data-card animate-scale-in">
                        <div class="no-data-icon">
                            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M3 3v18h18"/>
                                <path d="M18.7 8l-5.1 5.2-2.8-2.7L7 14.3"/>
                            </svg>
                        </div>
                        <h3>Start Your Health Journey</h3>
                        <p>Begin tracking your daily wellness metrics to see beautiful analytics and insights</p>
                        <a href="input_data.php" class="btn-primary btn-large">
                            <span>Start Tracking</span>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M5 12h14M12 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </div>

    <style>
        /* Dashboard-specific styles */
        .dashboard-header {
            text-align: center;
            margin-bottom: var(--space-3xl);
            padding: var(--space-2xl) 0;
        }

        .dashboard-header h1 {
            font-size: clamp(2.5rem, 6vw, 4rem);
            font-weight: 700;
            margin-bottom: var(--space-md);
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple), var(--accent-pink));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .dashboard-subtitle {
            font-size: 1.25rem;
            color: var(--text-secondary);
            margin-bottom: var(--space-lg);
        }

        .date-indicator {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-lg);
            padding: var(--space-sm) var(--space-lg);
            font-size: 0.875rem;
            color: var(--text-tertiary);
            display: inline-block;
        }

        .welcome-text {
            color: var(--text-secondary);
            font-size: 0.875rem;
            margin-right: var(--space-md);
        }

        .section-title {
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: var(--space-2xl);
            color: var(--text-primary);
            text-align: center;
        }

        /* Hero Stats */
        .hero-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: var(--space-lg);
            margin-bottom: var(--space-3xl);
        }

        .hero-stat-card {
            background: var(--glass-bg);
            backdrop-filter: blur(30px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-xl);
            padding: var(--space-xl);
            display: flex;
            align-items: center;
            gap: var(--space-lg);
            transition: all var(--transition-medium);
            position: relative;
            overflow: hidden;
        }

        .hero-stat-card:hover {
            transform: translateY(-4px);
            border-color: var(--accent-blue);
            box-shadow: 0 20px 40px rgba(0, 122, 255, 0.2);
        }

        .stat-icon {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            flex-shrink: 0;
        }

        .stat-info h4 {
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-secondary);
            margin-bottom: var(--space-xs);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: var(--space-xs);
            display: flex;
            align-items: center;
            gap: var(--space-sm);
        }

        .progress-bar {
            background: rgba(255, 255, 255, 0.1);
            border-radius: var(--radius-sm);
            height: 6px;
            margin: var(--space-sm) 0 var(--space-xs);
            overflow: hidden;
        }

        .progress-fill {
            background: linear-gradient(90deg, var(--accent-green), var(--accent-blue));
            height: 100%;
            border-radius: var(--radius-sm);
            transition: width 1s ease-out;
        }

        .calorie-breakdown {
            display: flex;
            gap: var(--space-md);
            font-size: 0.75rem;
            color: var(--text-tertiary);
            margin-top: var(--space-xs);
        }

        /* Meals Grid */
        .meals-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: var(--space-lg);
            margin-bottom: var(--space-3xl);
        }

        .meal-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-xl);
            padding: var(--space-xl);
            transition: all var(--transition-medium);
            position: relative;
            overflow: hidden;
        }

        .meal-card:hover {
            transform: translateY(-4px);
            border-color: var(--accent-blue);
            box-shadow: 0 20px 40px rgba(0, 122, 255, 0.15);
        }

        .meal-header {
            display: flex;
            align-items: center;
            gap: var(--space-md);
            margin-bottom: var(--space-lg);
        }

        .meal-icon {
            font-size: 2rem;
        }

        .meal-header h4 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .meal-photo {
            border-radius: var(--radius-lg);
            overflow: hidden;
            margin-bottom: var(--space-lg);
            height: 200px;
        }

        .meal-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .no-photo {
            background: var(--bg-tertiary);
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: var(--space-sm);
            color: var(--text-quaternary);
        }

        .meal-description {
            font-size: 0.875rem;
            color: var(--text-secondary);
            margin-bottom: var(--space-md);
            line-height: 1.5;
        }

        .calorie-badge {
            background: linear-gradient(135deg, var(--accent-orange), var(--accent-red));
            color: white;
            padding: var(--space-sm) var(--space-lg);
            border-radius: var(--radius-lg);
            font-size: 0.875rem;
            font-weight: 600;
            display: inline-block;
            margin-bottom: var(--space-sm);
        }

        .admin-adjusted {
            color: var(--text-quaternary);
            font-size: 0.75rem;
        }

        .no-meal {
            text-align: center;
            color: var(--text-tertiary);
            padding: var(--space-2xl);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: var(--space-md);
        }

        /* Charts Section */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: var(--space-xl);
            margin-bottom: var(--space-xl);
        }

        .chart-card {
            background: var(--glass-bg);
            backdrop-filter: blur(30px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-xl);
            padding: var(--space-xl);
            transition: all var(--transition-medium);
            position: relative;
            overflow: hidden;
        }

        .chart-card.full-width {
            grid-column: 1 / -1;
        }

        .chart-card:hover {
            transform: translateY(-2px);
            border-color: var(--accent-blue);
            box-shadow: 0 20px 40px rgba(0, 122, 255, 0.15);
        }

        .chart-header {
            display: flex;
            align-items: center;
            gap: var(--space-md);
            margin-bottom: var(--space-lg);
        }

        .chart-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .chart-header h3 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
            flex: 1;
        }

        .chart-indicator {
            background: rgba(0, 122, 255, 0.1);
            color: var(--accent-blue);
            padding: var(--space-xs) var(--space-sm);
            border-radius: var(--radius-sm);
            font-size: 0.75rem;
            font-weight: 500;
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        .chart-card.full-width .chart-container {
            height: 400px;
        }

        /* No Data Section */
        .no-data-section {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 400px;
        }

        .no-data-card {
            background: var(--glass-bg);
            backdrop-filter: blur(30px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-xl);
            padding: var(--space-3xl);
            text-align: center;
            max-width: 500px;
        }

        .no-data-icon {
            margin-bottom: var(--space-xl);
            color: var(--text-quaternary);
        }

        .no-data-card h3 {
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: var(--space-lg);
            color: var(--text-primary);
        }

        .no-data-card p {
            color: var(--text-secondary);
            margin-bottom: var(--space-2xl);
            line-height: 1.6;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-stats {
                grid-template-columns: 1fr;
            }
            
            .hero-stat-card {
                flex-direction: column;
                text-align: center;
            }
            
            .meals-grid {
                grid-template-columns: 1fr;
            }
            
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <script>
        // Scroll reveal animation
        function revealOnScroll() {
            const reveals = document.querySelectorAll('.scroll-reveal');
            
            reveals.forEach(element => {
                const elementTop = element.getBoundingClientRect().top;
                const elementVisible = 150;
                
                if (elementTop < window.innerHeight - elementVisible) {
                    element.classList.add('revealed');
                }
            });
        }

        window.addEventListener('scroll', revealOnScroll);
        revealOnScroll();

        <?php if ($total_days > 0): ?>
        // Chart data
        const dates = <?php echo json_encode($chart_dates); ?>;
        const steps = <?php echo json_encode($chart_steps); ?>;
        const calories = <?php echo json_encode($chart_calories); ?>;
        const morningWeights = <?php echo json_encode($chart_morning_weights); ?>;
        const eveningWeights = <?php echo json_encode($chart_evening_weights); ?>;
        
        // Calorie breakdown data
        const healthData = <?php echo json_encode($health_data); ?>;
        const breakfastCals = healthData.map(r => parseInt(r.breakfast_calories) || 0);
        const lunchCals = healthData.map(r => parseInt(r.lunch_calories) || 0);
        const dinnerCals = healthData.map(r => parseInt(r.dinner_calories) || 0);

        // Modern chart styling
        Chart.defaults.color = 'rgba(255, 255, 255, 0.8)';
        Chart.defaults.backgroundColor = 'rgba(0, 122, 255, 0.1)';
        Chart.defaults.borderColor = 'rgba(255, 255, 255, 0.1)';
        Chart.defaults.font.family = 'Inter, -apple-system, BlinkMacSystemFont, sans-serif';

        // Steps & Calories Chart
        const stepsCaloriesCtx = document.getElementById('stepsCaloriesChart').getContext('2d');
        new Chart(stepsCaloriesCtx, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [{
                    label: 'Daily Steps',
                    data: steps,
                    borderColor: '#32D74B',
                    backgroundColor: 'rgba(50, 215, 75, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#32D74B',
                    pointBorderColor: '#32D74B',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    yAxisID: 'y'
                }, {
                    label: 'Daily Calories',
                    data: calories,
                    borderColor: '#FF9500',
                    backgroundColor: 'rgba(255, 149, 0, 0.1)',
                    borderWidth: 3,
                    fill: false,
                    tension: 0.4,
                    pointBackgroundColor: '#FF9500',
                    pointBorderColor: '#FF9500',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            color: 'rgba(255, 255, 255, 0.8)'
                        }
                    }
                },
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    x: {
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        },
                        ticks: {
                            color: 'rgba(255, 255, 255, 0.6)'
                        }
                    },
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        },
                        ticks: {
                            color: 'rgba(255, 255, 255, 0.6)'
                        },
                        title: {
                            display: true,
                            text: 'Steps',
                            color: 'rgba(255, 255, 255, 0.8)'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        beginAtZero: true,
                        grid: {
                            drawOnChartArea: false,
                        },
                        ticks: {
                            color: 'rgba(255, 255, 255, 0.6)'
                        },
                        title: {
                            display: true,
                            text: 'Calories',
                            color: 'rgba(255, 255, 255, 0.8)'
                        }
                    }
                }
            }
        });

        // Weight Chart
        const weightCtx = document.getElementById('weightChart').getContext('2d');
        new Chart(weightCtx, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [{
                    label: 'Morning Weight (kg)',
                    data: morningWeights,
                    borderColor: '#007AFF',
                    backgroundColor: 'rgba(0, 122, 255, 0.1)',
                    borderWidth: 3,
                    fill: false,
                    tension: 0.4,
                    pointBackgroundColor: '#007AFF',
                    pointBorderColor: '#007AFF',
                    pointBorderWidth: 2,
                    pointRadius: 4
                }, {
                    label: 'Evening Weight (kg)',
                    data: eveningWeights,
                    borderColor: '#5856D6',
                    backgroundColor: 'rgba(88, 86, 214, 0.1)',
                    borderWidth: 3,
                    fill: false,
                    tension: 0.4,
                    pointBackgroundColor: '#5856D6',
                    pointBorderColor: '#5856D6',
                    pointBorderWidth: 2,
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            color: 'rgba(255, 255, 255, 0.8)'
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        },
                        ticks: {
                            color: 'rgba(255, 255, 255, 0.6)'
                        }
                    },
                    y: {
                        beginAtZero: false,
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        },
                        ticks: {
                            color: 'rgba(255, 255, 255, 0.6)'
                        },
                        title: {
                            display: true,
                            text: 'Weight (kg)',
                            color: 'rgba(255, 255, 255, 0.8)'
                        }
                    }
                }
            }
        });

        // Calorie Breakdown Chart
        const calorieBreakdownCtx = document.getElementById('calorieBreakdownChart').getContext('2d');
        new Chart(calorieBreakdownCtx, {
            type: 'bar',
            data: {
                labels: dates,
                datasets: [{
                    label: 'Breakfast',
                    data: breakfastCals,
                    backgroundColor: 'rgba(255, 45, 146, 0.8)',
                    borderColor: '#FF2D92',
                    borderWidth: 1,
                    borderRadius: 4
                }, {
                    label: 'Lunch',
                    data: lunchCals,
                    backgroundColor: 'rgba(50, 215, 75, 0.8)',
                    borderColor: '#32D74B',
                    borderWidth: 1,
                    borderRadius: 4
                }, {
                    label: 'Dinner',
                    data: dinnerCals,
                    backgroundColor: 'rgba(0, 122, 255, 0.8)',
                    borderColor: '#007AFF',
                    borderWidth: 1,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            color: 'rgba(255, 255, 255, 0.8)'
                        }
                    }
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        },
                        ticks: {
                            color: 'rgba(255, 255, 255, 0.6)'
                        }
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        },
                        ticks: {
                            color: 'rgba(255, 255, 255, 0.6)'
                        },
                        title: {
                            display: true,
                            text: 'Calories',
                            color: 'rgba(255, 255, 255, 0.8)'
                        }
                    }
                }
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>