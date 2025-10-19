<?php
// Fungsi untuk koneksi database
function connectDB() {
    $conn = new mysqli("localhost", "root", "", "sisplang_db");
    if ($conn->connect_error) {
        die("Koneksi gagal: " . $conn->connect_error);
    }
    return $conn;
}

// ===============================
// FUNGSI UTILITAS & SETTINGS
// ===============================

// FUNGSI BARU: Inisialisasi settings table jika belum ada
function initSettingsTable() {
    $conn = connectDB();
    
    $query = "CREATE TABLE IF NOT EXISTS settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        value TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    $conn->query($query);
    $conn->close();
}

// FUNGSI BARU: Cek dan proses otomatis kenaikan kelas
function cekDanProsesOtomatis() {
    $conn = connectDB();
    
    // Ambil tahun ajaran terakhir diproses
    $query_setting = "SELECT value FROM settings WHERE name = 'last_auto_process'";
    $result = $conn->query($query_setting);
    
    $last_process = null;
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $last_process = $row['value'];
    }
    
    $current_month = date('m');
    $current_year = date('Y');
    
    // Cek apakah sudah waktunya proses otomatis (Juli setiap tahun)
    if ($current_month == 7 && $last_process != $current_year) {
        
        try {
            $conn->begin_transaction();
            
            // 1. Proses siswa kelas XII (lulus)
            $query_lulus = "UPDATE siswa s 
                           JOIN kelas k ON s.kelas_id = k.id 
                           SET s.status = 'lulus' 
                           WHERE k.tingkat = 'XII' AND s.status = 'aktif'";
            $conn->query($query_lulus);
            
            // Nonaktifkan user siswa yang lulus
            $query_nonaktif_user = "UPDATE users u 
                                   JOIN siswa s ON u.siswa_id = s.id 
                                   SET u.status = 'nonaktif' 
                                   WHERE s.status = 'lulus' AND u.role = 'siswa'";
            $conn->query($query_nonaktif_user);
            
            // 2. Proses kenaikan kelas X -> XI
            $query_naik_xi = "UPDATE siswa s 
                             JOIN kelas k ON s.kelas_id = k.id 
                             JOIN kelas k_baru ON k_baru.tingkat = 'XI' AND k_baru.jurusan = k.jurusan 
                             SET s.kelas_id = k_baru.id 
                             WHERE k.tingkat = 'X' AND s.status = 'aktif'";
            $conn->query($query_naik_xi);
            
            // 3. Proses kenaikan kelas XI -> XII
            $query_naik_xii = "UPDATE siswa s 
                              JOIN kelas k ON s.kelas_id = k.id 
                              JOIN kelas k_baru ON k_baru.tingkat = 'XII' AND k_baru.jurusan = k.jurusan 
                              SET s.kelas_id = k_baru.id 
                              WHERE k.tingkat = 'XI' AND s.status = 'aktif'";
            $conn->query($query_naik_xii);
            
            // 4. Update setting terakhir diproses
            if ($last_process === null) {
                $query_insert = "INSERT INTO settings (name, value) VALUES ('last_auto_process', '$current_year')";
                $conn->query($query_insert);
            } else {
                $query_update = "UPDATE settings SET value = '$current_year' WHERE name = 'last_auto_process'";
                $conn->query($query_update);
            }
            
            $conn->commit();
            
            // Log proses otomatis
            error_log("Proses otomatis kenaikan kelas berhasil dijalankan pada " . date('Y-m-d H:i:s'));
            
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Gagal proses otomatis: " . $e->getMessage());
        }
    }
    
    $conn->close();
}

// Panggil inisialisasi di setiap request
initSettingsTable();

// Panggil cek otomatis di setiap request
cekDanProsesOtomatis();

// ===============================
// FUNGSI HANDLE REQUEST KELAS
// ===============================

// Fungsi untuk menangani semua request terkait kelas
function handleKelasRequests() {
    // Handle AJAX requests pertama
    if (isset($_GET['action'])) {
        switch ($_GET['action']) {
            case 'get_kelas_data':
                if (isset($_GET['id'])) {
                    $id = intval($_GET['id']);
                    getKelasDataForEdit($id);
                }
                break;
            case 'get_kelas_stats':
                if (isset($_GET['id'])) {
                    $id = intval($_GET['id']);
                    getKelasStats($id);
                }
                break;
        }
    }
    
    // Handle POST requests
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'tambah_kelas':
                $result = prosesTambahKelas($_POST);
                if ($result['status'] === 'success') {
                    $_SESSION['success'] = $result['message'];
                } else {
                    $_SESSION['error'] = $result['message'];
                }
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
                
            case 'edit_kelas':
                $result = prosesEditKelas($_POST);
                if ($result['status'] === 'success') {
                    $_SESSION['success'] = $result['message'];
                } else {
                    $_SESSION['error'] = $result['message'];
                }
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
                
            case 'hapus_kelas':
                $result = prosesHapusKelas($_POST['id']);
                if ($result['status'] === 'success') {
                    $_SESSION['success'] = $result['message'];
                } else {
                    $_SESSION['error'] = $result['message'];
                }
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
        }
    }
    
    // Return data kelas untuk ditampilkan
    return getAllKelasWithStats();
}

// FUNGSI BARU: Dapatkan statistik kelas untuk AJAX
function getKelasStats($id) {
    $conn = connectDB();
    
    $query = "
        SELECT COUNT(s.id) as jumlah_siswa
        FROM kelas k
        LEFT JOIN siswa s ON k.id = s.kelas_id AND s.status = 'aktif'
        WHERE k.id = ?
        GROUP BY k.id
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $response = [
            'success' => true,
            'jumlah_siswa' => $row['jumlah_siswa']
        ];
    } else {
        $response = [
            'success' => false,
            'error' => 'Data kelas tidak ditemukan',
            'jumlah_siswa' => 0
        ];
    }
    
    $stmt->close();
    $conn->close();
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

