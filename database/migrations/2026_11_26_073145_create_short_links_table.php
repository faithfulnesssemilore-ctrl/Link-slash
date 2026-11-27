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
        Schema::create('short_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $code = $table->string('code', 8);

            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $code->charset('ascii')->collation('ascii_bin');
            }

            $code->unique('short_links_code_unique');
            $table->string('destination_url', 2048);
            $table->string('status', 16)->default('active');
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at'], 'short_links_user_created_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('short_links');
    }
};
