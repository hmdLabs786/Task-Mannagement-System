<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) exit;

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'mark_all') {
    $conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = '$user_id'");
} elseif ($action === 'mark_single') {
    $notif_id = $_POST['notif_id'];
    $conn->query("UPDATE notifications SET is_read = 1 WHERE id = '$notif_id' AND user_id = '$user_id'");
}
echo "success";
?>