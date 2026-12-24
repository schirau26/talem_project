<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_number')->unique();
            $table->foreignId('learner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained()->restrictOnDelete();
            $table->date('starts_on')->nullable();
            $table->boolean('is_reregistration')->default(false);
            $table->text('health_condition')->nullable();
            $table->boolean('emergency_transport_allowed')->nullable();
            $table->string('status')->default('draft');
            $table->boolean('declaration_accepted')->default(false);
            $table->date('signed_on')->nullable();
            $table->foreignId('signed_by_guardian_id')->nullable()->constrained('guardians')->nullOnDelete();
            $table->timestamps();

            $table->unique(['learner_id', 'academic_year_id']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
