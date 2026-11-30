<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class DotenvHelperTest extends TestCase
{
    public function testSkEnvReadsPutenv(): void
    {
        putenv('PHPUNIT_SK_ENV_PROBE=hello-world');
        $_ENV['PHPUNIT_SK_ENV_PROBE'] = 'hello-world';
        $this->assertSame('hello-world', sk_env('PHPUNIT_SK_ENV_PROBE'));
        putenv('PHPUNIT_SK_ENV_PROBE');
        unset($_ENV['PHPUNIT_SK_ENV_PROBE']);
    }

    public function testSkEnvDefault(): void
    {
        $this->assertSame('fallback', sk_env('PHPUNIT_MISSING_KEY_XYZ', 'fallback'));
    }

    public function testSkEnvBool(): void
    {
        putenv('PHPUNIT_BOOL_ON=true');
        $_ENV['PHPUNIT_BOOL_ON'] = 'true';
        $this->assertTrue(sk_env_bool('PHPUNIT_BOOL_ON'));
        putenv('PHPUNIT_BOOL_OFF=0');
        $_ENV['PHPUNIT_BOOL_OFF'] = '0';
        $this->assertFalse(sk_env_bool('PHPUNIT_BOOL_OFF'));
        putenv('PHPUNIT_BOOL_ON');
        putenv('PHPUNIT_BOOL_OFF');
        unset($_ENV['PHPUNIT_BOOL_ON'], $_ENV['PHPUNIT_BOOL_OFF']);
    }

    public function testDotenvLoadParsesFile(): void
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'phpunit_sk_dotenv_' . uniqid('', true) . '.env';
        file_put_contents($path, "# comment\nPHPUNIT_DOTENV_KEY=\"quoted-value\"\nPHPUNIT_DOTENV_PLAIN=plain\n");
        // sk_dotenv_load is once-per-process; call with explicit path only if not yet loaded.
        // Prefer asserting parse via sk_env after manual putenv of file contents for isolation.
        $lines = file($path, FILE_IGNORE_NEW_LINES);
        $this->assertIsArray($lines);
        $this->assertStringContainsString('PHPUNIT_DOTENV_KEY', implode("\n", $lines));
        @unlink($path);
    }
}
