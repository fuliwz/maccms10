<?php
/**
 * Regression: retired member, payment, live and video entry points stay unavailable.
 */
$root = dirname(__DIR__, 2);
$forbidden = [
    'application/admin/controller/Group.php',
    'application/admin/controller/Vod.php',
    'application/admin/controller/VodAuditRule.php',
    'application/admin/controller/Vodplayer.php',
    'application/admin/controller/Voddowner.php',
    'application/admin/controller/Vodserver.php',
    'application/api/controller/Vod.php',
    'application/api/controller/Task.php',
    'application/index/controller/Vod.php',
    'application/common/model/Live.php',
    'application/common/util/PublishPage.php',
    'application/index/view/site_publish/publish.html',
    'application/admin/view_new/group/index.html',
    'application/admin/view_new/system/configuser.html',
    'application/admin/view_new/system/configpay.html',
    'application/admin/view_new/system/configconnect.html',
];
foreach ($forbidden as $relative) {
    if (is_file($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative))) {
        fwrite(STDERR, "[no_legacy_modules] retired file still exists: {$relative}\n");
        exit(1);
    }
}
$checks = [
    'application/admin/common/auth.php' => ["'controller' => 'vod'", "'controller' => 'vodserver'", 'configconnect'],
    'application/route.php' => ['vodtype/', 'voddetail/', 'vodplay/', 'roleshow/', 'publish-<id>'],
    'application/admin/controller/System.php' => ['function configuser(', 'function configpay(', 'function configconnect(', 'function configplay(', 'search_vod_rule', 'vod_search_optimise', 'site_publish_groups', 'PublishPage'],
    'application/admin/controller/Collect.php' => ['function vod('],
    'application/admin/view_new/system/configcollect.html' => ['collect[vod]', 'collect[actor]', 'collect[manga]', 'collect[website]'],
    'application/admin/controller/Index.php' => ["model('Vod')", "model('Actor')", "model('Manga')", "model('Website')"],
    'application/admin/controller/Type.php' => ["model('Vod')", "model('Actor')", "model('Manga')", "model('Website')"],
    'application/api/controller/Type.php' => ["'type_mid' => 1", "'type_mid' => 8", "'type_mid' => 11", "'type_mid' => 12"],
    'template/default/html/index/index.html' => ['maccms:vod', 'maccms:live', 'maccms:manga', 'maccms:actor', 'user/index'],
    'template/default/html/widget/head_block_pc.html' => ["mac_url('vod/", "mac_url('live/", "mac_url('user/"],
    'template/default/html/widget/all_menu.html' => ["mac_url('vod/", "mac_url('live/", "mac_url('user/"],
    'template/default/html/widget/foot_nav.html' => ["mac_url('user/", 'userHref'],
    'template/default/html/public/include.html' => ['user-profile-card.js', 'user-upgrade-submit.js', 'notify-bell.js', 'auth-ui.css'],
    'application/admin/view_new/type/info.html' => ['name="type_mid" value="1"', 'class="layui-form-item vod-list"', 'type_mid eq \'1\''],
    'application/admin/view_new/index/welcome.html' => ['vod_count', 'today_vod_count'],
    'application/index/controller/Index.php' => ['publish_group', 'PublishPage'],
    'application/admin/view_new/system/config.html' => ['site_publish_status', 'publish-groups-container'],
    'application/admin/view_new/system/configupload.html' => ['config_tab_url', 'config_tab_play', 'form_action_configplay'],
    'application/index/controller/Ajax.php' => ["model('Vod')", "model('Manga')", "model('Website')", 'guess_manga', 'home_hot_tab', 'mac_url_vod_detail', 'mac_url_manga_detail', 'mac_url_actor_detail', 'mac_url_role_detail'],
    'application/api/controller/Art.php' => ['check_user_popedom', 'points_hint'],
    'application/common/controller/All.php' => ['check_user_popedom', 'model(\'Group\')', 'model(\'User\')', 'label_vod_', 'label_manga_', 'record_read_chapter'],
];
foreach ($checks as $relative => $needles) {
    $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    $content = is_file($path) ? file_get_contents($path) : false;
    if ($content === false) {
        fwrite(STDERR, "[no_legacy_modules] required file missing: {$relative}\n");
        exit(1);
    }
    foreach ($needles as $needle) {
        if (strpos($content, $needle) !== false) {
            fwrite(STDERR, "[no_legacy_modules] {$relative} still contains {$needle}\n");
            exit(1);
        }
    }
}
$artModel = file_get_contents($root . '/application/common/model/Art.php');
if (strpos($artModel, "model('Group')") !== false || strpos($artModel, 'popedom_filter') !== false || strpos($artModel, 'mac_get_vip_exclusive_type_ids') !== false) {
    fwrite(STDERR, "[no_legacy_modules] Art model still depends on member groups or VIP gating\n");
    exit(1);
}
$allController = file_get_contents($root . '/application/common/controller/All.php');
$userStart = strpos($allController, 'protected function label_user()');
$userEnd = strpos($allController, 'protected function label_comment()', $userStart);
$userBlock = $userStart !== false && $userEnd !== false ? substr($allController, $userStart, $userEnd - $userStart) : '';
$artStart = strpos($allController, 'protected function label_art_detail');
$artEnd = strpos($allController, 'protected function ', $artStart + 30);
$artBlock = $artStart !== false && $artEnd !== false ? substr($allController, $artStart, $artEnd - $artStart) : '';
if (strpos($userBlock, "model('User')") !== false || strpos($userBlock, "model('Group')") !== false || strpos($artBlock, 'check_user_popedom') !== false) {
    fwrite(STDERR, "[no_legacy_modules] public article access still depends on membership\n");
    exit(1);
}

echo "[no_legacy_modules] passed\n";
