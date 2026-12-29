<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\EnrolmentItem;
use App\Models\FinancialAgreement;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\LearnerEnrolmentItem;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Teacher;
use App\Models\TermDate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ClearApplicationAndFinanceSeeder extends Seeder
{
    /**
     * Remove sample records while leaving master data in place.
     *
     * Users, settings, academic years, school classes, fee schedules,
     * payment methods, and school list fees are kept.
     */
    public function run(): void
    {
        $storedFiles = $this->storedSampleFiles();

        LearnerEnrolmentItem::query()->delete();
        PaymentAllocation::query()->delete();
        Payment::query()->delete();
        Invoice::query()->delete();
        FinancialAgreement::query()->delete();
        Application::query()->delete();
        DB::table('learner_guardian')->delete();
        Learner::query()->delete();
        Guardian::query()->delete();
        DB::table('academic_year_school_class_teacher')->delete();
        Teacher::query()->delete();
        TermDate::query()->delete();
        EnrolmentItem::query()->delete();

        $this->deleteStoredFiles($storedFiles);
        $this->deleteSampleDirectories();
    }

    /**
     * @return list<string>
     */
    protected function storedSampleFiles(): array
    {
        return collect()
            ->merge(Application::query()->pluck('application_form_path'))
            ->merge(Application::query()->pluck('financial_agreement_path'))
            ->merge(Application::query()->pluck('parent_id_document_path'))
            ->merge(Application::query()->pluck('birth_certificate_path'))
            ->merge(Learner::query()->pluck('passport_photo_path'))
            ->merge(Payment::query()->pluck('receipt_path'))
            ->merge(Teacher::query()->pluck('profile_photo_path'))
            ->merge(Teacher::query()->pluck('id_document_path'))
            ->merge(Teacher::query()->pluck('qualification_document_path'))
            ->filter(fn (mixed $path): bool => filled($path))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $paths
     */
    protected function deleteStoredFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
        }
    }

    protected function deleteSampleDirectories(): void
    {
        foreach (['applications', 'learners', 'payments', 'teachers'] as $directory) {
            if (Storage::disk('local')->directoryExists($directory)) {
                Storage::disk('local')->deleteDirectory($directory);
            }
        }
    }
}
