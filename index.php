<?php
session_start();
require_once 'config/db_config.php';
require_once 'includes/functions.php';

$page_title = 'Dashboard - Study Group Platform';

// Check if user is logged in
if (!isLoggedIn()) {
    // Show landing page for guests
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Study Group Platform - Collaborate & Learn Together</title>
        <link rel="stylesheet" href="assets/css/style.css?v=2.0">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            body {
                background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            }
            
            .hero-section {
                min-height: calc(100vh - 76px);
                display: flex;
                align-items: center;
                justify-content: center;
                text-align: center;
                padding: 80px 20px;
                position: relative;
                overflow: hidden;
            }
            
            .hero-section::before {
                content: '';
                position: absolute;
                top: -50%;
                right: -20%;
                width: 600px;
                height: 600px;
                background: radial-gradient(circle, rgba(102, 126, 234, 0.15) 0%, transparent 70%);
                border-radius: 50%;
                animation: float 6s ease-in-out infinite;
            }
            
            .hero-section::after {
                content: '';
                position: absolute;
                bottom: -50%;
                left: -20%;
                width: 500px;
                height: 500px;
                background: radial-gradient(circle, rgba(118, 75, 162, 0.15) 0%, transparent 70%);
                border-radius: 50%;
                animation: float 8s ease-in-out infinite;
            }
            
            @keyframes float {
                0%, 100% {
                    transform: translateY(0) scale(1);
                }
                50% {
                    transform: translateY(-30px) scale(1.05);
                }
            }
            
            .hero-content {
                max-width: 900px;
                position: relative;
                z-index: 2;
            }
            
            .hero-badge {
                display: inline-block;
                background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
                border: 2px solid rgba(102, 126, 234, 0.3);
                padding: 8px 20px;
                border-radius: 30px;
                font-size: 0.9rem;
                font-weight: 600;
                color: var(--primary);
                margin-bottom: 24px;
                animation: slideDown 1s ease-out;
            }
            
            @keyframes slideDown {
                from {
                    opacity: 0;
                    transform: translateY(-20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            
            .hero-title {
                font-size: 3.5rem;
                font-weight: 800;
                margin-bottom: 24px;
                color: #5dade2;
                line-height: 1.2;
                animation: fadeInUp 0.8s ease-out 0.2s both;
            }
            
            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateY(30px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            
            .hero-subtitle {
                font-size: 1.3rem;
                color: #5dade2;
                margin-bottom: 40px;
                line-height: 1.8;
                font-weight: 400;
                animation: fadeInUp 0.8s ease-out 0.4s both;
            }
            
            .hero-buttons {
                display: flex;
                gap: 20px;
                justify-content: center;
                flex-wrap: wrap;
                animation: fadeInUp 0.8s ease-out 0.6s both;
            }
            
            .hero-buttons .btn {
                font-size: 1.1rem;
                padding: 16px 40px;
                border-radius: 12px;
                font-weight: 600;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            }
            
            .hero-buttons .btn-primary {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                border: none;
            }
            
            .hero-buttons .btn-primary:hover {
                transform: translateY(-3px);
                box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
            }
            
            .hero-buttons .btn-outline {
                background: white;
                color: #667eea;
                border: 2px solid #667eea;
            }
            
            .hero-buttons .btn-outline:hover {
                background: #667eea;
                color: white;
                transform: translateY(-3px);
                box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
            }
            
            .features {
                padding: 100px 20px;
                background: white;
                position: relative;
            }
            
            .features-header {
                text-align: center;
                margin-bottom: 60px;
            }
            
            .features-header h2 {
                font-size: 2.5rem;
                font-weight: 800;
                color: #5dade2;
                margin-bottom: 16px;
            }
            
            .features-header p {
                font-size: 1.1rem;
                color: #5dade2;
                max-width: 600px;
                margin: 0 auto;
            }
            
            .features-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                gap: 40px;
                max-width: 1200px;
                margin: 0 auto;
            }
            
            .feature-card {
                background: linear-gradient(135deg, #f6f9fc 0%, #ffffff 100%);
                border-radius: 20px;
                padding: 40px 32px;
                text-align: center;
                transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
                border: 1px solid #e2e8f0;
                position: relative;
                overflow: hidden;
            }
            
            .feature-card::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                height: 4px;
                background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
                transform: scaleX(0);
                transition: transform 0.4s ease;
            }
            
            .feature-card:hover {
                transform: translateY(-10px);
                box-shadow: 0 20px 40px rgba(102, 126, 234, 0.15);
                border-color: #667eea;
            }
            
            .feature-card:hover::before {
                transform: scaleX(1);
            }
            
            .feature-icon {
                font-size: 4rem;
                margin-bottom: 24px;
                display: inline-block;
                transition: transform 0.4s ease;
            }
            
            .feature-card:hover .feature-icon {
                transform: scale(1.1) rotate(5deg);
            }
            
            .feature-title {
                font-size: 1.4rem;
                font-weight: 700;
                margin-bottom: 16px;
                color: #2d3748;
            }
            
            .feature-text {
                color: #718096;
                line-height: 1.7;
                font-size: 1rem;
            }
            
            .stats-section {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                padding: 80px 20px;
                color: white;
            }
            
            .stats-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 40px;
                max-width: 1000px;
                margin: 0 auto;
                text-align: center;
            }
            
            .stat-item h3 {
                font-size: 3rem;
                font-weight: 800;
                margin-bottom: 8px;
            }
            
            .stat-item p {
                font-size: 1.1rem;
                opacity: 0.9;
            }
            
            @media (max-width: 768px) {
                .hero-title {
                    font-size: 2.2rem;
                }
                .hero-subtitle {
                    font-size: 1.1rem;
                }
                .hero-buttons .btn {
                    padding: 14px 28px;
                    font-size: 1rem;
                }
                .features-header h2 {
                    font-size: 2rem;
                }
                .feature-card {
                    padding: 32px 24px;
                }
            }
        </style>
    </head>
    <body>
        <nav class="navbar">
            <div class="container">
                <a href="index.php" class="brand">
                    <span class="logo">SG</span>
                    Study Group Platform
                </a>
                <nav>
                    <a href="login.php">Login</a>
                    <a href="register.php" class="active">Get Started</a>
                </nav>
            </div>
        </nav>

        <section class="hero-section">
            <div class="hero-content">
                <div class="hero-badge">🎓 Collaborative Learning Platform</div>
                <h1 class="hero-title">Collaborate, Learn, and Succeed Together</h1>
                <p class="hero-subtitle">
                    Join study groups, share resources, manage tasks, and attend virtual meetings. 
                    The ultimate platform for collaborative learning.
                </p>
                <div class="hero-buttons">
                    <a href="register.php" class="btn btn-primary">
                        Get Started Free
                    </a>
                    <a href="login.php" class="btn btn-outline">
                        Sign In
                    </a>
                </div>
            </div>
        </section>

        <section class="features">
            <div class="features-header">
                <h2>Everything You Need to Study Better</h2>
                <p>Powerful features designed to enhance your collaborative learning experience</p>
            </div>
                
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon">👥</div>
                        <h3 class="feature-title">Study Groups</h3>
                        <p class="feature-text">Create and join study groups with your classmates. Collaborate on projects and assignments together.</p>
                    </div>
                    
                    <div class="feature-card">
                        <div class="feature-icon">💬</div>
                        <h3 class="feature-title">Real-time Chat</h3>
                        <p class="feature-text">Communicate instantly with your group members. Share ideas and ask questions in real-time.</p>
                    </div>
                    
                    <div class="feature-card">
                        <div class="feature-icon">📋</div>
                        <h3 class="feature-title">Task Management</h3>
                        <p class="feature-text">Assign and track tasks within your group. Never miss a deadline with our task management system.</p>
                    </div>
                    
                    <div class="feature-card">
                        <div class="feature-icon">📚</div>
                        <h3 class="feature-title">Resource Sharing</h3>
                        <p class="feature-text">Share notes, documents, and study materials. Keep all your resources organized in one place.</p>
                    </div>
                    
                    <div class="feature-card">
                        <div class="feature-icon">🎥</div>
                        <h3 class="feature-title">Virtual Meetings</h3>
                        <p class="feature-text">Schedule and conduct virtual study sessions. Connect with your group from anywhere.</p>
                    </div>
                    
                    <div class="feature-card">
                        <div class="feature-icon">📊</div>
                        <h3 class="feature-title">Progress Tracking</h3>
                        <p class="feature-text">Monitor your group's progress and achievements. Stay motivated with clear goals.</p>
                    </div>
                </div>
            </div>
        </section>

        <?php include 'includes/footer.php'; ?>
    </body>
    </html>
    <?php
    exit();
}

// User is logged in - show dashboard
$user_id = $_SESSION['user_id'];

// Get user's groups
$stmt = $conn->prepare("
    SELECT sg.*, u.name as creator_name,
           (SELECT COUNT(*) FROM group_members WHERE group_id = sg.id) as member_count
    FROM study_groups sg
    INNER JOIN group_members gm ON sg.id = gm.group_id
    INNER JOIN users u ON sg.creator_id = u.id
    WHERE gm.user_id = ?
    ORDER BY sg.created_at DESC
    LIMIT 6
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_groups = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get recent tasks
$stmt = $conn->prepare("
    SELECT t.*, sg.name as group_name, u.name as assigned_by_name
    FROM tasks t
    INNER JOIN study_groups sg ON t.group_id = sg.id
    INNER JOIN users u ON t.assigned_by = u.id
    INNER JOIN group_members gm ON sg.id = gm.group_id
    WHERE gm.user_id = ? AND (t.assigned_to = ? OR t.assigned_to IS NULL)
    ORDER BY t.due_date ASC
    LIMIT 5
");
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$recent_tasks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get upcoming meetings
$stmt = $conn->prepare("
    SELECT m.*, sg.name as group_name
    FROM meetings m
    INNER JOIN study_groups sg ON m.group_id = sg.id
    INNER JOIN group_members gm ON sg.id = gm.group_id
    WHERE gm.user_id = ? AND m.scheduled_at >= NOW() AND m.status = 'scheduled'
    ORDER BY m.scheduled_at ASC
    LIMIT 5
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$upcoming_meetings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get stats
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM group_members WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_groups = $stmt->get_result()->fetch_assoc()['count'];

$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM tasks t
    INNER JOIN study_groups sg ON t.group_id = sg.id
    INNER JOIN group_members gm ON sg.id = gm.group_id
    WHERE gm.user_id = ? 
    AND t.status != 'completed'
    AND (t.assigned_to = ? OR t.assigned_to IS NULL OR t.assigned_by = ?)
");
$stmt->bind_param("iii", $user_id, $user_id, $user_id);
$stmt->execute();
$pending_tasks = $stmt->get_result()->fetch_assoc()['count'];

include 'includes/header.php';
?>

<style>
    .dashboard-header {
        margin: 32px 0;
    }
    
    .dashboard-header-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 30px;
        flex-wrap: wrap;
    }
    
    .dashboard-title {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 8px;
    }
    
    .dashboard-search-wrapper {
        flex: 0 0 auto;
        min-width: 240px;
    }
    
    .dashboard-search-form {
        display: flex;
        gap: 0;
        align-items: center;
        background: var(--surface);
        padding: 8px 12px;
        border-radius: 28px;
        border: 2px solid #e0e7ff;
        box-shadow: 0 4px 15px rgba(99, 102, 241, 0.1);
        transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    }
    
    .dashboard-search-form:hover {
        border-color: var(--primary);
        box-shadow: 0 6px 20px rgba(99, 102, 241, 0.15);
    }
    
    .dashboard-search-form:focus-within {
        border-color: var(--primary);
        box-shadow: 0 8px 25px rgba(99, 102, 241, 0.2);
    }
    
    .dashboard-search-input {
        flex: 1;
        background: transparent;
        border: none;
        outline: none;
        font-size: 0.9rem;
        color: var(--text);
        font-family: var(--font-family);
        padding: 6px 12px;
    }
    
    .dashboard-search-input::placeholder {
        color: #9ca3af;
        font-weight: 500;
    }
    
    .dashboard-search-btn {
        background: linear-gradient(135deg, #6366f1 0%, #06b6d4 100%);
        border: none;
        color: white;
        font-size: 0.9rem;
        padding: 6px 14px;
        border-radius: 24px;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        min-width: 38px;
        height: 38px;
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
    }
    
    .dashboard-search-btn:hover {
        transform: scale(1.08);
        box-shadow: 0 6px 16px rgba(99, 102, 241, 0.4);
    }
    
    .dashboard-search-btn:active {
        transform: scale(0.96);
    }
    
    @media (max-width: 768px) {
        .dashboard-header-top {
            flex-direction: column;
            align-items: stretch;
        }
        
        .dashboard-search-wrapper {
            min-width: auto;
            width: 100%;
            max-width: 300px;
        }
        
        .dashboard-search-form {
            width: 100%;
        }
        
        .dashboard-title {
            font-size: 1.5rem;
        }
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
        margin: 32px 0;
    }
    
    .stat-card {
        background: linear-gradient(135deg, var(--primary), var(--info));
        color: white;
        padding: 24px;
        border-radius: var(--radius);
        box-shadow: var(--shadow);
    }
    
    .stat-number {
        font-size: 2.5rem;
        font-weight: 700;
        margin-bottom: 8px;
    }
    
    .stat-label {
        font-size: 0.95rem;
        opacity: 0.9;
    }
    
    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin: 32px 0 20px;
    }
    
    .section-title {
        font-size: 1.5rem;
        font-weight: 700;
    }
    
    .groups-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
        margin-bottom: 40px;
    }
    
    .task-item, .meeting-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 16px;
        background: var(--light);
        border-radius: var(--radius-sm);
        margin-bottom: 12px;
        transition: var(--transition);
    }
    
    .task-item:hover, .meeting-item:hover {
        background: var(--border);
    }
    
    .task-info, .meeting-info {
        flex: 1;
    }
    
    .task-title, .meeting-title {
        font-weight: 600;
        margin-bottom: 4px;
    }
    
    .task-meta, .meeting-meta {
        font-size: 0.85rem;
        color: var(--text-muted);
    }
    
    .empty-state {
        text-align: center;
        padding: 48px 24px;
        color: var(--text-muted);
    }
    
    .empty-icon {
        font-size: 4rem;
        margin-bottom: 16px;
    }
</style>

<div class="dashboard-header">
    <div class="dashboard-header-top">
        <div>
            <h1 class="dashboard-title">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! 👋</h1>
            <p class="text-muted">Here's what's happening with your study groups today.</p>
        </div>
        <div class="dashboard-search-wrapper">
            <form action="search.php" method="GET" class="dashboard-search-form">
                <input 
                    type="text" 
                    name="q" 
                    placeholder="Search..." 
                    class="dashboard-search-input"
                    value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>"
                >
                <button type="submit" class="dashboard-search-btn" title="Search">
                    <i class="fas fa-search"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-number"><?php echo $total_groups; ?></div>
        <div class="stat-label">Study Groups</div>
    </div>
    <div class="stat-card" style="background: linear-gradient(135deg, var(--success), #059669);">
        <div class="stat-number"><?php echo $pending_tasks; ?></div>
        <div class="stat-label">Pending Tasks</div>
    </div>
    <div class="stat-card" style="background: linear-gradient(135deg, var(--info), #0891b2);">
        <div class="stat-number"><?php echo count($upcoming_meetings); ?></div>
        <div class="stat-label">Upcoming Meetings</div>
    </div>
</div>

<!-- My Groups -->
<div class="section-header">
    <h2 class="section-title">My Study Groups</h2>
    <a href="modules/groups/groups.php" class="btn btn-primary">View All Groups</a>
</div>

<?php if (empty($user_groups)): ?>
    <div class="card">
        <div class="empty-state">
            <div class="empty-icon">📚</div>
            <h3>No Study Groups Yet</h3>
            <p>Join or create your first study group to get started!</p>
        </div>
    </div>
<?php else: ?>
    <div class="groups-grid">
        <?php foreach ($user_groups as $group): ?>
            <div class="card">
                <h3 class="card-title"><?php echo htmlspecialchars($group['name']); ?></h3>
                <p class="card-text"><?php echo htmlspecialchars(substr($group['description'], 0, 100)) . '...'; ?></p>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 16px;">
                    <span class="badge badge-primary"><?php echo $group['member_count']; ?> members</span>
                    <a href="modules/groups/view_group.php?id=<?php echo $group['id']; ?>" class="btn btn-outline" style="padding: 8px 16px;">View Group</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Recent Tasks -->
<div class="section-header">
    <h2 class="section-title">Recent Tasks</h2>
    <a href="modules/tasks/tasks.php" class="btn btn-outline">View All Tasks</a>
</div>

<div class="card">
    <?php if (empty($recent_tasks)): ?>
        <div class="empty-state">
            <div class="empty-icon">✅</div>
            <p>No pending tasks. You're all caught up!</p>
        </div>
    <?php else: ?>
        <?php foreach ($recent_tasks as $task): ?>
            <div class="task-item">
                <div class="task-info">
                    <div class="task-title"><?php echo htmlspecialchars($task['title']); ?></div>
                    <div class="task-meta">
                        <?php echo htmlspecialchars($task['group_name']); ?> • 
                        Due: <?php echo $task['due_date'] ? formatDate($task['due_date']) : 'No deadline'; ?>
                    </div>
                </div>
                <div>
                    <?php echo getStatusBadge($task['status']); ?>
                    <?php echo getPriorityBadge($task['priority']); ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Upcoming Meetings -->
<div class="section-header">
    <h2 class="section-title">Upcoming Meetings</h2>
</div>

<div class="card">
    <?php if (empty($upcoming_meetings)): ?>
        <div class="empty-state">
            <div class="empty-icon">📅</div>
            <p>No upcoming meetings scheduled.</p>
        </div>
    <?php else: ?>
        <?php foreach ($upcoming_meetings as $meeting): ?>
            <div class="meeting-item">
                <div class="meeting-info">
                    <div class="meeting-title"><?php echo htmlspecialchars($meeting['title']); ?></div>
                    <div class="meeting-meta">
                        <?php echo htmlspecialchars($meeting['group_name']); ?> • 
                        <?php echo formatDateTime($meeting['scheduled_at']); ?>
                    </div>
                </div>
                <?php if ($meeting['meeting_link']): ?>
                    <a href="<?php echo htmlspecialchars($meeting['meeting_link']); ?>" target="_blank" class="btn btn-primary" style="padding: 8px 16px;">Join</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