// FUNGSI BARU: Dapatkan semua data kelas dengan statistik
function getAllKelasWithStats() {
    $conn = connectDB();
    $query = "
        SELECT k.*, 
               COUNT(s.id) as jumlah_siswa
        FROM kelas k
        LEFT JOIN siswa s ON k.id = s.kelas_id AND s.status = 'aktif'
        GROUP BY k.id
        ORDER BY k.tingkat, k.jurusan, k.nama_kelas ASC
    ";
    $result = $conn->query($query);
    $data = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    $conn->close();
    return $data;
}

// FUNGSI BARU: Dapatkan data kelas lengkap dengan statistik untuk modal edit
function getKelasDataLengkap($id) {
    $conn = connectDB();
    
    // Ambil data dasar kelas
    $query = "
        SELECT k.*, 
               COUNT(s.id) as jumlah_siswa
        FROM kelas k
        LEFT JOIN siswa s ON k.id = s.kelas_id AND s.status = 'aktif'
        WHERE k.id = ?
        GROUP BY k.id
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $kelas = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    
    return $kelas;
}

// FUNGSI BARU: Dapatkan data kelas untuk keperluan edit (JSON response)
function getKelasDataForEdit($id) {
    $kelas = getKelasDataLengkap($id);
    header('Content-Type: application/json');
    echo json_encode($kelas);
    exit();
}

// ===============================
// FUNGSI SISWA
// ===============================

// FUNGSI BARU: Hitung total poin pelanggaran siswa
function hitungTotalPoinPelanggaran($siswa_id) {
    $conn = connectDB();
    
    $query = "SELECT COALESCE(SUM(j.point), 0) as total_poin_pelanggaran 
              FROM pelanggaran p 
              JOIN jenis_pelanggaran j ON p.jenis_id = j.id 
              WHERE p.siswa_id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $siswa_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    $stmt->close();
    $conn->close();
    
    return $row['total_poin_pelanggaran'];
}

// FUNGSI BARU: Hitung sisa poin siswa (100 - total pelanggaran, minimal 0)
function hitungSisaPoin($siswa_id) {
    $total_poin_pelanggaran = hitungTotalPoinPelanggaran($siswa_id);
    $sisa_poin = 100 - $total_poin_pelanggaran;
    
    return max(0, $sisa_poin); // Pastikan tidak minus
}

// FUNGSI BARU: Dapatkan status berdasarkan sisa poin
function getStatusByPoin($sisa_poin) {
    if ($sisa_poin >= 90) {
        return ['status' => 'Sangat Baik', 'class' => 'badge-point-hijau'];
    } elseif ($sisa_poin >= 70) {
        return ['status' => 'Baik', 'class' => 'badge-point-biru'];
    } elseif ($sisa_poin >= 50) {
        return ['status' => 'Cukup', 'class' => 'badge-point-kuning'];
    } elseif ($sisa_poin >= 30) {
        return ['status' => 'Kurang', 'class' => 'badge-point-orange'];
    } else {
        return ['status' => 'Sangat Kurang', 'class' => 'badge-point-merah'];
    }
}

// FUNGSI BARU: Dapatkan data siswa lengkap dengan perhitungan poin yang benar
function getSiswaDataLengkap($siswa_id) {
    $conn = connectDB();
    
    $query = "
        SELECT s.*, k.tingkat, k.jurusan, k.nama_kelas
        FROM siswa s
        JOIN kelas k ON s.kelas_id = k.id
        WHERE s.id = ? AND s.status = 'aktif'
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $siswa_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $siswa = $result->fetch_assoc();
    $stmt->close();
    
    if ($siswa) {
        // Hitung poin yang benar
        $total_poin_pelanggaran = hitungTotalPoinPelanggaran($siswa_id);
        $sisa_poin = hitungSisaPoin($siswa_id);
        $status_info = getStatusByPoin($sisa_poin);
        
        $siswa['total_poin_pelanggaran'] = $total_poin_pelanggaran;
        $siswa['sisa_poin'] = $sisa_poin;
        $siswa['status_text'] = $status_info['status'];
        $siswa['status_class'] = $status_info['class'];
    }
    
    $conn->close();
    return $siswa;
}

// Fungsi untuk mendapatkan semua data siswa (DIPERBAIKI)
function getAllSiswa() {
    $conn = connectDB();
    $query = "
        SELECT s.id, s.nis, s.nama_lengkap, s.jenis_kelamin, 
               k.tingkat, k.jurusan, k.nama_kelas
        FROM siswa s
        JOIN kelas k ON s.kelas_id = k.id
        WHERE s.status = 'aktif'
        ORDER BY s.nama_lengkap ASC
    ";
    $result = $conn->query($query);
    $data = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // Hitung poin yang benar untuk setiap siswa
            $total_poin_pelanggaran = hitungTotalPoinPelanggaran($row['id']);
            $sisa_poin = hitungSisaPoin($row['id']);
            $status_info = getStatusByPoin($sisa_poin);
            
            $row['total_poin_pelanggaran'] = $total_poin_pelanggaran;
            $row['sisa_poin'] = $sisa_poin;
            $row['status_text'] = $status_info['status'];
            $row['status_class'] = $status_info['class'];
            $data[] = $row;
        }
    }
    $conn->close();
    return $data;
}

// Fungsi untuk mendapatkan data siswa berdasarkan ID (DIPERBAIKI)
function getSiswaById($id) {
    return getSiswaDataLengkap($id);
}

// FUNGSI BARU: Hapus siswa secara permanen (data dan user)
function hapusSiswaPermanen($id) {
    $conn = connectDB();
    
    try {
        $conn->begin_transaction();
        
        // 1. Hapus data pelanggaran terkait siswa
        $query1 = "DELETE FROM pelanggaran WHERE siswa_id = ?";
        $stmt1 = $conn->prepare($query1);
        $stmt1->bind_param("i", $id);
        $stmt1->execute();
        $stmt1->close();
        
        // 2. Hapus user terkait siswa
        $query2 = "DELETE FROM users WHERE siswa_id = ?";
        $stmt2 = $conn->prepare($query2);
        $stmt2->bind_param("i", $id);
        $stmt2->execute();
        $stmt2->close();
        
        // 3. Hapus data siswa
        $query3 = "DELETE FROM siswa WHERE id = ?";
        $stmt3 = $conn->prepare($query3);
        $stmt3->bind_param("i", $id);
        $stmt3->execute();
        $stmt3->close();
        
        $conn->commit();
        return ['status' => 'success', 'message' => 'Data siswa berhasil dihapus secara permanen'];
        
    } catch (Exception $e) {
        $conn->rollback();
        return ['status' => 'error', 'message' => 'Gagal menghapus data siswa: ' . $e->getMessage()];
    } finally {
        $conn->close();
    }
}

