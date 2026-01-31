<?php
session_start();
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['user_id'])) {
    $task_id = $_POST['task_id'];
    $action = $_POST['action'];

    if ($action == 'update_status') {
        $new_status = $_POST['status'];
        $sql = "UPDATE tasks SET status = '$new_status' WHERE id = '$task_id'";
        // If intern, check if they own the task
        if($_SESSION['role'] == 'Intern') {
            $sql .= " AND assigned_to = '".$_SESSION['user_id']."'";
        }
        $conn->query($sql);
    } 
    
    if ($action == 'delete' && ($_SESSION['role'] == 'Admin' || $_SESSION['role'] == 'Manager')) {
        $conn->query("DELETE FROM tasks WHERE id = '$task_id'");
    }
    echo "success";
}
?>