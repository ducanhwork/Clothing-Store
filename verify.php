<?php
session_start();
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project_thuc_tap/');
$conn = mysqli_connect("localhost", "root", "", "clothing_store");
if (!$conn) { die("Kết nối thất bại: " . mysqli_connect_error()); }

$status = 'Liên kết không hợp lệ.';

if (isset($_GET['token'])) {
    $token = mysqli_real_escape_string($conn, $_GET['token']);
    $now = date('Y-m-d H:i:s');
    $sql = "SELECT * FROM user_verifications WHERE token = '$token' LIMIT 1";
    $res = mysqli_query($conn, $sql);
    if ($res && mysqli_num_rows($res) === 1) {
        $row = mysqli_fetch_assoc($res);
        if ($row['verified_at'] !== null) {
            $status = 'Liên kết đã được sử dụng.';
        } elseif ($row['expires_at'] < $now) {
            $status = 'Liên kết đã hết hạn.';
        } else {
            // Đánh dấu email đã xác minh. Ở đây giả sử bảng users có cột email_verified (TINYINT) – nếu chưa có, chỉ đánh dấu trong bảng verifications
            $userId = (int)$row['user_id'];
            // Cố gắng cập nhật cột email_verified nếu tồn tại
            @mysqli_query($conn, "ALTER TABLE users ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 0");
            mysqli_query($conn, "UPDATE users SET email_verified = 1 WHERE id = $userId");
            mysqli_query($conn, "UPDATE user_verifications SET verified_at = '$now' WHERE id = " . (int)$row['id']);
            $status = 'Xác minh email thành công! Bạn có thể đăng nhập.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác minh email</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; display:flex; align-items:center; justify-content:center; height:100vh; margin:0; background:linear-gradient(120deg,#6a11cb,#2575fc); }
        .card { background:#fff; padding:28px 32px; border-radius:14px; width:100%; max-width:480px; box-shadow:0 10px 30px rgba(0,0,0,.15); text-align:center; }
        .btn { display:inline-block; margin-top:14px; background:#2575fc; color:#fff; padding:10px 14px; border-radius:8px; text-decoration:none; font-weight:600; }
    </style>
    </head>
<body>
  <div class="card">
    <h2>Trạng thái xác minh</h2>
    <p><?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?></p>
    <a class="btn" href="<?php echo BASE_URL; ?>login.php">Đăng nhập</a>
  </div>
</body>
</html>
<?php mysqli_close($conn); ?>