// Fungsi untuk menambah siswa dan user sekaligus dengan username dan password custom
function addSiswaWithAccount($data) {
    $conn = connectDB();
    
    try {
        $conn->begin_transaction();
        
        // Insert data siswa (tanpa poin_awal)
        $query = "INSERT INTO siswa (nis, nama_lengkap, jenis_kelamin, kelas_id, status) VALUES (?, ?, ?, ?, 'aktif')";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssi", $data['nis'], $data['nama_lengkap'], $data['jenis_kelamin'], $data['kelas_id']);
        
        if ($stmt->execute()) {
            // Buat user untuk siswa dengan username dan password custom
            $siswa_id = $stmt->insert_id;
            $username = $data['username'];
            $password = password_hash($data['password'], PASSWORD_DEFAULT);
            $role = 'siswa';
            
            $query_user = "INSERT INTO users (username, password, nama_lengkap, role, siswa_id) VALUES (?, ?, ?, ?, ?)";
            $stmt_user = $conn->prepare($query_user);
            $stmt_user->bind_param("ssssi", $username, $password, $data['nama_lengkap'], $role, $siswa_id);
            
            if ($stmt_user->execute()) {
                $conn->commit();
                $response = ['status' => 'success', 'message' => 'Data siswa dan akun berhasil disimpan'];
            } else {
                throw new Exception('Gagal membuat akun user: ' . $stmt_user->error);
            }
            $stmt_user->close();
        } else {
            throw new Exception('Gagal menyimpan data siswa: ' . $stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        $conn->rollback();
        $response = ['status' => 'error', 'message' => $e->getMessage()];
    } finally {
        $conn->close();
    }
    
    return $response;
}

// Fungsi untuk mengedit data siswa
function editSiswa($data) {
    $conn = connectDB();
    
    // Update data siswa
    $query = "UPDATE siswa SET nis = ?, nama_lengkap = ?, jenis_kelamin = ?, kelas_id = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssii", $data['nis'], $data['nama_lengkap'], $data['jenis_kelamin'], $data['kelas_id'], $data['id']);
    
    if ($stmt->execute()) {
        // Update user jika ada perubahan nama
        $query_user = "UPDATE users SET nama_lengkap = ? WHERE siswa_id = ?";
        $stmt_user = $conn->prepare($query_user);
        $stmt_user->bind_param("si", $data['nama_lengkap'], $data['id']);
        $stmt_user->execute();
        $stmt_user->close();
        
        $response = ['status' => 'success', 'message' => 'Data siswa berhasil diperbarui'];
    } else {
        $response = ['status' => 'error', 'message' => 'Gagal memperbarui data siswa: ' . $conn->error];
    }
    
    $stmt->close();
    $conn->close();
    
    return $response;
}

// Fungsi untuk mendapatkan teks jenis kelamin
function getJenisKelamin($jk) {
    return $jk == 'L' ? 'Laki-laki' : 'Perempuan';
}

// ===============================
// FUNGSI KELAS
// ===============================

// Fungsi untuk mendapatkan semua data kelas
function getAllKelas() {
    $conn = connectDB();
    $query = "SELECT * FROM kelas ORDER BY tingkat, jurusan ASC";
    $result = $conn->query($query);
    $data = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    $conn->close();
    return $data;
}

// Fungsi untuk menambah kelas
function addKelas($data) {
    $conn = connectDB();
    $query = "INSERT INTO kelas (nama_kelas, tingkat, jurusan) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sss", $data['nama_kelas'], $data['tingkat'], $data['jurusan']);
    
    if ($stmt->execute()) {
        $response = ['status' => 'success', 'message' => 'Data kelas berhasil disimpan'];
    } else {
        $response = ['status' => 'error', 'message' => 'Gagal menyimpan data kelas: ' . $conn->error];
    }
    
    $stmt->close();
    $conn->close();
    
    return $response;
}

// Fungsi untuk mengedit kelas
function editKelas($data) {
    $conn = connectDB();
    $query = "UPDATE kelas SET nama_kelas = ?, tingkat = ?, jurusan = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssi", $data['nama_kelas'], $data['tingkat'], $data['jurusan'], $data['id']);
    
    if ($stmt->execute()) {
        $response = ['status' => 'success', 'message' => 'Data kelas berhasil diperbarui'];
    } else {
        $response = ['status' => 'error', 'message' => 'Gagal memperbarui data kelas: ' . $conn->error];
    }
    
    $stmt->close();
    $conn->close();
    
    return $response;
}

// Fungsi untuk menghapus kelas
function deleteKelas($id) {
    $conn = connectDB();
    
    // Cek apakah ada siswa yang terkait dengan kelas ini
    $query_check = "SELECT COUNT(*) as total FROM siswa WHERE kelas_id = ?";
    $stmt_check = $conn->prepare($query_check);
    $stmt_check->bind_param("i", $id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $row_check = $result_check->fetch_assoc();
    $stmt_check->close();
    
    if ($row_check['total'] > 0) {
        $response = ['status' => 'error', 'message' => 'Tidak dapat menghapus kelas ini karena masih ada siswa yang terkait'];
    } else {
        $query = "DELETE FROM kelas WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $response = ['status' => 'success', 'message' => 'Data kelas berhasil dihapus'];
        } else {
            $response = ['status' => 'error', 'message' => 'Gagal menghapus data kelas: ' . $conn->error];
        }
        
        $stmt->close();
    }
    
    $conn->close();
    
    return $response;
}

// ===============================
// FUNGSI JENIS PELANGGARAN
// ===============================

// Fungsi untuk mendapatkan semua data jenis pelanggaran
function getAllJenisPelanggaran() {
    $conn = connectDB();
    $query = "SELECT * FROM jenis_pelanggaran ORDER BY point DESC, nama_pelanggaran ASC";
    $result = $conn->query($query);
    $data = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // Tambahkan kategori berdasarkan point
            $row['kategori'] = getKategoriByPoint($row['point']);
            $data[] = $row;
        }
    }
    $conn->close();
    return $data;
}

