<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Kit tests are PHPUnit classes and set themselves up; these are Pest files.
pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature/Phase1');
pest()->extend(TestCase::class)->in('Arch');
