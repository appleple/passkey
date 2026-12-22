<?php

namespace Acms\Plugins\Passkey;

use Field;
use Acms\Services\Facades\Login;

/**
 * a-blog cms のバージョン差を吸収する互換レイヤー。
 *
 * Ver. 3.1 で管理ログイン（/login/）と会員サインイン（/signin/）が分離され、
 * 関連 API が大きく変わった。3.0 以前との差分はすべてこのクラスに集約する。
 *
 * | 項目             | 3.1 以降                        | 3.0 以前                  |
 * |------------------|---------------------------------|---------------------------|
 * | ログインPOST     | ACMS_POST_Member_Admin_Login    | ACMS_POST_Login_Auth      |
 * | ログイン画面判定 | IS_SYSTEM_LOGIN_PAGE            | なし（マークアップで判定）|
 * | セッション生成   | generateSession($uid)           | generateSession($user)    |
 * | ログイン可能権限 | Login::getAdminLoginAuth()      | なし（制限なし）          |
 * | ログイン判定     | Login::isLoggedIn()             | なし（SUID で判定）       |
 *
 * バージョンの境目が 3.1 ではない差分もここで吸収する。
 *
 * | 項目                 | 差分                                                         |
 * |----------------------|--------------------------------------------------------------|
 * | DB::query() の引数   | 3.2 以降は配列、3.1 以前は文字列 → rawSql()                  |
 * | 403 応答             | die403() は 3.0.48 で追加 → forbidden()                      |
 * | 設置ディレクトリ     | サブディレクトリ設置では URL に DIR_OFFSET が付く → bundleUrl() |
 * | Login サービスの API | IP 制限・ログイン経路の判定は版で名前や有無が違う → loginServiceHas() |
 */
class Compat
{
    /**
     * 3.0 以前かどうか。
     * 管理ログイン専用の POST モジュールの有無で判定する（3.1 の会員機能刷新で追加された）。
     *
     * @return bool
     */
    public static function isLegacy(): bool
    {
        return !class_exists('ACMS_POST_Member_Admin_Login');
    }

    /**
     * ログイン済みか。
     * 3.0 の Login サービスは isLoggedIn() を持たないため SUID で判定する。
     *
     * @return bool
     */
    public static function isLoggedIn(): bool
    {
        // 本体の Login::isLoggedIn() は引数なしだとセッションユーザー ID の検査と
        // 等価なので、SUID をそのまま使う。ファサードは __callStatic で動的解決する
        // ため method_exists() による存在確認ができず、分岐しても意味がない。
        return defined('SUID') && (bool)SUID;
    }

    /**
     * 現在のリクエストがログイン画面かどうか。
     * 3.0 には IS_SYSTEM_LOGIN_PAGE が無いため、レスポンス中のログインボタンで判定する。
     *
     * @param string $res レスポンス HTML
     * @return bool
     */
    public static function isLoginPage(string $res): bool
    {
        if (defined('IS_SYSTEM_LOGIN_PAGE') && IS_SYSTEM_LOGIN_PAGE) {
            return true;
        }
        if (!self::isLegacy()) {
            return false;
        }
        // 3.0: ログイン認証の POST モジュールを持つフォームがあればログイン画面
        return strpos($res, 'ACMS_POST_Login_Auth') !== false;
    }

    /**
     * パスキーログインボタンの差し込み位置の候補。先に見つかったものを使う。
     *
     * position は挿入方法：
     *   'before'          … marker の直前に挿入
     *   'after-paragraph' … marker 以降で最初に現れる </p> の直後に挿入
     *
     * パスワード入力とログインボタンより後ろに置きたいので、3.0 では
     * 「パスワードをお忘れですか？」の段落の直後を第一候補にする。
     *
     * @return array<int,array{marker:string,position:string}>
     */
    public static function loginButtonAnchors(): array
    {
        return [
            // 3.1 以降：ログインフォーム下部の専用ブロック
            ['marker' => '<div class="acms-admin-login-main-box-bottom">', 'position' => 'before'],
            // 3.0：パスワード再発行リンクの段落の直後（LOGIN_SEGMENT が変わっても一致する）
            ['marker' => 'alt/remind/', 'position' => 'after-paragraph'],
            // 3.0：再発行リンクが無い構成では、ログインボタンの段落の直後
            ['marker' => '<p class="loginAction">', 'position' => 'after-paragraph'],
        ];
    }

