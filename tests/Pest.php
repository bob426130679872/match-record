<?php

use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests are bound to the application's TestCase. Tests that need a
| fresh database should use RefreshDatabase explicitly.
|
*/

pest()->extend(TestCase::class)
    ->in('Feature');
