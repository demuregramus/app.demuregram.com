<?php

use App\Database\Configs\Table;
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
        Schema::create(Table::SONGS, function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('artist');
            $table->integer('duration'); // In seconds
            $table->string('cover_url')->nullable();
            $table->string('audio_url'); // CDN or local asset path
            $table->string('mood')->nullable();
            $table->string('genre')->nullable();
            $table->string('rights')->nullable();
            $table->string('allowed_regions')->default('["*"]'); // JSON array of allowed country codes or ["*"] for worldwide
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(Table::SONGS);
    }
};
