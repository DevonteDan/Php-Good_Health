<?php

include '../db.php';

$response = null;

try {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $data = json_decode(file_get_contents("php://input"));
        $nama = $data->nama ?? "";
        $hp = $data->hp ?? ""; 
        $email = $data->email ?? "";
        
        // Cek apakah Email atau HP kosong (Minimalis Validation)
        if (empty($email) || empty($hp)) {
            throw new Exception("Email and Phone number are required.");
        }

        $query_pasien = "INSERT INTO pasien (nama, hp, email) VALUES (?, ?, ?)";
        // Username sekarang menggunakan email
        $query_user = "INSERT INTO user (username, password, id_pasien) VALUES (?, ?, ?)"; 

        $conn->beginTransaction(); 
        
        $stmt_pasien = $conn->prepare($query_pasien);
        $stmt_user = $conn->prepare($query_user); 
        
        $stmt_pasien->execute([$nama, $hp, $email]); 
        
        $last_id_pasien = $conn->lastInsertId();
        
        // --- BARIS YANG DIUBAH ---
        // 1. Username diisi dengan $email
        // 2. Password diisi dengan sha1($hp)
        $stmt_user->execute([$email, sha1($hp), $last_id_pasien]); 
        // -------------------------
        
        $conn->commit();
        $response['message'] = "Successful! Please login using your **email** as username and your **phone number** as the initial password.";
    }

} catch (Exception $e) { 
    if ($conn->inTransaction()) {
        $conn->rollback();
    }
    
    $response['message'] = "Gagal : " . $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($response);

?>