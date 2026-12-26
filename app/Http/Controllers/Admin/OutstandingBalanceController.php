<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Support\OutstandingBalanceReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OutstandingBalanceController extends Controller
{
    public function index(Request $request, OutstandingBalanceReport $report): View|StreamedResponse
    {
        $this->authorize('viewAny', Invoice::class);

        $filters = $this->validatedFilters($request);
        $result = $report->build($filters);

        if ($request->boolean('export')) {
            return $this->csv($report->csvRows($result['outstanding_rows']));
        }

        return view('admin.outstanding.index', [
            'month' => $result['month'],
            'monthLabel' => CarbonImmutable::createFromFormat('Y-m-d', $result['month'].'-01')->format('F Y'),
            'asOf' => $result['as_of'],
            'school' => $result['school'],
            'classSummary' => $result['class_summary'],
            'learnerSummaries' => $result['learner_summaries'],
            'classBreakdown' => $result['class_breakdown'],
            'outstandingRows' => $this->paginate($result['outstanding_rows'], $request),
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
            'schoolClasses' => SchoolClass::query()->orderBy('sort_order')->get(),
            'learners' => Learner::query()->orderBy('surname')->orderBy('first_names')->get(),
        ]);
    }

    /**
     * @return array{month: string|null, academic_year_id: int|null, school_class_id: int|null, learner_id: int|null}
     */
    protected function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'learner_id' => ['nullable', 'integer', 'exists:learners,id'],
            'export' => ['nullable', 'boolean'],
        ]);

        return [
            'month' => $validated['month'] ?? null,
            'academic_year_id' => isset($validated['academic_year_id']) ? (int) $validated['academic_year_id'] : null,
            'school_class_id' => isset($validated['school_class_id']) ? (int) $validated['school_class_id'] : null,
            'learner_id' => isset($validated['learner_id']) ? (int) $validated['learner_id'] : null,
        ];
    }

    /**
     * @param  Collection<int, array{invoice_id: int, learner_id: int, learner_name: string, class_name: string, description: string, amount: string, paid: string, due: string, overdue: bool}>  $rows
     * @return LengthAwarePaginator<int, array{invoice_id: int, learner_id: int, learner_name: string, class_name: string, description: string, amount: string, paid: string, due: string, overdue: bool}>
     */
    protected function paginate(Collection $rows, Request $request): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 15;

        return (new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url()],
        ))->withQueryString();
    }

    /**
     * @param  Collection<int, array<string, string>>  $rows
     */
    protected function csv(Collection $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            $headers = $rows->first() ? array_keys($rows->first()) : ['No records'];
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, array_values($row));
            }

            fclose($handle);
        }, 'outstanding-balances.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
