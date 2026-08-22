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

// -------------------- MySQL --------------------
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

// -------------------- PHPMailer --------------------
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

// -------------------- SIGNUP --------------------
function handle_signup($db, $data) {
    $username = strtolower(trim($data['username'] ?? ''));
    $full_name = trim($data['full_name'] ?? '');
    $email = strtolower(trim($data['email'] ?? ''));
    $password = $data['password'] ?? '';
    $confirm_password = $data['confirm_password'] ?? '';
    $role = $data['role'] ?? '';
    
    // NEW: Extract new fields for all users (will be NULL/empty for students/admins)
    $bio = trim($data['bio'] ?? '');
    $qualifications = trim($data['qualifications'] ?? '');
    
    // Validate required fields (core fields are required for everyone)
    if (!$username || !$full_name || !$email || !$password || !$confirm_password || !$role) {
        http_response_code(400);
        echo json_encode(["error" => "All core fields are required"]);
        return;
    }

    if ($password !== $confirm_password) {
        http_response_code(400);
        echo json_encode(["error" => "Passwords do not match"]);
        return;
    }
    
    // If the role is instructor, you might want to enforce these fields
    if ($role === 'instructor' && (empty($bio) || empty($qualifications))) {
         http_response_code(400);
         echo json_encode(["error" => "Bio and Qualifications are required for Instructors"]);
         return;
    }

    // 🧹 Delete any old temp record first
    $cleanup = $db->prepare("DELETE FROM otp_temp WHERE LOWER(email)=? OR LOWER(username)=?");
    $cleanup->bind_param("ss", $email, $username);
    $cleanup->execute();
    $cleanup->close();

    // 🔍 Check all existing user tables (case-insensitive)
    $tables = ['students', 'instructors', 'admins'];
    foreach ($tables as $t) {
        $check = $db->prepare("SELECT id FROM $t WHERE LOWER(email)=? OR LOWER(username)=?");
        $check->bind_param("ss", $email, $username);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            http_response_code(400);
            echo json_encode(["error" => "Email or Username already registered"]);
            return;
        }
        $check->close();
    }

    // ✅ Continue signup
    $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    // MODIFIED: Insert 'bio' and 'qualifications' into otp_temp
    $stmt = $db->prepare("INSERT INTO otp_temp (email, username, full_name, password, role, bio, qualifications, otp_code)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssss", $email, $username, $full_name, $hashed, $role, $bio, $qualifications, $otp);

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

// -------------------- VERIFY OTP --------------------
function handle_verify($db, $data) {
    $email = strtolower(trim($data['email'] ?? ''));
    $otp = trim($data['otp'] ?? '');

    // MODIFIED: Select 'bio' and 'qualifications' from otp_temp
    $stmt = $db->prepare("SELECT username, full_name, password, role, bio, qualifications, otp_code FROM otp_temp WHERE LOWER(email)=?");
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
    $verified = 1;
    $approved = ($role === 'instructor') ? 0 : 1;
    
    // Extract new fields from stored data
    $bio = $stored['bio'] ?? null;
    $qualifications = $stored['qualifications'] ?? null;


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

    if ($role === 'instructor') {
        // MODIFIED: Insert 'bio' and 'qualifications' into the instructors table
        $stmt = $db->prepare("INSERT INTO $table (username, full_name, email, password, role, bio, qualifications, verified, approved)
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssii", 
            $stored['username'], 
            $stored['full_name'], 
            $email, 
            $stored['password'], 
            $role, 
            $stored['qualifications'], // NEW
            $stored['bio'], // NEW
            $verified, 
            $approved
        );
    } else {
        // Unmodified for other roles (assuming student/admin tables do not have bio/qualifications)
        $stmt = $db->prepare("INSERT INTO $table (username, full_name, email, password, role, verified)
                              VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi", $stored['username'], $stored['full_name'], $email, $stored['password'], $role, $verified);
    }

    if ($stmt->execute()) {
        $db->query("DELETE FROM otp_temp WHERE email='$email'");
        echo json_encode(["message" => "Verification successful! Redirecting to login page...", "redirect_to" => "login.php"]);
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
        $stmt = $db->prepare("SELECT id, username, full_name, email, password, role, verified,
            CASE WHEN '$table'='instructors' THEN approved ELSE 1 END AS approved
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

    if ((int)$user['verified'] === 0) {
        http_response_code(403);
        echo json_encode(["error" => "Account not verified"]);
        return;
    }

    if ($user['role'] === 'instructor' && (int)$user['approved'] === 0) {
        http_response_code(403);
        echo json_encode(["error" => "Awaiting admin approval"]);
        return;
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