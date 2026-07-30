<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$book = App\Models\Book::find(1);
if ($book) {
    echo "URL: " . $book->pdf_file_url . "\n";
    echo "Path: " . $book->pdf_file . "\n";
    echo "Exists in storage: " . (file_exists(storage_path('app/public/' . $book->pdf_file)) ? 'Yes' : 'No') . "\n";
} else {
    echo "Book 1 not found\n";
}
