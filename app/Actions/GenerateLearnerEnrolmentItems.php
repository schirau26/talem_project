<?php

namespace App\Actions;

use App\Enums\LearnerEnrolmentItemStatus;
use App\Models\Application;
use App\Models\EnrolmentItem;
use App\Models\LearnerEnrolmentItem;
use Illuminate\Support\Facades\DB;

class GenerateLearnerEnrolmentItems
{
    /**
     * Create or reset a child's school list for a saved application.
     *
     * A new application starts every item as outstanding.
     * Saving an existing application leaves existing paid or received marks unchanged.
     */
    public function handle(Application $application, bool $resetExisting = false): void
    {
        $application->loadMissing(['learner', 'academicYear']);

        if ($application->learner === null || $application->academic_year_id === null) {
            return;
        }

        $catalogItems = EnrolmentItem::query()
            ->forLearner($application->learner)
            ->get();

        if ($catalogItems->isEmpty()) {
            return;
        }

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

            if ($existingItems->isNotEmpty()) {
                return;
            }

            foreach ($catalogItems as $catalogItem) {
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
        });
    }

    /**
     * Create missing outstanding lists for applications that do not have one yet.
     */
    public function ensureForApplications(): void
    {
        Application::query()
            ->active()
            ->whereDoesntHave('learnerEnrolmentItems')
            ->with(['learner', 'academicYear'])
            ->orderBy('id')
            ->each(fn (Application $application) => $this->handle($application));
    }
}
