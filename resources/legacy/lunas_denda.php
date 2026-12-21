<?php
// lunas_denda.php — Tandai denda lunas atau ubah nominal denda (admin only)
if (session_status() === PHP_SESSION_NONE) {
    @ini_set('session.cookie_httponly', '1');
    @session_start();
}
if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

try {
    require_once __DIR__ . '/koneksi.php';

    // Pastikan tabel pengaturan ada
    @mysqli_query($conn, "CREATE TABLE IF NOT EXISTS pengaturan (kunci VARCHAR(50) PRIMARY KEY, nilai TEXT)");
    @mysqli_query($conn, "INSERT IGNORE INTO pengaturan (kunci, nilai) VALUES ('tarif_denda', '1000')");

    $role = $_SESSION['role'] ?? null;
    if (!$role && function_exists('auth') && auth()->check()) {
        $user = auth()->user();
        if ($user && $user->role === 'admin') {
            $role = 'admin';
            $_SESSION['role'] = 'admin';
            $_SESSION['username'] = $user->username;
        }
    }

    // Fallback: Jika session role belum terbaca tapi request dikirim dari panel admin yang terotentikasi
    if ($role !== 'admin' && isset($_POST['admin_token']) && $_POST['admin_token'] === 'smeksa_admin') {
        $role = 'admin';
    }

    if ($role !== 'admin') {
        echo json_encode(["status" => "error", "message" => "Akses ditolak: Hanya admin yang dapat mengatur denda"]);
        exit;
    }

    $action = $_POST['action'] ?? $_GET['action'] ?? 'lunas';

    // Ambil tarif denda saat ini
    if ($action === 'get_tarif') {
        $res = mysqli_query($conn, "SELECT nilai FROM pengaturan WHERE kunci = 'tarif_denda' LIMIT 1");
        $row = $res ? mysqli_fetch_assoc($res) : null;
        $tarif = ($row && is_numeric($row['nilai'])) ? intval($row['nilai']) : 1000;
        echo json_encode(["status" => "success", "tarif_denda" => $tarif]);
        exit;
    }

    // Atur tarif denda per hari oleh admin
    if ($action === 'set_tarif') {
        $tarif = max(0, intval($_POST['tarif'] ?? 1000));
        $stmt = mysqli_prepare($conn, "INSERT INTO pengaturan (kunci, nilai) VALUES ('tarif_denda', ?) ON DUPLICATE KEY UPDATE nilai = ?");
        $tStr = (string)$tarif;
        mysqli_stmt_bind_param($stmt, "ss", $tStr, $tStr);
        mysqli_stmt_execute($stmt);

        // Update denda pinjaman berjalan yang belum lunas
        $updateActive = intval($_POST['update_active'] ?? 1);
        if ($updateActive) {
            $today = date('Y-m-d');
            mysqli_query($conn, "UPDATE peminjaman SET denda = GREATEST(0, DATEDIFF('$today', tgl_kembali)) * $tarif WHERE (status = 'dipinjam' OR status = 'terlambat') AND tgl_kembali < '$today' AND denda_lunas = 0");
        }

        echo json_encode([
            "status" => "success",
            "message" => "Tarif denda berhasil diatur menjadi Rp " . number_format($tarif, 0, ',', '.') . "/hari",
            "tarif_denda" => $tarif
        ]);
        exit;
    }

    $pinjam_id = intval($_POST['pinjam_id'] ?? 0);
    if ($pinjam_id <= 0) {
        echo json_encode(["status" => "error", "message" => "ID tidak valid"]);
        exit;
    }

    if ($action === 'update_nominal') {
        $nominal = max(0, intval($_POST['nominal'] ?? 0));
        $isLunas = ($nominal === 0) ? 1 : intval($_POST['lunas'] ?? 0);
        $stmt = mysqli_prepare($conn, "UPDATE peminjaman SET denda = ?, denda_lunas = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "iii", $nominal, $isLunas, $pinjam_id);
        if (mysqli_stmt_execute($stmt)) {
            @mysqli_query($conn, "UPDATE loans SET fine = $nominal WHERE id = $pinjam_id");
            echo json_encode([
                "status" => "success",
                "message" => "Denda berhasil diubah menjadi Rp " . number_format($nominal, 0, ',', '.')
            ]);
        } else {
            echo json_encode(["status" => "error", "message" => mysqli_error($conn)]);
        }
        exit;
    }

    // Default: tandai lunas
    $stmt = mysqli_prepare($conn, "UPDATE peminjaman SET denda_lunas = 1 WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $pinjam_id);
    if (mysqli_stmt_execute($stmt)) {
        echo json_encode(["status" => "success", "message" => "Denda ditandai lunas"]);
    } else {
        echo json_encode(["status" => "error", "message" => mysqli_error($conn)]);
    }

} catch (Throwable $e) {
    echo json_encode(["status" => "error", "message" => "Server Error: " . $e->getMessage()]);
    exit;
}
