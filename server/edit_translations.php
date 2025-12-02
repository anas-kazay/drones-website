<?php
// Simple translations editor: shows French and Arabic side-by-side and saves changes
// Usage: run PHP server from project root and open /server/edit_translations.php

$basePath = realpath(__DIR__ . '/../data/i18n');
$frPath = $basePath . '/fr.js';
$arPath = $basePath . '/ar.js';

$message = '';
$error = '';

function extractJsObject($filePath, $varName) {
    $txt = @file_get_contents($filePath);
    if ($txt === false) return null;
    // Find "const varName =" position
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
    // Convert JS-like object to JSON-ish string
    // 1) Add quotes to unquoted keys: e.g., foo: -> "foo":
    $step1 = preg_replace('/([\{,\s])([A-Za-z0-9_]+)\s*:/', '$1"$2":', $objTxt);
    // 2) Remove trailing commas before } or ]
    $step2 = preg_replace('/,\s*(?=[}\]])/', '', $step1);
    // 3) Remove newlines that may break parsing and keep unicode
    $step3 = $step2;
    // Attempt json decode
    $data = json_decode($step3, true);
    if ($data !== null) return $data;
    // If decode failed, try more aggressive: wrap single-quoted strings to double quotes
    $step4 = preg_replace("/\\'([^\\']*)\\'/", '"$1"', $step3);
    $data = json_decode($step4, true);
    if ($data !== null) return $data;
    return null;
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

function buildKeyList($arr, $prefix = '') {
    $out = [];
    foreach ($arr as $k => $v) {
        $path = $prefix === '' ? $k : $prefix . '.' . $k;
        if (is_array($v)) {
            // determine if array is associative or list
            $isAssoc = array_keys($v) !== range(0, count($v) - 1);
            if ($isAssoc) {
                $out = array_merge($out, buildKeyList($v, $path));
            } else {
                // list: iterate items
                foreach ($v as $idx => $item) {
                    if (is_array($item)) {
                        $out = array_merge($out, buildKeyList($item, $path . '.' . $idx));
                    } else {
                        $out[$path . '.' . $idx] = $item;
                    }
                }
            }
        } else {
            $out[$path] = $v;
        }
    }
    return $out;
}

$frData = extractJsObject($frPath, 'fr');
$arData = extractJsObject($arPath, 'ar');
if ($frData === null || $arData === null) {
    $error = "فشل في تحليل ملفات الترجمة. يرجى التأكد من أن data/i18n/fr.js و data/i18n/ar.js تتبعان النمط 'const name = { ... }; export default name;'.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    $posted = isset($_POST['translations']) ? $_POST['translations'] : [];
    // Reconstruct arrays from posted values
    foreach ($posted as $path => $langs) {
        $parts = explode('.', $path);
        if (isset($langs['fr'])) {
            setByPath($frData, $parts, $langs['fr']);
        }
        if (isset($langs['ar'])) {
            setByPath($arData, $parts, $langs['ar']);
        }
    }

    // Backup originals
    @copy($frPath, $frPath . '.bak');
    @copy($arPath, $arPath . '.bak');

    // Write back JS files using JSON pretty print inside const assignment
    $frJs = "const fr = " . json_encode($frData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . ";\n\nexport default fr;\n";
    $arJs = "const ar = " . json_encode($arData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . ";\n\nexport default ar;\n";

    $w1 = file_put_contents($frPath, $frJs);
    $w2 = file_put_contents($arPath, $arJs);
    if ($w1 === false || $w2 === false) {
        $error = 'فشل في كتابة ملفات الترجمة المحدثة. تحقق من أذونات الملفات.';
    } else {
        $message = 'تم حفظ الترجمات. تم إنشاء نسخ احتياطية بامتداد .bak.';
        // reload parsed data
        $frData = extractJsObject($frPath, 'fr');
        $arData = extractJsObject($arPath, 'ar');
    }
}

// Build key list from frData as primary source
$keys = [];
if (empty($error) && is_array($frData)) {
    $keys = buildKeyList($frData);
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>تحرير الترجمات</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        body{font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial;padding:20px}
        table{width:100%;border-collapse:collapse}
        th,td{padding:8px;border:1px solid #e5e7eb;vertical-align:top}
        textarea{width:100%;height:64px}
        .msg{padding:12px;border-radius:6px;margin-bottom:12px}
        .error{background:#fee2e2;border:1px solid #fecaca;color:#991b1b}
        .success{background:#ecfccb;border:1px solid #bbf7d0;color:#14532d}
        .save{margin-top:12px}
    </style>
</head>
<body>
    <h1>تحرير الترجمات (الفرنسية / العربية)</h1>
    <?php if ($error): ?><div class="msg error"><?php echo htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($message): ?><div class="msg success"><?php echo htmlspecialchars($message) ?></div><?php endif; ?>

    <?php if (empty($error)): ?>
    <form method="post">
        <table>
            <thead>
                <tr><th style="width:28%">المفتاح</th><th style="width:36%">الفرنسية</th><th style="width:36%">العربية</th></tr>
            </thead>
            <tbody>
            <?php foreach ($keys as $path => $frVal):
                $arVal = "";
                // try to get ar value by traversing
                $parts = explode('.', $path);
                $tmp = $arData;
                foreach ($parts as $p) {
                    if (isset($tmp[$p])) $tmp = $tmp[$p]; else { $tmp = null; break; }
                }
                if (is_string($tmp) || is_numeric($tmp)) $arVal = $tmp;
            ?>
            <tr>
                <td><code><?php echo htmlspecialchars($path) ?></code></td>
                <td><textarea name="translations[<?php echo htmlspecialchars($path) ?>][fr]"><?php echo htmlspecialchars($frVal) ?></textarea></td>
                <td><textarea name="translations[<?php echo htmlspecialchars($path) ?>][ar]"><?php echo htmlspecialchars($arVal) ?></textarea></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <div class="save"><button type="submit">حفظ الترجمات</button></div>
    </form>
    <?php endif; ?>
</body>
</html>
