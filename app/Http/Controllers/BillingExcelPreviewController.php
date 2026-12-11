<?php

namespace App\Http\Controllers;

use App\Exports\BillingExcelPreviewExport;
use App\Exports\CebuanaBillingExcelExport;
use App\Exports\SimpleBillingExcelExport;
use App\Models\Company;
use App\Models\Billing;
use App\Services\Billing\BillingHistoricalSnapshotService;
use App\Models\PayrollPeriod;
use App\Services\Billing\BillingExcelPreviewService;
use Illuminate\Http\Request;

class BillingExcelPreviewController extends Controller
{
    public function show(Request $request, PayrollPeriod $period, BillingExcelPreviewService $preview)
    {
        $viewData = $this->buildViewData($request, $period, $preview);
        $viewData['isExcelExport'] = false;
        $isSimple = collect($viewData['areas'])->isNotEmpty()
            && collect($viewData['areas'])->every(fn ($area) => ($area['billing_style'] ?? 'contract_based') === 'simple');
        $isCebuana = collect($viewData['areas'])->isNotEmpty()
            && collect($viewData['areas'])->every(fn ($area) => ($area['billing_style'] ?? 'contract_based') === 'cebuana');

        $isProvincial = !$isSimple && collect($viewData['areas'])->isNotEmpty()
            && collect($viewData['areas'])->every(fn ($area) => strtoupper($area['region_type'] ?? 'NCR') === 'PROVINCIAL');

        return view(
            $isSimple ? 'pages.billing.simple-excel-preview' : ($isCebuana ? 'pages.billing.cebuana-excel-preview' : ($isProvincial ? 'pages.billing.provincial-excel-preview' : 'pages.billing.excel-preview')),
            $viewData
        );
    }

    public function export(Request $request, PayrollPeriod $period, BillingExcelPreviewService $preview)
    {
        $viewData = $this->buildViewData($request, $period, $preview);
        $viewData['isExcelExport'] = true;

        $isSimple = collect($viewData['areas'])->isNotEmpty()
            && collect($viewData['areas'])->every(fn ($area) => ($area['billing_style'] ?? 'contract_based') === 'simple');
        $isCebuana = collect($viewData['areas'])->isNotEmpty()
            && collect($viewData['areas'])->every(fn ($area) => ($area['billing_style'] ?? 'contract_based') === 'cebuana');
        $periodName = $viewData['data']['name'] ?? ('period-' . $period->id);
        $safePeriodName = preg_replace('/[^A-Za-z0-9_-]+/', '-', $periodName);
        $filename = 'Kingwizard-Billing-' . trim($safePeriodName, '-') . '.xlsx';

        $isProvincial = !$isSimple && collect($viewData['areas'])->isNotEmpty()
            && collect($viewData['areas'])->every(fn ($area) => strtoupper($area['region_type'] ?? 'NCR') === 'PROVINCIAL');

        if ($isCebuana) {
            return (new CebuanaBillingExcelExport($viewData))->download(str_replace('Kingwizard-Billing-', 'Kingwizard-Cebuana-Billing-', $filename));
        }

        if ($isSimple) {
            return (new SimpleBillingExcelExport($viewData))->download(str_replace('Kingwizard-Billing-', 'Kingwizard-Simple-Billing-', $filename));
        }

        return $isProvincial
            ? (new BillingExcelPreviewExport($viewData, true))->download(str_replace('Kingwizard-Billing-', 'Kingwizard-Provincial-Billing-', $filename))
            : (new BillingExcelPreviewExport($viewData))->download($filename);
    }


