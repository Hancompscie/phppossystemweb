<?php
require_once 'config.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart = &$_SESSION['cart'];
$message = '';
$message_type = '';

if ($_POST) {
    if (isset($_POST['scan'])) {
        $barcode = $_POST['barcode'];
        $quantity = $_POST['quantity'];
        
        $stmt = $db->prepare("SELECT * FROM products WHERE barcode = ? AND stock > 0");
        $stmt->execute([$barcode]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product) {
            if ($product['stock'] < $quantity) {
                $message = '❌ Stok tidak cukup. Stok tersedia: ' . $product['stock'];
                $message_type = 'error';
            } else {
                $found = false;
                foreach ($cart as &$item) {
                    if ($item['product_id'] == $product['id']) {
                        $newQty = $item['quantity'] + $quantity;
                        if ($newQty > $product['stock']) {
                            $message = '❌ Stok tidak mencukupi untuk jumlah ini';
                            $message_type = 'error';
                        } else {
                            $item['quantity'] = $newQty;
                            $item['subtotal'] = $item['quantity'] * $item['price'];
                            $message = '✅ ' . $product['name'] . ' ditambahkan ke keranjang';
                            $message_type = 'success';
                        }
                        $found = true;
                        break;
                    }
                }
                
                if (!$found) {
                    $cart[] = [
                        'product_id' => $product['id'],
                        'barcode' => $product['barcode'],
                        'name' => $product['name'],
                        'price' => $product['price'],
                        'quantity' => $quantity,
                        'subtotal' => $product['price'] * $quantity
                    ];
                    $message = '✅ ' . $product['name'] . ' ditambahkan ke keranjang';
                    $message_type = 'success';
                }
            }
        } else {
            $message = '❌ Produk tidak ditemukan';
            $message_type = 'error';
        }
    }
    
    elseif (isset($_POST['update_qty'])) {
        $productId = $_POST['product_id'];
        $newQuantity = $_POST['new_quantity'];
        
        foreach ($cart as &$item) {
            if ($item['product_id'] == $productId) {
                if ($newQuantity <= 0) {
                    $cart = array_filter($cart, function($i) use ($productId) {
                        return $i['product_id'] != $productId;
                    });
                    $message = '✅ Item dihapus dari keranjang';
                    $message_type = 'success';
                } else {
                    $stmt = $db->prepare("SELECT stock FROM products WHERE id = ?");
                    $stmt->execute([$productId]);
                    $product = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($newQuantity > $product['stock']) {
                        $message = '❌ Stok hanya ' . $product['stock'] . ' unit';
                        $message_type = 'error';
                    } else {
                        $item['quantity'] = $newQuantity;
                        $item['subtotal'] = $item['price'] * $newQuantity;
                        $message = '✅ Quantity diperbarui';
                        $message_type = 'success';
                    }
                }
                break;
            }
        }
    }
    
    elseif (isset($_POST['remove_item'])) {
        $productId = $_POST['product_id'];
        $cart = array_filter($cart, function($item) use ($productId) {
            return $item['product_id'] != $productId;
        });
        $message = '✅ Item dihapus dari keranjang';
        $message_type = 'success';
    }
    
    elseif (isset($_POST['process_payment'])) {
        $cashPaid = $_POST['cash_paid'];
        $totalAmount = 0;
        
        foreach ($cart as $item) {
            $totalAmount += $item['subtotal'];
        }
        
        $change = $cashPaid - $totalAmount;
        
        if ($change < 0) {
            $message = "❌ Uang pembayaran kurang. Kurang: Rp " . number_format(abs($change), 0, ',', '.');
            $message_type = 'error';
        } else {
            try {
                $db->beginTransaction();
                
                $transactionCode = 'TRX-' . date('YmdHis') . '-' . rand(100, 999);
                
                $stmt = $db->prepare(
                    "INSERT INTO transactions (transaction_code, total_amount, cash_paid, change_amount, transaction_date) 
                     VALUES (?, ?, ?, ?, datetime('now'))"
                );
                $stmt->execute([$transactionCode, $totalAmount, $cashPaid, $change]);
                $transactionId = $db->lastInsertId();
                
                foreach ($cart as $item) {
                    $stmt = $db->prepare(
                        "INSERT INTO transaction_items (transaction_id, product_id, quantity, price, subtotal) 
                         VALUES (?, ?, ?, ?, ?)"
                    );
                    $stmt->execute([
                        $transactionId, 
                        $item['product_id'], 
                        $item['quantity'], 
                        $item['price'], 
                        $item['subtotal']
                    ]);
                    
                    $stmt = $db->prepare(
                        "UPDATE products SET stock = stock - ? WHERE id = ?"
                    );
                    $stmt->execute([$item['quantity'], $item['product_id']]);
                }
                
                $db->commit();
                
                $receipt = "
=================================
      🏪 TOKO SERBA ADA
=================================
Kode Transaksi: $transactionCode
Tanggal: " . date('d/m/Y H:i:s') . "
Kasir: Admin
=================================
ITEM BELANJA:\n";
                
                foreach ($cart as $item) {
                    $receipt .= sprintf("%-15s %2d x %7s = %8s\n",
                        substr($item['name'], 0, 15),
                        $item['quantity'],
                        number_format($item['price'], 0, ',', '.'),
                        number_format($item['subtotal'], 0, ',', '.')
                    );
                }
                
                $receipt .= "=================================\n";
                $receipt .= "TOTAL: Rp " . number_format($totalAmount, 0, ',', '.') . "\n";
                $receipt .= "TUNAI: Rp " . number_format($cashPaid, 0, ',', '.') . "\n";
                $receipt .= "KEMBALI: Rp " . number_format($change, 0, ',', '.') . "\n";
                $receipt .= "=================================\n";
                $receipt .= "** Terima kasih atas kunjungannya! **\n";
                $receipt .= "=================================\n";
                
                echo "<script>
                    function printReceipt(receiptText) {
                        var printWindow = window.open('', '_blank');
                        printWindow.document.write('<html><head><title>Struk Belanja</title><style>body { font-family: Courier New, monospace; font-size: 12px; margin: 0; padding: 10px; line-height: 1.2; } @media print { body { margin: 0; } }</style></head><body><pre>' + receiptText + '</pre><script>window.onload = function() { window.print(); setTimeout(function() { window.close(); }, 1000); }</script></body></html>');
                    }
                    printReceipt(`" . addslashes($receipt) . "`);
                </script>";
                
                $cart = [];
                $message = "✅ Transaksi berhasil! Kode: " . $transactionCode;
                $message_type = 'success';
                
            } catch (Exception $e) {
                $db->rollBack();
                $message = '❌ Error: ' . $e->getMessage();
                $message_type = 'error';
            }
        }
    }
    
    elseif (isset($_POST['clear_cart'])) {
        $cart = [];
        $message = '✅ Keranjang berhasil dikosongkan';
        $message_type = 'success';
    }
}

