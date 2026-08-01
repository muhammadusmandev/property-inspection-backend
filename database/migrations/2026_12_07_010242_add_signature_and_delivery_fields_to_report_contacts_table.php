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
        Schema::table('report_contacts', function (Blueprint $table) {
            $table->boolean('can_deliver')->default(false)->after('can_sign');

            $table->boolean('requires_signature')
                ->default(false)
                ->after('can_deliver');

            $table->enum('signature_status', [
                'not_required',
                'pending',
                'signed',
                'declined',
            ])->default('not_required')->after('requires_signature');

            $table->timestamp('signature_requested_at')->nullable();
            $table->timestamp('signature_token_expires_at')->nullable();

            $table->timestamp('email_sent_at')->nullable();
            $table->timestamp('sms_sent_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('report_contacts', function (Blueprint $table) {
            $table->dropColumn([
                'can_deliver',
                'requires_signature',
                'signature_status',
                'signature_requested_at',
                'signature_token_expires_at',
                'email_sent_at',
                'sms_sent_at',
            ]);
        });
    }
};
