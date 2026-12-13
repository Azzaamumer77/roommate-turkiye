<?php

use App\Domains\Identity\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Kit tests are PHPUnit classes and set themselves up; these are Pest files.
pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature/Phase1', 'Feature/Phase2');
pest()->extend(TestCase::class)->in('Arch');

function user(array $attributes = []): User
{
    return User::factory()->create($attributes);
}

function staff(StaffRole $role): User
{
    return user()->assignRole($role->value);
}
