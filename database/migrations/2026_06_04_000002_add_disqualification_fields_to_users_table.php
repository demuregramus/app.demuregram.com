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
        Schema::table(Table::USERS, function (Blueprint $table) {
            $table->boolean('is_disqualified')->default(false);
            $table->string('disqualification_reason')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table(Table::USERS, function (Blueprint $table) {
            $table->dropColumn(['is_disqualified', 'disqualification_reason']);
        });
    }
};
