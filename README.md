# Study Group Collaboration Platform

A comprehensive web-based platform for students to collaborate, share resources, manage tasks, and conduct virtual study sessions.

## 🚀 Features

- **User Authentication**: Secure registration and login system with session management
- **Study Groups**: Create and join study groups with customizable settings
- **Real-time Chat**: Group messaging system for instant communication
- **Task Management**: Assign, track, and complete tasks within groups
- **Resource Sharing**: Upload and share files, links, and notes
- **Meeting Scheduler**: Schedule and manage virtual study sessions
- **Admin Dashboard**: Comprehensive admin panel for user and group management
- **Responsive Design**: Modern, mobile-friendly interface with smooth animations

## 📋 Requirements

- **Web Server**: Apache (XAMPP, WAMP, or similar)
- **PHP**: Version 7.4 or higher
- **MySQL**: Version 5.7 or higher
- **Browser**: Modern browser (Chrome, Firefox, Safari, Edge)

## 🛠️ Installation

### 1. Setup XAMPP

1. Install XAMPP from https://www.apachefriends.org/
2. Start Apache and MySQL services

### 2. Database Configuration

1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Create a new database named `study_group_platform`
3. Execute the SQL schema located in `config/db_config.php` (lines 26-186)

### 3. Configure Database Connection

Edit `config/db_config.php` if needed:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'study_group_platform');
```

### 4. File Permissions

Create the uploads directory and set proper permissions:

```bash
mkdir -p uploads/resources
chmod 755 uploads
chmod 755 uploads/resources
```

### 5. Access the Application

- **Homepage**: http://localhost/study_group_platform/
- **Login**: http://localhost/study_group_platform/login.php
- **Register**: http://localhost/study_group_platform/register.php

### Default Admin Credentials
: http://localhost/study_group_platform/login.php
After running the SQL schema:
- **Email**: admin@studygroup.com
- **Password**: admin123

⚠️ **Important**: Change the admin password immediately after first login!

## 📂 Project Structure

```
study_group_platform/
├── admin/
│   └── dashboard.php          # Admin control panel
├── assets/
│   ├── css/
│   │   └── style.css          # Main stylesheet
│   ├── images/                # Image assets
│   └── js/
│       └── script.js          # JavaScript functionality
├── config/
│   └── db_config.php          # Database configuration
├── includes/
│   ├── footer.php             # Common footer
│   ├── functions.php          # Helper functions
│   └── header.php             # Common header
├── modules/
│   ├── groups/
│   │   ├── chat_module.php    # Group chat
│   │   ├── create_group.php   # Create new group
│   │   ├── groups.php         # Groups list
│   │   ├── meeting_module.php # Meeting scheduler
│   │   └── view_group.php     # Group details
│   └── tasks/
│       └── tasks.php          # Task management
├── resources/
│   └── resources.php          # Resource sharing
├── uploads/                   # Uploaded files
├── index.php                  # Dashboard/Landing page
├── login.php                  # Login page
├── logout.php                 # Logout handler
└── register.php               # Registration page
```

## 🎯 Usage Guide

### For Students

1. **Register/Login**: Create an account or sign in
2. **Join Groups**: Browse available groups and join ones that interest you
3. **Create Groups**: Start your own study group
4. **Chat**: Communicate with group members in real-time
5. **Tasks**: View and complete assigned tasks
6. **Resources**: Share and access study materials
7. **Meetings**: Schedule and join virtual study sessions

### For Admins

1. **Access Admin Panel**: Navigate to Admin Dashboard
2. **Manage Users**: View, activate, or deactivate user accounts
3. **Manage Groups**: Monitor and control study groups
4. **View Statistics**: Track platform usage and activity

## 🔒 Security Features

- Password hashing using PHP's `password_hash()`
- Prepared statements to prevent SQL injection
- Session-based authentication
- Input sanitization and validation
- CSRF protection
- File upload validation and restrictions

## 🎨 Customization

### Modify Color Scheme

Edit CSS variables in `assets/css/style.css`:

```css
:root {
    --primary: #2563eb;
    --success: #16a34a;
    --danger: #dc2626;
    /* ... more colors */
}
```

### Change Maximum File Upload Size

Edit `includes/functions.php` in the `uploadFile()` function:

```php
// Check file size (max 10MB)
if ($file['size'] > 10485760) {
```

## 🐛 Troubleshooting

### Can't Upload Files

- Check folder permissions: `chmod 755 uploads/`
- Verify PHP upload settings in `php.ini`:
  ```
  upload_max_filesize = 10M
  post_max_size = 10M
  ```

### Database Connection Error

- Verify MySQL is running in XAMPP
- Check database credentials in `config/db_config.php`
- Ensure database exists

### Session Issues

- Check that `session_start()` is called before any output
- Verify PHP session settings

## 📱 Browser Compatibility

- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+

## 🚀 Future Enhancements

- [ ] Real-time chat using WebSockets
- [ ] Email notifications
- [ ] Video conferencing integration
- [ ] Advanced analytics dashboard
- [ ] Mobile app (React Native)
- [ ] API for third-party integrations
- [ ] Calendar view for meetings and tasks
- [ ] File versioning system

## 📝 License

This project is open-source and available for educational purposes.

## 👥 Support

For issues and questions:
- Check the troubleshooting section
- Review the code comments
- Inspect browser console for JavaScript errors

## 🌟 Credits

Developed as a comprehensive study group collaboration platform using:
- PHP (Backend)
- MySQL (Database)
- HTML5/CSS3 (Frontend)
- Vanilla JavaScript (Interactivity)

---

**Version**: 1.0.0  
**Last Updated**: December 2025  
**Status**: Production Ready ✓
