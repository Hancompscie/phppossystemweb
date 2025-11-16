<?php
require_once 'config.php';

$message = '';
$message_type = '';

if ($_POST) {
    if (isset($_POST['add_product'])) {
        $barcode = $_POST['barcode'];
        $name = $_POST['name'];
        $price = $_POST['price'];
        $stock = $_POST['stock'];
        $category = $_POST['category'];
        
        try {
            $stmt = $db->prepare("INSERT INTO products (barcode, name, price, stock, category) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$barcode, $name, $price, $stock, $category]);
            $message = 'Produk berhasil ditambahkan';
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = 'Gagal menambah produk: ' . $e->getMessage();
            $message_type = 'error';
        }
    }
    
    elseif (isset($_POST['update_product'])) {
        $productId = $_POST['product_id'];
        $price = $_POST['price'];
        $stock = $_POST['stock'];
        
        $stmt = $db->prepare("UPDATE products SET price = ?, stock = ? WHERE id = ?");
        $stmt->execute([$price, $stock, $productId]);
        $message = 'Produk berhasil diupdate';
        $message_type = 'success';
    }
    
    elseif (isset($_POST['delete_product'])) {
        $productId = $_POST['product_id'];
        
        $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $message = 'Produk berhasil dihapus';
        $message_type = 'success';
    }
}

$products = $db->query("SELECT * FROM products ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Management Produk</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f0f2f5;
            padding: 20px;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: #2c3e50;
            color: white;
            padding: 20px;
            text-align: center;
        }
        .content {
            padding: 20px;
        }
        .form-section, .list-section {
            background: #f8f9fa;
            padding: 20px;
            margin: 20px 0;
            border-radius: 5px;
            border: 1px solid #ddd;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .btn {
            background: #3498db;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
            margin: 2px;
        }
        .btn-success {
            background: #27ae60;
        }
        .btn-danger {
            background: #e74c3c;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #34495e;
            color: white;
        }
        .alert {
            padding: 10px;
            margin: 10px 0;
            border-radius: 4px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>MANAGEMENT PRODUK</h1>
            <p><a href="index.php" style="color: #3498db;">POS</a> | <a href="reports.php" style="color: #3498db;">Laporan</a></p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="content">
            <div class="form-section">
                <h3>Tambah Produk Baru</h3>
                <form method="post">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Barcode:</label>
                            <input type="text" name="barcode" required>
                        </div>
                        <div class="form-group">
                            <label>Nama Produk:</label>
                            <input type="text" name="name" required>
                        </div>
                        <div class="form-group">
                            <label>Harga (Rp):</label>
                            <input type="number" name="price" min="0" required>
                        </div>
                        <div class="form-group">
                            <label>Stok:</label>
                            <input type="number" name="stock" min="0" required>
                        </div>
                        <div class="form-group">
                            <label>Kategori:</label>
                            <input type="text" name="category" required>
                        </div>
                    </div>
                    <button type="submit" name="add_product" class="btn btn-success">Tambah Produk</button>
                </form>
            </div>

            <div class="list-section">
                <h3>Daftar Semua Produk</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Barcode</th>
                            <th>Nama Produk</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Kategori</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?php echo $product['barcode']; ?></td>
                            <td><?php echo $product['name']; ?></td>
                            <td>Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></td>
                            <td><?php echo $product['stock']; ?></td>
                            <td><?php echo $product['category']; ?></td>
                            <td>
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <input type="number" name="price" value="<?php echo $product['price']; ?>" style="width: 80px; padding: 5px;">
                                    <input type="number" name="stock" value="<?php echo $product['stock']; ?>" style="width: 60px; padding: 5px;">
                                    <button type="submit" name="update_product" class="btn">Update</button>
                                </form>
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <button type="submit" name="delete_product" class="btn btn-danger" onclick="return confirm('Hapus produk ini?')">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>