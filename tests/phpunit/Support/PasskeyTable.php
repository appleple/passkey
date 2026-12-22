<?php

declare(strict_types=1);

namespace Acms\Plugins\Passkey\Tests\Support;

use Acms\Plugins\Passkey\Compat;
use Acms\Plugins\Passkey\ServiceProvider;
use Acms\Services\Facades\Database;

/**
 * テスト用 DB 上の passkey テーブルを操作するヘルパー。
 *
 * CREATE / DROP TABLE は暗黙コミットされ、DatabaseTestCase のロールバックでは戻らない。
 * そのため「このテストが作ったテーブルだけを消す」ことを呼び出し側で守る。
 */
final class PasskeyTable
{
    public static function name(): string
    {
        return DB_PREFIX . 'passkey';
    }

    public static function exists(): bool
    {
        return (bool) Database::query(Compat::rawSql("SHOW TABLES LIKE '" . self::name() . "'"), 'one');
    }

    /**
     * プラグインの install() でテーブルを作る。
     */
    public static function install(): void
    {
        (new ServiceProvider())->install();
    }

    public static function drop(): void
    {
        Database::query(Compat::rawSql('DROP TABLE IF EXISTS `' . self::name() . '`'), 'exec');
    }

    /**
     * @return string[]
     */
    public static function columns(): array
    {
        $rows = Database::query(Compat::rawSql('SHOW COLUMNS FROM `' . self::name() . '`'), 'all');

        return array_map(static fn (array $row): string => (string) $row['Field'], is_array($rows) ? $rows : []);
    }
}
