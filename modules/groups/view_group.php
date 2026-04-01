<?php
session_start();
require_once '../../config/db_config.php';
require_once '../../includes/functions.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$group_id = intval($_GET['id'] ?? 0);

// Check if user is member
if (!isGroupMember($conn, $group_id, $user_id)) {
    redirectWithMessage('groups.php', 'You are not a member of this group', 'danger');
}

$group = getGroupById($conn, $group_id);
if (!$group) {
    redirectWithMessage('groups.php', 'Group not found', 'danger');
}

$is_admin = isGroupAdmin($conn, $group_id, $user_id);
$page_title = $group['name'] . ' - Study Group Platform';

// Handle add member
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_member']) && $is_admin) {
    $new_member_email = trim($_POST['member_email'] ?? '');
    
    if (!empty($new_member_email)) {
        // Find user by email
        $stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ?");
        $stmt->bind_param("s", $new_member_email);
        $stmt->execute();
        $new_user = $stmt->get_result()->fetch_assoc();
        
        if ($new_user) {
            // Check if already a member
            $stmt = $conn->prepare("SELECT id FROM group_members WHERE group_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $group_id, $new_user['id']);
            $stmt->execute();
            $existing = $stmt->get_result()->fetch_assoc();
            
            if ($existing) {
                redirectWithMessage('view_group.php?id=' . $group_id . '#members', 'User is already a member of this group.', 'error');
            } else {
                // Check if group is full
                $member_count = getGroupMemberCount($conn, $group_id);
                if ($member_count >= $group['max_members']) {
                    redirectWithMessage('view_group.php?id=' . $group_id . '#members', 'Group is full. Cannot add more members.', 'error');
                } else {
                    // Add member
                    $stmt = $conn->prepare("INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, 'member')");
                    $stmt->bind_param("ii", $group_id, $new_user['id']);
                    
                    if ($stmt->execute()) {
                        redirectWithMessage('view_group.php?id=' . $group_id . '#members', htmlspecialchars($new_user['name']) . ' has been added to the group!', 'success');
                    }
                }
            }
        } else {
            redirectWithMessage('view_group.php?id=' . $group_id . '#members', 'No user found with that email address.', 'error');
        }
    }
}

// Get group members
$stmt = $conn->prepare("
    SELECT u.id, u.name, u.email, gm.role, gm.joined_at
    FROM users u
    INNER JOIN group_members gm ON u.id = gm.user_id
    WHERE gm.group_id = ?
    ORDER BY gm.role DESC, gm.joined_at ASC
");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$members = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include '../../includes/header.php';
?>

<style>
    .group-container {
        max-width: 1400px;
        margin: 0 auto;
    }
    
    .group-header-section {
        background: linear-gradient(135deg, var(--primary), var(--info));
        color: white;
        padding: 32px;
        border-radius: var(--radius);
        margin: 24px 0;
        box-shadow: var(--shadow);
    }
    
    .group-title {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 12px;
    }
    
    .group-stats {
        display: flex;
        gap: 24px;
        margin-top: 20px;
        flex-wrap: wrap;
    }
    
    .stat-item {
        display: flex;
        align-items: center;
        gap: 8px;
        opacity: 0.95;
    }
    
    .tabs-nav {
        display: flex;
        gap: 8px;
        border-bottom: 2px solid var(--border);
        margin: 24px 0;
        overflow-x: auto;
    }
    
    .tab-btn {
        padding: 12px 20px;
        background: none;
        border: none;
        font-weight: 600;
        color: var(--text-muted);
        cursor: pointer;
        border-bottom: 3px solid transparent;
        margin-bottom: -2px;
        transition: var(--transition);
        white-space: nowrap;
    }
    
    .tab-btn.active {
        color: var(--primary);
        border-bottom-color: var(--primary);
    }
    
    .tab-panel {
        display: none;
    }
    
    .tab-panel.active {
        display: block;
    }
    
    .members-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 16px;
    }
    
    .member-card {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 16px;
        background: var(--light);
        border-radius: var(--radius-sm);
    }
    
    .member-avatar {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary), var(--info));
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 1.2rem;
    }
    
    .member-info {
        flex: 1;
    }
    
    .member-name {
        font-weight: 600;
        margin-bottom: 4px;
    }
    
    .member-role {
        font-size: 0.85rem;
        color: var(--text-muted);
    }
    
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    
    .modal.active {
        display: flex;
    }
    
    .modal-content {
        background: var(--surface);
        border-radius: var(--radius);
        padding: 32px;
        max-width: 500px;
        width: 100%;
        box-shadow: var(--shadow-lg);
    }
    
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
    }
    
    .modal-close {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: var(--text-muted);
    }
</style>

