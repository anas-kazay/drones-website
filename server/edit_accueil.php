<?php
// Accueil page editor: translations + images
// Usage: run PHP server from project root

$basePath = realpath(__DIR__ . '/../data/i18n');
$frPath = $basePath . '/fr.js';
$arPath = $basePath . '/ar.js';
$baseDir = realpath(__DIR__ . '/../data/images');
$baseUrl = '/data/images';
$allowedExt = ['jpg','jpeg','png','webp','gif','svg'];
$maxSize = 5 * 1024 * 1024;

$message = '';
$error = '';
// Show success messages after POST-Redirect-GET
if (isset($_GET['saved'])) {
    $message = 'تم حفظ التغييرات بنجاح.';
}
if (isset($_GET['image_replaced'])) {
    $message = 'تم استبدال الصورة بنجاح.';
}
// debug mode: append diagnostic info to messages when ?debug=1 is present
$debugMode = isset($_GET['debug']) && ($_GET['debug'] === '1' || $_GET['debug'] === 'true');

function add_debug(&$msgVar, $text) {
    global $debugMode;
    if ($debugMode) {
        $msgVar .= ($msgVar ? "\n" : "") . $text;
    }
}

// Basic checks for resolved paths and writability to help hosted diagnostics
if ($basePath === false) {
    $error = 'Unable to resolve i18n base path: ' . __DIR__ . '/../data/i18n';
}
if ($baseDir === false) {
    $error = ($error ? $error . ' | ' : '') . 'Unable to resolve images base path: ' . __DIR__ . '/../data/images';
}
if ($debugMode && $basePath !== false && $baseDir !== false) {
    add_debug($message, "Resolved basePath={$basePath}");
    add_debug($message, "Resolved baseDir={$baseDir}");
    add_debug($message, "data/images writable=" . (is_writable($baseDir) ? 'yes' : 'no'));
}

function extractJsObject($filePath, $varName) {
    $txt = @file_get_contents($filePath);
    if ($txt === false) return null;
    $pos = strpos($txt, 'const ' . $varName);
    if ($pos === false) return null;
    $bracePos = strpos($txt, '{', $pos);
    if ($bracePos === false) return null;
    $len = strlen($txt);
    $depth = 0;
    $end = null;
    for ($i = $bracePos; $i < $len; $i++) {
        $ch = $txt[$i];
        if ($ch === '{') $depth++;
        elseif ($ch === '}') {
            $depth--;
            if ($depth === 0) {
                $end = $i;
                break;
            }
        }
    }
    if ($end === null) return null;
    $objTxt = substr($txt, $bracePos, $end - $bracePos + 1);
    $step1 = preg_replace('/([\{,\s])([A-Za-z0-9_]+)\s*:/', '$1"$2":', $objTxt);
    $step2 = preg_replace('/,\s*(?=[}\]])/', '', $step1);
    $data = json_decode($step2, true);
    if ($data !== null) return $data;
    $step3 = preg_replace("/\\'([^\\']*)\\'/", '"$1"', $step2);
    return json_decode($step3, true);
}

function setByPath(&$arr, $pathParts, $value) {
    $key = array_shift($pathParts);
    if ($key === null) return;
    if (count($pathParts) === 0) {
        $arr[$key] = $value;
        return;
    }
    if (!isset($arr[$key]) || !is_array($arr[$key])) $arr[$key] = [];
    setByPath($arr[$key], $pathParts, $value);
}

function scanImages($dir, $allowedExt) {
    if (!is_dir($dir)) return [];
    $result = [];
    $pattern = $dir . DIRECTORY_SEPARATOR . '*.{'.implode(',', $allowedExt).'}';
    $files = glob($pattern, GLOB_BRACE) ?: [];
    sort($files);
    foreach ($files as $f) {
        if (basename($f) !== 'video-placeholder.jpg') {
            $result[] = $f;
        }
    }
    $entries = scandir($dir);
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        $subDir = $dir . DIRECTORY_SEPARATOR . $entry;
        if (!is_dir($subDir)) continue;
        $pattern = $subDir . DIRECTORY_SEPARATOR . '*.{'.implode(',', $allowedExt).'}';
        $files = glob($pattern, GLOB_BRACE) ?: [];
        if (!empty($files)) {
            sort($files);
            $result[$entry] = $files;
        }
    }
    return $result;
}

