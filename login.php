<?php
// login.php — upgraded, styled, redirect-safe, PHP5-friendly
session_start(); // Must be first; no output before this

// Ensure a CSRF token exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true));
}

// DB connection (update host/user/pass/dbname if needed)
$DB_HOST = "127.0.0.1";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "testdb";

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

$error = '';
$registered = isset($_GET['registered']) ? true : false;

// Process POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF validation
    $csrf_post = isset($_POST['csrf']) ? $_POST['csrf'] : '';
    if ($csrf_post === '' || $csrf_post !== $_SESSION['csrf_token']) {
        $error = "Invalid request (CSRF token).";
    } else {
        // Retrieve form values (PHP5‑compatible)
        $login    = isset($_POST['login'])    ? trim($_POST['login'])    : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';

        if ($login === '' || $password === '') {
            $error = "Please fill in all fields.";
        } else {
            // Prepared statement to fetch user
            $stmt = $conn->prepare(
              "SELECT id, username, email, password, role 
               FROM users 
               WHERE username=? OR email=? 
               LIMIT 1"
            );
            
            if (!$stmt) {
                $error = "Database error.";
            } else {  
                $stmt->bind_param("ss", $login, $login);
                $stmt->execute();
                $stmt->store_result();

                if ($stmt->num_rows === 1) {
                  $stmt->bind_result($id, $username, $email, $dbpass, $role);
                  $stmt->fetch();
                  
                  if (hash('sha256', $password) === $dbpass) {
                      session_regenerate_id(true);
                      $_SESSION['user_id'] = $id;
                      $_SESSION['username'] = $username;
                      $_SESSION['email'] = $email;
                      $_SESSION['role']     = $role;
                      $stmt->close();
                    $conn->close();
                      header("Location: dashboard.php");
                      exit;
                    } else {
                        $error = "Wrong password.";
                    }
                } else {
                    $error = "User not found.";
                }
                $stmt->close();
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Login</title>
<meta name="viewport" content="width=device-width,initial-scale=1">

<style>
/* -------------------------------------------------------
   Color vars
---------------------------------------------------------*/
:root{
  --bg-dark:#0f172a;
  --card:#020617;
  --accent:#00ff9c;
  --muted:#071029;
  --text:#00ff9c;
  --dark:#002020;
  --error-bg:rgba(255,62,62,.06);
  --ok-bg:rgba(0,255,124,.06);
  --error-border:rgba(255,62,62,.08);
  --ok-border:rgba(0,255,124,.08);
}

/* -------------------------------------------------------
   Layout reset
---------------------------------------------------------*/
html,body{height:100%;margin:0}
body{
  font-family:Inter, Arial, Helvetica, sans-serif;
  background: linear-gradient(180deg,#071026,#0a1222);
  display:flex;
  align-items:center;
  justify-content:center;
  padding:24px;
  color:var(--text);
}

/* -------------------------------------------------------
   Card container (larger, registration‑like size)
---------------------------------------------------------*/
.card{
  width:360px;
  max-width:96%;
  background:var(--card);
  padding:32px;
  border-radius:16px;
  box-shadow:0 12px 40px rgba(0,0,0,.6);
  border:1px solid rgba(0,255,156,.04);
  transform: translateY(0);
  transition: transform .25s ease;
}
.card:hover{ transform: translateY(-4px); }

/* -------------------------------------------------------
   Headings, text
---------------------------------------------------------*/
h2{
  font-size:32px;
  margin:0 0 8px;
  text-align:center;
}
p.lead{
  margin:0 0 20px;
  text-align:center;
  font-size:18px;
  color:rgba(255,255,255,0.65);
}

/* -------------------------------------------------------
   Labels and inputs
---------------------------------------------------------*/
label{
  display:block;
  font-size:14px;
  margin-top:12px;
  margin-bottom:6px;
  color:rgba(0,255,156,.85);
}
input[type="text"],
input[type="password"],
input[type="email"]{
  width:100%;
  padding:14px;
  border-radius:10px;
  border:1px solid rgba(0,0,0,.25);
  background:var(--muted);
  color:var(--text);
  box-sizing:border-box;
  font-size:15px;
  transition: box-shadow .15s, transform .08s;
}
input:focus{
  outline:none;
  box-shadow:0 6px 18px rgba(0,255,156,.06);
  transform:translateY(-1px);
}

/* -------------------------------------------------------
   Button
---------------------------------------------------------*/
.btn{
  width:100%;
  padding:14px;
  border-radius:10px;
  border:none;
  background:var(--accent);
  color:var(--dark);
  font-weight:700;
  font-size:15px;
  cursor:pointer;
  margin-top:18px;
  box-shadow:0 6px 18px rgba(0,255,156,.12);
  transition: transform .12s, box-shadow .12s;
}
.btn:hover{
  transform: translateY(-2px);
}

/* -------------------------------------------------------
   Messages
---------------------------------------------------------*/
.msg{
  padding:10px;
  border-radius:8px;
  margin-bottom:14px;
  font-size:14px;
}
.err{
  background:var(--error-bg);
  border:1px solid var(--error-border);
  color:#ff7b7b;
}
.ok{
  background:var(--ok-bg);
  border:1px solid var(--ok-border);
  color:#98ffcf;
}

/* Link */
a{
  color:var(--accent);
  text-decoration:none;
}
a:hover{text-decoration:underline;}

/* small text line */
.small{
  font-size:13px;
  color:rgba(255,255,255,.65);
  text-align:center;
  margin-top:12px;
}

/* -------------------------------------------------------
   Responsive tweaks
---------------------------------------------------------*/
@media (max-width:480px){
  .card{padding:20px;}
  h2{font-size:24px;}
}
</style>
</head>
<body>
  <div class="card" role="main">
    <h2>Welcome back</h2>
    <p class="lead">Log in to your account</p>

    <?php if ($registered): ?>
      <div class="msg ok">Registration successful — you can log in now.</div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <div class="msg err"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off" novalidate>
      <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

      <label for="login">Username or Gmail</label>
      <input id="login" name="login" type="text"
             placeholder="Enter your username or gmail" required
             value="<?php echo htmlspecialchars(isset($_POST['login']) ? $_POST['login'] : '', ENT_QUOTES, 'UTF-8'); ?>">

      <label for="password">Password</label>
      <input id="password" name="password" type="password"
             placeholder="Enter your password" required>

      <!-- optional strength bar area — currently unused for login but keeps layout similar to register -->
      <!-- you can remove if unwanted -->
      <div class="strength-bar" style="display:none;">
        <div class="strength-fill" id="strength-fill"></div>
      </div>

      <button class="btn" type="submit">Login</button>
    </form>

    <div class="small">Don't have an account? <a href="register.php">Register</a></div>
  </div>
</body>
</html>
