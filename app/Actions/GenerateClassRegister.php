<?php

namespace App\Actions;

use App\Enums\Gender;
use App\Models\Application;
use App\Models\Learner;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\TermDate;
use App\Support\ClassRegisterWeeks;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

class GenerateClassRegister
{
    private const FirstLearnerRow = 5;

    private const MinimumDayColumnWidth = 2.8;

    /**
     * Build one class register Excel file and return its temporary path.
     */
    public function handle(
        SchoolClass $schoolClass,
        TermDate $termDate,
        int $teacherId,
        CarbonInterface $monday,
        int $weeks,
    ): string {
        $termDate->loadMissing('academicYear');
        $teacher = Teacher::query()->findOrFail($teacherId);
        $learners = $this->classLearners($schoolClass, $termDate);
        $fridays = ClassRegisterWeeks::fridays($monday, $weeks);

        $spreadsheet = IOFactory::load(resource_path('templates/class-register.xlsx'));
        $sheet = $this->classSheet($spreadsheet, $schoolClass);

        $sheet->setTitle(Str::limit($schoolClass->name, 31, ''));
        $this->writeHeader($sheet, $schoolClass, $termDate, $teacher);
        $this->writeWeeks($sheet, $fridays, $termDate);
        $this->writeLearners($sheet, $learners);
        $this->fitColumns($sheet, $learners);
        $this->drawWeekEndBorders($sheet);

        $path = tempnam(sys_get_temp_dir(), 'class-register-');

        if ($path === false) {
            throw new RuntimeException('The class register file could not be created.');
        }

        $xlsxPath = $path.'.xlsx';
        rename($path, $xlsxPath);

        (new Xlsx($spreadsheet))->save($xlsxPath);
        $spreadsheet->disconnectWorksheets();

        return $xlsxPath;
    }

    public function downloadName(SchoolClass $schoolClass, TermDate $termDate, CarbonInterface $monday): string
    {
        $className = Str::of($schoolClass->name)->replace(['/', '\\'], '-')->squish()->toString();
        $termName = Str::of($termDate->name)->replace(['/', '\\'], '-')->squish()->toString();

        return $className.'-'.$termName.'-'.$monday->toDateString().'-register.xlsx';
    }

    /**
     * Live learners in this class for the term year, boys first, then girls.
     *
     * @return Collection<int, Learner>
     */
    public function classLearners(SchoolClass $schoolClass, TermDate $termDate): Collection
    {
        return Application::query()
            ->active()
            ->where('school_class_id', $schoolClass->id)
            ->where('academic_year_id', $termDate->academic_year_id)
            ->with('learner')
            ->get()
            ->pluck('learner')
            ->filter(fn (?Learner $learner): bool => $learner instanceof Learner && filled($learner->student_number))
            ->sortBy(fn (Learner $learner): string => ($learner->gender === Gender::Female ? '1' : '0').'|'.$learner->student_number)
            ->values();
    }

