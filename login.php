<?php

include 'db.php'; 

$data = json_decode(file_get_contents("php://input"));

$username = $data->username ?? '';
$password_hashed = sha1($data->password ?? ''); 

$response = null;

// Ambil data user, termasuk id_pasien
$query_user = "SELECT id_user, id_pasien, username, password FROM user WHERE username = ? AND password = ?";
$stmt_user = $conn->prepare($query_user);
$stmt_user->execute([$username, $password_hashed]);
$result = $stmt_user->fetch(PDO::FETCH_ASSOC);

if ($result) { 
    $id_pasien = $result['id_pasien'];
    
    // ✅ CEK APAKAH PEGAWAI (id_pasien NULL) ATAU PASIEN
    if ($id_pasien === null || $id_pasien === '' || $id_pasien === 0) {
        // ========== LOGIN SEBAGAI PEGAWAI ==========
        $response['message'] = "Selamat datang Pegawai " . $result['username'];
        $response['user'] = [
            'id_user' => (string)($result['id_user'] ?? ''),
            'username' => (string)($result['username'] ?? ''),
            'id_pasien' => null  // ✅ NULL untuk pegawai
        ];
    } else {
        // ========== LOGIN SEBAGAI PASIEN ==========
        // Ambil data pasien lengkap
        $query_pasien = "SELECT * FROM pasien WHERE id_pasien = ?";
        $stmt_pasien = $conn->prepare($query_pasien);
        $stmt_pasien->execute([$id_pasien]);
        $result_pasien = $stmt_pasien->fetch(PDO::FETCH_ASSOC);

        // ✅ Convert semua field ke STRING
        if ($result_pasien != false) {
            $result_pasien = [
                'id_pasien' => (string)$result_pasien['id_pasien'],
                'nama' => (string)$result_pasien['nama'],
                'hp' => (string)$result_pasien['hp'],
                'email' => (string)$result_pasien['email']
            ];
        } else {
            // Jika data pasien tidak ditemukan (seharusnya tidak terjadi)
            $result_pasien = null;
        }

        $response['message'] = "Selamat datang " . $result['username'];
        $response['user'] = [
            'id_user' => (string)($result['id_user'] ?? ''),
            'username' => (string)($result['username'] ?? ''),
            'id_pasien' => $result_pasien  // ✅ Object dengan semua field sebagai string
        ];
    }
    
    http_response_code(200);
    
} else {
    // Username atau password salah
    http_response_code(401);
    $response['message'] = "Username atau Password salah";
    $response['user'] = null;
}

header('Content-Type: application/json');
echo json_encode($response);

?>