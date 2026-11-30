<?php

namespace Tests\Feature;

use Tests\TestCase;

class MysqlReadinessTest extends TestCase
{
    public function test_favorites_does_not_reference_missing_songs_table(): void
    {
        $source = file_get_contents(database_path('migrations/2024_02_26_000009_create_favorites_table.php'));

        $this->assertStringNotContainsString("foreignId('song_id')->constrained", $source);
        $this->assertStringContainsString("unsignedBigInteger('song_id')", $source);
    }

    public function test_string_columns_are_compatible_with_older_mysql_servers(): void
    {
        $source = file_get_contents(app_path('Providers/AppServiceProvider.php'));

        $this->assertStringContainsString('defaultStringLength(191)', $source);
    }

    public function test_mysql_is_the_default_connection_in_example_env(): void
    {
        $source = file_get_contents(base_path('.env.example'));

        $this->assertStringContainsString('DB_CONNECTION=mysql', $source);
    }
}
