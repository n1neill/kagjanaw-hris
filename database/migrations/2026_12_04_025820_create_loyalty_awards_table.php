<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CSC loyalty awards given to employees (CSC MC No. 6, s. 2002): one row per
 * milestone (10, 15, 20... years of service), so no milestone is awarded
 * twice. The position is kept as text as it was when the award was given.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('loyalty_awards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('award_year');
            $table->unsignedTinyInteger('milestone_years')->comment('Years of service the award recognizes: 10, 15, 20...');
            $table->string('position')->comment('Position title when the award was given');
            $table->decimal('amount', 12, 2);
            $table->date('awarded_on')->nullable();
            $table->string('remarks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['employee_id', 'milestone_years']);
            $table->index('award_year');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loyalty_awards');
    }
};
