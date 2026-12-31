<?php

/*
////////////////////////////////////////////////////////////////////////////////
// JohnCMS                             Content Management System              //
// Официальный сайт сайт проекта:      http://johncms.com                     //
// Дополнительный сайт поддержки:      http://gazenwagen.com                  //
////////////////////////////////////////////////////////////////////////////////
// JohnCMS core team:                                                         //
// Евгений Рябинин aka john77          john77@gazenwagen.com                  //
// Олег Касьянов aka AlkatraZ          alkatraz@gazenwagen.com                //
//                                                                            //
// Информацию о версиях смотрите в прилагаемом файле version.txt              //
////////////////////////////////////////////////////////////////////////////////
*/

defined('_IN_JOHNCMS') or die('Error: restricted access');

if (!$file) {
    require_once ('../incfiles/head.php');
    echo functions::display_error($lng_dl['file_not_selected'], '<a href="index.php">' . $lng['back'] . '</a>');
    require_once ('../incfiles/end.php');
    exit;
}
if (!isset($_GET['f']) || !is_string($_GET['f']) || !ctype_digit($_GET['f'])) {
    require_once ('../incfiles/head.php');
    echo "Не выбран файл из архива<br/><a href='?act=zip&amp;file=" . $file . "'>В архив</a><br/>";
    require_once ('../incfiles/end.php');
    exit;
}
$error = false;
$stmt = $db->query("select * from `download` where `type` = 'file' and `id` = '" . $file . "' LIMIT 1");
if ($stmt->rowCount()) {
    $adrfile = $stmt->fetch();
    if (!is_file($adrfile['adres'] . '/' . $adrfile['name'])) {
        $error = true;
    }
} else {
    $error = true;
}
if ($error) {
    require_once ("../incfiles/head.php");
    echo "ERROR<br/><a href='?'>" . $lng['back'] . "</a><br/>";
    require_once ('../incfiles/end.php');
    exit;
}
$zip = new ZipArchive();
$f = (int) $_GET['f'];
if ($zip->open($adrfile['adres'] . '/' . $adrfile['name']) !== true) {
    require_once ('../incfiles/head.php');
    echo 'Ошибка: не удалось открыть архив';
    require_once ('../incfiles/end.php');
    exit;
}

$entry = $f < $zip->numFiles ? $zip->statIndex($f) : false;
if ($entry === false) {
    $zip->close();
    require_once ('../incfiles/head.php');
    echo 'Не выбран файл из архива';
    require_once ('../incfiles/end.php');
    exit;
}

$path = str_replace('\\', '/', $entry['name']);
$slash = strrpos($path, '/');
$fname = $slash === false ? $path : (string) substr($path, $slash + 1);
$tfl = strtolower(functions::format($fname));
$df = array("asp", "aspx", "shtml", "htd", "php", "php3", "php4", "php5", "phtml", "htt", "cfm", "tpl", "dtd", "hta", "pl", "js", "jsp");
if ($fname !== '' && $fname !== '.' && $fname !== '..' && !preg_match('/[\x00-\x1f\x7f]/', $fname) && !in_array($tfl, $df)) {
    $content = $zip->getFromIndex($f);
    $zip->close();
    if ($content !== false) {
        $FileName = "$filesroot/arctemp/$fname";
        $fid = @fopen($FileName, "wb");
        $written = false;
        if ($fid) {
            if (flock($fid, LOCK_EX)) {
                $written = fwrite($fid, $content);
                flock($fid, LOCK_UN);
            }
            fclose($fid);
        }
        if ($written === strlen($content) && is_file($FileName)) {
            header("location: $filesroot/arctemp/" . rawurlencode($fname));
            exit;
        }
    }
} else {
    $zip->close();
}
require_once ('../incfiles/head.php');
echo 'Ошибка: не удалось извлечь файл из архива';
require_once ('../incfiles/end.php');
