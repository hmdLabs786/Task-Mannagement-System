<?php
session_start();

// --- PREVENT BROWSER CACHING ---
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once 'config/db.php';

// Protect the page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$role = $_SESSION['role'];

// Universal Query
$base_sql = "SELECT tasks.*, users.username as assignee 
             FROM tasks 
             LEFT JOIN users ON tasks.assigned_to = users.id";

if ($role === 'Admin' || $role === 'Manager') {
    $sql = $base_sql . " ORDER BY tasks.created_at DESC";
} else {
    $sql = $base_sql . " WHERE tasks.assigned_to = '$user_id' ORDER BY tasks.created_at DESC";
}

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TMS | Dashboard</title>
    <link href="https://fonts.googleapis.com/css?family=Nunito:400,600,700" rel="stylesheet">
    <style>
        body { font-family: "Nunito", sans-serif; background-color: #f4f1ee; margin: 0; display: flex; }

        /* Sidebar */
        .sidebar { width: 250px; height: 100vh; background: #55311c; color: #fff; position: fixed; padding: 20px; box-sizing: border-box; }
        .sidebar h2 { font-size: 24px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 10px; }
        .sidebar nav a { display: block; color: #f4f1ee; text-decoration: none; padding: 12px 0; transition: 0.3s; }
        .sidebar nav a:hover { color: #fff; padding-left: 10px; }

        /* Main Content */
        .main-content { margin-left: 250px; padding: 40px; width: calc(100% - 250px); box-sizing: border-box; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; position: relative; }
        .header h1 { color: #55311c; margin: 0; }

        /* Notification UI */
        .notification-area { position: relative; }
        .notification-bell { cursor: pointer; font-size: 22px; position: relative; }
        .bell-count { position: absolute; top: -5px; right: -5px; background: #d9534f; color: white; font-size: 10px; padding: 2px 6px; border-radius: 50%; border: 2px solid #f4f1ee; }
        
        .notif-dropdown { 
            position: absolute; right: 0; top: 40px; width: 300px; background: white; 
            border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); z-index: 1000; padding: 15px; 
            display: none; border: 1px solid #eee;
        }
        .notif-dropdown h4 { margin: 0 0 10px 0; color: #55311c; border-bottom: 1px solid #f4f1ee; padding-bottom: 5px; }
/* Styling for Read/Unread */
.notif-item { 
    font-size: 13px; padding: 10px; border-bottom: 1px solid #f9f9f9; 
    cursor: pointer; transition: background 0.2s;
}
.notif-item:hover { background: #fcfaf9; }
.notif-item.unread { font-weight: bold; color: #000; } /* Unread = Bold/Dark */
.notif-item.read { font-weight: normal; color: #999; } /* Read = Normal/Light */

.notif-header { 
    display: flex; justify-content: space-between; align-items: center; 
    border-bottom: 1px solid #f4f1ee; padding-bottom: 5px; margin-bottom: 10px; 
}
.btn-mark-all { 
    font-size: 11px; color: #8c7569; cursor: pointer; text-decoration: underline; 
}

        /* Task Cards */
        .task-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        .task-card { 
            background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); 
            border-left: 5px solid #8c7569; cursor: pointer; transition: 0.3s; 
        }
        .task-card:hover { transform: translateY(-8px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        .task-card h3 { margin-top: 0; color: #55311c; }
        
        .status-badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: bold; margin-bottom: 10px; }
        .status-pending { background: #ffeeba; color: #856404; }
        .status-progress { background: #b8daff; color: #004085; }
        .status-completed { background: #c3e6cb; color: #155724; }

        .add-task-btn { background: #55311c; color: white; padding: 12px 25px; border: none; border-radius: 5px; cursor: pointer; margin-bottom: 20px; font-weight: bold; }

        /* Modal */
        .modal-overlay { 
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            background: rgba(0,0,0,0.6); z-index: 2000; justify-content: center; align-items: center; 
        }
        .task-modal { background: white; padding: 30px; border-radius: 12px; width: 90%; max-width: 500px; position: relative; }
        .close-modal { position: absolute; top: 15px; right: 15px; cursor: pointer; font-size: 24px; color: #999; }
        .modal-actions { margin-top: 20px; display: flex; gap: 10px; border-top: 1px solid #eee; padding-top: 20px; }
        .btn-delete { background: #d9534f; color: white; border: none; padding: 10px 15px; border-radius: 5px; cursor: pointer; }
        
        select { width: 100%; padding: 10px; margin-top: 5px; border-radius: 5px; border: 1px solid #ddd; }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>TMS</h2>
    <p>Welcome, <strong><?php echo htmlspecialchars($username); ?></strong></p>
    <p style="font-size: 12px; opacity: 0.8;">Role: <?php echo $role; ?></p>
    <hr style="border: 0; border-top: 1px solid rgba(255,255,255,0.1); margin: 15px 0;">
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <?php if($role === 'Admin'): ?> <a href="manage_users.php">Manage Users</a> <?php endif; ?>
        <?php if($role === 'Admin' || $role === 'Manager'): ?> <a href="create_task.php">Create Task</a> <?php endif; ?>
        <a href="profile.php">My Profile</a>
        <a href="logout.php" style="color: #ffbaba; margin-top: 20px;">Logout</a>
    </nav>
</div>

<div class="main-content">
    <div class="header">
        <h1>Overview</h1>
        <div class="notification-area">
            <?php
            $n_query = "SELECT COUNT(*) as unread FROM notifications WHERE user_id = '$user_id' AND is_read = 0";
            $unread_res = $conn->query($n_query);
            $unread_count = ($unread_res) ? $unread_res->fetch_assoc()['unread'] : 0;
            ?>
            <div class="notification-bell" onclick="toggleNotifs()">
                🔔 <span class="bell-count" id="notifCount"><?php echo $unread_count; ?></span>
            </div>
            <div id="notifDropdown" class="notif-dropdown">
    <div class="notif-header">
        <h4>Notifications</h4>
        <span class="btn-mark-all" onclick="markAllRead()">Mark all as read</span>
    </div>
    <div id="notifList">
        <?php
        $notifs = $conn->query("SELECT * FROM notifications WHERE user_id = '$user_id' ORDER BY created_at DESC LIMIT 10");
        if ($notifs && $notifs->num_rows > 0) {
            while($n = $notifs->fetch_assoc()) {
                $statusClass = $n['is_read'] ? 'read' : 'unread';
                echo "<div class='notif-item $statusClass' onclick='markSingleRead({$n['id']}, this)'>
                        " . htmlspecialchars($n['message']) . "
                      </div>";
            }
        } else {
            echo "<p style='font-size:12px; color: #999; text-align:center;'>No notifications</p>";
        }
        ?>
    </div>
</div>
        </div>
    </div>

    <?php if($role !== 'Intern'): ?>
        <button class="add-task-btn" onclick="location.href='create_task.php'">+ Create New Task</button>
    <?php endif; ?>

    <div class="task-grid">
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <div class="task-card" onclick='openTaskModal(<?php echo json_encode($row); ?>)'>
                    <span class="status-badge status-<?php echo strtolower(str_replace(' ', '', $row['status'])); ?>">
                        <?php echo $row['status']; ?>
                    </span>
                    <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                    <p style="color: #666; font-size: 14px;"><?php echo htmlspecialchars(substr($row['description'], 0, 80)); ?>...</p>
                    <p style="font-size: 12px; color: #8c7569;"><strong>Deadline:</strong> <?php echo date('M d, Y', strtotime($row['deadline'])); ?></p>
                    <p style="font-size: 13px;"><strong>Assigned to:</strong> <?php echo htmlspecialchars($row['assignee'] ?? 'Unassigned'); ?></p>               
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No tasks found.</p>
        <?php endif; ?>
    </div>
</div>

<div class="modal-overlay" id="modalOverlay">
    <div class="task-modal">
        <span class="close-modal" onclick="closeTaskModal()">&times;</span>
        <h2 id="m-title" style="color:#55311c; margin-bottom:10px;"></h2>
        <p id="m-desc" style="color:#666; line-height:1.6;"></p>
        <hr style="border:0; border-top:1px solid #eee; margin:20px 0;">
        <p><strong>Deadline:</strong> <span id="m-deadline"></span></p>
        <p><strong>Assigned To:</strong> <span id="m-assignee"></span></p>
        
        <div style="margin-top:15px;">
            <label style="font-weight:bold; color:#8c7569;">Update Status:</label>
            <select id="m-status" onchange="updateStatus()">
                <option value="Pending">Pending</option>
                <option value="In Progress">In Progress</option>
                <option value="Completed">Completed</option>
            </select>
        </div>

        <div class="modal-actions" id="adminActions">
            <button class="btn-delete" onclick="deleteTask()">Delete Task</button>
        </div>
    </div>
</div>

<script>
    let currentTaskId = null;

    function toggleNotifs() {
        const dropdown = document.getElementById('notifDropdown');
        dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
    }

    // Close notification dropdown when clicking outside
    window.onclick = function(event) {
        if (!event.target.matches('.notification-bell')) {
            document.getElementById('notifDropdown').style.display = 'none';
        }
    }

    function openTaskModal(task) {
        currentTaskId = task.id;
        document.getElementById('m-title').innerText = task.title;
        document.getElementById('m-desc').innerText = task.description;
        document.getElementById('m-deadline').innerText = task.deadline;
        document.getElementById('m-assignee').innerText = task.assignee || 'Unassigned';
        document.getElementById('m-status').value = task.status;
        
        const userRole = "<?php echo $role; ?>";
        
        // Logic: Admin CANNOT change status, but can DELETE.
        // Manager can do BOTH. Intern can only change STATUS.
        document.getElementById('m-status').disabled = (userRole === 'Admin');
        document.getElementById('adminActions').style.display = (userRole === 'Admin' || userRole === 'Manager') ? 'block' : 'none';

        document.getElementById('modalOverlay').style.display = 'flex';
    }

    function closeTaskModal() {
        document.getElementById('modalOverlay').style.display = 'none';
    }

    function updateStatus() {
        const status = document.getElementById('m-status').value;
        fetch('update_task.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `task_id=${currentTaskId}&status=${status}&action=update_status`
        }).then(() => location.reload());
    }

    function deleteTask() {
        if(confirm('Are you sure you want to delete this task?')) {
            fetch('update_task.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `task_id=${currentTaskId}&action=delete`
            }).then(() => location.reload());
        }
    }
    function markAllRead() {
    fetch('mark_notifications.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=mark_all'
    }).then(() => {
        // Update UI: Remove red badge and change all items to "read" style
        document.getElementById('notifCount').innerText = '0';
        document.querySelectorAll('.notif-item').forEach(item => {
            item.classList.remove('unread');
            item.classList.add('read');
        });
    });
}

function markSingleRead(id, element) {
    if (element.classList.contains('read')) return; // Already read

    fetch('mark_notifications.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=mark_single&notif_id=${id}`
    }).then(() => {
        element.classList.remove('unread');
        element.classList.add('read');
        
        // Update the bell count badge
        let countObj = document.getElementById('notifCount');
        let currentCount = parseInt(countObj.innerText);
        if (currentCount > 0) countObj.innerText = currentCount - 1;
    });
}
</script>
</body>
</html>