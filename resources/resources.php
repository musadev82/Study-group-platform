<?php
session_start();
require_once '../config/db_config.php';
require_once '../includes/functions.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$page_title = 'Resources - Study Group Platform';

// Get filter parameter
$filter_group = intval($_GET['group'] ?? 0);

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

// Build query for resources
$query = "
    SELECT r.*, sg.name as group_name, u.name as uploaded_by
    FROM resources r
    INNER JOIN study_groups sg ON r.group_id = sg.id
    INNER JOIN users u ON r.user_id = u.id
    INNER JOIN group_members gm ON sg.id = gm.group_id
    WHERE gm.user_id = ?
";

$params = [$user_id];
$types = "i";

if ($filter_group > 0) {
    $query .= " AND r.group_id = ?";
    $params[] = $filter_group;
    $types .= "i";
}

$query .= " ORDER BY r.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$resources = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_resource'])) {
    $group_id = intval($_POST['group_id']);
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $resource_type = $_POST['resource_type'] ?? 'file';
    
    // Check if user is member of group
    if (isGroupMember($conn, $group_id, $user_id)) {
        if ($resource_type === 'link') {
            $url = sanitize($_POST['url'] ?? '');
            
            if (!empty($title) && !empty($url)) {
                $stmt = $conn->prepare("INSERT INTO resources (group_id, user_id, title, description, resource_type, url) VALUES (?, ?, ?, ?, 'link', ?)");
                $stmt->bind_param("iisss", $group_id, $user_id, $title, $description, $url);
                
                if ($stmt->execute()) {
                    redirectWithMessage('resources.php?group=' . $group_id, 'Link shared successfully!', 'success');
                }
            }
        } elseif ($resource_type === 'note') {
            $note_content = $_POST['note_content'] ?? '';
            
            if (!empty($title) && !empty($note_content)) {
                $stmt = $conn->prepare("INSERT INTO resources (group_id, user_id, title, description, resource_type, url) VALUES (?, ?, ?, ?, 'note', ?)");
                $stmt->bind_param("iisss", $group_id, $user_id, $title, $description, $note_content);
                
                if ($stmt->execute()) {
                    redirectWithMessage('resources.php?group=' . $group_id, 'Note created successfully!', 'success');
                }
            }
        } else {
            // File upload
            if (isset($_FILES['file']) && $_FILES['file']['error'] === 0) {
                $upload_result = uploadFile($_FILES['file'], 'uploads/resources/');
                
                if ($upload_result['success']) {
                    $stmt = $conn->prepare("INSERT INTO resources (group_id, user_id, title, description, resource_type, file_name, file_path, file_type, file_size) VALUES (?, ?, ?, ?, 'file', ?, ?, ?, ?)");
                    $stmt->bind_param("iisssssi", 
                        $group_id, $user_id, $title, $description, 
                        $upload_result['file_name'], $upload_result['file_path'], 
                        $upload_result['file_type'], $upload_result['file_size']
                    );
                    
                    if ($stmt->execute()) {
                        redirectWithMessage('resources.php?group=' . $group_id, 'File uploaded successfully!', 'success');
                    }
                }
            }
        }
    }
}

include '../includes/header.php';
?>

