<?php 
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_login'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_login'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$stmtUsers = $conn->prepare("SELECT id, firstname, lastname FROM users WHERE u_role = 'user' AND id != ?");
$stmtUsers->execute([$user_id]);
$users = $stmtUsers->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8" />
<title>หน้าหลักผู้ใช้</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
<style>
:root {
  --bg:#f5f7fb;
  --nav:#111;
  --card:#fff;
  --text:#0f172a;
  --muted:#64748b;
  --accent:#3498db;
  --ring: rgba(52,152,219,.35);
  --shadow: 0 12px 30px rgba(0,0,0,.18);
  --shadow-sm: 0 6px 18px rgba(0,0,0,.12);
  --radius: 14px;
}

*{box-sizing:border-box}

body {
  margin:0;
  font-family:'Segoe UI', system-ui, -apple-system, Roboto, Arial, sans-serif;
  background: var(--bg);
  color: var(--text);
}

/* Navbar */
.navbar {
  background: var(--nav);
  color: white;
  padding: 10px 20px;
  display:flex;
  justify-content:space-between;
  align-items:center;
  position:sticky;
  top:0;
  z-index:1000;
  border-bottom:1px solid rgba(255,255,255,.08);
  backdrop-filter: saturate(140%) blur(6px);
}
.navbar h1 { margin:0; font-size:18px; letter-spacing:.2px; }

.right-section { display:flex; align-items:center; justify-content:flex-end; gap:16px; }
.icon-wrapper { display:flex; align-items:center; gap:12px; }
.icon-group { position:relative; }

/* ===== ปรับ icon-button เป็น Facebook style ===== */
.icon-button {
  background: rgba(25, 24, 24, 0.08);      /* สีฟ้า Facebook */
  color: #fff;              /* ไอคอนสีขาว */
  width: 40px;
  height: 40px;
  border-radius: 50%;
  border: none;
  display: grid;
  place-items: center;
  font-size: 18px;
  cursor: pointer;
  box-shadow: 0 2px 6px rgba(0,0,0,0.2);
  transition: transform .14s ease, box-shadow .2s ease;
}
.icon-button:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0,0,0,0.25);
}
.icon-button:active {
  transform: translateY(0);
  box-shadow: 0 2px 6px rgba(0,0,0,0.2);
}
.icon-button.active, .icon-button:focus-visible {
  box-shadow: 0 0 0 6px var(--ring);
}

/* badge */
.badge {
  position:absolute;
  top:-2px; right:-2px;
  background:#ef4444;
  color:white;
  border-radius:999px;
  padding:0 6px;
  min-width:18px; height:18px;
  line-height:18px;
  font-size:12px;
  font-weight:700;
  display:none;
  transform-origin:center;
}
@keyframes bump {0%{transform:scale(.8)} 40%{transform:scale(1.1)} 100%{transform:scale(1)}}
.badge.bump { animation:bump .35s ease; }

