<?php
/**
 * Database Setup Script
 * Run this file once to create the database and all tables
 * Access: http://localhost/study_group_platform/setup.php
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'study_group_platform');

// Connect to MySQL server (without database)
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Database Setup - Study Group Platform</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: linear-gradient(135deg, #e8eaf6 0%, #f3e5f5 50%, #ede7f6 100%);
            min-height: 100vh;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 {
            color: #333;
            margin-bottom: 10px;
        }
        .subtitle {
            color: #666;
            margin-bottom: 30px;
        }
        .step {
            padding: 15px;
            margin: 10px 0;
            border-radius: 8px;
            border-left: 4px solid #667eea;
            background: #f8f9fa;
        }
        .success {
            border-left-color: #28a745;
            background: #d4edda;
            color: #155724;
        }
        .error {
            border-left-color: #dc3545;
            background: #f8d7da;
            color: #721c24;
        }
        .info {
            border-left-color: #17a2b8;
            background: #d1ecf1;
            color: #0c5460;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: linear-gradient(135deg, #c4b5fd 0%, #d8b4fe 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            margin-top: 20px;
            font-weight: 600;
        }
        .btn:hover {
            opacity: 0.9;
        }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🚀 Study Group Platform Setup</h1>
        <p class='subtitle'>Setting up your database...</p>
";

// Create database
echo "<div class='step'><strong>Step 1:</strong> Creating database '<code>" . DB_NAME . "</code>'...</div>";

$sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if ($conn->query($sql) === TRUE) {
    echo "<div class='step success'>✓ Database created successfully!</div>";
} else {
    echo "<div class='step error'>✗ Error creating database: " . $conn->error . "</div>";
    exit();
}

// Select database
$conn->select_db(DB_NAME);

echo "<div class='step'><strong>Step 2:</strong> Creating tables...</div>";

// Create Users Table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'admin') DEFAULT 'student',
    profile_picture VARCHAR(255) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "<div class='step success'>✓ Users table created</div>";
} else {
    echo "<div class='step error'>✗ Error: " . $conn->error . "</div>";
}

// Create Study Groups Table
$sql = "CREATE TABLE IF NOT EXISTS study_groups (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    subject VARCHAR(100),
    creator_id INT NOT NULL,
    max_members INT DEFAULT 10,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (creator_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_creator (creator_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "<div class='step success'>✓ Study groups table created</div>";
} else {
    echo "<div class='step error'>✗ Error: " . $conn->error . "</div>";
}

// Create Group Members Table
$sql = "CREATE TABLE IF NOT EXISTS group_members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    group_id INT NOT NULL,
    user_id INT NOT NULL,
    role ENUM('admin', 'member') DEFAULT 'member',
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id) REFERENCES study_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_membership (group_id, user_id),
    INDEX idx_group (group_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "<div class='step success'>✓ Group members table created</div>";
} else {
    echo "<div class='step error'>✗ Error: " . $conn->error . "</div>";
}

// Create Tasks Table
$sql = "CREATE TABLE IF NOT EXISTS tasks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    group_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    assigned_to INT DEFAULT NULL,
    assigned_by INT NOT NULL,
    status ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    due_date DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id) REFERENCES study_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_group (group_id),
    INDEX idx_assigned (assigned_to),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "<div class='step success'>✓ Tasks table created</div>";
} else {
    echo "<div class='step error'>✗ Error: " . $conn->error . "</div>";
}

// Create Resources Table
$sql = "CREATE TABLE IF NOT EXISTS resources (
    id INT PRIMARY KEY AUTO_INCREMENT,
    group_id INT NOT NULL,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    file_name VARCHAR(255),
    file_path VARCHAR(500),
    file_type VARCHAR(50),
    file_size INT,
    resource_type ENUM('file', 'link', 'note') DEFAULT 'file',
    url TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id) REFERENCES study_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_group (group_id),
    INDEX idx_user (user_id),
    INDEX idx_type (resource_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "<div class='step success'>✓ Resources table created</div>";
} else {
    echo "<div class='step error'>✗ Error: " . $conn->error . "</div>";
}

// Create Messages Table
$sql = "CREATE TABLE IF NOT EXISTS messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    group_id INT NOT NULL,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    is_system_message BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id) REFERENCES study_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_group (group_id),
    INDEX idx_user (user_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "<div class='step success'>✓ Messages table created</div>";
} else {
    echo "<div class='step error'>✗ Error: " . $conn->error . "</div>";
}

// Create Meetings Table
$sql = "CREATE TABLE IF NOT EXISTS meetings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    group_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    meeting_link VARCHAR(500),
    scheduled_at DATETIME NOT NULL,
    duration INT DEFAULT 60,
    created_by INT NOT NULL,
    status ENUM('scheduled', 'ongoing', 'completed', 'cancelled') DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id) REFERENCES study_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_group (group_id),
    INDEX idx_scheduled (scheduled_at),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "<div class='step success'>✓ Meetings table created</div>";
} else {
    echo "<div class='step error'>✗ Error: " . $conn->error . "</div>";
}

// Create Notifications Table
$sql = "CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('task', 'message', 'meeting', 'group', 'system') DEFAULT 'system',
    is_read BOOLEAN DEFAULT FALSE,
    related_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_read (is_read),
    INDEX idx_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "<div class='step success'>✓ Notifications table created</div>";
} else {
    echo "<div class='step error'>✗ Error: " . $conn->error . "</div>";
}

echo "<div class='step'><strong>Step 3:</strong> Creating default admin user...</div>";

// Check if admin exists
$result = $conn->query("SELECT id FROM users WHERE email = 'admin@studygroup.com'");
if ($result->num_rows == 0) {
    // Create admin user (password: admin123)
    $hashed_password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
    $sql = "INSERT INTO users (name, email, password, role) VALUES ('Admin User', 'admin@studygroup.com', '$hashed_password', 'admin')";
    
    if ($conn->query($sql) === TRUE) {
        echo "<div class='step success'>✓ Admin user created successfully!</div>";
        echo "<div class='step info'>
            <strong>📧 Admin Credentials:</strong><br>
            Email: <code>admin@studygroup.com</code><br>
            Password: <code>admin123</code>
        </div>";
    } else {
        echo "<div class='step error'>✗ Error creating admin: " . $conn->error . "</div>";
    }
} else {
    echo "<div class='step info'>ℹ Admin user already exists</div>";
}

echo "<div class='step'><strong>Step 4:</strong> Creating uploads directory...</div>";

// Create uploads directory
if (!file_exists('uploads')) {
    mkdir('uploads', 0755, true);
}
if (!file_exists('uploads/resources')) {
    mkdir('uploads/resources', 0755, true);
}
echo "<div class='step success'>✓ Upload directories created</div>";

echo "
        <div class='step success' style='margin-top: 30px; padding: 20px;'>
            <h2 style='margin-top: 0;'>🎉 Setup Complete!</h2>
            <p>Your database has been successfully configured. You can now start using the Study Group Platform.</p>
            <strong>⚠️ Important Security Step:</strong>
            <p style='margin: 10px 0;'>Delete or rename <code>setup.php</code> file to prevent unauthorized access!</p>
        </div>
        
        <a href='login.php' class='btn'>Go to Login Page →</a>
        <a href='index.php' class='btn' style='margin-left: 10px; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);'>Go to Homepage →</a>
    </div>
</body>
</html>
";

$conn->close();
?>
