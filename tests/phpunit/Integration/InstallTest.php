<?php

declare(strict_types=1);

namespace Acms\Plugins\Passkey\Tests\Integration;

use Acms\Plugins\Passkey\ServiceProvider;
use Acms\Plugins\Passkey\Tests\Support\PasskeyTable;
use Acms\TestingFramework\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * ServiceProvider の install() / uninstall() の検証。
 *
 * CREATE / DROP TABLE は暗黙コミットされるため、トランザクションで包む DatabaseTestCase は使わない。
 * 既に passkey テーブルがある DB（実際にプラグインを入れている DB）では、データを消さないよう実行しない。
 */
final class InstallTest extends TestCase
{
    private bool $created = false;

    protected function setUp(): void
    {
        parent::setUp();

        try {
            $exists = PasskeyTable::exists();
        } catch (\Throwable $th) {
            self::markTestSkipped('データベース接続に失敗しました: ' . $th->getMessage());
        }
        if ($exists) {
            self::markTestSkipped('passkey テーブルが既にある DB では実行しません（テスト専用の DB を使ってください）。');
        }
    }

    protected function tearDown(): void
    {
        if ($this->created) {
            PasskeyTable::drop();
        }
        parent::tearDown();
    }

    #[Test]
    public function インストールでテーブルを作りアンインストールで削除する(): void
    {
        $provider = new ServiceProvider();

        $provider->install();
        $this->created = true;

        $this->assertTrue(PasskeyTable::exists());
        $this->assertSame(
            [
                'passkey_id',
                'passkey_user_id',
                'passkey_credential_id',
                'passkey_public_key',
                'passkey_sign_count',
                'passkey_aaguid',
                'passkey_transports',
                'passkey_nickname',
                'passkey_last_used_at',
                'passkey_created_at',
            ],
            PasskeyTable::columns()
        );

        $provider->uninstall();

        $this->assertFalse(PasskeyTable::exists());
        $this->created = false;
    }
}
