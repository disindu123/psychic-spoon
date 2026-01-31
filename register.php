<?php
session_start();  // ← MUST be first thing
require_once 'config.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $csrf = isset($_POST['csrf']) ? $_POST['csrf'] : '';
  if (!check_csrf($csrf)) {  
    $errors[] = 'Invalid CSRF token.';
  } else {
        $username = isset($_POST['username']) ? trim($_POST['username']) : '';
        $email    = isset($_POST['email']) ? trim($_POST['email']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $password2= isset($_POST['password2']) ? $_POST['password2'] : '';


    if (strlen($username) < 3) $errors[] = 'Username must be at least 3 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $password2) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
      // Check existing
      $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1");
      $stmt->execute([':u'=>$username, ':e'=>$email]);
      if ($stmt->fetch()) {
        $errors[] = 'Username or email already taken.';
      } else {
        $hash = hash('sha256', $password);
        $ins = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (:u, :e, :p)");
        $ins->execute([':u'=>$username, ':e'=>$email, ':p'=>$hash]);
        //header('Location: login.php?registered=1');
        //exit;
      }
    }
  }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Register</title>
  <style>
body {
  font-family:Arial;
  background: linear-gradient(180deg,#071026,#0a1222);
  color:#00ff9c;
  display:flex;
  align-items:center;
  justify-content:center;
  height:100vh;           /* full viewport height */
  margin:0;               /* remove default margins */
}

.card {
  background:#020617;
  padding:24px;          /* more padding inside */
  border-radius:12px;
  width:380px;           /* slightly bigger */
  box-shadow:0 10px 30px rgba(0,0,0,0.6);
  text-align: left; /* center text & button if not full-width */
  transform: translateY(0);
  transition: transform .25s ease;
}
.card:hover{ transform: translateY(-4px); }

.card h2 {
  text-align: center;
  font-size: 35px;  /* make heading bigger */
  margin-bottom: 15px; /* optional: add spacing below heading */
  margin-top:12px;
}

label{
  display:block;
  font-size:15px;
  margin-top:12px;
  margin-bottom:6px;
  color:rgba(0,255,156,.85);
}
input {
  width:100%;
  padding:10px;
  margin:6px 0;
  border-radius:6px;
  border:1px solid #233;
  background:#071029;
  color:#00ff9c;
  box-sizing: border-box;
}
.input-with-suffix {
  position: relative;
  width: 100%;
  margin-bottom: 12px;
}

.input-with-suffix input {
  width: 100%;
  padding: 10px 80px 10px 10px; /* leave space for the suffix */
  border-radius: 6px;
  border: 1px solid #233;
  background: #071029;
  color: #00ff9c;
  box-sizing: border-box;
}

.input-with-suffix .suffix {
  position: absolute;
  right: 10px;
  top: 65%;
  transform: translateY(-50%);
  color: #00ff9c;
  font-weight: bold;
  pointer-events: none; /* allows click inside input */
}

button {
  width:100%;             /* button same width as input */
  padding:12px;           /* slightly bigger button */
  border-radius:8px;
  border:none;
  background:var(--accent);
  color:var(--dark);
  font-weight:700;
  font-size:15px;
  cursor:pointer;
  background:#00ff9c;
  color:#002020;
  margin-top: 10px;
  display: block;
  box-shadow:0 6px 18px rgba(0,255,156,.12);
  transition: transform .12s, box-shadow .12s;
}
button:hover{
  transform: translateY(-2px);
}
/* Error box */
.err {
      background: #2b0b0b;
      padding: 8px;
      border-radius: 6px;
      margin-bottom: 8px;
      text-align: left;     /* align text inside error box */
    }
 /* Links */
 a {
      color: #00ff9c;
      text-decoration: none;
    }

    a:hover {
      text-decoration: underline;
    }

    p.lead{
  margin:0 0 13px;
  text-align:center;
  color:rgba(255,255,255,0.65);
  font-size:20px;
}
/* Password strength bar */
.strength-bar {
  height: 8px;
  border-radius: 6px;
  background: #333;
  margin-top: 4px;
  margin-bottom: 10px;
  overflow: hidden;
}
.strength-fill {
  height: 100%;
  width: 0;
  transition: width 0.3s;
  border-radius: 6px;
}
.small { font-size:13px; color:rgba(255,255,255,0.65); text-align:center; margin-top:12px }
.password-wrapper {
  position: relative;
  width: 100%;
}

.password-wrapper input {
  width: 100%;
  padding: 12px 40px 12px 12px; /* space for eye icon */
  border-radius: 8px;
  border: 1px solid rgba(0,0,0,0.25);
  background:#071029;
  color:#00ff9c;
  box-sizing: border-box;
  font-size:14px;
}

.toggle-password {
  position: absolute;
  right: 12px;
  top: 56%;
  transform: translateY(-50%);
  cursor: pointer;
  color: #00ff9c;
  font-size: 18px;
  transition: transform 0.3s ease, color 0.3s ease;
}

.toggle-password:hover {
  transform: translateY(-50%) scale(1.2);
  color: #98ffcf;
}

/* Confirm password status */
.confirm-status {
  display: block;
  margin-top: 6px;
  font-size: 16px;
  font-weight: bold;
  opacity: 0;
  transform: translateY(-5px);
  transition: opacity 0.4s, transform 0.4s;
}
.confirm-status.show {
  opacity: 1;
  transform: translateY(0);
}
.confirm-status.verified {
  color: #00ff9c;
  animation: bounce 0.3s ease;
}
.confirm-status.mismatch {
  color: #ff3e3e;
}

/* Bounce animation for verified */
@keyframes bounce {
  0% { transform: scale(0.9); }
  50% { transform: scale(1.1); }
  100% { transform: scale(1); }
}

  </style>
</head>
<body>
  <div class="card">
    <h2>Register</h2>
    <p class="lead">Create a new account</p>
    <?php if(!empty($errors)): ?>
      <div class="err"><?php echo e(implode('<br>', $errors)); ?></div>
    <?php endif; ?>
    <form method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
      <label>Username</label>
      <input name="username" id="username" type="username" placeholder="Ex : Disindu123" required value="<?php echo e(isset($_POST['username']) ? $_POST['username'] : ''); ?>">
      <div class="input-with-suffix">
  <label for="email">Gmail</label>
  <input name="email" id="email" type="text" 
       placeholder="Ex: yourname" 
       required 
       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email'], ENT_QUOTES, 'UTF-8') : ''; ?>">
      <span class="suffix">@gmail.com</span>
      </div>
      <label for="password">Password</label>
<div class="password-wrapper">
  <input name="password" id="password" type="password" placeholder="Enter your Password" required>
    <!-- Eye SVG icon -->
    <span class="toggle-password" id="togglePassword">
    <!-- Eye closed by default -->
    <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="#00ff9c" viewBox="0 0 24 24">
      <!-- Closed eye with eyebrow -->
      <path d="M12 4C6 4 1.73 8.11 0 12c1.73 3.89 6 8 12 8s10.27-4.11 12-8c-1.73-3.89-6-8-12-8zm0 14c-3.31 0-6-2.69-6-6 0-3.31 2.69-6 6-6 3.31 0 6 2.69 6 6 0 3.31-2.69 6-6 6zm0-10c-2.21 0-4 1.79-4 4 0 .44.07.86.21 1.25l5.04-5.04C12.86 8.07 12.44 8 12 8zm0 8c.44 0 .86-.07 1.25-.21l-5.04-5.04C8.07 11.14 8 11.56 8 12c0 2.21 1.79 4 4 4z"/>
    </svg>
  </span>
</div>
<div class="strength-bar">
  <div class="strength-fill" id="strength-fill"></div>
</div>
      <label>Confirm Password</label>
      <input name="password2" id="password2" type="password" placeholder="Confirm Password" required>
      <span id="confirm-status" class="confirm-status"></span>

      <div style="margin-top:10px">
        <button type="submit">Create account</button>
      </div>
    </form>
    <p style="margin-top:10px" class="small">Already have an account? <a href="login.php">Login</a></p>
  </div>
  <script>
// Password strength checker
const password = document.getElementById('password');
const strengthFill = document.getElementById('strength-fill');

password.addEventListener('input', function() {
    const val = password.value;
    let strength = 0;
    if (val.length >= 6) strength++;
    if (/[A-Z]/.test(val)) strength++;
    if (/[0-9]/.test(val)) strength++;
    if (/[\W]/.test(val)) strength++;

    // update strength bar
    let color = '#ff3e3e'; // red
    let width = '25%';
    if (strength === 2) { color = '#ffa500'; width = '50%'; }       // orange
    if (strength === 3) { color = '#ffff00'; width = '75%'; }       // yellow
    if (strength === 4) { color = '#00ff9c'; width = '100%'; }      // green

    strengthFill.style.width = width;
    strengthFill.style.background = color;
});
const passwordInput = document.getElementById('password');
const togglePassword = document.getElementById('togglePassword');

togglePassword.addEventListener('click', () => {
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
    } else {
        passwordInput.type = 'password';
    }
});

const emailInput = document.getElementById('email');

document.querySelector('form').addEventListener('submit', function () {
  let val = emailInput.value.trim();

  // If user did not type @gmail.com, append it
  if (val !== '' && !val.includes('@')) {
    emailInput.value = val + '@gmail.com';
  }
});
// Confirm password check
const password2 = document.getElementById('password2');
const confirmStatus = document.getElementById('confirm-status');

function checkConfirm() {
    if (password2.value === "") {
        confirmStatus.textContent = "";
        confirmStatus.className = "confirm-status";
        return;
    }

    if (password.value === password2.value) {
        confirmStatus.textContent = "✔ Verified";
        confirmStatus.className = "confirm-status show verified";
    } else {
        confirmStatus.textContent = "✖ Mismatch";
        confirmStatus.className = "confirm-status show mismatch";
    }
}

password.addEventListener('input', checkConfirm);
password2.addEventListener('input', checkConfirm);
</script>
</body>
</html>
