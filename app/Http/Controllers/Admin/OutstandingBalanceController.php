<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Support\OutstandingBalanceReport;
use App\Support\TableCollectionSort;
use App\Support\TableSort;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Js;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OutstandingBalanceController extends Controller
{
    public function index(Request $request, OutstandingBalanceReport $report): View|StreamedResponse
    {
        $this->authorize('viewAny', Invoice::class);

        $filters = $this->validatedFilters($request);
        $result = $report->build($filters);
        $tableSort = TableSort::fromRequest(
            $request,
            ['class_name', 'generated', 'collected', 'outstanding', 'collection_rate'],
            'class_name',
        );
        $classBreakdown = TableCollectionSort::by(
            collect($result['class_breakdown']),
            $tableSort['direction'],
            fn (array $row): string => (string) ($row[$tableSort['sort']] ?? ''),
        );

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
            'classBreakdown' => $classBreakdown,
            'sort' => $tableSort['sort'],
            'direction' => $tableSort['direction'],
            'thisMonth' => $result['this_month'],
            'risk' => $result['risk'],
            'mix' => $result['mix'],
            'forecast' => $result['forecast'],
            'chartData' => Js::from($result['charts']),
            'academicYears' => AcademicYear::query()->orderByDesc('name')->get(),
            'schoolClasses' => SchoolClass::query()->orderBy('sort_order')->get(),
            'learners' => Learner::query()->orderBy('surname')->orderBy('first_names')->get(),
        ]);
    }

    /**
     * @return array{month: string|null, academic_year_id: int|null, school_class_id: int|null, learner_id: int|null, student_number: string|null}
     */
    protected function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'learner_id' => ['nullable', 'integer', 'exists:learners,id'],
            'student_number' => ['nullable', 'string', 'max:50'],
            'export' => ['nullable', 'boolean'],
        ]);

        return [
            'month' => $validated['month'] ?? null,
            'academic_year_id' => isset($validated['academic_year_id']) ? (int) $validated['academic_year_id'] : null,
            'school_class_id' => isset($validated['school_class_id']) ? (int) $validated['school_class_id'] : null,
            'learner_id' => isset($validated['learner_id']) ? (int) $validated['learner_id'] : null,
            'student_number' => filled($validated['student_number'] ?? null) ? (string) $validated['student_number'] : null,
        ];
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