<style>
    :root {
        /* Fallback variables if header doesn't provide them */
        --primary: #4f46e5;
        --primary-dark: #4338ca;
        --secondary: #64748b;
        --success: #10b981;
        --danger: #ef4444;
        --surface: #ffffff;
        --background: #f8fafc;
        --border: #e2e8f0;
        --text: #1e293b;
        --text-muted: #64748b;
        --radius: 12px;
        --radius-sm: 8px;
        --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
        --shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
        --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
    }

    body {
        background-color: var(--background);
        color: var(--text);
    }

    /* --- Page Header --- */
    .resources-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        margin: 2rem 0;
        gap: 1.5rem;
        flex-wrap: wrap;
    }

    .header-content h1 {
        font-size: 2rem;
        font-weight: 800;
        color: var(--text);
        margin-bottom: 0.5rem;
        letter-spacing: -0.025em;
    }

    .header-content p {
        color: var(--text-muted);
        font-size: 1.1rem;
    }

    .btn-add {
        background-color: var(--primary);
        color: white;
        padding: 0.75rem 1.5rem;
        border-radius: var(--radius);
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        transition: all 0.2s;
        border: none;
        cursor: pointer;
        box-shadow: var(--shadow-sm);
    }

    .btn-add:hover {
        background-color: var(--primary-dark);
        transform: translateY(-1px);
        box-shadow: var(--shadow);
    }

    /* --- Filter Section --- */
    .filter-card {
        background: var(--surface);
        padding: 1rem 1.5rem;
        border-radius: var(--radius);
        border: 1px solid var(--border);
        margin-bottom: 2rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        box-shadow: var(--shadow-sm);
    }

    .filter-form {
        display: flex;
        align-items: center;
        gap: 1rem;
        width: 100%;
        flex-wrap: wrap;
    }

    .filter-label {
        font-weight: 600;
        color: var(--text);
        white-space: nowrap;
    }

    .filter-select {
        padding: 0.625rem 2.5rem 0.625rem 1rem;
        border: 1px solid var(--border);
        border-radius: var(--radius-sm);
        font-size: 0.95rem;
        background-color: #fff;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
        background-position: right 0.5rem center;
        background-repeat: no-repeat;
        background-size: 1.5em 1.5em;
        appearance: none;
        cursor: pointer;
        min-width: 250px;
        transition: border-color 0.2s;
    }

    .filter-select:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }

    .btn-clear {
        color: var(--text-muted);
        text-decoration: none;
        font-size: 0.9rem;
        font-weight: 500;
        padding: 0.5rem 1rem;
        border-radius: var(--radius-sm);
        transition: all 0.2s;
    }

    .btn-clear:hover {
        background-color: var(--background);
        color: var(--text);
    }

    /* --- Grid Layout --- */
    .resources-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 1.5rem;
        margin-bottom: 3rem;
    }

    /* --- Resource Card --- */
    .resource-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }

    .resource-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-lg);
        border-color: var(--primary);
    }

    /* Top colored accent line on hover */
    .resource-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 4px;
        background: var(--primary);
        transform: scaleX(0);
        transform-origin: left;
        transition: transform 0.3s ease;
    }

    .resource-card:hover::before {
        transform: scaleX(1);
    }

    .resource-icon-wrapper {
        width: 64px;
        height: 64px;
        background: var(--background);
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        margin-bottom: 1.25rem;
        transition: transform 0.3s ease;
    }

    .resource-card:hover .resource-icon-wrapper {
        transform: rotate(5deg) scale(1.1);
        background: #eef2ff; /* Light indigo tint */
    }

    .resource-content {
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .resource-title {
        font-size: 1.15rem;
        font-weight: 700;
        color: var(--text);
        margin: 0 0 0.5rem 0;
        line-height: 1.4;
    }

    .resource-desc {
        font-size: 0.925rem;
        color: var(--text-muted);
        line-height: 1.6;
        margin-bottom: 1.5rem;
        flex-grow: 1;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .resource-tags {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1rem;
        flex-wrap: wrap;
    }

    .badge {
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .badge-file { background: #e0f2fe; color: #0284c7; }
    .badge-link { background: #f3e8ff; color: #9333ea; }
    .badge-note { background: #fef3c7; color: #d97706; }
    
    .file-size {
        font-size: 0.75rem;
        color: var(--text-muted);
        background: var(--background);
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
    }

    .resource-footer {
        margin-top: auto;
        padding-top: 1rem;
        border-top: 1px solid var(--border);
        font-size: 0.8rem;
        color: var(--text-muted);
    }

    .meta-row {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 0.25rem;
    }

    .btn-action {
        display: block;
        width: 100%;
        text-align: center;
        padding: 0.625rem;
        background: var(--background);
        color: var(--text);
        border-radius: var(--radius-sm);
        font-weight: 600;
        font-size: 0.9rem;
        text-decoration: none;
        transition: all 0.2s;
        margin-top: 1rem;
        border: 1px solid transparent;
    }

    .btn-action:hover {
        background: var(--primary);
        color: white;
    }

    /* --- Empty State --- */
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        background: var(--surface);
        border-radius: var(--radius);
        border: 2px dashed var(--border);
    }

    .empty-icon {
        font-size: 4rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    /* --- Modal Styling --- */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0; top: 0;
        width: 100%; height: 100%;
        background-color: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(4px);
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .modal.active {
        display: flex;
        opacity: 1;
    }

    .modal-content {
        background-color: var(--surface);
        border-radius: 16px;
        width: 90%;
        max-width: 600px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        transform: translateY(20px);
        transition: transform 0.3s ease;
        padding: 0;
    }

    .modal.active .modal-content {
        transform: translateY(0);
    }

    .modal-header {
        padding: 1.5rem 2rem;
        border-bottom: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: var(--background);
    }

    .modal-header h2 {
        margin: 0;
        font-size: 1.25rem;
        color: var(--text);
    }

    .modal-close {
        background: transparent;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: var(--text-muted);
        transition: color 0.2s;
        width: 32px; height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
    }

    .modal-close:hover {
        background: rgba(0,0,0,0.05);
        color: var(--danger);
    }

    .modal-body {
        padding: 2rem;
    }

    /* Tabs */
    .tab-buttons {
        display: flex;
        background: var(--background);
        padding: 0.25rem;
        border-radius: var(--radius-sm);
        margin-bottom: 1.5rem;
        gap: 0.25rem;
    }

    .tab-button {
        flex: 1;
        padding: 0.625rem;
        border: none;
        background: transparent;
        color: var(--text-muted);
        font-weight: 600;
        font-size: 0.9rem;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.2s;
    }

    .tab-button.active {
        background: var(--surface);
        color: var(--primary);
        box-shadow: var(--shadow-sm);
    }

    .tab-button:hover:not(.active) {
        color: var(--text);
    }

    /* Forms */
    .form-group {
        margin-bottom: 1.25rem;
    }

    .form-label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
        font-size: 0.9rem;
        color: var(--text);
    }

    .form-control {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 1px solid var(--border);
        border-radius: var(--radius-sm);
        font-size: 1rem;
        transition: border-color 0.2s, box-shadow 0.2s;
        background: var(--surface);
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }

    .upload-section {
        display: none;
        animation: fadeIn 0.3s ease;
    }

    .upload-section.active {
        display: block;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(5px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .modal-footer {
        display: flex;
        gap: 1rem;
        margin-top: 2rem;
    }

    .btn-submit {
        flex: 1;
        padding: 0.75rem;
        background: var(--primary);
        color: white;
        border: none;
        border-radius: var(--radius-sm);
        font-weight: 600;
        cursor: pointer;
        transition: background 0.2s;
    }

    .btn-submit:hover {
        background: var(--primary-dark);
    }

    .btn-cancel {
        padding: 0.75rem 1.5rem;
        background: transparent;
        border: 1px solid var(--border);
        color: var(--text);
        border-radius: var(--radius-sm);
        font-weight: 600;
        cursor: pointer;
        transition: background 0.2s;
    }

    .btn-cancel:hover {
        background: var(--background);
    }

    /* Alerts */
    .alert {
        padding: 1rem;
        border-radius: var(--radius-sm);
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        font-weight: 500;
    }
    .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
    .alert-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

    @media (max-width: 640px) {
        .resources-grid { grid-template-columns: 1fr; }
        .filter-card { flex-direction: column; align-items: stretch; }
        .filter-select { min-width: 100%; }
        .resources-header { flex-direction: column; align-items: flex-start; gap: 1rem; }
        .btn-add { width: 100%; justify-content: center; }
    }
</style>

<?php $flash = getFlashMessage(); if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type'] === 'success' ? 'success' : 'danger'; ?>">
        <span><?php echo $flash['type'] === 'success' ? '✓' : '⚠️'; ?></span>
        <span><?php echo htmlspecialchars($flash['message']); ?></span>
    </div>
<?php endif; ?>

<div class="resources-header">
    <div class="header-content">
        <h1>Resources</h1>
        <p>Access study materials, notes, and shared links.</p>
    </div>
    <?php if (!empty($user_groups)): ?>
        <button onclick="openUploadModal()" class="btn-add">
            <span>+</span> New Resource
        </button>
    <?php endif; ?>
</div>

<div class="filter-card">
    <form method="GET" class="filter-form">
        <label class="filter-label">Filter by:</label>
        <select name="group" class="filter-select" onchange="this.form.submit()">
            <option value="0">All Study Groups</option>
            <?php foreach ($user_groups as $group): ?>
                <option value="<?php echo $group['id']; ?>" <?php echo $filter_group == $group['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($group['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($filter_group): ?>
            <a href="resources.php" class="btn-clear">Clear Filter</a>
        <?php endif; ?>
    </form>
</div>

<?php if (empty($resources)): ?>
    <div class="empty-state">
        <div class="empty-icon">📂</div>
        <h3>No resources found</h3>
        <p style="color: var(--text-muted); max-width: 400px; margin: 0 auto;">
            Share study materials with your group to get started. You can upload files, share links, or write notes.
        </p>
        <?php if (!empty($user_groups)): ?>
            <button onclick="openUploadModal()" class="btn-add" style="margin-top: 1.5rem;">Create First Resource</button>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="resources-grid">
        <?php foreach ($resources as $resource): ?>
            <div class="resource-card">
                <div class="resource-icon-wrapper">
                    <?php
                    if ($resource['resource_type'] === 'link') {
                        echo '🔗';
                    } elseif ($resource['resource_type'] === 'note') {
                        echo '📝';
                    } else {
                        $icons = [
                            'pdf' => '📄', 'doc' => '📝', 'docx' => '📝',
                            'jpg' => '🖼️', 'jpeg' => '🖼️', 'png' => '🖼️',
                            'mp4' => '🎥', 'mp3' => '🎵', 'zip' => '📦', 'ppt' => '📊', 'pptx' => '📊'
                        ];
                        echo $icons[$resource['file_type']] ?? '📄';
                    }
                    ?>
                </div>
                
                <div class="resource-content">
                    <div class="resource-tags">
                        <span class="badge badge-<?php echo $resource['resource_type']; ?>">
                            <?php echo ucfirst($resource['resource_type']); ?>
                        </span>
                        <?php if ($resource['resource_type'] === 'file' && $resource['file_size']): ?>
                            <span class="file-size"><?php echo formatFileSize($resource['file_size']); ?></span>
                        <?php endif; ?>
                    </div>

                    <h3 class="resource-title"><?php echo htmlspecialchars($resource['title']); ?></h3>
                    
                    <div class="resource-desc">
                        <?php echo !empty($resource['description']) ? htmlspecialchars($resource['description']) : 'No description provided.'; ?>
                    </div>
                    
                    <div class="resource-footer">
                        <div class="meta-row">
                            <span style="opacity: 0.7;">📚</span> <?php echo htmlspecialchars($resource['group_name']); ?>
                        </div>
                        <div class="meta-row">
                            <span style="opacity: 0.7;">👤</span> <?php echo htmlspecialchars($resource['uploaded_by']); ?>
                        </div>
                        <div class="meta-row">
                            <span style="opacity: 0.7;">📅</span> <?php echo formatDate($resource['created_at']); ?>
                        </div>
                    </div>

                    <?php if ($resource['resource_type'] === 'link' || $resource['resource_type'] === 'note'): ?>
                        <a href="#" onclick="viewResource(<?php echo $resource['id']; ?>, '<?php echo $resource['resource_type']; ?>', '<?php echo htmlspecialchars($resource['url'], ENT_QUOTES); ?>')" class="btn-action">
                            View Content
                        </a>
                    <?php else: ?>
                        <a href="<?php echo htmlspecialchars($resource['file_path']); ?>" download class="btn-action">
                            Download File
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div id="uploadModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Add New Resource</h2>
            <button class="modal-close" onclick="closeUploadModal()">×</button>
        </div>
        
        <div class="modal-body">
            <div class="tab-buttons">
                <button class="tab-button active" onclick="switchUploadTab('file')">📄 Upload File</button>
                <button class="tab-button" onclick="switchUploadTab('link')">🔗 Share Link</button>
                <button class="tab-button" onclick="switchUploadTab('note')">📝 Create Note</button>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label class="form-label" for="group_select">Select Group *</label>
                    <select class="form-control" name="group_id" id="group_select" required>
                        <option value="">Choose a group...</option>
                        <?php foreach ($user_groups as $group): ?>
                            <option value="<?php echo $group['id']; ?>" <?php echo $filter_group == $group['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($group['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="title">Title *</label>
                    <input type="text" class="form-control" name="title" id="title" placeholder="e.g., Chapter 4 Summary" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="description">Description</label>
                    <textarea class="form-control" name="description" id="description" rows="3" placeholder="Optional details..."></textarea>
                </div>
                
                <div id="file-section" class="upload-section active">
                    <input type="hidden" name="resource_type" value="file">
                    <div class="form-group">
                        <label class="form-label" for="file">Choose File *</label>
                        <input type="file" class="form-control" name="file" id="file" style="padding: 0.5rem;">
                        <p class="text-muted" style="font-size: 0.8rem; margin-top: 0.5rem;">
                            Max size: 10MB. Formats: PDF, DOC, Images, ZIP
                        </p>
                    </div>
                </div>
                
                <div id="link-section" class="upload-section">
                    <input type="hidden" name="resource_type" value="link">
                    <div class="form-group">
                        <label class="form-label" for="url">URL *</label>
                        <input type="url" class="form-control" name="url" id="url" placeholder="https://example.com">
                    </div>
                </div>
                
                <div id="note-section" class="upload-section">
                    <input type="hidden" name="resource_type" value="note">
                    <div class="form-group">
                        <label class="form-label" for="note_content">Content *</label>
                        <textarea class="form-control" name="note_content" id="note_content" rows="6" placeholder="Type your notes here..."></textarea>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" onclick="closeUploadModal()" class="btn-cancel">Cancel</button>
                    <button type="submit" name="upload_resource" class="btn-submit">Add Resource</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openUploadModal() {
        const modal = document.getElementById('uploadModal');
        modal.classList.add('active');
        document.body.style.overflow = 'hidden'; // Prevent scrolling
    }

    function closeUploadModal() {
        const modal = document.getElementById('uploadModal');
        modal.classList.remove('active');
        document.body.style.overflow = ''; // Restore scrolling
    }

    function switchUploadTab(type) {
        // Update tabs
        document.querySelectorAll('.tab-button').forEach(btn => btn.classList.remove('active'));
        event.currentTarget.classList.add('active'); // Use currentTarget to ensure button is selected
        
        // Hide all sections
        document.querySelectorAll('.upload-section').forEach(section => section.classList.remove('active'));
        
        // Show selected section
        const activeSection = document.getElementById(type + '-section');
        if(activeSection) activeSection.classList.add('active');
        
        // Update hidden inputs to ensure only the active type is submitted or processed logic
        // (Though the PHP handles this via the hidden inputs inside the sections)
        document.querySelectorAll('.upload-section input[name="resource_type"]').forEach(input => {
            input.disabled = input.value !== type;
        });
    }

    function viewResource(id, type, content) {
        if (type === 'link') {
            window.open(content, '_blank');
        } else if (type === 'note') {
            // A more modern alert could be implemented here, but standard alert works for now
            alert('Note Content:\n\n' + content); 
        }
    }

    // Close modal on outside click
    document.getElementById('uploadModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeUploadModal();
        }
    });

    // Close on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeUploadModal();
        }
    });
</script>

<?php include '../includes/footer.php'; ?>