<?php
require_once 'includes/auth.php';
requireAdmin();

$pdo = getDBConnection();

// Simple Excel generation without external libraries
function generateExcelXML($data, $filename) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    header('Cache-Control: max-age=0');
    
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
    echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
    echo ' xmlns:o="urn:schemas-microsoft-com:office:office"' . "\n";
    echo ' xmlns:x="urn:schemas-microsoft-com:office:excel"' . "\n";
    echo ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
    echo ' xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";
    
    foreach ($data as $sheetName => $sheetData) {
        echo '<Worksheet ss:Name="' . htmlspecialchars($sheetName) . '">' . "\n";
        echo '<Table>' . "\n";
        
        // Headers
        if (!empty($sheetData)) {
            echo '<Row>' . "\n";
            foreach (array_keys($sheetData[0]) as $header) {
                echo '<Cell><Data ss:Type="String">' . htmlspecialchars($header) . '</Data></Cell>' . "\n";
            }
            echo '</Row>' . "\n";
            
            // Data rows
            foreach ($sheetData as $row) {
                echo '<Row>' . "\n";
                foreach ($row as $cell) {
                    $type = is_numeric($cell) ? 'Number' : 'String';
                    echo '<Cell><Data ss:Type="' . $type . '">' . htmlspecialchars($cell) . '</Data></Cell>' . "\n";
                }
                echo '</Row>' . "\n";
            }
        }
        
        echo '</Table>' . "\n";
        echo '</Worksheet>' . "\n";
    }
    
    echo '</Workbook>' . "\n";
}

// Get export type
$export_type = $_GET['type'] ?? 'all';
$user_id = $_GET['user_id'] ?? null;

$data = [];
$filename = 'health_tracker_export_' . date('Y-m-d');

