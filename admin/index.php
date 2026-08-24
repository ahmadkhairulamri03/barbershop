<?php
// admin/index.php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

require_once '../backend/db.php';

// Filter Variables
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_date = isset($_GET['filter_date']) ? $_GET['filter_date'] : '';
$filter_bstatus = isset($_GET['filter_bstatus']) ? $_GET['filter_bstatus'] : '';
$filter_pstatus = isset($_GET['filter_pstatus']) ? $_GET['filter_pstatus'] : '';

// --- STATISTICS ---
try {
    $stmtStats = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN booking_date = CURDATE() THEN 1 ELSE 0 END) as today,
            SUM(CASE WHEN booking_status = 'pending' THEN 1 ELSE 0 END) as b_pending,
            SUM(CASE WHEN booking_status = 'confirmed' THEN 1 ELSE 0 END) as b_confirmed,
            SUM(CASE WHEN booking_status = 'completed' THEN 1 ELSE 0 END) as b_completed,
            SUM(CASE WHEN booking_status = 'cancelled' THEN 1 ELSE 0 END) as b_cancelled,
            SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) as p_pending,
            SUM(CASE WHEN payment_status = 'verified' THEN 1 ELSE 0 END) as p_verified,
            SUM(CASE WHEN payment_status = 'rejected' THEN 1 ELSE 0 END) as p_rejected
        FROM bookings
    ");
    $stats = $stmtStats->fetch();
    foreach ($stats as $key => $val) {
        if ($val === null) $stats[$key] = 0;
    }
} catch(PDOException $e) {
    die("Error fetching stats: " . $e->getMessage());
}

