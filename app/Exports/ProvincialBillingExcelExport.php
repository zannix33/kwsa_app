<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProvincialBillingExcelExport
{
    private const CATEGORIES = [
        'Branch Guards' => 'branch',
        'Area Supervisors' => 'Area Supervisor',
        'Security Officers' => 'Security Officer',
        'Roving Guards' => 'Roving Guard',
    ];

    public function __construct(private readonly array $viewData)
    {
    }

    public function download(string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $usedNames = [];
        $firstSheetAvailable = true;

        foreach (($this->viewData['areas'] ?? []) as $area) {
            $rows = $this->flattenGuards($area);
            foreach (self::CATEGORIES as $label => $category) {
                $sheet = $firstSheetAvailable ? $spreadsheet->getSheet(0) : $spreadsheet->createSheet();
                $firstSheetAvailable = false;
                $sheet->setTitle($this->uniqueTitle($this->sheetBase($area, $label), $usedNames));
                $this->populateCategorySheet($sheet, $area, $label, $category, $rows);
            }

            $summary = $spreadsheet->createSheet();
            $summary->setTitle($this->uniqueTitle($this->sheetBase($area, 'Billing Summary'), $usedNames));
            $this->populateSummarySheet($summary, $area, $rows);
        }

        if ($spreadsheet->getSheetCount() === 0) {
            $spreadsheet->createSheet()->setTitle('Billing Summary');
        }
        $spreadsheet->setActiveSheetIndex(0);
        $spreadsheet->getProperties()
            ->setCreator('Kingwizard Security Agency')
            ->setTitle('Provincial Billing');

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->setPreCalculateFormulas(true);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
        ]);
    }

    private function flattenGuards(array $area): array
    {
        $rows = [];
        foreach (($area['branches'] ?? []) as $branch) {
            foreach (($branch['guards'] ?? []) as $guard) {
                $rows[] = ['branch' => $branch, 'guard' => $guard];
            }
        }
        return $rows;
    }

    private function belongsToCategory(array $guard, string $category): bool
    {
        $position = trim((string) ($guard['position_name'] ?? ''));
        if ($category === 'branch') {
            return !in_array($position, ['Area Supervisor', 'Security Officer', 'Roving Guard'], true);
        }
        return $position === $category;
    }

    private function populateCategorySheet($sheet, array $area, string $label, string $category, array $allRows): void
    {
        $sheet->setCellValue('A1', 'KINGWIZARD SECURITY AGENCY');
        $sheet->setCellValue('A2', 'PROVINCIAL BILLING — ' . strtoupper($label));
        $sheet->setCellValue('A3', 'Area: ' . ($area['area_name'] ?? ''));
        $sheet->setCellValue('A4', 'Company: ' . ($area['company_name'] ?? ''));
        $sheet->setCellValue('A5', 'Period: ' . ($this->periodLabel()));
        $headers = ['Branch / Post', 'Personnel', 'Position', 'Days', 'Daily Rate', 'Half-Month Rate', 'Additional Post', 'Regular OT', 'Special OT', 'Holiday OT', 'Regular ND', 'Special ND', 'Holiday ND', 'Deductions', 'Before Fee', 'Agency Fee', 'EWT', 'Retirement', 'Gross', 'Penalty', 'Net Payable'];
        foreach ($headers as $i => $header) {
            $sheet->setCellValueByColumnAndRow($i + 1, 7, $header);
        }

        $row = 8;
        $totals = array_fill_keys(['before_fee','agency_fee','ewt','retirement_half','gross','penalty_amount','net_payable'], 0.0);
        $count = 0;
        foreach ($allRows as $item) {
            $branch = $item['branch'];
            $guard = $item['guard'];
            if (!$this->belongsToCategory($guard, $category)) continue;
            $bill = $guard['billing'] ?? [];
            $values = [
                !empty($branch['is_individual_posts']) ? 'INDIVIDUAL POSTS' : ($branch['branch_name'] ?? ''),
                $guard['guard_name'] ?? '',
                $guard['position_name'] ?? '',
                (float) ($guard['attended_days'] ?? 0),
                (float) ($guard['billing_daily_rate'] ?? 0),
                (float) ($bill['half_month_rate'] ?? 0),
                (float) ($bill['additional_post_amount'] ?? 0),
                (float) ($bill['regular_ot'] ?? 0),
                (float) ($bill['special_ot'] ?? 0),
                (float) ($bill['holiday_ot'] ?? 0),
                (float) ($bill['regular_nd'] ?? 0),
                (float) ($bill['special_nd'] ?? 0),
                (float) ($bill['holiday_nd'] ?? 0),
                (float) ($bill['deductions'] ?? 0),
                (float) ($bill['before_fee'] ?? 0),
                (float) ($bill['agency_fee'] ?? 0),
                (float) ($bill['ewt'] ?? 0),
                (float) ($bill['retirement_half'] ?? 0),
                (float) ($bill['gross'] ?? 0),
                (float) ($bill['penalty_amount'] ?? 0),
                (float) ($bill['net_payable'] ?? 0),
            ];
            foreach ($values as $i => $value) $sheet->setCellValueByColumnAndRow($i + 1, $row, $value);
            foreach ($totals as $key => $_) $totals[$key] += (float) ($bill[$key] ?? 0);
            $row++;
            $count++;
        }

        $sheet->setCellValue("A{$row}", 'TOTAL');
        $sheet->setCellValue("B{$row}", $count . ' personnel');
        $totalColumns = ['O'=>'before_fee','P'=>'agency_fee','Q'=>'ewt','R'=>'retirement_half','S'=>'gross','T'=>'penalty_amount','U'=>'net_payable'];
        foreach ($totalColumns as $column => $key) $sheet->setCellValue("{$column}{$row}", round($totals[$key], 2));
        $this->styleSheet($sheet, count($headers), $row);
    }

    private function populateSummarySheet($sheet, array $area, array $rows): void
    {
        $sheet->setCellValue('A1', 'KINGWIZARD SECURITY AGENCY');
        $sheet->setCellValue('A2', 'PROVINCIAL BILLING SUMMARY');
        $sheet->setCellValue('A3', 'Area: ' . ($area['area_name'] ?? ''));
        $sheet->setCellValue('A4', 'Company: ' . ($area['company_name'] ?? ''));
        $sheet->setCellValue('A5', 'Period: ' . $this->periodLabel());
        $headers = ['Personnel Category', 'Personnel Count', 'Before Fee', 'Agency Fee', 'EWT', 'Retirement', 'Gross', 'Penalty', 'Net Payable'];
        foreach ($headers as $i => $header) $sheet->setCellValueByColumnAndRow($i + 1, 7, $header);

        $categories = [
            'Branch Guards' => 'branch',
            'Area Supervisors' => 'Area Supervisor',
            'Security Officers' => 'Security Officer',
            'Roving Guards' => 'Roving Guard',
        ];
        $row = 8;
        $grand = array_fill_keys(['before_fee','agency_fee','ewt','retirement_half','gross','penalty_amount','net_payable'], 0.0);
        foreach ($categories as $label => $category) {
            $count = 0;
            $totals = array_fill_keys(array_keys($grand), 0.0);
            foreach ($rows as $item) {
                $guard = $item['guard'];
                if (!$this->belongsToCategory($guard, $category)) continue;
                $count++;
                $bill = $guard['billing'] ?? [];
                foreach ($totals as $key => $_) $totals[$key] += (float) ($bill[$key] ?? 0);
            }
            $values = [$label, $count, round($totals['before_fee'],2), round($totals['agency_fee'],2), round($totals['ewt'],2), round($totals['retirement_half'],2), round($totals['gross'],2), round($totals['penalty_amount'],2), round($totals['net_payable'],2)];
            foreach ($values as $i => $value) $sheet->setCellValueByColumnAndRow($i + 1, $row, $value);
            foreach ($grand as $key => $_) $grand[$key] += $totals[$key];
            $row++;
        }
        $sheet->setCellValue("A{$row}", 'GRAND TOTAL');
        $sheet->setCellValue("B{$row}", count($rows));
        $columns = ['C'=>'before_fee','D'=>'agency_fee','E'=>'ewt','F'=>'retirement_half','G'=>'gross','H'=>'penalty_amount','I'=>'net_payable'];
        foreach ($columns as $column => $key) $sheet->setCellValue("{$column}{$row}", round($grand[$key], 2));
        $this->styleSheet($sheet, count($headers), $row);
    }

    private function styleSheet($sheet, int $columnCount, int $lastRow): void
    {
        $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnCount);
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->getStyle("A1:A2")->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle("A7:{$lastColumn}7")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A7:{$lastColumn}7")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('344563');
        $sheet->getStyle("A7:{$lastColumn}{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A{$lastRow}:{$lastColumn}{$lastRow}")->getFont()->setBold(true);
        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->freezePane('A8');
        $sheet->setAutoFilter("A7:{$lastColumn}" . max(7, $lastRow - 1));
        for ($col = 1; $col <= $columnCount; $col++) $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        $sheet->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);
        $sheet->setShowGridlines(false);
    }

    private function sheetBase(array $area, string $category): string
    {
        return trim(($area['area_name'] ?? 'Area') . ' ' . ($area['company_name'] ?? '') . ' ' . $category);
    }

    private function uniqueTitle(string $base, array &$used): string
    {
        $base = preg_replace('/[\\\\\/\?\*\[\]:]/', '-', $base) ?: 'Provincial Billing';
        $base = mb_substr($base, 0, 31);
        $title = $base;
        $suffix = 2;
        while (isset($used[$title])) {
            $ending = '-' . $suffix++;
            $title = mb_substr($base, 0, 31 - mb_strlen($ending)) . $ending;
        }
        $used[$title] = true;
        return $title;
    }

    private function periodLabel(): string
    {
        $period = $this->viewData['data']['period'] ?? [];
        if (!empty($period['date_from']) && !empty($period['date_to'])) {
            return date('M d, Y', strtotime($period['date_from'])) . ' - ' . date('M d, Y', strtotime($period['date_to']));
        }
        return (string) ($period['name'] ?? '');
    }
}
