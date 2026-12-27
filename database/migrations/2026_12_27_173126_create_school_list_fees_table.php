<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('school_list_fees', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->decimal('amount', 10, 2);
            $table->decimal('reregistration_amount', 10, 2)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();

        DB::table('school_list_fees')->insert([
            [
                'code' => 'registration_fee',
                'name' => 'Registration fee',
                'amount' => '100.00',
                'reregistration_amount' => '50.00',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'development_fund',
                'name' => 'School development fund',
                'amount' => '200.00',
                'reregistration_amount' => null,
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'stationery',
                'name' => 'Stationery',
                'amount' => '500.00',
                'reregistration_amount' => null,
                'sort_order' => 3,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'ink_contribution',
                'name' => 'Ink contribution',
                'amount' => '150.00',
                'reregistration_amount' => null,
                'sort_order' => 4,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'school_uniform',
                'name' => 'School uniform',
                'amount' => '200.00',
                'reregistration_amount' => null,
                'sort_order' => 5,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'school_tracksuit',
                'name' => 'School tracksuit',
                'amount' => '600.00',
                'reregistration_amount' => null,
                'sort_order' => 6,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('school_list_fees');
    }
};
