<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EventBillingExport
{
    public function __construct(private array $data) {}

    public function download(string $filename)
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Event Billing');
        $sheet->mergeCells('A1:D1');
        $sheet->setCellValue('A1', 'KINGWIZARD SECURITY AGENCY');
        $sheet->mergeCells('A2:D2');
        $sheet->setCellValue('A2', '2nd Flr. Cebuana Bldg. Metropolitan Ave. cor. Don Chino Roces, Makati City');
        $sheet->mergeCells('A3:D3');
        $sheet->setCellValue('A3', 'STATEMENT OF SECURITY SERVICES');
        $period = $this->data['period'];
        $sheet->setCellValue('A5', 'Period covered:');
        $sheet->setCellValue('B5', date('F d', strtotime($period->date_from)) . ' - ' . date('d, Y', strtotime($period->date_to)));

        $row = 7;
        foreach ($this->data['events'] as $event) {
            $sheet->setCellValue("A{$row}", 'Client:'); $sheet->setCellValue("B{$row}", $event['company_name']); $row++;
            $sheet->setCellValue("A{$row}", 'Location:'); $sheet->setCellValue("B{$row}", $event['location']); $row++;
            $sheet->setCellValue("A{$row}", 'Event:'); $sheet->setCellValue("B{$row}", $event['event_name']); $row++;
            $row++;
            $sheet->fromArray([['DATE', 'NO. OF SECURITY PERSONNEL', 'RATE / DAY', 'TOTAL AMOUNT']], null, "A{$row}");
            $headerRow = $row++;
            foreach ($event['days'] as $day) {
                $sheet->fromArray([[date('d-M-y', strtotime($day['date'])), $day['personnel_count'], $day['billing_rate'], $day['total_amount']]], null, "A{$row}");
                $row++;
            }
            $sheet->setCellValue("A{$row}", 'TOTAL');
            $sheet->setCellValue("B{$row}", $event['total_personnel_days']);
            $sheet->setCellValue("D{$row}", $event['gross']);
            $totalRow = $row++;
            $sheet->setCellValue("C{$row}", 'EWT (2%):'); $sheet->setCellValue("D{$row}", $event['ewt']); $row++;
            $sheet->setCellValue("C{$row}", 'NET PAY:'); $sheet->setCellValue("D{$row}", $event['net_pay']); $row += 2;
            $sheet->getStyle("A{$headerRow}:D{$headerRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$headerRow}:D{$headerRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9EAF7');
            $sheet->getStyle("A{$totalRow}:D{$totalRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$headerRow}:D" . ($row - 3))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }
        $sheet->getStyle('A1:D3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1:D1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A3:D3')->getFont()->setBold(true);
        $sheet->getStyle('C:C')->getNumberFormat()->setFormatCode('₱#,##0.00');
        $sheet->getStyle('D:D')->getNumberFormat()->setFormatCode('₱#,##0.00');
        foreach (['A'=>18,'B'=>32,'C'=>22,'D'=>22] as $col=>$width) $sheet->getColumnDimension($col)->setWidth($width);
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_PORTRAIT)->setFitToWidth(1)->setFitToHeight(0);
        $book->getProperties()->setCreator('Kingwizard Security Agency')->setTitle('Event Billing Statement');

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, $filename, ['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
