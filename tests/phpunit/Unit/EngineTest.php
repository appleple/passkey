<?php

declare(strict_types=1);

namespace Acms\Plugins\Passkey\Tests\Unit;

use Acms\Plugins\Passkey\Engine;
use Acms\TestingFramework\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class EngineTest extends TestCase
{
    #[Test]
    public function 日時を日付と時刻のテンプレート変数に分ける(): void
    {
        $this->assertSame(
            [
                'passkey_created_at' => '2026-01-02 03:04:05',
                'passkey_created_date' => '2026/01/02',
                'passkey_created_time' => '03:04',
            ],
            Engine::datetimeVars('passkey_created', '2026-01-02 03:04:05')
        );
    }

    #[Test]
    public function 日時が無いときはダッシュを返す(): void
    {
        $expected = [
            'passkey_last_used_at' => '—',
            'passkey_last_used_date' => '—',
            'passkey_last_used_time' => '',
        ];

        $this->assertSame($expected, Engine::datetimeVars('passkey_last_used', null));
        $this->assertSame($expected, Engine::datetimeVars('passkey_last_used', ''));
        $this->assertSame($expected, Engine::datetimeVars('passkey_last_used', '日時ではない文字列'));
    }

    #[Test]
    public function 既知のAAGUIDは認証器の表示名を返す(): void
    {
        $this->assertSame('Apple iCloud Keychain', Engine::aaguidLabel('fbfc3007-154e-4ecc-8c0b-6e020557d7bd'));
    }

    #[Test]
    public function 未知または空のAAGUIDはnullを返す(): void
    {
        $this->assertNull(Engine::aaguidLabel('11111111-2222-3333-4444-555555555555'));
        $this->assertNull(Engine::aaguidLabel(''));
        $this->assertNull(Engine::aaguidLabel(null));
    }

    #[Test]
    public function 設定値をそのまま返す(): void
    {
        $engine = new Engine('サイト名', 'example.test', 'required');

        $this->assertSame('サイト名', $engine->getRpName());
        $this->assertSame('example.test', $engine->getRpId());
        $this->assertSame('required', $engine->getUserVerification());
    }
}
