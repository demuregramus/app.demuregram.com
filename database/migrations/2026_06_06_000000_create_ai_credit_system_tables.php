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
        // 1. ai_credit_wallets
        Schema::create('ai_credit_wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->onDelete('cascade');
            $table->integer('ai_credit_balance')->default(100);
            $table->integer('credits_used_this_month')->default(0);
            $table->integer('credits_purchased')->default(0);
            $table->timestamp('last_reset_at')->nullable();
            $table->timestamps();
        });

        // 2. ai_credit_transactions
        Schema::create('ai_credit_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->integer('amount'); // Positive or negative
            $table->string('type'); // 'reset', 'conversion', 'bonus', 'consumption', 'admin_grant', 'admin_remove'
            $table->string('description');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        // 3. ai_generation_jobs
        Schema::create('ai_generation_jobs', function (Blueprint $table) {
            $table->uuid('id')->primary(); // UUID for async tracking
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->text('prompt');
            $table->string('type'); // 'text', 'long_text', 'caption', 'hashtag', 'image', 'hq_image', 'avatar_image', 'video', 'personalized_video'
            $table->integer('cost');
            $table->string('status')->default('pending'); // 'pending', 'processing', 'completed', 'failed'
            $table->text('error_message')->nullable();
            $table->json('result_data')->nullable(); // Output path, text, metadata, etc.
            $table->timestamps();
        });

        // 4. ai_usage_logs
        Schema::create('ai_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('action'); // e.g., 'text_generation', 'image_generation', 'video_generation', 'avatar_training', 'face_scan'
            $table->integer('cost');
            $table->timestamps();
        });

        // 5. ai_rate_limits
        Schema::create('ai_rate_limits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('type'); // 'text', 'image', 'video', 'avatar_training', 'face_scan'
            $table->integer('count')->default(0);
            $table->timestamp('window_start');
            $table->timestamps();
            
            $table->unique(['user_id', 'type']);
        });

        // 6. ai_monthly_allowances
        Schema::create('ai_monthly_allowances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('month'); // Format 'YYYY-MM'
            $table->integer('credits_issued')->default(100);
            $table->integer('credits_used')->default(0);
            $table->integer('credits_purchased')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'month']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_monthly_allowances');
        Schema::dropIfExists('ai_rate_limits');
        Schema::dropIfExists('ai_usage_logs');
        Schema::dropIfExists('ai_generation_jobs');
        Schema::dropIfExists('ai_credit_transactions');
        Schema::dropIfExists('ai_credit_wallets');
    }
};