// Fungsi untuk mendapatkan kategori berdasarkan point
function getKategoriByPoint($point) {
    // Konsisten dengan getBadgeClassPoint:
    // <=10 => ringan, 11-29 => sedang, >=30 => berat
    $p = intval($point);
    if ($p <= 10) {
        return 'ringan';
    } elseif ($p <= 29) {
        return 'sedang';
    } else {
        return 'berat';
    }
}

// Fungsi untuk mendapatkan label kategori
function getLabelKategori($kategori) {
    $labels = [
        'ringan' => 'Pelanggaran Ringan',
        'sedang' => 'Pelanggaran Sedang', 
        'berat' => 'Pelanggaran Berat'
    ];
    return $labels[$kategori] ?? 'Tidak Diketahui';
}

// Fungsi untuk mendapatkan class badge kategori
function getBadgeClassKategori($kategori) {
    $classes = [
        'ringan' => 'bg-success',
        'sedang' => 'bg-warning',
        'berat' => 'bg-danger'
    ];
    return $classes[$kategori] ?? 'bg-secondary';
}

// Fungsi untuk mendapatkan class badge point
function getBadgeClassPoint($point) {
    // lebih granular: <=10 merah, 11-29 orange, 30-49 kuning, 50-69 biru, >=70 hijau
    if ($point <= 10) {
        return 'badge-point-merah';
    } elseif ($point <= 29) {
        return 'badge-point-orange';
    } elseif ($point <= 49) {
        return 'badge-point-kuning';
    } elseif ($point <= 69) {
        return 'badge-point-biru';
    } else {
        return 'badge-point-hijau';
    }
}

// helper: pastikan point integer dan dalam rentang 1..100
function validatePointValue($point) {
	$point = intval($point);
	if ($point < 1 || $point > 100) {
		return false;
	}
	return true;
}

// Fungsi untuk menambah jenis pelanggaran
function addJenisPelanggaran($data) {
    $conn = connectDB();
    
    // Validasi data
    if (empty($data['nama_pelanggaran']) || (!isset($data['point']) && $data['point'] !== '0')) {
        return ['status' => 'error', 'message' => 'Nama pelanggaran dan point harus diisi'];
    }

    // Validasi rentang point
    if (!validatePointValue($data['point'])) {
        return ['status' => 'error', 'message' => 'Nilai point harus integer antara 1 sampai 100'];
    }
    
    // Cek apakah nama pelanggaran sudah ada
    $query_check = "SELECT id FROM jenis_pelanggaran WHERE nama_pelanggaran = ?";
    $stmt_check = $conn->prepare($query_check);
    $stmt_check->bind_param("s", $data['nama_pelanggaran']);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        $stmt_check->close();
        $conn->close();
        return ['status' => 'error', 'message' => 'Jenis pelanggaran dengan nama tersebut sudah ada'];
    }
    $stmt_check->close();
    
    // Insert data
    $query = "INSERT INTO jenis_pelanggaran (nama_pelanggaran, deskripsi, point, sanksi) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $point_int = intval($data['point']);
    $stmt->bind_param("ssis", 
        $data['nama_pelanggaran'],
        $data['deskripsi'],
        $point_int, 
        $data['sanksi']
    );
    
    if ($stmt->execute()) {
        $response = ['status' => 'success', 'message' => 'Jenis pelanggaran berhasil ditambahkan'];
    } else {
        $response = ['status' => 'error', 'message' => 'Gagal menambah jenis pelanggaran: ' . $conn->error];
    }
    
    $stmt->close();
    $conn->close();
    
    return $response;
}

// Fungsi untuk mengedit jenis pelanggaran
function editJenisPelanggaran($data) {
    $conn = connectDB();
    
    // Validasi data
    if (empty($data['nama_pelanggaran']) || (!isset($data['point']) && $data['point'] !== '0')) {
        return ['status' => 'error', 'message' => 'Nama pelanggaran dan point harus diisi'];
    }

    // Validasi rentang point
    if (!validatePointValue($data['point'])) {
        return ['status' => 'error', 'message' => 'Nilai point harus integer antara 1 sampai 100'];
    }
    
    // Cek apakah nama pelanggaran sudah ada (kecuali untuk data yang sama)
    $query_check = "SELECT id FROM jenis_pelanggaran WHERE nama_pelanggaran = ? AND id != ?";
    $stmt_check = $conn->prepare($query_check);
    $stmt_check->bind_param("si", $data['nama_pelanggaran'], $data['id']);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        $stmt_check->close();
        $conn->close();
        return ['status' => 'error', 'message' => 'Jenis pelanggaran dengan nama tersebut sudah ada'];
    }
    $stmt_check->close();
    
    // Update data
    $query = "UPDATE jenis_pelanggaran SET nama_pelanggaran = ?, deskripsi = ?, point = ?, sanksi = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $point_int = intval($data['point']);
    $stmt->bind_param("ssisi", 
        $data['nama_pelanggaran'],
        $data['deskripsi'],
        $point_int,
        $data['sanksi'],
        $data['id']
    );
    
    if ($stmt->execute()) {
        $response = ['status' => 'success', 'message' => 'Jenis pelanggaran berhasil diperbarui'];
    } else {
        $response = ['status' => 'error', 'message' => 'Gagal memperbarui jenis pelanggaran: ' . $conn->error];
    }
    
    $stmt->close();
    $conn->close();
    
    return $response;
}

// Fungsi untuk menghapus jenis pelanggaran
function deleteJenisPelanggaran($id) {
    $conn = connectDB();
    
    // Cek apakah jenis pelanggaran ini sudah digunakan
    $query_check = "SELECT COUNT(*) as total FROM pelanggaran WHERE jenis_id = ?";
    $stmt_check = $conn->prepare($query_check);
    $stmt_check->bind_param("i", $id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $row_check = $result_check->fetch_assoc();
    $stmt_check->close();
    
    if ($row_check['total'] > 0) {
        $response = ['status' => 'error', 'message' => 'Tidak dapat menghapus jenis pelanggaran ini karena sudah digunakan dalam data pelanggaran'];
    } else {
        $query = "DELETE FROM jenis_pelanggaran WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $response = ['status' => 'success', 'message' => 'Jenis pelanggaran berhasil dihapus'];
        } else {
            $response = ['status' => 'error', 'message' => 'Gagal menghapus jenis pelanggaran: ' . $conn->error];
        }
        
        $stmt->close();
    }
    
    $conn->close();
    
    return $response;
}

