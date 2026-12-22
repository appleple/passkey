<?php

declare(strict_types=1);

namespace Acms\Plugins\Passkey\Tests\Unit;

use Acms\Plugins\Passkey\Compat;
use Acms\TestingFramework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class CompatTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function dirOffsetProvider(): array
    {
        return [
            'ルート設置' => ['', '/extension/plugins/Passkey/bundle/'],
            'サブディレクトリ設置' => ['media/', '/media/extension/plugins/Passkey/bundle/'],
            '多段のサブディレクトリ設置' => ['a/b/', '/a/b/extension/plugins/Passkey/bundle/'],
            '前後のスラッシュの有無に左右されない' => ['/media', '/media/extension/plugins/Passkey/bundle/'],
        ];
    }

    #[Test]
    #[DataProvider('dirOffsetProvider')]
    public function 同梱JSのURLにCMSの設置ディレクトリが付く(string $dirOffset, string $expected): void
    {
        $this->assertSame($expected, Compat::bundleUrl($dirOffset));
    }

    #[Test]
    public function 設置ディレクトリを省略すると本体のDIR_OFFSETを使う(): void
    {
        $this->assertSame(Compat::bundleUrl((string) DIR_OFFSET), Compat::bundleUrl());
    }

    #[Test]
    public function die403が無い本体向けの403応答を持つ(): void
    {
        // die403() は Ver. 3.0.48 で追加された。プラグインは Compat::forbidden() を経由して呼ぶ。
        $this->assertTrue(is_callable([Compat::class, 'forbidden']));
    }

    #[Test]
    public function Loginサービスにあるメソッドだけを呼び出し可能と判定する(): void
    {
        // 3.1 の前半はファサードが未定義メソッドの呼び出しで例外を投げず null を返すため、
        // 例外に頼らず、サービスの実体にメソッドがあるかで判定する。
        $this->assertTrue(Compat::loginServiceHas('getAdminLoginAuth'));
        $this->assertFalse(Compat::loginServiceHas('noSuchMethodForPasskeyTest'));
    }

    #[Test]
    public function パスキーログインボタンの差し込み位置の候補は目印と挿入方法を持つ(): void
    {
        $anchors = Compat::loginButtonAnchors();

        $this->assertNotEmpty($anchors);
        foreach ($anchors as $anchor) {
            $this->assertNotSame('', $anchor['marker']);
            $this->assertContains($anchor['position'], ['before', 'after-paragraph']);
        }
    }
}
