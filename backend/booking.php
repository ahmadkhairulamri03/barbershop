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
        
        // Optional filter for efficiency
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
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Data kosong atau tidak valid"]);
            exit;
        }

        $dateVal = $input['tanggal'];
        $timeStr = $input['jamMulai'];
        $endTimeStr = $input['jamSelesai'];
        $capsterVal = $input['capster'];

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
        // (In real apps, use a loop to ensure true uniqueness against DB)
        $bookingId = 'KLL-' . rand(1000, 9999);

        $stmtInsert = $pdo->prepare("
            INSERT INTO bookings (
                booking_code, customer_name, whatsapp, service_name, price, duration_minutes,
                booking_date, start_time, end_time, capster_name, payment_method, payment_status, booking_status
            ) VALUES (
                :code, :name, :wa, :service, :price, :duration,
                :bdate, :start, :end, :capster, :payment, :pstatus, :bstatus
            )
        ");

        // Clean up price string to get number only
        $cleanPrice = preg_replace("/[^0-9]/", "", $input['harga']);

        $stmtInsert->execute([
            ':code' => $bookingId,
            ':name' => $input['namaPelanggan'],
            ':wa' => $input['nomorWhatsApp'],
            ':service' => $input['layanan'],
            ':price' => $cleanPrice,
            ':duration' => $input['durasi'],
            ':bdate' => $dateVal,
            ':start' => $timeStr,
            ':end' => $endTimeStr,
            ':capster' => $capsterVal,
            ':payment' => (stripos($input['metodePembayaran'], 'cash') !== false) ? 'cash' : 'transfer',
            ':pstatus' => 'pending', 
            ':bstatus' => 'pending' 
        ]);

        echo json_encode([
            "status" => "success", 
            "message" => "Booking berhasil disimpan", 
            "data" => ["bookingId" => $bookingId]
        ]);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
}
?>
