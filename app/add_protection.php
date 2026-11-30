<?php
// Script untuk menambah proteksi MAIN_ACCESS ke semua file views
// Jalankan satu kali saja

$viewsDir = __DIR__ . '/views';
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsDir));

foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $filePath = $file->getRealPath();
        $content = file_get_contents($filePath);
        
        // Skip jika sudah ada proteksi MAIN_ACCESS
        if (strpos($content, 'MAIN_ACCESS') !== false) {
            continue;
        }
        
        // Skip jika file kosong atau tidak dimulai dengan <?php
        if (!preg_match('/^\s*<\?php/', $content)) {
            continue;
        }
        
        // Hitung level direktori untuk path yang benar
        $relativePath = str_replace($viewsDir, '', $filePath);
        $level = substr_count($relativePath, DIRECTORY_SEPARATOR) - 1;
        $redirectPath = str_repeat('../', $level) . 'index.php';
        
        // Tambahkan proteksi setelah tag <?php
        $protectionCode = "\n// Redirect ke index.php jika diakses langsung\nif (!defined('MAIN_ACCESS')) {\n    header(\"Location: $redirectPath\");\n    exit();\n}\n";
        
        $newContent = preg_replace('/(<\?php)(\s*)/', '$1$2' . $protectionCode, $content, 1);
        
        if ($newContent !== $content) {
            file_put_contents($filePath, $newContent);
            echo "Updated: " . $relativePath . "\n";
        }
    }
}

echo "Protection script completed!\n";
?>
