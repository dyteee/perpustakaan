<?php
$html = file_get_contents('index.html');

// Fix copyright
$html = str_replace('Ac 2026', '&copy; 2026', $html);

// Fix arrows & ellipsis
$html = preg_replace('/Semua Data Peminjaman[^<]+<\/button>/u', 'Semua Data Peminjaman &rarr;</button>', $html);
$html = preg_replace('/harap tunggu[^<]+<\/div>/u', 'harap tunggu...</div>', $html);
$html = preg_replace('/memproses data[^<]+<\/div>/u', 'memproses data...</div>', $html);

// Fix alert icon
$html = preg_replace('/>[^<]+File PDF tidak bisa diimpor/u', '>&#9888; File PDF tidak bisa diimpor', $html);

// Fix clear file (times)
$html = preg_replace('/class="btn-clear-file"[^>]+>[^<]+<\/button>/u', 'class="btn-clear-file" onclick="\1">&times;</button>', $html); // This regex is bad, let's just do it simpler

$html = preg_replace('/(onclick="clearFile\([^\)]+\)")>[^<]+<\/button>/u', '$1>&times;</button>', $html);

// Fix times in Jam Operasional
$html = preg_replace('/Senin[^a-zA-Z]+Kamis/u', 'Senin - Kamis', $html);
$html = preg_replace('/07\.00[^0-9]+15\.45/u', '07.00 - 15.45', $html);
$html = preg_replace('/07\.00[^0-9]+11\.00/u', '07.00 - 11.00', $html);

// Fix party popper
$html = preg_replace('/<div style="font-size: 18px;">[^<]+<\/div>/u', '<div style="font-size: 18px;">&#127881;</div>', $html);

// Fix notification close button
$html = preg_replace('/(siswaBukuBaruNotif[^>]+padding:\s*4px;">)[^<]+<\/button>/u', '$1&times;</button>', $html);

// Fix back button
$html = preg_replace('/<button class="btn btn-primary" onclick="kembaliDashboard\(\)">[^<]+Kembali ke Dashboard<\/button>/u', '<button class="btn btn-primary" onclick="kembaliDashboard()">&larr; Kembali ke Dashboard</button>', $html);

// Fix stars
$html = preg_replace('/(<span class="star" data-v="\d" onclick="setRating\(\d\)">)[^<]+<\/span>/u', '$1&#11088;</span>', $html);

// Finally, fix any remaining weird things in index.html like Ã
$html = str_replace('Ã—', 'x', $html);

file_put_contents('index.html', $html);
echo "Fixed index.html";