switch ($export_type) {
    case 'user':
        if ($user_id) {
            // Get user info
            $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                $filename = 'health_data_' . $user['username'] . '_' . date('Y-m-d');
                
                // Health records
                $stmt = $pdo->prepare("
                    SELECT record_date as 'Date', steps as 'Steps', 
                           morning_weight as 'Morning Weight (kg)', evening_weight as 'Evening Weight (kg)',
                           total_calories as 'Total Calories', breakfast_calories as 'Breakfast Calories',
                           lunch_calories as 'Lunch Calories', dinner_calories as 'Dinner Calories',
                           admin_notes as 'Admin Notes'
                    FROM health_records 
                    WHERE user_id = ? 
                    ORDER BY record_date DESC
                ");
                $stmt->execute([$user_id]);
                $data['Health Records'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Meal data
                $stmt = $pdo->prepare("
                    SELECT record_date as 'Date', meal_type as 'Meal Type', 
                           meal_description as 'Description', calories as 'User Calories',
                           admin_calories as 'Admin Calories', admin_notes as 'Admin Notes',
                           (CASE WHEN photo_path LIKE '%no_photo_%' THEN 'No' ELSE 'Yes' END) as 'Has Photo'
                    FROM meal_photos 
                    WHERE user_id = ? 
                    ORDER BY record_date DESC, meal_type
                ");
                $stmt->execute([$user_id]);
                $data['Meal Data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }
        break;
        
    case 'summary':
        // User summary
        $stmt = $pdo->prepare("
            SELECT u.username as 'Username', u.email as 'Email',
                   COUNT(hr.id) as 'Total Records',
                   MAX(hr.record_date) as 'Last Record Date',
                   AVG(hr.steps) as 'Average Steps',
                   AVG((hr.morning_weight + hr.evening_weight) / 2) as 'Average Weight',
                   SUM(hr.total_calories) as 'Total Calories Consumed',
                   COUNT(mp.id) as 'Total Meals Logged'
            FROM users u
            LEFT JOIN health_records hr ON u.id = hr.user_id
            LEFT JOIN meal_photos mp ON u.id = mp.user_id
            WHERE u.is_admin = FALSE
            GROUP BY u.id
            ORDER BY u.username
        ");
        $stmt->execute();
        $data['User Summary'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // System statistics
        $stmt = $pdo->prepare("
            SELECT 
                'Total Users' as 'Metric',
                COUNT(DISTINCT u.id) as 'Value'
            FROM users u WHERE u.is_admin = FALSE
            UNION ALL
            SELECT 
                'Total Health Records' as 'Metric',
                COUNT(*) as 'Value'
            FROM health_records
            UNION ALL
            SELECT 
                'Total Meal Photos' as 'Metric',
                COUNT(*) as 'Value'
            FROM meal_photos WHERE photo_path NOT LIKE '%no_photo_%'
            UNION ALL
            SELECT 
                'Average Daily Steps' as 'Metric',
                ROUND(AVG(steps)) as 'Value'
            FROM health_records
            UNION ALL
            SELECT 
                'Total Calories Tracked' as 'Metric',
                SUM(total_calories) as 'Value'
            FROM health_records
        ");
        $stmt->execute();
        $data['System Statistics'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        break;
        
    default: // 'all'
        // All health records
        $stmt = $pdo->prepare("
            SELECT u.username as 'User', hr.record_date as 'Date', 
                   hr.steps as 'Steps', hr.morning_weight as 'Morning Weight (kg)', 
                   hr.evening_weight as 'Evening Weight (kg)', hr.total_calories as 'Total Calories',
                   hr.breakfast_calories as 'Breakfast Calories', hr.lunch_calories as 'Lunch Calories',
                   hr.dinner_calories as 'Dinner Calories', hr.admin_notes as 'Admin Notes'
            FROM health_records hr
            JOIN users u ON hr.user_id = u.id
            WHERE u.is_admin = FALSE
            ORDER BY hr.record_date DESC, u.username
        ");
        $stmt->execute();
        $data['All Health Records'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // All meal data
        $stmt = $pdo->prepare("
            SELECT u.username as 'User', mp.record_date as 'Date', 
                   mp.meal_type as 'Meal Type', mp.meal_description as 'Description',
                   mp.calories as 'User Calories', mp.admin_calories as 'Admin Calories',
                   mp.admin_notes as 'Admin Notes',
                   (CASE WHEN mp.photo_path LIKE '%no_photo_%' THEN 'No' ELSE 'Yes' END) as 'Has Photo'
            FROM meal_photos mp
            JOIN users u ON mp.user_id = u.id
            WHERE u.is_admin = FALSE
            ORDER BY mp.record_date DESC, u.username, mp.meal_type
        ");
        $stmt->execute();
        $data['All Meal Data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Email notifications log
        $stmt = $pdo->prepare("
            SELECT u.username as 'Recipient', en.email_type as 'Type', 
                   en.subject as 'Subject', en.sent_at as 'Sent At',
                   admin.username as 'Sent By'
            FROM email_notifications en
            LEFT JOIN users u ON en.user_id = u.id
            JOIN users admin ON en.sent_by = admin.id
            ORDER BY en.sent_at DESC
        ");
        $stmt->execute();
        $data['Email Notifications'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Admin activity log
        $stmt = $pdo->prepare("
            SELECT al.created_at as 'Date', admin.username as 'Admin', 
                   al.action as 'Action', user.username as 'Target User',
                   al.details as 'Details'
            FROM admin_logs al
            JOIN users admin ON al.admin_id = admin.id
            LEFT JOIN users user ON al.target_user_id = user.id
            ORDER BY al.created_at DESC
            LIMIT 1000
        ");
        $stmt->execute();
        $data['Admin Activity Log'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        break;
}

// Log export action
$stmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, action, details) VALUES (?, 'export_data', ?)");
$stmt->execute([getCurrentUserId(), "Exported data type: $export_type" . ($user_id ? " for user ID: $user_id" : "")]);

// Generate and download Excel file
generateExcelXML($data, $filename);
exit;
?>