<?php
session_start();

// 1. Database Connection
$con = new mysqli('localhost', 'root', '', 'edu');
if ($con->connect_error) {
    error_log('Database connection failed: ' . $con->connect_error);
    die('An unexpected error occurred. Please try again later.'); 
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier']); 
    $password   = $_POST['password'];
    $role       = $_POST['role'];
    
    $table = '';
    switch ($role) {
        case 'student':    $table = 'students'; break;
        case 'instructor': $table = 'instructors'; break;
        case 'admin':      $table = 'admins'; break;
        default:           $error = 'Please select a valid role.';
    }

    if ($table && !$error) {
        // Select approved status. If admin table doesn't have it, default to 1 (approved)
        $approved_sql = ($table === 'admins') ? "1" : "approved";

        $sql = "SELECT id, username, full_name, password, role, $approved_sql as approved 
                FROM $table 
                WHERE email = ? OR username = ?";
                
        $stmt = $con->prepare($sql);

        if ($stmt) {
            $stmt->bind_param('ss', $identifier, $identifier);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $row = $result->fetch_assoc();
                
                // --- 1. Check Password ---
                if (password_verify($password, $row['password'])) {
                    
                    // --- 2. Check Approval/Ban Status (Skip for Admin) ---
                    if ($role !== 'admin') {
                        $status = (int)$row['approved'];
                        
                        if ($status === 0) {
                            $error = "Your account is currently PENDING Admin approval. Please wait.";
                        } elseif ($status === 2) {
                            $error = "Your account has been BANNED by the Administrator.";
                        }
                    }

                    // --- 3. Login if No Errors ---
                    if (empty($error)) {
                        $_SESSION['username'] = $row['username'];
                        $_SESSION['role']     = strtolower($row['role']); 

                        if ($role === 'student') {
                            header('Location: student/student_dash.php');
                        } elseif ($role === 'instructor') {
                            header('Location: instructor/instructor_home.php');
                        } elseif ($role === 'admin') {
                            header('Location: admin/admin_dashboard.php');
                        }
                        exit;
                    }

                } else {
                    $error = 'Invalid email/username or password.'; 
                }
            } else {
                $error = 'Invalid email/username or password.'; 
            }
            $stmt->close();
        } else {
            $error = 'System error. Please try again.';
        }
    }
} 
if (isset($con)) $con->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login • EduPlatform</title>
    <link rel="stylesheet" href="style1.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body style="width: 100%; height: 100vh; background-image: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.75)), url('img/reg.jpg'); background-size: cover; background-position: center;">
    <div class="container">
        <div class="form-box">
            <h1 id="title">Login</h1>
            <?php if ($error): ?>
                <div style="background-color: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px; border: 1px solid #f5c6cb;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif ?>
            <form action="" method="POST">
                <div class="input-group">
                    <div class="input-field">
                        <i class="fa-solid fa-user"></i>
                        <input type="text" name="identifier" placeholder="Email or Username" required value="<?= isset($identifier) ? htmlspecialchars($identifier) : '' ?>">
                    </div>
                    <div class="input-field">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" name="password" placeholder="Password" required>
                    </div>
                    <div class="input-field">
                        <i class="fa-solid fa-user-tag"></i>
                        <select name="role" required>
                            <option value="">Select Role</option>
                            <option value="student">Student</option>
                            <option value="instructor">Instructor</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                <div class="btn-field">
                    <button type="submit" id="loginBtn">Log In</button>
                    <button type="button" onclick="window.location.href='register.php'">Register</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>