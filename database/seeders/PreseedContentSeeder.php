<?php

namespace Database\Seeders;

use App\Models\Song;
use App\Models\User;
use App\Models\Post;
use App\Enums\User\UserRole;
use App\Enums\User\UserType;
use App\Enums\User\UserStatus;
use App\Enums\Post\PostType;
use App\Enums\Post\PostStatus;
use App\Enums\Media\MediaType;
use App\Enums\Media\MediaStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PreseedContentSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Songs
        if (Song::count() === 0) {
            $songs = [
                [
                    'title' => 'Summer Chill Lounge',
                    'artist' => 'Lofi Hour',
                    'duration' => 372,
                    'cover_url' => 'https://images.unsplash.com/photo-1518173946687-a4c8a383392e?w=300&h=300&fit=crop',
                    'audio_url' => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3',
                    'mood' => 'Chill',
                    'genre' => 'Lofi',
                    'rights' => 'Royalty-free',
                    'allowed_regions' => ['*'],
                    'is_active' => true,
                ],
                [
                    'title' => 'Sunny Afternoon Beats',
                    'artist' => 'Sunset Waves',
                    'duration' => 425,
                    'cover_url' => 'https://images.unsplash.com/photo-1501854140801-50d01698950b?w=300&h=300&fit=crop',
                    'audio_url' => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3',
                    'mood' => 'Happy',
                    'genre' => 'Lofi Hip-Hop',
                    'rights' => 'Royalty-free',
                    'allowed_regions' => ['*'],
                    'is_active' => true,
                ],
                [
                    'title' => 'Retro Sunset Drive',
                    'artist' => 'Future Synth',
                    'duration' => 318,
                    'cover_url' => 'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?w=300&h=300&fit=crop',
                    'audio_url' => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-3.mp3',
                    'mood' => 'Energetic',
                    'genre' => 'Synthwave',
                    'rights' => 'Royalty-free',
                    'allowed_regions' => ['*'],
                    'is_active' => true,
                ],
                [
                    'title' => 'Deep Relaxation',
                    'artist' => 'Zen Forest',
                    'duration' => 302,
                    'cover_url' => 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=300&h=300&fit=crop',
                    'audio_url' => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-4.mp3',
                    'mood' => 'Calm',
                    'genre' => 'Ambient',
                    'rights' => 'Royalty-free',
                    'allowed_regions' => ['*'],
                    'is_active' => true,
                ],
                [
                    'title' => 'Inspiring Tech Future',
                    'artist' => 'Silicon Sound',
                    'duration' => 450,
                    'cover_url' => 'https://images.unsplash.com/photo-1526374965328-7f61d4dc18c5?w=300&h=300&fit=crop',
                    'audio_url' => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-5.mp3',
                    'mood' => 'Focused',
                    'genre' => 'Tech Electro',
                    'rights' => 'Royalty-free',
                    'allowed_regions' => ['*'],
                    'is_active' => true,
                ]
            ];

            foreach ($songs as $song) {
                Song::create($song);
            }
        }

        // 2. Seed Verified Accounts
        $verifiedAccounts = [
            [
                'username' => 'elonmusk_official',
                'first_name' => 'Elon',
                'last_name' => 'Musk',
                'email' => 'elon@tesla.com',
                'bio' => 'Mars & Cars, Chips & Dips. Founder Tesla, SpaceX, Neuralink. Demure partner.',
                'avatar' => 'https://images.unsplash.com/photo-1570295999919-56ceb5ecca61?w=150&h=150&fit=crop',
                'cover' => 'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?w=800&h=300&fit=crop',
                'verified' => true,
            ],
            [
                'username' => 'taylorswift_dmr',
                'first_name' => 'Taylor',
                'last_name' => 'Swift',
                'email' => 'taylor@swift.com',
                'bio' => 'Singer-songwriter. Lover of stories, cats, and emerald shades. 💎 Official Demuregram profile.',
                'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=150&h=150&fit=crop',
                'cover' => 'https://images.unsplash.com/photo-1518173946687-a4c8a383392e?w=800&h=300&fit=crop',
                'verified' => true,
            ],
            [
                'username' => 'bbc_news',
                'first_name' => 'BBC',
                'last_name' => 'News',
                'email' => 'news@bbc.co.uk',
                'bio' => 'Truth, integrity, and global journalism. Follow for live news feeds and exclusive documentaries.',
                'avatar' => 'https://images.unsplash.com/photo-1585829365295-ab7cd400c167?w=150&h=150&fit=crop',
                'cover' => 'https://images.unsplash.com/photo-1504711434969-e33886168f5c?w=800&h=300&fit=crop',
                'verified' => true,
            ],
            [
                'username' => 'nike_demure',
                'first_name' => 'Nike',
                'last_name' => 'Athletics',
                'email' => 'info@nike.com',
                'bio' => 'Just Do It. Premium athletics, lifestyle gear, and verified creator program.',
                'avatar' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=150&h=150&fit=crop',
                'cover' => 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?w=800&h=300&fit=crop',
                'verified' => true,
            ]
        ];

        foreach ($verifiedAccounts as $acc) {
            $user = User::where('username', $acc['username'])->first();
            if (!$user) {
                $user = User::create([
                    'username' => $acc['username'],
                    'first_name' => $acc['first_name'],
                    'last_name' => $acc['last_name'],
                    'email' => $acc['email'],
                    'password' => Hash::make('demure_secret_123!'),
                    'bio' => $acc['bio'],
                    'avatar' => $acc['avatar'],
                    'cover' => $acc['cover'],
                    'verified' => $acc['verified'],
                    'verified_at' => now(),
                    'status' => UserStatus::ACTIVE,
                    'role' => UserRole::USER->value,
                    'type' => UserType::AUTHOR,
                    'tips' => json_encode(['min' => 10, 'max' => 500]),
                ]);
            } else {
                $user->update([
                    'type' => UserType::AUTHOR,
                ]);
            }

            // Seed posts for this verified user
            if ($user && Post::where('user_id', $user->id)->count() === 0) {
                if ($user->username === 'elonmusk_official') {
                    // 1. Text Post
                    Post::create([
                        'user_id' => $user->id,
                        'content' => "Starship Flight 5 was absolute cinema! Demure and respectful tower catch. Next stop: Mars! 🚀🌌 #space #spacex #mars #starship",
                        'type' => PostType::TEXT,
                        'status' => PostStatus::ACTIVE,
                    ]);

                    // 2. Video Post (Cyberpunk Filter, synthwave song 3)
                    $post = Post::create([
                        'user_id' => $user->id,
                        'content' => "Taking the Roadster for a spin around the launchpad. Retro future synth vibes in full motion! 🏎️💨 #roadster #tesla #synthwave",
                        'type' => PostType::VIDEO,
                        'status' => PostStatus::ACTIVE,
                    ]);

                    $post->media()->create([
                        'type' => MediaType::VIDEO,
                        'status' => MediaStatus::PROCESSED,
                        'disk' => 'external',
                        'source_path' => "https://assets.mixkit.co/videos/preview/mixkit-futuristic-subway-station-with-neon-lights-42587-large.mp4",
                        'thumbnail_disk' => 'external',
                        'thumbnail_path' => "https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?w=600&h=800&fit=crop",
                        'metadata' => [
                            'video_edits' => [
                                'trim_start' => 0,
                                'trim_end' => 15,
                                'song_id' => 3, // Retro Sunset Drive (Future Synth)
                                'filter_type' => 'cyberpunk',
                                'stickers' => [
                                    ['text' => '🚀', 'x' => 100, 'y' => 120, 'scale' => 1.5, 'rotate' => 15],
                                    ['text' => '🔥', 'x' => 200, 'y' => 300, 'scale' => 2.0, 'rotate' => -10]
                                ]
                            ]
                        ]
                    ]);
                } elseif ($user->username === 'taylorswift_dmr') {
                    // 1. Text Post
                    Post::create([
                        'user_id' => $user->id,
                        'content' => "In my Demure Era now... 💎 Wearing emerald shades and writing new lyrics by the piano. Can't wait for you all to hear. 🎹✨ #folklore #demure #newmusic",
                        'type' => PostType::TEXT,
                        'status' => PostStatus::ACTIVE,
                    ]);

                    // 2. Video Post (Vintage filter, song 1 lofi)
                    $post = Post::create([
                        'user_id' => $user->id,
                        'content' => "Testing out some beautiful lofi beats for my next storytelling session. The ambient vibes are perfect for rain-filled afternoons. 🌧️☕🎧 #lofi #piano #relax",
                        'type' => PostType::VIDEO,
                        'status' => PostStatus::ACTIVE,
                    ]);

                    $post->media()->create([
                        'type' => MediaType::VIDEO,
                        'status' => MediaStatus::PROCESSED,
                        'disk' => 'external',
                        'source_path' => "https://assets.mixkit.co/videos/preview/mixkit-coffee-cup-on-a-rainy-day-39824-large.mp4",
                        'thumbnail_disk' => 'external',
                        'thumbnail_path' => "https://images.unsplash.com/photo-1518173946687-a4c8a383392e?w=600&h=800&fit=crop",
                        'metadata' => [
                            'video_edits' => [
                                'trim_start' => 0,
                                'trim_end' => 10,
                                'song_id' => 1, // Summer Chill Lounge (Lofi Hour)
                                'filter_type' => 'vintage',
                                'stickers' => [
                                    ['text' => '✨', 'x' => 150, 'y' => 100, 'scale' => 1.8, 'rotate' => 0],
                                    ['text' => '🎹', 'x' => 80, 'y' => 220, 'scale' => 1.4, 'rotate' => 45]
                                ]
                            ]
                        ]
                    ]);
                } elseif ($user->username === 'bbc_news') {
                    // 1. Text Post
                    Post::create([
                        'user_id' => $user->id,
                        'content' => "Breaking: Researchers discover ancient emerald ruins in South America dating back over 2,000 years. Read the full exclusive report on our profile. 🗺️🔍 #archaeology #history #bbc",
                        'type' => PostType::TEXT,
                        'status' => PostStatus::ACTIVE,
                    ]);

                    // 2. Video Post (Emerald filter, song 5 tech electro)
                    $post = Post::create([
                        'user_id' => $user->id,
                        'content' => "Explore the future of tech. Silicon Valley's smartest minds are designing AI companions that feel alive, mindful, and very demure. 🤖💻 #technology #ai #science",
                        'type' => PostType::VIDEO,
                        'status' => PostStatus::ACTIVE,
                    ]);

                    $post->media()->create([
                        'type' => MediaType::VIDEO,
                        'status' => MediaStatus::PROCESSED,
                        'disk' => 'external',
                        'source_path' => "https://assets.mixkit.co/videos/preview/mixkit-man-working-on-futuristic-computer-interface-41618-large.mp4",
                        'thumbnail_disk' => 'external',
                        'thumbnail_path' => "https://images.unsplash.com/photo-1526374965328-7f61d4dc18c5?w=600&h=800&fit=crop",
                        'metadata' => [
                            'video_edits' => [
                                'trim_start' => 0,
                                'trim_end' => 20,
                                'song_id' => 5, // Inspiring Tech Future
                                'filter_type' => 'emerald',
                                'stickers' => [
                                    ['text' => '💡', 'x' => 250, 'y' => 80, 'scale' => 1.3, 'rotate' => -15]
                                ]
                            ]
                        ]
                    ]);
                } elseif ($user->username === 'nike_demure') {
                    // 1. Text Post
                    Post::create([
                        'user_id' => $user->id,
                        'content' => "Run your own race. Demure is not about being quiet, it's about being focused. Just Do It. ✔️🏃‍♂️ #justdoit #running #mindset",
                        'type' => PostType::TEXT,
                        'status' => PostStatus::ACTIVE,
                    ]);

                    // 2. Video Post (Vintage filter, song 2 lofi hip hop)
                    $post = Post::create([
                        'user_id' => $user->id,
                        'content' => "Morning routine. High energy, clear target. We're matching our strides to retro synthwaves today. Turn the volume UP. 📈🔥 #athlete #training #nike",
                        'type' => PostType::VIDEO,
                        'status' => PostStatus::ACTIVE,
                    ]);

                    $post->media()->create([
                        'type' => MediaType::VIDEO,
                        'status' => MediaStatus::PROCESSED,
                        'disk' => 'external',
                        'source_path' => "https://assets.mixkit.co/videos/preview/mixkit-man-running-on-a-paved-track-40030-large.mp4",
                        'thumbnail_disk' => 'external',
                        'thumbnail_path' => "https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=600&h=800&fit=crop",
                        'metadata' => [
                            'video_edits' => [
                                'trim_start' => 0,
                                'trim_end' => 12,
                                'song_id' => 2, // Sunny Afternoon Beats
                                'filter_type' => 'vintage',
                                'stickers' => [
                                    ['text' => '✔️', 'x' => 160, 'y' => 140, 'scale' => 2.0, 'rotate' => 0]
                                ]
                            ]
                        ]
                    ]);
                }
            }
        }
    }
}
