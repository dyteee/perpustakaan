<?php
// member_code_helper.php — Helper format & generator kode anggota YYYY-NNNNNN (misal 2026-000001, 2027-000001)

if (!function_exists('ensureKodeAnggotaColumn')) {
    function ensureKodeAnggotaColumn(mysqli $conn): bool
    {
        static $checked = false;
        if ($checked) {
            return true;
        }
        $col = @mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'kode_anggota'");
        if ($col && mysqli_num_rows($col) === 0) {
            @mysqli_query($conn, "ALTER TABLE users ADD COLUMN kode_anggota VARCHAR(25) NULL AFTER id");
            @mysqli_query($conn, "ALTER TABLE users ADD UNIQUE KEY users_kode_anggota_unique (kode_anggota)");
        }
        $checked = true;
        return true;
    }
}

if (!function_exists('getNextKodeAnggotaSeq')) {
    function getNextKodeAnggotaSeq(mysqli $conn, ?string $year = null): int
    {
        ensureKodeAnggotaColumn($conn);
        $year = $year ?: date('Y');
        $yearEsc = mysqli_real_escape_string($conn, $year);
        $resMax = @mysqli_query(
            $conn,
            "SELECT MAX(CAST(SUBSTRING_INDEX(kode_anggota, '-', -1) AS UNSIGNED)) AS max_seq
             FROM users
             WHERE kode_anggota LIKE '{$yearEsc}-%'"
        );
        $rowMax = $resMax ? mysqli_fetch_assoc($resMax) : null;
        return intval($rowMax['max_seq'] ?? 0) + 1;
    }
}

if (!function_exists('generateNextKodeAnggota')) {
    function generateNextKodeAnggota(mysqli $conn, ?string $year = null): string
    {
        $year = $year ?: date('Y');
        $seq = getNextKodeAnggotaSeq($conn, $year);
        return $year . '-' . str_pad((string)$seq, 6, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('formatMemberCodeFromRow')) {
    function formatMemberCodeFromRow(array $row): string
    {
        $existing = trim((string)($row['kode_anggota'] ?? ''));
        if ($existing !== '') {
            return $existing;
        }
        $id = intval($row['id'] ?? 0);
        return date('Y') . '-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('extractUserIdFromMemberCode')) {
    function extractUserIdFromMemberCode(string $code): int
    {
        $code = trim($code);
        if (preg_match('/^(?:MBR|USR)-?(\d+)$/i', $code, $m)) {
            return intval($m[1]);
        }
        return ctype_digit($code) ? intval($code) : 0;
    }
}