/* Dropdown */
.user-dropdown {
  position:absolute;
  top:46px;
  right:0;
  background:var(--card);
  border:1px solid rgba(15,23,42,.06);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  min-width:220px;
  overflow:hidden;
  opacity:0; visibility:hidden; pointer-events:none;
  transform-origin: top right;
  transform: scale(.98) translateY(-6px);
  transition: opacity .18s ease, transform .18s ease, visibility .18s ease;
  z-index:999;
}
.user-dropdown::before {
  content:"";
  position:absolute;
  top:-6px; right:18px;
  width:12px; height:12px;
  background:var(--card);
  border-left:1px solid rgba(15,23,42,.06);
  border-top:1px solid rgba(15,23,42,.06);
  transform:rotate(45deg);
  z-index:-1;
}
.user-dropdown.show { opacity:1; visibility:visible; pointer-events:auto; transform: scale(1) translateY(0); }
.user-dropdown ul { list-style:none; margin:6px 0; padding:6px 0; max-height:320px; overflow-y:auto; }
.user-dropdown li { display:flex; align-items:center; gap:8px; padding:10px 14px; cursor:pointer; color:var(--text); background:transparent; transition: background .15s ease, color .15s ease; user-select:none;}
.user-dropdown li:hover { background:#f1f5f9; }
.user-dropdown li:active { background:#e2e8f0; }
#notifDropdown { min-width:280px; }
#notifList li { white-space:normal; line-height:1.35; }
#notifList li.notif-read {
  background: #f1f5f9 !important;
}

/* ปุ่มออกจากระบบ */
.logout { background: linear-gradient(180deg, #2e2e2e, #202020); color:white; text-decoration:none; padding:8px 14px; border-radius:10px; font-size:14px; border:1px solid rgba(255,255,255,.08); transition: transform .15s ease, background .2s ease, box-shadow .2s ease; }
.logout:hover { transform: translateY(-1px); box-shadow: var(--shadow-sm); }

/* Content */
.content { padding:30px; text-align:center; }

/* Popup */
#popup-alert { position: fixed; inset:0; display:none; justify-content:center; align-items:center; z-index:9999; background: rgba(2,6,23,.48); backdrop-filter: blur(2px); padding:20px; }
#popup-alert.open { display:flex; }
.popup-box { background:var(--card); padding:22px; border-radius:16px; box-shadow:var(--shadow); text-align:left; width:520px; max-width:92vw; max-height:88vh; overflow:hidden; display:grid; gap:10px; transform:translateY(6px); opacity:0; transition: transform .2s ease, opacity .2s ease;}
#popup-alert.open .popup-box { transform:translateY(0); opacity:1; }
.popup-box h3 { margin:0 0 6px; color:var(--accent); font-size:18px; }
.popup-box p { margin:0; color:var(--text); }

/* Actions button */
.actions { display:flex; justify-content:flex-end; gap:8px; margin-top:10px; }

/* ===== ปุ่มทั่วไป ===== */
.btn {
  padding:8px 14px;
  border:none;
  border-radius:10px;
  cursor:pointer;
  background:var(--accent);
  color:#fff;
  font-weight:600;
  transition: transform .15s ease, box-shadow .2s ease, opacity .2s ease;
}
.btn:hover { transform:translateY(-1px); box-shadow: var(--shadow-sm); }
.btn:active { transform:translateY(0); }

/* ===== ปุ่มแจ้งกู้ภัยแบบ Facebook ===== */
#rescueBtn {
  background:#1877F2;
  color:#fff;
  border-radius:20px;
  padding:8px 18px;
  font-weight:600;
  box-shadow:0 2px 6px rgba(0,0,0,0.2);
  transition: transform .15s ease, box-shadow .2s ease;
}
#rescueBtn:hover { transform:translateY(-1px); box-shadow:0 4px 12px rgba(0,0,0,0.25); }
#rescueBtn:active { transform:translateY(0); box-shadow:0 2px 6px rgba(0,0,0,0.2); }

/* ===== ปุ่มส่งใน notifList ===== */
.notif-send-btn {
  background:#1877F2;
  color:#fff;
  border-radius:50%;
  width:30px;
  height:30px;
  font-size:14px;
  display:flex;
  justify-content:center;
  align-items:center;
  box-shadow:0 2px 6px rgba(0,0,0,0.2);
  transition: transform .14s ease, box-shadow .2s ease;
}
.notif-send-btn:hover { transform:translateY(-1px); box-shadow:0 4px 12px rgba(0,0,0,0.25); }
.notif-send-btn:active { transform:translateY(0); box-shadow:0 2px 6px rgba(0,0,0,0.2); }

/* Map */
#map-container { width:100%; height:260px; margin-top:8px; display:none; border-radius:12px; overflow:hidden; border:1px solid #e2e8f0;}
#map-frame { width:100%; height:100%; border:0; }

/* Scrollbar */
.user-dropdown ul::-webkit-scrollbar { width:10px;}
.user-dropdown ul::-webkit-scrollbar-thumb { background:#cbd5e1; border-radius:999px; border:2px solid transparent; background-clip: content-box; }

/* Responsive */
@media(max-width:540px){
  .icon-button{ width:38px; height:38px;}
  .navbar h1{font-size:16px;}
  #notifDropdown{min-width:76vw; right:-6px;}
}

/* Reduced motion */
@media(prefers-reduced-motion: reduce){
  .icon-button,.user-dropdown,.popup-box{transition:none;}
  .badge.bump{animation:none;}
}

#notifList .notif-dot {
  display: inline-block;
  width: 10px;
  height: 10px;
  background: #3498db;
  border-radius: 50%;
  margin-right: 8px;
  vertical-align: middle;
}
</style>
</head>
<body>

<div class="navbar">
  <h1>ระบบแจ้งเตือน</h1>
  <div class="right-section">
    <div class="icon-wrapper">
      <!-- User icon -->
      <div class="icon-group">
        <button class="icon-button" id="userIcon" aria-expanded="false" aria-controls="userDropdown"><i class="fas fa-user" aria-hidden="true"></i></button>
        <div class="user-dropdown" id="userDropdown">
  <ul id="userList">
    <?php foreach($users as $u): ?>
      <li data-user-id="<?= $u['id'] ?>" onclick="window.location.href='userdata.php?id=<?= $u['id'] ?>'">
  <span class="online-dot"></span>
  <i class="fa-regular fa-id-badge" style="opacity:.8"></i>
  <?= htmlspecialchars($u['firstname'].' '.$u['lastname']) ?>
</li>

    <?php endforeach; ?>
  </ul>
</div>
      </div>

      <!-- Bell icon -->
      <div class="icon-group">
        <button class="icon-button" id="bellIcon" aria-expanded="false" aria-controls="notifDropdown">
          <i class="fas fa-bell" aria-hidden="true"></i>
          <span class="badge" id="notifCount">0</span>
        </button>
        <div class="user-dropdown" id="notifDropdown" style="top:35px; right:0;">
          <ul id="notifList"><li><i class="fa-regular fa-circle-check" style="opacity:.7"></i> ไม่มีแจ้งเตือน</li></ul>
        </div>
      </div>
    </div>

    <a href="logout.php" class="logout">ออกจากระบบ</a>
  </div>
</div>

<div id="popup-alert">
  <div class="popup-box">
    <h3>แจ้งเตือน</h3>
    <p id="alert-text"></p>
    <div id="map-container">
      <iframe id="map-frame" frameborder="0" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
    <div class="actions">
      <button class="btn" id="rescueBtn" style="background:#e74c3c" onclick="sendRescue()">แจ้งกู้ภัย</button>
      <button class="btn" onclick="closeAlert()">ปิด</button>
    </div>
  </div>
</div>

<script>
const userIcon = document.getElementById('userIcon');
const userDropdown = document.getElementById('userDropdown');
const bellIcon = document.getElementById('bellIcon');
const notifDropdown = document.getElementById('notifDropdown');
const notifList = document.getElementById('notifList');
const notifCount = document.getElementById('notifCount');

let isDropdownOpen = false;
let unreadCount = 0;
let lastBellAlertId = parseInt(localStorage.getItem("lastBellAlertId")||"0");
let bellAlerts = [];
let popupOpen = false;

function closeAllMenus(){
  userDropdown.classList.remove('show');
  notifDropdown.classList.remove('show');
  userIcon.classList.remove('active');
  bellIcon.classList.remove('active');
  userIcon.setAttribute('aria-expanded','false');
  bellIcon.setAttribute('aria-expanded','false');
  isDropdownOpen = false;
}

userIcon.addEventListener('click', ()=>{
  const show = !userDropdown.classList.contains('show');
  closeAllMenus();
  if(show){
    userDropdown.classList.add('show');
    userIcon.classList.add('active');
    userIcon.setAttribute('aria-expanded','true');
  }
});

bellIcon.addEventListener('click', ()=>{
  const show = !notifDropdown.classList.contains('show');
  closeAllMenus();
  if(show){
    notifDropdown.classList.add('show');
    bellIcon.classList.add('active');
    bellIcon.setAttribute('aria-expanded','true');
    unreadCount = 0;
    updateBadge();
  }
});

function updateBadge(){
  if(unreadCount>0){
    notifCount.style.display='inline-block';
    notifCount.textContent=unreadCount;
    notifCount.classList.remove('bump');
    void notifCount.offsetWidth;
    notifCount.classList.add('bump');
  } else {
    notifCount.style.display='none';
  }
}

function renderBellAlerts(){
  notifList.innerHTML='';
  if(bellAlerts.length===0){
    notifList.innerHTML='<li><i class="fa-regular fa-circle-check" style="opacity:.7"></i> ไม่มีแจ้งเตือน</li>';
    return;
  }
  bellAlerts.forEach((alert, idx)=>{
    const li = document.createElement("li");
    li.style.display='flex'; li.style.justifyContent='space-between'; li.style.alignItems='center';
    li.innerHTML=`
      <a href="userdata.php?id=${alert.user_id}" target="_blank" style="text-decoration:none; color:inherit; flex:1;">
        ${!alert.read ? '<span class="notif-dot"></span>' : ''}
        <i class="fa-regular fa-bell" style="opacity:.7"></i> ${alert.message}<br>
        <small style="color:var(--muted)">เวลา: ${alert.time}</small>
      </a>
      <button class="notif-send-btn" onclick="event.stopPropagation(); sendRescue(${alert.user_id}, \`${alert.message}\`);">
        <i class="fas fa-paper-plane"></i>
      </button>
    `;
    li.classList.toggle('notif-read', !!alert.read);
    li.querySelector('a').addEventListener('click', (e)=>{
      markAlertRead(idx, li);
    });
    li.querySelector('button').addEventListener('click', (e)=>{
      markAlertRead(idx, li);
    });
    notifList.appendChild(li);
  });
}

// ฟังก์ชัน highlight
function highlightNotifLi(li){
  notifList.querySelectorAll('li').forEach(el=>el.classList.remove('notif-read'));
  li.classList.add('notif-read');
}

function checkBellAlert(){
  fetch('check_alert.php?last=' + lastBellAlertId)
  .then(res=>res.json())
  .then(data=>{
    if(data && data.alert_id && data.alert_id>lastBellAlertId){
      lastBellAlertId=data.alert_id;
      localStorage.setItem('lastBellAlertId', lastBellAlertId);
      const timeStr = new Date(data.created_at).toLocaleTimeString('th-TH',{hour:'2-digit',minute:'2-digit',second:'2-digit'});
      bellAlerts.unshift({
        id:data.alert_id,
        message:data.message,
        user_id:data.user_id,
        time:timeStr,
        lat:data.lat,
        lng:data.lng,
        read: false // เพิ่มสถานะยังไม่ได้อ่าน
      });
      unreadCount++;
      updateBadge();
      renderBellAlerts();
      showPopupAlert(bellAlerts[0]);
    }
  })
  .catch(err=>console.error(err));
}

setInterval(checkBellAlert,2000);


// Unlock audio policy
document.addEventListener('DOMContentLoaded', () => {
  const popupSound = document.getElementById('popup-sound');
  function unlockAudio() {
    if(popupSound){
      popupSound.play().then(()=>popupSound.pause()).catch(()=>{});
      document.removeEventListener('click', unlockAudio);
    }
  }
  document.addEventListener('click', unlockAudio);
});

function showPopupAlert(alert){
  if(popupOpen) return;
  document.getElementById('alert-text').textContent = alert.message;

  const mapCont = document.getElementById('map-container');
  const mapFrame = document.getElementById('map-frame');

  if(alert.lat && alert.lng){
    mapCont.style.display='block';
    mapFrame.src = `https://www.google.com/maps?q=${alert.lat},${alert.lng}&hl=th&z=16&output=embed`;
  } else {
    mapCont.style.display='none';
  }

  document.getElementById('popup-alert').classList.add('open');
  popupOpen = true;

  const popupSound = document.getElementById('popup-sound');
  if(popupSound){
    popupSound.pause();
    popupSound.currentTime = 0;
    popupSound.volume = 0.3;
    popupSound.loop = true;
    popupSound.play().catch(err=>{
      console.warn("⚠️ Browser blocked autoplay หรือ error:", err);
    });
  }
}

function closeAlert(){
  document.getElementById('popup-alert').classList.remove('open');
  popupOpen = false;
  const popupSound = document.getElementById('popup-sound');
  if(popupSound){
    popupSound.pause();
    popupSound.currentTime = 0;
    popupSound.loop = false;
  }
}

function sendRescue(userId, message) {
    const btn = event?.currentTarget || document.getElementById('rescueBtn');
    if (!btn) return console.error("❌ ไม่พบปุ่ม");

    btn.disabled = true;
    btn.style.opacity = '0.7';

    if (!userId || !message) {
        // ใช้สำหรับปุ่มหลัก
        fetch('check_alert.php?last=0')
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                alert("❌ ไม่มีแจ้งเตือนล่าสุดให้ส่งกู้ภัย");
                return;
            }
            const buttonNumber = data.message.match(/ปุ่มหมายเลข (\d+)/)?.[1];
            if (!buttonNumber) {
                alert("❌ ไม่พบ button_number จากแจ้งเตือนล่าสุด");
                return;
            }

            const formData = new URLSearchParams();
            formData.append('button_number', buttonNumber);

            return fetch("send_to_line.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8" },
                body: formData.toString()
            });
        })
        .then(res => res?.json())
        .then(resp => {
            if (!resp) return;
            if (resp.ok) alert("✅ ส่งข้อมูลกู้ภัยไปยัง LINE สำเร็จ");
            else alert("❌ ส่งไม่สำเร็จ: " + (resp.error || "Unknown error"));
        })
        .catch(err => {
            console.error(err);
            alert("❌ เกิดข้อผิดพลาด: " + err);
        })
        .finally(() => {
            btn.disabled = false;
            btn.style.opacity = '';
        });

        return;
    }

    // ใช้สำหรับปุ่ม dropdown
    const buttonNumber = message.match(/ปุ่มหมายเลข (\d+)/)?.[1];
    if (!buttonNumber) {
        alert("❌ ไม่พบ button_number จากแจ้งเตือนนี้");
        btn.disabled = false;
        btn.style.opacity = '';
        return;
    }

    const formData = new URLSearchParams();
    formData.append('button_number', buttonNumber);
    formData.append('user_id', userId);

    fetch("send_to_line.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8" },
        body: formData.toString()
    })
    .then(res => res.json())
    .then(resp => {
        if (resp.ok) alert("✅ ส่งข้อมูลกู้ภัยสำเร็จสำหรับผู้ใช้ ID: " + userId);
        else alert("❌ ส่งไม่สำเร็จ: " + (resp.error || "Unknown error"));
    })
    .catch(err => {
        console.error(err);
        alert("❌ เกิดข้อผิดพลาด: " + err);
    })
    .finally(() => {
        btn.disabled = false;
        btn.style.opacity = '';
    });
}

function markAlertRead(idx, li){
  bellAlerts[idx].read = true;
  removeNotifDot(li);
  li.classList.add('notif-read');
}

function removeNotifDot(li){
  const dot = li.querySelector('.notif-dot');
  if(dot) dot.remove();
}




</script>
<!-- <div class="content">
  <h2>ยินดีต้อนรับ, <?= htmlspecialchars($user['firstname'].' '.$user['lastname']) ?></h2>
  <p>นี่คือระบบแจ้งเตือน ESP32 ของคุณ</p>
</div> -->
 <!-- ใส่แผนที่เต็มจอเป็นพื้นหลัง -->
  <iframe 
    src="https://maps.google.com/maps?q=14.798423,100.624193&z=15&output=embed"
    style="position:fixed; top:0; left:0; width:100%; height:100%; border:0; z-index:-1;">
  </iframe>


<audio id="popup-sound" src="standard-emergency-warning-signal-sews-102244.mp3" preload="auto"></audio>

</body>
</html>