$total = 0;
foreach ($cart as $item) {
    $total += $item['subtotal'];
}

$products = $db->query("SELECT * FROM products ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS System - Toko Serba Ada</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏪 SISTEM POINT OF SALE</h1>
            <p>Toko Serba Ada - Management Penjualan Modern</p>
            <div class="nav">
                <a href="index.php">📊 POS</a>
                <a href="products.php">📦 Produk</a>
                <a href="reports.php">📈 Laporan</a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="main-content">
            <!-- Product Scanning Section -->
            <div class="section">
                <h3>📦 Scan Produk</h3>
                <form method="post">
                    <div class="form-group">
                        <label for="barcode">Barcode Produk:</label>
                        <input type="text" id="barcode" name="barcode" class="form-control" 
                               placeholder="Scan atau ketik barcode..." required autofocus>
                    </div>
                    
                    <div class="form-group">
                        <label for="quantity">Quantity:</label>
                        <input type="number" id="quantity" name="quantity" class="form-control" 
                               value="1" min="1" required>
                        
                        <div class="quick-actions">
                            <button type="button" class="quick-btn" onclick="document.getElementById('quantity').value=1">1</button>
                            <button type="button" class="quick-btn" onclick="document.getElementById('quantity').value=2">2</button>
                            <button type="button" class="quick-btn" onclick="document.getElementById('quantity').value=5">5</button>
                            <button type="button" class="quick-btn" onclick="document.getElementById('quantity').value=10">10</button>
                        </div>
                    </div>
                    
                    <button type="submit" name="scan" class="btn btn-success">
                        ➕ Tambah ke Keranjang
                    </button>
                </form>

                <h4 style="margin-top: 25px; color: var(--primary);">📋 Daftar Produk Tersedia</h4>
                <div class="product-grid">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card" onclick="addProductToCart('<?php echo $product['barcode']; ?>')">
                            <h4><?php echo $product['name']; ?></h4>
                            <div class="price">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></div>
                            <div class="stock">Stok: <?php echo $product['stock']; ?></div>
                            <div class="barcode"><?php echo $product['barcode']; ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Shopping Cart Section -->
            <div class="section">
                <h3>🛒 Keranjang Belanja</h3>
                
                <?php if (empty($cart)): ?>
                    <div class="empty-state">
                        <div>📭</div>
                        <h4>Keranjang Belanja Kosong</h4>
                        <p>Scan produk untuk mulai berbelanja</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($cart as $item): ?>
                    <div class="cart-item">
                        <div class="cart-item-info">
                            <h4><?php echo $item['name']; ?></h4>
                            <div class="price">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?> / unit</div>
                        </div>
                        <div class="cart-item-actions">
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                <input type="number" name="new_quantity" value="<?php echo $item['quantity']; ?>" 
                                       min="1" class="quantity-input" onchange="this.form.submit()">
                            </form>
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                <button type="submit" name="remove_item" class="btn btn-danger" 
                                        onclick="return confirm('Hapus item dari keranjang?')">🗑️</button>
                            </form>
                        </div>
                        <div style="text-align: right;">
                            <strong style="color: var(--success); font-size: 1.1em;">
                                Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?>
                            </strong>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <!-- Total & Payment Section -->
                    <div class="total-section">
                        <h3>Total Belanja</h3>
                        <div class="total-amount">Rp <?php echo number_format($total, 0, ',', '.'); ?></div>
                        
                        <form method="post">
                            <div class="form-group">
                                <label for="cash_paid" style="color: var(--white);">Uang Pembayaran:</label>
                                <input type="number" id="cash_paid" name="cash_paid" class="form-control cash-input" 
                                       placeholder="Masukkan jumlah uang" 
                                       min="<?php echo $total; ?>" 
                                       step="500" required
                                       oninput="calculateChange()">
                            </div>
                            
                            <div class="change-display">
                                <strong>Kembalian:</strong>
                                <div class="change-amount" id="changeAmount">Rp 0</div>
                            </div>
                            
                            <button type="submit" name="process_payment" class="btn btn-success" style="font-size: 1.1em;">
                                💳 Proses Pembayaran
                            </button>
                        </form>
                    </div>
                    
                    <!-- Clear Cart Button -->
                    <form method="post" style="margin-top: 15px; text-align: center;">
                        <button type="submit" name="clear_cart" class="btn btn-danger"
                                onclick="return confirm('Yakin ingin mengosongkan keranjang?')">
                            🗑️ Kosongkan Keranjang
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function addProductToCart(barcode) {
            document.getElementById('barcode').value = barcode;
            document.forms[0].submit();
        }
        
        function calculateChange() {
            const cashInput = document.getElementById('cash_paid');
            const total = <?php echo $total; ?>;
            const changeAmount = document.getElementById('changeAmount');
            
            const cashPaid = parseFloat(cashInput.value) || 0;
            const change = cashPaid - total;
            
            if (change < 0) {
                changeAmount.style.color = '#e74c3c';
                changeAmount.textContent = 'Kurang: Rp ' + Math.abs(change).toLocaleString('id-ID');
            } else {
                changeAmount.style.color = '#27ae60';
                changeAmount.textContent = 'Rp ' + change.toLocaleString('id-ID');
            }
        }
        
        // Auto focus barcode input
        document.getElementById('barcode').focus();
        
        // Enter key to submit form
        document.getElementById('barcode').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                document.forms[0].submit();
            }
        });
    </script>
</body>
</html>