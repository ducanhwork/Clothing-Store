<?php
session_start();
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project_thuc_tap/');
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE_URL . 'login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'])); exit(); }
$conn = mysqli_connect('localhost', 'root', '', 'clothing_store');
if (!$conn) { die('DB error'); }

$userId = (int)$_SESSION['user_id'];
$res = mysqli_query($conn, "SELECT id, username, email, role, created_at FROM users WHERE id = $userId LIMIT 1");
$user = $res ? mysqli_fetch_assoc($res) : null;

// Cập nhật thông tin cơ bản (username, email)
$success = $error = '';
if (isset($_POST['update_profile'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    if (mysqli_query($conn, "UPDATE users SET username='$username', email='$email' WHERE id=$userId")) {
        $_SESSION['username'] = $username;
        $success = 'Cập nhật thông tin thành công';
        $res = mysqli_query($conn, "SELECT id, username, email, role, created_at FROM users WHERE id = $userId LIMIT 1");
        $user = $res ? mysqli_fetch_assoc($res) : $user;
    } else {
        $error = 'Không thể cập nhật: ' . mysqli_error($conn);
    }
}

// Đổi mật khẩu
if (isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    $resPwd = mysqli_query($conn, "SELECT password FROM users WHERE id = $userId");
    $rowPwd = $resPwd ? mysqli_fetch_assoc($resPwd) : null;
    if (!$rowPwd || !password_verify($current, $rowPwd['password'])) {
        $error = 'Mật khẩu hiện tại không đúng';
    } elseif (strlen($new) < 6) {
        $error = 'Mật khẩu mới phải từ 6 ký tự';
    } elseif ($new !== $confirm) {
        $error = 'Xác nhận mật khẩu không khớp';
    } else {
        $hash = password_hash($new, PASSWORD_BCRYPT);
        if (mysqli_query($conn, "UPDATE users SET password='$hash' WHERE id=$userId")) {
            $success = 'Đổi mật khẩu thành công';
        } else {
            $error = 'Không thể đổi mật khẩu';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Hồ sơ cá nhân</title>
<style>
body{font-family:Segoe UI, Tahoma, Geneva, Verdana, sans-serif;background:#f5f7fa;margin:0}
.container{width:95%;max-width:1100px;margin:0 auto;padding:24px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}
.card{background:#fff;padding:20px;border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,.08)}
label{font-weight:600;margin-top:10px;display:block}
input{width:100%;padding:12px;border:1px solid #ddd;border-radius:8px;margin-top:6px}
.btn{background:linear-gradient(135deg,#667eea 0%, #764ba2 100%);color:#fff;border:none;padding:12px 16px;border-radius:10px;cursor:pointer;margin-top:12px}
.success{background:#e8f7e8;color:#0f7b0f;padding:10px;border-radius:8px;margin-bottom:10px}
.error{background:#fdecea;color:#b71c1c;padding:10px;border-radius:8px;margin-bottom:10px}
@media(max-width:900px){.grid{grid-template-columns:1fr}}
</style></head>
<body>
  <div class="container">
    <h2>Hồ sơ của <?php echo htmlspecialchars($_SESSION['username']); ?></h2>
    <?php if($success): ?><div class="success"><?php echo $success; ?></div><?php endif; ?>
    <?php if($error): ?><div class="error"><?php echo $error; ?></div><?php endif; ?>
    <div class="grid">
      <div class="card">
        <h3>Thông tin cơ bản</h3>
        <form method="post">
          <label>Tên người dùng</label>
          <input name="username" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" required>
          <label>Email</label>
          <input type="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
          <p>Vai trò: <strong><?php echo htmlspecialchars($user['role'] ?? 'user'); ?></strong></p>
          <button class="btn" name="update_profile">Lưu thay đổi</button>
        </form>
      </div>
      <div class="card">
        <h3>Đổi mật khẩu</h3>
        <form method="post">
          <label>Mật khẩu hiện tại</label>
          <input type="password" name="current_password" required>
          <label>Mật khẩu mới</label>
          <input type="password" name="new_password" minlength="6" required>
          <label>Xác nhận mật khẩu</label>
          <input type="password" name="confirm_password" minlength="6" required>
          <button class="btn" name="change_password">Đổi mật khẩu</button>
        </form>
      </div>
    </div>
  </div>
</body></html>
<?php mysqli_close($conn); ?>


