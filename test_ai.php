<?php

// Boot Laravel standard CLI
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "--- DUMPING AI DATABASE TABLES ---" . PHP_EOL;

// 1. Users
$users = \App\Models\User::all();
echo "Total users: " . $users->count() . PHP_EOL;

// 2. AI Profiles
$profiles = \DB::table('ai_profiles')->get();
echo "Total AI Profiles: " . $profiles->count() . PHP_EOL;
foreach ($profiles as $p) {
    echo "  Profile ID: {$p->id}, User ID: {$p->user_id}, Status: {$p->avatar_status}, Model: {$p->model_name}" . PHP_EOL;
}

// 3. AI Training Assets
$assets = \DB::table('ai_training_assets')->get();
echo "Total AI Training Assets: " . $assets->count() . PHP_EOL;
foreach ($assets as $a) {
    echo "  Asset ID: {$a->id}, User ID: {$a->user_id}, Path: {$a->file_path}, Type: {$a->type}, Angle: {$a->angle}" . PHP_EOL;
}

// 4. AI Permissions
$permissions = \DB::table('ai_permissions')->get();
echo "Total AI Permissions: " . $permissions->count() . PHP_EOL;
foreach ($permissions as $pm) {
    echo "  Permission ID: {$pm->id}, User ID: {$pm->user_id}, Avatar Part: {$pm->avatar_participation}, Image Gen: {$pm->image_generation}, Video Gen: {$pm->video_generation}" . PHP_EOL;
}

// 5. AI Generation History
$history = \DB::table('ai_generation_history')->get();
echo "Total AI Generation History: " . $history->count() . PHP_EOL;
foreach ($history as $h) {
    echo "  History ID: {$h->id}, User ID: {$h->user_id}, Prompt: {$h->prompt}, Content Type: {$h->content_type}" . PHP_EOL;
}

// 6. AI Generation Jobs
$jobs = \DB::table('ai_generation_jobs')->get();
echo "Total AI Generation Jobs: " . $jobs->count() . PHP_EOL;
foreach ($jobs as $j) {
    echo "  Job ID: {$j->id}, User ID: {$j->user_id}, Prompt: {$j->prompt}, Status: {$j->status}, Cost: {$j->cost}" . PHP_EOL;
}
