<?php

namespace Tests\Feature;

use Tests\TestCase;

class AppVersionTest extends TestCase
{
    public function test_config_version_matches_version_file(): void
    {
        $fileVersion = trim(file_get_contents(base_path('version.txt')));

        $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+(-[0-9A-Za-z.-]+)?$/', $fileVersion);
        $this->assertSame($fileVersion, config('app.version'));
    }
}
