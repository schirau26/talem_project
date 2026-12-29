<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Retired checklist codes that now live as invoices or archived history.
     *
     * @var list<string>
     */
    private array $retiredCodes = [
        'registration_fee',
        'development_fund',
        'stationery_fee',
        'ink_contribution',
        'school_shirt',
        'school_tracksuit',
        'bow_tie',
        'girls_skirt',
        'girls_socks',
        'girls_jersey',
        'boys_shorts_trousers',
        'boys_socks',
        'boys_jersey',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('enrolment_items')
            ->whereIn('code', $this->retiredCodes)
            ->update(['is_active' => false]);

        $retiredItemIds = DB::table('enrolment_items')
            ->whereIn('code', $this->retiredCodes)
            ->pluck('id');

        if ($retiredItemIds->isEmpty()) {
            return;
        }

        DB::table('learner_enrolment_items')
            ->whereIn('enrolment_item_id', $retiredItemIds)
            ->whereNull('archived_at')
            ->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('enrolment_items')
            ->whereIn('code', $this->retiredCodes)
            ->update(['is_active' => true]);
    }
};
