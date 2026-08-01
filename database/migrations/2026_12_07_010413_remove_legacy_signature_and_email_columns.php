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
            $table->dropColumn([
                'landlord_signature',
                'tenant_signature',
            ]);
        });

        Schema::table('report_contacts', function (Blueprint $table) {
            $table->dropColumn('can_email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->string('landlord_signature')->nullable();
            $table->string('tenant_signature')->nullable();
        });

        Schema::table('report_contacts', function (Blueprint $table) {
            $table->boolean('can_email')->default(false);
        });
    }
};
