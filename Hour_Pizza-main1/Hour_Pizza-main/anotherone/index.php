<?php
session_start();
include "db_connect.php";

$loginError = "";
$regError = "";
$showRegister = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

  /* ================= LOGIN ================= */
  if (isset($_POST['login'])) {
    $email = trim($_POST['loginEmail']);
    $pass  = $_POST['loginPass'];

    // Updated query to include 'role' column
    $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE email=? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
      $row = $result->fetch_assoc();
      if (password_verify($pass, $row['password'])) {
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['role']    = $row['role']; // Store role in session

        // REDIRECT BASED ON ROLE
        if ($_SESSION['role'] === 'admin') {
            header("Location: admin_dashboard.php");
        } else {
            header("Location: home.php");
        }
        exit;
      }
    }
    $loginError = "Invalid email or password.";
  }

  /* ================= REGISTER ================= */
  if (isset($_POST['register'])) {
    $showRegister = true;

    $fname = trim($_POST['regFirstName']);
    $lname = trim($_POST['regLastName']);
    $email = trim($_POST['regEmail']);
    $pass  = $_POST['regPass'];
    $conf  = $_POST['regConfirm'];

    if (!$fname || !$lname || !$email || !$pass || !$conf) {
      $regError = "Please fill in all fields.";
    } elseif (strlen($pass) < 6) {
      $regError = "Password must be at least 6 characters.";
    } elseif ($pass !== $conf) {
      $regError = "Passwords do not match.";
    } else {
      $hash = password_hash($pass, PASSWORD_DEFAULT);

      // Default role is 'user' as set in your database schema
      $stmt = $conn->prepare(
        "INSERT INTO users (first_name, last_name, email, password) VALUES (?,?,?,?)"
      );
      $stmt->bind_param("ssss", $fname, $lname, $email, $hash);

      if ($stmt->execute()) {
        header("Location: index.php");
        exit;
      } else {
        $regError = "Email already exists.";
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Hour Pizza - Login & Register</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <style>
    *{margin:0;padding:0;box-sizing:border-box;}
    body{
      font-family:Inter,sans-serif;
      background:linear-gradient(160deg,#59168b 0%,#8200da 50%,#e50076 100%);
      display:flex;justify-content:center;align-items:center;
      min-height:100vh;padding:20px;color:#fff;
    }
    .card{
      width:100%;max-width:420px;
      background:rgba(255,255,255,.12);
      backdrop-filter:blur(10px);
      border-radius:20px;padding:32px;
      box-shadow:0 25px 50px rgba(0,0,0,.3);
    }
    h1{text-align:center;font-size:28px;font-weight:700;margin-bottom:6px;}
    .subtitle{text-align:center;color:#f2e7fe;margin-bottom:32px;}
    label{font-weight:500;margin-bottom:6px;display:block;}
    .input-group{margin-bottom:22px;position:relative;}
    input{
      width:100%;padding:14px 16px;border-radius:12px;
      border:1px solid rgba(255,255,255,.25);
      background:rgba(255,255,255,.08);
      color:#fff;font-size:15px;
    }
    .eye{
      position:absolute;right:14px;top:50%;transform:translateY(-50%);
      cursor:pointer;font-size:14px;color:#e0c8ff;
    }
    .btn-primary{
      width:100%;padding:14px;border:none;border-radius:12px;
      background:linear-gradient(0deg,#ac46ff,#f6329a);
      color:#fff;font-weight:600;font-size:16px;cursor:pointer;
    }
    .toggle{text-align:center;margin-top:20px;font-size:15px;}
    .toggle a{color:#fff;font-weight:600;text-decoration:underline;cursor:pointer;}
    .hidden{display:none;}
    .error{color:#ffb3c6;font-size:14px;margin-top:-10px;margin-bottom:10px;text-align:center;}
  </style>
</head>
<body>

<div class="card">

<div id="loginForm" <?= $showRegister ? 'class="hidden"' : '' ?>>
  <h1>Hour Pizza</h1>
  <p class="subtitle">The Right Pizza. Right on Time.</p>

  <form method="POST">
    <div class="input-group">
      <label>Email Address</label>
      <input type="email" name="loginEmail" required />
    </div>

    <div class="input-group">
      <label>Password</label>
      <input id="loginPass" type="password" name="loginPass" required />
      <span class="eye" onclick="togglePassword('loginPass',this)">Show</span>
    </div>

    <?php if($loginError): ?>
      <p class="error"><?= $loginError ?></p>
    <?php endif; ?>

    <button class="btn-primary" name="login">Sign In</button>
  </form>

  <div class="toggle">
    <span>Don't have an account?</span>
    <a onclick="showRegister()"> Sign up</a>
  </div>
</div>

<div id="registerForm" <?= $showRegister ? '' : 'class="hidden"' ?>>
  <h1>Create Account</h1>
  <p class="subtitle">Join Hour Pizza today!</p>

  <form method="POST">
    <div class="input-group">
      <label>First Name</label>
      <input type="text" name="regFirstName" required />
    </div>

    <div class="input-group">
      <label>Last Name</label>
      <input type="text" name="regLastName" required />
    </div>

    <div class="input-group">
      <label>Email Address</label>
      <input type="email" name="regEmail" required />
    </div>

    <div class="input-group">
      <label>Password</label>
      <input id="regPass" type="password" name="regPass" required />
      <span class="eye" onclick="togglePassword('regPass',this)">Show</span>
    </div>

    <div class="input-group">
      <label>Confirm Password</label>
      <input id="regConfirm" type="password" name="regConfirm" required />
      <span class="eye" onclick="togglePassword('regConfirm',this)">Show</span>
    </div>

    <?php if($regError): ?>
      <p class="error"><?= $regError ?></p>
    <?php endif; ?>

    <button class="btn-primary" name="register">Create Account</button>
  </form>

  <div class="toggle">
    <span>Already have an account?</span>
    <a onclick="showLogin()"> Sign in</a>
  </div>
</div>

</div>

<script>
function showRegister(){
  document.getElementById("loginForm").classList.add("hidden");
  document.getElementById("registerForm").classList.remove("hidden");
}
function showLogin(){
  document.getElementById("registerForm").classList.add("hidden");
  document.getElementById("loginForm").classList.remove("hidden");
}
function togglePassword(id, el){
  const input = document.getElementById(id);
  if(input.type === "password"){
    input.type = "text";
    el.textContent = "Hide";
  } else {
    input.type = "password";
    el.textContent = "Show";
  }
}
</script>

</body>
</html>