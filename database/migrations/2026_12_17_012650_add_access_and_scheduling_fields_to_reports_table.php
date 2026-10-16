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
            $table->enum('occupancy_status', [
                'vacant',
                'owner-occupied',
                'tenant-occupied',
                'under-construction',
                'unknown',
            ])->nullable()->after('type');
            $table->text('access_instructions')->nullable();
            $table->string('key_location')->nullable();
            $table->text('key_return_instructions')->nullable();
            $table->date('scheduled_date')->nullable();
            $table->time('scheduled_time')->nullable();
            $table->text('special_instructions')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn([
                'occupancy_status',
                'access_instructions',
                'key_location',
                'key_return_instructions',
                'scheduled_date',
                'scheduled_time',
                'special_instructions',
            ]);
        });
    }
};
