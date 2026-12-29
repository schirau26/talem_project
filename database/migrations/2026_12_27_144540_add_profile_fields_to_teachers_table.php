<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add optional teacher identity, qualification, and file path columns.
     */
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->string('id_number')->nullable()->unique()->after('phone');
            $table->string('qualification')->nullable()->after('id_number');
            $table->string('profile_photo_path')->nullable()->after('qualification');
            $table->string('id_document_path')->nullable()->after('profile_photo_path');
            $table->string('qualification_document_path')->nullable()->after('id_document_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->dropUnique(['id_number']);
            $table->dropColumn([
                'id_number',
                'qualification',
                'profile_photo_path',
                'id_document_path',
                'qualification_document_path',
            ]);
        });
    }
};
