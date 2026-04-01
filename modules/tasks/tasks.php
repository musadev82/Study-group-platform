<?php
session_start();
require_once '../../config/db_config.php';
require_once '../../includes/functions.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$page_title = 'Tasks - Study Group Platform';

// Get filter parameter
$filter_group = intval($_GET['group'] ?? 0);
$filter_status = $_GET['status'] ?? 'all';

// Get user's groups for filter
$stmt = $conn->prepare("
    SELECT DISTINCT sg.id, sg.name
    FROM study_groups sg
    INNER JOIN group_members gm ON sg.id = gm.group_id
    WHERE gm.user_id = ?
    ORDER BY sg.name
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_groups = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Build query based on filters
$query = "
    SELECT t.*, sg.name as group_name, 
           u1.name as assigned_by_name,
           u2.name as assigned_to_name
    FROM tasks t
    INNER JOIN study_groups sg ON t.group_id = sg.id
    INNER JOIN users u1 ON t.assigned_by = u1.id
    LEFT JOIN users u2 ON t.assigned_to = u2.id
    INNER JOIN group_members gm ON sg.id = gm.group_id
    WHERE gm.user_id = ? AND (t.assigned_to = ? OR t.assigned_to IS NULL OR t.assigned_by = ?)
";

$params = [$user_id, $user_id, $user_id];
$types = "iii";

if ($filter_group > 0) {
    $query .= " AND t.group_id = ?";
    $params[] = $filter_group;
    $types .= "i";
}

if ($filter_status !== 'all') {
    $query .= " AND t.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

$query .= " ORDER BY t.due_date ASC, t.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$tasks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Handle create task
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_task'])) {
    $group_id = intval($_POST['group_id']);
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description'] ?? '');
    $assigned_to = !empty($_POST['assigned_to']) ? intval($_POST['assigned_to']) : null;
    $priority = $_POST['priority'] ?? 'medium';
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    
    // Check if user is member of the group
    if (isGroupMember($conn, $group_id, $user_id)) {
        $stmt = $conn->prepare("INSERT INTO tasks (group_id, title, description, assigned_to, assigned_by, priority, due_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->bind_param("issiiis", $group_id, $title, $description, $assigned_to, $user_id, $priority, $due_date);
        
        if ($stmt->execute()) {
            redirectWithMessage('tasks.php?group=' . $group_id, 'Task created successfully!', 'success');
        }
    }
}

// Handle delete tasks
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_task'])) {
    $task_id = intval($_POST['task_id']);
    
    // Check if user created the task or is admin
    $stmt = $conn->prepare("SELECT assigned_by, group_id FROM tasks WHERE id = ?");
    $stmt->bind_param("i", $task_id);
    $stmt->execute();
    $task = $stmt->get_result()->fetch_assoc();
    
    if ($task && ($task['assigned_by'] == $user_id || isGroupAdmin($conn, $task['group_id'], $user_id))) {
        $stmt = $conn->prepare("DELETE FROM tasks WHERE id = ?");
        $stmt->bind_param("i", $task_id);
        
        if ($stmt->execute()) {
            redirectWithMessage('tasks.php', 'Task deleted successfully!', 'success');
        }
    }
}

// Handle task status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $task_id = intval($_POST['task_id']);
    $new_status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE tasks SET status = ? WHERE id = ? AND assigned_to = ?");
    $stmt->bind_param("sii", $new_status, $task_id, $user_id);
    $stmt->execute();
    
    header('Location: tasks.php' . ($filter_group ? '?group=' . $filter_group : ''));
    exit();
}

include '../../includes/header.php';
?>

<?php
$flash = getFlashMessage();
if ($flash):
?>
    <div class="alert alert-<?php echo $flash['type'] === 'success' ? 'success' : 'danger'; ?>" style="margin-bottom: 24px;">
        <span><?php echo $flash['type'] === 'success' ? '✓' : '⚠️'; ?></span>
        <span><?php echo htmlspecialchars($flash['message']); ?></span>
    </div>
<?php endif; ?>

