# 🚀 Task Management System (TMS)

A robust, full-stack Task Management System designed to streamline workflow through real-time tracking, automated notifications, and role-based access control.

## 🌟 Features

- **Role-Based Access Control (RBAC):** - **Admin:** Full system control, user management, and task deletion.
  - **Manager:** Create tasks, assign them, and update status.
  - **Intern:** View personal tasks and update progress status.
- **Real-Time Updates:** Leveraging AJAX for seamless notifications and status changes without page refreshes.
- **Task Analytics:** A dynamic profile page showing task completion statistics and progress bars.
- **Modern UI/UX:** Clean, "Nunito" font-based design with interactive hover animations and responsive task grids.
- **Security:** Session-based authentication and browser cache prevention for sensitive data.

## 🛠️ Tech Stack

- **Frontend:** HTML5, CSS3 (Flexbox/Grid), JavaScript (ES6+)
- **Backend:** PHP 8.x
- **Database:** MySQL
- **Communication:** AJAX (Fetch API)

## 📸 Screenshots

| Dashboard Overview | Task Modal |
|---|---|
| ![Dashboard](https://via.placeholder.com/400x200?text=Dashboard+UI) | ![Modal](https://via.placeholder.com/400x200?text=AJAX+Task+Modal) |

*(Note: Replace these placeholders with your actual project screenshots once hosted!)*

## 🚀 Installation & Setup

1. **Clone the repository:**
   ```bash
   git clone [https://github.com/YOUR_USERNAME/Task-Management-System.git](https://github.com/YOUR_USERNAME/Task-Management-System.git)

2. Database Setup:

    Import the provided .sql file into your MySQL database.

    Configure your connection in config/db.php.

3. Run:

    Move the folder to your local server (XAMPP/WAMP htdocs).

    Open localhost/Task-Management-System/login.php in your browser.