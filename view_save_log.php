<?php
// view_save_log.php
require_once 'config/db.php';

// ====== ค่าคงที่ ======
$START_SECONDS = 8 * 60;      // 480 วินาที = 8:00
$MAX_NORMAL_ELAPSED = $START_SECONDS - 1; // 479 วินาที = 7:59
// ถ้า elapsed <= $MAX_NORMAL_ELAPSED => แสดงเวลาแบบ MM:SS
// ถ้า elapsed >= $START_SECONDS (>=480) => ถือว่า "ใช้เวลาเกิน 8 นาที"

// ฟังก์ชันช่วยแปลงวินาทีให้สั้น (H:MM:SS หรือ MM:SS)
function format_seconds_short($secs) {
    if (!is_numeric($secs)) return '-';
    $secs = intval($secs);
    if ($secs < 0) return '-' ;
    if ($secs >= 3600) {
        $h = floor($secs / 3600);
        $m = floor(($secs % 3600) / 60);
        $s = $secs % 60;
        return sprintf("%d:%02d:%02d", $h, $m, $s);
    } else {
        $m = floor($secs / 60);
        $s = $secs % 60;
        return sprintf("%02d:%02d", $m, $s);
    }
}

// อ่านพารามิเตอร์ user_id (optional)
$user_id = null;
if (isset($_GET['user_id']) && is_numeric($_GET['user_id'])) {
    $user_id = intval($_GET['user_id']);
}

// เตรียม SQL
if ($user_id !== null) {
    $sql = "
      SELECT 
        s.id,
        s.button_number,
        s.alert_timestamp,
        s.receive_time,
        s.remaining_seconds,
        s.remaining_time_str,
        u.firstname,
        u.lastname
      FROM save_log s
      LEFT JOIN button_user_map m ON s.button_number = m.button_number
      LEFT JOIN users u ON m.user_id = u.id
      WHERE m.user_id = :uid
      ORDER BY s.alert_timestamp DESC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':uid' => $user_id]);
} else {
    $sql = "
      SELECT 
        s.id,
        s.button_number,
        s.alert_timestamp,
        s.receive_time,
        s.remaining_seconds,
        s.remaining_time_str,
        u.firstname,
        u.lastname
      FROM save_log s
      LEFT JOIN button_user_map m ON s.button_number = m.button_number
      LEFT JOIN users u ON m.user_id = u.id
      ORDER BY s.alert_timestamp DESC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
}

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Output HTML (table)
?>
<table>
  <thead>
    <tr>
      <!-- <th>ผู้แจ้งเหตุ</th> -->
      <th>เวลาแจ้งเหตุ</th>
      <th>เวลารับเหตุ</th>
      <th>เวลาถึงจุดหมาย (นาที)</th>
    </tr>
  </thead>
  <tbody>
<?php if (empty($rows)): ?>
    <tr><td colspan="3" class="muted">ไม่มีข้อมูล</td></tr>
<?php else: ?>
  <?php foreach ($rows as $r):
      $btn = htmlspecialchars($r['button_number']);
      $name = '-';
      if (!empty($r['firstname']) || !empty($r['lastname'])) {
          $name = htmlspecialchars(trim($r['firstname'] . ' ' . $r['lastname']));
      } else {
          $name = '<span class="muted">ไม่พบชื่อ</span>';
      }

      $alert_ts = $r['alert_timestamp'] ? htmlspecialchars($r['alert_timestamp']) : '<span class="muted">-</span>';
      $receive_ts = $r['receive_time'] ? htmlspecialchars($r['receive_time']) : '<span class="muted">-</span>';

      // คำนวณเวลาถึงจุดหมาย: elapsed = START_SECONDS - remaining_seconds
      $arrival_display = '<span class="muted">-</span>';

      // 1) หากมี remaining_seconds (ตัวเลข)
      if (isset($r['remaining_seconds']) && $r['remaining_seconds'] !== null && $r['remaining_seconds'] !== '') {
          $remaining = intval($r['remaining_seconds']);
          if ($remaining < 0) {
              // ค่า negative ผิดปกติ
              $arrival_display = '<span class="warning">ค่าผิดปกติ (remaining < 0)</span>';
          } elseif ($remaining > $START_SECONDS) {
              // remaining มากกว่าเวลาเริ่มต้น -> ผิดปกติ (มีค่าเกิน 8 นาที)
              $arrival_display = '<span class="warning">ค่าผิดปกติ (remaining &gt; 8:00)</span>';
          } else {
              $elapsed = $START_SECONDS - $remaining; // เวลาที่ใช้จริง
              if ($elapsed <= $MAX_NORMAL_ELAPSED && $elapsed >= 0) {
                  // ปกติ (ไม่เกิน 7:59)
                  $arrival_display = format_seconds_short($elapsed);
              } else {
                  // เกิน 7:59 (>= 8:00) -> แสดง overtime
                  $overtime = $elapsed - $START_SECONDS; // ตัวเลขวินาทีเกินจาก 8:00 (อาจเป็น 0 ถ้า = 8:00)
                  $arrival_display = '<span class="warning">ใช้เวลาเกิน 8 นาที </span>';
              }
          }

      // 2) ถ้าไม่มี remaining_seconds ให้ลอง parse remaining_time_str (เช่น "MM:SS" หรือ "H:MM:SS")
      } else {
          if (!empty($r['remaining_time_str'])) {
              // แปลงรูปแบบเวลาเป็นวินาที (รองรับ SS, MM:SS, H:MM:SS)
              $parts = explode(':', trim($r['remaining_time_str']));
              // reverse เพื่อให้ index 0 = seconds, 1 = minutes, 2 = hours (ถ้ามี)
              $parts = array_reverse($parts);
              $sec = isset($parts[0]) ? intval($parts[0]) : 0;
              $min = isset($parts[1]) ? intval($parts[1]) : 0;
              $hour = isset($parts[2]) ? intval($parts[2]) : 0;
              $remaining = $hour * 3600 + $min * 60 + $sec;

              if ($remaining < 0) {
                  $arrival_display = '<span class="warning">ค่าผิดปกติ (remaining < 0)</span>';
              } elseif ($remaining > $START_SECONDS) {
                  $arrival_display = '<span class="warning">ค่าผิดปกติ (remaining &gt; 8:00)</span>';
              } else {
                  $elapsed = $START_SECONDS - $remaining;
                  if ($elapsed <= $MAX_NORMAL_ELAPSED && $elapsed >= 0) {
                      $arrival_display = format_seconds_short($elapsed);
                  } else {
                      $overtime = $elapsed - $START_SECONDS;
                      $arrival_display = '<span class="warning">ใช้เวลาเกิน 8 นาที (+' . format_seconds_short($overtime) . ')</span>';
                  }
              }
          } else {
              $arrival_display = '<span class="muted">-</span>';
          }
      }
  ?>
    <tr>
      <!-- <td><?= $name ?></td> -->
      <td><?= $alert_ts ?></td>
      <td><?= $receive_ts ?></td>
      <td><?= $arrival_display ?></td>
    </tr>
  <?php endforeach; ?>
<?php endif; ?>
  </tbody>
</table>
