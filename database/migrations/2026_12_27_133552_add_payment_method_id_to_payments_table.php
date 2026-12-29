<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Store the payment method as a foreign key instead of a code.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('payment_method_id')
                ->nullable()
                ->after('amount')
                ->constrained('payment_methods')
                ->restrictOnDelete();
        });

        $this->backfillPaymentMethodIds();

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['paid_on', 'method']);
            $table->dropColumn('method');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('payment_method_id')->nullable(false)->change();
        });
    }

    /**
     * Restore the previous method code column.
     *
     * Codes cannot be rebuilt after payment_methods.code is dropped.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('method')->nullable()->after('amount');
        });

        if (Schema::hasColumn('payment_methods', 'code')) {
            $methods = DB::table('payment_methods')->pluck('code', 'id');

            foreach ($methods as $id => $code) {
                DB::table('payments')
                    ->where('payment_method_id', $id)
                    ->update(['method' => $code]);
            }
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_method_id');
            $table->index(['paid_on', 'method']);
        });
    }

    /**
     * Copy each payment's method code onto payment_method_id.
     */
    protected function backfillPaymentMethodIds(): void
    {
        $codes = DB::table('payments')
            ->whereNotNull('method')
            ->distinct()
            ->pluck('method');

        foreach ($codes as $code) {
            $methodId = $this->methodIdForCode((string) $code);

            DB::table('payments')
                ->where('method', $code)
                ->update(['payment_method_id' => $methodId]);
        }
    }

    /**
     * Find or create the payment method that matches a stored code.
     */
    protected function methodIdForCode(string $code): int
    {
        $existingId = DB::table('payment_methods')->where('code', $code)->value('id');

        if ($existingId !== null) {
            return (int) $existingId;
        }

        $known = [
            'cash' => ['name' => 'Cash', 'requires_reference' => false, 'sort_order' => 1],
            'eft' => ['name' => 'EFT', 'requires_reference' => true, 'sort_order' => 2],
            'card' => ['name' => 'Card', 'requires_reference' => true, 'sort_order' => 3],
        ];

        $attributes = $known[$code] ?? [
            'name' => Str::title(str_replace('_', ' ', $code)),
            'requires_reference' => false,
            'sort_order' => 0,
        ];

        $namedId = DB::table('payment_methods')->where('name', $attributes['name'])->value('id');

        if ($namedId !== null) {
            return (int) $namedId;
        }

        return (int) DB::table('payment_methods')->insertGetId([
            'name' => $attributes['name'],
            'code' => $code,
            'requires_reference' => $attributes['requires_reference'],
            'is_active' => true,
            'sort_order' => $attributes['sort_order'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
