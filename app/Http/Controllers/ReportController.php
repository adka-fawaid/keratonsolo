<?php

namespace App\Http\Controllers;

use App\Services\FinancialReportService;
use App\Services\XlsxWriter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    private const REPORTS = [
        'penjualan' => 'Laporan penjualan',
        'sinuhun' => 'Setoran Sinuhun',
        'sasono' => 'Setoran Sasono Wilopo',
        'kgph' => 'Setoran KGPH',
    ];

    public function index(Request $request, string $type, FinancialReportService $reports): View
    {
        abort_unless(isset(self::REPORTS[$type]), 404);
        [$from, $to] = $this->period($request);
        $report = $reports->forPeriod($from, $to);
        $rows = $this->rows($report['days'], $type);
        $totals = $this->totals($rows);
        $page = LengthAwarePaginator::resolveCurrentPage();
        $paged = new LengthAwarePaginator($rows->forPage($page, 35)->values(), $rows->count(), 35, $page, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);

        return view('reports.index', ['title' => self::REPORTS[$type], 'type' => $type, 'rows' => $paged, 'allRows' => $rows, 'totals' => $totals, 'from' => $from, 'to' => $to]);
    }

    public function export(Request $request, string $type, FinancialReportService $reports, XlsxWriter $writer): Response
    {
        abort_unless(isset(self::REPORTS[$type]), 404);
        [$from, $to] = $this->period($request);
        $rows = $this->rows($reports->forPeriod($from, $to)['days'], $type);
        $headers = array_keys($rows->first() ?? ['Tanggal' => '']);
        $totals = $this->totals($rows);
        $filename = 'keraton-'.$type.'-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx';

        return response($writer->write(self::REPORTS[$type], $headers, $rows->all(), $totals), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /** @param Collection<int, array<string, int|string>> $rows
     * @return array<string, int>
     */
    private function totals(Collection $rows): array
    {
        $totals = array_fill_keys(array_keys($rows->first() ?? ['Tanggal' => '']), 0);
        foreach ($rows as $row) {
            foreach ($row as $header => $value) {
                if (is_int($value) || is_float($value)) {
                    $totals[$header] += $value;
                }
            }
        }

        return $totals;
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    private function period(Request $request): array
    {
        $filters = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d']]);
        $from = isset($filters['from']) ? CarbonImmutable::parse($filters['from']) : CarbonImmutable::now()->startOfMonth();
        $to = isset($filters['to']) ? CarbonImmutable::parse($filters['to']) : CarbonImmutable::now()->endOfMonth();
        abort_if($from->gt($to), 422, 'Rentang tanggal tidak valid.');

        return [$from, $to];
    }

    /** @param Collection<int, array<string, mixed>> $days
     * @return Collection<int, array<string, int|string>>
     */
    private function rows(Collection $days, string $type): Collection
    {
        return $days->map(function (array $day) use ($type): array {
            $m = $day['metrics'];
            $date = $day['date']->format('Y-m-d');

            return match ($type) {
                'sinuhun' => ['Tanggal' => $date, 'Jumlah domestik' => $m['domestic_quantity'], 'Nominal setoran' => $m['sinuhun_amount'], 'Pajak' => $m['sinuhun_tax'], 'Setelah pajak' => $m['sinuhun_after_tax']],
                'sasono' => [
                    'Tanggal' => $date, 'Domestik' => $m['domestic_quantity'], 'Nominal domestik' => $m['sasono_domestic_amount'], 'Pajak domestik' => $m['sasono_domestic_tax'], 'Setelah pajak domestik' => $m['sasono_domestic_after_tax'],
                    'Pelajar' => $m['student_quantity'], 'Nominal pelajar' => $m['sasono_student_amount'], 'Pajak pelajar' => $m['sasono_student_tax'], 'Setelah pajak pelajar' => $m['sasono_student_after_tax'],
                    'Asing' => $m['foreign_quantity'], 'Nominal asing' => $m['sasono_foreign_amount'], 'Kamera' => $m['camera_quantity'], 'Nominal kamera' => $m['sasono_camera_amount'],
                ],
                'kgph' => [
                    'Tanggal' => $date, 'Jumlah guide domestik/pelajar' => $m['domestic_student_quantity'], 'Nominal guide' => $m['guide_taxable_amount'], 'Pajak' => $m['guide_tax'], 'Setelah pajak' => $m['guide_after_tax'],
                    'Jumlah guide asing' => $m['foreign_quantity'], 'Total jumlah guide' => $m['guide_count'], 'Nominal keseluruhan guide' => $m['guide_amount'], 'Guide fee' => $m['guide_fee'], 'Uang makan' => $m['lunch'], 'Setoran nett' => $m['kgph_net_deposit'],
                ],
                default => [
                    'Tanggal' => $date, 'Jumlah domestik' => $m['domestic_quantity'], 'Nominal domestik' => $m['domestic_amount'], 'Jumlah pelajar' => $m['student_quantity'], 'Nominal pelajar' => $m['student_amount'],
                    'Total domestik/pelajar' => $m['domestic_student_amount'], 'Pajak' => $m['tax'], 'Setelah pajak' => $m['after_tax'], 'Jumlah asing' => $m['foreign_quantity'], 'Nominal asing' => $m['foreign_amount'],
                    'Jumlah kamera' => $m['camera_quantity'], 'Nominal kamera' => $m['camera_amount'], 'Jumlah guide' => $m['guide_count'], 'Nominal guide' => $m['guide_amount'], 'Guide fee' => $m['guide_fee'], 'Uang makan' => $m['lunch'],
                    'Nett income 1' => $m['nett_income_1'], 'Nett income 2' => $m['nett_income_2'],
                ],
            };
        });
    }
}
