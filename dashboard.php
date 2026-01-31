<?php
// dashboard.php — cleaned, professional, working version
require_once __DIR__ . '/config.php'; // must create $conn and start session

// protect page
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// safe values
$email     = isset($_SESSION['email'])     ? $_SESSION['email']     : 'Not available';
$sessionId = session_id();
$username  = isset($_SESSION['username'])  ? $_SESSION['username']  : 'User';
$role      = isset($_SESSION['role'])      ? $_SESSION['role']      : 'member';

// safe display
$safeName = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');

// function to get client IP safely
function getUserIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($parts[0]);
    }
    if (!empty($_SERVER['REMOTE_ADDR'])) {
        return $_SERVER['REMOTE_ADDR'];
    }
    return 'Unknown';
}
$user_ip = getUserIP();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Dashboard — <?php echo $safeName; ?></title>

<style>
:root{
  --bg1:#0c0e17;
  --bg2:#161a2a;
  --card:#1f2234;
  --accent:#00ff9c;
  --dark:#002020;
  --text:#d0fff7;
  --muted:#121628;
  --soft:#ffffff11;
  --error:#ff4f4f;
}
*{box-sizing:border-box;}
body{
  margin:0;
  font-family:Inter,Arial,Helvetica,sans-serif;
  background:linear-gradient(180deg,var(--bg1),var(--bg2));
  color:var(--text);
  min-height:100vh;
  display:flex;
  flex-direction:column;
}
header{
  display:flex;
  align-items:center;
  justify-content:space-between;
  padding:18px 32px;
  border-bottom:1px solid var(--soft);
  backdrop-filter:blur(8px);
}
.logo{font-size:22px;font-weight:700;}
.controls{display:flex;align-items:center;gap:12px;}
.controls a{
  padding:8px 14px;
  border-radius:8px;
  border:none;
  font-weight:600;
  cursor:pointer;
  text-decoration:none;
  background:var(--accent);
  color:#001e1c;
  box-shadow:0 6px 18px rgba(0,255,156,.12);
  transition:transform .15s, box-shadow .15s;
}
.controls a:hover{
  transform:translateY(-2px);
}

/* text line under profile */
p.lead{
  margin:0 0 20px;
  text-align:center;
  font-size:16px;
  color:rgba(255,255,255,0.65);
}

