<?php

declare(strict_types=1);

namespace Acms\Plugins\Passkey\Tests\Integration;

use Acms\Plugins\Passkey\Compat;
use Acms\Plugins\Passkey\Engine;
use Acms\Plugins\Passkey\Tests\Support\PasskeyTable;
use Acms\Services\Facades\Database;
use Acms\TestingFramework\DatabaseTestCase;
use PHPUnit\Framework\Attributes\Test;
use SQL;

/**
 * Engine の DB 操作（一覧・削除・ユーザー取得）の検証。
 *
 * テーブルはクラスの開始時に install() で作り、このクラスが作った場合だけ終了時に削除する。
 * 行の追加・削除は DatabaseTestCase がテストごとにロールバックする。
 */
final class EngineDatabaseTest extends DatabaseTestCase
{
    private static bool $createdTable = false;

    private Engine $engine;

    private int $uid;

    private int $otherUid;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        try {
            if (!PasskeyTable::exists()) {
                PasskeyTable::install();
                self::$createdTable = true;
            }
        } catch (\Throwable $th) {
            // DB に接続できないときは、各テストが DatabaseTestCase::setUp() でスキップされる。
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$createdTable) {
            PasskeyTable::drop();
            self::$createdTable = false;
        }
        parent::tearDownAfterClass();
    }

    protected function setUpDatabase(): void
    {
        $blogId = $this->createTestBlog();
        $this->uid = $this->createTestUser([
            'user_blog_id' => $blogId,
            'user_name' => 'パスキー利用者',
            'user_login_expire' => '9999-12-31',
        ]);
        $this->otherUid = $this->createTestUser([
            'user_blog_id' => $blogId,
            'user_login_expire' => '9999-12-31',
        ]);
        $this->engine = new Engine('テストサイト', 'example.test');
    }

    private function insertPasskey(int $uid, string $credentialId, string $createdAt): int
    {
        $sql = SQL::newInsert('passkey');
        $sql->addInsert('passkey_user_id', $uid);
        $sql->addInsert('passkey_credential_id', $credentialId);
        $sql->addInsert('passkey_public_key', 'dummy-public-key');
        $sql->addInsert('passkey_sign_count', '0');
        $sql->addInsert('passkey_created_at', $createdAt);
        Database::query($sql->get(dsn()), 'exec');

        // Engine::verifyRegister() と同じ方法で採番された ID を取得する
        return (int) Database::query(Compat::rawSql('SELECT LAST_INSERT_ID()'), 'one');
    }

    #[Test]
    public function 登録した行のIDをLAST_INSERT_IDで取得できる(): void
    {
        $id = $this->insertPasskey($this->uid, 'cred-1', '2026-01-01 00:00:00');

        $this->assertGreaterThan(0, $id);
        $this->assertSame(1, $this->countTestData('passkey', ['passkey_id' => $id]));
    }

    #[Test]
    public function ユーザーのパスキーを新しい順に返す(): void
    {
        $this->insertPasskey($this->uid, 'cred-old', '2026-01-01 00:00:00');
        $this->insertPasskey($this->uid, 'cred-new', '2026-02-01 00:00:00');
        $this->insertPasskey($this->otherUid, 'cred-other', '2026-03-01 00:00:00');

        $rows = $this->engine->listByUser($this->uid);

        $this->assertSame(['cred-new', 'cred-old'], array_column($rows, 'passkey_credential_id'));
    }

    #[Test]
    public function ユーザーのcredential_idの一覧を返す(): void
    {
        $this->insertPasskey($this->uid, 'cred-1', '2026-01-01 00:00:00');
        $this->insertPasskey($this->otherUid, 'cred-other', '2026-01-01 00:00:00');

        $this->assertSame(['cred-1'], $this->engine->getCredentialIdsByUser($this->uid));
        $this->assertSame([], $this->engine->getCredentialIdsByUser(999999999));
    }

    #[Test]
    public function 全件の一覧にはユーザー情報が付く(): void
    {
        $this->insertPasskey($this->uid, 'cred-1', '2026-01-01 00:00:00');

        $mine = array_values(array_filter(
            $this->engine->listAll(),
            static fn (array $row): bool => $row['passkey_credential_id'] === 'cred-1'
        ));

        $this->assertCount(1, $mine);
        $this->assertSame('パスキー利用者', $mine[0]['user_name']);
    }

    #[Test]
    public function 本人のパスキーだけを削除できる(): void
    {
        $id = $this->insertPasskey($this->uid, 'cred-1', '2026-01-01 00:00:00');

        $this->assertFalse($this->engine->delete($id, $this->otherUid));
        $this->assertSame(1, $this->countTestData('passkey', ['passkey_id' => $id]));

        $this->assertTrue($this->engine->delete($id, $this->uid));
        $this->assertSame(0, $this->countTestData('passkey', ['passkey_id' => $id]));
    }

    #[Test]
    public function 管理者用の削除は削除した行を返す(): void
    {
        $id = $this->insertPasskey($this->uid, 'cred-1', '2026-01-01 00:00:00');

        $deleted = $this->engine->deleteById($id);

        $this->assertIsArray($deleted);
        $this->assertSame('cred-1', $deleted['passkey_credential_id']);
        $this->assertSame(0, $this->countTestData('passkey', ['passkey_id' => $id]));
        $this->assertNull($this->engine->deleteById($id));
    }

    #[Test]
    public function 有効なユーザーだけを取得する(): void
    {
        $closedUid = $this->createTestUser([
            'user_status' => 'close',
            'user_login_expire' => '9999-12-31',
        ]);
        $expiredUid = $this->createTestUser([
            'user_login_expire' => '2000-01-01',
        ]);

        $user = $this->engine->loadUser($this->uid);

        $this->assertIsArray($user);
        $this->assertSame($this->uid, (int) $user['user_id']);
        $this->assertNull($this->engine->loadUser($closedUid));
        $this->assertNull($this->engine->loadUser($expiredUid));
    }
}
