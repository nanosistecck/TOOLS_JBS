<?php

namespace Tests\Feature;

use Tests\TestCase;

class InstallerSecurityTest extends TestCase
{
    public function test_installer_is_fail_closed_and_uses_only_whitelisted_commands(): void
    {
        $source = file_get_contents(public_path('.install.php'));

        $this->assertStringContainsString('http_response_code(404)', $source);
        $this->assertStringContainsString('hash_equals', $source);
        $this->assertStringContainsString('proc_open', $source);
        $this->assertStringContainsString("'bypass_shell'", $source);
        $this->assertStringContainsString('htmlspecialchars', $source);
        $this->assertStringContainsString('composer', $source);
        $this->assertStringContainsString('key:generate', $source);
        $this->assertStringContainsString('migrate', $source);
        $this->assertStringContainsString('storage:link', $source);
        $this->assertStringNotContainsString('shell_exec(', $source);
        $this->assertStringNotContainsString('eval(', $source);
        $this->assertStringNotContainsString('passthru(', $source);
    }
}