    /**
     * 管理ログインの POST モジュールかどうか（設定推奨モーダルの検知用）。
     *
     * @param object $module
     * @return bool
     */
    public static function isAdminLoginModule($module): bool
    {
        foreach (['ACMS_POST_Member_Admin_Login', 'ACMS_POST_Login_Auth'] as $class) {
            if (class_exists($class) && $module instanceof $class) {
                return true;
            }
        }
        return false;
    }

    /**
     * ログインセッションを生成する。
     * 3.0 はユーザー配列、3.1 以降はユーザー ID を受け取る。
     *
     * @param array<string,mixed> $user user テーブルの 1 行
     * @return void
     */
    public static function generateLoginSession(array $user): void
    {
        if (self::isLegacy()) {
            generateSession($user);
            return;
        }
        generateSession(intval($user['user_id']));
    }

    /**
     * パスキーの利用を許可する権限の一覧。
     *
     * 3.1 以降は本体の管理ログイン可能権限に従う。
     * 3.0 はログインが一本化されており本体が権限で制限していないが、
     * バージョンによって挙動が変わると分かりにくいため、本プラグインでは
     * 3.1 以降と同じ権限（読者を除く）に揃える。
     *
     * @return string[]
     */
    public static function allowedLoginAuths(): array
    {
        if (!self::isLegacy()) {
            try {
                return Login::getAdminLoginAuth();
            } catch (\Throwable $e) {
                // 本体に判定が無ければ既定値で代替する
            }
        }
        return ['administrator', 'editor', 'contributor'];
    }

    /**
     * ログイン中のユーザーがパスキーを利用できる権限か。
     *
     * 画面の表示可否（モーダル・自分のパスキー管理ページ）の判定に使う。
     * 認証そのものの可否は Engine::checkAdminLoginEligibility() が判定する。
     *
     * @return bool
     */
    public static function isPasskeyAllowedForCurrentUser(): bool
    {
        if (!self::isLoggedIn()) {
            return false;
        }
        return self::isPasskeyAllowedForUser(intval(SUID));
    }

    /**
     * 指定ユーザーがパスキーを利用できる権限か。
     *
     * @param int $uid
     * @return bool
     */
    public static function isPasskeyAllowedForUser(int $uid): bool
    {
        if ($uid < 1 || !class_exists('ACMS_RAM')) {
            return false;
        }
        try {
            $auth = (string)\ACMS_RAM::userAuth($uid);
        } catch (\Throwable $e) {
            // 権限を判定できない場合は安全側に倒して不許可とする
            // （ここで例外を通すと画面全体が停止してしまう）
            return false;
        }
        return in_array($auth, self::allowedLoginAuths(), true);
    }

    /**
     * 現在のブログ・URL がログインページとして正当か（POST の経路チェック用）。
     *
     * Login::canLoginPage() が無い本体（3.0 / 3.1 と 3.2 の前半）では素通しする
     * （呼び出し側では後続のログイン状態チェックが継続する）。
     *
     * @return bool
     */
    public static function isValidLoginRoute(): bool
    {
        if (self::isLegacy() || !self::loginServiceHas('canLoginPage')) {
            return true;
        }
        try {
            return (bool)Login::canLoginPage(BID, LOGIN_SEGMENT);
        } catch (\Throwable $e) {
            return true;
        }
    }

