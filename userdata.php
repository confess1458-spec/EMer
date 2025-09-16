<?php 
session_start();
require_once 'config/db.php';

// ตรวจสอบว่ามี id ที่ส่งมาหรือไม่
if (!isset($_GET['id'])) {
    echo "ไม่พบผู้ใช้ที่คุณต้องการดูข้อมูล";
    exit();
}

// ตรวจสอบ session การเข้าสู่ระบบ
if (!isset($_SESSION['user_login']) || !isset($_SESSION['role'])) {
  header("Location: index.php");
  exit;
}

$user_id = $_GET['id'];

// ดึงข้อมูลผู้ใช้ รวม field ใหม่ age และข้อมูลคนที่ 2
$stmt = $conn->prepare("SELECT 
                            firstname, lastname, gender, citizen_id, hn, birthdate, age, blood_group, height, weight, chronic_disease, drug_allergy, emergency_phone, lat, lng,
                            firstname2, lastname2, gender2, citizen_id2, hn2, birthdate2, age2, blood_group2, height2, weight2, chronic_disease2, drug_allergy2,
                            Numpeople
                        FROM users WHERE id = ?");

$stmt->execute([$user_id]);
$userData = $stmt->fetch();

if (!$userData) {
    echo "ไม่พบข้อมูลผู้ใช้ในระบบ";
    exit();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <title>ข้อมูลผู้ใช้</title>
  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      background-color: #f5f5f5;
      margin: 0;
      padding: 0;
    }

    .navbar {
      background-color: #111;
      color: white;
      padding: 15px 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .navbar h1 {
      margin: 0;
      font-size: 20px;
    }

    .navbar a {
      color: white;
      text-decoration: none;
      margin-left: 15px;
    }

    .container {
      max-width: 700px;
      margin: 50px auto;
      background: white;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }

    #map-frame {
      width: 90%;
      height: 300px;
      border-radius: 10px;
      margin: 0 auto 20px auto;
      display: block;
      border: 0;
    }

    h2 {
      color: #333;
      margin-bottom: 20px;
      text-align: left;
    }

    .info-card {
      margin-top: 20px;
      padding: 20px;
      border-radius: 10px;
      background: #fafafa;
      box-shadow: 0 2px 6px rgba(0,0,0,0.08);
      font-size: 18px;
      line-height: 1.45;
      color: #333;
    }

    .info-card .row {
      display: flex;
      padding: 8px 0;
      border-bottom: 1px solid #eee;
    }

    .info-card .row:last-child {
      border-bottom: none;
    }

    .label {
      font-weight: bold;
      color: #333;
      width: 200px;
      text-align: left;
      margin-right: 10px;
    }

    .value {
      color: #555;
      flex: 1;
      text-align: left;
    }

    .logout {
      background: linear-gradient(180deg, #2e2e2e, #202020);
      color: white; text-decoration: none;
      padding: 8px 14px; border-radius: 10px;
      font-size: 14px; border: 1px solid rgba(255,255,255,.08);
      transition: transform .15s ease, background .2s ease, box-shadow .2s ease;
    }
    .logout:hover { transform: translateY(-1px); box-shadow: var(--shadow-sm); }

    .history-wrap {
      width: 90%;
      margin: 10px auto 0 auto;
      display: flex;
      justify-content: flex-end;
    }
    .history-button {
      background: #007bff;
      color: #fff;
      border: none;
      padding: 10px 16px;
      border-radius: 8px;
      cursor: pointer;
      font-size: 15px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.12);
    }
    .history-button:hover { background:#0069d9; transform: translateY(-2px); }

    .modal-overlay {
      position: fixed;
      inset: 0;
      background: rgba(0,0,0,0.55);
      display: none;
      align-items: center;
      justify-content: center;
      z-index: 9999;
      padding: 20px;
    }
    .modal-card {
      width: 90%;
      max-width: 1000px;
      max-height: 80vh;
      background: #fff;
      border-radius: 10px;
      overflow: auto;
      box-shadow: 0 6px 30px rgba(0,0,0,0.3);
      position: relative;
    }
    .modal-header {
      display:flex;
      align-items:center;
      justify-content:space-between;
      padding:12px 16px;
      border-bottom:1px solid #eee;
      background:#fafafa;
      border-top-left-radius:10px;
      border-top-right-radius:10px;
    }
    .modal-title { font-weight:700; color:#222; }
    .modal-close {
      background:transparent;
      border:0;
      font-size:18px;
      cursor:pointer;
      padding:6px 10px;
    }
    .modal-body { padding:16px; }
    .modal-body table { width:100%; border-collapse:collapse; }
    .modal-body th, .modal-body td { padding:8px 10px; border:1px solid #eee; text-align:left; }
    .modal-body th { background:#fafafa; }

    .loading {
      padding: 20px;
      text-align:center;
      color:#444;
    }

    @media (max-width:400px){
      .info-card { font-size: 15px; }
      .label, .value { font-size: 15px; }
      .history-button { font-size:14px; padding:8px 12px; }
    }
  </style>
</head>
<body>

<div class="navbar">
  <h1>ข้อมูลส่วนตัวผู้ใช้</h1>
  <div>
    <a href="user.php">⬅ กลับหน้าหลัก</a>
    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
      <a href="admin.php">🔧 กลับหน้า Admin</a>
    <?php endif; ?>
    <a href="logout.php" class="logout">ออกจากระบบ</a>
  </div>
</div>

<div class="container">
  <!-- Google Maps -->
  <iframe 
    id="map-frame" 
    src="https://maps.google.com/maps?q=<?= $userData['lat'] ?>,<?= $userData['lng'] ?>&z=15&output=embed"
    allowfullscreen>
  </iframe>

  <!-- ปุ่ม ดูประวัติ -->
  <div class="history-wrap">
    <button class="history-button" id="openHistoryBtn" type="button">ดูประวัติ</button>
  </div>

  <!-- ข้อมูลผู้ป่วย -->
  <div class="info-card">
    <!-- คนที่ 1 -->
    <div class="row">
      <span class="label">ชื่อ - นามสกุล :</span>
      <span class="value"><?= htmlspecialchars($userData['firstname'] . ' ' . $userData['lastname']) ?></span>
    </div>
    <div class="row">
      <span class="label">เลขบัตรประชาชน :</span>
      <span class="value"><?= htmlspecialchars($userData['citizen_id'] ?? '-') ?></span>
    </div>
    <div class="row">
      <span class="label">เลข Hospital Number :</span>
      <span class="value"><?= htmlspecialchars($userData['hn'] ?? '-') ?></span>
    </div>
    <div class="row">
      <span class="label">วันเกิด :</span>
      <span class="value"><?= htmlspecialchars($userData['birthdate'] ?? '-') ?></span>
    </div>
    <div class="row">
      <span class="label">อายุ :</span>
      <span class="value"><?= isset($userData['age']) ? htmlspecialchars($userData['age']) . ' ปี' : '-' ?></span>
    </div>
    <div class="row">
      <span class="label">กรุ๊ปเลือด :</span>
      <span class="value"><?= htmlspecialchars($userData['blood_group'] ?? '-') ?></span>
    </div>
    <div class="row">
      <span class="label">เพศ :</span>
      <span class="value"><?= htmlspecialchars($userData['gender'] ?? '-') ?></span>
    </div>
    <div class="row">
      <span class="label">ส่วนสูง :</span>
      <span class="value"><?= $userData['height'] ? htmlspecialchars($userData['height']) . " ซม." : '-' ?></span>
    </div>
    <div class="row">
      <span class="label">น้ำหนัก :</span>
      <span class="value"><?= $userData['weight'] ? htmlspecialchars($userData['weight']) . " กก." : '-' ?></span>
    </div>
    <div class="row">
      <span class="label">โรคประจำตัว :</span>
      <span class="value"><?= htmlspecialchars($userData['chronic_disease'] ?? '-') ?></span>
    </div>
    <div class="row">
      <span class="label">ประวัติแพ้ยา :</span>
      <span class="value"><?= htmlspecialchars($userData['drug_allergy'] ?? '-') ?></span>
    </div>

    <!-- คนที่ 2 -->
    <div class="row" style="margin-top:15px; font-weight:bold;">ข้อมูลผู้ป่วยคนที่ 2</div>
    <div class="row">
      <span class="label">ชื่อ - นามสกุล :</span>
      <span class="value"><?= htmlspecialchars($userData['firstname2'] . ' ' . $userData['lastname2']) ?></span>
    </div>
    <div class="row">
      <span class="label">เลขบัตรประชาชน :</span>
      <span class="value"><?= htmlspecialchars($userData['citizen_id2'] ?? '-') ?></span>
    </div>
    <div class="row">
      <span class="label">เลข Hospital Number :</span>
      <span class="value"><?= htmlspecialchars($userData['hn2'] ?? '-') ?></span>
    </div>
    <div class="row">
      <span class="label">วันเกิด :</span>
      <span class="value"><?= htmlspecialchars($userData['birthdate2'] ?? '-') ?></span>
    </div>
    <div class="row">
      <span class="label">อายุ :</span>
      <span class="value"><?= isset($userData['age2']) ? htmlspecialchars($userData['age2']) . ' ปี' : '-' ?></span>
    </div>
    <div class="row">
      <span class="label">กรุ๊ปเลือด :</span>
      <span class="value"><?= htmlspecialchars($userData['blood_group2'] ?? '-') ?></span>
    </div>
    <div class="row">
      <span class="label">เพศ :</span>
      <span class="value"><?= htmlspecialchars($userData['gender2'] ?? '-') ?></span>
    </div>
    <div class="row">
      <span class="label">ส่วนสูง :</span>
      <span class="value"><?= $userData['height2'] ? htmlspecialchars($userData['height2']) . " ซม." : '-' ?></span>
    </div>
    <div class="row">
      <span class="label">น้ำหนัก :</span>
      <span class="value"><?= $userData['weight2'] ? htmlspecialchars($userData['weight2']) . " กก." : '-' ?></span>
    </div>
    <div class="row">
      <span class="label">โรคประจำตัว :</span>
      <span class="value"><?= htmlspecialchars($userData['chronic_disease2'] ?? '-') ?></span>
    </div>
    <div class="row">
      <span class="label">ประวัติแพ้ยา :</span>
      <span class="value"><?= htmlspecialchars($userData['drug_allergy2'] ?? '-') ?></span>
    </div>
    
      <div class="row">
        <span class="label">จำนวนผู้ป่วยในบ้าน:</span>
        <span class="value"><?= intval($userData['Numpeople']) ?></span>
      </div>

    <!-- เบอร์ติดต่อฉุกเฉิน (บ้าน) -->
    <div class="row">
      <span class="label">เบอร์ติดต่อฉุกเฉิน:</span>
      <span class="value"><?= htmlspecialchars($userData['emergency_phone'] ?? '-') ?></span>
    </div>
  </div>
</div>

<!-- Modal overlay สำหรับแสดงตารางจาก view_save_log.php -->
<div id="historyModal" class="modal-overlay" aria-hidden="true">
  <div class="modal-card" role="dialog" aria-modal="true">
    <div class="modal-header">
      <div class="modal-title">ประวัติการแจ้งเหตุ</div>
      <button class="modal-close" id="closeHistoryBtn" aria-label="ปิด">✕</button>
    </div>
    <div class="modal-body" id="historyModalBody">
      <div class="loading" id="historyLoading">กำลังโหลดข้อมูล...</div>
    </div>
  </div>
</div>

<!-- ใส่แผนที่เต็มจอเป็นพื้นหลัง -->
<iframe 
  src="https://maps.google.com/maps?q=14.798716,100.624308&z=15&output=embed"
  style="position:fixed; top:0; left:0; width:100%; height:100%; border:0; z-index:-1;">
</iframe>

<script>
  (function(){
    const openBtn = document.getElementById('openHistoryBtn');
    const closeBtn = document.getElementById('closeHistoryBtn');
    const modal = document.getElementById('historyModal');
    const body = document.getElementById('historyModalBody');
    const loading = document.getElementById('historyLoading');

    function openHistory() {
      modal.style.display = 'flex';
      modal.setAttribute('aria-hidden', 'false');
      loading.style.display = 'block';
      body.querySelectorAll('table, .muted, .warning').forEach(e => e.remove());

      fetch('view_save_log.php?user_id=<?= intval($user_id) ?>', { cache: "no-store" })
        .then(r => r.text())
        .then(html => {
          const doc = new DOMParser().parseFromString(html, 'text/html');
          const tbl = doc.querySelector('table');
          const note = doc.querySelector('p.muted');
          let content = '';
          if (tbl) content += tbl.outerHTML;
          if (note) content += '<div class="muted" style="margin-top:8px;">' + note.innerHTML + '</div>';
          if (!content) content = '<div class="muted">ไม่มีข้อมูลหรือไม่สามารถโหลดตารางได้</div>';
          loading.style.display = 'none';
          body.insertAdjacentHTML('beforeend', content);
        })
        .catch(err => {
          loading.style.display = 'none';
          body.insertAdjacentHTML('beforeend', '<div class="muted">ข้อผิดพลาดในการโหลดข้อมูล: ' + String(err) + '</div>');
          console.error(err);
        });

      document.body.style.overflow = 'hidden';
    }

    function closeHistory() {
      modal.style.display = 'none';
      modal.setAttribute('aria-hidden', 'true');
      loading.style.display = 'block';
      body.querySelectorAll('table, .muted, .warning').forEach(e => e.remove());
      document.body.style.overflow = '';
    }

    modal.addEventListener('click', function(e){
      if (e.target === modal) closeHistory();
    });

    openBtn.addEventListener('click', openHistory);
    closeBtn.addEventListener('click', closeHistory);

    document.addEventListener('keydown', function(e){
      if (e.key === 'Escape' && modal.style.display === 'flex') closeHistory();
    });

  })();
</script>

</body>
</html>
