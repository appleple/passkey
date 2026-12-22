<?php

declare(strict_types=1);

namespace Acms\Plugins\Passkey\Tests\Unit;

use Acms\TestingFramework\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * ログイン画面へ差し込む HTML（template/admin-login.html）の検証。
 *
 * この HTML は本体のテンプレートエンジンを通らないため、JS の URL を固定で書くと
 * サブディレクトリ設置で 404 になる。Hook がプレースホルダーを置き換える前提を守る。
 */
final class LoginTemplateTest extends TestCase
{
    private function template(): string
    {
        $path = __DIR__ . '/../../../extension/plugins/Passkey/template/admin-login.html';
        $this->assertFileExists($path);

        return (string) file_get_contents($path);
    }

    #[Test]
    public function JSのURLはプレースホルダーで書かれている(): void
    {
        $this->assertStringContainsString('src="{{PASSKEY_BUNDLE_URL}}passkey-login.js', $this->template());
    }

    #[Test]
    public function サイトルート基準の固定パスを含まない(): void
    {
        $this->assertStringNotContainsString('"/extension/plugins/', $this->template());
    }

    #[Test]
    public function JSが参照するボタンのIDを持つ(): void
    {
        $this->assertStringContainsString('id="js-acms-passkey-adminlogin-btn"', $this->template());
    }
}
