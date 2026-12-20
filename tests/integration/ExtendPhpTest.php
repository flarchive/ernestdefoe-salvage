<?php

namespace ErnestDefoe\Salvage\Tests\integration;

use ErnestDefoe\Salvage\Settings;
use ErnestDefoe\Salvage\Work\Mirror;
use PHPUnit\Framework\Attributes\Test;

/**
 * extend.php runs on every request. Reading one of Salvage's own class
 * constants there autoloads the class at boot, which can take every request
 * down while a deploy is updating Composer's files. These keep extend.php free
 * of them, and its string literals in step with the constants they stand for.
 */
class ExtendPhpTest extends SalvageTestCase
{
    #[Test]
    public function extend_php_never_reads_a_class_constant(): void
    {
        $code = '';
        foreach (token_get_all((string) file_get_contents(__DIR__.'/../../extend.php')) as $token) {
            // Comments may name them; code may not.
            if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            $code .= is_array($token) ? $token[1] : $token;
        }

        // Foo::class is only a string and loads nothing; Foo::CONSTANT loads Foo.
        $this->assertDoesNotMatchRegularExpression('/\w::(?!class\b)[A-Z_][A-Z0-9_]*\b/', $code);
        $this->assertStringNotContainsString('ErnestDefoe\Salvage\Settings', $code);
    }

    #[Test]
    public function every_default_in_settings_is_registered_with_the_same_value(): void
    {
        $defaults = $this->app()->getContainer()->make('flarum.settings.default');

        foreach (Settings::DEFAULTS as $key => $value) {
            $this->assertTrue($defaults->has($key), "default registered for $key");
            $this->assertSame($value, $defaults->get($key), "default for $key");
        }
        $this->assertCount(count(Settings::DEFAULTS), $defaults->filter(fn ($v, $k) => str_starts_with($k, 'ernestdefoe-salvage.')));
    }

    #[Test]
    public function the_mirror_disk_is_registered_under_the_name_mirror_uses(): void
    {
        $disks = $this->app()->getContainer()->make('flarum.filesystem.disks');

        $this->assertArrayHasKey(Mirror::DISK, $disks);
    }
}
