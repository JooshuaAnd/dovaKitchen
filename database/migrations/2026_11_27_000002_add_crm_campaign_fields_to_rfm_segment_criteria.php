<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rfm_segment_criteria', function (Blueprint $table) {
            $table->string('greeting_title')->nullable()->after('crm_recommendation');
            $table->text('crm_message')->nullable()->after('greeting_title');
            $table->string('streak_label')->nullable()->after('crm_message');
            $table->string('icon_name', 50)->default('Sparkles')->after('streak_label');
            $table->dateTime('last_broadcast_at')->nullable()->after('icon_name');
        });
    }

    public function down(): void
    {
        Schema::table('rfm_segment_criteria', function (Blueprint $table) {
            $table->dropColumn([
                'greeting_title',
                'crm_message',
                'streak_label',
                'icon_name',
                'last_broadcast_at',
            ]);
        });
    }
};
