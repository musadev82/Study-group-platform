<?php
session_start();
require_once '../config/db_config.php';
require_once 'functions.php';

requireLogin();

$group_id = intval($_GET['group_id'] ?? 0);
$user_id = $_SESSION['user_id'];

// Check if user is member of the group
if (!isGroupMember($conn, $group_id, $user_id)) {
    echo json_encode([]);
    exit();
}

// Get group members
$stmt = $conn->prepare("
    SELECT u.id, u.name
    FROM users u
    INNER JOIN group_members gm ON u.id = gm.user_id
    WHERE gm.group_id = ?
    ORDER BY u.name ASC
");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$members = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

header('Content-Type: application/json');
echo json_encode($members);
