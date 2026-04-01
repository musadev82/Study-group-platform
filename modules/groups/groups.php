<?php
session_start();
require_once '../../config/db_config.php';
require_once '../../includes/functions.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$page_title = 'My Groups - Study Group Platform';

// Get all groups user is a member of
$stmt = $conn->prepare("
    SELECT sg.*, u.name as creator_name, gm.role as user_role,
           (SELECT COUNT(*) FROM group_members WHERE group_id = sg.id) as member_count
    FROM study_groups sg
    INNER JOIN group_members gm ON sg.id = gm.group_id
    INNER JOIN users u ON sg.creator_id = u.id
    WHERE gm.user_id = ?
    ORDER BY sg.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$my_groups = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get available groups to join
$stmt = $conn->prepare("
    SELECT sg.*, u.name as creator_name,
           (SELECT COUNT(*) FROM group_members WHERE group_id = sg.id) as member_count
    FROM study_groups sg
    INNER JOIN users u ON sg.creator_id = u.id
    WHERE sg.is_active = 1
    AND sg.id NOT IN (SELECT group_id FROM group_members WHERE user_id = ?)
    AND (SELECT COUNT(*) FROM group_members WHERE group_id = sg.id) < sg.max_members
    ORDER BY sg.created_at DESC
    LIMIT 10
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$available_groups = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Handle join group
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['join_group'])) {
    $group_id = intval($_POST['group_id']);
    
    // Check if group exists and has space
    $stmt = $conn->prepare("SELECT id, max_members FROM study_groups WHERE id = ? AND is_active = 1");
    $stmt->bind_param("i", $group_id);
    $stmt->execute();
    $group = $stmt->get_result()->fetch_assoc();
    
    if ($group) {
        $member_count = getGroupMemberCount($conn, $group_id);
        
        if ($member_count < $group['max_members']) {
            $stmt = $conn->prepare("INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, 'member')");
            $stmt->bind_param("ii", $group_id, $user_id);
            
            if ($stmt->execute()) {
                redirectWithMessage('groups.php', 'Successfully joined the group!', 'success');
            }
        }
    }
}

// Handle delete group
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_group'])) {
    $group_id = intval($_POST['group_id']);
    
    // Check if user is the creator or admin of the group
    $stmt = $conn->prepare("SELECT creator_id FROM study_groups WHERE id = ?");
    $stmt->bind_param("i", $group_id);
    $stmt->execute();
    $group = $stmt->get_result()->fetch_assoc();
    
    if ($group && ($group['creator_id'] == $user_id || isAdmin())) {
        // Delete the group (cascading will delete all related records)
        $stmt = $conn->prepare("DELETE FROM study_groups WHERE id = ?");
        $stmt->bind_param("i", $group_id);
        
        if ($stmt->execute()) {
            redirectWithMessage('groups.php', 'Group deleted successfully!', 'success');
        } else {
            redirectWithMessage('groups.php', 'Failed to delete group.', 'error');
        }
    } else {
        redirectWithMessage('groups.php', 'You do not have permission to delete this group.', 'error');
    }
}

// Handle leave group
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['leave_group'])) {
    $group_id = intval($_POST['group_id']);
    
    // Check if user is the creator
    $stmt = $conn->prepare("SELECT creator_id FROM study_groups WHERE id = ?");
    $stmt->bind_param("i", $group_id);
    $stmt->execute();
    $group = $stmt->get_result()->fetch_assoc();
    
    if ($group && $group['creator_id'] == $user_id) {
        redirectWithMessage('groups.php', 'Group creators cannot leave. Please delete the group or transfer ownership.', 'error');
    } else {
        // Remove user from group
        $stmt = $conn->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $group_id, $user_id);
        
        if ($stmt->execute()) {
            redirectWithMessage('groups.php', 'Successfully left the group!', 'success');
        }
    }
}

include '../../includes/header.php';
?>

