<?php
session_start();
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project_thuc_tap/');
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) { header('Location: ' . BASE_URL . 'index.php'); exit(); }
$conn = mysqli_connect('localhost', 'root', '', 'clothing_store');
if (!$conn) { die('DB error'); }

// Update status
if (isset($_POST['update_status'])) {
    $id = (int)$_POST['id'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    mysqli_query($conn, "UPDATE orders SET status='$status' WHERE id=$id");
}

?>
<!DOCTYPE html>
<html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>QL Đơn hàng</title>
<style>body{font-family:Segoe UI;padding:20px;background:#f5f7fa} .wrap{max-width:1200px;margin:auto} .card{background:#fff;border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,.08);padding:20px;margin-bottom:20px} table{width:100%;border-collapse:collapse} th,td{padding:10px;border-bottom:1px solid #eee;text-align:left} th{background:#f0f2f8} .btn{background:#667eea;color:#fff;border:none;border-radius:8px;padding:8px 12px;cursor:pointer} select{padding:6px 10px;border:1px solid #ddd;border-radius:8px}</style></head>
<body><div class="wrap">
  <div class="card">
    <a href="<?php echo BASE_URL; ?>admin.php" class="btn" style="background:#6c757d">← Trang quản lý</a>
    <h2>Danh sách đơn hàng</h2>
    <table><thead><tr><th>ID</th><th>Mã đơn</th><th>Khách</th><th>Tổng</th><th>Địa chỉ</th><th>Trạng thái</th><th>Hành động</th></tr></thead><tbody>
    <?php $res = mysqli_query($conn, 'SELECT o.*, u.username FROM orders o LEFT JOIN users u ON o.user_id=u.id ORDER BY o.id DESC'); if(!$res){ echo '<tr><td colspan="7">Lỗi truy vấn: ' . htmlspecialchars(mysqli_error($conn)) . '</td></tr>'; } while($res && ($row = mysqli_fetch_assoc($res))): ?>
      <tr>
        <td><?php echo $row['id']; ?></td>
        <td>#<?php echo htmlspecialchars($row['order_id']); ?></td>
        <td><?php echo htmlspecialchars($row['username'] ?? $row['customer_name']); ?></td>
        <td><?php echo number_format($row['total']); ?> VNĐ</td>
        <td><?php echo htmlspecialchars($row['customer_address']); ?></td>
        <td><?php echo htmlspecialchars($row['status']); ?></td>
        <td>
            <form method="post" style="display:inline-flex; gap:8px; align-items:center;">
                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                <select name="status">
                    <?php foreach(['Chuẩn bị hàng','Đang giao','Hoàn thành','Giao thành công','Giao hàng thất bại'] as $st): ?>
                        <option value="<?php echo $st; ?>" <?php echo ($row['status']===$st?'selected':''); ?>><?php echo $st; ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn" name="update_status">Cập nhật</button>
            </form>
        </td>
      </tr>
    <?php endwhile; ?>
    </tbody></table>
  </div>
</div></body></html>
<?php mysqli_close($conn); ?>