function collectTextKeys($arr, $prefix = '') {
    $res = [];
    foreach ($arr as $k => $v) {
        $path = $prefix === '' ? $k : $prefix . '.' . $k;
        if (is_array($v)) {
            // detect simple numeric list of strings => treat as a leaf
            $keys = array_keys($v);
            $isList = ($keys === range(0, count($v) - 1));
            $allStrings = true;
            foreach ($v as $item) {
                if (!is_string($item)) { $allStrings = false; break; }
            }
            if ($isList && $allStrings) {
                // keep the list as a single editable entry
                $res[] = $path;
            } else {
                // recurse into associative arrays or mixed arrays
                $res = array_merge($res, collectTextKeys($v, $path));
            }
        } else {
            $res[] = $path;
        }
    }
    // prefix with pages.accueil in the caller
    return $res;
}

$frData = extractJsObject($frPath, 'fr');
$arData = extractJsObject($arPath, 'ar');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle translation update
    if (isset($_POST['translations'])) {
        $posted = $_POST['translations'];
        foreach ($posted as $path => $langs) {
            $parts = explode('.', $path);
            if (isset($langs['fr'])) setByPath($frData, $parts, $langs['fr']);
            if (isset($langs['ar'])) setByPath($arData, $parts, $langs['ar']);
        }
        @copy($frPath, $frPath . '.bak');
        @copy($arPath, $arPath . '.bak');
        $frJs = "const fr = " . json_encode($frData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . ";\n\nexport default fr;\n";
        $arJs = "const ar = " . json_encode($arData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . ";\n\nexport default ar;\n";
    file_put_contents($frPath, $frJs);
    file_put_contents($arPath, $arJs);
    // Redirect to avoid form re-submission on refresh (POST-Redirect-GET)
    header('Location: ' . $_SERVER['PHP_SELF'] . '?saved=1');
    exit;
    }
    // Handle adding a new logo
    elseif (isset($_POST['add_logo']) && isset($_FILES['logoFile'])) {
        $logosDir = $baseDir . DIRECTORY_SEPARATOR . 'Accueil' . DIRECTORY_SEPARATOR . 'Logos';
        if (!is_dir($logosDir)) @mkdir($logosDir, 0755, true);
        $uploadedTmp = $_FILES['logoFile']['tmp_name'];
        $origName = isset($_FILES['logoFile']['name']) ? $_FILES['logoFile']['name'] : '';
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        // detailed checks and clearer errors
        if (!is_dir($logosDir)) {
            $error = 'Logos directory does not exist and could not be created: ' . $logosDir;
        } elseif (!is_writable($logosDir)) {
            $error = 'Logos directory is not writable: ' . $logosDir;
        } elseif ($_FILES['logoFile']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Upload error code: ' . $_FILES['logoFile']['error'];
        } elseif (!in_array($ext, $allowedExt)) {
            $error = 'ملف الشعار يمتلك امتداد غير مدعوم.';
        } elseif (!@getimagesize($uploadedTmp)) {
            $error = 'الملف المرفوع ليس صورة صالحة.';
        } else {
            // find highest numeric suffix in existing logo files
            $existing = glob($logosDir . DIRECTORY_SEPARATOR . 'logo*.*') ?: [];
            $maxNum = 0;
            foreach ($existing as $ef) {
                if (preg_match('/logo(\d+)\./', basename($ef), $m)) {
                    $n = (int)$m[1];
                    if ($n > $maxNum) $maxNum = $n;
                }
            }
            // generate a unique name using max + random offset
            $tries = 0;
            do {
                $candidate = 'logo' . ($maxNum + random_int(1, 1000)) . '.' . $ext;
                $targetPath = $logosDir . DIRECTORY_SEPARATOR . $candidate;
                $tries++;
            } while (file_exists($targetPath) && $tries < 20);
            if (!file_exists($targetPath)) {
                $tmpTarget = $targetPath . '.tmp.' . uniqid();
                if (is_uploaded_file($uploadedTmp) && move_uploaded_file($uploadedTmp, $tmpTarget)) {
                    if (@rename($tmpTarget, $targetPath)) {
                        // Redirect after successful upload to prevent duplicate uploads on refresh
                        header('Location: ' . $_SERVER['PHP_SELF'] . '?saved=1');
                        exit;
                    } else {
                        @unlink($tmpTarget);
                        $error = 'فشل في إعادة تسمية الملف المؤقت إلى الهدف.';
                    }
                } else {
                    @unlink($tmpTarget);
                    $error = 'فشل في نقل الملف المرفوع. تحقق من أذونات المجلد المؤقت و upload_tmp_dir.';
                }
            } else {
                $error = 'تعذر العثور على اسم فريد لملف الشعار المرفوع.';
            }
        }
    }
    // Handle deletion of a logo
    elseif (isset($_POST['delete_logo'])) {
        $targetFileRaw = $_POST['delete_logo'];
        if (strpos($targetFileRaw, '..') === false) {
            $targetFile = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $targetFileRaw);
            $targetPath = $baseDir . DIRECTORY_SEPARATOR . $targetFile;
                if (file_exists($targetPath)) {
                if (!is_writable(dirname($targetPath))) {
                    $error = 'لا يوجد إذن لحذف الملف: ' . $targetPath;
                } elseif (@unlink($targetPath)) {
                    // Redirect after successful deletion to avoid re-submission
                    header('Location: ' . $_SERVER['PHP_SELF'] . '?saved=1');
                    exit;
                } else {
                    $error = 'فشل في حذف ملف الشعار. تحقق من أذونات الملفات.';
                }
            }
        }
    }
    // Handle image replacement
    elseif (isset($_POST['file']) && isset($_FILES['newImage'])) {
        $targetFileRaw = $_POST['file'];
        if (strpos($targetFileRaw, '..') === false) {
            $targetFile = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $targetFileRaw);
            $targetPath = $baseDir . DIRECTORY_SEPARATOR . $targetFile;
            if (file_exists($targetPath) && $_FILES['newImage']['error'] === UPLOAD_ERR_OK) {
                $uploadedTmp = $_FILES['newImage']['tmp_name'];
                if (!is_writable(dirname($targetPath))) {
                    $error = 'المجلد الهدف غير قابل للكتابة: ' . dirname($targetPath);
                } elseif (!@getimagesize($uploadedTmp)) {
                    $error = 'الملف المرفوع ليس صورة صالحة.';
                } else {
                    $tmpTarget = $targetPath . '.tmp.' . uniqid();
                    if (is_uploaded_file($uploadedTmp) && move_uploaded_file($uploadedTmp, $tmpTarget)) {
                        @unlink($targetPath);
                        if (@rename($tmpTarget, $targetPath)) {
                            // Redirect after success to prevent re-submission on refresh
                            header('Location: ' . $_SERVER['PHP_SELF'] . '?image_replaced=1');
                            exit;
                        } else {
                            @unlink($tmpTarget);
                            $error = 'فشل في إعادة تسمية الملف المؤقت إلى الهدف أثناء الاستبدال.';
                        }
                    } else {
                        @unlink($tmpTarget);
                        $error = 'فشل في نقل الملف المرفوع. قد تكون مشكلة أذونات أو upload_tmp_dir.';
                    }
                }
            }
        }
    }
}

