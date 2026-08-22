<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *"); 
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit();

$data = json_decode(file_get_contents('php://input'), true);
if (!$data && $_SERVER['REQUEST_METHOD'] === 'POST') {
    http_response_code(400);
    echo json_encode(["error" => "Invalid or missing JSON input"]);
    exit;
}

// MySQL 
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'edu';

$db = new mysqli($host, $user, $password, $database);
if ($db->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed"]);
    exit;
}

// PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php'; 

function send_otp_email($to_email, $otp_code) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'ad9m1n.13591@gmail.com';
        $mail->Password   = 'tmgc toef erdz eoen';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->setFrom('ad9m1n.13591@gmail.com', 'EDU Verification');
        $mail->addAddress($to_email);
        $mail->Subject = 'OTP Verification Code';
        $mail->Body = "Your verification code is: $otp_code";
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error: " . $mail->ErrorInfo);
        return false;
    }
}

// Routing 
$endpoint = $_SERVER['PATH_INFO'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($endpoint) {
        case '/signup': handle_signup($db, $data); break;
        case '/verify': handle_verify($db, $data); break;
        case '/login': handle_login($db, $data); break;
        default:
            http_response_code(404);
            echo json_encode(["error" => "Endpoint not found"]);
    }
    exit;
}

// SIGNUP 
function handle_signup($db, $data) {
    $username = strtolower(trim($data['username'] ?? ''));
    $full_name = trim($data['full_name'] ?? '');
    $email = strtolower(trim($data['email'] ?? ''));
    $password = $data['password'] ?? '';
    $confirm_password = $data['confirm_password'] ?? '';
    $role = $data['role'] ?? '';

    if (!$username || !$full_name || !$email || !$password || !$confirm_password || !$role) {
        http_response_code(400);
        echo json_encode(["error" => "All fields are required"]);
        return;
    }

    if ($password !== $confirm_password) {
        http_response_code(400);
        echo json_encode(["error" => "Passwords do not match"]);
        return;
    }

    // Clean old temp data
    $cleanup = $db->prepare("DELETE FROM otp_temp WHERE LOWER(email)=? OR LOWER(username)=?");
    $cleanup->bind_param("ss", $email, $username);
    $cleanup->execute();
    $cleanup->close();

    // Check existing users (And check for BAN status)
    $tables = ['students', 'instructors', 'admins'];
    foreach ($tables as $t) {
        // We also select the 'approved' status if it exists (admins table might not have it, so handle carefully)
        $query = "SELECT id" . ($t !== 'admins' ? ", approved" : "") . " FROM $t WHERE LOWER(email)=? OR LOWER(username)=?";
        
        $check = $db->prepare($query);
        $check->bind_param("ss", $email, $username);
        $check->execute();
        $res = $check->get_result();
        
        if ($res->num_rows > 0) {
            $user = $res->fetch_assoc();
            // Check if Banned (Approved = 2)
            if (isset($user['approved']) && (int)$user['approved'] === 2) {
                http_response_code(403);
                echo json_encode(["error" => "This email/username has been permanently banned."]);
            } else {
                http_response_code(400);
                echo json_encode(["error" => "Email or Username already registered"]);
            }
            return;
        }
        $check->close();
    }

    //  Send OTP
    $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $db->prepare("INSERT INTO otp_temp (email, username, full_name, password, role, otp_code) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $email, $username, $full_name, $hashed, $role, $otp);

    if ($stmt->execute()) {
        if (!send_otp_email($email, $otp)) {
            $db->query("DELETE FROM otp_temp WHERE email='$email'");
            http_response_code(500);
            echo json_encode(["error" => "Failed to send OTP"]);
            return;
        }
        echo json_encode(["message" => "OTP sent to your email"]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Database error: " . $db->error]);
    }
    $stmt->close();
}

// VERIFY OTP 
function handle_verify($db, $data) {
    $email = strtolower(trim($data['email'] ?? ''));
    $otp = trim($data['otp'] ?? '');

    $stmt = $db->prepare("SELECT username, full_name, password, role, otp_code FROM otp_temp WHERE LOWER(email)=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        http_response_code(400);
        echo json_encode(["error" => "Verification data not found"]);
        return;
    }

    $stored = $result->fetch_assoc();
    $stmt->close();

    if ($stored['otp_code'] !== $otp) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid OTP"]);
        return;
    }

    $role = $stored['role'];
    
    // EMAIL VERIFIED = 1 (OTP Correct)
    $verified = 1; 
    // ADMIN APPROVED = 0 (Pending Admin Action)
    $approved = 0; 

    $table = match($role) {
        'student' => 'students',
        'instructor' => 'instructors',
        'admin' => 'admins',
        default => null
    };

    if (!$table) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid role"]);
        return;
    }

    if ($role === 'admin') {
        // Admins might not need the 'approved' column logic or handled differently
        $stmt = $db->prepare("INSERT INTO $table (username, full_name, email, password, role, verified) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi", $stored['username'], $stored['full_name'], $email, $stored['password'], $role, $verified);
    } else {
        // Students and Instructors need 'approved' column set to 0
        $stmt = $db->prepare("INSERT INTO $table (username, full_name, email, password, role, verified, approved) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssii", $stored['username'], $stored['full_name'], $email, $stored['password'], $role, $verified, $approved);
    }

    if ($stmt->execute()) {
        $db->query("DELETE FROM otp_temp WHERE email='$email'");
        
        // Message based on role
        if ($role === 'admin') {
             $msg = "Verification successful! Redirecting...";
        } else {
             $msg = "Verification successful! Your account is pending Admin Approval.";
        }
        
        echo json_encode(["message" => $msg, "redirect_to" => "login.php"]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "User insert failed: " . $stmt->error]);
    }
    $stmt->close();
}

// -------------------- LOGIN --------------------
function handle_login($db, $data) {
    $email = strtolower(trim($data['email'] ?? ''));
    $password = $data['password'] ?? '';

    if (!$email || !$password) {
        http_response_code(400);
        echo json_encode(["error" => "Email and password are required"]);
        return;
    }

    $tables = ['students', 'instructors', 'admins'];
    $user = null;

    foreach ($tables as $table) {
        // Select approved status. If admin table doesn't have it, default to 1 (approved)
        $approved_sql = ($table === 'admins') ? "1" : "approved";
        
        $stmt = $db->prepare("SELECT id, username, full_name, email, password, role, verified, $approved_sql as approved
            FROM $table WHERE LOWER(email)=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $stmt->close();
            break;
        }
        $stmt->close();
    }

    if (!$user) {
        http_response_code(400);
        echo json_encode(["error" => "User not found"]);
        return;
    }

    // 1. Check Email Verification
    if ((int)$user['verified'] === 0) {
        http_response_code(403);
        echo json_encode(["error" => "Email not verified"]);
        return;
    }

    // 2. Check Admin Approval / Ban Status
    if ($user['role'] !== 'admin') {
        $status = (int)$user['approved'];
        if ($status === 0) {
            http_response_code(403);
            echo json_encode(["error" => "Account pending Admin approval."]);
            return;
        }
        if ($status === 2) {
            http_response_code(403);
            echo json_encode(["error" => "This account has been BANNED."]);
            return;
        }
    }

    if (!password_verify($password, $user['password'])) {
        http_response_code(400);
        echo json_encode(["error" => "Incorrect password"]);
        return;
    }

    echo json_encode([
        "message" => "Login successful",
        "user" => [
            "id" => $user['id'],
            "username" => $user['username'],
            "full_name" => $user['full_name'],
            "email" => $user['email'],
            "role" => $user['role']
        ]
    ]);
}
?>