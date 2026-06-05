<?php

namespace App\Http\Controllers\Api\User\Music;

use App\Models\Song;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Traits\Http\Api\SupportsApiResponses;

class MusicController extends Controller
{
    use SupportsApiResponses;

    /**
     * Get list of all licensed songs with optional filters (genre, mood, query).
     */
    public function getSongs(Request $request)
    {
        $genre = $request->query('genre');
        $mood = $request->query('mood');
        $search = $request->query('query');
        $userCountry = $request->header('CF-IPCountry', 'US'); // Grab country from cloudflare or fallback to US

        $query = Song::active();

        if ($genre) {
            $query->where('genre', 'like', "%{$genre}%");
        }

        if ($mood) {
            $query->where('mood', 'like', "%{$mood}%");
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('artist', 'like', "%{$search}%");
            });
        }

        $songs = $query->get()->filter(function($song) use ($userCountry) {
            // Restriction system check (allowed_regions)
            $allowed = json_decode($song->allowed_regions, true) ?? ['*'];
            if (in_array('*', $allowed)) {
                return true;
            }
            return in_array(strtoupper($userCountry), array_map('strtoupper', $allowed));
        })->values();

        return $this->responseSuccess([
            'data' => $songs
        ]);
    }

    /**
     * Get details of a single song.
     */
    public function getSong($id)
    {
        $song = Song::active()->find($id);

        if (!$song) {
            return $this->responseError([
                'message' => 'Song not found or is currently unavailable.'
            ], 404);
        }

        return $this->responseSuccess([
            'data' => $song
        ]);
    }
}
