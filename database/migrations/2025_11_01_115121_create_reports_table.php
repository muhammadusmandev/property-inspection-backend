<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('templates')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->enum('type', [
                'inspection',
                'check-in',
                'inventory',
                're-inspection',
                'check-out',
                'property-damage-report',
                'property-showing-report',
                'commercial-property-inspection',
                'general-home-inspection',
                'pre-purchase-inspection',
                'pre-listing-inspection',
                'final-walkthrough',
                'buyer-walkthrough',
                'listing-condition-report',
                'new-construction-inspection',
                'pre-drywall-inspection',
                'phase-inspection',
                '11-month-warranty-inspection',
                'roof-inspection',
                'foundation-inspection',
                'termite-wdo-inspection',
                'sewer-scope-inspection',
                'radon-testing',
                'mold-inspection',
            ]);
            $table->enum('status', ['draft', 'in_progress', 'waiting_for_signature', 'completed'])->default('draft');
            $table->date('report_date');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