/* Button style if needed */
.btn{
  width:30%;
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

main{
  flex:1;
  display:grid;
  grid-template-columns:260px 1fr;
  gap:20px;
  padding:24px 32px;
}
@media(max-width:920px){
  main{grid-template-columns:1fr;}
}

.aside{
  display:flex;
  flex-direction:column;
  gap:18px;
}

.profile{
  background:var(--card);
  padding:20px;
  border-radius:14px;
  border:1px solid rgba(0,255,156,.04);
  box-shadow:0 10px 30px rgba(0,0,0,.6);
  text-align:center;
  position:relative;
  overflow:hidden;
  transition:transform .2s;
}
.profile:hover{transform:translateY(-3px);}
.avatar{
  width:88px;height:88px;
  border-radius:50%;
  background:linear-gradient(135deg,#06202a,#001b18);
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:30px;color:var(--accent);font-weight:700;
  margin:0 auto 12px;
}
.username{font-size:20px;font-weight:700;margin-bottom:4px;}
.role{font-size:13px;color:rgba(255,255,255,.65);margin-bottom:12px;}
.action-links a{
  display:block;
  text-decoration:none;
  font-size:14px;
  color:var(--text);
  border-radius:6px;
  padding:8px 10px;
  transition:background .2s;
}
.action-links a:hover{
  background:rgba(255,255,255,.05);
}

.panel{
  background:var(--card);
  padding:22px;
  border-radius:14px;
  border:1px solid rgba(0,255,156,.03);
  box-shadow:0 12px 40px rgba(0,0,0,.6);
  transition:transform .2s;
}
.panel:hover{transform:translateY(-2px);}
.panel h2{margin:0 0 8px;font-size:22px;}
.panel p.small{margin:0 0 14px;font-size:13px;color:rgba(255,255,255,.7);}

/* Stats grid */
.stats-grid{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(140px,1fr));
  gap:14px;
}
.stat{
  background:rgba(255,255,255,.02);
  padding:14px;
  border-radius:10px;
  text-align:left;
  border:1px solid rgba(255,255,255,.02);
}
.stat h3{margin:0;font-size:18px;color:var(--accent);}
.stat p{margin:6px 0 0;font-size:13px;color:rgba(255,255,255,.76);}

/* Device info box */
.device-info{
  background:var(--card);
  padding:16px;
  border-radius:14px;
  border:1px solid rgba(0,255,156,.03);
  box-shadow:0 8px 24px rgba(0,0,0,.5);
  transition:transform .2s;
}
.device-info:hover{transform:translateY(-2px);}
.device-info h3{margin:0 0 8px;font-size:18px;color:var(--accent);}
.device-info ul{list-style:none;margin:0;padding:0;}
.device-info li{
  font-size:14px;
  margin:8px 0;
  display:flex;
  align-items:center;
}
.device-info li span{margin-left:8px;}

/* Icons */
.icon{
  display:inline-block;
  width:20px;
  height:20px;
  fill:var(--accent);
}

/* copy-click text style */
.copy-text{
  cursor:pointer;
  color:var(--accent);
  display:inline-block;
  margin-top:8px;
  transition:opacity .2s, transform .2s;
}
.copy-text:hover{
  opacity:.85;
  transform:translateY(-1px);
}
</style>
</head>
<body>

<header>
  <div class="logo">MyApp • Dashboard</div>
  <div class="controls">
    <a href="logout.php">Logout</a>
  </div>
</header>

<main>
  <!-- Left column -->
  <aside class="aside">
    <div class="profile">
      <div class="avatar">
        <?php
          $parts = preg_split('/\s+/', $safeName);
          $initials = '';
          foreach ($parts as $p) {
            if ($p !== '') $initials .= mb_strtoupper(mb_substr($p,0,1));
          }
          echo htmlspecialchars(substr($initials,0,2), ENT_QUOTES, 'UTF-8');
        ?>
      </div>
      <div class="username"><?php echo $safeName; ?></div>
      <div class="role"><?php echo ($role === 'admin') ? 'Administrator' : 'Member'; ?></div>

      <!-- Email and Session -->
      <p class="lead" style="margin-top:20px;">
        <strong>Gmail:</strong>
        <span class="copy-text" onclick="copyText(this)"
              data-copy="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
          <?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>
        </span>
      </p>

      <p class="lead" style="margin-top:10px;">
        <strong>Session ID:</strong>
        <span class="copy-text" onclick="copyText(this)"
              data-copy="<?php echo htmlspecialchars($sessionId, ENT_QUOTES, 'UTF-8'); ?>">
          <?php echo htmlspecialchars($sessionId, ENT_QUOTES, 'UTF-8'); ?>
        </span>
      </p>

      <div class="action-links">
        <a href="dashboard.php">Overview</a>
        <?php if ($role === 'admin'): ?>
          <a href="#">Manage users</a>
          <a href="#">Site settings</a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Device info box -->
    <div class="device-info" id="deviceInfo">
      <h3>Device info</h3>
      <ul>
        <!-- IP Address -->
        <li>
          <svg class="icon" viewBox="0 0 24 24">
            <path d="M12 2a2 2 0 00-2 2v16a2 2 0 004 0V4a2 2 0 00-2-2z"/>
          </svg>
          <span id="ipAddress"><?php echo htmlspecialchars($user_ip, ENT_QUOTES, 'UTF-8'); ?></span>
        </li>
        
        <!-- Device Type -->
        <li>
          <svg class="icon" viewBox="0 0 24 24">
            <path d="M4 6h16v12H4V6zm0-2c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2H4z"/>
          </svg>
          <span id="deviceType">Detecting...</span>
        </li>

        <!-- Browser Info -->
        <li>
          <svg class="icon" viewBox="0 0 24 24">
            <path d="M12 2a10 10 0 100 20 10 10 0 000-20zm0 18c-4.41 0-8-3.59-8-8 0-.68.08-1.34.21-1.98l10.77 10.77c-.64.13-1.3.21-1.98.21zm6.79-2.02L8.02 5.21A7.964 7.964 0 0118 12c0 1.17-.28 2.27-.78 3.26z"/>
          </svg>
          <span id="browserInfo">Detecting...</span>
        </li>

        <!-- OS Info -->
        <li>
          <svg class="icon" viewBox="0 0 24 24">
            <path d="M12 0C5.37 0 0 5.37 0 12c0 6.63 5.37 12 12 12s12-5.37 12-12C24 5.37 18.63 0 12 0zm0 22c-5.53 0-10-4.47-10-10S6.47 2 12 2s10 4.47 10 10-4.47 10-10 10z"/>
          </svg>
          <span id="osInfo">Detecting...</span>
        </li>

        

        <!-- Battery Status -->
        <li>
          <svg class="icon" viewBox="0 0 24 24">
            <path id="batIcon" d="M16 4h-1V2h-6v2H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 16H8V6h8v14z"/>
          </svg>
          <span id="batteryStatus">Checking...</span>
        </li>

        <!-- Daily Visitors -->
        <li>
          <svg class="icon" viewBox="0 0 24 24">
            <path d="M12 12c2.7 0 4.88-2.18 4.88-4S14.7 2.24 12 2.24 7.12 4.42 7.12 7.12 9.3 12 12 12zm0 2c-3.3 0-9.88 1.65-9.88 4v2h19.76v-2c0-2.35-6.58-4-9.88-4z"/>
          </svg>
          <span id="dailyVisitors">—</span>
        </li>
      </ul>
    </div>

  </aside>

  <!-- Right column -->
  <section class="panel">
    <h2>Welcome back, <?php echo $safeName; ?> 👋</h2>
    <p class="small">Here’s a quick overview of your account and live stats.</p>

    <div class="stats-grid" id="statsGrid">
      <div class="stat" style="margin-top:10px">
        <h3>Total users</h3>
        <p id="totalUsers">—</p>
      </div>
      <div class="stat" style="margin-top:10px">
        <h3>Admins</h3>
        <p id="adminCount">—</p>
      </div>
      <div class="stat" style="margin-top:10px">
        <h3>Newest user</h3>
        <p id="newUser">—</p>
      </div>
      <div class="stat" style="margin-top:10px">
        <h3>Status</h3>
        <p>Logged in: <strong>Yes</strong></p>
      </div>
    </div>

    <div style="margin-top:18px">
      <button id="refreshStats" class="btn">Refresh stats</button>
    </div>
  </section>
</main>

<script>
// COPY TO CLIPBOARD
function copyText(el){
  var text = el.getAttribute('data-copy') || el.innerText || '';
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(text).then(function(){
      showCopied(el);
    }).catch(function(){
      fallbackCopy(text, el);
    });
  } else {
    fallbackCopy(text, el);
  }

  function fallbackCopy(text, el){
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.left = '-9999px';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); showCopied(el); } catch(e) { /* ignore */ }
    document.body.removeChild(ta);
  }

  function showCopied(el){
    var old = el.innerText;
    el.innerText = 'Copied ✓';
    el.style.color = 'var(--accent)';
    setTimeout(function(){
      el.innerText = old;
      el.style.color = '';
    }, 1200);
  }
}