// Fungsi untuk mendapatkan data jenis pelanggaran berdasarkan ID
function getJenisPelanggaranById($id) {
    $conn = connectDB();
    $query = "SELECT * FROM jenis_pelanggaran WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    
    if ($data) {
        // Tambahkan kategori
        $data['kategori'] = getKategoriByPoint($data['point']);
    }
    
    $stmt->close();
    $conn->close();
    return $data;
}

// ===============================
// FUNGSI PELANGGARAN
// ===============================

// Fungsi untuk menambah pelanggaran siswa
function addPelanggaran($siswa_id, $jenis_id, $keterangan = '') {
    $conn = connectDB();
    
    // Ambil data jenis pelanggaran untuk mendapatkan poin
    $query_jenis = "SELECT point FROM jenis_pelanggaran WHERE id = ?";
    $stmt_jenis = $conn->prepare($query_jenis);
    $stmt_jenis->bind_param("i", $jenis_id);
    $stmt_jenis->execute();
    $result_jenis = $stmt_jenis->get_result();
    $jenis = $result_jenis->fetch_assoc();
    $point = $jenis['point'];
    $stmt_jenis->close();
    
    // Pastikan keterangan memiliki nilai default jika kosong
    $keterangan = trim((string)$keterangan);
    if ($keterangan === '') {
        $keterangan = 'Tidak Ada Keterangan';
    }
    
    // Insert data pelanggaran
    $query = "INSERT INTO pelanggaran (siswa_id, jenis_id, user_id, tgl, keterangan) VALUES (?, ?, ?, NOW(), ?)";
    $stmt = $conn->prepare($query);
    $user_id = $_SESSION['user_id'] ?? null; // User yang sedang login, fallback null
    $stmt->bind_param("iiis", $siswa_id, $jenis_id, $user_id, $keterangan);
    
    if ($stmt->execute()) {
        $response = ['status' => 'success', 'message' => 'Pelanggaran berhasil dicatat'];
    } else {
        $response = ['status' => 'error', 'message' => 'Gagal mencatat pelanggaran: ' . $conn->error];
    }
    
    $stmt->close();
    $conn->close();
    
    return $response;
}

// Fungsi untuk mengedit pelanggaran
function editPelanggaran($data) {
    $conn = connectDB();
    
    $query = "UPDATE pelanggaran SET siswa_id = ?, jenis_id = ?, keterangan = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iisi", $data['siswa_id'], $data['jenis_id'], $data['keterangan'], $data['id']);
    
    if ($stmt->execute()) {
        $response = ['status' => 'success', 'message' => 'Data pelanggaran berhasil diperbarui'];
    } else {
        $response = ['status' => 'error', 'message' => 'Gagal memperbarui data pelanggaran: ' . $conn->error];
    }
    
    $stmt->close();
    $conn->close();
    
    return $response;
}

// Fungsi untuk menghapus pelanggaran
function deletePelanggaran($id) {
    $conn = connectDB();
    
    $query = "DELETE FROM pelanggaran WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $response = ['status' => 'success', 'message' => 'Data pelanggaran berhasil dihapus'];
    } else {
        $response = ['status' => 'error', 'message' => 'Gagal menghapus data pelanggaran: ' . $conn->error];
    }
    
    $stmt->close();
    $conn->close();
    
    return $response;
}

// Fungsi untuk mendapatkan data pelanggaran siswa
function getPelanggaranBySiswaId($siswa_id) {
    $conn = connectDB();
    $query = "
        SELECT p.*, j.nama_pelanggaran, j.point, u.nama_lengkap as nama_guru
        FROM pelanggaran p
        JOIN jenis_pelanggaran j ON p.jenis_id = j.id
        JOIN users u ON p.user_id = u.id
        WHERE p.siswa_id = ?
        ORDER BY p.tgl DESC
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $siswa_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    $stmt->close();
    $conn->close();
    return $data;
}

// Fungsi untuk mendapatkan data pelanggaran berdasarkan ID
function getPelanggaranById($id) {
    $conn = connectDB();
    $query = "
        SELECT p.*, j.nama_pelanggaran, j.point, s.nama_lengkap as nama_siswa, k.nama_kelas
        FROM pelanggaran p
        JOIN jenis_pelanggaran j ON p.jenis_id = j.id
        JOIN siswa s ON p.siswa_id = s.id
        JOIN kelas k ON s.kelas_id = k.id
        WHERE p.id = ?
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $data;
}

// ===============================
// FUNGSI USER & AKUN
// ===============================

// Fungsi untuk mendapatkan data user siswa berdasarkan ID siswa
function getUserSiswaData($siswa_id) {
    $conn = connectDB();
    
    $query = "
        SELECT u.id as user_id, u.username, u.nama_lengkap, u.siswa_id, s.nis
        FROM users u
        JOIN siswa s ON u.siswa_id = s.id
        WHERE u.siswa_id = ? AND u.role = 'siswa'
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $siswa_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();
        $stmt->close();
        $conn->close();
        
        header('Content-Type: application/json');
        echo json_encode($data);
    } else {
        $stmt->close();
        $conn->close();
        
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Data user siswa tidak ditemukan']);
    }
    exit();
}

