# 🏥 Enhanced Health Tracker System

## 📋 Overview

A comprehensive health tracking web application built with PHP, MySQL, HTML, CSS, and JavaScript. This enhanced version includes advanced admin features, calorie tracking, photo management, and export capabilities.

## ✨ Features

### 🔐 User Features
- **User Registration & Login**: Secure authentication system
- **Daily Health Metrics**: Track steps, morning/evening weight
- **Meal Photo Upload**: Upload photos for breakfast, lunch, dinner (FIXED: No more overwrites!)
- **Calorie Tracking**: Manual calorie input with admin adjustments
- **Enhanced Dashboard**: Interactive charts showing steps, weight, and calorie trends
- **Progress Visualization**: Goal tracking with progress bars
- **Meal Management**: Optional photo uploads with detailed descriptions

### 👑 Admin Features
- **Photo Gallery**: View all user meal photos with zoom functionality
- **Calorie Management**: Add/edit calorie values for user meals
- **Data Editing**: Modify user health records (steps, weight, calories)
- **Excel Export**: Download comprehensive reports in Excel format
- **Email Notifications**: Send reminders and summaries to users
- **Activity Logging**: Track all admin actions
- **User Analytics**: Detailed charts and statistics
- **Advanced Filtering**: Filter by user, date, and data type

### 📊 Enhanced Analytics
- **Dual-axis Charts**: Steps and calories on same graph
- **Calorie Breakdown**: Stacked charts showing meal distribution
- **Weight Trends**: 7-day trend indicators
- **Progress Tracking**: Goal completion percentages

## 🗂️ Project Structure

```
health-tracker/
├── config/
│   └── database.php           # Database configuration
├── includes/
│   └── auth.php              # Authentication functions
├── css/
│   └── style.css             # Main stylesheet
├── uploads/                  # User meal photos
├── js/                       # JavaScript files
├── index.php                 # Landing page
├── login.php                 # User login
├── register.php              # User registration
├── dashboard_enhanced_v2.php # Enhanced user dashboard
├── input_data_fixed.php      # Fixed meal input (no overwrites)
├── admin_enhanced.php        # Advanced admin panel
├── export_excel.php          # Excel export functionality
├── database_schema_enhanced.sql # Complete database setup
└── README_ENHANCED.md        # This file
```

## 🚀 Installation & Setup

### 1. Prerequisites
- XAMPP (Apache + MySQL + PHP)
- Web browser
- Text editor (optional)

### 2. Database Setup
1. Start XAMPP and run Apache + MySQL
2. Open phpMyAdmin (http://localhost/phpmyadmin)
3. Import the enhanced database schema:
   ```sql
   -- Run this file: database_schema_enhanced.sql
   ```

### 3. File Setup
1. Copy all files to `/xampp/htdocs/health-tracker/`
2. Ensure the `uploads/` folder has write permissions:
   ```bash
   chmod 755 uploads/
   ```

### 4. Configuration
1. Update database connection in `config/database.php` if needed
2. Configure email settings in `admin_enhanced.php` for notifications

### 5. Default Login Credentials
- **Admin**: username: `admin`, password: `admin123`
- **Test Users**: username: `john_doe` or `jane_smith`, password: `admin123`

## 🔧 Key Improvements & Fixes

### ✅ Fixed Issues
1. **Meal Upload Problem**: Each meal type (breakfast, lunch, dinner) is now stored separately - no more overwrites!
2. **Database Constraints**: Proper handling of NULL photo paths
3. **Admin Calorie Input**: Admins can now set/edit calorie values for any meal
4. **Photo Management**: Enhanced photo viewing with zoom functionality

### 🆕 New Features
1. **Excel Export**: Three export types:
   - All data (comprehensive report)
   - User-specific data
   - Summary statistics
2. **Email System**: Send notifications to users
3. **Enhanced Charts**: 
   - Dual-axis charts (steps + calories)
   - Calorie breakdown by meal
   - Weight trend indicators
4. **Admin Activity Logging**: Track all admin actions
5. **Advanced Photo Gallery**: Click to enlarge, proper organization by date

## 📈 Usage Guide

### For Users:
1. **Login**: Access your account at `http://localhost/health-tracker/`
2. **Input Data**: Use `input_data_fixed.php` to add daily metrics
3. **View Progress**: Check `dashboard_enhanced_v2.php` for analytics
4. **Meal Tracking**: 
   - Check "I had [meal] today" for each meal
   - Optionally upload photos
   - Add meal descriptions and calorie estimates

### For Admins:
1. **Access Admin Panel**: `http://localhost/health-tracker/admin_enhanced.php`
2. **View User Data**: Click on any user to see their complete data
3. **Manage Photos**: Use the "Photos & Calories" tab to:
   - View all meal photos
   - Set admin calorie values
   - Add notes
4. **Edit Records**: Use "Edit Records" tab to modify user data
5. **Export Data**: Click "Export Data" for Excel downloads
6. **Send Emails**: Use quick email feature in sidebar

## 🔧 Technical Details

### Database Schema
- **users**: User accounts and authentication
- **health_records**: Daily health metrics with calorie tracking
- **meal_photos**: Meal photos with admin override capabilities
- **email_notifications**: Email log for tracking communications
- **admin_logs**: Activity logging for admin actions

### Security Features
- Password hashing with PHP's `password_hash()`
- SQL injection prevention with prepared statements
- File upload validation and sanitization
- Admin-only access controls
- Session management

### Chart.js Integration
- Responsive charts with dual Y-axis support
- Interactive tooltips and hover effects
- Stacked bar charts for calorie breakdown
- Real-time data updates

## 🚨 Known Issues & Limitations

1. **Email Functionality**: Requires server mail configuration for production
2. **File Storage**: Photos stored locally (consider cloud storage for production)
3. **Timezone**: Currently uses server timezone
4. **Mobile Responsive**: Basic mobile support (could be enhanced)

## 🔮 Future Enhancements

- **Mobile App**: React Native or Flutter app
- **Cloud Storage**: AWS S3 or Google Cloud for photos
- **Advanced Analytics**: ML-based insights and recommendations
- **Social Features**: Share progress with friends
- **API Integration**: Fitness tracker sync (Fitbit, Apple Health)
- **Nutrition Database**: Automatic calorie lookup
- **Goal Setting**: Custom user goals and achievements

## 🐛 Troubleshooting

### Common Issues:
1. **"Column 'photo_path' cannot be null"**
   - Solution: Use the enhanced database schema and fixed input file

2. **Charts not displaying**
   - Check browser console for JavaScript errors
   - Ensure Chart.js is loading from CDN

3. **Photo uploads failing**
   - Check `uploads/` folder permissions
   - Verify file size limits in php.ini

4. **Admin panel access denied**
   - Ensure user has `is_admin = TRUE` in database

### Support:
For issues or questions, check the code comments or modify the database directly through phpMyAdmin.

## 📄 License

This project is for educational and personal use. Modify and distribute as needed.

---

**Developed with ❤️ for comprehensive health tracking**

*Last Updated: 2024*