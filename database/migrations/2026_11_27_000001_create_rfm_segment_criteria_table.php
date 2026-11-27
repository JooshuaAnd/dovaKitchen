<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rfm_segment_criteria', function (Blueprint $table) {
            $table->id();
            $table->string('segment_name')->unique();
            $table->string('behavior_label');
            $table->text('description')->nullable();
            $table->integer('account_age_days')->nullable();
            $table->integer('inactive_days')->nullable();
            $table->integer('min_frequency')->nullable();
            $table->decimal('min_monetary', 12, 2)->nullable();
            $table->string('badge_color', 30)->default('gray');
            $table->text('crm_recommendation')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rfm_segment_criteria');
    }
};