// MAIN ONLOAD: device/browser/os + battery + visitors + stats
window.onload = function(){
  // --------- device / browser / os ----------
  var ua = navigator.userAgent;

  var device = 'Desktop';
  if (/mobile/i.test(ua)) device = 'Mobile';
  else if (/tablet/i.test(ua)) device = 'Tablet';
  document.getElementById('deviceType').textContent = device;

  var browser = 'Unknown';
  if (ua.includes('Chrome') && !ua.includes('Edge')) browser = 'Chrome';
  else if (ua.includes('Firefox')) browser = 'Firefox';
  else if (ua.includes('Safari') && !ua.includes('Chrome')) browser = 'Safari';
  else if (ua.includes('Edge')) browser = 'Edge';
  document.getElementById('browserInfo').textContent = browser;

  var os = 'Unknown OS';
  if (ua.includes('Windows')) os = 'Windows';
  else if (ua.includes('Mac')) os = 'macOS';
  else if (ua.includes('Linux')) os = 'Linux';
  else if (ua.includes('Android')) os = 'Android';
  else if (ua.includes('iPhone')) os = 'iOS';
  document.getElementById('osInfo').textContent = os;

  // --------- battery ----------
  var batStatus = document.getElementById('batteryStatus');
  var batIcon   = document.getElementById('batIcon'); // defined in markup
  if (navigator.getBattery) {
    navigator.getBattery().then(function(battery){
      function update(){
        var lvl = Math.round(battery.level * 100);
        var chargingText = battery.charging ? ' (charging)' : ' (not charging)';
        batStatus.textContent = lvl + '%' + chargingText;
        if (lvl > 75) batIcon.style.fill = 'var(--accent)';
        else if (lvl > 30) batIcon.style.fill = 'gold';
        else batIcon.style.fill = 'var(--error)';
      }
      battery.addEventListener('levelchange', update);
      battery.addEventListener('chargingchange', update);
      update();
    }).catch(function(){
      batStatus.textContent = 'Unavailable';
    });
  } else {
    batStatus.textContent = 'Not supported';
  }

  // --------- visitors + stats ----------
  fetchVisitors();
  fetchStats();
};

// FETCH DAILY VISITORS
function fetchVisitors(){
  fetch('daily_visitors.php')
    .then(function(res){ return res.text(); })
    .then(function(count){
      document.getElementById('dailyVisitors').textContent = count;
    })
    .catch(function(err){
      console.error('Visitors fetch failed:', err);
    });
}

// FETCH OTHER STATS
function fetchStats(){
  fetch('stats.php', {credentials:'same-origin'})
    .then(function(r){ return r.json(); })
    .then(function(data){
      if(data && data.success){
        animateNumber('totalUsers', data.total_users);
        animateNumber('adminCount', data.admins);
        document.getElementById('newUser').textContent = data.latest_user || '—';
      }
    })
    .catch(function(err){
      console.error('Stats fetch failed:', err);
    });
}

// NUMBER ANIMATION
function animateNumber(id, to){
  var el = document.getElementById(id);
  var from = parseInt(el.textContent.replace(/\D/g,'')) || 0;
  var start = Date.now();
  var duration = 700;
  function tick(){
    var now = Date.now();
    var t = (now - start) / duration;
    if(t>1) t=1;
    var v = Math.floor(from + (to - from) * t);
    el.textContent = v;
    if(t<1) requestAnimationFrame(tick);
  }
  tick();
}

// refresh stats button
document.getElementById('refreshStats').addEventListener('click', function(){
  fetchStats();
});
</script>

</body>
</html>
