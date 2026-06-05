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
        // 1. ai_profiles
        Schema::create('ai_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('avatar_status')->default('inactive'); // 'inactive', 'training', 'ready'
            $table->string('model_name')->nullable();
            $table->json('personalized_style_data')->nullable(); // Learned style preferences
            $table->timestamps();
        });

        // 2. ai_training_assets
        Schema::create('ai_training_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('file_path');
            $table->string('type')->default('image'); // 'image', 'video'
            $table->string('angle')->nullable(); // 'front', 'left', 'right', 'up', 'down'
            $table->timestamps();
        });

        // 3. ai_permissions
        Schema::create('ai_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->onDelete('cascade');
            $table->boolean('avatar_participation')->default(false);
            $table->boolean('personalized_content')->default(false);
            $table->boolean('face_recognition_tag_suggestions')->default(false);
            $table->boolean('image_generation')->default(false);
            $table->boolean('video_generation')->default(false);
            $table->boolean('allow_friends_ai_collaboration')->default(false);
            $table->timestamps();
        });

        // 4. ai_generation_history
        Schema::create('ai_generation_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('post_id')->nullable()->constrained('posts')->onDelete('set null');
            $table->text('prompt');
            $table->string('content_type'); // 'text', 'image', 'video', 'image_caption', 'video_caption'
            $table->json('generated_output')->nullable();
            $table->json('metadata')->nullable(); // Generation Record ID, watermark records, etc.
            $table->timestamps();
        });

        // 5. ai_collaboration_requests
        Schema::create('ai_collaboration_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requester_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('target_user_id')->constrained('users')->onDelete('cascade');
            $table->string('status')->default('pending'); // 'pending', 'approved', 'declined', 'always_allow', 'always_block'
            $table->foreignId('post_id')->nullable()->constrained('posts')->onDelete('set null');
            $table->timestamps();
        });

        // 6. ai_face_embeddings
        Schema::create('ai_face_embeddings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('media_id')->nullable()->onDelete('cascade'); // can represent a training image/asset
            $table->text('embedding'); // text-serialized vector / face descriptor
            $table->timestamps();
        });

        // 7. ai_tag_suggestions
        Schema::create('ai_tag_suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_id')->onDelete('cascade');
            $table->foreignId('detected_user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('suggested_by_user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('status')->default('pending'); // 'pending', 'confirmed', 'rejected'
            $table->json('bounding_box')->nullable(); // coordinates [x, y, w, h]
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_tag_suggestions');
        Schema::dropIfExists('ai_face_embeddings');
        Schema::dropIfExists('ai_collaboration_requests');
        Schema::dropIfExists('ai_generation_history');
        Schema::dropIfExists('ai_permissions');
        Schema::dropIfExists('ai_training_assets');
        Schema::dropIfExists('ai_profiles');
    }
};
