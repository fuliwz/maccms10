<?php
/**
 * Regression: AI feature removal must not leave live routes, settings, editor hooks or scheduled tasks.
 * Legacy AI database tables are intentionally retained by historical migrations for upgrade compatibility.
 */
$root = dirname(__DIR__, 2);
$forbiddenFiles = [
    'addons/aicontent/Aicontent.php',
    'application/common/util/AiSearch.php',
    'application/common/util/AiChatService.php',
    'application/common/util/AiProvider.php',
    'application/common/util/AiEmbeddingService.php',
    'application/common/util/SeoAi.php',
    'application/common/util/VodAiCover.php',
    'application/common/model/SeoAiResult.php',
    'application/common/model/ContentAiAnnotation.php',
    'application/command/SeoAiGenerate.php',
    'application/index/controller/AI.php',
    'application/admin/view_new/system/configaisearch.html',
    'application/admin/view_new/system/configaiseo.html',
    'application/admin/view_new/system/configaicontent.html',
    'static_new/ueditor/dialogs/ai/ai.js',
    'template/default/html/index/ai_chat.html',
];
foreach ($forbiddenFiles as $relative) {
    if (is_file($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative))) {
        fwrite(STDERR, "[no_ai_modules] retired file still exists: {$relative}\n");
        exit(1);
    }
}
$checks = [
    'application/admin/controller/System.php' => ['configaiseo', 'configaicover', 'configaisearch', 'configassistant', 'configthemeai', 'configaicontent', 'aisearchsync', 'ai_search', 'ai_cover', 'ai_seo', 'theme_ai'],
    'application/index/controller/Ajax.php' => ['AiChatService', 'AiChatRateLimit', 'ai_chat', 'ai_search'],
    'application/index/controller/Index.php' => ['ai_chat'],
    'application/admin/controller/Art.php' => ['SeoAiResult', 'aiSeoGenerate'],
    'application/install/controller/Index.php' => ['ai_search', 'ai_content', 'content_ai_annotate'],
    'application/data/update/database.php' => ['ai_search', 'ai_content', 'content_ai_annotate'],
    'application/command.php' => ['SeoAiGenerate'],
    'application/admin/view_new/system/config.html' => ['configaisearch', 'configaiseo', 'configaicover', 'configthemeai', 'configaicontent'],
    'static_new/ueditor/ueditor.config.js' => ['aiFunctions', 'driver:"OpenAi"', 'shortcutMenu:["ai"'],
    'application/admin/view_new/art/info.html' => ['aiSeoGenerate', 'AI_SEO_LANG'],
    'application/admin/view_new/art/index.html' => ['aiSeoGenerate', 'j-ai-seo-row', 'seo_ai_status'],
];
foreach ($checks as $relative => $needles) {
    $file = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    $content = is_file($file) ? file_get_contents($file) : false;
    if ($content === false) {
        fwrite(STDERR, "[no_ai_modules] required file missing: {$relative}\n");
        exit(1);
    }
    foreach ($needles as $needle) {
        if (strpos($content, $needle) !== false) {
            fwrite(STDERR, "[no_ai_modules] {$relative} still contains {$needle}\n");
            exit(1);
        }
    }
}
$allPath = $root . '/application/common/controller/All.php';
$allContent = is_file($allPath) ? file_get_contents($allPath) : '';
if (strpos($allContent, 'SeoAiResult') !== false || strpos($allContent, 'mergeDetailSeoIntoMaccms') !== false) {
    fwrite(STDERR, "[no_ai_modules] shared controller still references removed SEO AI model\n");
    exit(1);
}

echo "[no_ai_modules] passed\n";