    public function showHistorical(Billing $billing, BillingHistoricalSnapshotService $snapshots)
    {
        $viewData = $snapshots->build($billing);
        $viewData['isExcelExport'] = false;
        $isSimple = ($viewData['areas'][0]['billing_style'] ?? 'contract_based') === 'simple';
        $isCebuana = ($viewData['areas'][0]['billing_style'] ?? 'contract_based') === 'cebuana';
        $isProvincial = !$isSimple && strtoupper($viewData['areas'][0]['region_type'] ?? 'NCR') === 'PROVINCIAL';
        $viewData['isHistoricalSnapshot'] = true;

        return view(
            $isSimple ? 'pages.billing.simple-excel-preview' : ($isCebuana ? 'pages.billing.cebuana-excel-preview' : ($isProvincial ? 'pages.billing.provincial-excel-preview' : 'pages.billing.excel-preview')),
            $viewData
        );
    }

    public function exportHistorical(Billing $billing, BillingHistoricalSnapshotService $snapshots)
    {
        $viewData = $snapshots->build($billing);
        $viewData['isExcelExport'] = true;
        $periodName = data_get($viewData['data'], 'period.name', 'historical-billing-'.$billing->id);
        $safePeriodName = preg_replace('/[^A-Za-z0-9_-]+/', '-', $periodName);
        $filename = 'Kingwizard-Historical-Billing-' . trim($safePeriodName, '-') . '.xlsx';
        $style = $viewData['areas'][0]['billing_style'] ?? 'contract_based';
        $provincial = strtoupper($viewData['areas'][0]['region_type'] ?? 'NCR') === 'PROVINCIAL';

        if ($style === 'cebuana') {
            return (new CebuanaBillingExcelExport($viewData))->download(str_replace('Historical-Billing-', 'Historical-Cebuana-Billing-', $filename));
        }

        if ($style === 'simple') {
            return (new SimpleBillingExcelExport($viewData))->download($filename);
        }

        return (new BillingExcelPreviewExport($viewData, $provincial))->download($filename);
    }

    private function buildViewData(Request $request, PayrollPeriod $period, BillingExcelPreviewService $preview): array
    {
        $data = $preview->build($period);
        $areaId = $request->query('area_id');
        $companyId = $request->query('company_id');
        $branchId = $request->query('branch_id');

        $areas = collect($data['areas'])->map(function ($area) use ($companyId, $branchId) {
            $area['branches'] = array_values($area['branches'] ?? []);
            $area['events'] = array_values($area['events'] ?? []);

            if ($companyId !== null) {
                $area['branches'] = array_values(array_filter($area['branches'], function ($branch) use ($companyId) {
                    return (string) ($branch['company_id'] ?? '') === (string) $companyId;
                }));
                $area['events'] = array_values(array_filter($area['events'], function ($event) use ($companyId) {
                    return (string) ($event['company_id'] ?? '') === (string) $companyId;
                }));
            }

            if ($branchId !== null) {
                $area['branches'] = array_values(array_filter($area['branches'], function ($branch) use ($branchId) {
                    return (string) ($branch['branch_id'] ?? '') === (string) $branchId;
                }));
                $area['events'] = array_values(array_filter($area['events'], function ($event) use ($branchId) {
                    return (string) ($event['branch_id'] ?? '') === (string) $branchId;
                }));
            }

            return $area;
        })->filter(function ($area) {
            // Event-only areas are billable too; do not discard them just because
            // they have no ordinary branch rows.
            return !empty($area['branches']) || !empty($area['events']);
        });

        if ($areaId !== null) {
            $areas = $areas->filter(function ($area) use ($areaId) {
                return (string) $area['area_id'] === (string) $areaId;
            });

            abort_if($areas->isEmpty(), 404, 'No billable company/area combination for this payroll period.');
        }

        $company = $companyId ? Company::findOrFail($companyId) : null;
        $companyIds = collect($areas)->flatMap(function ($area) {
            return collect($area['branches'])->pluck('company_id')
                ->merge(collect($area['events'])->pluck('company_id'));
        })->filter()->unique()->values();

        $companies = Company::whereIn('id', $companyIds)->get()->keyBy('id');

        return compact('data', 'areas', 'period', 'company', 'companies');
    }
}
