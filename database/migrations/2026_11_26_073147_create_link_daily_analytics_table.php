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
        Schema::create('link_daily_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('short_link_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedBigInteger('total_clicks')->default(0);
            $table->unsignedBigInteger('mobile_clicks')->default(0);
            $table->unsignedBigInteger('desktop_clicks')->default(0);
            $table->unsignedBigInteger('tablet_clicks')->default(0);
            $table->unsignedBigInteger('unknown_clicks')->default(0);
            $table->timestamps();
            $table->unique(['short_link_id', 'date'], 'analytics_link_date_unique');
            $table->index('date', 'analytics_date_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('link_daily_analytics');
    }
};
