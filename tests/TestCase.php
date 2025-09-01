<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Seed the database before each test.
     */
    protected bool $seed = true;

    /**
     * The seeder class to use by default.
     */
    protected string $seeder = \Database\Seeders\DatabaseSeeder::class;
}
