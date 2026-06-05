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
        // 1. Add monetization columns to posts table
        Schema::table(Table::POSTS, function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable()->default(null);
            $table->boolean('is_locked')->default(false);
            $table->string('access_control')->default('public'); // public, followers, subscribers, paid_unlock
            $table->boolean('is_video_monetized')->default(false);
        });

        // 2. Create post_unlocks table
        Schema::create('post_unlocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('post_id');
            $table->decimal('amount', 10, 2)->default(0);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on(Table::USERS)->onDelete('cascade');
            $table->foreign('post_id')->references('id')->on(Table::POSTS)->onDelete('cascade');
            $table->unique(['user_id', 'post_id']);
        });

        // 3. Create creator_subscriptions table (for fan memberships & subscriptions)
        Schema::create('creator_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id'); // the subscriber
            $table->unsignedBigInteger('creator_id'); // the creator
            $table->decimal('amount', 10, 2)->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on(Table::USERS)->onDelete('cascade');
            $table->foreign('creator_id')->references('id')->on(Table::USERS)->onDelete('cascade');
            $table->unique(['user_id', 'creator_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('creator_subscriptions');
        Schema::dropIfExists('post_unlocks');
        
        Schema::table(Table::POSTS, function (Blueprint $table) {
            $table->dropColumn(['price', 'is_locked', 'access_control', 'is_video_monetized']);
        });
    }
};
