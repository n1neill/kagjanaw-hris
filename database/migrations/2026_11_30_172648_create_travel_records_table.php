<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Official travel of employees, monitored by the HR Office. The position is
 * kept as text as it was when the travel was recorded, so a later promotion
 * does not rewrite the record. Whether a travel is scheduled, ongoing or
 * done follows from its dates; only a cancellation is stored.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('travel_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('travel_order_number', 50)->nullable();
            $table->string('position')->comment('Position title when the travel was recorded');
            $table->string('destination');
            $table->string('purpose', 1000);
            $table->date('departure_date');
            $table->date('return_date');
            $table->boolean('is_cancelled')->default(false);
            $table->string('remarks')->nullable();
            $table->boolean('liquidation_submitted')->default(false);
            $table->date('liquidation_submitted_on')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['departure_date', 'return_date']);
            $table->index(['employee_id', 'departure_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('travel_records');
    }
};
