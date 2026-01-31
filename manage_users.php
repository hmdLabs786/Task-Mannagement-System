<?php
session_start();
require_once 'config/db.php';

// Fix: Define $role from session
$role = $_SESSION['role'] ?? '';
$username = $_SESSION['username'] ?? 'User';
$role = $_SESSION['role'] ?? 'Guest';

if (!isset($_SESSION['user_id']) || $role !== 'Admin') {
    header("Location: dashboard.php");
    exit();
}

$message = "";

// --- PAGINATION LOGIC ---
$limit = 10; // Entries per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

$total_results = $conn->query("SELECT COUNT(*) as id FROM users")->fetch_assoc()['id'];
$total_pages = ceil($total_results / $limit);

// --- DELETE LOGIC ---
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM users WHERE id = $id");
    header("Location: manage_users.php?msg=deleted");
    exit();
}

if(isset($_GET['msg']) && $_GET['msg'] == 'deleted') $message = "<div class='alert success'>User deleted successfully!</div>";

// --- CREATE LOGIC ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_user'])) {
    $name = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $user_role = $_POST['role'];
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $checkEmail = $conn->query("SELECT id FROM users WHERE email = '$email'");
    if ($checkEmail->num_rows > 0) {
        $message = "<div class='alert error'>Email already exists!</div>";
    } else {
        $sql = "INSERT INTO users (username, email, password, role) VALUES ('$name', '$email', '$pass', '$user_role')";
        if ($conn->query($sql)) {
            $message = "<div class='alert success'>User added successfully!</div>";
        }
    }
}

// Fetch users with LIMIT
$users = $conn->query("SELECT id, username, email, role FROM users ORDER BY id DESC LIMIT $start, $limit");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TMS | Manage Users</title>
    <link href="https://fonts.googleapis.com/css?family=Nunito:400,600,700" rel="stylesheet">
    <style>
        body { font-family: "Nunito", sans-serif; background-color: #f4f1ee; margin: 0; display: flex; }
        .sidebar {
    width: 250px;
    height: 100vh;
    background: #55311c;
    color: #fff;
    position: fixed;
    padding: 20px;
    box-sizing: border-box;
}

.sidebar h2 {
    font-size: 24px;
    margin-bottom: 10px;
    color: #f4f1ee;
}

.sidebar p {
    margin: 5px 0;
}

.sidebar nav a {
    display: block;
    color: #f4f1ee;
    text-decoration: none;
    padding: 12px 0;
    transition: 0.3s;
}

.sidebar nav a:hover {
    padding-left: 10px;
    color: #fff;
}
        .main-content { margin-left: 280px; padding: 40px; width: calc(100% - 280px); }
        
        /* Breadcrumb Styling */
        .breadcrumb { margin-bottom: 20px; font-size: 14px; color: #8c7569; }
        .breadcrumb a { color: #55311c; text-decoration: none; font-weight: bold; }

        .user-form { background: #fff; padding: 20px; border-radius: 10px; margin-bottom: 30px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .form-row { display: grid; grid-template-columns: repeat(4, 1fr) auto; gap: 10px; align-items: end; }
        input, select { padding: 10px; border: 1px solid #ddd; border-radius: 5px; width: 100%; }
        .btn-add { background: #55311c; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; }
        
        table { width: 100%; background: #fff; border-collapse: collapse; border-radius: 10px; overflow: hidden; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #8c7569; color: white; }
        
        /* Pagination / Breadcrumb Navigation */
        .pagination { margin-top: 20px; display: flex; gap: 5px; }
        .pagination a { padding: 8px 12px; background: #fff; border: 1px solid #8c7569; color: #8c7569; text-decoration: none; border-radius: 4px; }
        .pagination a.active { background: #8c7569; color: #fff; }

        .role-badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .role-Admin { background: #ffebee; color: #c62828; }
        .role-Manager { background: #e3f2fd; color: #1565c0; }
        .role-Intern { background: #f1f8e9; color: #2e7d32; }
        .alert { padding: 10px; margin-bottom: 15px; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; }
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
        
        <?php if($role === 'Admin'): ?>
            <a href="manage_users.php">Manage Users</a>
        <?php endif; ?>

        <?php if($role === 'Admin' || $role === 'Manager'): ?>
            <a href="create_task.php">Create Task</a>
        <?php endif; ?>

        <a href="#">My Profile</a>
        <a href="logout.php" style="color: #ffbaba; margin-top: 20px; display: block;">Logout</a>
    </nav>
</div>

<div class="main-content">
    <div class="breadcrumb">
        <a href="dashboard.php">Home</a> / Manage Users / Page <?php echo $page; ?>
    </div>

    <h1>User Management</h1>
    <?php echo $message; ?>

    <div class="user-form">
        <form method="POST" class="form-row">
            <div><label>Name</label><input type="text" name="username" required></div>
            <div><label>Email</label><input type="email" name="email" required></div>
            <div><label>Password</label><input type="password" name="password" required></div>
            <div><label>Role</label>
                <select name="role">
                    <option value="Intern">Intern</option>
                    <option value="Manager">Manager</option>
                    <option value="Admin">Admin</option>
                </select>
            </div>
            <button type="submit" name="add_user" class="btn-add">Add User</button>
        </form>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $users->fetch_assoc()): ?>
            <tr>
                <td>#<?php echo $row['id']; ?></td>
                <td><?php echo $row['username']; ?></td>
                <td><?php echo $row['email']; ?></td>
                <td><span class="role-badge role-<?php echo $row['role']; ?>"><?php echo $row['role']; ?></span></td>
                <td>
                    <?php if($row['email'] !== $_SESSION['username']): ?>
                        <a href="manage_users.php?delete=<?php echo $row['id']; ?>" style="color:red" onclick="return confirm('Delete?')">Delete</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <div class="pagination">
        <?php for($i = 1; $i <= $total_pages; $i++): ?>
            <a href="manage_users.php?page=<?php echo $i; ?>" class="<?php echo ($page == $i) ? 'active' : ''; ?>">
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>
    </div>
</div>

</body>
</html>