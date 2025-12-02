<?php
// Blog page editor: translations + images
$basePath = realpath(__DIR__ . '/../data/i18n');
$frPath = $basePath . '/fr.js';
$arPath = $basePath . '/ar.js';
$baseDir = realpath(__DIR__ . '/../data/images');
$baseUrl = '/data/images';
$allowedExt = ['jpg','jpeg','png','webp','gif','svg'];
$maxSize = 5 * 1024 * 1024;

$message = '';
$error = '';

// path for blog JSON metadata storage
$assetsBlogsDir = realpath(__DIR__ . '/../data/blogs');
if ($assetsBlogsDir === false) {
    $assetsBlogsDir = __DIR__ . '/../data/blogs';
}

// If the page was redirected after creating a blog, show the success message
if (isset($_GET['created'])) {
    $message = 'تم إنشاء التدوينة بنجاح.';
}
if (isset($_GET['deleted'])) {
    $message = 'تم حذف التدوينة بنجاح.';
}
if (isset($_GET['updated'])) {
    $message = 'تم تعديل التدوينة بنجاح.';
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
        $result[] = $f;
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

$frData = extractJsObject($frPath, 'fr');
$arData = extractJsObject($arPath, 'ar');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
    $message = 'تم حفظ الترجمات بنجاح.';
        $frData = extractJsObject($frPath, 'fr');
        $arData = extractJsObject($arPath, 'ar');
    }
    elseif (isset($_POST['update_blog']) && isset($_POST['blog_file'])) {
        // update blog metadata (and optionally replace image)
        $bfRaw = $_POST['blog_file'];
        $bf = basename($bfRaw);
        if (strpos($bfRaw, '..') === false) {
            $jsonPath = $assetsBlogsDir . DIRECTORY_SEPARATOR . $bf;
            if (file_exists($jsonPath) && is_file($jsonPath)) {
                $txt = @file_get_contents($jsonPath);
                $data = json_decode($txt, true);
                if (!is_array($data)) $data = [];
                $title_fr = isset($_POST['title_fr']) ? trim($_POST['title_fr']) : (isset($data['title_fr']) ? $data['title_fr'] : '');
                $title_ar = isset($_POST['title_ar']) ? trim($_POST['title_ar']) : (isset($data['title_ar']) ? $data['title_ar'] : '');
                $content_fr = isset($_POST['content_fr']) ? trim($_POST['content_fr']) : (isset($data['content_fr']) ? $data['content_fr'] : '');
                $content_ar = isset($_POST['content_ar']) ? trim($_POST['content_ar']) : (isset($data['content_ar']) ? $data['content_ar'] : '');
                $data['title_fr'] = $title_fr;
                $data['title_ar'] = $title_ar;
                $data['content_fr'] = $content_fr;
                $data['content_ar'] = $content_ar;

                // handle optional image replacement
                if (isset($_FILES['replaceImage']) && $_FILES['replaceImage']['error'] === UPLOAD_ERR_OK) {
                    $uploadedTmp = $_FILES['replaceImage']['tmp_name'];
                    $origName = $_FILES['replaceImage']['name'];
                    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                    if (in_array($ext, $allowedExt) && @getimagesize($uploadedTmp)) {
                        // if existing image points to our assets path, replace in-place; otherwise create a new image under Blog/blogs
                        if (!empty($data['image']) && strpos($data['image'], $baseUrl) === 0) {
                            $rel = substr($data['image'], strlen($baseUrl));
                            $targetPath = $baseDir . str_replace('/', DIRECTORY_SEPARATOR, $rel);
                            $targetDir = dirname($targetPath);
                            if (!is_dir($targetDir)) @mkdir($targetDir, 0755, true);
                            $tmpTarget = $targetPath . '.tmp.' . uniqid();
                            if (move_uploaded_file($uploadedTmp, $tmpTarget)) {
                                @unlink($targetPath);
                                if (!@rename($tmpTarget, $targetPath)) { @unlink($tmpTarget); $error = 'فشل في تحديث الصورة.'; }
                            } else {
                                $error = 'فشل في نقل الصورة المرفوعة.';
                            }
                        } else {
                            $blogsImagesDir = $baseDir . DIRECTORY_SEPARATOR . 'Blog' . DIRECTORY_SEPARATOR . 'blogs';
                            if (!is_dir($blogsImagesDir)) @mkdir($blogsImagesDir, 0755, true);
                            $tries = 0;
                            do {
                                $num = mt_rand(1000, 999999);
                                $imgName = 'blog' . $num . '.' . $ext;
                                $imgPath = $blogsImagesDir . DIRECTORY_SEPARATOR . $imgName;
                                $tries++;
                                if ($tries > 50) break;
                            } while (file_exists($imgPath));
                            if ($tries > 50) {
                                $error = 'فشل في توليد اسم فريد للصورة.';
                            } else {
                                $tmpTarget = $imgPath . '.tmp.' . uniqid();
                                if (move_uploaded_file($uploadedTmp, $tmpTarget)) {
                                    if (!@rename($tmpTarget, $imgPath)) { @unlink($tmpTarget); $error = 'فشل في حفظ الصورة الجديدة.'; }
                                    else { $data['image'] = $baseUrl . '/Blog/blogs/' . $imgName; }
                                } else { $error = 'فشل في نقل الصورة المرفوعة.'; }
                            }
                        }
                    } else {
                        $error = 'الصورة غير صالحة.';
                    }
                }

                if (empty($error)) {
                    file_put_contents($jsonPath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                    header('Location: ' . $_SERVER['PHP_SELF'] . '?updated=1');
                    exit;
                }
            } else {
                $error = 'ملف التدوينة غير موجود.';
            }
        } else {
            $error = 'اسم ملف غير صالح.';
        }
    }
    elseif (isset($_POST['delete_blog']) && isset($_POST['blog_file'])) {
        // delete a blog JSON and its image (if present)
        $bfRaw = $_POST['blog_file'];
        $bf = basename($bfRaw);
        if (strpos($bfRaw, '..') === false) {
            $jsonDir = $assetsBlogsDir;
            $jsonPath = $jsonDir . DIRECTORY_SEPARATOR . $bf;
            if (file_exists($jsonPath) && is_file($jsonPath)) {
                $txt = @file_get_contents($jsonPath);
                $data = json_decode($txt, true);
                // try to remove image referenced in metadata
                if (is_array($data) && !empty($data['image'])) {
                    $imgUrl = $data['image'];
                    if (strpos($imgUrl, $baseUrl) === 0) {
                        $rel = substr($imgUrl, strlen($baseUrl));
                        $imgPath = $baseDir . str_replace('/', DIRECTORY_SEPARATOR, $rel);
                        if (file_exists($imgPath) && is_file($imgPath)) {
                            @unlink($imgPath);
                        }
                    }
                }
                if (@unlink($jsonPath)) {
                    // redirect to avoid re-submission
                    header('Location: ' . $_SERVER['PHP_SELF'] . '?deleted=1');
                    exit;
                } else {
                    $error = 'فشل في حذف ملف التدوينة.';
                }
            } else {
                $error = 'ملف التدوينة غير موجود.';
            }
        } else {
            $error = 'اسم ملف غير صالح.';
        }
    }
    elseif (isset($_POST['file']) && isset($_FILES['newImage'])) {
        $targetFileRaw = $_POST['file'];
        if (strpos($targetFileRaw, '..') === false) {
            $targetFile = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $targetFileRaw);
            $targetPath = $baseDir . DIRECTORY_SEPARATOR . $targetFile;
            if (file_exists($targetPath) && $_FILES['newImage']['error'] === UPLOAD_ERR_OK) {
                $uploadedTmp = $_FILES['newImage']['tmp_name'];
                if (filesize($uploadedTmp) <= $maxSize && @getimagesize($uploadedTmp)) {
                    $tmpTarget = $targetPath . '.tmp.' . uniqid();
                    if (move_uploaded_file($uploadedTmp, $tmpTarget)) {
                        @unlink($targetPath);
                        if (@rename($tmpTarget, $targetPath)) {
                            $message = 'تم استبدال الصورة بنجاح.';
                        } else {
                            @unlink($tmpTarget);
                            $error = 'فشل في إنهاء الاستبدال.';
                        }
                    }
                }
            }
        }
    }
    elseif (isset($_POST['create_blog'])) {
        // Create a new blog: save image under data/images/Blog/blogs and metadata under data/blogs
        if (isset($_FILES['blogImage']) && $_FILES['blogImage']['error'] === UPLOAD_ERR_OK) {
            $uploadedTmp = $_FILES['blogImage']['tmp_name'];
            $origName = $_FILES['blogImage']['name'];
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                    if (!in_array($ext, $allowedExt)) {
                        $error = 'امتداد الصورة غير صالح.';
                    } elseif (!@getimagesize($uploadedTmp)) {
                        $error = 'الصورة غير صالحة.';
            } else {
                // ensure directories
                $blogsImagesDir = $baseDir . DIRECTORY_SEPARATOR . 'Blog' . DIRECTORY_SEPARATOR . 'blogs';
                if (!is_dir($blogsImagesDir)) @mkdir($blogsImagesDir, 0755, true);
                $assetsBlogsDir = realpath(__DIR__ . '/../data/blogs');
                if ($assetsBlogsDir === false) {
                    $assetsBlogsDir = __DIR__ . '/../data/blogs';
                    if (!is_dir($assetsBlogsDir)) @mkdir($assetsBlogsDir, 0755, true);
                    $assetsBlogsDir = realpath($assetsBlogsDir);
                }

                // find unique number
                $tries = 0;
                do {
                    $num = mt_rand(1000, 999999);
                    $imgName = 'blog' . $num . '.' . $ext;
                    $imgPath = $blogsImagesDir . DIRECTORY_SEPARATOR . $imgName;
                    $jsonName = 'blog' . $num . '.json';
                    $jsonPath = $assetsBlogsDir . DIRECTORY_SEPARATOR . $jsonName;
                    $tries++;
                    if ($tries > 50) break;
                } while (file_exists($imgPath) || file_exists($jsonPath));

                if ($tries > 50) {
                    $error = 'فشل في توليد اسم فريد للتدوينة، حاول مرة أخرى.';
                } else {
                    $tmpTarget = $imgPath . '.tmp.' . uniqid();
                    if (move_uploaded_file($uploadedTmp, $tmpTarget)) {
                        if (!@rename($tmpTarget, $imgPath)) {
                            @unlink($tmpTarget);
                            $error = 'فشل في حفظ صورة التدوينة.';
                        } else {
                            // save metadata JSON
                            $title_fr = isset($_POST['title_fr']) ? trim($_POST['title_fr']) : '';
                            $title_ar = isset($_POST['title_ar']) ? trim($_POST['title_ar']) : '';
                            $content_fr = isset($_POST['content_fr']) ? trim($_POST['content_fr']) : '';
                            $content_ar = isset($_POST['content_ar']) ? trim($_POST['content_ar']) : '';
                            $data = [
                                'title_fr' => $title_fr,
                                'title_ar' => $title_ar,
                                'content_fr' => $content_fr,
                                'content_ar' => $content_ar,
                                'image' => $baseUrl . '/Blog/blogs/' . $imgName,
                            ];
                            file_put_contents($jsonPath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                            // Use POST-Redirect-GET pattern to avoid re-submission on page refresh
                            header('Location: ' . $_SERVER['PHP_SELF'] . '?created=1');
                            exit;
                        }
                    } else {
                        $error = 'فشل في نقل الصورة المرفوعة.';
                    }
                }
            }
        } else {
            $error = 'لم يتم رفع صورة للتدوينة.';
        }
    }
}

