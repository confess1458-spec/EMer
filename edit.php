<?php
session_start();
require_once 'config/db.php';

// --- ตรวจสอบสิทธิ์ ---
if (!isset($_SESSION['user_login']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: index.php");
    exit();
}

// --- ตรวจสอบ ID ---
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    echo "ไม่พบ ID ที่ต้องการแก้ไข";
    exit();
}
$id = (int) $_GET['id'];

// --- ดึงข้อมูลผู้ใช้ ---
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    echo "ไม่พบผู้ใช้";
    exit();
}

// --- CSRF Token ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$errors = [];
$values = $user;

// --- เมื่อมีการ submit ---
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errors[] = "โทเคนไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่";
    }

    // คนที่ 1
    $firstname       = trim($_POST['firstname'] ?? '');
    $lastname        = trim($_POST['lastname'] ?? '');
    $gender          = trim($_POST['gender'] ?? '');
    $citizen_id      = trim($_POST['citizen_id'] ?? '');
    $hn              = trim($_POST['hn'] ?? '');
    $birthdate       = trim($_POST['birthdate'] ?? '');
    $blood_group     = trim($_POST['blood_group'] ?? '');
    $height_raw      = trim($_POST['height'] ?? '');
    $weight_raw      = trim($_POST['weight'] ?? '');
    $chronic_disease = trim($_POST['chronic_disease'] ?? '');
    $drug_allergy    = trim($_POST['drug_allergy'] ?? '');
    $emergency_phone = trim($_POST['emergency_phone'] ?? '');
    $lat_raw         = trim($_POST['lat'] ?? '');
    $lng_raw         = trim($_POST['lng'] ?? '');
    $age_raw         = trim($_POST['age'] ?? '');

    // คนที่ 2
    $firstname2       = trim($_POST['firstname2'] ?? '');
    $lastname2        = trim($_POST['lastname2'] ?? '');
    $gender2          = trim($_POST['gender2'] ?? '');
    $citizen_id2      = trim($_POST['citizen_id2'] ?? '');
    $hn2              = trim($_POST['hn2'] ?? '');
    $birthdate2       = trim($_POST['birthdate2'] ?? '');
    $blood_group2     = trim($_POST['blood_group2'] ?? '');
    $height2_raw      = trim($_POST['height2'] ?? '');
    $weight2_raw      = trim($_POST['weight2'] ?? '');
    $chronic_disease2 = trim($_POST['chronic_disease2'] ?? '');
    $drug_allergy2    = trim($_POST['drug_allergy2'] ?? '');
    $age2_raw         = trim($_POST['age2'] ?? '');

    $values = compact(
        'firstname','lastname','gender','citizen_id','hn','birthdate','blood_group','height_raw','weight_raw','chronic_disease','drug_allergy','emergency_phone','lat_raw','lng_raw','age_raw',
        'firstname2','lastname2','gender2','citizen_id2','hn2','birthdate2','blood_group2','height2_raw','weight2_raw','chronic_disease2','drug_allergy2','age2_raw'
    );

    // ตรวจคนที่ 1
    if ($firstname==='') $errors[] = "กรุณากรอกชื่อผู้ป่วยคนที่ 1";
    if ($lastname==='')  $errors[] = "กรุณากรอกนามสกุลผู้ป่วยคนที่ 1";
    $allowed_gender = ['ชาย','หญิง','อื่นๆ',''];
    if (!in_array($gender,$allowed_gender,true)) $errors[]="ค่าเพศคนที่ 1 ไม่ถูกต้อง";
    $allowed_blood = ['A','B','AB','O',''];
    if (!in_array($blood_group,$allowed_blood,true)) $errors[]="กรุ๊ปเลือดคนที่ 1 ไม่ถูกต้อง";
    $height = is_numeric($height_raw)?(float)$height_raw:null;
    $weight = is_numeric($weight_raw)?(float)$weight_raw:null;
    $age = ctype_digit($age_raw)?(int)$age_raw:null;
    $lat = is_numeric($lat_raw)?(float)$lat_raw:null;
    $lng = is_numeric($lng_raw)?(float)$lng_raw:null;
    if($emergency_phone!=='' && !preg_match('/^[0-9+\-\s]{6,20}$/',$emergency_phone)) $errors[]="รูปแบบเบอร์โทรฉุกเฉินไม่ถูกต้อง";

    // คนที่ 2
    $height2 = is_numeric($height2_raw)?(float)$height2_raw:null;
    $weight2 = is_numeric($weight2_raw)?(float)$weight2_raw:null;
    $age2    = ctype_digit($age2_raw)?(int)$age2_raw:null;

    $Numpeople = ($firstname2 || $lastname2)?2:1;

    if(empty($errors)){
        $stmt=$conn->prepare("
            UPDATE users SET
            firstname=?, lastname=?, gender=?, citizen_id=?, hn=?, birthdate=?, blood_group=?, age=?, height=?, weight=?, chronic_disease=?, drug_allergy=?,
            emergency_phone=?, lat=?, lng=?,
            firstname2=?, lastname2=?, gender2=?, citizen_id2=?, hn2=?, birthdate2=?, blood_group2=?, age2=?, height2=?, weight2=?, chronic_disease2=?, drug_allergy2=?, Numpeople=?
            WHERE id=?
        ");
        $stmt->execute([
            $firstname,$lastname,$gender?:null,$citizen_id?:null,$hn?:null,$birthdate?:null,$blood_group?:null,$age,$height,$weight,$chronic_disease?:null,$drug_allergy?:null,
            $emergency_phone?:null,$lat,$lng,
            $firstname2?:null,$lastname2?:null,$gender2?:null,$citizen_id2?:null,$hn2?:null,$birthdate2?:null,$blood_group2?:null,$age2,$height2,$weight2,$chronic_disease2?:null,$drug_allergy2?:null,$Numpeople,
            $id
        ]);
        header("Location: admin.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>แก้ไขข้อมูลผู้ใช้</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
/* ✅ ใช้ CSS เดิมทั้งหมด ไม่แตะอะไรเลย */
:root {
  --bg:#f2f2f2;--card:#fff;--text:#222;--muted:#666;
  --primary:#3498db;--primary-hover:#2980b9;
  --border:#e5e7eb;
}
body {
  font-family: Segoe UI, system-ui, sans-serif;
  background: var(--bg);
  margin: 0;
  display: grid;
  place-items: center;
  min-height: 100vh;
  padding: 24px;
}
.form-container {
  background: var(--card);
  width: 100%;
  max-width: 520px;
  padding: 32px;
  border-radius: 12px;
  box-shadow: 0 10px 30px rgba(0,0,0,.08);
  border: 1px solid var(--border);
}
h2 { text-align:center; margin-bottom:18px; }
.row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}
@media(max-width:600px){.row{grid-template-columns:1fr;}}
.field { margin-bottom: 16px; }
label { font-size:13px; color:var(--muted); display:block; margin-bottom:6px; }
input,select,textarea {
  width:100%; padding:10px 12px; font-size:15px;
  border:1px solid #ccc; border-radius:8px;
}
textarea { resize: vertical; min-height:70px; }
.actions { display:flex; gap:10px; margin-top:10px; }
button {
  flex:1; padding:11px 14px; border:0; border-radius:10px;
  color:#fff; background:var(--primary); cursor:pointer;
}
button:hover{background:var(--primary-hover);}
.link-back {
  flex:1; text-align:center; text-decoration:none;
  border:1px solid var(--border); border-radius:10px;
  padding:10px 12px; background:#fafafa; color:var(--text);
}
.errors {
  background:#fdecea;color:#b71c1c;border:1px solid #f8c7c3;
  border-radius:10px;padding:12px;margin-bottom:14px;font-size:14px;
}
.errors li{margin-left:18px;}

.field input, .field select, .field textarea { 
  width: 100%; /* ให้เต็ม column แต่ยังมี gap คั่น */ 
  box-sizing: border-box; /* ป้องกัน padding ทำให้ล้น */ 
  }
</style>
</head>
<body>
<div class="form-container">
<h2>แก้ไขข้อมูลผู้ใช้</h2>

<?php if(!empty($errors)): ?>
<div class="errors"><ul><?php foreach($errors as $e): ?><li><?=htmlspecialchars($e)?></li><?php endforeach;?></ul></div>
<?php endif; ?>

<form method="post">
<input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf_token)?>">

<!-- คนที่ 1 -->
<h3>ผู้ป่วยคนที่ 1</h3>
<div class="row">
  <div class="field"><label>ชื่อ</label><input type="text" name="firstname" value="<?=htmlspecialchars($values['firstname']??'')?>" required></div>
  <div class="field"><label>นามสกุล</label><input type="text" name="lastname" value="<?=htmlspecialchars($values['lastname']??'')?>" required></div>
</div>
<div class="row">
  <div class="field"><label>เพศ</label><select name="gender">
    <?php $g=$values['gender']??''; $opts=[''=>'-- ไม่ระบุ --','ชาย'=>'ชาย','หญิง'=>'หญิง']; foreach($opts as $val=>$lbl){$sel=($g===$val)?'selected':'';echo"<option value='".htmlspecialchars($val)."' $sel>$lbl</option>";}?>
  </select></div>
  <div class="field"><label>วันเกิด</label><input type="date" name="birthdate" value="<?=htmlspecialchars($values['birthdate']??'')?>"></div>
</div>
<div class="row">
  <div class="field"><label>เลขบัตรประชาชน</label><input type="text" name="citizen_id" value="<?=htmlspecialchars($values['citizen_id']??'')?>"></div>
  <div class="field"><label>HN</label><input type="text" name="hn" value="<?=htmlspecialchars($values['hn']??'')?>"></div>
</div>
<div class="row">
  <div class="field"><label>กรุ๊ปเลือด</label><select name="blood_group"><?php $bg=$values['blood_group']??''; $opts=[''=>'-- ไม่ระบุ --','A'=>'A','B'=>'B','AB'=>'AB','O'=>'O']; foreach($opts as $val=>$lbl){$sel=($bg===$val)?'selected':'';echo"<option value='".htmlspecialchars($val)."' $sel>$lbl</option>";}?></select></div>
  <div class="field"><label>อายุ</label><input type="number" name="age" min="0" max="150" value="<?=htmlspecialchars($values['age_raw']??$values['age']??'')?>"></div>
</div>
<div class="row">
  <div class="field"><label>ส่วนสูง (ซม.)</label><input type="number" step="0.01" name="height" value="<?=htmlspecialchars($values['height_raw']??$values['height']??'')?>"></div>
  <div class="field"><label>น้ำหนัก (กก.)</label><input type="number" step="0.01" name="weight" value="<?=htmlspecialchars($values['weight_raw']??$values['weight']??'')?>"></div>
</div>
<div class="field"><label>โรคประจำตัว</label><textarea name="chronic_disease"><?=htmlspecialchars($values['chronic_disease']??'')?></textarea></div>
<div class="field"><label>ประวัติแพ้ยา/อาหาร/สารเคมี</label><textarea name="drug_allergy"><?=htmlspecialchars($values['drug_allergy']??'')?></textarea></div>
<div class="row">
  <div class="field"><label>Latitude</label><input type="text" name="lat" value="<?=htmlspecialchars($values['lat_raw']??$values['lat']??'')?>"></div>
  <div class="field"><label>Longitude</label><input type="text" name="lng" value="<?=htmlspecialchars($values['lng_raw']??$values['lng']??'')?>"></div>
</div>

<!-- คนที่ 2 -->
<h3>ผู้ป่วยคนที่ 2 (ถ้ามี)</h3>
<div class="row">
  <div class="field"><label>ชื่อ</label><input type="text" name="firstname2" value="<?=htmlspecialchars($values['firstname2']??'')?>"></div>
  <div class="field"><label>นามสกุล</label><input type="text" name="lastname2" value="<?=htmlspecialchars($values['lastname2']??'')?>"></div>
</div>
<div class="row">
  <div class="field"><label>เพศ</label><select name="gender2">
    <?php $g2=$values['gender2']??''; $opts2=[''=>'-- ไม่ระบุ --','ชาย'=>'ชาย','หญิง'=>'หญิง']; foreach($opts2 as $val=>$lbl){$sel=($g2===$val)?'selected':'';echo"<option value='".htmlspecialchars($val)."' $sel>$lbl</option>";}?>
  </select></div>
  <div class="field"><label>วันเกิด</label><input type="date" name="birthdate2" value="<?=htmlspecialchars($values['birthdate2']??'')?>"></div>
</div>
<div class="row">
  <div class="field"><label>เลขบัตรประชาชน</label><input type="text" name="citizen_id2" value="<?=htmlspecialchars($values['citizen_id2']??'')?>"></div>
  <div class="field"><label>HN</label><input type="text" name="hn2" value="<?=htmlspecialchars($values['hn2']??'')?>"></div>
</div>
<div class="row">
  <div class="field"><label>กรุ๊ปเลือด</label><select name="blood_group2"><?php $bg2=$values['blood_group2']??''; $opts2=[''=>'-- ไม่ระบุ --','A'=>'A','B'=>'B','AB'=>'AB','O'=>'O']; foreach($opts2 as $val=>$lbl){$sel=($bg2===$val)?'selected':'';echo"<option value='".htmlspecialchars($val)."' $sel>$lbl</option>";}?></select></div>
  <div class="field"><label>อายุ</label><input type="number" name="age2" min="0" max="150" value="<?=htmlspecialchars($values['age2_raw']??$values['age2']??'')?>"></div>
</div>
<div class="row">
  <div class="field"><label>ส่วนสูง (ซม.)</label><input type="number" step="0.01" name="height2" value="<?=htmlspecialchars($values['height2_raw']??$values['height2']??'')?>"></div>
  <div class="field"><label>น้ำหนัก (กก.)</label><input type="number" step="0.01" name="weight2" value="<?=htmlspecialchars($values['weight2_raw']??$values['weight2']??'')?>"></div>
</div>
<div class="field"><label>โรคประจำตัว</label><textarea name="chronic_disease2"><?=htmlspecialchars($values['chronic_disease2']??'')?></textarea></div>
<div class="field"><label>ประวัติแพ้ยา/อาหาร/สารเคมี</label><textarea name="drug_allergy2"><?=htmlspecialchars($values['drug_allergy2']??'')?></textarea></div>

<div class="field"><label>เบอร์โทรฉุกเฉิน</label><input type="text" name="emergency_phone" value="<?=htmlspecialchars($values['emergency_phone']??'')?>"></div>

<div class="actions">
<a href="admin.php" class="link-back">← กลับ</a>
<button type="submit">บันทึก</button>
</div>
</form>
</div>
</body>
</html>
