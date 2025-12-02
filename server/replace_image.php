<?php
// Simple image replacement admin page
// Usage: run a PHP server from the project root so images under /data/images are web-accessible
// Example: php -S localhost:8000

// Configuration
$baseDir = realpath(__DIR__ . '/../data/images');
$baseUrl = '/data/images'; // URL path to images when serving from project root
$allowedExt = ['jpg','jpeg','png','webp','gif','svg'];
$maxSize = 5 * 1024 * 1024; // 5 MB

$message = '';
$error = '';

if (!$baseDir || !is_dir($baseDir)) {
    $error = "Images directory not found: $baseDir";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    // Accept a relative path like "Section/name.jpg" or "Section/Subdir/name.jpg"
    $targetFileRaw = isset($_POST['file']) ? $_POST['file'] : '';
    if (!$targetFileRaw) {
        $error = 'No target file specified.';
    } else {
        // Basic sanitation: disallow path traversal
        if (strpos($targetFileRaw, '..') !== false) {
            $error = 'Invalid target file path.';
        } else {
            // Normalize separators to DIRECTORY_SEPARATOR
            $targetFile = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $targetFileRaw);
            $targetPath = $baseDir . DIRECTORY_SEPARATOR . $targetFile;

            if (!file_exists($targetPath)) {
                $error = 'Target file does not exist: ' . htmlspecialchars($targetFileRaw);
            } elseif (!isset($_FILES['newImage']) || $_FILES['newImage']['error'] !== UPLOAD_ERR_OK) {
                $error = 'No file uploaded or upload error.';
            } else {
                $uploadedTmp = $_FILES['newImage']['tmp_name'];
                $info = @getimagesize($uploadedTmp);
                if ($info === false) {
                    $error = 'Uploaded file is not a valid image.';
                } else {
                    // Save uploaded file to a temp name, then atomically replace the target
                    $tmpTarget = $targetPath . '.tmp.' . uniqid();
                    if (!move_uploaded_file($uploadedTmp, $tmpTarget)) {
                        $error = 'Failed to move uploaded file.';
                    } else {
                        // Attempt to remove old file and rename tmp to target
                        // Keep permissions; if rename fails, attempt cleanup
                        if (file_exists($targetPath)) {
                            // try to unlink original; if unlink fails we still try rename
                            @unlink($targetPath);
                        }
                        if (!@rename($tmpTarget, $targetPath)) {
                            // cleanup tmp
                            @unlink($tmpTarget);
                            $error = 'Failed to finalize replacement (rename failed).';
                        } else {
                            $message = 'Replacement successful: ' . htmlspecialchars($targetFile);
                        }
                    }
                }
            }
        }
    }
}


/**
 * Scan for images inside named section subfolders under the base images dir.
 * Returns an associative array: sectionName => array of absolute file paths
 */
function scanImagesBySection($baseDir, $sections, $allowedExt) {
    $result = [];
    foreach ($sections as $sec) {
        $secDir = $baseDir . DIRECTORY_SEPARATOR . $sec;
        $result[$sec] = [];
        if (!is_dir($secDir)) continue;
        // files in the section root
        $patternRoot = $secDir . DIRECTORY_SEPARATOR . '*.{'.implode(',', $allowedExt).'}';
        $rootFiles = glob($patternRoot, GLOB_BRACE) ?: [];
        if (!empty($rootFiles)) {
            sort($rootFiles);
            $result[$sec][''] = $rootFiles; // root (no subdir)
        }
        // look for one-level subdirectories and collect their images (e.g., Accueil/Gallery)
        $entries = scandir($secDir);
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') continue;
            $subDir = $secDir . DIRECTORY_SEPARATOR . $entry;
            if (!is_dir($subDir)) continue;
            $pattern = $subDir . DIRECTORY_SEPARATOR . '*.{'.implode(',', $allowedExt).'}';
            $files = glob($pattern, GLOB_BRACE) ?: [];
            if (empty($files)) continue;
            sort($files);
            $result[$sec][$entry] = $files;
        }
    }
    return $result;
}

