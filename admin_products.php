<?php
session_start();
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project_thuc_tap/');
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) { header('Location: ' . BASE_URL . 'index.php'); exit(); }
$conn = mysqli_connect('localhost', 'root', '', 'clothing_store');
if (!$conn) { die('DB error'); }

// Create/Update/Delete handlers
if (isset($_POST['create_product'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $price = (float)$_POST['price'];
    $size = mysqli_real_escape_string($conn, $_POST['size']);
    $color = mysqli_real_escape_string($conn, $_POST['color']);
    $details = mysqli_real_escape_string($conn, $_POST['product_details']);
    $image = mysqli_real_escape_string($conn, $_POST['image']);
    mysqli_query($conn, "INSERT INTO products (name, price, image, category, color, size, product_details) VALUES ('$name',$price,'$image','', '$color', '$size', '$details')");
}
if (isset($_POST['update_product'])) {
    $id = (int)$_POST['id'];
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $price = (float)$_POST['price'];
    $size = mysqli_real_escape_string($conn, $_POST['size']);
    $color = mysqli_real_escape_string($conn, $_POST['color']);
    $details = mysqli_real_escape_string($conn, $_POST['product_details']);
    $image = mysqli_real_escape_string($conn, $_POST['image']);
    mysqli_query($conn, "UPDATE products SET name='$name', price=$price, image='$image', color='$color', size='$size', product_details='$details' WHERE id=$id");
}
if (isset($_POST['delete_product'])) {
    $id = (int)$_POST['id'];
    mysqli_query($conn, "DELETE FROM products WHERE id=$id");
}
?>
<!DOCTYPE html>
<html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>QL Sản phẩm</title>
<style>body{font-family:Segoe UI;padding:20px;background:#f5f7fa} .wrap{max-width:1200px;margin:auto} .card{background:#fff;border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,.08);padding:20px;margin-bottom:20px} table{width:100%;border-collapse:collapse} th,td{padding:10px;border-bottom:1px solid #eee;text-align:left} th{background:#f0f2f8} .btn{background:#667eea;color:#fff;border:none;border-radius:8px;padding:8px 12px;cursor:pointer} .danger{background:#e74c3c} .muted{background:#6c757d} input,textarea{width:100%;padding:10px;border:1px solid #ddd;border-radius:8px;margin:6px 0}</style></head>
<body><div class="wrap">
  <div class="card">
    <a href="<?php echo BASE_URL; ?>admin.php" class="btn muted">← Trang quản lý</a>
    <h2>Thêm sản phẩm</h2>
    <form method="post">
      <input name="name" placeholder="Tên" required>
      <input name="price" type="number" placeholder="Giá" required>
      <input name="size" placeholder="Size (vd: S,M,L)">
      <input name="color" placeholder="Màu (vd: Đỏ,Xanh)">
      <input name="image" placeholder="Tên ảnh trong thư mục images/product (vd: aopolo.png)">
      <textarea name="product_details" placeholder="Mô tả"></textarea>
      <button class="btn" name="create_product">Thêm</button>
    </form>
  </div>

  <div class="card">
    <h2>Danh sách sản phẩm</h2>
    <table><thead><tr><th>ID</th><th>Tên</th><th>Giá</th><th>Ảnh</th><th>Màu</th><th>Size</th><th>Hành động</th></tr></thead><tbody>
    <?php $res = mysqli_query($conn, 'SELECT * FROM products ORDER BY id DESC'); if(!$res){ echo '<tr><td colspan="7">Lỗi truy vấn: ' . htmlspecialchars(mysqli_error($conn)) . '</td></tr>'; } while($res && ($p = mysqli_fetch_assoc($res))): ?>
      <tr>
        <td><?php echo $p['id']; ?></td>
        <td><?php echo htmlspecialchars($p['name']); ?></td>
        <td><?php echo number_format($p['price']); ?> VNĐ</td>
        <td><?php echo htmlspecialchars($p['image']); ?></td>
        <td><?php echo htmlspecialchars($p['color']); ?></td>
        <td><?php echo htmlspecialchars($p['size']); ?></td>
        <td>
          <form method="post" style="display:inline-block;">
            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
            <input name="name" value="<?php echo htmlspecialchars($p['name']); ?>">
            <input name="price" type="number" value="<?php echo (float)$p['price']; ?>">
            <input name="size" value="<?php echo htmlspecialchars($p['size']); ?>">
            <input name="color" value="<?php echo htmlspecialchars($p['color']); ?>">
            <input name="image" value="<?php echo htmlspecialchars($p['image']); ?>">
            <input name="product_details" value="<?php echo htmlspecialchars($p['product_details']); ?>">
            <button class="btn" name="update_product">Lưu</button>
          </form>
          <form method="post" style="display:inline-block" onsubmit="return confirm('Xóa sản phẩm?')">
            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
            <button class="btn danger" name="delete_product">Xóa</button>
          </form>
        </td>
      </tr>
    <?php endwhile; ?>
    </tbody></table>
  </div>
</div></body></html>
<?php mysqli_close($conn); ?>


