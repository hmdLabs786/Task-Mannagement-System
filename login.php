<?php
session_start();
require_once 'config/db.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email = '$email'";
    $result = $conn->query($sql);

    // FIXED: Changed num_num_rows to num_rows
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['username'] = $user['username'];
            
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid password!";
        }
    } else {
        $error = "No user found with that email!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TMS | Login</title>
    <style>
        /* Your CSS Content Here */
        @import url("https://fonts.googleapis.com/css?family=Nunito:400,600,700");
        * { box-sizing: border-box; }
        body { font-family: "Nunito", sans-serif; margin: 0; }
        .container { height: 120vh; background: #f4f1ee; background-size: cover; }
        .modal { position: fixed; left: 0; bottom: 0; width: 100%; height: 60px; background: rgba(51, 51, 51, 0.5); display: flex; flex-direction: column; align-items: center; justify-content: center; transition: 0.4s; z-index: 100; }
        .modal-container { display: flex; max-width: 720px; width: 100%; border-radius: 10px; overflow: hidden; position: absolute; opacity: 0; pointer-events: none; transition-duration: 0.3s; background: #fff; transform: translateY(100px) scale(0.4); box-shadow: 0 20px 50px rgba(0,0,0,0.3); }
        .modal-left { padding: 40px 30px; background: #fff; flex: 1.5; transition-duration: 0.5s; transform: translateY(80px); opacity: 0; }
        .modal-title { font-size: 26px; margin: 0; font-weight: 700; color: #55311c; }
        .modal-desc { margin: 6px 0 30px 0; color: #8c7569; }
        .modal-button { color: #55311c; font-size: 18px; cursor: pointer; border: 0; padding: 10px 40px; border-radius: 30px; background: #fff; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.16); }
        .modal-right { flex: 2; overflow: hidden; background: #8c7569; display: flex; align-items: center; justify-content: center;}
        .modal-right img { width: 100%; height: 100%; object-fit: cover; }
        .is-open { height: 100%; background: rgba(0, 0, 0, 0.85); }
        .is-open .modal-container { opacity: 1; pointer-events: auto; transform: translateY(0) scale(1); }
        .is-open .modal-left { transform: translateY(0); opacity: 1; }
        .input-block { display: flex; flex-direction: column; padding: 10px; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 15px; }
        .input-label { font-size: 11px; text-transform: uppercase; font-weight: 600; color: #8c7569; }
        .input-block input { border: 0; outline: 0; padding-top: 5px; }
        .input-button { width: 100%; padding: 12px; border: 0; color: #fff; border-radius: 4px; background: #8c7569; cursor: pointer; font-weight: bold; }
        .error-msg { color: #d9534f; font-size: 13px; margin-bottom: 10px; }
        .scroll-down { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; color: #55311c; font-weight: 800; font-size: 24px; }
        .close-button { position: absolute; right: 10px; top: 10px; background: none; border: 0; cursor: pointer; width: 30px; }
    </style>
</head>
<body>

<div class="scroll-down">
    <p>WELCOME TO TMS</p>
    <p style="font-size: 14px; font-weight: 400;">Scroll down to access the system</p>
    <svg style="width:50px; fill:#8c7569" viewBox="0 0 32 32"><path d="M16 3C8.83 3 3 8.83 3 16s5.83 13 13 13 13-5.83 13-13S23.17 3 16 3zm0 2c6.09 0 11 4.91 11 11s-4.91 11-11 11-11-4.91-11-11S9.91 5 16 5zm-1 4v10.28l-4-4-1.41 1.44L16 23.13l6.41-6.41-1.41-1.44-4 4V9z"/></svg>
</div>

<div class="container"></div>

<div class="modal">
    <div class="modal-container">
        <div class="modal-left">
            <h1 class="modal-title">TMS Login</h1>
            <p class="modal-desc">Task Management System</p>
            
            <?php if($error): ?>
                <div class="error-msg"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="input-block">
                    <label for="email" class="input-label">Email</label>
                    <input type="email" name="email" id="email" placeholder="admin@tms.com" required>
                </div>
                <div class="input-block">
                    <label for="password" class="input-label">Password</label>
                    <input type="password" name="password" id="password" placeholder="••••••••" required>
                </div>
                <button type="submit" class="input-button">Login to Dashboard</button>
            </form>
            <p class="sign-up">Intern Access Only via Manager</p>
        </div>
        <div class="modal-right">
            <img src="https://images.unsplash.com/photo-1484417894907-623942c8ee29?auto=format&fit=crop&w=1000&q=80" alt="TMS Logo Image">
        </div>
        <button class="close-button">✕</button>
    </div>
    <button class="modal-button">Click here to login</button>
</div>

<script>
    const modal = document.querySelector(".modal");
    const modalButton = document.querySelector(".modal-button");
    const closeButton = document.querySelector(".close-button");
    const scrollDown = document.querySelector(".scroll-down");
    let isOpened = false;

    const openModal = () => {
        modal.classList.add("is-open");
        document.body.style.overflow = "hidden";
    };

    const closeModal = () => {
        modal.classList.remove("is-open");
        document.body.style.overflow = "initial";
    };

    window.addEventListener("scroll", () => {
        if (window.scrollY > 100 && !isOpened) {
            isOpened = true;
            scrollDown.style.opacity = "0";
            setTimeout(() => { scrollDown.style.display = "none"; }, 500);
            openModal();
        }
    });

    modalButton.addEventListener("click", openModal);
    closeButton.addEventListener("click", closeModal);

</script>
<script>
    // Clears the history so they can't "Go Back" to the dashboard
    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.href);
    }
</script>
</body>
</html>