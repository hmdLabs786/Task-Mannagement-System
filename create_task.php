<?php
session_start();
require_once 'config/db.php';

// Import PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/PHPMailer/src/Exception.php';
require 'vendor/PHPMailer/src/PHPMailer.php';
require 'vendor/PHPMailer/src/SMTP.php';

$username = $_SESSION['username'] ?? 'User';
$role = $_SESSION['role'] ?? 'Guest';

if (!isset($_SESSION['user_id']) || $role == 'Intern') {
    header("Location: dashboard.php");
    exit();
}

$user_query = "SELECT id, username, role, email FROM users WHERE role != 'Admin' ORDER BY role, username";
$user_list = $conn->query($user_query);

$message = "";
$min_date = date('Y-m-d\TH:i', strtotime('+1 day'));

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $deadline = $_POST['deadline'];
    $assigned_to = $_POST['assigned_to'];

    if (strtotime($deadline) < strtotime(date('Y-m-d'))) {
        $message = "<div class='alert error'>Error: Deadline must be a future date.</div>";
    } else {
        $sql = "INSERT INTO tasks (title, description, deadline, status, assigned_to) 
                VALUES ('$title', '$description', '$deadline', 'Pending', '$assigned_to')";

        if ($conn->query($sql) === TRUE) {
            $task_id = $conn->insert_id;
            
            // 1. Internal Notification (Safely Escaped)
            $notif_msg = mysqli_real_escape_string($conn, "A new task '$title' has been assigned to you.");
            $conn->query("INSERT INTO notifications (user_id, message) VALUES ('$assigned_to', '$notif_msg')");

            // 2. Fetch Assignee Email
            $user_res = $conn->query("SELECT email, username FROM users WHERE id = '$assigned_to'");
            $user_data = $user_res->fetch_assoc();
            $target_email = $user_data['email'];
            $target_name = $user_data['username'];

            // 3. Email Notification via SMTP
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'habban.madani786@gmail.com';
                $mail->Password   = 'vusc sskm sqtz toyz'; // Using your App Password
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                $mail->setFrom('habban.madani786@gmail.com', 'TMS Alert');
                $mail->addAddress($target_email, $target_name);

                $mail->isHTML(true);
                $mail->Subject = 'New Task Assigned: ' . $title;
                $mail->Body    = "<h3>Hello $target_name,</h3>
                                  <p>A new task has been assigned to you in the Task Management System.</p>
                                  <p><strong>Task:</strong> " . htmlspecialchars($title) . "</p>
                                  <p><strong>Deadline:</strong> $deadline</p>
                                  <p>Please login to your dashboard to view details.</p>";

                $mail->send();
                $message = "<div class='alert success'>Task created, notification sent, and email delivered! <a href='dashboard.php'>View Dashboard</a></div>";
            } catch (Exception $e) {
                // Email failed, but task was still created
                $message = "<div class='alert success'>Task created, but email failed. Error: {$mail->ErrorInfo}</div>";
            }
        } else {
            $message = "<div class='alert error'>Error: " . $conn->error . "</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TMS | Create Task</title>
    <link href="https://fonts.googleapis.com/css?family=Nunito:400,600,700" rel="stylesheet">
    <style>
        /* Use the CSS from your previous dashboard/create task for consistency */
        body { font-family: "Nunito", sans-serif; background-color: #f4f1ee; margin: 0; display: flex; }
        .sidebar { width: 250px; height: 100vh; background: #55311c; color: #fff; position: fixed; padding: 20px; box-sizing: border-box; }
        .sidebar nav a { display: block; color: #f4f1ee; text-decoration: none; padding: 12px 0; }
        .main-content { margin-left: 280px; padding: 40px; width: 100%; }
        .form-container { max-width: 600px; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .input-group { margin-bottom: 20px; }
        label { display: block; font-weight: 600; color: #8c7569; margin-bottom: 5px; }
        input, textarea, select { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; outline: none; }
        .btn-submit { background: #55311c; color: white; padding: 12px; border: none; border-radius: 5px; cursor: pointer; width: 100%; font-weight: bold; }
        .alert { padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>TMS</h2>
    <p>Welcome, <strong><?php echo $username; ?></strong></p>
    <p style="font-size: 12px; opacity: 0.8;">Role: <?php echo $role; ?></p>
    <hr style="border:0; border-top:1px solid rgba(255,255,255,0.1); margin:15px 0;">
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <?php if($role === 'Admin'): ?>
            <a href="manage_users.php">Manage Users</a>
        <?php endif; ?>
        <a href="create_task.php" style="font-weight:bold">Create Task</a>
        <a href="logout.php" style="color: #ffbaba;">Logout</a>
    </nav>
</div>

<div class="main-content">
    <div class="form-container">
        <h2>Assign New Task</h2>
        <?php echo $message; ?>

        <form method="POST">
            <div class="input-group">
                <label>Task Title</label>
                <input type="text" name="title" required>
            </div>

            <div class="input-group">
                <label>Description</label>
                <textarea name="description" rows="3" required></textarea>
            </div>

            <div class="input-group">
                <label>Assign To</label>
                <select name="assigned_to" required>
                    <option value="">Select an Intern/Manager</option>
                    <?php while($user = $user_list->fetch_assoc()): ?>
                        <option value="<?php echo $user['id']; ?>">
                            <?php echo $user['username'] . " (" . $user['role'] . ")"; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="input-group">
                <label>Deadline</label>
                <input type="datetime-local" name="deadline" min="<?php echo $min_date; ?>" required>
            </div>

            <button type="submit" class="btn-submit">Assign Task</button>
        </form>
    </div>
</div>

</body>
</html>