<style>
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin: 32px 0;
    }
    
    .groups-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 24px;
        margin: 24px 0;
    }
    
    .group-card {
        position: relative;
    }
    
    .group-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 16px;
    }
    
    .group-info {
        flex: 1;
    }
    
    .group-meta {
        display: flex;
        gap: 12px;
        margin-top: 16px;
        padding-top: 16px;
        border-top: 1px solid var(--border);
        font-size: 0.9rem;
        color: var(--text-muted);
    }
    
    .group-actions {
        display: flex;
        gap: 8px;
        margin-top: 16px;
    }
    
    .tabs {
        display: flex;
        gap: 16px;
        border-bottom: 2px solid var(--border);
        margin: 32px 0 24px;
    }
    
    .tab {
        padding: 12px 0;
        cursor: pointer;
        font-weight: 600;
        color: var(--text-muted);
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
    
    .group-card {
        position: relative;
    }
    
    .group-menu {
        position: absolute;
        top: 16px;
        right: 16px;
    }
    
    .menu-dots {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        padding: 4px 8px;
        color: var(--text-muted);
        border-radius: 4px;
        transition: all 0.2s ease;
    }
    
    .menu-dots:hover {
        background: rgba(0, 0, 0, 0.05);
        color: var(--text);
    }
    
    .dropdown-menu {
        position: absolute;
        top: 100%;
        right: 0;
        background: white;
        border: 1px solid var(--border);
        border-radius: var(--radius-sm);
        box-shadow: var(--shadow-lg);
        min-width: 150px;
        display: none;
        z-index: 1000;
        margin-top: 4px;
    }
    
    .dropdown-menu.active {
        display: block;
    }
    
    .dropdown-item {
        padding: 12px 16px;
        cursor: pointer;
        transition: background 0.2s ease;
        border: none;
        background: none;
        width: 100%;
        text-align: left;
        font-size: 0.9rem;
        color: var(--text);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .dropdown-item:hover {
        background: var(--light);
    }
    
    .dropdown-item.danger {
        color: var(--danger);
    }
    
    .dropdown-item.danger:hover {
        background: rgba(220, 38, 38, 0.1);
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

<div class="page-header">
    <div>
        <h1 class="dashboard-title">Study Groups</h1>
        <p class="text-muted">Manage and explore study groups</p>
    </div>
    <a href="<?php echo getBaseUrl(); ?>modules/groups/create_group.php" class="btn btn-primary" style="cursor: pointer; text-decoration: none;">+ Create Group</a>
</div>

<!-- My Groups Tab -->
<div id="my-groups" class="tab-content active">
    <?php if (empty($my_groups)): ?>
        <div class="card">
            <div class="empty-state">
                <div class="empty-icon">👥</div>
                <h3>No Groups Yet</h3>
                <p>You haven't joined any study groups. Create new or join an existing group!</p>
            </div>
        </div>
    <?php else: ?>
        <div class="groups-grid">
            <?php foreach ($my_groups as $group): ?>
                <div class="card group-card">
                    <!-- 3-Dot Menu -->
                    <div class="group-menu">
                        <button class="menu-dots" onclick="toggleMenu(event, <?php echo $group['id']; ?>)">⋮</button>
                        <div id="menu-<?php echo $group['id']; ?>" class="dropdown-menu">
                            <?php if ($group['creator_id'] == $user_id || isAdmin()): ?>
                                <a href="view_group.php?id=<?php echo $group['id']; ?>#members" class="dropdown-item">
                                    <span>👥</span>
                                    <span>Add Member</span>
                                </a>
                                <form method="POST" onsubmit="return confirm('Are you sure you want to delete this group? This action cannot be undone and will remove all messages, tasks, and resources.');">
                                    <input type="hidden" name="group_id" value="<?php echo $group['id']; ?>">
                                    <button type="submit" name="delete_group" class="dropdown-item danger">
                                        <span>🗑️</span>
                                        <span>Delete Group</span>
                                    </button>
                                </form>
                            <?php else: ?>
                                <form method="POST" onsubmit="return confirm('Are you sure you want to leave this group?');">
                                    <input type="hidden" name="group_id" value="<?php echo $group['id']; ?>">
                                    <button type="submit" name="leave_group" class="dropdown-item">
                                        <span>🚪</span>
                                        <span>Leave Group</span>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="group-header">
                        <div class="group-info">
                            <h3 class="card-title"><?php echo htmlspecialchars($group['name']); ?></h3>
                            <?php if ($group['user_role'] === 'admin'): ?>
                                <span class="badge badge-primary">Admin</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <p class="card-text"><?php echo htmlspecialchars(substr($group['description'] ?? '', 0, 120)); ?><?php echo strlen($group['description'] ?? '') > 120 ? '...' : ''; ?></p>
                    
                    <?php if ($group['subject']): ?>
                        <div style="margin-top: 12px;">
                            <span class="badge" style="background: var(--info); color: white;"><?php echo htmlspecialchars($group['subject']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="group-meta">
                        <span>👥 <?php echo $group['member_count']; ?>/<?php echo $group['max_members']; ?> members</span>
                        <span>📅 <?php echo formatDate($group['created_at']); ?></span>
                    </div>
                    
                    <div class="group-actions">
                        <a href="view_group.php?id=<?php echo $group['id']; ?>" class="btn btn-primary" style="width: 100%;">View Group</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function switchTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.remove('active');
    });
    
    document.querySelectorAll('.tab').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Show selected tab
    document.getElementById(tabName).classList.add('active');
    event.target.classList.add('active');
}

function toggleMenu(event, groupId) {
    event.stopPropagation();
    
    // Close all other menus
    document.querySelectorAll('.dropdown-menu').forEach(menu => {
        if (menu.id !== 'menu-' + groupId) {
            menu.classList.remove('active');
        }
    });
    
    // Toggle current menu
    const menu = document.getElementById('menu-' + groupId);
    menu.classList.toggle('active');
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
    if (!event.target.closest('.group-menu')) {
        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            menu.classList.remove('active');
        });
    }
});
</script>

<?php include '../../includes/footer.php'; ?>