// --- DATA BOOKING ---
$sql = "SELECT * FROM bookings WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (booking_code LIKE :search OR customer_name LIKE :search OR whatsapp LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}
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
    <title>Admin Dashboard - Kallolo Barbershop</title>
    <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;600;700&display=swap" rel="stylesheet" />
    <style>
        body { font-family: 'Hanken Grotesk', sans-serif; background-color: #f4f6f8; margin: 0; padding: 20px; color: #333; }
        .container { max-width: 1200px; margin: 0 auto; }
        
        .header-bar { display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 15px 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .header-bar h1 { color: #d10405; margin: 0; font-size: 24px; }
        .header-actions { display: flex; gap: 10px; }
        .btn { padding: 10px 15px; border-radius: 4px; cursor: pointer; text-decoration: none; font-weight: bold; border: none; font-size: 14px; }
        .btn-refresh { background: #333; color: #fff; }
        .btn-refresh:hover { background: #000; }
        .btn-logout { background: #d10405; color: #fff; }
        .btn-logout:hover { background: #a80304; }
        
        /* Stats Widgets */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .stat-card { background: #fff; padding: 15px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); border-left: 4px solid #d10405; }
        .stat-card h3 { margin: 0 0 5px 0; font-size: 12px; color: #666; text-transform: uppercase; }
        .stat-card p { margin: 0; font-size: 24px; font-weight: 700; color: #333; }
        
        /* Filter Section */
        .filter-form { background: #fff; padding: 15px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 20px; display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; }
        .form-group { display: flex; flex-direction: column; flex: 1; min-width: 150px; }
        .form-group label { font-size: 13px; font-weight: 600; margin-bottom: 5px; color: #555; }
        .form-group input, .form-group select { padding: 9px 12px; border: 1px solid #ddd; border-radius: 4px; font-family: inherit; }
        .btn-filter { background: #d10405; color: #fff; border: none; padding: 10px 15px; border-radius: 4px; cursor: pointer; font-weight: bold; height: 38px; }
        
        /* Table Section */
        .table-container { background: #fff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); padding: 20px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background-color: #fcfcfc; font-weight: 600; color: #555; white-space: nowrap; }
        tr:hover { background-color: #f9f9f9; }
        
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; display: inline-block; }
        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-verified, .badge-confirmed, .badge-completed { background: #d4edda; color: #155724; }
        .badge-rejected, .badge-cancelled { background: #f8d7da; color: #721c24; }
        
        .btn-action { background: #e9ecef; color: #333; padding: 6px 10px; font-size: 12px; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; }
        .btn-action:hover { background: #dde0e3; }
        
        /* Modal */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 1000; opacity: 0; pointer-events: none; transition: opacity 0.3s; }
        .modal-overlay.active { opacity: 1; pointer-events: auto; }
        .modal-card { background: #fff; width: 90%; max-width: 500px; border-radius: 8px; padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); transform: translateY(-20px); transition: transform 0.3s; max-height: 90vh; overflow-y: auto; }
        .modal-overlay.active .modal-card { transform: translateY(0); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 15px; }
        .modal-header h2 { margin: 0; font-size: 18px; color: #d10405; }
        .btn-close { background: none; border: none; font-size: 20px; cursor: pointer; color: #999; }
        
        .detail-row { display: flex; margin-bottom: 10px; font-size: 14px; }
        .detail-row span:first-child { font-weight: 600; width: 140px; color: #555; }
        .detail-row span:last-child { flex: 1; }
        
        .modal-actions { margin-top: 20px; border-top: 1px solid #eee; padding-top: 15px; }
        .action-group { margin-bottom: 15px; }
        .action-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px; color: #555; }
        .action-flex { display: flex; gap: 10px; }
        .action-flex select { flex: 1; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-family: inherit; }
        
        /* Loader */
        .loader { display: none; width: 14px; height: 14px; border: 2px solid #fff; border-bottom-color: transparent; border-radius: 50%; display: inline-block; box-sizing: border-box; animation: rotation 1s linear infinite; }
        @keyframes rotation { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

        /* Preview Image Modal */
        .preview-modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); display: flex; align-items: center; justify-content: center; z-index: 2000; opacity: 0; pointer-events: none; transition: opacity 0.3s; }
        .preview-modal-overlay.active { opacity: 1; pointer-events: auto; }
        .preview-modal-card { background: #fff; width: 95%; max-width: 800px; border-radius: 8px; padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); transform: translateY(-20px); transition: transform 0.3s; display: flex; flex-direction: column; max-height: 95vh; }
        .preview-modal-overlay.active .preview-modal-card { transform: translateY(0); }
        .preview-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding-bottom: 15px; margin-bottom: 15px; }
        .preview-header h2 { margin: 0; font-size: 18px; color: #333; }
        .preview-body { flex: 1; overflow: auto; text-align: center; background: #f9f9f9; padding: 10px; border-radius: 4px; }
        .preview-body img { max-width: 100%; max-height: 70vh; object-fit: contain; }
        .btn-close-preview { background: #d10405; color: #fff; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .btn-close-preview:hover { background: #a80304; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-bar">
            <h1>Kallolo Admin</h1>
            <div class="header-actions">
                <a href="index.php" class="btn btn-refresh">Refresh</a>
                <a href="logout.php" class="btn btn-logout">Logout</a>
            </div>
        </div>
        
        <!-- Stats Widgets -->
        <div class="stats-grid">
            <div class="stat-card"><h3>Total Booking</h3><p><?= $stats['total'] ?></p></div>
            <div class="stat-card"><h3>Booking Hari Ini</h3><p><?= $stats['today'] ?></p></div>
            <div class="stat-card" style="border-left-color:#ffc107;"><h3>Booking Pending</h3><p><?= $stats['b_pending'] ?></p></div>
            <div class="stat-card" style="border-left-color:#28a745;"><h3>Booking Confirmed</h3><p><?= $stats['b_confirmed'] ?></p></div>
            <div class="stat-card" style="border-left-color:#007bff;"><h3>Booking Completed</h3><p><?= $stats['b_completed'] ?></p></div>
            <div class="stat-card" style="border-left-color:#dc3545;"><h3>Booking Cancelled</h3><p><?= $stats['b_cancelled'] ?></p></div>
        </div>

        <form class="filter-form" method="GET" action="index.php">
            <div class="form-group">
                <label for="search">Cari (ID/Nama/WA)</label>
                <input type="text" name="search" id="search" placeholder="Ketik kata kunci..." value="<?= htmlspecialchars($search) ?>">
            </div>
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
            <div class="form-group" style="flex: 0; min-width: auto;">
                <button type="submit" class="btn-filter">Cari</button>
            </div>
        </form>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID Booking</th>
                        <th>Waktu</th>
                        <th>Pelanggan</th>
                        <th>Layanan</th>
                        <th>Capster</th>
                        <th>Pembayaran</th>
                        <th>Bukti Transfer</th>
                        <th>S. Booking</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($bookings as $b): 
                        // Menyimpan data lengkap di atribut data-*
                        $b_json = htmlspecialchars(json_encode($b));
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($b['booking_code']) ?></strong></td>
                        <td>
                            <?= htmlspecialchars($b['booking_date']) ?><br>
                            <small style="color: #666;"><?= substr($b['start_time'], 0, 5) ?> - <?= substr($b['end_time'], 0, 5) ?></small>
                        </td>
                        <td>
                            <?= htmlspecialchars($b['customer_name']) ?><br>
                            <small style="color: #666;"><?= htmlspecialchars($b['whatsapp']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($b['service_name']) ?></td>
                        <td><?= htmlspecialchars($b['capster_name']) ?></td>
                        <td>
                            <?= ucfirst($b['payment_method']) ?><br>
                            <span class="badge badge-<?= $b['payment_status'] ?>" id="pstatus-badge-<?= $b['id'] ?>"><?= ucfirst($b['payment_status']) ?></span>
                        </td>
                        <td>
                            <?php if ($b['payment_method'] === 'transfer' && $b['payment_proof']): ?>
                                <button type="button" style="background:none; border:none; color:#d10405; font-weight:bold; font-size:12px; cursor:pointer; padding:0; text-decoration:underline;" onclick="openPreviewModal('../<?= htmlspecialchars($b['payment_proof']) ?>')">Lihat Bukti</button>
                            <?php elseif ($b['payment_method'] === 'transfer'): ?>
                                <span style="color:#999; font-size:12px;">Bukti belum tersedia</span>
                            <?php else: ?>
                                <span style="color:#999; font-size:12px;">Tidak ada bukti</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-<?= $b['booking_status'] ?>" id="bstatus-badge-<?= $b['id'] ?>"><?= ucfirst($b['booking_status']) ?></span>
                        </td>
                        <td>
                            <button class="btn-action" onclick="openModal(<?= $b['id'] ?>, <?= $b_json ?>)">Kelola</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (count($bookings) === 0): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 30px;">Tidak ada data yang ditemukan.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Detail & Aksi -->
    <div class="modal-overlay" id="detailModal">
        <div class="modal-card">
            <div class="modal-header">
                <h2 id="m_booking_code">KLL-XXXX</h2>
                <button class="btn-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="detail-row"><span>Nama Pelanggan</span><span id="m_name"></span></div>
                <div class="detail-row"><span>WhatsApp</span><span id="m_wa"></span></div>
                <div class="detail-row"><span>Tanggal & Waktu</span><span id="m_time"></span></div>
                <div class="detail-row"><span>Layanan</span><span id="m_service"></span></div>
                <div class="detail-row"><span>Harga & Durasi</span><span id="m_price"></span></div>
                <div class="detail-row"><span>Capster</span><span id="m_capster"></span></div>
                <div class="detail-row"><span>Metode Bayar</span><span id="m_payment"></span></div>
                <div class="detail-row"><span>Bukti Transfer</span><span id="m_proof"></span></div>
                <div class="detail-row"><span>Waktu Dibuat</span><span id="m_created"></span></div>
            </div>
            
            <div class="modal-actions">
                <div class="action-group">
                    <label>Update Status Booking</label>
                    <div class="action-flex">
                        <select id="m_bstatus_select">
                            <option value="pending">Pending</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                        <button class="btn btn-refresh" style="background:#d10405;" id="btn_update_bstatus" onclick="updateStatus('booking')">Update</button>
                    </div>
                </div>
                <div class="action-group">
                    <label>Update Status Pembayaran</label>
                    <div class="action-flex">
                        <select id="m_pstatus_select">
                            <option value="pending">Pending</option>
                            <option value="verified">Verified</option>
                            <option value="rejected">Rejected</option>
                        </select>
                        <button class="btn btn-refresh" style="background:#333;" id="btn_update_pstatus" onclick="updateStatus('payment')">Update</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Preview Gambar -->
    <div class="preview-modal-overlay" id="previewModal">
        <div class="preview-modal-card">
            <div class="preview-header">
                <h2>Preview Bukti Transfer</h2>
                <button class="btn-close-preview" onclick="closePreviewModal()">Tutup / Close</button>
            </div>
            <div class="preview-body">
                <img id="previewImage" src="" alt="Bukti Transfer">
            </div>
        </div>
    </div>

    <script>
        let currentBookingId = null;
        const modal = document.getElementById('detailModal');
        const previewModal = document.getElementById('previewModal');
        const previewImage = document.getElementById('previewImage');

        function openPreviewModal(imgUrl) {
            previewImage.src = imgUrl;
            previewModal.classList.add('active');
        }

        function closePreviewModal() {
            previewModal.classList.remove('active');
            previewImage.src = '';
        }

        function formatRupiah(number) {
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(number);
        }

        function openModal(id, data) {
            currentBookingId = id;
            document.getElementById('m_booking_code').textContent = data.booking_code;
            document.getElementById('m_name').textContent = data.customer_name;
            document.getElementById('m_wa').textContent = data.whatsapp;
            document.getElementById('m_time').textContent = data.booking_date + ' | ' + data.start_time.substring(0,5) + ' - ' + data.end_time.substring(0,5);
            document.getElementById('m_service').textContent = data.service_name;
            document.getElementById('m_price').textContent = formatRupiah(data.price) + ' (' + data.duration_minutes + ' menit)';
            document.getElementById('m_capster').textContent = data.capster_name;
            document.getElementById('m_payment').textContent = data.payment_method;
            document.getElementById('m_created').textContent = data.created_at;
            
            const proofSpan = document.getElementById('m_proof');
            if (data.payment_method === 'transfer') {
                if (data.payment_proof) {
                    proofSpan.innerHTML = `<button type="button" onclick="openPreviewModal('../${data.payment_proof}')" style="background:none; border:none; color:#d10405; font-weight:bold; cursor:pointer; padding:0; text-decoration:underline;">Tampilkan Bukti Gambar Penuh</button><br><img src="../${data.payment_proof}" style="max-width:100%; margin-top:10px; border-radius:4px; border:1px solid #ddd; cursor:pointer;" onclick="openPreviewModal('../${data.payment_proof}')">`;
                } else {
                    proofSpan.textContent = 'Bukti belum tersedia';
                }
            } else {
                proofSpan.textContent = 'Tidak ada bukti';
            }

            document.getElementById('m_bstatus_select').value = data.booking_status;
            document.getElementById('m_pstatus_select').value = data.payment_status;

            modal.classList.add('active');
        }

        function closeModal() {
            modal.classList.remove('active');
            currentBookingId = null;
        }

        async function updateStatus(type) {
            if (!currentBookingId) return;
            
            const isBooking = type === 'booking';
            const selectEl = document.getElementById(isBooking ? 'm_bstatus_select' : 'm_pstatus_select');
            const btnEl = document.getElementById(isBooking ? 'btn_update_bstatus' : 'btn_update_pstatus');
            const newVal = selectEl.value;

            if (isBooking && newVal === 'cancelled') {
                if (!confirm("Yakin ingin membatalkan booking ini?")) return;
            }

            const originalText = btnEl.textContent;
            btnEl.textContent = '...';
            btnEl.disabled = true;

            try {
                const res = await fetch('api/update_status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id: currentBookingId,
                        type: type,
                        status: newVal
                    })
                });

                const result = await res.json();

                if (res.ok && result.status === 'success') {
                    alert('Sukses: ' + result.message);
                    // Refresh the page to update stats and table properly
                    window.location.reload();
                } else {
                    alert('Gagal: ' + (result.message || 'Terjadi kesalahan'));
                }
            } catch (e) {
                alert('Terjadi kesalahan jaringan.');
            } finally {
                btnEl.textContent = originalText;
                btnEl.disabled = false;
            }
        }
    </script>
</body>
</html>
