<?php
foreach ([
    __DIR__ . '/vendor/autoload.php',
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../../vendor/autoload.php',
    dirname(__DIR__, 2) . '/vendor/autoload.php',
    'c:/xampp/htdocs/perpustakaan/vendor/autoload.php'
] as $path) {
    if (file_exists($path)) {
        require_once $path;
        break;
    }
}
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Buku
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->fromArray([
    ['Judul', 'Penulis', 'Kategori', 'Stok'],
    ['Buku Contoh 1', 'Penulis A', 'Pelajaran', 10],
    ['Buku Contoh 2', 'Penulis B', 'Fiksi', 5]
], NULL, 'A1');
$writer = new Xlsx($spreadsheet);
$writer->save('template_import_buku.xlsx');

// Anggota
$spreadsheet2 = new Spreadsheet();
$sheet2 = $spreadsheet2->getActiveSheet();
$sheet2->fromArray([
    ['Username', 'Password', 'Role', 'Jurusan', 'Kelas'],
    ['siswa01', '123456', 'siswa', 'RPL', 'X RPL 1'],
    ['guru01', 'rahasia', 'guru', 'Guru', '']
], NULL, 'A1');
$writer2 = new Xlsx($spreadsheet2);
$writer2->save('template_import_anggota.xlsx');

echo "Templates created.";
