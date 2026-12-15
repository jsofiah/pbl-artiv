<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sidebar_menu_reads', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();

            $table->string('menu_key', 80);
            $table->timestampTz('last_seen_at');
            $table->timestampsTz();

            $table->unique(['user_id', 'menu_key'], 'uniq_sidebar_menu_reads_user_menu');
            $table->index('user_id', 'idx_sidebar_menu_reads_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sidebar_menu_reads');
    }
};
