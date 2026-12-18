<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('employee_advances')) {
        Schema::create('employee_advances', function (Blueprint $table) {
            $table->id();
            $table->string('advance_number', 60)->unique();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->decimal('total_deducted', 14, 2)->default(0);
            $table->decimal('remaining_balance', 14, 2)->default(0);
            $table->date('advance_date');
            $table->text('description')->nullable();
            $table->string('status', 30)->default('Outstanding');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'status', 'advance_date'], 'employee_advances_lookup_index');
        });
        }

        if (!Schema::hasTable('employee_advance_transactions')) {
        Schema::create('employee_advance_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference_key', 100)->unique();
            $table->foreignId('advance_id')->constrained('employee_advances')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('payroll_id')->nullable()->constrained('payrolls')->restrictOnDelete();
            $table->string('transaction_type', 30);
            $table->decimal('amount', 14, 2);
            $table->decimal('balance_before', 14, 2);
            $table->decimal('balance_after', 14, 2);
            $table->dateTime('reversed_at')->nullable();
            $table->foreignId('reversal_of_id')->nullable()->constrained('employee_advance_transactions')->nullOnDelete();
            $table->text('description')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['advance_id', 'payroll_id', 'transaction_type'], 'advance_tx_lookup_index');
        });
        }

        Schema::table('payrolls', function (Blueprint $table) {
            if (!Schema::hasColumn('payrolls', 'advance_deductions')) {
                $table->decimal('advance_deductions', 14, 2)->default(0)->after('deductions');
            }
            if (!Schema::hasColumn('payrolls', 'cancelled_at')) {
                $table->dateTime('cancelled_at')->nullable()->after('paid_by');
            }
            if (!Schema::hasColumn('payrolls', 'cancelled_by')) {
                $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('payrolls', 'cancellation_reason')) {
                $table->text('cancellation_reason')->nullable()->after('cancelled_by');
            }
            if (!Schema::hasColumn('payrolls', 'previous_status')) {
                $table->string('previous_status', 30)->nullable()->after('cancellation_reason');
            }
            if (!Schema::hasColumn('payrolls', 'previous_payment_status')) {
                $table->string('previous_payment_status', 30)->nullable()->after('previous_status');
            }
            if (!Schema::hasColumn('payrolls', 'archived_at')) {
                $table->dateTime('archived_at')->nullable()->after('previous_payment_status');
            }
        });

        Schema::table('employee_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('employee_payments', 'payroll_id')) {
                $table->foreignId('payroll_id')->nullable()->after('employee_id')->constrained('payrolls')->nullOnDelete();
            }
            if (!Schema::hasColumn('employee_payments', 'voided_at')) {
                $table->dateTime('voided_at')->nullable()->after('recorded_by');
            }
            if (!Schema::hasColumn('employee_payments', 'voided_by')) {
                $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('employee_payments', 'void_reason')) {
                $table->text('void_reason')->nullable()->after('voided_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('employee_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payroll_id');
            $table->dropConstrainedForeignId('voided_by');
            $table->dropColumn(['voided_at', 'void_reason']);
        });
        Schema::table('payrolls', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn([
                'advance_deductions',
                'cancelled_at',
                'cancellation_reason',
                'previous_status',
                'previous_payment_status',
                'archived_at',
            ]);
        });
        Schema::dropIfExists('employee_advance_transactions');
        Schema::dropIfExists('employee_advances');
    }
};
