<?php
require __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Create new Spreadsheet object
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set headers
$headers = ['user_id', 'full_name', 'email', 'phone', 'password', 'programme_id', 'intake'];
$sheet->fromArray($headers, null, 'A1');

// Set sample data
$sampleData = [
    ['23149328', 'John Doe', 'john@example.com', '0123456789', '123456', 'DIIT', '202404'],
    ['24000052', 'Jane Smith', 'jane@example.com', '0123456788', '123456', 'DIIT', '202404']
];
$sheet->fromArray($sampleData, null, 'A2');

// Set column widths
$sheet->getColumnDimension('A')->setWidth(15); // user_id
$sheet->getColumnDimension('B')->setWidth(20); // full_name
$sheet->getColumnDimension('C')->setWidth(25); // email
$sheet->getColumnDimension('D')->setWidth(15); // phone
$sheet->getColumnDimension('E')->setWidth(15); // password
$sheet->getColumnDimension('F')->setWidth(15); // programme_id
$sheet->getColumnDimension('G')->setWidth(15); // intake

// Format header row
$headerStyle = [
    'font' => ['bold' => true],
    'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
    'borders' => ['bottom' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_MEDIUM]]
];
$sheet->getStyle('A1:G1')->applyFromArray($headerStyle);

// Set output headers
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="student_template.xlsx"');
header('Cache-Control: max-age=0');

// Create Xlsx writer and output to browser
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;