<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$read = static function (string $relative) use ($root): string {
    $content = file_get_contents($root . '/' . $relative);
    if ($content === false) {
        throw new RuntimeException('Unable to read ' . $relative);
    }
    return $content;
};

$route = $read('application/route.php');
$controller = $read('application/index/controller/Art.php');
$model = $read('application/common/model/Art.php');
$detailJs = $read('template/default/asset/js/art-detail-ajax-render.js');
$template = $read('template/default/html/art/author.html');
$apache = $read('.htaccess');
$nginx = $read('nginx-rewrite.conf');
$systemAdmin = $read('application/admin/controller/System.php');
$adminMenu = $read('application/admin/common/auth.php');
$urlSettings = $read('application/admin/view_new/system/configurl.html');

$checks = [
    [$route, "'author/<author>-<page?>'", 'author route'],
    [$route, "'phototype/<id>-<page?>'", 'photo category route'],
    [$route, "'photodetail-<id>-<page?>'", 'photo detail pagination route'],
    [$route, "'photodetail-<id>'", 'photo detail route'],
    [$route, "'photoread/<id>-<page?>'", 'photo reader route'],
    [$route, "'photosearch/<wd?>", 'photo search route'],
    [$route, "'photoshow/<id>-", 'photo listing route'],
    [$route, "'photorss-<id>-<page>'", 'photo RSS route'],
    [$controller, 'public function author()', 'author controller'],
    [$controller, "label_fetch('art/author')", 'author page rendering'],
    [$model, '$where[\'art_author\']', 'article author filter'],
    [$model, '$author === \'\' && MeilisearchService::enabled()', 'Meilisearch fallback safety for author filtering'],
    [$detailJs, 'authorLink.href=authorBase+"/author/"+encodeURIComponent(author)+".html"', 'clickable author link'],
    [$template, 'pageurl="art/author"', 'author pagination'],
    [$template, 'maccms:art', 'author article listing'],
    [$apache, 'RewriteRule ^(.*)$ index.php?/$1', 'Apache rewrite rule'],
    [$nginx, 'rewrite ^(.*)$ /index.php?s=$1 last;', 'Nginx rewrite rule'],
    [$systemAdmin, 'public function configurl()', 'URL settings controller action'],
    [$systemAdmin, "\$" . "configNew['path'] = \$" . "pathOld", 'URL path settings persistence'],
    [$systemAdmin, "\$" . "configNew['rewrite'] = \$" . "rewriteOld", 'rewrite settings persistence'],
    [$adminMenu, "'action' => 'configurl'", 'URL settings admin menu entry'],
    [$urlSettings, 'phototypehtml/', 'photo category URL preset'],
    [$urlSettings, 'photohtml/', 'photo detail URL preset'],

];

foreach ($checks as [$content, $needle, $label]) {
    if (strpos($content, $needle) === false) {
        throw new RuntimeException('Missing ' . $label . ': ' . $needle);
    }
}

$legacyPublicRules = [
    "'arttype/",
    "'artshow-",
    "'artdetail-",
    "'artrss-",
    "'artshow/",
    "'artsearch/",
    "'artread/",
];
foreach ($legacyPublicRules as $legacyRule) {
    if (strpos($route, $legacyRule) !== false) {
        throw new RuntimeException('Legacy public art rewrite rule remains: ' . $legacyRule);
    }
}

$authorFilterNeedle = '$where[' . "'art_author'" . '] = [' . "'eq'" . ', $author]';
if (strpos($model, $authorFilterNeedle) === false) {
    throw new RuntimeException('Author must filter the existing art_author column exactly');
}

echo "PASS: author search route, filtering, SEO page, clickable author link, and rewrite configs\n";
