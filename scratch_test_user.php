<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::where('email', 'demuregram@gmail.com')->first();
if ($user) {
    echo "USER_FOUND\n";
    print_r($user->toArray());
} else {
    echo "USER_NOT_FOUND\n";
}
