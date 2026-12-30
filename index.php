<?php
/*
'软件名称：苹果CMS 源码库：https://github.com/magicblack
'--------------------------------------------------------
'Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
'遵循Apache2开源协议发布，并提供免费使用。
'--------------------------------------------------------
*/
header('Content-Type:text/html;charset=utf-8');
// 检测PHP环境
if (version_compare(PHP_VERSION, '8.0.0', '<')) {
    die('PHP版本需要>=8.0，请升级【PHP version requires >= 8.0, please upgrade】');
}
try {
    //超时时间
    ini_set('max_execution_time', '0');
    //内存限制 取消内存限制
    ini_set('memory_limit', '-1');
    // 定义应用目录
    define('ROOT_PATH', __DIR__ . '/');
    define('APP_PATH', __DIR__ . '/application/');
    define('MAC_COMM', __DIR__ . '/application/common/common/');
    define('MAC_HOME_COMM', __DIR__ . '/application/index/common/');
    define('MAC_ADMIN_COMM', __DIR__ . '/application/admin/common/');
    define('MAC_START_TIME', microtime(true));
    define('BIND_MODULE', 'index');
    define('ENTRANCE', 'index');
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $in_file = rtrim($scriptName, '/');
    if (substr($in_file, -4) !== '.php') {
        $phpPosition = strpos($in_file, '.php');
        if ($phpPosition !== false) {
            $in_file = substr($in_file, 0, $phpPosition) . '.php';
        } else {
            $in_file = '/index.php';
        }
    }
    define('IN_FILE', $in_file);
    if (!is_file(__DIR__ . '/application/data/install/install.lock')) {
        header('Location: ./install.php');
        exit;
    }

    // PATH_INFO 在部分 Nginx/Apache 配置及直接访问首页时不存在。
    // 仅在服务器确实提供该值时进行编码检查，不主动创建空 PATH_INFO，
    // 让 ThinkPHP 按 ORIG_PATH_INFO / REDIRECT_URL 等配置继续解析请求路径。
    if (isset($_SERVER['PATH_INFO']) && $_SERVER['PATH_INFO'] !== '') {
        $pathInfo = (string) $_SERVER['PATH_INFO'];
        if (!mb_check_encoding($pathInfo, 'UTF-8')) {
            $_SERVER['PATH_INFO'] = mb_convert_encoding($pathInfo, 'UTF-8', 'GBK');
        }
    }

    // 加载框架引导文件
    require __DIR__ . '/thinkphp/start.php';
} catch (Exception $e) {
    error_log('Throws error: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine());
}
