<?php
include '../db.php';

$response = null;

try {
    // ✅ Validasi input
    if (!isset($_GET['id']) || empty($_GET['id'])) {
        http_response_code(400);
        $response['message'] = "ID tidak boleh kosong";
        echo json_encode($response);
        exit();
    }

    $id = $_GET['id'];
    
    // ✅ Gunakan prepared statement dengan parameter binding (aman dari SQL injection)
    $query = "UPDATE pesan_obat SET is_selesai = '1' WHERE id_pesan_obat = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$id]);  // ✅ Parameter binding
    
    // ✅ Cek apakah ada row yang terupdate
    if ($stmt->rowCount() > 0) {
        http_response_code(200);
        $response['message'] = "Pesanan berhasil diselesaikan";
    } else {
        http_response_code(404);
        $response['message'] = "Pesanan tidak ditemukan";
    }
}
catch (Exception $e) {
    http_response_code(500);
    $response['message'] = "Gagal: " . $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($response);
?>