<?php

declare(strict_types=1);

namespace Acms\Plugins\Passkey\Tests\Integration;

use Acms\Plugins\Passkey\Compat;
use Acms\TestingFramework\DatabaseTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * パスワードログインと同じ制限（IP・ログイン経路）を、本体の API に委ねて判定できることの検証。
 *
 * IP 制限の API は本体のバージョンで名前が違う（accessRestricted() → canAccessAdminLoginFromCurrentIp()）。
 * どちらも無い・呼べない場合に「常に拒否」にも「例外」にもならないことを確かめる。
 */
final class LoginRestrictionTest extends DatabaseTestCase
{
    #[Test]
    public function IP制限を設定していなければ許可する(): void
    {
        $this->assertTrue(Compat::canAccessFromCurrentIp());
    }

    #[Test]
    public function ログイン経路の判定は例外を投げずに真偽値を返す(): void
    {
        $this->assertIsBool(Compat::isValidLoginRoute());
    }
}
