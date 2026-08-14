<?php
require 'includes/library/vendor/autoload.php';
$path = 'sample-import-files/standard-template-demo.xls';
if (!file_exists($path)) {
    echo "MISSING\n";
    exit;
}
$book = PhpOffice\PhpSpreadsheet\IOFactory::load($path);
$sheet = $book->getSheet(0);
$highest = $sheet->getHighestColumn();
function colToIndex($col) {
    $index = 0;
    foreach (str_split($col) as $c) {
        $index = $index * 26 + ord($c) - 64;
    }
    return $index;
}
$max = colToIndex($highest);
for ($i = 1; $i <= $max; $i++) {
    echo $sheet->getCellByColumnAndRow($i, 1)->getValue() . '|';
}
echo "\n";
for ($i = 1; $i <= $max; $i++) {
    echo $sheet->getCellByColumnAndRow($i, 2)->getValue() . '|';
}
echo "\n";
