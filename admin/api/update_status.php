<?php
// admin/api/update_status.php
session_start();
header('Content-Type: application/json');

// Validasi Login Admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

require_once '../../backend/db.php';

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method Not Allowed"]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$id = $input['id'] ?? null;
$type = $input['type'] ?? null; // 'booking' atau 'payment'
$new_status = $input['status'] ?? null;

if (!$id || !$type || !$new_status) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Data tidak lengkap"]);
    exit;
}

// Helper: Cek bentrok waktu
function isTimeConflict($newStart, $newEnd, $existingStart, $existingEnd) {
    $ns = strtotime($newStart);
    $ne = strtotime($newEnd);
    $es = strtotime($existingStart);
    $ee = strtotime($existingEnd);
    return ($ns < $ee && $ne > $es);
}

try {
    // Ambil detail booking saat ini
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $booking = $stmt->fetch();

    if (!$booking) {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Booking tidak ditemukan"]);
        exit;
    }

    if ($type === 'booking') {
        // Jika mengubah menjadi pending/confirmed/completed, cek bentrok dengan booking aktif lainnya
        if (in_array($new_status, ['pending', 'confirmed', 'completed'])) {
            $stmtCheck = $pdo->prepare("
                SELECT id, start_time, end_time 
                FROM bookings 
                WHERE booking_date = :date 
                  AND capster_name = :capster 
                  AND booking_status IN ('pending', 'confirmed') 
                  AND id != :id
            ");
            $stmtCheck->execute([
                ':date' => $booking['booking_date'],
                ':capster' => $booking['capster_name'],
                ':id' => $id
            ]);
            
            $existingBookings = $stmtCheck->fetchAll();
            foreach ($existingBookings as $eb) {
                if (isTimeConflict($booking['start_time'], $booking['end_time'], $eb['start_time'], $eb['end_time'])) {
                    http_response_code(409);
                    echo json_encode(["status" => "error", "message" => "Jadwal Kapster bentrok dengan booking ID: " . $eb['id']]);
                    exit;
                }
            }
        }

        $stmtUpdate = $pdo->prepare("UPDATE bookings SET booking_status = :status WHERE id = :id");
        $stmtUpdate->execute([':status' => $new_status, ':id' => $id]);

    } elseif ($type === 'payment') {
        $stmtUpdate = $pdo->prepare("UPDATE bookings SET payment_status = :status WHERE id = :id");
        $stmtUpdate->execute([':status' => $new_status, ':id' => $id]);
    } else {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Tipe update tidak valid"]);
        exit;
    }

    echo json_encode(["status" => "success", "message" => "Status berhasil diperbarui"]);

} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
