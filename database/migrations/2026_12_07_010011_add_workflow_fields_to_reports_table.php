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
        Schema::table('reports', function (Blueprint $table) {
            $table->enum('status', [
                'draft',
                'in_progress',
                'waiting_for_signature',
                'completed',
                'cancelled',
            ])->default('draft')->change();

            $table->enum('workflow_step', [
                'inspection_pending',
                'report_locked',
                'report_generated',
                'signature_pending',
                'completed',
            ])->default('inspection_pending')->after('status');

            $table->enum('signature_status', [
                'not_required',
                'pending',
                'partially_signed',
                'completed',
            ])->default('not_required')->after('workflow_step');

            $table->enum('delivery_status', [
                'not_sent',
                'sent',
                'partially_sent',
                'failed',
            ])->default('not_sent')->after('signature_status');

            // Lifecycle timestamps
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn([
                'workflow_step',
                'signature_status',
                'delivery_status',
                'generated_at',
                'sent_at',
                'completed_at',
                'cancelled_at',
            ]);

            $table->enum('status', [
                'draft',
                'in_progress',
                'waiting_for_signature',
                'completed',
            ])->default('draft')->change();
        });
    }
};
