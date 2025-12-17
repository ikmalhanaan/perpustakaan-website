<?php
function getBookCover($cover) {
    if (!empty($cover)) {
        // Jika path sudah lengkap
        if (strpos($cover, 'http') === 0 || file_exists($cover)) {
            return $cover;
        }
        // Jika hanya nama file
        return 'uploads/' . $cover;
    }
    return 'https://via.placeholder.com/100x150?text=No+Cover';
}
?>