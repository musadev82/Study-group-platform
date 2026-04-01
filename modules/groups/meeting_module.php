<?php
// Meeting Module - Included in view_group.php
// $group_id, $user_id, and $is_admin should be defined in parent file

// Get meetings for this group
$stmt = $conn->prepare("
    SELECT m.*, u.name as created_by_name
    FROM meetings m
    INNER JOIN users u ON m.created_by = u.id
    WHERE m.group_id = ?
    ORDER BY m.scheduled_at DESC
");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$meetings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Handle create meeting
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_meeting']) && $is_admin) {
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $meeting_link = sanitize($_POST['meeting_link'] ?? '');
    $scheduled_at = $_POST['scheduled_at'] ?? '';
    $duration = intval($_POST['duration'] ?? 60);
    
    if (!empty($title) && !empty($scheduled_at)) {
        $stmt = $conn->prepare("INSERT INTO meetings (group_id, title, description, meeting_link, scheduled_at, duration, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssii", $group_id, $title, $description, $meeting_link, $scheduled_at, $duration, $user_id);
        
        if ($stmt->execute()) {
            header('Location: view_group.php?id=' . $group_id);
            exit();
        }
    }
}

// Separate upcoming and past meetings
$upcoming = [];
$past = [];
$now = date('Y-m-d H:i:s');

foreach ($meetings as $meeting) {
    if ($meeting['scheduled_at'] >= $now && $meeting['status'] !== 'cancelled') {
        $upcoming[] = $meeting;
    } else {
        $past[] = $meeting;
    }
}
?>

<style>
    .meetings-section {
        display: grid;
        gap: 24px;
    }
    
    .meeting-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 24px;
        box-shadow: var(--shadow-sm);
        transition: var(--transition);
    }
    
    .meeting-card:hover {
        box-shadow: var(--shadow);
    }
    
    .meeting-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 16px;
    }
    
    .meeting-title {
        font-size: 1.25rem;
        font-weight: 700;
        margin-bottom: 8px;
    }
    
    .meeting-datetime {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--text-muted);
        font-size: 0.95rem;
        margin-bottom: 12px;
    }
    
    .meeting-actions {
        display: flex;
        gap: 8px;
        margin-top: 16px;
    }
    
    .create-meeting-form {
        background: var(--light);
        padding: 24px;
        border-radius: var(--radius);
        margin-bottom: 24px;
        display: none;
    }
    
    .create-meeting-form.active {
        display: block;
    }
</style>

<div class="meetings-section">
    <?php if ($is_admin): ?>
        <div style="margin-bottom: 24px;">
            <button onclick="toggleMeetingForm()" class="btn btn-primary" id="toggleMeetingBtn">+ Schedule Meeting</button>
        </div>
        
        <div class="card create-meeting-form" id="meetingForm">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="margin: 0;">📅 Schedule New Meeting</h3>
                <button type="button" onclick="toggleMeetingForm()" class="btn btn-outline" style="padding: 8px 16px;">Cancel</button>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label" for="meeting_title">Meeting Title *</label>
                    <input 
                        type="text" 
                        class="form-control" 
                        id="meeting_title" 
                        name="title" 
                        placeholder="e.g., Weekly Study Session"
                        required
                    >
                </div>

                <div class="form-group">
                    <label class="form-label" for="meeting_description">Description</label>
                    <textarea 
                        class="form-control" 
                        id="meeting_description" 
                        name="description" 
                        rows="3"
                        placeholder="What will you discuss?"
                    ></textarea>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="form-group">
                        <label class="form-label" for="scheduled_at">Date & Time *</label>
                        <input 
                            type="datetime-local" 
                            class="form-control" 
                            id="scheduled_at" 
                            name="scheduled_at" 
                            min="<?php echo date('Y-m-d\TH:i'); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="duration">Duration (minutes)</label>
                        <input 
                            type="number" 
                            class="form-control" 
                            id="duration" 
                            name="duration" 
                            value="60"
                            min="15"
                            max="300"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="meeting_link">Meeting Link (Zoom, Google Meet, etc.)</label>
                    <input 
                        type="url" 
                        class="form-control" 
                        id="meeting_link" 
                        name="meeting_link" 
                        placeholder="https://zoom.us/j/..."
                    >
                </div>

                <button type="submit" name="create_meeting" class="btn btn-primary">Schedule Meeting</button>
            </form>
        </div>
    <?php endif; ?>

    <!-- Upcoming Meetings -->
    <div class="card">
        <h3 style="margin-bottom: 20px;">🎥 Upcoming Meetings (<?php echo count($upcoming); ?>)</h3>
        
        <?php if (empty($upcoming)): ?>
            <div style="text-align: center; padding: 40px; color: var(--text-muted);">
                <div style="font-size: 3rem; margin-bottom: 16px;">📅</div>
                <p>No upcoming meetings scheduled</p>
            </div>
        <?php else: ?>
            <?php foreach ($upcoming as $meeting): ?>
                <div class="meeting-card">
                    <div class="meeting-header">
                        <div style="flex: 1;">
                            <h4 class="meeting-title"><?php echo htmlspecialchars($meeting['title']); ?></h4>
                            <div class="meeting-datetime">
                                <span>📅</span>
                                <span><?php echo formatDateTime($meeting['scheduled_at']); ?></span>
                                <span>•</span>
                                <span>⏱️ <?php echo $meeting['duration']; ?> minutes</span>
                            </div>
                        </div>
                        <?php echo getStatusBadge($meeting['status']); ?>
                    </div>
                    
                    <?php if ($meeting['description']): ?>
                        <p style="color: var(--text-muted); margin-bottom: 12px;">
                            <?php echo nl2br(htmlspecialchars($meeting['description'])); ?>
                        </p>
                    <?php endif; ?>
                    
                    <div style="font-size: 0.9rem; color: var(--text-muted);">
                        Scheduled by <?php echo htmlspecialchars($meeting['created_by_name']); ?>
                    </div>
                    
                    <?php if ($meeting['meeting_link']): ?>
                        <div class="meeting-actions">
                            <a href="<?php echo htmlspecialchars($meeting['meeting_link']); ?>" target="_blank" class="btn btn-primary">
                                🎥 Join Meeting
                            </a>
                            <button onclick="copyLink('<?php echo htmlspecialchars($meeting['meeting_link']); ?>')" class="btn btn-outline">
                                📋 Copy Link
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Past Meetings -->
    <?php if (!empty($past)): ?>
        <div class="card">
            <h3 style="margin-bottom: 20px;">📋 Past Meetings</h3>
            <?php foreach (array_slice($past, 0, 5) as $meeting): ?>
                <div class="meeting-card" style="opacity: 0.7;">
                    <div class="meeting-header">
                        <div style="flex: 1;">
                            <h4 class="meeting-title"><?php echo htmlspecialchars($meeting['title']); ?></h4>
                            <div class="meeting-datetime">
                                <span>📅</span>
                                <span><?php echo formatDateTime($meeting['scheduled_at']); ?></span>
                            </div>
                        </div>
                        <?php echo getStatusBadge($meeting['status']); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function copyLink(link) {
    navigator.clipboard.writeText(link).then(() => {
        alert('Meeting link copied to clipboard!');
    });
}

function toggleMeetingForm() {
    const form = document.getElementById('meetingForm');
    const btn = document.getElementById('toggleMeetingBtn');
    
    if (form.classList.contains('active')) {
        form.classList.remove('active');
        btn.textContent = '+ Schedule Meeting';
    } else {
        form.classList.add('active');
        btn.textContent = 'Hide Form';
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}
</script>
