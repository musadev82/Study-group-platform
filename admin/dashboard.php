<?php
session_start();
require_once '../config/db_config.php';
require_once '../includes/functions.php';

requireAdmin();

$page_title = 'Admin Dashboard - Study Group Platform';

// Get statistics
$stmt = $conn->query("SELECT COUNT(*) as count FROM users");
$total_users = $stmt->fetch_assoc()['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM study_groups");
$total_groups = $stmt->fetch_assoc()['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM tasks");
$total_tasks = $stmt->fetch_assoc()['count'];

$stmt = $conn->query("SELECT COUNT(*) as count FROM resources");
$total_resources = $stmt->fetch_assoc()['count'];

// Get recent users
$recent_users = $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);

// Get all groups with stats
$all_groups = $conn->query("
    SELECT sg.*, u.name as creator_name,
           (SELECT COUNT(*) FROM group_members WHERE group_id = sg.id) as member_count
    FROM study_groups sg
    INNER JOIN users u ON sg.creator_id = u.id
    ORDER BY sg.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_user'])) {
        $user_id = intval($_POST['user_id']);
        if ($user_id != $_SESSION['user_id']) { // Don't delete yourself
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            redirectWithMessage('dashboard.php', 'User deleted successfully', 'success');
        }
    }
    
    if (isset($_POST['toggle_group_status'])) {
        $group_id = intval($_POST['group_id']);
        $stmt = $conn->prepare("UPDATE study_groups SET is_active = NOT is_active WHERE id = ?");
        $stmt->bind_param("i", $group_id);
        $stmt->execute();
        redirectWithMessage('dashboard.php', 'Group status updated', 'success');
    }
}

include '../includes/header.php';
?>

<style>
    .admin-header {
        background: linear-gradient(135deg, var(--danger), #b91c1c);
        color: white;
        padding: 32px;
        border-radius: var(--radius);
        margin: 24px 0;
        box-shadow: var(--shadow);
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin: 32px 0;
    }
    
    .admin-stat-card {
        background: var(--surface);
        padding: 24px;
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        text-align: center;
    }
    
    .stat-icon {
        font-size: 2.5rem;
        margin-bottom: 12px;
    }
    
    .stat-value {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--primary);
        margin-bottom: 8px;
    }
    
    .stat-title {
        color: var(--text-muted);
        font-size: 0.95rem;
    }
    
    .admin-section {
        margin: 40px 0;
    }
    
    .admin-section-title {
        font-size: 1.5rem;
        font-weight: 700;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .data-table {
        width: 100%;
        background: var(--surface);
        border-radius: var(--radius);
        overflow: hidden;
        box-shadow: var(--shadow);
    }
    
    .data-table th {
        background: var(--light);
        padding: 16px;
        text-align: left;
        font-weight: 700;
        border-bottom: 2px solid var(--border);
    }
    
    .data-table td {
        padding: 16px;
        border-bottom: 1px solid var(--border);
    }
    
    .data-table tr:last-child td {
        border-bottom: none;
    }
    
    .data-table tr:hover {
        background: var(--light);
    }
    
    .action-btn {
        padding: 6px 12px;
        font-size: 0.85rem;
        border-radius: 6px;
        border: none;
        cursor: pointer;
        transition: var(--transition);
    }
    
    .action-btn-danger {
        background: var(--danger);
        color: white;
    }
    
    .action-btn-danger:hover {
        background: #b91c1c;
    }
    
    .tabs {
        display: flex;
        gap: 8px;
        border-bottom: 2px solid var(--border);
        margin: 24px 0;
    }
    
    .tab {
        padding: 12px 20px;
        background: none;
        border: none;
        font-weight: 600;
        color: var(--text-muted);
        cursor: pointer;
        border-bottom: 3px solid transparent;
        margin-bottom: -2px;
        transition: var(--transition);
    }
    
    .tab.active {
        color: var(--primary);
        border-bottom-color: var(--primary);
    }
    
    .tab-content {
        display: none;
    }
    
    .tab-content.active {
        display: block;
    }
</style>

<?php
$flash = getFlashMessage();
if ($flash):
?>
    <div class="alert alert-<?php echo $flash['type'] === 'success' ? 'success' : 'danger'; ?>" style="margin-bottom: 24px;">
        <span><?php echo $flash['type'] === 'success' ? '✓' : '⚠️'; ?></span>
        <span><?php echo htmlspecialchars($flash['message']); ?></span>
    </div>
<?php endif; ?>

<div class="admin-header">
    <h1 style="font-size: 2rem; font-weight: 700; margin-bottom: 8px;">⚙️ Admin Dashboard</h1>
    <p style="margin: 0; opacity: 0.95;">Manage users, groups, and platform settings</p>
</div>

<!-- Statistics -->
<div class="stats-grid">
    <div class="admin-stat-card">
        <div class="stat-icon">👥</div>
        <div class="stat-value"><?php echo $total_users; ?></div>
        <div class="stat-title">Total Users</div>
    </div>
    
    <div class="admin-stat-card">
        <div class="stat-icon">📚</div>
        <div class="stat-value"><?php echo $total_groups; ?></div>
        <div class="stat-title">Study Groups</div>
    </div>
    
    <div class="admin-stat-card">
        <div class="stat-icon">✓</div>
        <div class="stat-value"><?php echo $total_tasks; ?></div>
        <div class="stat-title">Total Tasks</div>
    </div>
    
    <div class="admin-stat-card">
        <div class="stat-icon">📁</div>
        <div class="stat-value"><?php echo $total_resources; ?></div>
        <div class="stat-title">Resources</div>
    </div>
</div>

<!-- Tabs -->
<div class="tabs">
    <button class="tab active" onclick="switchAdminTab('users')">Users Management</button>
    <button class="tab" onclick="switchAdminTab('groups')">Groups Management</button>
</div>

<!-- Users Management Tab -->
<div id="users-tab" class="tab-content active">
    <div class="admin-section">
        <h2 class="admin-section-title">
            <span>👥</span>
            <span>Users Management</span>
        </h2>
        
        <div class="card" style="padding: 0; overflow: hidden;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <?php if ($user['role'] === 'admin'): ?>
                                    <span class="badge badge-danger">Admin</span>
                                <?php else: ?>
                                    <span class="badge">Student</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo formatDate($user['created_at']); ?></td>
                            <td>
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" name="delete_user" class="action-btn action-btn-danger">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Groups Management Tab -->
<div id="groups-tab" class="tab-content">
    <div class="admin-section">
        <h2 class="admin-section-title">
            <span>📚</span>
            <span>Groups Management</span>
        </h2>
        
        <div class="card" style="padding: 0; overflow: hidden;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Subject</th>
                        <th>Creator</th>
                        <th>Members</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_groups as $group): ?>
                        <tr>
                            <td><?php echo $group['id']; ?></td>
                            <td><?php echo htmlspecialchars($group['name']); ?></td>
                            <td><?php echo htmlspecialchars($group['subject'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($group['creator_name']); ?></td>
                            <td><?php echo $group['member_count']; ?>/<?php echo $group['max_members']; ?></td>
                            <td>
                                <?php if ($group['is_active']): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="group_id" value="<?php echo $group['id']; ?>">
                                    <button type="submit" name="toggle_group_status" class="action-btn" style="background: var(--primary); color: white;">
                                        <?php echo $group['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function switchAdminTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.remove('active');
    });
    
    document.querySelectorAll('.tab').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Show selected tab
    document.getElementById(tabName + '-tab').classList.add('active');
    event.target.classList.add('active');
}
</script>

<?php include '../includes/footer.php'; ?>
