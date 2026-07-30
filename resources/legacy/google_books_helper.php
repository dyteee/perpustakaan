<?php

/**
 * Fetch book cover from Google Books API and save it to the specified folder.
 * Returns the generated filename on success, or an empty string on failure.
 *
 * @param string $judul
 * @param string $isbn
 * @param string $folder
 * @return string
 */
function fetchGoogleBooksCover($judul, $isbn, $folder)
{
    $query = "";
    if (!empty($isbn)) {
        $query = "isbn:" . urlencode($isbn);
    } else {
        $query = "intitle:" . urlencode($judul);
    }
    
    $url = "https://www.googleapis.com/books/v1/volumes?q={$query}&maxResults=1";
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    curl_close($ch);
    
    if ($response) {
        $data = json_decode($response, true);
        if (!empty($data['items'][0]['volumeInfo']['imageLinks']['thumbnail'])) {
            $thumbnailUrl = $data['items'][0]['volumeInfo']['imageLinks']['thumbnail'];
            // Upgrade quality and ensure https
            $thumbnailUrl = str_replace(['zoom=1', 'http://'], ['zoom=0', 'https://'], $thumbnailUrl);
            
            $imageContent = @file_get_contents($thumbnailUrl);
            if ($imageContent) {
                // Determine extension based on content if possible, fallback to jpg
                $ext = 'jpg';
                $newCoverName = uniqid('cover_', true) . "." . $ext;
                
                // Ensure folder ends with /
                $folderPath = rtrim($folder, '/') . '/';
                if (!is_dir($folderPath)) {
                    mkdir($folderPath, 0755, true);
                }
                
                if (file_put_contents($folderPath . $newCoverName, $imageContent)) {
                    return $newCoverName;
                }
            }
        }
    }
    
    return "";
}
