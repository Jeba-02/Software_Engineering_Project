<?php
session_start();
$error = $_SESSION['error'] ?? '';
unset($_SESSION['error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Register - EduPlatform</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="styler.css">
</head>
<body class="banner">
  <?php if ($error): ?>
    <div class="error" aria-live="polite"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
  <?php endif; ?>
  <div class="container">
    <div class="btn-field">
      <h2>Select Your Role to Register</h2>
      <button type="button" onclick="toggleForm('studentForm')">Student</button>
      <button type="button" onclick="toggleForm('instructorForm')">Instructor</button>
      <button type="button" onclick="toggleForm('adminForm')">Admin</button>
    </div>

    <div id="message"></div>

    <div class="form-container">
      <!-- Student Form -->
      <div class="form-box" id="studentForm" style="display: none;">
        <h1>Student Registration</h1>
        <form id="signupForm" onsubmit="return handleSignup(event)">
          <input type="hidden" name="role" value="student" />
          <div class="input-group1">
            <div class="input-field1"><i class="fa-solid fa-circle-user"></i><input type="text" name="username" placeholder="Username" required /></div>
            <div class="input-field1"><i class="fa-solid fa-user"></i>
              <input type="text" name="full_name" placeholder="Full Name" required pattern="^\S+(?:\s+\S+)+$" title="Enter your full name with at least two words"/>
            </div>
            <div class="input-field1"><i class="fa-solid fa-envelope"></i><input type="email" name="email" placeholder="Email" required /></div>
            <div class="input-field1"><i class="fa-solid fa-lock"></i>
              <input type="password" name="password" placeholder="Password" required pattern="(?=.{8,64}$)(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).*" title="8-64 chars, upper and lower case, a digit, and a special character required"/>
            </div>
            <div class="input-field1"><i class="fa-solid fa-lock"></i><input type="password" name="confirm_password" placeholder="Confirm Password" required /></div>
          </div>
          <div style="text-align: center; margin-top: 15px;"><button type="submit">Submit</button></div>
        </form>
      </div>
      <!--Instructor Form-->
      <div class="form-box" id="instructorForm" style="display: none;">
    <h1>Instructor Registration</h1>
    <form id="instructorSignupForm" onsubmit="return handleSignup(event)">
      <input type="hidden" name="role" value="instructor" />
      <div class="input-group1">
        <div class="input-field1">
          <i class="fa-solid fa-circle-user"></i>
          <input type="text" name="username" placeholder="Username" required />
        </div>
        <div class="input-field1">
          <i class="fa-solid fa-user"></i>
          <input type="text" name="full_name" placeholder="Full Name" required pattern="^\S+(?:\s+\S+)+$" 
                title="Enter your full name with at least two words" />
        </div>
        <div class="input-field1">
          <i class="fa-solid fa-envelope"></i>
          <input type="email" name="email" placeholder="Email" required />
        </div>

        <div class="input-field1">
          <i class="fa-solid fa-lock"></i>
          <input type="password" name="password" placeholder="Password" required
                pattern="(?=.{8,64}$)(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).*" 
                title="8-64 chars, upper and lower case, a digit, and a special character required" />
        </div>
        <div class="input-field1">
          <i class="fa-solid fa-lock"></i>
          <input type="password" name="confirm_password" placeholder="Confirm Password" required />
        </div>
      </div>
      <div style="text-align: center; margin-top: 15px;">
        <button type="submit">Submit</button>
      </div>
    </form>
</div>
      <!-- Admin Form -->
      <div class="form-box" id="adminForm" style="display: none;">
        <h1>Admin Registration</h1>
        <form id="adminSignupForm" onsubmit="return handleSignup(event)">
          <input type="hidden" name="role" value="admin" />
          <div class="input-group1">
            <div class="input-field1">
              <i class="fa-solid fa-circle-user"></i>
              <input type="text" name="username" placeholder="Username" required />
            </div>
            <div class="input-field1">
              <i class="fa-solid fa-user"></i>
              <input type="text" name="full_name" placeholder="Full Name" required pattern="^\S+(?:\s+\S+)+$" 
                    title="Enter your full name with at least two words" />
            </div>
            <div class="input-field1">
              <i class="fa-solid fa-envelope"></i>
              <input type="email" name="email" placeholder="Email" required />
            </div>
            <div class="input-field1">
              <i class="fa-solid fa-lock"></i>
              <input type="password" name="password" placeholder="Password" required
                    pattern="(?=.{8,64}$)(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).*" 
                    title="8-64 chars, upper and lower case, a digit, and a special character required" />
            </div>
            <div class="input-field1">
              <i class="fa-solid fa-lock"></i>
              <input type="password" name="confirm_password" placeholder="Confirm Password" required />
            </div>
          </div>
          <div style="text-align: center; margin-top: 15px;">
            <button type="submit">Submit</button>
          </div>
        </form>
      </div>

      <!-- OTP Verification -->
      <div class="form-box" id="verifyForm" style="display: none;">
        <h1>Verify Account</h1>
        <form onsubmit="return handleVerify(event)">
          <p style="text-align: center;">An OTP has been sent to <strong id="verify-display-email"></strong>.</p>
          <div class="input-field1"><i class="fa-solid fa-key"></i><input type="text" id="verify-otp" placeholder="Enter OTP (6 digits)" maxlength="6" required /></div>
          <div style="text-align: center; margin-top: 15px;"><button type="submit">Verify & Complete</button></div>
        </form>
      </div>
    </div>
  </div>

  <script>
    const API_BASE_URL = 'http://localhost/eduplatform/auth_handler.php';
    let tempEmail = '';

    function toggleForm(formId) {
      document.querySelectorAll('.form-box').forEach(box => box.style.display = 'none');
      const el = document.getElementById(formId);
      if (el) el.style.display = 'block';
    }

    function displayMessage(text, isError = false) {
      const msg = document.getElementById('message');
      msg.textContent = text;
      msg.className = isError ? 'error' : 'success';
      msg.style.display = 'block';
    }

    async function postData(endpoint, data) {
      try {
        const response = await fetch(API_BASE_URL + endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(data)
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.error || `HTTP error! Status: ${response.status}`);
        return result;
      } catch (error) {
        displayMessage(`Error: ${error.message}`, true);
        return null;
      }
    }

    function validatePassword(form) {
      const pwd = form.password.value;
      const confirm = form.confirm_password.value;
      if (pwd !== confirm) {
        alert("Passwords do not match!");
        return false;
      }
      const pattern = /(?=.{8,64}$)(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).*/;
      if (!pattern.test(pwd)) {
        alert("Password must be 8-64 characters and include uppercase, lowercase, digit, and special character.");
        return false;
      }
      return true;
    }

    async function handleSignup(e) {
      e.preventDefault();
      const form = e.target;
      if (!validatePassword(form)) return false;

      const data = {
        full_name: form.full_name.value,
        username: form.username.value,
        email: form.email.value,
        password: form.password.value,
        confirm_password: form.confirm_password.value,
        role: form.role.value
      };

      displayMessage('Processing signup and sending OTP...');
      const result = await postData('/signup', data);
      if (result) {
        displayMessage(result.message);
        tempEmail = data.email;
        document.getElementById('verify-display-email').textContent = tempEmail;
        toggleForm('verifyForm');
      }
      return false;
    }

    async function handleVerify(e) {
      e.preventDefault();
      const otp = document.getElementById('verify-otp').value;
      displayMessage('Verifying OTP...');
      const result = await postData('/verify', { email: tempEmail, otp });
      if (result) {
        displayMessage(result.message);
        if (result.redirect_to) {
          ;
        }setTimeout(() => window.location.href = "login.php", 2000)
      }
      return false;
    }

    document.addEventListener('DOMContentLoaded', () => {
      toggleForm('studentForm');
    });
  </script>
</body>
</html>