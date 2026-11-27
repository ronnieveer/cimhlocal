<?php

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Sessions table already exists in backup - mark migration as done
if (! DB::table('migrations')->where('migration', '2026_09_10_000001_create_sessions_table')->exists()) {
    DB::table('migrations')->insert(['migration' => '2026_09_10_000001_create_sessions_table', 'batch' => 1]);
    echo "Sessions migration recorded.\n";
} else {
    echo "Sessions migration already recorded.\n";
}
echo "Done.\n";
