<?php
session_start();
require_once '../../config/db_config.php';
require_once '../../includes/functions.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$page_title = 'Create Group - Study Group Platform';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $max_members = intval($_POST['max_members'] ?? 10);
    
    // Validation
    if (empty($name)) {
        $error = 'Group name is required';
    } elseif (strlen($name) < 3) {
        $error = 'Group name must be at least 3 characters';
    } elseif ($max_members < 2 || $max_members > 50) {
        $error = 'Maximum members must be between 2 and 50';
    } else {
        // Create group
        $stmt = $conn->prepare("INSERT INTO study_groups (name, description, subject, creator_id, max_members) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssii", $name, $description, $subject, $user_id, $max_members);
        
        if ($stmt->execute()) {
            $group_id = $stmt->insert_id;
            
            // Add creator as admin member
            $stmt = $conn->prepare("INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, 'admin')");
            $stmt->bind_param("ii", $group_id, $user_id);
            $stmt->execute();
            
            redirectWithMessage('view_group.php?id=' . $group_id, 'Group created successfully!', 'success');
        } else {
            $error = 'Failed to create group. Please try again.';
        }
    }
}

include '../../includes/header.php';
?>

<style>
    .create-form-container {
        max-width: 700px;
        margin: 40px auto;
    }
    
    .form-card {
        background: var(--surface);
        border-radius: var(--radius);
        padding: 40px;
        box-shadow: var(--shadow);
    }
    
    .form-header {
        text-align: center;
        margin-bottom: 32px;
    }
    
    .form-icon {
        font-size: 3rem;
        margin-bottom: 16px;
    }
</style>

<div class="create-form-container">
    <div class="form-card">
        <div class="form-header">
            <div class="form-icon">📚</div>
            <h1 style="font-size: 2rem; font-weight: 700; margin-bottom: 8px;">Create Study Group</h1>
            <p class="text-muted">Start your own collaborative learning community</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <span>⚠️</span>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label class="form-label" for="name">Group Name *</label>
                <input 
                    type="text" 
                    class="form-control" 
                    id="name" 
                    name="name" 
                    placeholder="e.g., Computer Science Study Group"
                    value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="subject">Subject/Topic</label>
                <input 
                    type="text" 
                    class="form-control" 
                    id="subject" 
                    name="subject" 
                    placeholder="e.g., Computer Science, Mathematics, Physics"
                    value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>"
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="description">Description</label>
                <textarea 
                    class="form-control" 
                    id="description" 
                    name="description" 
                    rows="5"
                    placeholder="Describe the purpose and goals of your study group..."
                ><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="max_members">Maximum Members</label>
                <input 
                    type="number" 
                    class="form-control" 
                    id="max_members" 
                    name="max_members" 
                    min="2" 
                    max="50"
                    value="<?php echo htmlspecialchars($_POST['max_members'] ?? '10'); ?>"
                    required
                >
                <p class="text-muted" style="font-size: 0.85rem; margin-top: 6px;">Set the maximum number of members (2-50)</p>
            </div>

            <div style="display: flex; gap: 12px; margin-top: 24px;">
                <button type="submit" class="btn btn-primary" style="flex: 1;">Create Group</button>
                <a href="groups.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