<div class="group-container">
    <div class="group-header-section">
        <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 16px;">
            <div>
                <h1 class="group-title"><?php echo htmlspecialchars($group['name']); ?></h1>
                <p style="margin: 0; opacity: 0.95;"><?php echo htmlspecialchars($group['description'] ?? ''); ?></p>
            </div>
            <?php if ($is_admin): ?>
                <a href="#" class="btn" style="background: rgba(255,255,255,0.2); color: white;">⚙️ Manage Group</a>
            <?php endif; ?>
        </div>
        
        <div class="group-stats">
            <div class="stat-item">
                <span>👥</span>
                <span><?php echo count($members); ?>/<?php echo $group['max_members']; ?> Members</span>
            </div>
            <?php if ($group['subject']): ?>
                <div class="stat-item">
                    <span>📚</span>
                    <span><?php echo htmlspecialchars($group['subject']); ?></span>
                </div>
            <?php endif; ?>
            <div class="stat-item">
                <span>📅</span>
                <span>Created <?php echo formatDate($group['created_at']); ?></span>
            </div>
        </div>
    </div>

    <div class="tabs-nav">
        <button class="tab-btn active" onclick="showTab('chat')">💬 Chat</button>
        <button class="tab-btn" onclick="showTab('meetings')">🎥 Meetings</button>
        <button class="tab-btn" onclick="showTab('tasks')">✓ Tasks</button>
        <button class="tab-btn" onclick="showTab('resources')">📁 Resources</button>
        <button class="tab-btn" onclick="showTab('members')">👥 Members</button>
    </div>

    <!-- Chat Tab -->
    <div id="chat-panel" class="tab-panel active">
        <?php include 'chat_module.php'; ?>
    </div>

    <!-- Meetings Tab -->
    <div id="meetings-panel" class="tab-panel">
        <?php include 'meeting_module.php'; ?>
    </div>

    <!-- Tasks Tab -->
    <div id="tasks-panel" class="tab-panel">
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0;">Group Tasks</h2>
                <a href="../tasks/tasks.php?group=<?php echo $group_id; ?>" class="btn btn-primary">View All Tasks</a>
            </div>
            <p class="text-muted">Manage tasks and assignments for this group</p>
        </div>
    </div>

    <!-- Resources Tab -->
    <div id="resources-panel" class="tab-panel">
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0;">Shared Resources</h2>
                <a href="../../resources/resources.php?group=<?php echo $group_id; ?>" class="btn btn-primary">View All Resources</a>
            </div>
            <p class="text-muted">Access study materials and files shared in this group</p>
        </div>
    </div>

    <!-- Members Tab -->
    <div id="members-panel" class="tab-panel">
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0;">Group Members (<?php echo count($members); ?>)</h2>
                <?php if ($is_admin): ?>
                    <button onclick="openAddMemberModal()" class="btn btn-primary">+ Add Member</button>
                <?php endif; ?>
            </div>
            <div class="members-grid">
                <?php foreach ($members as $member): ?>
                    <div class="member-card">
                        <div class="member-avatar">
                            <?php echo strtoupper(substr($member['name'], 0, 1)); ?>
                        </div>
                        <div class="member-info">
                            <div class="member-name"><?php echo htmlspecialchars($member['name']); ?></div>
                            <div class="member-role">
                                <?php if ($member['role'] === 'admin'): ?>
                                    <span class="badge badge-primary">Admin</span>
                                <?php else: ?>
                                    <span class="badge">Member</span>
                                <?php endif; ?>
                                • Joined <?php echo formatDate($member['joined_at']); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add Member Modal -->
<div id="addMemberModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 style="margin: 0;">Add Member to Group</h2>
            <button class="modal-close" onclick="closeAddMemberModal()">&times;</button>
        </div>
        
        <form method="POST">
            <div class="form-group">
                <label class="form-label" for="member_email">Member Email Address</label>
                <input 
                    type="email" 
                    class="form-control" 
                    name="member_email" 
                    id="member_email" 
                    placeholder="Enter user's email address"
                    required
                >
                <p class="text-muted" style="font-size: 0.85rem; margin-top: 8px;">Enter the email address of the user you want to add to this group.</p>
            </div>
            
            <div style="display: flex; gap: 12px; margin-top: 24px;">
                <button type="submit" name="add_member" class="btn btn-primary" style="flex: 1;">Add Member</button>
                <button type="button" onclick="closeAddMemberModal()" class="btn btn-outline">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function showTab(tabName) {
    // Hide all panels
    document.querySelectorAll('.tab-panel').forEach(panel => {
        panel.classList.remove('active');
    });
    
    // Deactivate all buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Show selected panel
    document.getElementById(tabName + '-panel').classList.add('active');
    
    // Activate clicked button
    event.target.classList.add('active');
}

function openAddMemberModal() {
    document.getElementById('addMemberModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeAddMemberModal() {
    document.getElementById('addMemberModal').classList.remove('active');
    document.body.style.overflow = '';
}

// Close modal on outside click
document.getElementById('addMemberModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeAddMemberModal();
    }
});

// Auto-open members tab if hash is #members
window.addEventListener('load', function() {
    if (window.location.hash === '#members') {
        showTab('members');
    }
});
</script>

<?php include '../../includes/footer.php'; ?>
