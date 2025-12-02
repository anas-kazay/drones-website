<?php
// Equipe page editor: translations + images
$basePath = realpath(__DIR__ . '/../data/i18n');
$frPath = $basePath . '/fr.js';
$arPath = $basePath . '/ar.js';
$baseDir = realpath(__DIR__ . '/../data/images');
$baseUrl = '/data/images';
$allowedExt = ['jpg','jpeg','png','webp','gif','svg'];
$maxSize = 5 * 1024 * 1024;

$message = '';
$error = '';
// success message after creating member
if (isset($_GET['member_created'])) {
    $message = 'تم إنشاء عضو الفريق بنجاح.';
}
// Show success messages after POST-Redirect-GET
if (isset($_GET['saved'])) {
    $message = 'تم حفظ التغييرات بنجاح.';
}
if (isset($_GET['image_replaced'])) {
    $message = 'تم استبدال الصورة بنجاح.';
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
    // Create a new equipe member (image + metadata)
    elseif (isset($_POST['create_member'])) {
        if (isset($_FILES['memberImage']) && $_FILES['memberImage']['error'] === UPLOAD_ERR_OK) {
            // debug: log POST/FILES occurrence to /tmp for troubleshooting (remove later)
            @file_put_contents('/tmp/equipe_create.log', "--- CREATE_MEMBER called at " . date('c') . "\n", FILE_APPEND);
            @file_put_contents('/tmp/equipe_create.log', print_r(['_POST' => $_POST, '_FILES' => array_map(function($f){return isset($f['name'])?$f['name']:$f;}, $_FILES)], true), FILE_APPEND);

            $uploadedTmp = $_FILES['memberImage']['tmp_name'];
            $origName = $_FILES['memberImage']['name'];
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt)) {
                $error = 'امتداد الصورة غير صالح.';
            } elseif (filesize($uploadedTmp) > $maxSize || !@getimagesize($uploadedTmp)) {
                $error = 'الصورة غير صالحة أو حجمها أكبر من المسموح.';
            } else {
                // ensure directories: images in data/images/Equipe and metadata in data/equipe
                $imagesEquipeDir = $baseDir . DIRECTORY_SEPARATOR . 'Equipe';
                if (!is_dir($imagesEquipeDir)) @mkdir($imagesEquipeDir, 0755, true);
                $dataEquipeDir = realpath(__DIR__ . '/../data/equipe');
                if ($dataEquipeDir === false) {
                    $dataEquipeDir = __DIR__ . '/../data/equipe';
                    if (!is_dir($dataEquipeDir)) @mkdir($dataEquipeDir, 0755, true);
                    $dataEquipeDir = realpath($dataEquipeDir);
                }

                // find unique number and use prefix 'iquipe' so filenames match
                $tries = 0;
                do {
                    $num = mt_rand(1000, 999999);
                    $baseName = 'iquipe' . $num;
                    $imgName = $baseName . '.' . $ext;
                    $imgPath = $imagesEquipeDir . DIRECTORY_SEPARATOR . $imgName;
                    $jsonName = $baseName . '.json';
                    $jsonPath = $dataEquipeDir . DIRECTORY_SEPARATOR . $jsonName;
                    $tries++;
                    if ($tries > 50) break;
                } while (file_exists($imgPath) || file_exists($jsonPath));

                if ($tries > 50) {
                    $error = 'فشل في توليد اسم فريد للعضو، حاول مرة أخرى.';
                } else {
                    $tmpTarget = $imgPath . '.tmp.' . uniqid();
                    if (move_uploaded_file($uploadedTmp, $tmpTarget)) {
                        if (!@rename($tmpTarget, $imgPath)) {
                            @unlink($tmpTarget);
                            $error = 'فشل في حفظ صورة العضو.';
                        } else {
                            // save metadata JSON with same base name
                            $name_fr = isset($_POST['name_fr']) ? trim($_POST['name_fr']) : '';
                            $name_ar = isset($_POST['name_ar']) ? trim($_POST['name_ar']) : '';
                            $role_fr = isset($_POST['role_fr']) ? trim($_POST['role_fr']) : '';
                            $role_ar = isset($_POST['role_ar']) ? trim($_POST['role_ar']) : '';
                            $bio_fr = isset($_POST['bio_fr']) ? trim($_POST['bio_fr']) : '';
                            $bio_ar = isset($_POST['bio_ar']) ? trim($_POST['bio_ar']) : '';
                            $data = [
                                'name_fr' => $name_fr,
                                'name_ar' => $name_ar,
                                'role_fr' => $role_fr,
                                'role_ar' => $role_ar,
                                'bio_fr' => $bio_fr,
                                'bio_ar' => $bio_ar,
                                'image' => $baseUrl . '/Equipe/' . $imgName,
                            ];
                            file_put_contents($jsonPath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                            header('Location: ' . $_SERVER['PHP_SELF'] . '?member_created=1');
                            exit;
                        }
                    } else {
                        $error = 'فشل في نقل الصورة المرفوعة.';
                    }
                }
            }
        } else {
            $error = 'لم يتم رفع صورة للعضو.';
        }
    }
    // Delete a member JSON and its image
    elseif (isset($_POST['delete_member']) && isset($_POST['member_file'])) {
        $mfRaw = $_POST['member_file'];
        $mf = basename($mfRaw);
        if (strpos($mfRaw, '..') === false) {
            $dataEquipeDir = realpath(__DIR__ . '/../data/equipe');
            if ($dataEquipeDir === false) {
                $dataEquipeDir = __DIR__ . '/../data/equipe';
            }
            $jsonPath = $dataEquipeDir . DIRECTORY_SEPARATOR . $mf;
            if (file_exists($jsonPath) && is_file($jsonPath)) {
                $txt = @file_get_contents($jsonPath);
                $data = json_decode($txt, true);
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
                    header('Location: ' . $_SERVER['PHP_SELF'] . '?saved=1');
                    exit;
                } else {
                    $error = 'فشل في حذف ملف العضو.';
                }
            } else {
                $error = 'ملف العضو غير موجود.';
            }
        } else {
            $error = 'اسم ملف غير صالح.';
        }
    }
    // Update member metadata (and optionally replace image)
    elseif (isset($_POST['update_member']) && isset($_POST['member_file'])) {
        $mfRaw = $_POST['member_file'];
        $mf = basename($mfRaw);
        if (strpos($mfRaw, '..') === false) {
            $dataEquipeDir = realpath(__DIR__ . '/../data/equipe');
            if ($dataEquipeDir === false) {
                $dataEquipeDir = __DIR__ . '/../data/equipe';
            }
            $jsonPath = $dataEquipeDir . DIRECTORY_SEPARATOR . $mf;
            if (file_exists($jsonPath) && is_file($jsonPath)) {
                $txt = @file_get_contents($jsonPath);
                $data = json_decode($txt, true);
                if (!is_array($data)) $data = [];
                $name_fr = isset($_POST['name_fr']) ? trim($_POST['name_fr']) : (isset($data['name_fr']) ? $data['name_fr'] : '');
                $name_ar = isset($_POST['name_ar']) ? trim($_POST['name_ar']) : (isset($data['name_ar']) ? $data['name_ar'] : '');
                $role_fr = isset($_POST['role_fr']) ? trim($_POST['role_fr']) : (isset($data['role_fr']) ? $data['role_fr'] : '');
                $role_ar = isset($_POST['role_ar']) ? trim($_POST['role_ar']) : (isset($data['role_ar']) ? $data['role_ar'] : '');
                $bio_fr = isset($_POST['bio_fr']) ? trim($_POST['bio_fr']) : (isset($data['bio_fr']) ? $data['bio_fr'] : '');
                $bio_ar = isset($_POST['bio_ar']) ? trim($_POST['bio_ar']) : (isset($data['bio_ar']) ? $data['bio_ar'] : '');
                $data['name_fr'] = $name_fr;
                $data['name_ar'] = $name_ar;
                $data['role_fr'] = $role_fr;
                $data['role_ar'] = $role_ar;
                $data['bio_fr'] = $bio_fr;
                $data['bio_ar'] = $bio_ar;

                // handle optional image replacement
                if (isset($_FILES['replaceImage']) && $_FILES['replaceImage']['error'] === UPLOAD_ERR_OK) {
                    $uploadedTmp = $_FILES['replaceImage']['tmp_name'];
                    $origName = $_FILES['replaceImage']['name'];
                    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                    if (in_array($ext, $allowedExt) && filesize($uploadedTmp) <= $maxSize && @getimagesize($uploadedTmp)) {
                        // determine target image path: if existing image is ours (baseUrl), replace in-place
                        if (!empty($data['image']) && strpos($data['image'], $baseUrl) === 0) {
                            $rel = substr($data['image'], strlen($baseUrl));
                            $targetPath = $baseDir . str_replace('/', DIRECTORY_SEPARATOR, $rel);
                            $targetDir = dirname($targetPath);
                            if (!is_dir($targetDir)) @mkdir($targetDir, 0755, true);
                            $tmpTarget = $targetPath . '.tmp.' . uniqid();
                            if (move_uploaded_file($uploadedTmp, $tmpTarget)) {
                                @unlink($targetPath);
                                if (!@rename($tmpTarget, $targetPath)) { @unlink($tmpTarget); $error = 'فشل في تحديث صورة العضو.'; }
                            } else { $error = 'فشل في نقل الصورة المرفوعة.'; }
                        } else {
                            // save new image using same base name as json file (iquipeNNN)
                            $baseName = pathinfo($mf, PATHINFO_FILENAME);
                            $imagesEquipeDir = $baseDir . DIRECTORY_SEPARATOR . 'Equipe';
                            if (!is_dir($imagesEquipeDir)) @mkdir($imagesEquipeDir, 0755, true);
                            $imgName = $baseName . '.' . $ext;
                            $imgPath = $imagesEquipeDir . DIRECTORY_SEPARATOR . $imgName;
                            $tmpTarget = $imgPath . '.tmp.' . uniqid();
                            if (move_uploaded_file($uploadedTmp, $tmpTarget)) {
                                if (!@rename($tmpTarget, $imgPath)) { @unlink($tmpTarget); $error = 'فشل في حفظ الصورة الجديدة.'; }
                                else { $data['image'] = $baseUrl . '/Equipe/' . $imgName; }
                            } else { $error = 'فشل في نقل الصورة المرفوعة.'; }
                        }
                    } else {
                        $error = 'الصورة غير صالحة أو حجمها أكبر من المسموح.';
                    }
                }

                if (empty($error)) {
                    file_put_contents($jsonPath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                    header('Location: ' . $_SERVER['PHP_SELF'] . '?saved=1');
                    exit;
                }
            } else {
                $error = 'ملف العضو غير موجود.';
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
            $targetDir = dirname($targetPath);

            // Ensure target directory exists
            if (!is_dir($targetDir)) {
                if (!@mkdir($targetDir, 0755, true)) {
                    $error = 'فشل في إنشاء مجلد الهدف: ' . htmlspecialchars($targetDir);
                }
            }

            if (empty($error)) {
                // Validate upload error
                $uploadErr = isset($_FILES['newImage']['error']) ? $_FILES['newImage']['error'] : UPLOAD_ERR_NO_FILE;
                if ($uploadErr !== UPLOAD_ERR_OK) {
                    $error = 'حدث خطأ أثناء رفع الملف. رمز الخطأ: ' . intval($uploadErr);
                } else {
                    $uploadedTmp = $_FILES['newImage']['tmp_name'];
                    if (!is_uploaded_file($uploadedTmp)) {
                        $error = 'الملف المرفوع غير صالح.';
                    } elseif (filesize($uploadedTmp) > $maxSize) {
                        $error = 'حجم الصورة أكبر من الحد المسموح.';
                    } elseif (!@getimagesize($uploadedTmp)) {
                        $error = 'الملف المرفوع ليس صورة صالحة.';
                    } else {
                        $tmpTarget = $targetPath . '.tmp.' . uniqid();
                        if (move_uploaded_file($uploadedTmp, $tmpTarget)) {
                            // try to remove existing file (if any)
                            if (file_exists($targetPath) && !@unlink($targetPath)) {
                                // log but continue
                                @file_put_contents('/tmp/edit_equipe.log', "Warning: could not unlink $targetPath\n", FILE_APPEND);
                            }
                            if (@rename($tmpTarget, $targetPath)) {
                                $message = 'تم استبدال الصورة بنجاح.';
                            } else {
                                @unlink($tmpTarget);
                                $error = 'فشل في إنهاء الاستبدال (rename failed).';
                            }
                        } else {
                            $error = 'فشل في نقل الملف المرفوع إلى موقع مؤقت.';
                        }
                    }
                }
            }
        } else {
            $error = 'اسم ملف الهدف غير صالح.';
        }
    }
}

$textKeys = [];

// Collect all dotted paths to scalar translation values under pages.equipe
function collectPaths($arr, $prefix = '') {
    $res = [];
    if (!is_array($arr)) return $res;
    foreach ($arr as $k => $v) {
        $key = $prefix === '' ? $k : $prefix . '.' . $k;
        if (is_array($v)) {
            $res = array_merge($res, collectPaths($v, $key));
        } else {
            $res[] = $key;
        }
    }
    return $res;
}

$frEquipe = isset($frData['pages']['equipe']) ? $frData['pages']['equipe'] : [];
$arEquipe = isset($arData['pages']['equipe']) ? $arData['pages']['equipe'] : [];

// Preserve order from the French file first, then append any Arabic-only keys
$frKeys = collectPaths($frEquipe, 'pages.equipe');
$arKeys = collectPaths($arEquipe, 'pages.equipe');
$keys = $frKeys;
foreach ($arKeys as $k) {
    if (!in_array($k, $keys, true)) {
        $keys[] = $k;
    }
}
$keys = array_values($keys);
$textKeys = $keys;
 $images = scanImages($baseDir . '/Equipe', $allowedExt);

// Load existing equipe member JSON files from data/equipe
$dataEquipeDir = realpath(__DIR__ . '/../data/equipe');
if ($dataEquipeDir === false) {
    $dataEquipeDir = __DIR__ . '/../data/equipe';
}
$members = [];
if (is_dir($dataEquipeDir)) {
    $files = glob($dataEquipeDir . DIRECTORY_SEPARATOR . '*.json') ?: [];
    sort($files);
    foreach ($files as $jf) {
        $txt = @file_get_contents($jf);
        if ($txt === false) continue;
        $data = json_decode($txt, true);
        if (!is_array($data)) continue;
        $members[] = ['file' => basename($jf), 'data' => $data];
    }
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>تحرير صفحة الفريق</title>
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
    /* neutral base for buttons; use classes for prominent actions */
    button{background:transparent;color:inherit;border:0;padding:10px 16px;border-radius:6px;cursor:pointer;font-size:14px}
    button:focus{outline:2px solid rgba(0,0,0,0.06);outline-offset:2px}
        input[type=file]{font-size:13px}
    
    /* Copy form styles from edit_blog for the create-member form */
    .form-grid{display:grid;grid-template-columns:1fr;gap:12px;align-items:start}
    .field{display:flex;flex-direction:column;gap:6px}
    .field label{font-size:13px;color:#374151;font-weight:600}
    .input, .textarea{width:100%;padding:10px;border:1px solid #e6e9ee;border-radius:8px;background:#fff;font-size:14px}
    .textarea{min-height:120px;resize:vertical}
    .file-input{display:flex;align-items:center;gap:12px}
    .file-button{background:#eef2ff;border-radius:8px;padding:8px 10px;border:1px solid #c7d2fe;color:#3730a3;cursor:pointer;font-weight:600}
    .file-filename{font-size:13px;color:#6b7280}
    .btn-primary{background:linear-gradient(180deg,#0b63e4,#0a58d0);color:#fff;padding:10px 16px;border-radius:10px;border:none;box-shadow:0 8px 20px rgba(11,99,228,0.18);cursor:pointer;font-weight:700;transition:transform .12s,box-shadow .12s,opacity .12s}
    .btn-primary:hover{transform:translateY(-2px);box-shadow:0 14px 30px rgba(11,99,228,0.22);opacity:0.98}
    .btn-danger{background:linear-gradient(180deg,#ef4444,#dc2626);color:#fff;padding:8px 12px;border-radius:8px;border:none;cursor:pointer;font-weight:700;box-shadow:0 6px 16px rgba(239,68,68,0.12);transition:transform .12s,box-shadow .12s}
    .btn-danger:hover{transform:translateY(-2px);box-shadow:0 10px 22px rgba(220,38,38,0.16)}
    .btn-edit{background:linear-gradient(180deg,#f59e0b,#d97706);color:#07102a;padding:8px 12px;border-radius:8px;border:none;cursor:pointer;font-weight:700;box-shadow:0 6px 12px rgba(245,158,11,0.08);transition:transform .12s,box-shadow .12s}
    .btn-edit:hover{transform:translateY(-2px);box-shadow:0 10px 20px rgba(217,119,6,0.12)}
    /* modal styles (from edit_blog.php) */
    .modal{position:fixed;inset:0;display:none;align-items:center;justify-content:center;background:rgba(2,6,23,0.6);z-index:9999;padding:20px}
    /* increased max-width for the edit popout */
    .modal-content{max-width:1100px;width:100%;padding:20px;position:relative}
    .modal-close{position:absolute;top:12px;left:12px;background:transparent;border:0;font-size:22px;cursor:pointer}
    </style>

</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<div class="container">
    <h1>تحرير صفحة الفريق</h1>
    <?php if ($error): ?><div class="msg error"><?php echo htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($message): ?><div class="msg success"><?php echo htmlspecialchars($message) ?></div><?php endif; ?>

    <div class="section">
        <h2>📝 ترجمات النصوص (أعضاء الفريق)</h2>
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
        <h2>🖼️ بانر الصفحة (equipe-banner.jpg)</h2>
        <?php
        $bannerRel = 'Equipe/equipe-banner.jpg';
        $bannerPath = $baseDir . DIRECTORY_SEPARATOR . 'Equipe' . DIRECTORY_SEPARATOR . 'equipe-banner.jpg';
        if (!file_exists($bannerPath)) {
        ?>
            <p style="color:#6b7280">لم يتم العثور على الصورة 'equipe-banner.jpg' في مجلد Equipe.</p>
        <?php } else {
            $rawUrl = $baseUrl . '/Equipe/equipe-banner.jpg';
            $rawUrl .= '?v=' . filemtime($bannerPath);
            $url = htmlspecialchars($rawUrl);
        ?>
        <div class="grid">
            <div class="card">
                <div class="preview"><img src="<?php echo $url ?>" alt="equipe-banner"></div>
                <div class="meta">
                    <div style="font-weight:600">equipe-banner.jpg</div>
                </div>
                <div class="form">
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="file" value="<?php echo htmlspecialchars($bannerRel) ?>">
                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                            <input type="file" name="newImage" accept="image/*" required>
                            <button type="submit">استبدال</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php } ?>
    </div>

    <div class="section">
        <h2>➕ إضافة عضو فريق</h2>
        <p class="help" style="margin-top:0">إنشاء عضو جديد (صورة + أسماء + منصب + نبذة).</p>
        <form method="post" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="field">
                    <label for="memberImage">الصورة (ستُحفظ تحت images/Equipe)</label>
                    <div class="file-input">
                        <label class="file-button" for="memberImage">اختر ملف</label>
                        <span class="file-filename" id="memberImageName">لم يتم اختيار ملف</span>
                        <input id="memberImage" type="file" name="memberImage" accept="image/*" required style="display:none">
                    </div>
                </div>

                <div class="field">
                    <label for="name_fr">الاسم بالفرنسية</label>
                    <input id="name_fr" class="input" type="text" name="name_fr" required>
                </div>

                <div class="field">
                    <label for="name_ar">الاسم بالعربية</label>
                    <input id="name_ar" class="input" type="text" name="name_ar" required>
                </div>

                <div class="field">
                    <label for="role_fr">المنصب بالفرنسية</label>
                    <input id="role_fr" class="input" type="text" name="role_fr">
                </div>

                <div class="field">
                    <label for="role_ar">المنصب بالعربية</label>
                    <input id="role_ar" class="input" type="text" name="role_ar">
                </div>

                <div class="field">
                    <label for="bio_fr">نبذة بالفرنسية</label>
                    <textarea id="bio_fr" class="textarea" name="bio_fr"></textarea>
                </div>

                <div class="field">
                    <label for="bio_ar">نبذة بالعربية</label>
                    <textarea id="bio_ar" class="textarea" name="bio_ar"></textarea>
                </div>
            </div>
            <div style="margin-top:14px">
                <button type="submit" name="create_member" class="btn-primary">إنشاء عضو</button>
            </div>
        </form>

    </div>
    
    <div class="section">
        <h2>📋 أعضاء الفريق الحالية</h2>
        <?php if (empty($members)): ?>
            <p class="help" style="margin-top:0">لا توجد أعضاء محفوظين في مجلد data/equipe.</p>
        <?php else: ?>
        <div class="grid">
            <?php foreach ($members as $m):
                $d = $m['data'];
                $img = isset($d['image']) ? $d['image'] : '';
                $name_fr = isset($d['name_fr']) ? $d['name_fr'] : '';
                $name_ar = isset($d['name_ar']) ? $d['name_ar'] : '';
                $role = isset($d['role_fr']) ? $d['role_fr'] : (isset($d['role_ar']) ? $d['role_ar'] : '');
                $bio = isset($d['bio_fr']) ? $d['bio_fr'] : (isset($d['bio_ar']) ? $d['bio_ar'] : '');
                $file = $m['file'];
            ?>
            <div class="card">
                <div class="preview">
                    <?php if ($img):
                        // compute a cache-busted URL for local images so browsers pick up updates
                        $imgUrl = $img;
                        if (strpos($img, $baseUrl) === 0) {
                            $rel = substr($img, strlen($baseUrl));
                            $imgPath = $baseDir . str_replace('/', DIRECTORY_SEPARATOR, $rel);
                            if (file_exists($imgPath)) {
                                $imgUrl = $img . '?v=' . filemtime($imgPath);
                            }
                        }
                    ?>
                        <img src="<?php echo htmlspecialchars($imgUrl) ?>" alt="<?php echo htmlspecialchars($name_fr ?: $name_ar ?: $file) ?>">
                    <?php else: ?>
                        <div style="color:#6b7280">لا توجد صورة</div>
                    <?php endif; ?>
                </div>
                <div class="meta">
                    <div style="font-weight:600"><?php echo htmlspecialchars($name_fr) ?> — <?php echo htmlspecialchars($name_ar) ?></div>
                    <div style="color:#6b7280;margin-top:6px">
                        <?php
                        if (function_exists('mb_strimwidth')) echo htmlspecialchars(mb_strimwidth($bio, 0, 180, '...'));
                        else echo htmlspecialchars(strlen($bio) > 180 ? substr($bio,0,180).'...' : $bio);
                        ?>
                    </div>
                    <div style="margin-top:8px;font-size:13px;color:#6b7280">ملف: <?php echo htmlspecialchars($file) ?></div>
                    <div style="margin-top:10px;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                        <button type="button" class="btn-edit"
                            data-file="<?php echo htmlspecialchars($file) ?>"
                            data-name_fr="<?php echo htmlspecialchars($name_fr) ?>"
                            data-name_ar="<?php echo htmlspecialchars($name_ar) ?>"
                            data-role_fr="<?php echo htmlspecialchars(isset($d['role_fr']) ? $d['role_fr'] : '') ?>"
                            data-role_ar="<?php echo htmlspecialchars(isset($d['role_ar']) ? $d['role_ar'] : '') ?>"
                            data-bio_fr="<?php echo htmlspecialchars(isset($d['bio_fr']) ? $d['bio_fr'] : '') ?>"
                            data-bio_ar="<?php echo htmlspecialchars(isset($d['bio_ar']) ? $d['bio_ar'] : '') ?>"
                            data-image="<?php echo htmlspecialchars(isset($imgUrl) ? $imgUrl : $img) ?>"
                            onclick="openMemberModal(this)">تعديل</button>
                        <form method="post" onsubmit="return confirm('هل أنت متأكد من حذف هذا العضو؟');" style="display:inline">
                            <input type="hidden" name="member_file" value="<?php echo htmlspecialchars($file) ?>">
                            <button type="submit" name="delete_member" class="btn-danger">حذف</button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    
            <!-- Edit Member Modal -->
            <div id="editMemberModal" class="modal" style="display:none">
                <div class="modal-content card" role="dialog" aria-modal="true">
                    <button type="button" class="modal-close" onclick="closeMemberModal()">×</button>
                    <h3 style="margin-top:0">تعديل عضو الفريق</h3>
                    <form id="editMemberForm" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="member_file" id="modal_member_file">
                        <div class="field">
                            <label for="modal_name_fr">الاسم بالفرنسية</label>
                            <input id="modal_name_fr" class="input" type="text" name="name_fr">
                        </div>
                        <div class="field">
                            <label for="modal_name_ar">الاسم بالعربية</label>
                            <input id="modal_name_ar" class="input" type="text" name="name_ar">
                        </div>
                        <div class="field">
                            <label for="modal_role_fr">المنصب بالفرنسية</label>
                            <input id="modal_role_fr" class="input" type="text" name="role_fr">
                        </div>
                        <div class="field">
                            <label for="modal_role_ar">المنصب بالعربية</label>
                            <input id="modal_role_ar" class="input" type="text" name="role_ar">
                        </div>
                        <div class="field">
                            <label for="modal_bio_fr">نبذة بالفرنسية</label>
                            <textarea id="modal_bio_fr" class="textarea" name="bio_fr"></textarea>
                        </div>
                        <div class="field">
                            <label for="modal_bio_ar">نبذة بالعربية</label>
                            <textarea id="modal_bio_ar" class="textarea" name="bio_ar"></textarea>
                        </div>
                        <div class="field">
                            <label for="modal_replaceImage">استبدال الصورة (اختياري)</label>
                            <input id="modal_replaceImage" type="file" name="replaceImage" accept="image/*">
                        </div>
                        <div style="margin-top:10px;display:flex;gap:8px">
                            <button type="submit" name="update_member" class="btn-primary">حفظ التعديلات</button>
                            <button type="button" onclick="closeMemberModal()" class="btn-danger">إلغاء</button>
                        </div>
                    </form>
                </div>
            </div>
    </div>
    <script>
        // Show selected filename for the styled member file input
        (function(){
            var fileEl = document.getElementById('memberImage');
            var nameEl = document.getElementById('memberImageName');
            if (fileEl && nameEl) {
                fileEl.addEventListener('change', function(e){
                    var f = fileEl.files && fileEl.files[0];
                    if (f) nameEl.textContent = f.name;
                    else nameEl.textContent = 'No file chosen';
                });
                var btn = document.querySelector('.file-button');
                if (btn) btn.addEventListener('click', function(){ fileEl.click(); });
            }
        })();

        // Member modal open/close and population
        function openMemberModal(btn) {
            var modal = document.getElementById('editMemberModal');
            var file = btn.getAttribute('data-file') || '';
            var name_fr = btn.getAttribute('data-name_fr') || '';
            var name_ar = btn.getAttribute('data-name_ar') || '';
            var role_fr = btn.getAttribute('data-role_fr') || '';
            var role_ar = btn.getAttribute('data-role_ar') || '';
            var bio_fr = btn.getAttribute('data-bio_fr') || '';
            var bio_ar = btn.getAttribute('data-bio_ar') || '';
            document.getElementById('modal_member_file').value = file;
            document.getElementById('modal_name_fr').value = name_fr;
            document.getElementById('modal_name_ar').value = name_ar;
            document.getElementById('modal_role_fr').value = role_fr;
            document.getElementById('modal_role_ar').value = role_ar;
            document.getElementById('modal_bio_fr').value = bio_fr;
            document.getElementById('modal_bio_ar').value = bio_ar;
            var f = document.getElementById('modal_replaceImage'); if (f) f.value = '';
            modal.style.display = 'flex';
            modal.scrollIntoView({behavior: 'smooth', block: 'center'});
        }

        function closeMemberModal() {
            var modal = document.getElementById('editMemberModal'); if (!modal) return; modal.style.display = 'none';
        }
    </script>
</div>
</body>
</html>