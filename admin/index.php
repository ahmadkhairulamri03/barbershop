<?php
// admin/index.php

require_once '../backend/db.php';

// Filter Variables
$filter_date = isset($_GET['filter_date']) ? $_GET['filter_date'] : '';
$filter_bstatus = isset($_GET['filter_bstatus']) ? $_GET['filter_bstatus'] : '';
$filter_pstatus = isset($_GET['filter_pstatus']) ? $_GET['filter_pstatus'] : '';

// Build SQL
$sql = "SELECT * FROM bookings WHERE 1=1";
$params = [];

if ($filter_date !== '') {
    $sql .= " AND booking_date = :date";
    $params[':date'] = $filter_date;
}
if ($filter_bstatus !== '') {
    $sql .= " AND booking_status = :bstatus";
    $params[':bstatus'] = $filter_bstatus;
}
if ($filter_pstatus !== '') {
    $sql .= " AND payment_status = :pstatus";
    $params[':pstatus'] = $filter_pstatus;
}

$sql .= " ORDER BY booking_date DESC, start_time DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();
} catch(PDOException $e) {
    die("Error fetching data: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Kallolo Barbershop</title>
    <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;600;700&display=swap" rel="stylesheet" />
    <style>
        body { font-family: 'Hanken Grotesk', sans-serif; background-color: #f4f6f8; margin: 0; padding: 20px; color: #333; }
        .container { max-width: 1200px; margin: 0 auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .header-bar { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 20px;}
        h1 { color: #d10405; margin: 0; }
        .btn-refresh { background: #d10405; color: #fff; border: none; padding: 10px 15px; border-radius: 4px; cursor: pointer; text-decoration: none; font-weight: bold; }
        .btn-refresh:hover { background: #a80304; }
        
        .filter-form { background: #f8f9fa; padding: 15px; border-radius: 6px; margin-bottom: 20px; display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { font-size: 14px; font-weight: 600; margin-bottom: 5px; color: #555; }
        .form-group input, .form-group select { padding: 8px 12px; border: 1px solid #ccc; border-radius: 4px; font-family: inherit; }
        .btn-filter { background: #333; color: #fff; border: none; padding: 10px 15px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .btn-filter:hover { background: #000; }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f8f9fa; font-weight: 600; }
        tr:hover { background-color: #f1f3f5; }
        .badge { padding: 5px 10px; border-radius: 4px; font-size: 0.85em; font-weight: 600; }
        .badge-pending { background: #ffeeba; color: #856404; }
        .badge-verified, .badge-confirmed { background: #d4edda; color: #155724; }
        .badge-completed { background: #cce5ff; color: #004085; }
        .badge-rejected, .badge-cancelled { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-bar">
            <h1>Daftar Booking - Kallolo Barbershop</h1>
            <a href="index.php" class="btn-refresh">Refresh Data</a>
        </div>
        
        <form class="filter-form" method="GET" action="index.php">
            <div class="form-group">
                <label for="filter_date">Tanggal</label>
                <input type="date" name="filter_date" id="filter_date" value="<?= htmlspecialchars($filter_date) ?>">
            </div>
            <div class="form-group">
                <label for="filter_bstatus">Status Booking</label>
                <select name="filter_bstatus" id="filter_bstatus">
                    <option value="">Semua Status</option>
                    <option value="pending" <?= $filter_bstatus === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="confirmed" <?= $filter_bstatus === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                    <option value="completed" <?= $filter_bstatus === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="cancelled" <?= $filter_bstatus === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
            <div class="form-group">
                <label for="filter_pstatus">Status Pembayaran</label>
                <select name="filter_pstatus" id="filter_pstatus">
                    <option value="">Semua Status</option>
                    <option value="pending" <?= $filter_pstatus === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="verified" <?= $filter_pstatus === 'verified' ? 'selected' : '' ?>>Verified</option>
                    <option value="rejected" <?= $filter_pstatus === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>
            <div class="form-group">
                <button type="submit" class="btn-filter">Terapkan Filter</button>
            </div>
        </form>

        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID Booking</th>
                        <th>Tanggal</th>
                        <th>Jam</th>
                        <th>Pelanggan</th>
                        <th>Layanan</th>
                        <th>Capster</th>
                        <th>Metode</th>
                        <th>Status Pembayaran</th>
                        <th>Status Booking</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($bookings as $b): ?>
                    <tr>
                        <td><?= htmlspecialchars($b['booking_code']) ?></td>
                        <td><?= htmlspecialchars($b['booking_date']) ?></td>
                        <td><?= substr($b['start_time'], 0, 5) . ' - ' . substr($b['end_time'], 0, 5) ?></td>
                        <td>
                            <?= htmlspecialchars($b['customer_name']) ?><br>
                            <small style="color: #666;"><?= htmlspecialchars($b['whatsapp']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($b['service_name']) ?></td>
                        <td><?= htmlspecialchars($b['capster_name']) ?></td>
                        <td style="text-transform: capitalize;"><?= htmlspecialchars($b['payment_method']) ?></td>
                        <td><span class="badge badge-<?= $b['payment_status'] ?>"><?= ucfirst($b['payment_status']) ?></span></td>
                        <td><span class="badge badge-<?= $b['booking_status'] ?>"><?= ucfirst($b['booking_status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (count($bookings) === 0): ?>
                    <tr>
                        <td colspan="9" style="text-align: center;">Belum ada data booking.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
