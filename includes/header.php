<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get current page name for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Study Group Platform'; ?></title>
    <link rel="stylesheet" href="<?php echo getBaseUrl(); ?>assets/css/style.css?v=2.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="container">
            <a href="<?php echo getBaseUrl(); ?>index.php" class="brand">
                <span class="logo">SG</span>
                Study Group Platform
            </a>
            <nav>
                <?php if (isLoggedIn()): ?>
                    <a href="<?php echo getBaseUrl(); ?>index.php" class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">Dashboard</a>
                    <a href="<?php echo getBaseUrl(); ?>modules/groups/groups.php" class="<?php echo ($current_dir == 'groups' || $current_page == 'groups.php') ? 'active' : ''; ?>">Groups</a>
                    <a href="<?php echo getBaseUrl(); ?>modules/tasks/tasks.php" class="<?php echo ($current_dir == 'tasks' || $current_page == 'tasks.php') ? 'active' : ''; ?>">Tasks</a>
                    <a href="<?php echo getBaseUrl(); ?>resources/resources.php" class="<?php echo ($current_dir == 'resources' || $current_page == 'resources.php') ? 'active' : ''; ?>">Resources</a>
                    
                    <?php if (isAdmin()): ?>
                        <a href="<?php echo getBaseUrl(); ?>admin/dashboard.php" class="<?php echo ($current_dir == 'admin') ? 'active' : ''; ?>">Admin</a>
                    <?php endif; ?>
                    
                    <a href="<?php echo getBaseUrl(); ?>logout.php">Logout</a>
                <?php else: ?>
                    <a href="<?php echo getBaseUrl(); ?>index.php" class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">Home</a>
                    <a href="<?php echo getBaseUrl(); ?>login.php" class="<?php echo ($current_page == 'login.php') ? 'active' : ''; ?>">Login</a>
                    <a href="<?php echo getBaseUrl(); ?>register.php" class="<?php echo ($current_page == 'register.php') ? 'active' : ''; ?>">Register</a>
                <?php endif; ?>
            </nav>
        </div>
    </nav>
    
    <div class="container">
