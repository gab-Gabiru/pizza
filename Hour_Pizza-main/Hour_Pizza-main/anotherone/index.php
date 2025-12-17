<?php
session_start();
include "db_connect.php"; // Make sure this connects to your DB

// If user already logged in, redirect to home
if(isset($_SESSION['user_id'])){
    header("Location: home.php");
    exit;
}

// Handle login form submission
if(isset($_POST['action']) && $_POST['action'] === 'login'){
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if($user && password_verify($password, $user['password'])){
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_first'] = $user['first_name'];
        header("Location: home.php");
        exit;
    } else {
        $login_error = "Invalid email or password.";
    }
}

// Handle registration form submission
if(isset($_POST['action']) && $_POST['action'] === 'register'){
    $first = $_POST['first_name'];
    $last = $_POST['last_name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm = $_POST['confirm'];

    if($password !== $confirm){
        $register_error = "Passwords do not match.";
    } else {
        // Hash password
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // Insert into DB
        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $first, $last, $email, $hash);

        if($stmt->execute()){
            $register_success = "Account created successfully! You can login now.";
        } else {
            $register_error = "Error: " . $stmt->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hour Pizza - Login/Register</title>
<style>
body{font-family:Inter,sans-serif;background:linear-gradient(160deg,#59168b,#8200da,#e50076);display:flex;justify-content:center;align-items:center;min-height:100vh;color:#fff;}
.card{width:100%;max-width:420px;background:rgba(255,255,255,.12);backdrop-filter:blur(10px);border-radius:20px;padding:32px;}
input{width:100%;padding:12px;margin:8px 0;border-radius:8px;border:none;}
button{width:100%;padding:12px;border:none;border-radius:12px;background:linear-gradient(90deg,#ac46ff,#f6329a);color:#fff;font-weight:600;cursor:pointer;}
.error{color:#ffb3c6;text-align:center;}
.success{color:#a6ff6f;text-align:center;}
.hidden{display:none;}
a{cursor:pointer;color:#fff;text-decoration:underline;}
</style>
</head>
<body>
<div class="card">

<!-- LOGIN FORM -->
<div id="loginForm" <?php if(isset($_POST['action']) && $_POST['action']==='register') echo 'class="hidden"'; ?>>
<h2>Login</h2>
<?php if(isset($login_error)) echo "<p class='error'>$login_error</p>"; ?>
<form method="POST">
<input type="hidden" name="action" value="login">
<input type="email" name="email" placeholder="Email" required>
<input type="password" name="password" placeholder="Password" required>
<button type="submit">Login</button>
</form>
<p>Don't have an account? <a onclick="showRegister()">Sign up</a></p>
</div>

<!-- REGISTER FORM -->
<div id="registerForm" <?php if(!isset($_POST['action']) || $_POST['action']==='login') echo 'class="hidden"'; ?>>
<h2>Create Account</h2>
<?php 
if(isset($register_error)) echo "<p class='error'>$register_error</p>";
if(isset($register_success)) echo "<p class='success'>$register_success</p>";
?>
<form method="POST">
<input type="hidden" name="action" value="register">
<input type="text" name="first_name" placeholder="First Name" required>
<input type="text" name="last_name" placeholder="Last Name" required>
<input type="email" name="email" placeholder="Email" required>
<input type="password" name="password" placeholder="Password" required>
<input type="password" name="confirm" placeholder="Confirm Password" required>
<button type="submit">Create Account</button>
</form>
<p>Already have an account? <a onclick="showLogin()">Sign in</a></p>
</div>

</div>

<script>
function showRegister(){
  document.getElementById('loginForm').classList.add('hidden');
  document.getElementById('registerForm').classList.remove('hidden');
}
function showLogin(){
  document.getElementById('registerForm').classList.add('hidden');
  document.getElementById('loginForm').classList.remove('hidden');
}
</script>
</body>
</html>