$textKeys = [];
if (isset($frData['pages']) && isset($frData['pages']['accueil']) && is_array($frData['pages']['accueil'])) {
    $keys = collectTextKeys($frData['pages']['accueil']);
    foreach ($keys as $k) {
        $textKeys[] = 'pages.accueil.' . $k;
    }
}
$images = scanImages($baseDir . '/Accueil', $allowedExt);
$logos = scanImages($baseDir . '/Accueil/Logos', $allowedExt);
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>تحرير الصفحة الرئيسية</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        body{font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial;padding:20px;background:#f9fafb}
        .container{max-width:1200px;margin:0 auto}
        .section{background:#fff;padding:24px;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,0.1);margin-bottom:24px}
        h1{color:#111827;margin-bottom:8px}
        h2{color:#374151;margin-top:0;font-size:20px}
        table{width:100%;border-collapse:collapse;margin-top:12px}
        th,td{padding:12px;border:1px solid #e5e7eb;vertical-align:top}
        th{background:#f3f4f6;font-weight:600;text-align:left}
        textarea{width:100%;height:64px;padding:8px;border:1px solid #d1d5db;border-radius:4px;font-size:14px}
        .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px}
        .card{background:#fff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden}
        .preview{height:180px;background:#f3f4f6;display:flex;align-items:center;justify-content:center}
        .preview img{max-width:100%;max-height:100%;object-fit:cover}
        .meta{padding:12px}
        .form{padding:0 12px 12px}
        .msg{padding:12px;border-radius:6px;margin-bottom:16px}
        .error{background:#fee2e2;border:1px solid #fecaca;color:#991b1b}
        .success{background:#ecfccb;border:1px solid #bbf7d0;color:#14532d}
        button{background:#111827;color:#fff;border:0;padding:10px 16px;border-radius:6px;cursor:pointer;font-size:14px}
        button:hover{background:#1f2937}
        input[type=file]{font-size:13px}
    </style>
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<div class="container">
    <h1>تحرير الصفحة الرئيسية</h1>
    <?php if ($error): ?><div class="msg error"><?php echo htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($message): ?><div class="msg success"><?php echo htmlspecialchars($message) ?></div><?php endif; ?>

    <div class="section">
        <h2>📝 الترجمات النصية</h2>
        <form method="post">
            <table>
                <thead><tr><th style="width:28%">المفتاح</th><th style="width:36%">الفرنسية</th><th style="width:36%">العربية</th></tr></thead>
                <tbody>
                <?php foreach ($textKeys as $path):
                    $parts = explode('.', $path);
                    $frVal = $frData;
                    $arVal = $arData;
                    foreach ($parts as $p) {
                        $frVal = isset($frVal[$p]) ? $frVal[$p] : '';
                        $arVal = isset($arVal[$p]) ? $arVal[$p] : '';
                    }
                ?>
                <tr>
                    <td><code><?php echo htmlspecialchars($path) ?></code></td>
                    <td><textarea name="translations[<?php echo htmlspecialchars($path) ?>][fr]"><?php echo htmlspecialchars($frVal) ?></textarea></td>
                    <td><textarea name="translations[<?php echo htmlspecialchars($path) ?>][ar]"><?php echo htmlspecialchars($arVal) ?></textarea></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div style="margin-top:16px"><button type="submit">حفظ الترجمات</button></div>
        </form>
    </div>

    <div class="section">
        <h2>🖼️ Images (excluding video)</h2>
        <?php
        // split images into direct files and subdirectories
        // NOTE: exclude the 'Logos' subdirectory here — logos are managed in their own section (add/delete only)
        $directFiles = [];
        $subdirs = [];
        foreach ($images as $k => $v) {
            if (is_array($v)) {
                if ($k === 'Logos') continue;
                $subdirs[$k] = $v;
            } else {
                $directFiles[] = $v;
            }
        }
        ?>

        <!-- Direct images placed in Accueil root -->
    <h3 style="margin-bottom:8px">الصور في الصفحة الرئيسية</h3>
        <div class="grid">
        <?php foreach ($directFiles as $img):
            $name = basename($img);
            $relPath = 'Accueil/' . $name;
            $rawUrl = $baseUrl . '/Accueil/' . $name;
            if (file_exists($img)) { $rawUrl .= '?v=' . filemtime($img); }
            $url = htmlspecialchars($rawUrl);
        ?>
            <div class="card">
                <div class="preview"><img src="<?php echo $url ?>" alt="<?php echo htmlspecialchars($name) ?>"></div>
                <div class="meta">
                    <div style="font-weight:600"><?php echo htmlspecialchars($name) ?></div>
                </div>
                <div class="form">
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="file" value="<?php echo htmlspecialchars($relPath) ?>">
                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                            <input type="file" name="newImage" accept="image/*" required>
                            <button type="submit">استبدال</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
        </div>

        <!-- Subdirectories: each gets its own named block -->
        <?php foreach ($subdirs as $subLabel => $files): ?>
            <h3 style="margin-top:20px;margin-bottom:8px"><?php echo htmlspecialchars($subLabel) ?></h3>
            <div class="grid">
            <?php foreach ($files as $img):
                $name = basename($img);
                $relPath = 'Accueil/' . $subLabel . '/' . $name;
                $rawUrl = $baseUrl . '/Accueil/' . $subLabel . '/' . $name;
                if (file_exists($img)) { $rawUrl .= '?v=' . filemtime($img); }
                $url = htmlspecialchars($rawUrl);
            ?>
                <div class="card">
                    <div class="preview"><img src="<?php echo $url ?>" alt="<?php echo htmlspecialchars($name) ?>"></div>
                    <div class="meta">
                        <div style="font-weight:600"><?php echo htmlspecialchars($name) ?></div>
                        <div style="font-size:12px;color:#6b7280"><?php echo htmlspecialchars($subLabel) ?></div>
                    </div>
                    <div class="form">
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="file" value="<?php echo htmlspecialchars($relPath) ?>">
                            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                                <input type="file" name="newImage" accept="image/*" required>
                                <button type="submit">استبدال</button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
    </div>

    <div class="section">
    <h2>🔖 الشعارات (Accueil/Logos)</h2>
    <p style="margin-top:0;color:#6b7280">أضف شعارات جديدة هنا. ستُنشأ أسماء الملفات مثل <code>logo&lt;number&gt;.ext</code>.</p>
        <div style="margin-bottom:12px">
            <form method="post" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                <input type="file" name="logoFile" accept="image/*" required>
                <button type="submit" name="add_logo">إضافة شعار</button>
            </form>
        </div>
        <div class="grid">
        <?php
        // normalize $logos to a flat list
        $flatLogos = [];
        foreach ($logos as $k => $v) {
            if (is_array($v)) {
                foreach ($v as $f) $flatLogos[] = $f;
            } else {
                $flatLogos[] = $v;
            }
        }
        sort($flatLogos);
        foreach ($flatLogos as $img):
            $name = basename($img);
            $relPath = 'Accueil/Logos/' . $name;
            $rawUrl = $baseUrl . '/Accueil/Logos/' . $name;
            if (file_exists($img)) { $rawUrl .= '?v=' . filemtime($img); }
            $url = htmlspecialchars($rawUrl);
        ?>
            <div class="card">
                <div class="preview"><img src="<?php echo $url ?>" alt="<?php echo htmlspecialchars($name) ?>"></div>
                <div class="meta">
                    <div style="font-weight:600"><?php echo htmlspecialchars($name) ?></div>
                </div>
                <div class="form">
                    <form method="post">
                        <input type="hidden" name="delete_logo" value="<?php echo htmlspecialchars($relPath) ?>">
                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                            <button type="submit" style="background:#dc2626">حذف</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    </div>
</div>
</body>
</html>