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
        Schema::create('click_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_id')->unique('click_events_event_id_unique');
            $table->foreignId('short_link_id')->constrained()->cascadeOnDelete();
            $table->dateTime('occurred_at', 6);
            $table->string('referrer_host', 255)->nullable();
            $table->string('device_type', 16);
            $table->char('country_code', 2)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['short_link_id', 'occurred_at'], 'click_events_link_time_index');
            $table->index('occurred_at', 'click_events_occurred_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('click_events');
    }
};