// Fungsi untuk edit akun siswa
function editAkunSiswa($data) {
    $conn = connectDB();
    
    // Cek apakah user yang sedang login adalah pemilik akun
    $current_user_id = $_SESSION['user_id'];
    $query_check = "SELECT role FROM users WHERE id = ?";
    $stmt_check = $conn->prepare($query_check);
    $stmt_check->bind_param("i", $current_user_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $user_data = $result_check->fetch_assoc();
    $stmt_check->close();
    
    // Jika bukan admin dan bukan pemilik akun
    if ($user_data['role'] !== 'admin' && $current_user_id != $data['user_id']) {
        return ['status' => 'error', 'message' => 'Anda tidak memiliki akses untuk mengubah akun ini'];
    }
    
    // Update username jika diberikan
    if (!empty($data['username'])) {
        $query = "UPDATE users SET username = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $data['username'], $data['user_id']);
        
        if (!$stmt->execute()) {
            $stmt->close();
            $conn->close();
            return ['status' => 'error', 'message' => 'Gagal memperbarui username: ' . $conn->error];
        }
        $stmt->close();
    }
    
    // Update password jika diberikan
    if (!empty($data['password'])) {
        $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
        $query = "UPDATE users SET password = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $hashed_password, $data['user_id']);
        
        if (!$stmt->execute()) {
            $stmt->close();
            $conn->close();
            return ['status' => 'error', 'message' => 'Gagal memperbarui password: ' . $conn->error];
        }
        $stmt->close();
    }
    
    $conn->close();
    
    return ['status' => 'success', 'message' => 'Akun siswa berhasil diperbarui'];
}

// ===============================
// PROSES FUNGSI (WRAPPER)
// ===============================

// Fungsi untuk proses tambah siswa
function prosesTambahSiswa($data) {
    return addSiswaWithAccount($data);
}

// Fungsi untuk proses edit siswa
function prosesEditSiswa($data) {
    return editSiswa($data);
}

// FUNGSI BARU: Proses hapus siswa permanen
function prosesHapusSiswa($id) {
    return hapusSiswaPermanen($id);
}

// Fungsi untuk proses tambah kelas
function prosesTambahKelas($data) {
    return addKelas($data);
}

// Fungsi untuk proses edit kelas
function prosesEditKelas($data) {
    return editKelas($data);
}

// Fungsi untuk proses hapus kelas
function prosesHapusKelas($id) {
    return deleteKelas($id);
}

// Fungsi untuk proses tambah pelanggaran
function prosesTambahPelanggaran($data) {
    return addPelanggaran($data['siswa_id'], $data['jenis_id'], $data['keterangan']);
}

// Fungsi untuk proses edit pelanggaran
function prosesEditPelanggaran($data) {
    return editPelanggaran($data);
}

// Fungsi untuk proses hapus pelanggaran
function prosesHapusPelanggaran($id) {
    return deletePelanggaran($id);
}

// Fungsi untuk proses tambah jenis pelanggaran
function prosesTambahJenisPelanggaran($data) {
    return addJenisPelanggaran($data);
}

// Fungsi untuk proses edit jenis pelanggaran
function prosesEditJenisPelanggaran($data) {
    return editJenisPelanggaran($data);
}

// Fungsi untuk proses hapus jenis pelanggaran
function prosesHapusJenisPelanggaran($id) {
    return deleteJenisPelanggaran($id);
}

// ===============================
// FUNGSI JSON RESPONSE (AJAX)
// ===============================

// Fungsi untuk mendapatkan data siswa dalam format JSON untuk keperluan edit (DIPERBAIKI)
function getSiswaDataForEdit($id) {
    $siswa = getSiswaDataLengkap($id);
    header('Content-Type: application/json');
    echo json_encode($siswa);
    exit();
}

// Fungsi untuk mendapatkan data pelanggaran dalam format JSON untuk keperluan edit
function getPelanggaranDataForEdit($id) {
    $pelanggaran = getPelanggaranById($id);
    header('Content-Type: application/json');
    echo json_encode($pelanggaran);
    exit();
}

// Fungsi untuk mendapatkan data jenis pelanggaran dalam format JSON untuk keperluan edit
function getJenisPelanggaranDataForEdit($id) {
    $jenis = getJenisPelanggaranById($id);
    header('Content-Type: application/json');
    echo json_encode($jenis);
    exit();
}

// Fungsi untuk mendapatkan riwayat pelanggaran siswa dalam format JSON
function getRiwayatPelanggaranJSON($siswa_id) {
    $riwayat = getPelanggaranBySiswaId($siswa_id);
    
    // Format tanggal untuk setiap pelanggaran
    foreach ($riwayat as &$pelanggaran) {
        $pelanggaran['tgl'] = date('d-m-Y H:i', strtotime($pelanggaran['tgl']));
    }
    
    header('Content-Type: application/json');
    echo json_encode($riwayat);
    exit();
}

// ===============================
// FUNGSI PENGATURAN SISTEM
// ===============================

// FUNGSI BARU: Dapatkan semua data pengguna
function getAllUsers() {
    $conn = connectDB();
    $query = "
        SELECT u.*, s.nis 
        FROM users u 
        LEFT JOIN siswa s ON u.siswa_id = s.id 
        ORDER BY u.role, u.nama_lengkap ASC
    ";
    $result = $conn->query($query);
    $data = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    $conn->close();
    return $data;
}

// FUNGSI BARU: Dapatkan data pengguna berdasarkan ID
function getUserById($id) {
    $conn = connectDB();
    $query = "
        SELECT u.*, s.nis 
        FROM users u 
        LEFT JOIN siswa s ON u.siswa_id = s.id 
        WHERE u.id = ?
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $data;
}

// FUNGSI BARU: Tambah pengguna baru
function addUser($data) {
    $conn = connectDB();
    
    // Validasi data
    if (empty($data['username']) || empty($data['password']) || empty($data['nama_lengkap']) || empty($data['role'])) {
        return ['status' => 'error', 'message' => 'Semua field wajib diisi'];
    }
    
    // Cek apakah username sudah ada
    $query_check = "SELECT id FROM users WHERE username = ?";
    $stmt_check = $conn->prepare($query_check);
    $stmt_check->bind_param("s", $data['username']);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        $stmt_check->close();
        $conn->close();
        return ['status' => 'error', 'message' => 'Username sudah digunakan'];
    }
    $stmt_check->close();
    
    // Hash password
    $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
    
    // Insert data
    $query = "INSERT INTO users (username, password, nama_lengkap, role, status) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $status = 'aktif';
    $stmt->bind_param("sssss", 
        $data['username'],
        $hashed_password,
        $data['nama_lengkap'],
        $data['role'],
        $status
    );
    
    if ($stmt->execute()) {
        $response = ['status' => 'success', 'message' => 'Pengguna berhasil ditambahkan'];
    } else {
        $response = ['status' => 'error', 'message' => 'Gagal menambah pengguna: ' . $conn->error];
    }
    
    $stmt->close();
    $conn->close();
    
    return $response;
}

