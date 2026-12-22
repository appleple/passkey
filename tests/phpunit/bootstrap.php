<?php

/**
 * PHPUnit 用ブートストラップ。
 *
 *  1. ablogcms/testing-framework の bootstrap が a-blog cms 本体（ACMS_ROOT）を起動する。
 *  2. プラグイン同梱のランタイム依存（lbuchs/webauthn）を、実行時と同じ
 *     extension/plugins/Passkey/vendor から読み込む。
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/ablogcms/testing-framework/bootstrap.php';

require_once __DIR__ . '/../../extension/plugins/Passkey/vendor/autoload.php';
