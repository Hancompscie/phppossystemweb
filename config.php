<?php
session_start();

$db_path = "data/pos_database.db";

if (!is_dir('data')) {
    mkdir('data', 0777, true);
}

try {
    $db = new PDO("sqlite:" . $db_path);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $cek = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='products'");
    if ($cek->rowCount() == 0) {
        $db->exec("
            CREATE TABLE products (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                barcode TEXT UNIQUE NOT NULL,
                name TEXT NOT NULL,
                price REAL NOT NULL,
                stock INTEGER NOT NULL DEFAULT 0,
                category TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        $db->exec("
            CREATE TABLE transactions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                transaction_code TEXT UNIQUE NOT NULL,
                total_amount REAL NOT NULL,
                cash_paid REAL NOT NULL,
                change_amount REAL NOT NULL,
                transaction_date DATETIME NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        $db->exec("
            CREATE TABLE transaction_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                transaction_id INTEGER,
                product_id INTEGER,
                quantity INTEGER NOT NULL,
                price REAL NOT NULL,
                subtotal REAL NOT NULL,
                FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
                FOREIGN KEY (product_id) REFERENCES products(id),
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        $sample_data = [
            ['899999901231', 'Indomie Goreng', 3000, 100, 'Makanan'],
            ['899999901232', 'Aqua Botol 600ml', 4000, 50, 'Minuman'],
            ['899999901233', 'Pocari Sweat', 8000, 30, 'Minuman'],
            ['899999901234', 'Chitato', 12000, 40, 'Snack'],
            ['899999901235', 'Teh Botol Sosro', 5000, 60, 'Minuman'],
            ['899999901236', 'Kapal Api Special', 15000, 20, 'Minuman'],
            ['899999901237', 'Roti Aoka', 8000, 25, 'Makanan'],
            ['899999901238', 'Oreo Original', 10000, 35, 'Snack'],
            ['899999901239', 'Pilus Garuda', 5000, 45, 'Snack'],
            ['899999901240', 'Mie Sedap Soto', 3000, 80, 'Makanan'],
            ['899999901241', 'Susu Ultra', 8000, 30, 'Minuman'],
            ['899999901242', 'Kopi ABC', 2000, 60, 'Minuman'],
            ['899999901243', 'Sari Roti', 6000, 40, 'Makanan'],
            ['899999901244', 'Tango Wafer', 8000, 25, 'Snack'],
            ['899999901245', 'Qtela Singkong', 5000, 35, 'Snack']
        ];
        
        $stmt = $db->prepare("INSERT INTO products (barcode, name, price, stock, category) VALUES (?, ?, ?, ?, ?)");
        
        foreach ($sample_data as $data) {
            $stmt->execute($data);
        }
    }
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>