    protected function classSheet(Spreadsheet $spreadsheet, SchoolClass $schoolClass): Worksheet
    {
        $sheetName = $this->templateSheetName($schoolClass);
        $sheet = $spreadsheet->getSheetByName($sheetName) ?? $spreadsheet->getSheet(0);

        foreach ($spreadsheet->getSheetNames() as $name) {
            if ($name === $sheet->getTitle()) {
                continue;
            }

            $otherSheet = $spreadsheet->getSheetByName($name);

            if ($otherSheet !== null) {
                $spreadsheet->removeSheetByIndex($spreadsheet->getIndex($otherSheet));
            }
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet->getActiveSheet();
    }

    protected function templateSheetName(SchoolClass $schoolClass): string
    {
        $name = Str::lower($schoolClass->name);

        return match (true) {
            str_contains($name, 'ecd') => 'ECD',
            str_contains($name, 'pre-primary') || str_contains($name, 'preprimary') => 'Preprimary',
            default => 'Nursery',
        };
    }

    protected function writeHeader(Worksheet $sheet, SchoolClass $schoolClass, TermDate $termDate, Teacher $teacher): void
    {
        $sheet->setCellValue('A2', 'ID');
        $sheet->setCellValue('B1', $this->registerClassName($schoolClass));
        $sheet->setCellValue('D1', 'REGISTER OF ATTENDANCE FOR THE TERM ENDING');
        $sheet->setCellValue('W1', Date::PHPToExcel($termDate->ends_on));
        $sheet->setCellValue('AD1', $teacher->full_name);
    }

    protected function registerClassName(SchoolClass $schoolClass): string
    {
        return match ($this->templateSheetName($schoolClass)) {
            'ECD' => 'ECD',
            'Preprimary' => 'PREPRIMARY',
            default => 'NURSERY',
        };
    }

    /**
     * @param  list<CarbonInterface>  $fridays
     */
    protected function writeWeeks(Worksheet $sheet, array $fridays, TermDate $termDate): void
    {
        $fridayCells = ['E3', 'K3', 'Q3', 'W3', 'AC3'];

        foreach ($fridayCells as $index => $cell) {
            if (isset($fridays[$index])) {
                $sheet->setCellValue($cell, Date::PHPToExcel($fridays[$index]));
            } else {
                $sheet->setCellValue($cell, null);
            }
        }

        $sheet->setCellValue('W1', Date::PHPToExcel($termDate->ends_on));

        for ($week = count($fridays); $week < 5; $week++) {
            $startColumn = 5 + ($week * 6);

            for ($offset = 0; $offset < 6; $offset++) {
                $column = Coordinate::stringFromColumnIndex($startColumn + $offset);
                $sheet->getColumnDimension($column)->setVisible(false);
            }
        }
    }

    /**
     * @param  Collection<int, Learner>  $learners
     */
    protected function writeLearners(Worksheet $sheet, Collection $learners): void
    {
        $currentTotalsRow = $this->totalsRow($sheet);
        $boys = $learners->filter(fn (Learner $learner): bool => $learner->gender !== Gender::Female)->values();
        $girls = $learners->filter(fn (Learner $learner): bool => $learner->gender === Gender::Female)->values();
        $groupGap = $boys->isNotEmpty() && $girls->isNotEmpty() ? 2 : 0;
        $boyRows = $this->rowRange(self::FirstLearnerRow, $boys->count());
        $girlStartRow = self::FirstLearnerRow + $boys->count() + $groupGap;
        $girlRows = $this->rowRange($girlStartRow, $girls->count());
        $lastLearnerRow = $girlRows !== []
            ? $girlRows[array_key_last($girlRows)]
            : ($boyRows[array_key_last($boyRows)] ?? self::FirstLearnerRow - 1);
        $totalsRow = $lastLearnerRow + 3;

        $this->resizeLearnerArea($sheet, $currentTotalsRow, $totalsRow);
        $this->prepareLearnerRows($sheet, $totalsRow);
        $this->clearLearnerNames($sheet, $totalsRow);
        $this->writeLearnerGroup($sheet, $boys, $boyRows);
        $this->writeLearnerGroup($sheet, $girls, $girlRows);
        $this->writeTotals($sheet, $totalsRow);
    }

    /**
     * @return list<int>
     */
    protected function rowRange(int $startRow, int $count): array
    {
        if ($count < 1) {
            return [];
        }

        return range($startRow, $startRow + $count - 1);
    }

    protected function resizeLearnerArea(Worksheet $sheet, int $currentTotalsRow, int $targetTotalsRow): void
    {
        if ($targetTotalsRow > $currentTotalsRow) {
            $extraRows = $targetTotalsRow - $currentTotalsRow;
            $sourceRow = self::FirstLearnerRow;
            $this->insertLearnerRows($sheet, $currentTotalsRow, $extraRows, $sourceRow);

            return;
        }

        if ($targetTotalsRow < $currentTotalsRow) {
            $this->moveTotalsBlock($sheet, $currentTotalsRow, $targetTotalsRow);
        }
    }

    /**
     * Move the totals block up and hide leftover rows so header borders stay intact.
     *
     * PhpSpreadsheet removeRow() splits the Week ending Friday outline, so unused
     * rows are hidden instead of deleted. Clearing those hidden cells also splits
     * the outline, so leftover values stay on the hidden rows.
     */
    protected function moveTotalsBlock(Worksheet $sheet, int $fromRow, int $toRow): void
    {
        for ($offset = 0; $offset < 3; $offset++) {
            $sourceRow = $fromRow + $offset;
            $destinationRow = $toRow + $offset;

            for ($columnIndex = 1; $columnIndex <= 34; $columnIndex++) {
                $column = Coordinate::stringFromColumnIndex($columnIndex);
                $sheet->setCellValue($column.$destinationRow, $sheet->getCell($column.$sourceRow)->getValue());
                $sheet->duplicateStyle(
                    $sheet->getStyle($column.$sourceRow),
                    $column.$destinationRow,
                );
            }

            $sheet->getRowDimension($destinationRow)->setRowHeight(
                $sheet->getRowDimension($sourceRow)->getRowHeight(),
            );
        }

        for ($row = $toRow + 3; $row <= $fromRow + 2; $row++) {
            $sheet->getRowDimension($row)->setVisible(false);
        }
    }

    protected function prepareLearnerRows(Worksheet $sheet, int $totalsRow): void
    {
        for ($row = self::FirstLearnerRow; $row < $totalsRow; $row++) {
            $this->copyLearnerRowStyle($sheet, $row);
        }
    }

    protected function totalsRow(Worksheet $sheet): int
    {
        for ($row = self::FirstLearnerRow; $row <= $sheet->getHighestRow(); $row++) {
            $value = trim((string) $sheet->getCell('A'.$row)->getValue());

            if (str_starts_with($value, 'Total number of attendance')) {
                return $row;
            }
        }

        return $sheet->getHighestRow();
    }

    protected function insertLearnerRows(Worksheet $sheet, int $beforeRow, int $count, int $sourceRow): void
    {
        $sheet->insertNewRowBefore($beforeRow, $count);

        for ($offset = 0; $offset < $count; $offset++) {
            $this->copyLearnerRowStyle($sheet, $beforeRow + $offset, $sourceRow);
        }
    }

    /**
     * Copy name and marking styles column by column so later rows match the first learner row.
     */
    protected function copyLearnerRowStyle(Worksheet $sheet, int $row, int $sourceRow = self::FirstLearnerRow): void
    {
        if ($row === $sourceRow) {
            return;
        }

        for ($columnIndex = 1; $columnIndex <= 34; $columnIndex++) {
            $column = Coordinate::stringFromColumnIndex($columnIndex);
            $sheet->duplicateStyle(
                $sheet->getStyle($column.$sourceRow),
                $column.$row,
            );
        }

        $sheet->getRowDimension($row)->setRowHeight($sheet->getRowDimension($sourceRow)->getRowHeight());
    }

    /**
     * Draw one black line on the right of each week Tot column.
     *
     * The line uses the same medium weight as the bottom border of the totals
     * block, and runs from the Week ending Friday header through the totals.
     */
    protected function drawWeekEndBorders(Worksheet $sheet): void
    {
        $lastRow = $this->totalsRow($sheet) + 2;
        $totColumns = ['J', 'P', 'V', 'AB', 'AH'];

        foreach ($totColumns as $column) {
            $range = $column.'2:'.$column.$lastRow;
            $sheet->getStyle($range)->getBorders()->getRight()->setBorderStyle(Border::BORDER_MEDIUM);
            $sheet->getStyle($range)->getBorders()->getRight()->getColor()->setRGB('000000');
        }
    }

    protected function clearLearnerNames(Worksheet $sheet, int $totalsRow): void
    {
        for ($row = self::FirstLearnerRow; $row < $totalsRow; $row++) {
            foreach (['A', 'B', 'C', 'D'] as $column) {
                $sheet->setCellValue($column.$row, null);
            }
        }
    }

    /**
     * @param  Collection<int, Learner>  $learners
     * @param  list<int>  $rows
     */
    protected function writeLearnerGroup(Worksheet $sheet, Collection $learners, array $rows): void
    {
        foreach ($learners as $index => $learner) {
            $row = $rows[$index] ?? null;

            if ($row === null) {
                continue;
            }

            $sheet->setCellValue('A'.$row, $learner->student_number);
            $sheet->setCellValue('B'.$row, $learner->surname);
            $sheet->setCellValue('C'.$row, $learner->first_names);
            $sheet->setCellValue('D'.$row, $learner->date_of_birth?->format('d/m/Y'));
            $sheet->getStyle('A'.$row.':D'.$row)->getAlignment()->setShrinkToFit(true);
        }
    }

    protected function writeTotals(Worksheet $sheet, int $totalsRow): void
    {
        $labels = [
            'Total number of attendance',
            'Total number of absenteeism',
            'Total number of possible attendance',
        ];

        foreach ($labels as $offset => $label) {
            $row = $totalsRow + $offset;
            $sheet->setCellValue('A'.$row, $label);

            foreach (['B', 'C', 'D'] as $column) {
                $sheet->setCellValue($column.$row, null);
            }
        }
    }

    /**
     * Widen name columns when needed, and take that width from the inner day columns.
     *
     * @param  Collection<int, Learner>  $learners
     */
    protected function fitColumns(Worksheet $sheet, Collection $learners): void
    {
        $neededWidths = [
            'A' => max(8, $this->longestLength($learners->pluck('student_number')) + 2),
            'B' => $this->fittedWidth($sheet, 'B', $learners->pluck('surname')),
            'C' => $this->fittedWidth($sheet, 'C', $learners->pluck('first_names')),
            'D' => $this->fittedWidth($sheet, 'D', collect(['00/00/0000'])),
        ];

        $extraWidth = 0.0;

        foreach ($neededWidths as $column => $neededWidth) {
            $currentWidth = $this->columnWidth($sheet, $column);

            if ($neededWidth > $currentWidth) {
                $sheet->getColumnDimension($column)->setWidth($neededWidth);
                $extraWidth += $neededWidth - $currentWidth;
            }
        }

        if ($extraWidth <= 0) {
            return;
        }

        $dayColumns = $this->dayColumns();
        $availableWidth = 0.0;

        foreach ($dayColumns as $column) {
            $availableWidth += max(0, $this->columnWidth($sheet, $column) - self::MinimumDayColumnWidth);
        }

        $widthToTake = min($extraWidth, $availableWidth);

        if ($widthToTake <= 0) {
            return;
        }

        $reduction = $widthToTake / count($dayColumns);

        foreach ($dayColumns as $column) {
            $sheet->getColumnDimension($column)->setWidth(
                max(self::MinimumDayColumnWidth, $this->columnWidth($sheet, $column) - $reduction),
            );
        }
    }

    /**
     * Keep the template width unless the longest value would overflow the column.
     *
     * @param  Collection<int, mixed>  $values
     */
    protected function fittedWidth(Worksheet $sheet, string $column, Collection $values): float
    {
        $currentWidth = $this->columnWidth($sheet, $column);
        $longest = $this->longestLength($values);

        if ($longest > $currentWidth) {
            return $longest + 1;
        }

        return $currentWidth;
    }

    /**
     * @param  Collection<int, mixed>  $values
     */
    protected function longestLength(Collection $values): int
    {
        return (int) $values
            ->filter(fn (mixed $value): bool => filled($value))
            ->map(fn (mixed $value): int => Str::length((string) $value))
            ->max();
    }

    protected function columnWidth(Worksheet $sheet, string $column): float
    {
        $width = $sheet->getColumnDimension($column)->getWidth();

        return $width > 0 ? $width : 8.43;
    }

    /**
     * Inner Monday to Friday columns. Tot columns stay at the template width.
     *
     * @return list<string>
     */
    protected function dayColumns(): array
    {
        $columns = [];

        for ($week = 0; $week < 5; $week++) {
            $startColumn = 5 + ($week * 6);

            for ($offset = 0; $offset < 5; $offset++) {
                $columns[] = Coordinate::stringFromColumnIndex($startColumn + $offset);
            }
        }

        return $columns;
    }
}
