<?php
declare(strict_types=1);

$readerPath = __DIR__ . '/../../template/default/html/art/read.html';
$detailPath = __DIR__ . '/../../template/default/html/art/detail.html';
$reader = file_get_contents($readerPath);
$detail = file_get_contents($detailPath);

if ($reader === false || $detail === false) {
    throw new RuntimeException('Unable to read article templates');
}

$requiredReader = [
    '{$curPageInfo.content|mac_url_content_img}',
    'novel_reader_progress_art_',
    'function saveProgress(',
    'saveProgress(curPage, curChapterTitle);',
];
foreach ($requiredReader as $needle) {
    if (strpos($reader, $needle) === false) {
        throw new RuntimeException('Reader template missing required public-reader behavior: ' . $needle);
    }
}

$forbiddenReader = [
    '$popedom.code',
    'popedom_upgrade_gate',
    'recharge_modal',
    'api.php/user/',
    'get_read_chapters',
    'isMemberLoggedIn',
    'waitForIdentityThenBootstrap',
    'mac_ulog_set',
    'memberReadPages',
    '身份未确认',
];
foreach ($forbiddenReader as $needle) {
    if (strpos($reader, $needle) !== false) {
        throw new RuntimeException('Reader template still depends on removed member/VIP feature: ' . $needle);
    }
}

$forbiddenDetail = [
    "url('user/ajax_ulog')",
    "url('user/ulog_del')",
    'js-art-fav',
    'cdb-fav',
    "data-logged-user",
];
foreach ($forbiddenDetail as $needle) {
    if (strpos($detail, $needle) !== false) {
        throw new RuntimeException('Article detail template still exposes removed favorite/member feature: ' . $needle);
    }
}

echo "PASS: public novel reader and article detail templates are guest-safe\n";