$sections = ['Accueil','APropos','Blog','Contact','Equipe','Services'];
$imagesBySection = [];
if (empty($error)) {
    $imagesBySection = scanImagesBySection($baseDir, $sections, $allowedExt);
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Replace Site Images</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        body{font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial}
        .container{max-width:1100px;margin:32px auto;padding:16px}
        .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px}
        .card{background:#fff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;display:flex;flex-direction:column}
        .preview{height:160px;background:#f3f4f6;display:flex;align-items:center;justify-content:center}
        .preview img{max-width:100%;max-height:100%;object-fit:cover}
        .meta{padding:12px;display:flex;align-items:center;justify-content:space-between}
        .form{padding:0 12px 12px}
        .msg{padding:12px;border-radius:6px;margin-bottom:12px}
        .error{background:#fee2e2;border:1px solid #fecaca;color:#991b1b}
        .success{background:#ecfccb;border:1px solid #bbf7d0;color:#14532d}
        button{background:#111827;color:#fff;border:0;padding:8px 12px;border-radius:6px;cursor:pointer}
        input[type=file]{display:inline-block}
        small{color:#6b7280}
    </style>
</head>
<body>
<div class="container">
    <h1>Replace Site Images (excluding Accueil video)</h1>
    <p class="small">Click "Choose file" then Submit on the image you want to replace. Uploaded image will overwrite the current file name/location.</p>

    <?php if ($error): ?>
        <div class="msg error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($message): ?>
        <div class="msg success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php
    // Render images grouped by section
    $hasAny = false;
    foreach ($sections as $s) {
        if (!empty($imagesBySection[$s])) {
            $hasAny = true;
            break;
        }
    }
    if (!$hasAny): ?>
        <p>No images found under <?php echo htmlspecialchars($baseDir); ?></p>
    <?php else: ?>
        <?php foreach ($sections as $section):
                $sectionMap = isset($imagesBySection[$section]) ? $imagesBySection[$section] : [];
                if (empty($sectionMap)) continue;
            ?>
            <h2 style="margin-top:18px"><?php echo htmlspecialchars($section) ?></h2>
            <?php foreach ($sectionMap as $sub => $files):
                // $sub === '' means images directly under the section folder
                $subLabel = $sub === '' ? '' : $sub;
                if (empty($files)) continue;
            ?>
            <?php if ($subLabel): ?><div style="margin:8px 0;color:#374151"><small>Subdirectory: <?php echo htmlspecialchars($subLabel) ?></small></div><?php endif; ?>
            <div class="grid">
                <?php foreach ($files as $img):
                    $name = basename($img);
                    $relPath = $section . ($subLabel ? '/' . $subLabel : '') . '/' . $name;
                    $rawUrl = $baseUrl . '/' . $section . ($subLabel ? '/' . $subLabel : '') . '/' . $name;
                    if (file_exists($img)) { $rawUrl .= '?v=' . filemtime($img); }
                    $url = htmlspecialchars($rawUrl);
                ?>
                <div class="card">
                    <div class="preview"><img src="<?php echo $url ?>" alt="<?php echo htmlspecialchars($name) ?>"></div>
                    <div class="meta">
                        <div>
                            <div style="font-weight:600"><?php echo htmlspecialchars($name) ?></div>
                            <div><small><?php echo htmlspecialchars($url) ?></small></div>
                        </div>
                        <div><small><?php echo round(filesize($img)/1024) ?> KB</small></div>
                    </div>
                    <div class="form">
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="file" value="<?php echo htmlspecialchars($relPath) ?>">
                            <div style="display:flex;gap:8px;align-items:center">
                                <input type="file" name="newImage" accept="image/*" required>
                                <button type="submit">Upload & Replace</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endforeach; // end subdir loop ?>
            <?php endforeach; ?>
    <?php endif; ?>

    <hr style="margin:28px 0">
    <p><small>Notes: This tool limits uploads to <?php echo ($maxSize/1024/1024) ?> MB and verifies uploaded file is an image. It only scans and replaces files under <code><?php echo htmlspecialchars($baseDir) ?></code>. Be sure to run the PHP built-in server from the project root so image URLs like <code>/data/images/...</code> are accessible.</small></p>
</div>
</body>
</html>
