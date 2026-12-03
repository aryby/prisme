<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $field = config('page-content')['emails.admin-user-message.signature'];

        DB::table('page_contents')->insertOrIgnore([
            'key' => 'emails.admin-user-message.signature',
            'label' => $field['label'],
            'content' => $field['default'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Cache::forget('page-content');
    }

    public function down(): void
    {
        DB::table('page_contents')
            ->where('key', 'emails.admin-user-message.signature')
            ->delete();

        Cache::forget('page-content');
    }
};