// FUNGSI BARU: Edit pengguna
function editUser($data) {
    $conn = connectDB();
    
    // Validasi data
    if (empty($data['username']) || empty($data['nama_lengkap']) || empty($data['role'])) {
        return ['status' => 'error', 'message' => 'Username, nama lengkap, dan role wajib diisi'];
    }
    
    // Cek apakah username sudah ada (kecuali untuk data yang sama)
    $query_check = "SELECT id FROM users WHERE username = ? AND id != ?";
    $stmt_check = $conn->prepare($query_check);
    $stmt_check->bind_param("si", $data['username'], $data['id']);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        $stmt_check->close();
        $conn->close();
        return ['status' => 'error', 'message' => 'Username sudah digunakan'];
    }
    $stmt_check->close();
    
    // Update data
    if (!empty($data['password'])) {
        // Jika password diisi, update password juga
        $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
        $query = "UPDATE users SET username = ?, password = ?, nama_lengkap = ?, role = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssssi", 
            $data['username'],
            $hashed_password,
            $data['nama_lengkap'],
            $data['role'],
            $data['id']
        );
    } else {
        // Jika password tidak diisi, jangan update password
        $query = "UPDATE users SET username = ?, nama_lengkap = ?, role = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssi", 
            $data['username'],
            $data['nama_lengkap'],
            $data['role'],
            $data['id']
        );
    }
    
    if ($stmt->execute()) {
        $response = ['status' => 'success', 'message' => 'Data pengguna berhasil diperbarui'];
    } else {
        $response = ['status' => 'error', 'message' => 'Gagal memperbarui data pengguna: ' . $conn->error];
    }
    
    $stmt->close();
    $conn->close();
    
    return $response;
}

// FUNGSI BARU: Ubah status pengguna
function toggleUserStatus($id, $status) {
    $conn = connectDB();
    
    $query = "UPDATE users SET status = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $status, $id);
    
    if ($stmt->execute()) {
        $action = $status == 'aktif' ? 'diaktifkan' : 'dinonaktifkan';
        $response = ['status' => 'success', 'message' => "Pengguna berhasil $action"];
    } else {
        $response = ['status' => 'error', 'message' => 'Gagal mengubah status pengguna: ' . $conn->error];
    }
    
    $stmt->close();
    $conn->close();
    
    return $response;
}

// FUNGSI BARU: Hapus pengguna
function deleteUser($id) {
    $conn = connectDB();
    
    // Cek apakah user sedang login
    if ($id == $_SESSION['user_id']) {
        return ['status' => 'error', 'message' => 'Tidak dapat menghapus akun yang sedang digunakan'];
    }
    
    $query = "DELETE FROM users WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $response = ['status' => 'success', 'message' => 'Pengguna berhasil dihapus'];
    } else {
        $response = ['status' => 'error', 'message' => 'Gagal menghapus pengguna: ' . $conn->error];
    }
    
    $stmt->close();
    $conn->close();
    
    return $response;
}

// FUNGSI BARU: Dapatkan semua pengaturan sistem
function getAllSettings() {
    $conn = connectDB();
    $query = "SELECT name, value FROM settings";
    $result = $conn->query($query);
    $settings = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $settings[$row['name']] = $row['value'];
        }
    }
    $conn->close();
    return $settings;
}

// FUNGSI BARU: Simpan pengaturan sistem
function saveSetting($name, $value) {
    $conn = connectDB();
    
    // Cek apakah setting sudah ada
    $query_check = "SELECT id FROM settings WHERE name = ?";
    $stmt_check = $conn->prepare($query_check);
    $stmt_check->bind_param("s", $name);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        // Update existing
        $query = "UPDATE settings SET value = ? WHERE name = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ss", $value, $name);
    } else {
        // Insert new
        $query = "INSERT INTO settings (name, value) VALUES (?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ss", $name, $value);
    }
    
    $success = $stmt->execute();
    $stmt->close();
    $conn->close();
    
    return $success;
}

// FUNGSI BARU: Simpan pengaturan sekolah
function saveSchoolSettings($data) {
    $settings = [
        'school_name' => $data['nama_sekolah'],
        'school_address' => $data['alamat_sekolah'],
        'school_phone' => $data['telepon_sekolah'],
        'school_email' => $data['email_sekolah'],
        'school_website' => $data['website_sekolah'],
        'tahun_ajaran' => $data['tahun_ajaran'],
        'semester' => $data['semester'],
        'point_maksimal' => $data['point_maksimal'],
        'reset_point' => $data['reset_point'],
        'notifikasi_email' => isset($data['notifikasi_email']) ? '1' : '0',
        'notifikasi_whatsapp' => isset($data['notifikasi_whatsapp']) ? '1' : '0'
    ];
    
    foreach ($settings as $name => $value) {
        saveSetting($name, $value);
    }
    
    return ['status' => 'success', 'message' => 'Pengaturan sekolah berhasil disimpan'];
}

// FUNGSI BARU: Dapatkan informasi sistem
function getSystemInfo() {
    $conn = connectDB();
    
    $info = [
        'app_version' => 'v2.1.0',
        'install_date' => '15 Agustus 2023',
        'database' => 'MySQL 8.0',
        'php_version' => phpversion(),
        'total_users' => 0,
        'total_students' => 0,
        'total_violations' => 0
    ];
    
    // Hitung total pengguna
    $query_users = "SELECT COUNT(*) as total FROM users";
    $result = $conn->query($query_users);
    if ($result) {
        $row = $result->fetch_assoc();
        $info['total_users'] = $row['total'];
    }
    
    // Hitung total siswa
    $query_students = "SELECT COUNT(*) as total FROM siswa WHERE status = 'aktif'";
    $result = $conn->query($query_students);
    if ($result) {
        $row = $result->fetch_assoc();
        $info['total_students'] = $row['total'];
    }
    
    // Hitung total pelanggaran
    $query_violations = "SELECT COUNT(*) as total FROM pelanggaran";
    $result = $conn->query($query_violations);
    if ($result) {
        $row = $result->fetch_assoc();
        $info['total_violations'] = $row['total'];
    }
    
    $conn->close();
    return $info;
}

