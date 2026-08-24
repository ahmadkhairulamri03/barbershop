<?php
// backend/booking.php

header('Content-Type: application/json');
require_once 'db.php';

$method = $_SERVER['REQUEST_METHOD'];

// Helper function: Time conflict check
function isTimeConflict($newStart, $newEnd, $existingStart, $existingEnd) {
    $ns = strtotime($newStart);
    $ne = strtotime($newEnd);
    $es = strtotime($existingStart);
    $ee = strtotime($existingEnd);

    return ($ns < $ee && $ne > $es);
}

if ($method === 'GET') {
    // Get bookings
    try {
        $date = isset($_GET['date']) ? $_GET['date'] : null;
        
        $sql = "SELECT id, booking_code, booking_date as date, start_time as startTime, end_time as endTime, capster_name as capster FROM bookings";
        $params = [];
        
        if ($date) {
            $sql .= " WHERE booking_date = :date AND booking_status != 'cancelled'";
            $params[':date'] = $date;
        } else {
            $sql .= " WHERE booking_status != 'cancelled'";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $bookings = $stmt->fetchAll();
        
        echo json_encode(["status" => "success", "data" => $bookings]);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
} elseif ($method === 'POST') {
    // Create new booking
    try {
        // We now expect FormData, so we read from $_POST and $_FILES
        if (empty($_POST)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Data kosong atau tidak valid"]);
            exit;
        }

        $dateVal = $_POST['tanggal'] ?? '';
        $timeStr = $_POST['jamMulai'] ?? '';
        $endTimeStr = $_POST['jamSelesai'] ?? '';
        $capsterVal = $_POST['capster'] ?? '';
        $paymentVal = $_POST['metodePembayaran'] ?? '';
        
        if (!$dateVal || !$timeStr || !$endTimeStr || !$capsterVal) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Data wajib tidak lengkap"]);
            exit;
        }

        // SERVER-SIDE VALIDATION: Check conflicts
        $stmtCheck = $pdo->prepare("SELECT start_time, end_time FROM bookings WHERE booking_date = :date AND capster_name = :capster AND booking_status != 'cancelled'");
        $stmtCheck->execute([
            ':date' => $dateVal,
            ':capster' => $capsterVal
        ]);
        $existingBookings = $stmtCheck->fetchAll();

        foreach ($existingBookings as $booking) {
            if (isTimeConflict($timeStr, $endTimeStr, $booking['start_time'], $booking['end_time'])) {
                http_response_code(409); // Conflict
                echo json_encode(["status" => "error", "message" => "Maaf, capster tersebut baru saja dibooking pada jam ini. Silakan pilih waktu lain."]);
                exit;
            }
        }

        // Generate Booking ID (KLL-XXXX)
        $bookingId = 'KLL-' . rand(1000, 9999);
        
        // Handle Upload jika Transfer
        $paymentProofPath = null;
        $isTransfer = stripos($paymentVal, 'transfer') !== false;

        if ($isTransfer) {
            if (!isset($_FILES['buktiTransfer']) || $_FILES['buktiTransfer']['error'] !== UPLOAD_ERR_OK) {
                http_response_code(400);
                echo json_encode(["status" => "error", "message" => "Bukti transfer wajib diupload"]);
                exit;
            }

            $file = $_FILES['buktiTransfer'];
            
            // Validasi File
            $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
            
            $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($fileInfo, $file['tmp_name']);
            finfo_close($fileInfo);

            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (!in_array($mimeType, $allowedMimeTypes) || !in_array($ext, $allowedExts)) {
                http_response_code(400);
                echo json_encode(["status" => "error", "message" => "Format file tidak didukung. Gunakan JPG, PNG, atau WEBP."]);
                exit;
            }

            // Max 2MB
            if ($file['size'] > 2 * 1024 * 1024) {
                http_response_code(400);
                echo json_encode(["status" => "error", "message" => "Ukuran file maksimal 2MB."]);
                exit;
            }

            // Generate nama file unik
            $newFileName = 'proof_' . $bookingId . '_' . time() . '.' . $ext;
            $uploadDir = __DIR__ . '/uploads/';
            
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $destination = $uploadDir . $newFileName;
            
            if (!move_uploaded_file($file['tmp_name'], $destination)) {
                http_response_code(500);
                echo json_encode(["status" => "error", "message" => "Gagal menyimpan bukti transfer."]);
                exit;
            }
            
            $paymentProofPath = 'backend/uploads/' . $newFileName; // Relative path for frontend/admin
        }

        $stmtInsert = $pdo->prepare("
            INSERT INTO bookings (
                booking_code, customer_name, whatsapp, service_name, price, duration_minutes,
                booking_date, start_time, end_time, capster_name, payment_method, payment_status, booking_status, payment_proof
            ) VALUES (
                :code, :name, :wa, :service, :price, :duration,
                :bdate, :start, :end, :capster, :payment, :pstatus, :bstatus, :proof
            )
        ");

        $cleanPrice = preg_replace("/[^0-9]/", "", $_POST['harga'] ?? '0');

        $stmtInsert->execute([
            ':code' => $bookingId,
            ':name' => $_POST['namaPelanggan'] ?? '',
            ':wa' => $_POST['nomorWhatsApp'] ?? '',
            ':service' => $_POST['layanan'] ?? '',
            ':price' => $cleanPrice,
            ':duration' => $_POST['durasi'] ?? 0,
            ':bdate' => $dateVal,
            ':start' => $timeStr,
            ':end' => $endTimeStr,
            ':capster' => $capsterVal,
            ':payment' => $isTransfer ? 'transfer' : 'cash',
            ':pstatus' => 'pending', 
            ':bstatus' => 'pending',
            ':proof' => $paymentProofPath
        ]);

        echo json_encode([
            "status" => "success", 
            "message" => "Booking berhasil disimpan", 
            "data" => ["bookingId" => $bookingId]
        ]);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
}
?>
