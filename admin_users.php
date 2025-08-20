<?php
session_start();
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project_thuc_tap/');
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) { header('Location: ' . BASE_URL . 'index.php'); exit(); }
$conn = mysqli_connect('localhost', 'root', '', 'clothing_store');
if (!$conn) { die('DB error'); }

// Ensure active column exists
@mysqli_query($conn, "ALTER TABLE users ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1");

// Create user
if (isset($_POST['create_user'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    mysqli_query($conn, "INSERT INTO users (username, email, password, role, active) VALUES ('$username', '$email', '$password', '$role', 1)");
}

// Update role/active
if (isset($_POST['update_user'])) {
    $id = (int)$_POST['id'];
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $active = isset($_POST['active']) ? 1 : 0;
    mysqli_query($conn, "UPDATE users SET role='$role', active=$active WHERE id=$id");
}

?>
<!DOCTYPE html>
<html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>QL Người dùng</title>
<style>body{font-family:Segoe UI;padding:20px;background:#f5f7fa} .wrap{max-width:1200px;margin:auto} .card{background:#fff;border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,.08);padding:20px;margin-bottom:20px} table{width:100%;border-collapse:collapse} th,td{padding:10px;border-bottom:1px solid #eee;text-align:left} th{background:#f0f2f8} .btn{background:#667eea;color:#fff;border:none;border-radius:8px;padding:8px 12px;cursor:pointer} input,select{padding:8px;border:1px solid #ddd;border-radius:8px}</style></head>
<body><div class="wrap">
  <div class="card">
    <a href="<?php echo BASE_URL; ?>admin.php" class="btn" style="background:#6c757d">← Trang quản lý</a>
    <h2>Thêm người dùng</h2>
    <form method="post" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;align-items:end;">
      <div><label>Tên</label><input name="username" required></div>
      <div><label>Email</label><input type="email" name="email" required></div>
      <div><label>Mật khẩu</label><input type="password" name="password" required></div>
      <div><label>Vai trò</label><select name="role"><option value="user">user</option><option value="admin">admin</option></select></div>
      <div><button class="btn" name="create_user">Thêm</button></div>
    </form>
  </div>

  <div class="card">
    <h2>Danh sách người dùng</h2>
    <table><thead><tr><th>ID</th><th>Tên</th><th>Email</th><th>Vai trò</th><th>Kích hoạt</th><th>Hành động</th></tr></thead><tbody>
    <?php $res = mysqli_query($conn, 'SELECT * FROM users ORDER BY id DESC'); if(!$res){ echo '<tr><td colspan="6">Lỗi truy vấn: ' . htmlspecialchars(mysqli_error($conn)) . '</td></tr>'; } while($res && ($u = mysqli_fetch_assoc($res))): ?>
      <tr>
        <td><?php echo $u['id']; ?></td>
        <td><?php echo htmlspecialchars($u['username']); ?></td>
        <td><?php echo htmlspecialchars($u['email']); ?></td>
        <td><?php echo htmlspecialchars($u['role']); ?></td>
        <td><?php echo ((int)($u['active'] ?? 1) === 1 ? 'Active' : 'Deactive'); ?></td>
        <td>
          <form method="post" style="display:inline-flex; gap:8px; align-items:center;">
            <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
            <select name="role"><option value="user" <?php echo $u['role']==='user'?'selected':''; ?>>user</option><option value="admin" <?php echo $u['role']==='admin'?'selected':''; ?>>admin</option></select>
            <label style="display:flex;gap:6px;align-items:center;"><input type="checkbox" name="active" <?php echo ((int)($u['active'] ?? 1)===1?'checked':''); ?>> Active</label>
            <button class="btn" name="update_user">Lưu</button>
          </form>
        </td>
      </tr>
    <?php endwhile; ?>
    </tbody></table>
  </div>
</div></body></html>
<?php mysqli_close($conn); ?>


