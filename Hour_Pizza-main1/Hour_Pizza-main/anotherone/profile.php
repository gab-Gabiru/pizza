<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// --- DATABASE CONNECTION ---
$host = 'localhost';
$dbname = 'hourpizza'; // <--- CHANGE THIS
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch latest user data
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Hour Pizza - Profile</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
<style>
  /* --- KEEPING YOUR EXACT CSS --- */
  body { margin: 0; font-family: "Inter", sans-serif; background: linear-gradient(180deg, #f4e6ff, #ffffff); padding-top: 70px; }
  .navbar { position: fixed; top: 0; left: 0; width: 100%; background: #fff; padding: 14px 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; z-index: 200; }
  .navbar h1 { margin: 0; font-size: 22px; color: #8200da; font-weight: 700; }
  .profile-card { max-width: 500px; margin: auto; background: #fff; padding: 28px; border-radius: 18px; box-shadow: 0 8px 25px rgba(0,0,0,0.1); animation: fadeIn .3s ease; }
  @keyframes fadeIn { from {opacity: 0; transform: translateY(10px);} to {opacity: 1; transform: translateY(0);} }
  .header { text-align: center; margin-bottom: 20px; }
  .header h2 { margin: 0; color: #8200da; font-size: 28px; }
  .input-group { margin-bottom: 18px; }
  .input-group label { font-weight: 600; display: block; margin-bottom: 6px; color: #444; }
  .input-group input, .input-group textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 10px; font-size: 15px; outline: none; transition: .2s; }
  input[disabled], textarea[disabled] { background: #f3f3f3; cursor: not-allowed; }
  .btn { width: 100%; padding: 14px; font-size: 16px; border-radius: 12px; font-weight: 600; cursor: pointer; border: none; }
  .btn-edit { background: #8200da; color: #fff; margin-bottom: 15px; }
  .btn-save { background: linear-gradient(90deg, #c32df1, #ff4f9a); color: #fff; display: none; }
  .btn-back { margin-top: 16px; padding: 12px; border-radius: 10px; background: white; border: 2px solid #8200da; color: #8200da; cursor: pointer; width: 100%; }
  .password-section { margin-top: 30px; border-top: 2px solid #eee; padding-top: 20px; }
  .password-section h3 { text-align: center; color: #8200da; font-size: 20px; }
  .toggle-btn { padding: 8px 12px; border-radius: 8px; border: none; background: #8200da; color: white; cursor: pointer; margin-left: 8px; }
  .match-text { font-size: 14px; margin-top: 4px; }
  .meter { height: 8px; background: #ddd; border-radius: 6px; overflow: hidden; margin-top: 6px; }
  .meter-fill { height: 100%; width: 0%; background: #ff4f9a; transition: width .3s; }
</style>
</head>
<body>

<header class="navbar">
  <h1>Hour Pizza</h1>
</header>

<div class="profile-card">
  <div class="header">
    <h2>Your Profile</h2>
  </div>

  <button class="btn btn-edit" id="editBtn" onclick="enableEdit()">Edit Profile</button>

  <form id="profileForm">
    <div class="input-group"><label>First Name</label><input disabled name="firstName" id="firstName" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>"></div>
    <div class="input-group"><label>Last Name</label><input disabled name="lastName" id="lastName" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>"></div>
    <div class="input-group"><label>Age</label><input disabled type="number" name="age" id="age" value="<?= $user['age'] ?>"></div>
    <div class="input-group"><label>Birthday</label><input disabled type="date" name="birthday" id="birthday" value="<?= $user['birthday'] ?>"></div>
    <div class="input-group"><label>Phone Number</label><input disabled name="phone" id="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>"></div>
    <div class="input-group"><label>Address</label><textarea disabled name="address" id="address"><?= htmlspecialchars($user['address'] ?? '') ?></textarea></div>
    
    <button type="button" class="btn btn-save" id="saveBtn" onclick="saveProfile()">Save Profile</button>
  </form>

  <div class="password-section">
    <h3>Account Security</h3>
    <div class="input-group">
      <label>Email (Cannot be changed)</label>
      <input disabled id="email" type="email" value="<?= htmlspecialchars($user['email']) ?>">
    </div>

    <div class="input-group">
      <label>Current Password</label>
      <div style="display:flex; align-items:center;">
        <input disabled type="password" id="currentPass" placeholder="Required for change">
        <button class="toggle-btn" onclick="toggleView('currentPass', this)">Show</button>
      </div>
    </div>

    <p id="togglePanel" style="cursor:pointer; color:#8200da; text-align:right; font-weight:600;">Change Password?</p>

    <div id="passwordPanel" style="display:none;">
      <div class="input-group">
        <label>New Password</label>
        <div style="display:flex; align-items:center;">
          <input type="password" id="newPass">
          <button class="toggle-btn" onclick="toggleView('newPass', this)">Show</button>
        </div>
        <div class="meter"><div class="meter-fill" id="strengthBar"></div></div>
      </div>

      <div class="input-group">
        <label>Confirm Password</label>
        <div style="display:flex; align-items:center;">
          <input type="password" id="confirmPass">
          <button class="toggle-btn" onclick="toggleView('confirmPass', this)">Show</button>
        </div>
        <p id="matchText" class="match-text"></p>
      </div>

      <button class="btn" style="background:#8200da; color:#fff;" onclick="updatePassword()">Update Password</button>
    </div>
  </div>

  <button class="btn-back" onclick="location.href='home.php'">Back to Home</button>
</div>

<script>
// ENABLE EDIT
function enableEdit() {
    document.querySelectorAll("#firstName, #lastName, #age, #birthday, #phone, #address")
      .forEach(el => el.disabled = false);
    document.getElementById("saveBtn").style.display = "block";
    document.getElementById("editBtn").style.display = "none";
}

// SAVE PROFILE VIA AJAX
async function saveProfile() {
    // Collect data specifically by the IDs in your HTML
    const profileData = {
        action: 'update_info',
        firstName: document.getElementById('firstName').value,
        lastName: document.getElementById('lastName').value,
        age: document.getElementById('age').value,
        birthday: document.getElementById('birthday').value,
        phone: document.getElementById('phone').value,
        address: document.getElementById('address').value
    };

    try {
        const response = await fetch('update_profile.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(profileData)
        });

        const result = await response.json();
        
        if (result.success) {
            alert("Profile updated successfully!");
            // Re-lock fields and hide save button
            document.querySelectorAll("input, textarea").forEach(el => {
                if(el.id !== 'newPass' && el.id !== 'confirmPass') el.disabled = true;
            });
            document.getElementById("saveBtn").style.display = "none";
            document.getElementById("editBtn").style.display = "block";
        } else {
            alert("Server Error: " + result.message);
        }
    } catch (error) {
        console.error('Error:', error);
        alert("Could not connect to update_profile.php. Ensure the file exists.");
    }
}
// PASSWORD LOGIC
document.getElementById("togglePanel").onclick = function () {
    const panel = document.getElementById("passwordPanel");
    panel.style.display = (panel.style.display === "none") ? "block" : "none";
    currentPass.disabled = false;
};

function toggleView(id, btn) {
    const input = document.getElementById(id);
    input.type = input.type === "password" ? "text" : "password";
    btn.textContent = btn.textContent === "Show" ? "Hide" : "Show";
}

// STRENGTH & MATCH (Your original logic)
document.getElementById("newPass").addEventListener("input", () => {
    const bar = document.getElementById("strengthBar");
    let score = 0;
    const val = newPass.value;
    if (val.length >= 6) score += 25;
    if (/[A-Z]/.test(val)) score += 25;
    if (/[0-9]/.test(val)) score += 25;
    if (/[^A-Za-z0-9]/.test(val)) score += 25;
    bar.style.width = score + "%";
});

document.getElementById("confirmPass").addEventListener("input", () => {
    const matchText = document.getElementById("matchText");
    const isMatch = newPass.value === confirmPass.value;
    matchText.textContent = isMatch ? "✔ Passwords match" : "✘ Passwords do not match";
    matchText.style.color = isMatch ? "green" : "red";
});

// UPDATE PASSWORD VIA AJAX
async function updatePassword() {
    const response = await fetch('update_profile.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'update_password',
            currentPass: currentPass.value,
            newPass: newPass.value,
            confirmPass: confirmPass.value
        })
    });

    const result = await response.json();
    if(result.success) {
        alert("Password updated!");
        location.reload();
    } else {
        alert(result.message);
    }
}
</script>
</body>
</html>