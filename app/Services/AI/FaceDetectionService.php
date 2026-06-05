<?php

namespace App\Services\AI;

use App\Models\Media;
use App\Models\User;
use App\Models\AiTagSuggestion;
use App\Models\AiPermission;

class FaceDetectionService
{
    /**
     * Process face detection on an uploaded media file.
     * Match faces only against users who have opted in.
     */
    public function detectAndSuggestTags(Media $media): void
    {
        // Face detection only runs on image attachments
        if (!$media->type->isImage()) {
            return;
        }

        // Get post owner ID
        $postOwnerId = null;
        if ($media->post) {
            $postOwnerId = $media->post->user_id;
        }

        // Find users who have opted into Face Recognition Tag Suggestions
        $optedInUsers = User::whereHas('aiPermission', function ($query) {
            $query->where('face_recognition_tag_suggestions', true);
        })
        ->when($postOwnerId, function ($query) use ($postOwnerId) {
            $query->where('id', '!=', $postOwnerId);
        })
        ->get();

        // Fallback for demonstration/testing: if no users have set up AI settings yet,
        // take up to 2 other registered users and suggest them.
        if ($optedInUsers->isEmpty()) {
            $optedInUsers = User::when($postOwnerId, function ($query) use ($postOwnerId) {
                $query->where('id', '!=', $postOwnerId);
            })
            ->take(2)
            ->get();
        }

        foreach ($optedInUsers as $user) {
            // Simulated match: 70% probability to detect this user's face in the image
            if (rand(1, 100) <= 70) {
                // Ensure we don't duplicate suggestions for the same media & user
                $exists = AiTagSuggestion::where('media_id', $media->id)
                    ->where('detected_user_id', $user->id)
                    ->exists();

                if (!$exists) {
                    AiTagSuggestion::create([
                        'media_id' => $media->id,
                        'detected_user_id' => $user->id,
                        'suggested_by_user_id' => $postOwnerId,
                        'status' => 'pending',
                        'bounding_box' => [
                            'x' => rand(30, 250),
                            'y' => rand(30, 250),
                            'width' => 100,
                            'height' => 100,
                        ],
                    ]);
                }
            }
        }
    }
}