<style>
    .tasks-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin: 32px 0 24px;
        flex-wrap: wrap;
        gap: 16px;
    }
    
    .filters {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        align-items: center;
    }
    
    .filter-select {
        padding: 10px 14px;
        border: 2px solid var(--border);
        border-radius: var(--radius-sm);
        font-size: 0.95rem;
        background: var(--surface);
        cursor: pointer;
    }
    
    .tasks-grid {
        display: grid;
        gap: 16px;
        margin-bottom: 40px;
    }
    
    .task-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-left: 4px solid var(--primary);
        border-radius: var(--radius);
        padding: 20px;
        box-shadow: var(--shadow-sm);
        transition: var(--transition);
    }
    
    .task-card:hover {
        box-shadow: var(--shadow);
        transform: translateX(4px);
    }
    
    .task-card.priority-high {
        border-left-color: var(--danger);
    }
    
    .task-card.priority-medium {
        border-left-color: var(--warning);
    }
    
    .task-card.priority-low {
        border-left-color: var(--info);
    }
    
    .task-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 12px;
    }
    
    .task-title {
        font-size: 1.1rem;
        font-weight: 700;
        margin-bottom: 8px;
    }
    
    .task-badges {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    
    .task-meta {
        color: var(--text-muted);
        font-size: 0.9rem;
        margin: 12px 0;
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
    }
    
    .task-actions {
        display: flex;
        gap: 8px;
        margin-top: 16px;
        padding-top: 16px;
        border-top: 1px solid var(--border);
    }
    
    .stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        margin-bottom: 32px;
    }
    
    .stat-box {
        background: var(--surface);
        padding: 20px;
        border-radius: var(--radius);
        box-shadow: var(--shadow-sm);
        text-align: center;
    }
    
    .stat-number {
        font-size: 2rem;
        font-weight: 700;
        color: var(--primary);
    }
    
    .stat-label {
        color: var(--text-muted);
        font-size: 0.9rem;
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
        max-width: 600px;
        width: 100%;
        max-height: 90vh;
        overflow-y: auto;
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
        transition: color 0.2s ease;
    }
    
    .modal-close:hover {
        color: var(--danger);
    }
    
    .task-menu {
        position: absolute;
        top: 12px;
        right: 12px;
    }
    
    .menu-dots {
        background: none;
        border: none;
        font-size: 1.25rem;
        cursor: pointer;
        padding: 4px 8px;
        color: var(--text-muted);
        transition: color 0.2s ease;
    }
    
    .menu-dots:hover {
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
        min-width: 120px;
        display: none;
        z-index: 1000;
        margin-top: 4px;
    }
    
    .dropdown-menu.active {
        display: block;
    }
    
    .dropdown-item {
        padding: 10px 14px;
        cursor: pointer;
        border: none;
        background: none;
        width: 100%;
        text-align: left;
        font-size: 0.9rem;
        color: var(--danger);
        display: flex;
        align-items: center;
        gap: 6px;
        transition: background 0.2s ease;
    }
    
    .dropdown-item:hover {
        background: rgba(220, 38, 38, 0.1);
    }
</style>

<div class="tasks-header">
    <div>
        <h1 class="dashboard-title">My Tasks</h1>
        <p class="text-muted">Manage and track your assignments</p>
    </div>
    <?php if (!empty($user_groups)): ?>
        <button onclick="openTaskModal()" class="btn btn-primary">+ Create Task</button>
    <?php endif; ?>
</div>

<!-- Statistics -->
<?php
$total = count($tasks);
$pending = count(array_filter($tasks, fn($t) => $t['status'] === 'pending'));
$in_progress = count(array_filter($tasks, fn($t) => $t['status'] === 'in_progress'));
$completed = count(array_filter($tasks, fn($t) => $t['status'] === 'completed'));
?>

<div class="stats-row">
    <div class="stat-box">
        <div class="stat-number"><?php echo $total; ?></div>
        <div class="stat-label">Total Tasks</div>
    </div>
    <div class="stat-box">
        <div class="stat-number" style="color: var(--warning);"><?php echo $pending; ?></div>
        <div class="stat-label">Pending</div>
    </div>
    <div class="stat-box">
        <div class="stat-number" style="color: var(--info);"><?php echo $in_progress; ?></div>
        <div class="stat-label">In Progress</div>
    </div>
    <div class="stat-box">
        <div class="stat-number" style="color: var(--success);"><?php echo $completed; ?></div>
        <div class="stat-label">Completed</div>
    </div>
</div>