// FUNGSI BARU: Handle request pengaturan
function handleSettingsRequests() {
    // Handle POST requests
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'tambah_user':
                $result = addUser($_POST);
                if ($result['status'] === 'success') {
                    $_SESSION['success'] = $result['message'];
                } else {
                    $_SESSION['error'] = $result['message'];
                }
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
                
            case 'edit_user':
                $result = editUser($_POST);
                if ($result['status'] === 'success') {
                    $_SESSION['success'] = $result['message'];
                } else {
                    $_SESSION['error'] = $result['message'];
                }
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
                
            case 'toggle_user_status':
                $result = toggleUserStatus($_POST['id'], $_POST['status']);
                if ($result['status'] === 'success') {
                    $_SESSION['success'] = $result['message'];
                } else {
                    $_SESSION['error'] = $result['message'];
                }
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
                
            case 'hapus_user':
                $result = deleteUser($_POST['id']);
                if ($result['status'] === 'success') {
                    $_SESSION['success'] = $result['message'];
                } else {
                    $_SESSION['error'] = $result['message'];
                }
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
                
            case 'save_school_settings':
                $result = saveSchoolSettings($_POST);
                if ($result['status'] === 'success') {
                    $_SESSION['success'] = $result['message'];
                } else {
                    $_SESSION['error'] = $result['message'];
                }
                header("Location: " . $_SERVER['PHP_SELF'] . "?tab=system");
                exit();
        }
    }
    
    // Handle AJAX requests
    if (isset($_GET['action'])) {
        switch ($_GET['action']) {
            case 'get_user_data':
                if (isset($_GET['id'])) {
                    $id = intval($_GET['id']);
                    $user = getUserById($id);
                    header('Content-Type: application/json');
                    echo json_encode($user);
                    exit();
                }
                break;
        }
    }
}

// Panggil handle settings requests
handleSettingsRequests();

// FUNGSI BARU: Statistik overview yang sebelumnya ada di laporan.php
function getOverviewStats($isSiswa = false, $periode = 'bulan-ini', $kelas = '', $jurusan = '', $dari_tanggal = '', $sampai_tanggal = '') {
    $conn = connectDB();

    $query = "
        SELECT 
            COUNT(p.id) as total_pelanggaran,
            COUNT(DISTINCT p.siswa_id) as siswa_melanggar,
            COUNT(DISTINCT p.jenis_id) as jenis_pelanggaran,
            SUM(CASE WHEN COALESCE(point_total.total_point, 0) >= 75 THEN 1 ELSE 0 END) as siswa_berisiko_tinggi
        FROM pelanggaran p
        JOIN siswa s ON p.siswa_id = s.id
        JOIN kelas k ON s.kelas_id = k.id
        LEFT JOIN (
            SELECT siswa_id, SUM(j.point) as total_point
            FROM pelanggaran p
            JOIN jenis_pelanggaran j ON p.jenis_id = j.id
            GROUP BY siswa_id
        ) point_total ON p.siswa_id = point_total.siswa_id
        WHERE s.status = 'aktif'
    ";

    $params = [];
    $param_types = "";

    if ($isSiswa) {
        // gunakan session siswa_id jika ada
        $siswa_id = $_SESSION['siswa_id'] ?? null;
        if ($siswa_id) {
            $query .= " AND p.siswa_id = ?";
            $params[] = $siswa_id;
            $param_types .= "i";
        }
    }

    // Filter periode
    if ($periode !== 'custom') {
        switch ($periode) {
            case 'hari-ini':
                $query .= " AND DATE(p.tgl) = CURDATE()";
                break;
            case 'minggu-ini':
                $query .= " AND YEARWEEK(p.tgl, 1) = YEARWEEK(CURDATE(), 1)";
                break;
            case 'bulan-ini':
                $query .= " AND MONTH(p.tgl) = MONTH(CURDATE()) AND YEAR(p.tgl) = YEAR(CURDATE())";
                break;
            case 'semester-ini':
                $current_month = date('n');
                $semester = ($current_month >= 1 && $current_month <= 6) ? 1 : 2;
                $query .= " AND ((MONTH(p.tgl) BETWEEN 1 AND 6 AND ? = 1) OR (MONTH(p.tgl) BETWEEN 7 AND 12 AND ? = 2))";
                $params[] = $semester;
                $params[] = $semester;
                $param_types .= "ii";
                break;
            case 'tahun-ini':
                $query .= " AND YEAR(p.tgl) = YEAR(CURDATE())";
                break;
        }
    } else {
        if (!empty($dari_tanggal) && !empty($sampai_tanggal)) {
            $query .= " AND DATE(p.tgl) BETWEEN ? AND ?";
            $params[] = $dari_tanggal;
            $params[] = $sampai_tanggal;
            $param_types .= "ss";
        }
    }

    // Filter kelas/jurusan (untuk admin/guru)
    if (!empty($kelas) && !$isSiswa) {
        $query .= " AND k.tingkat = ?";
        $params[] = $kelas;
        $param_types .= "s";
    }
    if (!empty($jurusan) && !$isSiswa) {
        $query .= " AND k.jurusan = ?";
        $params[] = $jurusan;
        $param_types .= "s";
    }

    $stmt = $conn->prepare($query);
    if ($stmt === false) {
        $conn->close();
        return [
            'total_pelanggaran' => 0,
            'siswa_melanggar' => 0,
            'jenis_pelanggaran' => 0,
            'siswa_berisiko_tinggi' => 0
        ];
    }

    if (!empty($params)) {
        $stmt->bind_param($param_types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc() ?: null;
    $stmt->close();
    $conn->close();

    return $stats ?: [
        'total_pelanggaran' => 0,
        'siswa_melanggar' => 0,
        'jenis_pelanggaran' => 0,
        'siswa_berisiko_tinggi' => 0
    ];
}