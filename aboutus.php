<?php
session_start();

// Check login status and set dynamic links
$is_logged_in = isset($_SESSION['username']);
$profile_link = $is_logged_in ? 'student/student_dash.php' : 'index.html';
$profile_text = $is_logged_in ? 'Dashboard' : 'Login / Home';
$profile_icon = $is_logged_in ? 'fa-solid fa-house-user' : 'fa-solid fa-right-to-bracket';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>About Us | EduPlatform</title>
    <link rel="stylesheet" href="student/student_dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        /* 1. Page Background */
        body {
            background-image: url('img/hp.jpg'); 
            background-size: cover; 
            background-attachment: fixed;
            margin: 0;
            padding: 0;
            color: #333;
        }

        /* 2. Simple Public Header */
        .public-header {
            background-color: #4a2c2a; 
            color: white;
            padding: 15px 50px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }
        /* Ensure the logo and text link to the destination URL */
        .public-header .logo-link {
            text-decoration: none; 
            display: flex; 
            align-items: center;
        }
        .public-header .logo {
             width: 140px; 
             height: auto;
             object-fit: contain;
             margin-right: 15px; 
        }
        .public-header nav {
            display: flex;
            gap: 20px;
        }
        .public-header a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }
        .public-header a:hover {
            color: #ffb703;
        }

        /* Main Content Container (The transparent/Glassmorphism section) */
        .about-container {
            width: 85%;
            max-width: 1200px;
            margin: 50px auto;
            padding: 30px;
            background: rgba(255, 255, 255, 0.9); 
            border-radius: 15px;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.15); 
            backdrop-filter: blur(4px); 
            -webkit-backdrop-filter: blur(4px);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }

        .about-container h1 {
            color: #4a2c2a;
            font-size: 2.5rem;
            border-bottom: 3px solid #ffb703;
            padding-bottom: 10px;
            margin-bottom: 30px;
            text-align: center;
        }
        .section {
            margin-bottom: 40px;
            padding: 20px;
            background: rgba(240, 240, 240, 0.5);
            border-left: 5px solid #3498db;
            border-radius: 8px;
        }
        .section h2 {
            color: #4a2c2a;
            font-size: 1.8rem;
            margin-top: 0;
        }

    </style>
</head>
<body>

    <div class="public-header">
        <a href="<?= $destination_url ?>" class="logo-link">
            <img src="img/white.jpeg" alt="Logo" class="logo">
        </a>
        
        <nav>
            <li>
                <a href="<?php echo $profile_link; ?>">
                <i class="<?php echo $profile_icon; ?>"></i> <?php echo $profile_text; ?>
                </a>
            </li>
        </nav>
    </div>

    <div class="about-container">
        <h1>About EduPlatform: Empowering Digital Learning</h1>

        <div class="section">
            <h2><i class="fa-solid fa-bullseye"></i> Our Mission</h2>
            <p><strong>EduPlatform</strong> is dedicated to bridging the gap between educators and students through robust, intuitive technology. Our mission is to provide a seamless, integrated learning environment where instructors can easily manage course content, assignments, and student engagement, while students benefit from structured, accessible, and interactive educational resources.</p>
            <p>We strive to make online education effective, engaging, and scalable for institutions of all sizes.</p>
        </div>

        <div class="section">
            <h2><i class="fa-solid fa-compass"></i> Our Vision</h2>
            <p>We envision a future where geographical barriers do not limit educational potential. We aim to be the leading Learning Management System (LMS) known for its commitment to user experience, data security, and continuous innovation in pedagogical tools. Our goal is to foster a global community of lifelong learners and empowered instructors.</p>
        </div>

        <div class="section">
            <h2><i class="fa-solid fa-handshake-angle"></i> Core Values</h2>
            
            <div class="values-grid">
                <div class="value-card">
                    <i class="fa-solid fa-shield-alt"></i>
                    <h3>Integrity</h3>
                    <p>Upholding the highest standards of trust and transparency in all data handling and operations.</p>
                </div>
                <div class="value-card">
                    <i class="fa-solid fa-lightbulb"></i>
                    <h3>Innovation</h3>
                    <p>Continuously seeking out new technologies and methods to enhance the teaching and learning process.</p>
                </div>
                <div class="value-card">
                    <i class="fa-solid fa-users"></i>
                    <h3>Accessibility</h3>
                    <p>Designing the platform to be usable and accessible for every student and instructor, regardless of ability or device.</p>
                </div>
                <div class="value-card">
                    <i class="fa-solid fa-heart"></i>
                    <h3>Support</h3>
                    <p>Providing exceptional support to our users, ensuring a positive and productive experience.</p>
                </div>
            </div>
        </div>

        <footer style="text-align: center; margin-top: 40px; padding-top: 20px; border-top: 1px solid #ccc;">
            <p style="color: #666;">&copy; <?= date('Y'); ?> EduPlatform | All rights reserved.</p>
        </footer>
    </div>
</body>
</html>