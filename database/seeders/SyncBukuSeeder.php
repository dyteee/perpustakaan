<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;

class SyncBukuSeeder extends Seeder
{
    public function run(): void
    {
        $pelajaran = Category::firstOrCreate(['name' => 'Pelajaran']);
        Category::firstOrCreate(['name' => 'Teknologi & Kejuruan']);
        Category::firstOrCreate(['name' => 'Umum & Referensi']);

        $bukuList = DB::table('buku')->get();
        $imported = 0;

        foreach ($bukuList as $b) {
            $existing = Book::find($b->id);
            if (!$existing) {
                $isbn = !empty($b->isbn) ? trim($b->isbn) : null;
                if (!$isbn || Book::where('isbn', $isbn)->exists()) {
                    $isbn = '978-602-' . str_pad($b->id, 6, '0', STR_PAD_LEFT);
                }

                $book = new Book();
                $book->id = $b->id;
                $book->category_id = $pelajaran->id;
                $book->title = $b->judul;
                $book->author = !empty($b->penulis) ? $b->penulis : 'SMKN 1 Ketapang';
                $book->description = 'Koleksi resmi Perpustakaan SMKN 1 Ketapang. Buku ' . $b->judul;
                $book->year_published = !empty($b->tahun_terbit) && is_numeric($b->tahun_terbit) ? intval($b->tahun_terbit) : 2023;
                $book->isbn = $isbn;
                $book->call_number = !empty($b->call_number) ? $b->call_number : '400.C' . $b->id;
                $book->cover_image = $b->cover;
                $book->stock = $b->stok > 0 ? intval($b->stok) : 10;
                $book->created_at = $b->created_at ?? now();
                $book->updated_at = now();
                $book->save();

                $imported++;
            }
        }

        // Juga sync peminjaman yang ada di tabel legacy 'peminjaman' ke tabel 'loans' jika loans kosong
        if (Loan::count() === 0 && DB::table('peminjaman')->count() > 0) {
            foreach (DB::table('peminjaman')->get() as $p) {
                if (Book::find($p->buku_id) && DB::table('users')->where('id', $p->user_id)->exists()) {
                    Loan::create([
                        'id' => $p->id,
                        'user_id' => $p->user_id,
                        'book_id' => $p->buku_id,
                        'loan_date' => $p->tgl_pinjam ? substr($p->tgl_pinjam, 0, 10) : date('Y-m-d'),
                        'due_date' => $p->tgl_kembali ?: date('Y-m-d', strtotime('+7 days')),
                        'return_date' => $p->tgl_kembali_aktual ? substr($p->tgl_kembali_aktual, 0, 10) : null,
                        'status' => $p->status === 'dikembalikan' ? 'returned' : 'borrowed',
                        'fine' => $p->denda ?? 0,
                    ]);
                }
            }
        }

        echo "Sync selesai: {$imported} buku ditambahkan ke tabel books.\n";
    }
}
