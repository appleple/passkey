<?php

declare(strict_types=1);

namespace Acms\Plugins\Passkey\Tests\Integration;

use Acms\Plugins\Passkey\Compat;
use Acms\Services\Facades\Database;
use Acms\TestingFramework\DatabaseTestCase;
use PHPUnit\Framework\Attributes\Test;
use SQL;

/**
 * 手書きの SQL を DB::query() へ渡す形式の検証。
 *
 * Ver. 3.2.0 - 3.2.10 の DB::query() は ['sql' => ..., 'params' => ...] の配列しか受け付けず、
 * 文字列を渡すと InvalidArgumentException('Invalid SQL format') でインストールに失敗していた。
 */
final class RawSqlTest extends DatabaseTestCase
{
    #[Test]
    public function SQLビルダーと同じ形式で返す(): void
    {
        $builder = SQL::newSelect('user')->get(dsn());
        $raw = Compat::rawSql('SELECT 1');

        $this->assertSame(gettype($builder), gettype($raw));
        if (is_array($raw)) {
            $this->assertSame(['sql' => 'SELECT 1', 'params' => []], $raw);
        } else {
            $this->assertSame('SELECT 1', $raw);
        }
    }

    #[Test]
    public function 返した形式のままDBで実行できる(): void
    {
        $this->assertSame(1, (int) Database::query(Compat::rawSql('SELECT 1'), 'one'));
    }
}
