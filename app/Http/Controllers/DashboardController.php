<?php

namespace App\Http\Controllers;

use App\Services\FinancialReportService;
use App\Services\ReportWorkbookTemplate;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, FinancialReportService $reports): View
    {
        return view('dashboard.index', $this->viewData($request, $reports));
    }

    public function live(Request $request, FinancialReportService $reports): string
    {
        return view('dashboard.index', $this->viewData($request, $reports))->fragment('dashboard-live');
    }

    public function export(Request $request, FinancialReportService $reports, ReportWorkbookTemplate $workbook): Response
    {
        $filters = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d'],
        ]);
        $from = CarbonImmutable::parse($filters['from']);
        $to = CarbonImmutable::parse($filters['to']);
        abort_if($from->gt($to), 422, 'Rentang tanggal tidak valid.');

        $content = $workbook->write($reports->forPeriod($from, $to)['days'], $from, $to);
        $filename = 'keraton-semua-laporan-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx';

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /** @return array{report: array<string, mixed>, dailyRows: LengthAwarePaginator, from: CarbonImmutable, to: CarbonImmutable} */
    private function viewData(Request $request, FinancialReportService $reports): array
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'daily_page' => ['nullable', 'integer', 'min:1'],
        ]);
        $start = isset($filters['from']) ? CarbonImmutable::parse($filters['from']) : CarbonImmutable::now()->startOfMonth();
        $end = isset($filters['to']) ? CarbonImmutable::parse($filters['to']) : CarbonImmutable::now()->endOfMonth();
        abort_if($start->gt($end), 422, 'Rentang tanggal tidak valid.');

        $report = $reports->forPeriod($start, $end);
        $currentPage = (int) ($filters['daily_page'] ?? 1);
        $dailyRows = new LengthAwarePaginator(
            $report['days']->forPage($currentPage, 35)->values(),
            $report['days']->count(),
            35,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query(), 'pageName' => 'daily_page'],
        );

        return ['report' => $report, 'dailyRows' => $dailyRows, 'from' => $start, 'to' => $end];
    }
}