    /**
     * 本体の Login サービスが指定のメソッドを持つか。
     *
     * ファサード（Login::xxx()）は __callStatic で動的に解決するため method_exists() が使えない。
     * また Ver. 3.1 の前半のファサードは、未定義メソッドを呼んでも例外を投げず null を返す。
     * 例外の有無では判定できないので、サービスの実体を調べる。
     *
     * @param string $method
     * @return bool
     */
    public static function loginServiceHas(string $method): bool
    {
        try {
            return is_callable([\App::make('login'), $method]);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * 現在の IP からログインが許可されているか。
     *
     * 管理ログイン用の IP 制限は 3.1 以降の機能で、3.0 には存在しない。
     * 3.0 では制限そのものが無いため常に許可する（塞ぐべき抜け道が無い）。
     *
     * 判定の API は本体のバージョンで名前が違う。パスワードログインと同じ判定を使う
     * （省略すると IP 制限の抜け道になる）。
     *   - canAccessAdminLoginFromCurrentIp() … 新しい 3.1 / 3.2
     *   - accessRestricted(true)             … それ以前の 3.1 / 3.2（許可なら true）
     *
     * @return bool
     */
    public static function canAccessFromCurrentIp(): bool
    {
        if (self::isLegacy()) {
            return true;
        }
        try {
            if (self::loginServiceHas('canAccessAdminLoginFromCurrentIp')) {
                return (bool)Login::canAccessAdminLoginFromCurrentIp();
            }
            if (self::loginServiceHas('accessRestricted')) {
                return (bool)Login::accessRestricted(true);
            }
        } catch (\Throwable $e) {
            // 判定中に失敗した場合は、下の「制限なし」に倒す
        }
        return true; // 本体に判定が無ければ制限なしとみなす
    }

    /**
     * 端末制限を満たしているか。
     *
     * パスワードログインが課している制限をパスキー経路でも必ず踏襲する
     * （省略すると端末制限の抜け道になる）。
     * 3.1 以降は本体の判定に委ね、3.0 は本体と同じロジックを再現する。
     *
     * @param array<string,mixed> $user
     * @return bool
     */
    public static function isAllowedDevice(array $user): bool
    {
        if (!self::isLegacy()) {
            try {
                return (bool)Login::checkAllowedDevice($user);
            } catch (\Throwable $e) {
                return true; // 本体に判定が無ければ制限なしとみなす
            }
        }

        // 3.0: ACMS_POST_Login_Auth::postValidate() と同じ判定
        //      管理者は対象外。Cookie と UA のハッシュが一致しなければ拒否
        if (($user['user_auth'] ?? '') === 'administrator') {
            return true;
        }
        if (($user['user_login_terminal_restriction'] ?? '') !== 'on') {
            return true;
        }
        if (!class_exists('Field') || !defined('UA')) {
            // 判定材料が無い場合は安全側に倒して拒否する
            return false;
        }
        $cookie = Field::singleton('cookie');
        return $cookie->get('acms_config_login_terminal_restriction') === sha1('permission' . UA);
    }

    /**
     * 手書きの SQL 文字列を、その本体の DB::query() が受け付ける形式にして返す。
     *
     * Ver. 3.2 で SQL ヘルパーがプリペアドステートメントに対応し、DB::query() は
     * ['sql' => ..., 'params' => ...] の配列を受け取る仕様になった。3.2 以降に文字列を渡すと
     * InvalidArgumentException('Invalid SQL format') になりうる。
     * 3.1 以前は逆に文字列しか受け付けない。
     *
     * バージョン番号ではなく、SQL ビルダーの get() が返す型で判定する
     * （ビルダーが返す形式は、その本体の DB::query() が必ず受け付ける）。
     *
     * @param string $sql
     * @return string|array{sql: string, params: array<int, mixed>}
     */
    public static function rawSql(string $sql)
    {
        static $useArray = null;
        if ($useArray === null) {
            $useArray = is_array(\SQL::newSelect('user')->get(dsn()));
        }
        return $useArray ? ['sql' => $sql, 'params' => []] : $sql;
    }

    /**
     * 同梱 JS（bundle/）の URL を、CMS の設置場所に合わせて返す（末尾スラッシュ付き）。
     *
     * CMS をサブディレクトリ（例: /media/）に設置していると、サイトルート基準の
     * "/extension/plugins/..." では 404 になる。本体が算出する DIR_OFFSET
     * （ルート設置なら空、サブディレクトリなら "media/" など）を前置する。
     *
     * 管理画面のテンプレート（template/admin/*.html）は本体のテンプレートエンジンがパスを
     * 解決するため不要。Hook がレスポンスへ直接差し込む HTML だけが対象。
     *
     * @param string|null $dirOffset 省略時は本体の DIR_OFFSET を使う
     * @return string
     */
    public static function bundleUrl(?string $dirOffset = null): string
    {
        if ($dirOffset === null) {
            $dirOffset = defined('DIR_OFFSET') ? (string)DIR_OFFSET : '';
        }
        $dirOffset = trim($dirOffset, '/');
        $pluginDir = trim(defined('PLUGIN_DIR') ? (string)PLUGIN_DIR : 'extension/plugins', '/');

        return '/' . ($dirOffset !== '' ? $dirOffset . '/' : '') . $pluginDir . '/Passkey/bundle/';
    }

    /**
     * 403 を返して終了する。
     * 本体の die403() は Ver. 3.0.48 で追加されたため、それ以前では自前で応答する。
     *
     * @return void
     */
    public static function forbidden(): void
    {
        if (function_exists('die403')) {
            die403();
        }
        if (!headers_sent()) {
            http_response_code(403);
        }
        die('403 Forbidden');
    }
}
