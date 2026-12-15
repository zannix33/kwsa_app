<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SimpleBillingExcelExport
{
    public function __construct(private readonly array $viewData) {}

    public function download(string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $usedNames = [];
        $areas = collect($this->viewData['areas'] ?? []);
        abort_if($areas->isEmpty(), 404, 'There is no Simple Style Billing data to export.');

        foreach ($areas->values() as $index => $area) {
            $sheet = $index === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $baseName = trim(($area['area_name'] ?? 'Area') . ' ' . ($area['company_name'] ?? ''));
            $baseName = str_replace(['\\', '/', '?', '*', '[', ']', ':'], '-', $baseName) ?: 'Simple Billing';
            $baseName = mb_substr($baseName, 0, 31);
            $name = $baseName; $suffix = 2;
            while (isset($usedNames[$name])) {
                $ending = '-' . $suffix++;
                $name = mb_substr($baseName, 0, 31 - mb_strlen($ending)) . $ending;
            }
            $usedNames[$name] = true;
            $sheet->setTitle($name);

            $period = $this->viewData['period'] ?? null;
            $rows = collect($area['branches'] ?? [])->flatMap(function ($branch) {
                return collect($branch['guards'] ?? [])->map(fn ($guard) => ['branch' => $branch, 'guard' => $guard]);
            })->values();
            $headers = [
                'Branch','Guard','Regular Days','Regular Day Amount','Regular OT Hours','Regular OT Amount',
                'Legal Holiday Days','Legal Holiday Amount','Legal Holiday OT Hours','Legal Holiday OT Amount',
                'Special Holiday Days','Special Holiday Amount','Special Holiday OT Hours','Special Holiday OT Amount',
                'Sunday (WOD) Days','Sunday (WOD) Amount','Sunday (WOD) OT Hours','Sunday (WOD) OT Amount',
                'Daily Rate (Reference)','13th Month','5-Day Incentive','Uniform Allowance','SSS','PhilHealth','HDMF','ECC','Retirement',
                'Additional Post','Night Differential Hours','Night Differential Amount','Late / Undertime','Allowances','Subtotal','Agency Fee','Gross Billing','Penalties','Net Payable'
            ];
            $lastCol = Coordinate::stringFromColumnIndex(count($headers));
            $sheet->setCellValue('A1', 'KINGWIZARD SECURITY AGENCY — SIMPLE STYLE BILLING');
            $sheet->mergeCells('A1:'.$lastCol.'1');
            $sheet->setCellValue('A2', 'Client'); $sheet->setCellValue('B2', $area['client_name'] ?? '');
            $sheet->setCellValue('D2', 'Company'); $sheet->setCellValue('E2', $area['company_name'] ?? '');
            $sheet->setCellValue('A3', 'Area'); $sheet->setCellValue('B3', $area['area_name'] ?? '');
            $sheet->setCellValue('D3', 'Payroll Period');
            $sheet->setCellValue('E3', data_get($period, 'name', ''));
            $sheet->setCellValue('G2', 'Agency Fee'); $sheet->setCellValue('H2', (float)($area['agency_fee_percentage'] ?? 0) / 100);
            $sheet->getStyle('H2')->getNumberFormat()->setFormatCode('0.00%');
            $sheet->setCellValue('G3', 'Retirement'); $sheet->setCellValue('H3', !empty($area['include_retirement_contribution']) ? 'Included' : 'Excluded');

            $headerRow = 5;
            foreach ($headers as $column => $header) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($column + 1) . $headerRow, $header);
            }
            $rowNumber = $headerRow + 1;
            foreach ($rows as $row) {
                $branch = $row['branch']; $guard = $row['guard']; $v = $guard['billing'] ?? []; $b = $v['benefit_components'] ?? [];
                $d = $v['simple_breakdown'] ?? [];
                $values = [
                    $branch['branch_name'] ?? 'Individual Posts', $guard['guard_name'] ?? '',
                    (int)($d['regular_days'] ?? 0), (float)($d['regular_pay'] ?? 0),
                    (float)($d['regular_ot_hours'] ?? 0), (float)($d['regular_ot_amount'] ?? 0),
                    (int)($d['legal_holiday_days'] ?? 0), (float)($d['legal_holiday_pay'] ?? 0),
                    (float)($d['legal_holiday_ot_hours'] ?? 0), (float)($d['legal_holiday_ot_amount'] ?? 0),
                    (int)($d['special_holiday_days'] ?? 0), (float)($d['special_holiday_pay'] ?? 0),
                    (float)($d['special_holiday_ot_hours'] ?? 0), (float)($d['special_holiday_ot_amount'] ?? 0),
                    (int)($d['sunday_special_days'] ?? 0), (float)($d['sunday_special_pay'] ?? 0),
                    (float)($d['sunday_special_ot_hours'] ?? 0), (float)($d['sunday_special_ot_amount'] ?? 0),
                    (float)($guard['billing_daily_rate'] ?? 0),
                    (float)($b['thirteenth_month_pay'] ?? 0), (float)($b['five_day_incentive'] ?? 0),
                    (float)($b['uniform_allowance'] ?? 0), (float)($b['sss_premium'] ?? 0),
                    (float)($b['philhealth'] ?? 0), (float)($b['pagibig'] ?? 0), (float)($b['ecc_contribution'] ?? 0),
                    (float)($b['retirement_contribution'] ?? 0), (float)($v['additional_post_amount'] ?? 0),
                    (float)($v['night_differential_hours'] ?? 0), (float)($v['night_differential_amount'] ?? 0),
                    (float)($v['deductions'] ?? 0), (float)($v['allowances'] ?? 0),
                    (float)($v['before_fee'] ?? 0), (float)($v['agency_fee'] ?? 0),
                    (float)($v['gross'] ?? 0), (float)($v['penalty_amount'] ?? 0), (float)($v['net_payable'] ?? 0),
                ];
                foreach ($values as $column => $value) {
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($column + 1) . $rowNumber, $value);
                }
                $rowNumber++;
            }
            $totalRow = $rowNumber;
            $sheet->setCellValue("A{$totalRow}", 'TOTAL');
            foreach (range(3, count($headers)) as $column) {
                $letter = Coordinate::stringFromColumnIndex($column);
                $sheet->setCellValue("{$letter}{$totalRow}", $rows->isNotEmpty() ? "=SUM({$letter}" . ($headerRow + 1) . ":{$letter}" . ($totalRow - 1) . ")" : 0);
            }
            $sheet->getStyle('A1:'.$lastCol.'1')->getFont()->setBold(true)->setSize(14);
            $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE8EDF3');
            $sheet->getStyle("A{$totalRow}:{$lastCol}{$totalRow}")->getFont()->setBold(true);
            $sheet->getStyle("C" . ($headerRow + 1) . ":{$lastCol}{$totalRow}")->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle("A1:{$lastCol}{$totalRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            foreach (range('A', $lastCol) as $column) $sheet->getColumnDimension($column)->setAutoSize(true);
            $sheet->freezePane('A6');
            $sheet->setAutoFilter("A{$headerRow}:{$lastCol}{$totalRow}");
        }

        $spreadsheet->setActiveSheetIndex(0);
        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
        ]);
    }
}
