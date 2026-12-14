<?php

namespace App\Domains\Messaging;

use Illuminate\Support\Facades\DB;

/** A block stops contact between two people in both directions. */
final class Blocks
{
    public function add(int $blocker, int $blocked): void
    {
        DB::table('user_blocks')->insertOrIgnore(['blocker_id' => $blocker, 'blocked_id' => $blocked, 'created_at' => now()]);
    }

    public function remove(int $blocker, int $blocked): void
    {
        DB::table('user_blocks')->where(['blocker_id' => $blocker, 'blocked_id' => $blocked])->delete();
    }

    public function has(int $blocker, int $blocked): bool
    {
        return DB::table('user_blocks')->where(['blocker_id' => $blocker, 'blocked_id' => $blocked])->exists();
    }

    public function between(int $a, int $b): bool
    {
        return $this->has($a, $b) || $this->has($b, $a);
    }
}
