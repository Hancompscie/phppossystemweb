<?php
require_once 'config.php';

$date = $_GET['date'] ?? date('Y-m-d');

$stmt = $db->prepare("
    SELECT t.*, COUNT(ti.id) as items_count 
    FROM transactions t 
    LEFT JOIN transaction_items ti ON t.id = ti.transaction_id 
    WHERE date(t.transaction_date) = ? 
    GROUP BY t.id 
    ORDER BY t.transaction_date DESC
");
$stmt->execute([$date]);
$salesReport = $stmt->fetchAll(PDO::FETCH_ASSOC);

$dailyTotal = 0;
$transactionCount = count($salesReport);
foreach ($salesReport as $transaction) {
    $dailyTotal += $transaction['total_amount'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f0f2f5;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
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
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin: 20px 0;
        }
        .summary-card {
            background: white;
            padding: 20px;
            border-radius: 5px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            border: 1px solid #ddd;
        }
        .summary-card .number {
            font-size: 2em;
            font-weight: bold;
            color: #3498db;
        }
        .date-filter {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border: 1px solid #ddd;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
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
        .btn {
            background: #3498db;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            margin: 2px;
        }
        .form-group {
            margin-bottom: 10px;
        }
        .form-group input {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>LAPORAN PENJUALAN</h1>
            <p><a href="index.php" style="color: #3498db;">POS</a> | <a href="products.php" style="color: #3498db;">Produk</a></p>
        </div>

        <div class="content">
            <div class="date-filter">
                <form method="get">
                    <label><strong>Pilih Tanggal:</strong></label>
                    <input type="date" name="date" value="<?php echo $date; ?>">
                    <button type="submit" class="btn">Tampilkan</button>
                    <a href="reports.php" class="btn">Hari Ini</a>
                </form>
            </div>

            <div class="summary-cards">
                <div class="summary-card">
                    <h3>Total Transaksi</h3>
                    <div class="number"><?php echo $transactionCount; ?></div>
                </div>
                <div class="summary-card">
                    <h3>Total Penjualan</h3>
                    <div class="number">Rp <?php echo number_format($dailyTotal, 0, ',', '.'); ?></div>
                </div>
                <div class="summary-card">
                    <h3>Rata-rata/Transaksi</h3>
                    <div class="number">Rp <?php echo number_format($transactionCount ? $dailyTotal / $transactionCount : 0, 0, ',', '.'); ?></div>
                </div>
            </div>

            <div style="background: #f8f9fa; padding: 20px; border-radius: 5px; border: 1px solid #ddd;">
                <h3>Detail Transaksi - <?php echo date('d/m/Y', strtotime($date)); ?></h3>
                
                <?php if (empty($salesReport)): ?>
                    <p>Tidak ada transaksi pada tanggal ini.</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Kode Transaksi</th>
                                <th>Waktu</th>
                                <th>Total Amount</th>
                                <th>Cash Paid</th>
                                <th>Change</th>
                                <th>Items</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($salesReport as $transaction): ?>
                            <tr>
                                <td><?php echo $transaction['transaction_code']; ?></td>
                                <td><?php echo date('H:i:s', strtotime($transaction['transaction_date'])); ?></td>
                                <td>Rp <?php echo number_format($transaction['total_amount'], 0, ',', '.'); ?></td>
                                <td>Rp <?php echo number_format($transaction['cash_paid'], 0, ',', '.'); ?></td>
                                <td>Rp <?php echo number_format($transaction['change_amount'], 0, ',', '.'); ?></td>
                                <td><?php echo $transaction['items_count']; ?> items</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>