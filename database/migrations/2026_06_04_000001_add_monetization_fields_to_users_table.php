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
            $table->boolean('phone_verified')->default(false);
            $table->boolean('id_verified')->default(false);
            $table->boolean('payout_verified')->default(false);
            $table->boolean('tax_submitted')->default(false);
            $table->boolean('fraud_passed')->default(false);
            $table->integer('monetization_level')->default(1);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table(Table::USERS, function (Blueprint $table) {
            $table->dropColumn([
                'phone_verified',
                'id_verified',
                'payout_verified',
                'tax_submitted',
                'fraud_passed',
                'monetization_level'
            ]);
        });
    }
};
