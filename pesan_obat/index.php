<?php
include '../db.php';

$result = null;
$id_pasien = $_GET['id_pasien'] ?? '';
$is_selesai = $_GET['is_selesai'] ?? '';

// ✅ BUILD QUERY DENGAN PREPARED STATEMENT
$conditions = [];
$params = [];

// ✅ Jika id_pasien kosong (pegawai) - tampilkan SEMUA pesanan
// ✅ Jika id_pasien terisi (pasien) - filter by id_pasien
if (!empty($id_pasien)) {
    $conditions[] = "id_pasien = ?";
    $params[] = $id_pasien;
}

// ✅ Filter berdasarkan is_selesai jika ada
if ($is_selesai !== '') {
    $conditions[] = "is_selesai = ?";
    $params[] = $is_selesai;
}

// ✅ Build query dengan WHERE atau tanpa WHERE
$query = "SELECT * FROM pesan_obat";
if (count($conditions) > 0) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}
$query .= " ORDER BY waktu DESC";

// ✅ Execute dengan prepared statement (aman dari SQL injection)
$stmt = $conn->prepare($query);
$stmt->execute($params);
$result_pesan_obat = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ✅ Join dengan data pasien dan convert ke string
$result = [];
foreach ($result_pesan_obat as $i => $pesan) {
    $id_pasien_row = $pesan['id_pasien'];
    
    // Ambil data pasien
    $stmt_pasien = $conn->prepare("SELECT * FROM pasien WHERE id_pasien = ?");
    $stmt_pasien->execute([$id_pasien_row]);
    $result_pasien = $stmt_pasien->fetch(PDO::FETCH_ASSOC);
    
    // ✅ Convert semua field ke STRING (penting untuk Flutter)
    $result[] = [
        "id_pesan_obat" => (string)$pesan['id_pesan_obat'],
        "id_pasien" => [
            "id_pasien" => (string)$result_pasien['id_pasien'],
            "nama" => (string)$result_pasien['nama'],
            "hp" => (string)$result_pasien['hp'],
            "email" => (string)$result_pasien['email']
        ],
        "waktu" => (string)$pesan['waktu'],
        "alamat" => (string)$pesan['alamat'],
        "lat" => (string)$pesan['lat'],
        "lng" => (string)$pesan['lng'],
        "list_pesanan" => (string)$pesan['list_pesanan'],
        "total_biaya" => (string)$pesan['total_biaya'],
        "ket" => (string)($pesan['ket'] ?? ''),
        "is_selesai" => (string)$pesan['is_selesai']
    ];
}

header('Content-Type: application/json');
echo json_encode($result);
?>