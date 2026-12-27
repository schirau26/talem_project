<?php

namespace App\Actions;

use App\Enums\LearnerEnrolmentItemStatus;
use App\Models\Application;
use App\Models\EnrolmentItem;
use App\Models\LearnerEnrolmentItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GenerateLearnerEnrolmentItems
{
    /**
     * Create or sync a child's school list for a saved application.
     *
     * A new application starts every matching item as outstanding.
     * Saving an existing application adds newly applicable items and removes
     * outstanding items that no longer apply, without resetting received marks.
     */
    public function handle(Application $application, bool $resetExisting = false): void
    {
        $application->loadMissing(['learner', 'academicYear', 'schoolClass']);

        if ($application->learner === null || $application->academic_year_id === null || $application->isArchived()) {
            return;
        }

        $catalogItems = EnrolmentItem::query()
            ->forApplication($application)
            ->get();

        DB::transaction(function () use ($application, $catalogItems, $resetExisting): void {
            $existingItems = LearnerEnrolmentItem::query()
                ->whereBelongsTo($application->learner)
                ->where('academic_year_id', $application->academic_year_id)
                ->lockForUpdate()
                ->get();

            if ($resetExisting) {
                LearnerEnrolmentItem::query()
                    ->whereBelongsTo($application->learner)
                    ->where('academic_year_id', $application->academic_year_id)
                    ->delete();

                $existingItems = collect();
            }

            $this->syncExistingItems($application, $existingItems, $catalogItems);
        });
    }

    /**
     * Keep every live application list aligned with the current catalog.
     */
    public function ensureForApplications(): void
    {
        Application::query()
            ->active()
            ->with(['learner', 'academicYear', 'schoolClass'])
            ->orderBy('id')
            ->each(fn (Application $application) => $this->handle($application));
    }

    /**
     * Add missing catalog rows and drop outstanding rows that no longer apply.
     *
     * @param  Collection<int, LearnerEnrolmentItem>  $existingItems
     * @param  Collection<int, EnrolmentItem>  $catalogItems
     */
    protected function syncExistingItems(Application $application, Collection $existingItems, Collection $catalogItems): void
    {
        $applicableIds = $catalogItems->pluck('id');

        $existingItems
            ->filter(fn (LearnerEnrolmentItem $item): bool => $item->archived_at === null
                && $item->isOutstanding()
                && ! $applicableIds->contains($item->enrolment_item_id))
            ->each(fn (LearnerEnrolmentItem $item) => $item->delete());

        $remainingIds = $existingItems
            ->reject(fn (LearnerEnrolmentItem $item): bool => $item->archived_at === null
                && $item->isOutstanding()
                && ! $applicableIds->contains($item->enrolment_item_id))
            ->pluck('enrolment_item_id');

        foreach ($catalogItems as $catalogItem) {
            if ($remainingIds->contains($catalogItem->id)) {
                continue;
            }

            LearnerEnrolmentItem::query()->create([
                'learner_id' => $application->learner_id,
                'application_id' => $application->id,
                'academic_year_id' => $application->academic_year_id,
                'enrolment_item_id' => $catalogItem->id,
                'amount' => $catalogItem->amountFor((bool) $application->is_reregistration),
                'status' => LearnerEnrolmentItemStatus::Outstanding,
                'recorded_on' => null,
                'recorded_by_user_id' => null,
                'notes' => null,
            ]);
        }
    }
}
