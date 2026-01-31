<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$role = $_SESSION['role'];

// Fetch User Details
$user = $conn->query("SELECT * FROM users WHERE id = '$user_id'")->fetch_assoc();

// --- TASK STATISTICS LOGIC ---
if ($role === 'Admin' || $role === 'Manager') {
    // Stats for all tasks in the system
    $total_query = "SELECT COUNT(*) as count FROM tasks";
    $pending_query = "SELECT COUNT(*) as count FROM tasks WHERE status = 'Pending'";
    $progress_query = "SELECT COUNT(*) as count FROM tasks WHERE status = 'In Progress'";
    $completed_query = "SELECT COUNT(*) as count FROM tasks WHERE status = 'Completed'";
} else {
    // Stats only for tasks assigned to this Intern
    $total_query = "SELECT COUNT(*) as count FROM tasks WHERE assigned_to = '$user_id'";
    $pending_query = "SELECT COUNT(*) as count FROM tasks WHERE assigned_to = '$user_id' AND status = 'Pending'";
    $progress_query = "SELECT COUNT(*) as count FROM tasks WHERE assigned_to = '$user_id' AND status = 'In Progress'";
    $completed_query = "SELECT COUNT(*) as count FROM tasks WHERE assigned_to = '$user_id' AND status = 'Completed'";
}

$total = $conn->query($total_query)->fetch_assoc()['count'];
$pending = $conn->query($pending_query)->fetch_assoc()['count'];
$progress = $conn->query($progress_query)->fetch_assoc()['count'];
$completed = $conn->query($completed_query)->fetch_assoc()['count'];

// Calculate Completion Percentage
$percent = ($total > 0) ? round(($completed / $total) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TMS | My Profile</title>
    <link href="https://fonts.googleapis.com/css?family=Nunito:400,600,700" rel="stylesheet">
    <style>
        body { font-family: "Nunito", sans-serif; background-color: #f4f1ee; margin: 0; display: flex; }
        .sidebar { width: 250px; height: 100vh; background: #55311c; color: #fff; position: fixed; padding: 20px; box-sizing: border-box; }
        .sidebar nav a { display: block; color: #f4f1ee; text-decoration: none; padding: 12px 0; }
        .main-content { margin-left: 280px; padding: 40px; width: 100%; }
        
        .profile-container { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; max-width: 1000px; }
        .card { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .card h2 { color: #55311c; border-bottom: 2px solid #f4f1ee; padding-bottom: 10px; margin-top: 0; }
        
        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 20px; }
        .stat-box { padding: 15px; border-radius: 8px; text-align: center; color: white; }
        .stat-pending { background: #8c7569; }
        .stat-progress { background: #5bc0de; }
        .stat-completed { background: #5cb85c; }
        .stat-total { background: #55311c; }
        .stat-number { font-size: 24px; font-weight: bold; display: block; }
        .stat-label { font-size: 12px; opacity: 0.9; text-transform: uppercase; }

        /* Progress Bar */
        .progress-container { margin-top: 20px; background: #eee; border-radius: 10px; height: 20px; overflow: hidden; }
        .progress-bar { background: #5cb85c; height: 100%; transition: width 0.5s ease; }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>TMS</h2>
    <p>Welcome, <strong><?php echo htmlspecialchars($username); ?></strong></p>
    <p style="font-size: 12px; opacity: 0.8;">Role: <?php echo $role; ?></p>
    <hr style="border:0; border-top:1px solid rgba(255,255,255,0.1); margin:15px 0;">
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <?php if($role === 'Admin'): ?><a href="manage_users.php">Manage Users</a><?php endif; ?>
        <a href="profile.php" style="font-weight:bold;">My Profile</a>
        <a href="logout.php" style="color: #ffbaba;">Logout</a>
    </nav>
</div>

<div class="main-content">
    <h1>Account Overview</h1>
    <div class="profile-container">
        <div class="card">
            <h2>Personal Info</h2>
            <p><strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
            <p><strong>Account Role:</strong> <?php echo $role; ?></p>
        </div>

        <div class="card">
            <h2>Task Statistics</h2>
            <div class="stats-grid">
                <div class="stat-box stat-total">
                    <span class="stat-number"><?php echo $total; ?></span>
                    <span class="stat-label">Total</span>
                </div>
                <div class="stat-box stat-pending">
                    <span class="stat-number"><?php echo $pending; ?></span>
                    <span class="stat-label">Pending</span>
                </div>
                <div class="stat-box stat-progress">
                    <span class="stat-number"><?php echo $progress; ?></span>
                    <span class="stat-label">In Progress</span>
                </div>
                <div class="stat-box stat-completed">
                    <span class="stat-number"><?php echo $completed; ?></span>
                    <span class="stat-label">Completed</span>
                </div>
            </div>
            
            <p style="margin-top: 20px; margin-bottom: 5px;"><strong>Overall Completion: <?php echo $percent; ?>%</strong></p>
            <div class="progress-container">
                <div class="progress-bar" style="width: <?php echo $percent; ?>%"></div>
            </div>
        </div>
    </div>
</div>

</body>
</html>