<!-- Filters -->
<div class="card" style="padding: 20px; margin-bottom: 24px;">
    <form method="GET" class="filters">
        <label style="font-weight: 600; margin-right: 8px;">Filter:</label>
        
        <select name="group" class="filter-select" onchange="this.form.submit()">
            <option value="0">All Groups</option>
            <?php foreach ($user_groups as $group): ?>
                <option value="<?php echo $group['id']; ?>" <?php echo $filter_group == $group['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($group['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        
        <select name="status" class="filter-select" onchange="this.form.submit()">
            <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>All Status</option>
            <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Pending</option>
            <option value="in_progress" <?php echo $filter_status === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
            <option value="completed" <?php echo $filter_status === 'completed' ? 'selected' : ''; ?>>Completed</option>
        </select>
        
        <?php if ($filter_group || $filter_status !== 'all'): ?>
            <a href="tasks.php" class="btn btn-outline">Clear Filters</a>
        <?php endif; ?>
    </form>
</div>

<!-- Tasks List -->
<?php if (empty($tasks)): ?>
    <div class="card">
        <div class="empty-state">
            <div class="empty-icon">✅</div>
            <h3>No Tasks Found</h3>
            <p>You don't have any tasks matching the current filters.</p>
        </div>
    </div>
<?php else: ?>
    <div class="tasks-grid">
        <?php foreach ($tasks as $task): ?>
            <div class="task-card priority-<?php echo $task['priority']; ?>" style="position: relative;">
                <?php if ($task['assigned_by'] == $user_id): ?>
                    <div class="task-menu">
                        <button class="menu-dots" onclick="toggleTaskMenu(event, <?php echo $task['id']; ?>)">⋮</button>
                        <div id="task-menu-<?php echo $task['id']; ?>" class="dropdown-menu">
                            <form method="POST" onsubmit="return confirm('Are you sure you want to delete this task?');">
                                <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                <button type="submit" name="delete_task" class="dropdown-item">
                                    <span>🗑️</span>
                                    <span>Delete</span>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="task-header">
                    <div style="flex: 1;">
                        <h3 class="task-title"><?php echo htmlspecialchars($task['title']); ?></h3>
                        <div class="task-badges">
                            <?php echo getStatusBadge($task['status']); ?>
                            <?php echo getPriorityBadge($task['priority']); ?>
                        </div>
                    </div>
                </div>
                
                <?php if ($task['description']): ?>
                    <p style="color: var(--text-muted); margin: 12px 0;">
                        <?php echo nl2br(htmlspecialchars($task['description'])); ?>
                    </p>
                <?php endif; ?>
                
                <div class="task-meta">
                    <span>📚 <?php echo htmlspecialchars($task['group_name']); ?></span>
                    <?php if ($task['due_date']): ?>
                        <span>📅 Due: <?php echo formatDateTime($task['due_date']); ?></span>
                    <?php endif; ?>
                    <?php if ($task['assigned_to_name']): ?>
                        <span>👤 <?php echo htmlspecialchars($task['assigned_to_name']); ?></span>
                    <?php else: ?>
                        <span>👥 Open to all</span>
                    <?php endif; ?>
                </div>
                
                <?php if ($task['assigned_to'] == $user_id): ?>
                    <div class="task-actions">
                        <form method="POST" style="display: flex; gap: 8px; flex: 1;">
                            <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                            <?php if ($task['status'] === 'pending'): ?>
                                <button type="submit" name="update_status" value="in_progress" class="btn btn-primary" style="flex: 1;">
                                    Start Task
                                </button>
                            <?php elseif ($task['status'] === 'in_progress'): ?>
                                <button type="submit" name="update_status" value="completed" class="btn btn-success" style="flex: 1;">
                                    Mark Complete
                                </button>
                            <?php else: ?>
                                <button type="submit" name="update_status" value="in_progress" class="btn btn-outline" style="flex: 1;">
                                    Reopen Task
                                </button>
                            <?php endif; ?>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Create Task Modal -->
<div id="taskModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 style="margin: 0;">Create New Task</h2>
            <button class="modal-close" onclick="closeTaskModal()">&times;</button>
        </div>
        
        <form method="POST">
            <div class="form-group">
                <label class="form-label" for="task_group">Group *</label>
                <select class="form-control" name="group_id" id="task_group" required onchange="loadGroupMembers(this.value)">
                    <option value="">Select a group...</option>
                    <?php foreach ($user_groups as $group): ?>
                        <option value="<?php echo $group['id']; ?>" <?php echo $filter_group == $group['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($group['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="task_title">Task Title *</label>
                <input type="text" class="form-control" name="title" id="task_title" required>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="task_description">Description</label>
                <textarea class="form-control" name="description" id="task_description" rows="4"></textarea>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="task_assigned">Assign To</label>
                <select class="form-control" name="assigned_to" id="task_assigned">
                    <option value="">Open to all members</option>
                </select>
                <p class="text-muted" style="font-size: 0.85rem; margin-top: 6px;">Leave empty to make it available for all group members</p>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label class="form-label" for="task_priority">Priority</label>
                    <select class="form-control" name="priority" id="task_priority">
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="high">High</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="task_due">Due Date</label>
                    <input type="datetime-local" class="form-control" name="due_date" id="task_due">
                </div>
            </div>
            
            <div style="display: flex; gap: 12px; margin-top: 24px;">
                <button type="submit" name="create_task" class="btn btn-primary" style="flex: 1;">Create Task</button>
                <button type="button" onclick="closeTaskModal()" class="btn btn-outline">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openTaskModal() {
    document.getElementById('taskModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeTaskModal() {
    document.getElementById('taskModal').classList.remove('active');
    document.body.style.overflow = '';
}

function toggleTaskMenu(event, taskId) {
    event.stopPropagation();
    document.querySelectorAll('.dropdown-menu').forEach(menu => {
        if (menu.id !== 'task-menu-' + taskId) {
            menu.classList.remove('active');
        }
    });
    document.getElementById('task-menu-' + taskId).classList.toggle('active');
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
    if (!event.target.closest('.task-menu')) {
        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            menu.classList.remove('active');
        });
    }
});

// Close modal on outside click
document.getElementById('taskModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeTaskModal();
    }
});

// Load group members for assignment
function loadGroupMembers(groupId) {
    const select = document.getElementById('task_assigned');
    select.innerHTML = '<option value="">Open to all members</option>';
    
    if (!groupId) return;
    
    fetch('../../includes/get_group_members.php?group_id=' + groupId)
        .then(response => response.json())
        .then(members => {
            members.forEach(member => {
                const option = document.createElement('option');
                option.value = member.id;
                option.textContent = member.name;
                select.appendChild(option);
            });
        });
}
</script>

<?php include '../../includes/footer.php'; ?>