$textKeys = ['pages.blog.title', 'pages.blog.intro'];
$images = scanImages($baseDir . '/Blog', $allowedExt);
// Only keep images that are directly under Blog/ (exclude subfolders)
$topImages = [];
foreach ($images as $k => $v) {
    if (!is_array($v)) $topImages[] = $v;
}

// Load existing blog metadata JSON files from data/blogs
$assetsBlogsDir = realpath(__DIR__ . '/../data/blogs');
if ($assetsBlogsDir === false) {
    $assetsBlogsDir = __DIR__ . '/../data/blogs';
}
$blogs = [];
if (is_dir($assetsBlogsDir)) {
    $files = glob($assetsBlogsDir . DIRECTORY_SEPARATOR . '*.json') ?: [];
    sort($files);
    foreach ($files as $jf) {
        $txt = @file_get_contents($jf);
        if ($txt === false) continue;
        $data = json_decode($txt, true);
        if (!is_array($data)) continue;
        $blogs[] = ['file' => basename($jf), 'data' => $data];
    }
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>تحرير المدونة</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        body{font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial;padding:20px;background:#f9fafb}
        .container{max-width:1200px;margin:0 auto}
        .section{background:#fff;padding:24px;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,0.06);margin-bottom:24px}
        h1{color:#0f172a;margin-bottom:8px}
        h2{color:#374151;margin-top:0;font-size:20px}
        table{width:100%;border-collapse:collapse;margin-top:12px}
        th,td{padding:12px;border:1px solid #e5e7eb;vertical-align:top}
        th{background:#f8fafc;font-weight:700;text-align:left;color:#374151}
        textarea{width:100%;height:64px;padding:8px;border:1px solid #e6e9ee;border-radius:8px;font-size:14px;background:#fff}
        .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px}
        .card{background:#fff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden}
        .preview{height:180px;background:#f9fafb;display:flex;align-items:center;justify-content:center}
        .preview img{max-width:100%;max-height:100%;object-fit:cover}
        .meta{padding:12px}
        .form{padding:0 12px 12px}
        .msg{padding:12px;border-radius:8px;margin-bottom:16px}
        .error{background:#fff1f2;border:1px solid #fecaca;color:#7f1d1d}
        .success{background:#f0fdf4;border:1px solid #bbf7d0;color:#065f46}
        button{background:#111827;color:#fff;border:0;padding:10px 16px;border-radius:6px;cursor:pointer;font-size:14px}
        button:hover{background:#111827}
        input[type=file]{font-size:13px}

    /* Form improvements for the Create Blog area: force single-column full-width fields */
    .form-grid{display:grid;grid-template-columns:1fr;gap:12px;align-items:start}
        .field{display:flex;flex-direction:column;gap:6px}
        .field label{font-size:13px;color:#374151;font-weight:600}
        .input, .textarea{width:100%;padding:10px;border:1px solid #e6e9ee;border-radius:8px;background:#fff;font-size:14px}
        .textarea{min-height:120px;resize:vertical}
        .file-input{display:flex;align-items:center;gap:12px}
        .file-button{background:#eef2ff;border-radius:8px;padding:8px 10px;border:1px solid #c7d2fe;color:#3730a3;cursor:pointer;font-weight:600}
        .file-filename{font-size:13px;color:#6b7280}
        .btn-primary{background:linear-gradient(180deg,#0b63e4,#0a58d0);color:#fff;padding:10px 16px;border-radius:10px;border:none;box-shadow:0 8px 20px rgba(11,99,228,0.16);cursor:pointer;font-weight:700}
        .btn-primary:hover{transform:translateY(-1px);box-shadow:0 10px 24px rgba(11,99,228,0.18)}
        .help{color:#6b7280;font-size:13px}
    .btn-danger{background:#ef4444;color:#fff;padding:8px 12px;border-radius:6px;border:none;cursor:pointer;font-weight:700}
    .btn-danger:hover{opacity:0.95}
        .btn-edit{background:#f59e0b;color:#0f172a;padding:8px 12px;border-radius:6px;border:none;cursor:pointer;font-weight:700}
        .btn-edit:hover{opacity:0.95}
    /* modal styles */
    .modal{position:fixed;inset:0;display:none;align-items:center;justify-content:center;background:rgba(2,6,23,0.6);z-index:9999;padding:20px}
    /* increased max-width for the edit popout */
    .modal-content{max-width:1100px;width:100%;padding:20px;position:relative}
    .modal-close{position:absolute;top:12px;left:12px;background:transparent;border:0;font-size:22px;cursor:pointer}
    </style>

</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<div class="container">
    <h1>تحرير المدونة</h1>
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
        <h2>🖼️ الصور</h2>
        <?php if (empty($topImages)): ?>
            <p style="color:#6b7280">لم يتم العثور على صور في مجلد Blog.</p>
        <?php else: ?>
        <div class="grid">
        <?php
        foreach ($topImages as $img) {
            $name = basename($img);
            $relPath = 'Blog/' . $name;
            $rawUrl = $baseUrl . '/Blog/' . $name;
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
            <?php
        }
        ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="section">
        <h2>✍️ التدوينات</h2>
        <p class="help" style="margin-top:0">إنشاء تدوينة جديدة (حالياً: صورة + عناوين + محتوى).</p>
        <form method="post" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="field">
                    <label for="blogImage">الصورة (ستُحفظ تحت images/Blog/blogs)</label>
                    <div class="file-input">
                        <label class="file-button" for="blogImage">اختر ملف</label>
                        <span class="file-filename" id="blogImageName">لم يتم اختيار ملف</span>
                        <input id="blogImage" type="file" name="blogImage" accept="image/*" required style="display:none">
                    </div>
                </div>

                <div class="field">
                    <label for="title_fr">العنوان بالفرنسية</label>
                    <input id="title_fr" class="input" type="text" name="title_fr" required>
                </div>

                <div class="field">
                    <label for="title_ar">العنوان بالعربية</label>
                    <input id="title_ar" class="input" type="text" name="title_ar" required>
                </div>

                <div class="field">
                    <label for="content_fr">المحتوى بالفرنسية</label>
                    <textarea id="content_fr" class="textarea" name="content_fr" required></textarea>
                </div>

                <div class="field">
                    <label for="content_ar">المحتوى بالعربية</label>
                    <textarea id="content_ar" class="textarea" name="content_ar" required></textarea>
                </div>
            </div>
            <div style="margin-top:14px">
                <button type="submit" name="create_blog" class="btn-primary">إنشاء تدوينة</button>
            </div>
        </form>
    </div>
    
    <div class="section">
        <h2>📚 التدوينات الحالية</h2>
        <?php if (empty($blogs)): ?>
            <p class="help" style="margin-top:0">لا توجد تدوينات في مجلد data/blogs.</p>
        <?php else: ?>
        <div class="grid">
            <?php foreach ($blogs as $b):
                $d = $b['data'];
                $img = isset($d['image']) ? $d['image'] : '';
                // If image points to local assets (e.g. /data/images/...), append file mtime as cache-buster
                if (!empty($img) && strpos($img, $baseUrl) === 0) {
                    $rel = substr($img, strlen($baseUrl));
                    $imgPath = $baseDir . str_replace('/', DIRECTORY_SEPARATOR, $rel);
                    if (file_exists($imgPath)) { $img .= '?v=' . filemtime($imgPath); }
                }
                $title_fr = isset($d['title_fr']) ? $d['title_fr'] : '';
                $title_ar = isset($d['title_ar']) ? $d['title_ar'] : '';
                $content = isset($d['content_fr']) ? $d['content_fr'] : (isset($d['content_ar']) ? $d['content_ar'] : '');
                $file = $b['file'];
            ?>
            <div class="card">
                <div class="preview">
                    <?php if ($img): ?>
                        <img src="<?php echo htmlspecialchars($img) ?>" alt="<?php echo htmlspecialchars($title_fr ?: $title_ar ?: $file) ?>">
                    <?php else: ?>
                        <div style="color:#6b7280">لا توجد صورة</div>
                    <?php endif; ?>
                </div>
                <div class="meta">
                    <div style="font-weight:600"><?php echo htmlspecialchars($title_fr) ?> — <?php echo htmlspecialchars($title_ar) ?></div>
                    <div style="color:#6b7280;margin-top:6px">
                        <?php
                        if (function_exists('mb_strimwidth')) echo htmlspecialchars(mb_strimwidth($content, 0, 180, '...'));
                        else echo htmlspecialchars(strlen($content) > 180 ? substr($content,0,180).'...' : $content);
                        ?>
                    </div>
                    <div style="margin-top:8px;font-size:13px;color:#6b7280">ملف: <?php echo htmlspecialchars($file) ?></div>
                    <div style="margin-top:10px;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                        <button type="button" class="btn-edit"
                            data-file="<?php echo htmlspecialchars($file) ?>"
                            data-title_fr="<?php echo htmlspecialchars($title_fr) ?>"
                            data-title_ar="<?php echo htmlspecialchars($title_ar) ?>"
                            data-content_fr="<?php echo htmlspecialchars(isset($d['content_fr']) ? $d['content_fr'] : '') ?>"
                            data-content_ar="<?php echo htmlspecialchars(isset($d['content_ar']) ? $d['content_ar'] : '') ?>"
                            data-image="<?php echo htmlspecialchars($img) ?>"
                            onclick="openEditModal(this)">تعديل</button>
                        <form method="post" onsubmit="return confirm('هل أنت متأكد من حذف هذه التدوينة؟');" style="display:inline">
                            <input type="hidden" name="blog_file" value="<?php echo htmlspecialchars($file) ?>">
                            <button type="submit" name="delete_blog" class="btn-danger">حذف</button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- Edit modal (single reusable) -->
            <div id="editModal" class="modal" style="display:none">
                <div class="modal-content card" role="dialog" aria-modal="true">
                    <button type="button" class="modal-close" onclick="closeEditModal()">×</button>
                    <h3 style="margin-top:0">تعديل التدوينة</h3>
                    <form id="editForm" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="blog_file" id="modal_blog_file">
                        <div class="field">
                            <label for="modal_title_fr">العنوان بالفرنسية</label>
                            <input id="modal_title_fr" class="input" type="text" name="title_fr">
                        </div>
                        <div class="field">
                            <label for="modal_title_ar">العنوان بالعربية</label>
                            <input id="modal_title_ar" class="input" type="text" name="title_ar">
                        </div>
                        <div class="field">
                            <label for="modal_content_fr">المحتوى بالفرنسية</label>
                            <textarea id="modal_content_fr" class="textarea" name="content_fr"></textarea>
                        </div>
                        <div class="field">
                            <label for="modal_content_ar">المحتوى بالعربية</label>
                            <textarea id="modal_content_ar" class="textarea" name="content_ar"></textarea>
                        </div>
                        <div class="field">
                            <label for="modal_replaceImage">استبدال الصورة (اختياري)</label>
                            <input id="modal_replaceImage" type="file" name="replaceImage" accept="image/*">
                        </div>
                        <div style="margin-top:10px;display:flex;gap:8px">
                            <button type="submit" name="update_blog" class="btn-primary">حفظ التعديلات</button>
                            <button type="button" onclick="closeEditModal()" class="btn-danger">إلغاء</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
</div>
<script>
    // Show selected filename for the styled file input
    (function(){
        var fileEl = document.getElementById('blogImage');
        var nameEl = document.getElementById('blogImageName');
        if (!fileEl || !nameEl) return;
        fileEl.addEventListener('change', function(e){
            var f = fileEl.files && fileEl.files[0];
            if (f) nameEl.textContent = f.name;
            else nameEl.textContent = 'No file chosen';
        });
        // allow clicking the visible button to open the file picker
        var btn = document.querySelector('.file-button');
        if (btn) btn.addEventListener('click', function(){ fileEl.click(); });
    })();

    // open the edit modal and populate fields from the clicked button's data- attributes
    function openEditModal(btn) {
        var modal = document.getElementById('editModal');
        var file = btn.getAttribute('data-file') || '';
        var title_fr = btn.getAttribute('data-title_fr') || '';
        var title_ar = btn.getAttribute('data-title_ar') || '';
        var content_fr = btn.getAttribute('data-content_fr') || '';
        var content_ar = btn.getAttribute('data-content_ar') || '';
        // set values
        document.getElementById('modal_blog_file').value = file;
        document.getElementById('modal_title_fr').value = title_fr;
        document.getElementById('modal_title_ar').value = title_ar;
        document.getElementById('modal_content_fr').value = content_fr;
        document.getElementById('modal_content_ar').value = content_ar;
        // clear file input
        var f = document.getElementById('modal_replaceImage'); if (f) f.value = '';
        // show
        modal.style.display = 'flex';
        modal.scrollIntoView({behavior: 'smooth', block: 'center'});
    }

    function closeEditModal() {
        var modal = document.getElementById('editModal');
        if (!modal) return; modal.style.display = 'none';
    }
</script>
</body>
</html>