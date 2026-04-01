<?php
session_start();
require_once 'config/db_config.php';
require_once 'includes/functions.php';

requireLogin();

$page_title = 'Search Results - Study Group Platform';

$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$search_type = isset($_GET['type']) ? $_GET['type'] : 'all'; // all, groups, tasks, resources, users

$groups_results = [];
$tasks_results = [];
$resources_results = [];
$users_results = [];

if (!empty($search_query) && strlen($search_query) >= 2) {
    $search_term = '%' . $search_query . '%';
    
    // Search Groups
    if ($search_type === 'all' || $search_type === 'groups') {
        $stmt = $conn->prepare("
            SELECT sg.*, u.name as creator_name,
                   (SELECT COUNT(*) FROM group_members WHERE group_id = sg.id) as member_count
            FROM study_groups sg
            INNER JOIN users u ON sg.creator_id = u.id
            WHERE sg.is_active = TRUE 
            AND (sg.name LIKE ? OR sg.description LIKE ? OR sg.subject LIKE ?)
            ORDER BY sg.created_at DESC
            LIMIT 20
        ");
        $stmt->bind_param("sss", $search_term, $search_term, $search_term);
        $stmt->execute();
        $groups_results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
    
    // Search Tasks
    if ($search_type === 'all' || $search_type === 'tasks') {
        $stmt = $conn->prepare("
            SELECT t.*, sg.name as group_name, u.name as assigned_by_name,
                   (SELECT name FROM users WHERE id = t.assigned_to) as assigned_to_name
            FROM tasks t
            INNER JOIN study_groups sg ON t.group_id = sg.id
            INNER JOIN users u ON t.assigned_by = u.id
            WHERE sg.is_active = TRUE
            AND (t.title LIKE ? OR t.description LIKE ?)
            ORDER BY t.created_at DESC
            LIMIT 20
        ");
        $stmt->bind_param("ss", $search_term, $search_term);
        $stmt->execute();
        $tasks_results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
    
    // Search Resources
    if ($search_type === 'all' || $search_type === 'resources') {
        $stmt = $conn->prepare("
            SELECT r.*, sg.name as group_name, u.name as uploader_name
            FROM resources r
            INNER JOIN study_groups sg ON r.group_id = sg.id
            INNER JOIN users u ON r.user_id = u.id
            WHERE sg.is_active = TRUE
            AND (r.title LIKE ? OR r.description LIKE ?)
            ORDER BY r.created_at DESC
            LIMIT 20
        ");
        $stmt->bind_param("ss", $search_term, $search_term);
        $stmt->execute();
        $resources_results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
    
    // Search Users (only if admin or searching in their groups)
    if ($search_type === 'all' || $search_type === 'users') {
        $stmt = $conn->prepare("
            SELECT id, name, email, profile_picture, role
            FROM users
            WHERE (name LIKE ? OR email LIKE ?)
            LIMIT 20
        ");
        $stmt->bind_param("ss", $search_term, $search_term);
        $stmt->execute();
        $users_results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

include 'includes/header.php';
?>

<style>
    .search-container {
        max-width: 1200px;
        margin: 40px 0;
    }

    .search-header {
        background: linear-gradient(135deg, var(--primary), #667eea);
        color: white;
        padding: 24px;
        border-radius: var(--radius);
        margin-bottom: 32px;
        box-shadow: var(--shadow);
    }

    .search-header h1 {
        margin: 0 0 8px 0;
        font-size: 1.8rem;
    }

    .search-header p {
        margin: 0;
        opacity: 0.9;
    }

    .search-filters {
        display: flex;
        gap: 12px;
        margin-top: 16px;
        flex-wrap: wrap;
    }

    .filter-btn {
        padding: 8px 16px;
        border: 2px solid rgba(255, 255, 255, 0.3);
        background: rgba(255, 255, 255, 0.1);
        color: white;
        border-radius: 20px;
        cursor: pointer;
        font-size: 0.9rem;
        transition: all 0.3s ease;
    }

    .filter-btn:hover,
    .filter-btn.active {
        background: rgba(255, 255, 255, 0.3);
        border-color: white;
    }

    .results-section {
        margin-bottom: 40px;
    }

    .section-title {
        font-size: 1.3rem;
        font-weight: 600;
        margin: 24px 0 16px;
        padding-bottom: 12px;
        border-bottom: 2px solid var(--primary);
        color: var(--primary);
    }

    .result-item {
        background: var(--surface);
        padding: 16px;
        border-radius: var(--radius);
        margin-bottom: 12px;
        border-left: 4px solid var(--primary);
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .result-item:hover {
        box-shadow: var(--shadow);
        transform: translateX(4px);
    }

    .result-title {
        font-weight: 600;
        font-size: 1.1rem;
        margin-bottom: 6px;
        color: var(--text);
    }

    .result-subtitle {
        font-size: 0.9rem;
        color: var(--text-muted);
        margin-bottom: 8px;
    }

    .result-description {
        font-size: 0.95rem;
        color: var(--text-muted);
        line-height: 1.4;
        margin-bottom: 8px;
    }

    .result-meta {
        display: flex;
        gap: 16px;
        font-size: 0.85rem;
        color: var(--text-muted);
    }

    .badge-tag {
        display: inline-block;
        background: var(--primary);
        color: white;
        padding: 4px 10px;
        border-radius: 12px;
        font-size: 0.8rem;
        margin-right: 8px;
    }

    .no-results {
        text-align: center;
        padding: 40px 20px;
        color: var(--text-muted);
    }

    .no-results-icon {
        font-size: 3rem;
        margin-bottom: 16px;
        opacity: 0.5;
    }

    .result-count {
        background: var(--bg);
        padding: 8px 12px;
        border-radius: 12px;
        font-size: 0.85rem;
        color: var(--text-muted);
        display: inline-block;
        margin-left: 8px;
    }

    .group-status {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 6px;
        font-size: 0.8rem;
        font-weight: 600;
    }

    .task-priority {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 6px;
        font-size: 0.8rem;
        font-weight: 600;
    }

    .task-priority.high {
        background: rgba(220, 38, 38, 0.1);
        color: #dc2626;
    }

    .task-priority.medium {
        background: rgba(245, 158, 11, 0.1);
        color: #f59e0b;
    }

    .task-priority.low {
        background: rgba(34, 197, 94, 0.1);
        color: #22c55e;
    }
</style>

<div class="container search-container">
    <div class="search-header">
        <h1><?php echo htmlspecialchars($search_query); ?></h1>
        <p>Search Results</p>
        <div class="search-filters">
            <a href="?q=<?php echo urlencode($search_query); ?>&type=all" class="filter-btn <?php echo ($search_type === 'all') ? 'active' : ''; ?>">All</a>
            <a href="?q=<?php echo urlencode($search_query); ?>&type=groups" class="filter-btn <?php echo ($search_type === 'groups') ? 'active' : ''; ?>">Groups</a>
            <a href="?q=<?php echo urlencode($search_query); ?>&type=tasks" class="filter-btn <?php echo ($search_type === 'tasks') ? 'active' : ''; ?>">Tasks</a>
            <a href="?q=<?php echo urlencode($search_query); ?>&type=resources" class="filter-btn <?php echo ($search_type === 'resources') ? 'active' : ''; ?>">Resources</a>
            <a href="?q=<?php echo urlencode($search_query); ?>&type=users" class="filter-btn <?php echo ($search_type === 'users') ? 'active' : ''; ?>">Users</a>
        </div>
    </div>

    <!-- Groups Results -->
    <?php if (($search_type === 'all' || $search_type === 'groups') && !empty($groups_results)): ?>
        <div class="results-section">
            <h2 class="section-title">
                Study Groups 
                <span class="result-count"><?php echo count($groups_results); ?></span>
            </h2>
            <?php foreach ($groups_results as $group): ?>
                <a href="modules/groups/view_group.php?id=<?php echo $group['id']; ?>" style="text-decoration: none; color: inherit;">
                    <div class="result-item">
                        <div class="result-title"><?php echo htmlspecialchars($group['name']); ?></div>
                        <div class="result-subtitle">
                            Created by: <?php echo htmlspecialchars($group['creator_name']); ?>
                            <?php if (!empty($group['subject'])): ?>
                                • Subject: <?php echo htmlspecialchars($group['subject']); ?>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($group['description'])): ?>
                            <div class="result-description"><?php echo htmlspecialchars(substr($group['description'], 0, 150)); ?><?php echo (strlen($group['description']) > 150) ? '...' : ''; ?></div>
                        <?php endif; ?>
                        <div class="result-meta">
                            <span>👥 <?php echo $group['member_count']; ?>/<?php echo $group['max_members']; ?> Members</span>
                            <span>📅 <?php echo formatDate($group['created_at']); ?></span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Tasks Results -->
    <?php if (($search_type === 'all' || $search_type === 'tasks') && !empty($tasks_results)): ?>
        <div class="results-section">
            <h2 class="section-title">
                Tasks
                <span class="result-count"><?php echo count($tasks_results); ?></span>
            </h2>
            <?php foreach ($tasks_results as $task): ?>
                <a href="modules/groups/view_group.php?id=<?php echo $task['group_id']; ?>#tasks" style="text-decoration: none; color: inherit;">
                    <div class="result-item">
                        <div class="result-title"><?php echo htmlspecialchars($task['title']); ?></div>
                        <div class="result-subtitle">
                            Group: <?php echo htmlspecialchars($task['group_name']); ?>
                            • 
                            <span class="task-priority <?php echo strtolower($task['priority']); ?>">
                                <?php echo ucfirst($task['priority']); ?> Priority
                            </span>
                        </div>
                        <?php if (!empty($task['description'])): ?>
                            <div class="result-description"><?php echo htmlspecialchars(substr($task['description'], 0, 150)); ?><?php echo (strlen($task['description']) > 150) ? '...' : ''; ?></div>
                        <?php endif; ?>
                        <div class="result-meta">
                            <span>Status: <strong><?php echo ucfirst(str_replace('_', ' ', $task['status'])); ?></strong></span>
                            <?php if (!empty($task['due_date'])): ?>
                                <span>📅 Due: <?php echo formatDate($task['due_date']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Resources Results -->
    <?php if (($search_type === 'all' || $search_type === 'resources') && !empty($resources_results)): ?>
        <div class="results-section">
            <h2 class="section-title">
                Resources
                <span class="result-count"><?php echo count($resources_results); ?></span>
            </h2>
            <?php foreach ($resources_results as $resource): ?>
                <a href="<?php echo ($resource['resource_type'] === 'file') ? 'resources/resources.php?id=' . $resource['id'] : $resource['url']; ?>" style="text-decoration: none; color: inherit;">
                    <div class="result-item">
                        <div class="result-title">
                            <?php echo htmlspecialchars($resource['title']); ?>
                            <span class="badge-tag"><?php echo ucfirst($resource['resource_type']); ?></span>
                        </div>
                        <div class="result-subtitle">
                            Group: <?php echo htmlspecialchars($resource['group_name']); ?>
                            • Shared by: <?php echo htmlspecialchars($resource['uploader_name']); ?>
                        </div>
                        <?php if (!empty($resource['description'])): ?>
                            <div class="result-description"><?php echo htmlspecialchars(substr($resource['description'], 0, 150)); ?><?php echo (strlen($resource['description']) > 150) ? '...' : ''; ?></div>
                        <?php endif; ?>
                        <div class="result-meta">
                            <span>📅 <?php echo formatDate($resource['created_at']); ?></span>
                            <?php if (!empty($resource['file_size'])): ?>
                                <span>Size: <?php echo formatFileSize($resource['file_size']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Users Results -->
    <?php if (($search_type === 'all' || $search_type === 'users') && !empty($users_results)): ?>
        <div class="results-section">
            <h2 class="section-title">
                Users
                <span class="result-count"><?php echo count($users_results); ?></span>
            </h2>
            <?php foreach ($users_results as $user): ?>
                <div class="result-item">
                    <div class="result-title">
                        <?php echo htmlspecialchars($user['name']); ?>
                        <?php if ($user['role'] === 'admin'): ?>
                            <span class="badge-tag">Admin</span>
                        <?php endif; ?>
                    </div>
                    <div class="result-subtitle"><?php echo htmlspecialchars($user['email']); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- No Results Message -->
    <?php if (empty($search_query) || (empty($groups_results) && empty($tasks_results) && empty($resources_results) && empty($users_results))): ?>
        <div class="no-results">
            <div class="no-results-icon">🔍</div>
            <?php if (empty($search_query)): ?>
                <h3>Enter a search term to get started</h3>
                <p>Search for study groups, tasks, resources, or users</p>
            <?php else: ?>
                <h3>No results found for "<?php echo htmlspecialchars($search_query); ?>"</h3>
                <p>Try different keywords or browse available groups</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
