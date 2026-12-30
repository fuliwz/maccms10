<?php
namespace app\admin\controller;
use app\common\util\ExternalSyncRunner;
use app\common\util\JwtService;
use app\common\util\PublishPage;
use app\common\util\SensitiveDataCrypto;
use think\Db;
use think\Config;
use think\Cache;
use think\View;

class System extends Base
{

    public function test_email()
    {
        $post = input();
        $conf = [
            'nick' => $post['nick'],
        ];
        $type = strtolower($post['type']);
        $to = $post['test'];
        $conf['host'] = $GLOBALS['config']['email'][$type]['host'];
        $conf['port'] = $GLOBALS['config']['email'][$type]['port'];
        $conf['username'] = $GLOBALS['config']['email'][$type]['username'];
        $conf['password'] = $GLOBALS['config']['email'][$type]['password'];
        $conf['secure'] = $GLOBALS['config']['email'][$type]['secure'];
        $this->label_maccms();

        $title = $GLOBALS['config']['email']['tpl']['test_title'];
        $msg = $GLOBALS['config']['email']['tpl']['test_body'];
        $code = mac_get_rndstr(6,'num');
        View::instance()->assign(['code'=>$code,'time'=>$GLOBALS['config']['email']['time']]);
        $title =  View::instance()->display($title);
        $msg =  View::instance()->display($msg);
        $msg = htmlspecialchars_decode($msg);
        $res = mac_send_mail($to, $title, $msg, $conf);
        if ($res['code']==1) {
            return json(['code' => 1, 'msg' => lang('test_ok')]);
        }
        return json(['code' => 1001, 'msg' => lang('test_err').'：'.$res['msg']]);
    }

    public function test_cache()
    {
        $param = input();

        if (!isset($param['type']) || empty($param['host']) || empty($param['port'])) {
            return $this->error(lang('param_err'));
        }

        $options = [
            'type' => $param['type'],
            'host' => $param['host'],
            'port' => $param['port'],
            'username' => $param['username'],
            'password' => $param['password']
        ];

        if ($param['type'] == 'redis' && isset($param['db']) && intval($param['db']) > 0) {
            $options['select'] = intval($param['db']);
        }

        $hd = Cache::connect($options);
        $hd->set('test', 'test');

        return json(['code' => 1, 'msg' => lang('test_ok')]);
    }

    public function config()
    {
        if (Request()->isPost()) {
            $config = input('','','htmlentities');
            $validate = \think\Loader::validate('Token');
            if(!$validate->check($config)){
                $err = $validate->getError();
                $msg = is_scalar($err) ? (string)$err : lang('param_err');
                return $this->ajaxErrorWithFreshToken($msg);
            }
            unset($config['__token__']);
            //只报"提交数据不完整"站长无从下手：既要在文案里指名是哪一项，
            //也要把表单字段名回给前端，让那个输入框直接标红（见 static_new/js/admin_common.js）
            $missing = '';
            $missingField = '';
            if (!isset($config['site']) || !is_array($config['site'])) {
                $missing = 'site';
            } elseif (!isset($config['app']) || !is_array($config['app'])) {
                $missing = 'app';
            } else {
                $requiredKeys = ['site' => ['site_name', 'site_url', 'template_dir', 'mob_template_dir'], 'app' => ['pathinfo_depr']];
                foreach ($requiredKeys as $grp => $keys) {
                    foreach ($keys as $key) {
                        if (!isset($config[$grp][$key]) || trim((string)$config[$grp][$key]) === '') {
                            $missingField = $grp . '[' . $key . ']';
                            $missing = lang('admin/system/config/' . $key) . '（' . $missingField . '）';
                            break 2;
                        }
                    }
                }
            }
            if ($missing !== '') {
                return $this->ajaxErrorWithFreshToken(
                    lang('admin/system/config/submit_incomplete', [$missing]),
                    ['invalid_field' => $missingField]
                );
            }


            $ads_dir='ads';
            $mob_ads_dir='ads';
            $path = ROOT_PATH .'template/'.$config['site']['template_dir'].'/info.ini';
            $cc = Config::load($path,'ini');
            if(!empty($cc['adsdir'])){
                $ads_dir = $cc['adsdir'];
            }

            $path = ROOT_PATH .'template/'.$config['site']['mob_template_dir'].'/info.ini';
            $cc = Config::load($path,'ini');
            if(!empty($cc['adsdir'])){
                $mob_ads_dir = $cc['adsdir'];
            }
            $config['site']['ads_dir'] = $ads_dir;
            $config['site']['mob_ads_dir'] = $mob_ads_dir;

            if(empty($config['app']['cache_flag'])){
                $config['app']['cache_flag'] = substr(md5(time()),0,10);
            }

            $config['app']['search_vod_rule'] = join('|', !empty($config['app']['search_vod_rule']) ? (array)$config['app']['search_vod_rule'] : []);
            $config['app']['search_art_rule'] = join('|', !empty($config['app']['search_art_rule']) ? (array)$config['app']['search_art_rule'] : []);
            $contentLangKnown = ['zh-cn', 'zh-tw', 'en-us', 'ja-jp', 'ko-kr', 'de-de', 'fr-fr', 'es-es', 'pt-pt'];
            if (empty($config['app']['content_lang_default']) || !in_array($config['app']['content_lang_default'], $contentLangKnown, true)) {
                $config['app']['content_lang_default'] = 'zh-cn';
            }
            $contentLangList = !empty($config['app']['content_lang_list']) ? (array)$config['app']['content_lang_list'] : [];
            //默认语言必须始终在已启用列表里：前端已做了联动限制，这里再兜底一次，防止绕过表单直接提交
            if (!in_array($config['app']['content_lang_default'], $contentLangList, true)) {
                $contentLangList[] = $config['app']['content_lang_default'];
            }
            $config['app']['content_lang_list'] = join('|', $contentLangList);
            $config['app']['vod_search_optimise'] = join('|', !empty($config['app']['vod_search_optimise']) ? (array)$config['app']['vod_search_optimise'] : []);
            $config['app']['vod_search_optimise_cache_minutes'] = (int)$config['app']['vod_search_optimise_cache_minutes'];

            $config_old_maccms = config('maccms');
            if (!isset($config['app']['admin_audit_crypto_secret']) || trim((string)$config['app']['admin_audit_crypto_secret']) === '') {
                if (isset($config_old_maccms['app']['admin_audit_crypto_secret'])) {
                    $config['app']['admin_audit_crypto_secret'] = $config_old_maccms['app']['admin_audit_crypto_secret'];
                }
            }
            if (!empty($config['app']['admin_audit_encrypt']) && (string)$config['app']['admin_audit_encrypt'] === '1'
                && !SensitiveDataCrypto::supportsAes256Gcm()) {
                return $this->ajaxErrorWithFreshToken(lang('admin/system/config/admin_audit_encrypt_gcm_required'));
            }

            if (!isset($config['app']['api_jwt_secret']) || trim((string)$config['app']['api_jwt_secret']) === '') {
                if (isset($config_old_maccms['app']['api_jwt_secret'])) {
                    $config['app']['api_jwt_secret'] = $config_old_maccms['app']['api_jwt_secret'];
                }
            }
            if (isset($config['app']['api_jwt_enabled']) && (string)$config['app']['api_jwt_enabled'] === '1') {
                $jwtSec = isset($config['app']['api_jwt_secret']) ? trim((string)$config['app']['api_jwt_secret']) : '';
                if (strlen($jwtSec) < 32) {
                    $config['app']['api_jwt_secret'] = mac_get_rndstr(32);
                }
            }

            $config['extra'] = [];
            if(!empty($config['app']['extra_var'])){
                $extra_var = str_replace(array(chr(10),chr(13)), array('','#'),$config['app']['extra_var']);
                $tmp = explode('#',$extra_var);
                foreach($tmp as $a){
                    if(strpos($a,'$$$')!==false){
                        $tmp2 = explode('$$$',$a);
                        $config['extra'][$tmp2[0]] = $tmp2[1];
                    }
                }
                unset($tmp,$tmp2);
            }

            $config['site']['site_tj'] = html_entity_decode($config['site']['site_tj']);

            $config_old = config('maccms');
            if (!isset($config['site']['site_publish_links']) && isset($config_old['site']['site_publish_links'])) {
                $opl = $config_old['site']['site_publish_links'];
                $config['site']['site_publish_links'] = is_scalar($opl) ? (string) $opl : '';
            }

            $pubStatus = isset($config['site']['site_publish_status']) ? (string) $config['site']['site_publish_status'] : '0';
            $config['site']['site_publish_status'] = $pubStatus === '1' ? '1' : '0';
            $permText = isset($config['site']['site_publish_permanent_text']) ? trim((string) $config['site']['site_publish_permanent_text']) : '';
            $permUrlRaw = isset($config['site']['site_publish_permanent_url']) ? (string) $config['site']['site_publish_permanent_url'] : '';
            $permUrl = PublishPage::sanitizeUrl($permUrlRaw);
            if (mb_strlen($permText, 'UTF-8') > 200) {
                return $this->ajaxErrorWithFreshToken(lang('admin/system/config/site_publish_err_perm_text_len'));
            }
            $config['site']['site_publish_permanent_text'] = $permText;
            $config['site']['site_publish_permanent_url'] = $permUrl;
            foreach (['site_publish_links', 'site_publish_groups'] as $pk) {
                if (!isset($config['site'][$pk])) {
                    $config['site'][$pk] = '';
                } else {
                    $config['site'][$pk] = is_scalar($config['site'][$pk]) ? (string) $config['site'][$pk] : '';
                }
            }
            $gRaw = '';
            if (isset($config['site']['publish_groups']) && is_array($config['site']['publish_groups'])) {
                $pg = $config['site']['publish_groups'];
                unset($pg['__sent'], $pg['_sent']);
                $gRaw = PublishPage::buildGroupsJsonFromUiPost($pg);
                unset($config['site']['publish_groups']);
            } elseif (isset($config['site']['site_publish_groups'])) {
                $gRaw = (string) $config['site']['site_publish_groups'];
            }
            if (strlen($gRaw) > 120000) {
                return $this->ajaxErrorWithFreshToken(lang('admin/system/config/site_publish_err_groups_len'));
            }
            $groupsParsed = PublishPage::parseGroups($gRaw);
            if ($gRaw !== '' && $gRaw !== '[]' && json_decode($gRaw, true) !== null && count($groupsParsed) < 1) {
                return $this->ajaxErrorWithFreshToken(lang('admin/system/config/site_publish_err_groups_json'));
            }
            $config['site']['site_publish_groups'] = $gRaw;
            $hasGroups = count($groupsParsed) > 0;
            if ($config['site']['site_publish_status'] === '1' && !$hasGroups) {
                return $this->ajaxErrorWithFreshToken(lang('admin/system/config/site_publish_err_links_or_groups'));
            }
            $config_new['site'] = $config['site'];
            $config_new['app'] = $config['app'];
            $config_new['extra'] = $config['extra'];

            $config_new = array_merge($config_old, $config_new);
            unset($config_new['site']['site_publish_home_pc'], $config_new['site']['site_publish_home_wap']);

            $tj = $config_new['site']['site_tj'];
            if(strpos($tj,'document.w') ===false){
                $tj = 'document.write(\'' . str_replace("'","\'",$tj) . '\')';
            }
            // file_put_contents 返回写入字节数；fwrite 写入 0 字节返回整数 0，用 === false 判断会漏判
            $tjRes = @file_put_contents('./static/js/tj.js', $tj, LOCK_EX);
            if ($tjRes === false || $tjRes !== strlen($tj)) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }

            $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config_new);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            return $this->success(lang('save_ok'));
        }


        // 下劃線開頭的目錄不是主題（如 template/_shared/ 存放跨主題共用的行為 JS
        // 與 Twig 元件庫），不能出現在主題選擇器裡
        $templates = array_values(array_filter(glob('./template' . '/*', GLOB_ONLYDIR), function ($d) {
            return substr(basename($d), 0, 1) !== '_';
        }));
        foreach ($templates as $k => &$v) {
            $v = str_replace('./template/', '', $v);
        }
        unset($v);
        $this->assign('templates', $templates);

        $langs = glob('./application/lang/*.php');
        foreach ($langs as $k => &$v) {
            $v = str_replace(['./application/lang/','.php'],['',''],$v);
        }
        $this->assign('langs', $langs);

        $usergroup = Db::name('group')->select();
        $this->assign('usergroup', $usergroup);

        $editors = mac_extends_list('editor');
        $this->assign('editors',$editors);

        $config = config('maccms');
        $pubGroupsRaw = isset($config['site']['site_publish_groups']) ? $config['site']['site_publish_groups'] : '';
        $publish_groups_ui = PublishPage::parseGroups((string) $pubGroupsRaw);
        $this->assign('publish_groups_ui', $publish_groups_ui);
        // 默认get+post
        if (!isset($config['app']['input_type'])) {
            $config['app']['input_type'] = 1;
        }
        $config['app']['vod_search_optimise_cache_minutes'] = model('VodSearch')->getResultCacheMinutes($config);
        $this->assign('audit_crypto_gcm_supported', SensitiveDataCrypto::supportsAes256Gcm() ? 1 : 0);
        $this->assign('api_jwt_secret_strong', JwtService::hasStrongSecret() ? 1 : 0);
        $this->assign('config', $config);
        $this->assign('title', lang('admin/system/config/title'));
        return $this->fetch('admin@system/config');
    }


    public function configurl()
    {
        if (Request()->isPost()) {
            $config = input();

            $validate = \think\Loader::validate('Token');
            if(!$validate->check($config)){
                $err = $validate->getError();
                $msg = is_scalar($err) ? (string)$err : lang('param_err');
                return $this->ajaxErrorWithFreshToken($msg);
            }
            unset($config['__token__']);

            $config_new['view'] = $config['view'];
            $config_new['path'] = $config['path'];
            $config_new['rewrite'] = $config['rewrite'];

            //写路由规则文件
            $route = [];
            $route['__pattern__'] = [

                'id'=>'[\s\S]*?',
                'ids'=>'[\s\S]*?',
                'wd' => '[\s\S]*',
                'en'=>'[\s\S]*?',
                'state' => '[\s\S]*?',
                'area' => '[\s\S]*',
                'year'=>'[\s\S]*?',
                'lang' => '[\s\S]*?',
                'letter'=>'[\s\S]*?',
                'actor' => '[\s\S]*?',
                'director' => '[\s\S]*?',
                'tag' => '[\s\S]*?',
                'class' => '[\s\S]*?',
                'order'=>'[\s\S]*?',
                'by'=>'[\s\S]*?',
                'file'=>'[\s\S]*?',
                'name'=>'[\s\S]*?',
                'url'=>'[\s\S]*?',
                'type'=>'[\s\S]*?',
                'sex' => '[\s\S]*?',
                'version' => '[\s\S]*?',
                'blood' => '[\s\S]*?',
                'starsign' => '[\s\S]*?',
                'page'=>'\d+',
                'ajax'=>'\d+',
                'tid'=>'\d+',
                'mid'=>'\d+',
                'rid'=>'\d+',
                'pid'=>'\d+',
                'sid'=>'\d+',
                'nid'=>'\d+',
                'uid'=>'\d+',
                'level'=>'\d+',
                'score'=>'\d+',
                'limit'=>'\d+',
            ];
            $rows = explode(chr(13), str_replace(chr(10), '', $config['rewrite']['route']));
            foreach ($rows as $r) {
                if (strpos($r, '=>') !== false) {
                    $a = explode('=>', $r);
                    $rule = [];
//                    if (strpos($a, ':id') !== false) {
                        //$rule['id'] = '\w+';
//                    }
                    $route[trim($a[0])] = [trim($a[1]), [], $rule];
                }
            }

            $pattern = isset($route['__pattern__']) ? $route['__pattern__'] : [];
            unset($route['__pattern__']);
            $route = PublishPage::mergePublishRoutes($route);
            $route = ['__pattern__' => $pattern] + $route;

            $res = mac_arr2file(APP_PATH . 'route.php', $route);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('write_err_route'));
            }

            //写扩展配置
            $config_old = config('maccms');
            $config_new = array_merge($config_old, $config_new);
            $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config_new);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('write_err_config'));
            }
            return $this->success(lang('save_ok'));
        }

        return $this->redirect( url('configupload', ['tab' => 'url']) );
    }

    public function configuser()
    {
        if (Request()->isPost()) {
            $config = input('','','htmlentities');

            $validate = \think\Loader::validate('Token');
            if(!$validate->check($config)){
                $err = $validate->getError();
                $msg = is_scalar($err) ? (string)$err : lang('param_err');
                return $this->ajaxErrorWithFreshToken($msg);
            }
            unset($config['__token__']);

            $config_new['user'] = $config['user'];
            
            if(isset($config['user']['invite_reward']) && is_array($config['user']['invite_reward'])) {
                $invite_reward = [];
                foreach($config['user']['invite_reward'] as $k => $v) {
                    if(!empty($v['count'])) {
                        $invite_reward[$v['count']] = [
                            'group_id' => intval($v['group_id']),
                            'long' => $v['long'],
                            'points' => intval($v['points'])
                        ];
                    }
                }
                $config_new['user']['invite_reward'] = $invite_reward;
            }
            
            $config_old = config('maccms');
            $config_new = array_merge($config_old, $config_new);

            $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config_new);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            return $this->success(lang('save_ok'));
        }

        $config = config('maccms');
        
        $invite_reward_form = [];
        if(isset($config['user']['invite_reward']) && is_array($config['user']['invite_reward'])) {
            foreach($config['user']['invite_reward'] as $count => $reward) {
                $invite_reward_form[] = [
                    'count' => $count,
                    'group_id' => $reward['group_id'],
                    'long' => $reward['long'],
                    'points' => $reward['points']
                ];
            }
        }
        
        while(count($invite_reward_form) < 3) {
            $invite_reward_form[] = ['count' => '', 'group_id' => '3', 'long' => 'month', 'points' => 0];
        }
        $this->assign('invite_reward_form', $invite_reward_form);
        
        $group_list = \think\Db::name('group')->select();
        $this->assign('group_list', $group_list);
        
        $this->assign('form_action_configcomment', (string) url('configcomment'));
        $tab = (string) input('tab', '');
        $allowTab = ['', 'comment'];
        $this->assign('config_merge_tab', in_array($tab, $allowTab, true) ? $tab : '');
        $this->assign('config', $config);
        $this->assign('title', lang('admin/system/configuser/title'));
        return $this->fetch('admin@system/configuser');
    }

    /**
     * 用户访问风控日志配置。
     *
     * 这 4 个键物理上仍存放在 maccms.php 的 monitor 段（与 UserAccessLog::cfg()
     * 和定时任务 user_access_purge 的读取路径保持一致），此页仅负责在“系统”菜单
     * 下呈现/回写这几个键；存档时用 array_merge 只覆盖这 4 个键，其余 monitor 键
     * （cron_token / webhook 等）原样保留，避免误伤。
     */
    public function configuseraccess()
    {
        if (Request()->isPost()) {
            $post = input('post.', '', 'htmlentities');
            // 该页使用会话级稳定令牌，不能调用 ThinkPHP Token validator：
            // validator 会消费并删除易变的 Session __token__，导致多标签页互相失效。
            // 同时保留 legacy token 比对，兼容升级前已经打开的旧页面。
            $submitted = isset($post['__token__']) && is_string($post['__token__'])
                ? $post['__token__'] : '';
            $stable = function_exists('mac_admin_csrf_token')
                ? (string)mac_admin_csrf_token() : (string)\think\Session::get('admin_csrf');
            $legacy = \think\Session::has('__token__') ? (string)\think\Session::get('__token__') : '';
            $tokenOk = ($stable !== '' && hash_equals($stable, $submitted))
                || ($legacy !== '' && hash_equals($legacy, $submitted));
            if (!$tokenOk) {
                return $this->error(lang('token_err'));
            }
            // 只有真正使用旧 token 时才消费它；稳定 token 可跨标签页重复使用。
            if ($legacy !== '' && hash_equals($legacy, $submitted)) {
                \think\Session::delete('__token__');
            }
            unset($post['__token__']);

            $config_old = config('maccms');
            $ua = isset($post['user_access']) && is_array($post['user_access']) ? $post['user_access'] : [];

            $retain = max(1, min(365, intval(isset($ua['retain_user_access_days']) ? $ua['retain_user_access_days'] : 90)));
            $anonymize = max(0, min(365, intval(isset($ua['user_access_anonymize_days']) ? $ua['user_access_anonymize_days'] : 30)));
            // 不变量：匿名化期限必须早于删除期限。若站长误填 anonymize >= retain，
            // 匿名化窗口（>=删除线 且 <匿名化线）恒为空，资料会在去识别化前就整行删除。
            // 这里钳制为 retain-1（retain=1 时归 0，即等价关闭匿名化），与模型层 purge() 双重兜底。
            if ($anonymize > 0 && $anonymize >= $retain) {
                $anonymize = $retain - 1;
            }

            $row = [
                'user_access_log_enabled'    => isset($ua['user_access_log_enabled']) && (string)$ua['user_access_log_enabled'] === '1' ? '1' : '0',
                'user_access_throttle_min'   => (string)max(0, min(1440, intval(isset($ua['user_access_throttle_min']) ? $ua['user_access_throttle_min'] : 10))),
                'retain_user_access_days'    => (string)$retain,
                'user_access_anonymize_days' => (string)$anonymize,
            ];

            $old_monitor = (isset($config_old['monitor']) && is_array($config_old['monitor'])) ? $config_old['monitor'] : [];
            $config_new = $config_old;
            $config_new['monitor'] = array_merge($old_monitor, $row);

            $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config_new);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            return $this->success(lang('save_ok'));
        }

        $config = config('maccms');
        $mon = (isset($config['monitor']) && is_array($config['monitor'])) ? $config['monitor'] : [];
        // 视图专用聚合键（仅用于渲染表单，存储位置仍是 monitor 段）
        $config['user_access'] = [
            'user_access_log_enabled'    => (string)(isset($mon['user_access_log_enabled']) ? $mon['user_access_log_enabled'] : '1'),
            'user_access_throttle_min'   => (string)(isset($mon['user_access_throttle_min']) ? $mon['user_access_throttle_min'] : '10'),
            'retain_user_access_days'    => (string)(isset($mon['retain_user_access_days']) ? $mon['retain_user_access_days'] : '90'),
            'user_access_anonymize_days' => (string)(isset($mon['user_access_anonymize_days']) ? $mon['user_access_anonymize_days'] : '30'),
        ];

        // 仅承载于新版后台主题（view_new）；旧版 view/ 不再承载新功能（铁律 2）
        $this->assign('config', $config);
        $this->assign('title', lang('admin/system/configuseraccess'));
        $this->view->config('view_path', APP_PATH . 'admin/view_new/');
        return $this->fetch('system/configuseraccess');
    }

    public function configupload()
    {
        $phar_status = file_exists(ROOT_PATH . 'extend/aws/src/Aws/aws.phar');
        if (Request()->isPost()){
            $config = input('','','htmlentities');
            $invalidSubmitMsg = '提交数据不完整，请刷新页面后重试';
            if (
                !isset($config['upload']) || !is_array($config['upload']) ||
                !isset($config['upload']['mode']) || trim((string)$config['upload']['mode']) === '' ||
                !isset($config['upload']['protocol']) || trim((string)$config['upload']['protocol']) === '' ||
                !isset($config['upload']['keep_local'])
            ) {
                return $this->error($invalidSubmitMsg);
            }
            if($config['upload']['mode'] == 'S3' && $phar_status == false){
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }

            $validate = \think\Loader::validate('Token');
            if(!$validate->check($config)){
                $err = $validate->getError();
                $msg = is_scalar($err) ? (string)$err : lang('param_err');
                return $this->ajaxErrorWithFreshToken($msg);
            }
            unset($config['__token__']);

            $config_new['upload'] = $config['upload'];

            $config_old = config('maccms');
            $config_new = array_merge($config_old, $config_new);

            $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config_new);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            return $this->success(lang('save_ok'));
        }

        $this->assign('config', config('maccms'));
        if ($phar_status) {
            $aws_phar = 'Yes';
        }else{
            $aws_phar = 'No';
        }
        $this->assign('aws_phar',$aws_phar);
        $extends = mac_extends_list('upload');
        $this->assign('extends',$extends);

        $fp = './static/js/playerconfig.js';
        if (!file_exists($fp)) {
            $fp .= '.bak';
        }
        $fc = file_exists($fp) ? @file_get_contents($fp) : '';
        $play = [];
        if ($fc) {
            $jsb = trim(mac_get_body($fc, '//参数开始', '//参数结束'));
            if (strlen($jsb) > 17) {
                $jsb = substr($jsb, 16, strlen($jsb) - 17);
                $play = (array) json_decode($jsb, true);
            }
        }
        $this->assign('play', $play);

        $this->assign('form_action_configurl', (string) url('configurl'));
        $this->assign('form_action_configplay', (string) url('configplay'));
        $tab = (string) input('tab', '');
        $allowTab = ['', 'url', 'play'];
        $this->assign('config_merge_tab', in_array($tab, $allowTab, true) ? $tab : '');
        $this->assign('title', lang('admin/system/configupload/title'));
        return $this->fetch('admin@system/configupload');
    }

    public function configcomment()
    {
        if (Request()->isPost()) {
            $config = input('','','htmlentities');
            $invalidSubmitMsg = '提交数据不完整，请刷新页面后重试';
            // 评论留言独立表单只提交 gbook / comment，不包含会员配置 user[*]
            if (
                !isset($config['gbook']) || !is_array($config['gbook']) ||
                !isset($config['comment']) || !is_array($config['comment'])
            ) {
                return $this->error($invalidSubmitMsg);
            }

            $validate = \think\Loader::validate('Token');
            if(!$validate->check($config)){
                $err = $validate->getError();
                $msg = is_scalar($err) ? (string)$err : lang('param_err');
                return $this->ajaxErrorWithFreshToken($msg);
            }
            unset($config['__token__']);

            $config_new['gbook'] = $config['gbook'];
            $config_new['comment'] = $config['comment'];

            $config_old = config('maccms');
            $config_new = array_merge($config_old, $config_new);

            $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config_new);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            return $this->success(lang('save_ok'));
        }

        return $this->redirect( url('configuser', ['tab' => 'comment']) );
    }

    public function configweixin()
    {
        if (Request()->isPost()) {
            $config = input('','','htmlentities');

            $validate = \think\Loader::validate('Token');
            if(!$validate->check($config)){
                $err = $validate->getError();
                $msg = is_scalar($err) ? (string)$err : lang('param_err');
                return $this->ajaxErrorWithFreshToken($msg);
            }
            unset($config['__token__']);

            $config_new['weixin'] = $config['weixin'];

            $config_old = config('maccms');
            $config_new = array_merge($config_old, $config_new);

            $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config_new);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            return $this->success(lang('save_ok'));
        }

        return $this->redirect( url('configconnect', ['tab' => 'weixin']) );
    }

    public function configpay()
    {
        if (Request()->isPost()) {
            $config = input('','','htmlentities');

            $validate = \think\Loader::validate('Token');
            if(!$validate->check($config)){
                $err = $validate->getError();
                $msg = is_scalar($err) ? (string)$err : lang('param_err');
                return $this->ajaxErrorWithFreshToken($msg);
            }
            unset($config['__token__']);

            $config_new['pay'] = $config['pay'];

            $config_old = config('maccms');
            $config_new = array_merge($config_old, $config_new);

            $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config_new);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            return $this->success(lang('save_ok'));
        }

        return $this->redirect( url('configconnect', ['tab' => 'pay']) );
    }

    public function configconnect()
    {
        if (Request()->isPost()) {
            $config = input('','','htmlentities');

            $validate = \think\Loader::validate('Token');
            if(!$validate->check($config)){
                $err = $validate->getError();
                $msg = is_scalar($err) ? (string)$err : lang('param_err');
                return $this->ajaxErrorWithFreshToken($msg);
            }
            unset($config['__token__']);

            $config_new['connect'] = $config['connect'];

            $config_old = config('maccms');
            $config_new = array_merge($config_old, $config_new);

            $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config_new);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            return $this->success(lang('save_ok'));
        }

        $this->assign('config', config('maccms'));
        $this->assign('http_type', $GLOBALS['http_type']);
        $extends = mac_extends_list('pay');
        $this->assign('extends', $extends);
        $this->assign('form_action_configweixin', (string) url('configweixin'));
        $this->assign('form_action_configpay', (string) url('configpay'));
        $tab = (string) input('tab', '');
        $allowTab = ['', 'weixin', 'pay'];
        $this->assign('config_merge_tab', in_array($tab, $allowTab, true) ? $tab : '');
        $this->assign('title', lang('admin/system/configconnect/title'));
        return $this->fetch('admin@system/configconnect');
    }

    public function configemail()
    {
        if (Request()->isPost()) {
            $config = input('','','htmlentities');

            $validate = \think\Loader::validate('Token');
            if(!$validate->check($config)){
                $err = $validate->getError();
                $msg = is_scalar($err) ? (string)$err : lang('param_err');
                return $this->ajaxErrorWithFreshToken($msg);
            }
            unset($config['__token__']);

            $config_new['email'] = $config['email'];

            $config_old = config('maccms');
            $config_new = array_merge($config_old, $config_new);

            $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config_new);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            return $this->success(lang('save_ok'));
        }
        $this->assign('config', config('maccms'));

        $extends = mac_extends_list('email');
        $this->assign('extends',$extends);

        $this->assign('title', lang('admin/system/configemail/title'));
        return $this->fetch('admin@system/configemail');
    }

    public function configsms()
    {
        if (Request()->isPost()) {
            $config = input('','','htmlentities');

            $validate = \think\Loader::validate('Token');
            if(!$validate->check($config)){
                $err = $validate->getError();
                $msg = is_scalar($err) ? (string)$err : lang('param_err');
                return $this->ajaxErrorWithFreshToken($msg);
            }
            unset($config['__token__']);


            $config_new['sms'] = $config['sms'];

            $config_old = config('maccms');
            $config_new = array_merge($config_old, $config_new);

            $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config_new);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            return $this->success(lang('save_ok'));
        }
        $this->assign('config', config('maccms'));

        $extends = mac_extends_list('sms');
        $this->assign('extends',$extends);

        $this->assign('title', lang('admin/system/configsms/title'));
        return $this->fetch('admin@system/configsms');
    }

    public function configpush()
    {
        // 生成 VAPID 密钥对（AJAX，op=genkey）：仅返回给前端填入表单，由站长确认后再保存落盘
        if (input('op') === 'genkey') {
            $keys = \app\common\util\PushDispatcher::generateVapidKeys();
            if ($keys === false) {
                return $this->error(lang('admin/system/configpush/genkey_fail'));
            }
            return $this->success(lang('admin/system/configpush/genkey_ok'), null, $keys);
        }

        if (Request()->isPost()) {
            $config = input('', '', 'htmlentities');

            $validate = \think\Loader::validate('Token');
            if (!$validate->check($config)) {
                $err = $validate->getError();
                $msg = is_scalar($err) ? (string)$err : lang('param_err');
                return $this->ajaxErrorWithFreshToken($msg);
            }
            unset($config['__token__']);

            $push = isset($config['push']) && is_array($config['push']) ? $config['push'] : [];
            $config_new = [];
            $config_new['push'] = [
                'enable'        => isset($push['enable']) && $push['enable'] == 1 ? '1' : '0',
                'vapid_public'  => isset($push['vapid_public']) ? trim($push['vapid_public']) : '',
                'vapid_private' => isset($push['vapid_private']) ? trim($push['vapid_private']) : '',
                'vapid_subject' => isset($push['vapid_subject']) ? trim($push['vapid_subject']) : '',
            ];

            $config_old = config('maccms');
            $config_new = array_merge($config_old, $config_new);

            $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config_new);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            return $this->success(lang('save_ok'));
        }

        $this->assign('config', config('maccms'));
        $this->assign('title', lang('admin/system/configpush/title'));
        return $this->fetch('admin@system/configpush');
    }

    public function configapi()

    {
        if (Request()->isPost()) {
            $config = input('','','htmlentities');

            $validate = \think\Loader::validate('Token');
            if(!$validate->check($config)){
                $err = $validate->getError();
                $msg = is_scalar($err) ? (string)$err : lang('param_err');
                return $this->ajaxErrorWithFreshToken($msg);
            }
            unset($config['__token__']);

            $config_new['api'] = $config['api'];

            $config_new['api']['vod']['auth'] = mac_replace_text($config_new['api']['vod']['auth'], 2);
            $config_new['api']['art']['auth'] = mac_replace_text($config_new['api']['art']['auth'], 2);
            $config_new['api']['actor']['auth'] = mac_replace_text($config_new['api']['actor']['auth'], 2);
            $config_new['api']['manga']['auth'] = mac_replace_text($config_new['api']['manga']['auth'], 2);
            $config_new['api']['publicapi']['auth'] = mac_replace_text($config_new['api']['publicapi']['auth'], 2);

            $config_old = config('maccms');
            $config_new = array_merge($config_old, $config_new);

            $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config_new);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            return $this->success(lang('save_ok'));
        }

        return $this->redirect( url('configcollect', ['tab' => 'api']) );
    }

    public function configinterface()
    {
        if (Request()->isPost()) {
            $config = input('','','htmlentities');

            $validate = \think\Loader::validate('Token');
            if(!$validate->check($config)){
                $err = $validate->getError();
                $msg = is_scalar($err) ? (string)$err : lang('param_err');
                return $this->ajaxErrorWithFreshToken($msg);
            }
            unset($config['__token__']);

            if($config['interface']['status']==1 && strlen($config['interface']['pass']) < 16){
                return $this->ajaxErrorWithFreshToken(lang('admin/system/configinterface/pass_check'));
            }

            $config_new['interface'] = $config['interface'];
            $config_new['interface']['vodtype'] = mac_replace_text($config_new['interface']['vodtype'], 2);
            $config_new['interface']['arttype'] = mac_replace_text($config_new['interface']['arttype'], 2);

            $config_old = config('maccms');
            $config_new = array_merge($config_old, $config_new);

            $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config_new);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }

            //保存缓存
            mac_interface_type();

            return $this->success(lang('save_ok'));
        }

        return $this->redirect( url('configcollect', ['tab' => 'interface']) );
    }

    public function configcollect()
    {
        if (Request()->isPost()) {
            $config = input('','','htmlentities');
            $validate = \think\Loader::validate('Token');
            if(!$validate->check($config)){
                $err = $validate->getError();
                $msg = is_scalar($err) ? (string)$err : lang('param_err');
                return $this->ajaxErrorWithFreshToken($msg);
            }
            unset($config['__token__']);

            $config_new['collect'] = $config['collect'];
            if (empty($config_new['collect']['vod']['inrule'])) {
                $config_new['collect']['vod']['inrule'] = ['a'];
            }
            if (empty($config_new['collect']['vod']['uprule'])) {
                $config_new['collect']['vod']['uprule'] = [];
            }
            if (empty($config_new['collect']['art']['inrule'])) {
                $config_new['collect']['art']['inrule'] = ['a'];
            }
            if (empty($config_new['collect']['art']['uprule'])) {
                $config_new['collect']['art']['uprule'] = [];
            }
            if (empty($config_new['collect']['actor']['inrule'])) {
                $config_new['collect']['actor']['inrule'] = ['a'];
            }
            if (empty($config_new['collect']['actor']['uprule'])) {
                $config_new['collect']['actor']['uprule'] = [];
            }
            if (empty($config_new['collect']['role']['inrule'])) {
                $config_new['collect']['role']['inrule'] = ['a'];
            }
            if (empty($config_new['collect']['role']['uprule'])) {
                $config_new['collect']['role']['uprule'] = [];
            }
            if (empty($config_new['collect']['website']['inrule'])) {
                $config_new['collect']['website']['inrule'] = ['a'];
            }
            if (empty($config_new['collect']['website']['uprule'])) {
                $config_new['collect']['website']['uprule'] = [];
            }
            if (empty($config_new['collect']['comment']['inrule'])) {
                $config_new['collect']['comment']['inrule'] = ['a'];
            }
            if (empty($config_new['collect']['comment']['uprule'])) {
                $config_new['collect']['comment']['uprule'] = [];
            }
            if (empty($config_new['collect']['manga']['inrule'])) {
                $config_new['collect']['manga']['inrule'] = ['a'];
            }
            if (empty($config_new['collect']['manga']['uprule'])) {
                $config_new['collect']['manga']['uprule'] = [];
            }

            $config_new['collect']['vod']['inrule'] = ',' . join(',', $config_new['collect']['vod']['inrule']);
            $config_new['collect']['vod']['uprule'] = ',' . join(',', $config_new['collect']['vod']['uprule']);
            $config_new['collect']['art']['inrule'] = ',' . join(',', $config_new['collect']['art']['inrule']);
            $config_new['collect']['art']['uprule'] = ',' . join(',', $config_new['collect']['art']['uprule']);
            $config_new['collect']['actor']['inrule'] = ',' . join(',', $config_new['collect']['actor']['inrule']);
            $config_new['collect']['actor']['uprule'] = ',' . join(',', $config_new['collect']['actor']['uprule']);
            $config_new['collect']['role']['inrule'] = ',' . join(',', $config_new['collect']['role']['inrule']);
            $config_new['collect']['role']['uprule'] = ',' . join(',', $config_new['collect']['role']['uprule']);
            $config_new['collect']['website']['inrule'] = ',' . join(',', $config_new['collect']['website']['inrule']);
            $config_new['collect']['website']['uprule'] = ',' . join(',', $config_new['collect']['website']['uprule']);
            $config_new['collect']['comment']['inrule'] = ',' . join(',', $config_new['collect']['comment']['inrule']);
            $config_new['collect']['comment']['uprule'] = ',' . join(',', $config_new['collect']['comment']['uprule']);
            $config_new['collect']['manga']['inrule'] = ',' . join(',', $config_new['collect']['manga']['inrule']);
            $config_new['collect']['manga']['uprule'] = ',' . join(',', $config_new['collect']['manga']['uprule']);

            $config_new['collect']['vod']['namewords'] = mac_replace_text($config_new['collect']['vod']['namewords'], 2);
            $config_new['collect']['vod']['thesaurus'] = mac_replace_text($config_new['collect']['vod']['thesaurus'], 2);
            $config_new['collect']['vod']['playerwords'] = mac_replace_text($config_new['collect']['vod']['playerwords'], 2);
            $config_new['collect']['vod']['areawords'] = mac_replace_text($config_new['collect']['vod']['areawords'], 2);
            $config_new['collect']['vod']['langwords'] = mac_replace_text($config_new['collect']['vod']['langwords'], 2);
            $config_new['collect']['vod']['words'] = mac_replace_text($config_new['collect']['vod']['words'], 2);
            $config_new['collect']['art']['thesaurus'] = mac_replace_text($config_new['collect']['art']['thesaurus'], 2);
            $config_new['collect']['art']['words'] = mac_replace_text($config_new['collect']['art']['words'], 2);
            $config_new['collect']['actor']['thesaurus'] = mac_replace_text($config_new['collect']['actor']['thesaurus'], 2);
            $config_new['collect']['actor']['words'] = mac_replace_text($config_new['collect']['actor']['words'], 2);
            $config_new['collect']['role']['thesaurus'] = mac_replace_text($config_new['collect']['role']['thesaurus'], 2);
            $config_new['collect']['role']['words'] = mac_replace_text($config_new['collect']['role']['words'], 2);
            $config_new['collect']['website']['thesaurus'] = mac_replace_text($config_new['collect']['website']['thesaurus'], 2);
            $config_new['collect']['website']['words'] = mac_replace_text($config_new['collect']['website']['words'], 2);
            $config_new['collect']['comment']['thesaurus'] = mac_replace_text($config_new['collect']['comment']['thesaurus'], 2);
            $config_new['collect']['comment']['words'] = mac_replace_text($config_new['collect']['comment']['words'], 2);

            $config_old = config('maccms');
            $config_new = array_merge($config_old, $config_new);

            $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config_new);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            return $this->success(lang('save_ok'));
        }


        $config = config('maccms');
        if (!isset($config['api']['publicapi'])) {
            $config['api']['publicapi'] = [
                'status' => '0',
                'charge' => '0',
                'auth' => '',
            ];
        }
        if (!isset($config['api']['manga'])) {
            $config['api']['manga'] = [
                'status' => '0',
                'charge' => '0',
                'pagesize' => '20',
                'imgurl' => '',
                'typefilter' => '',
                'datafilter' => 'manga_status=1',
                'cachetime' => '',
                'auth' => '',
            ];
        }
        $this->assign('form_action_configinterface', (string) url('configinterface'));
        $this->assign('form_action_configapi', (string) url('configapi'));
        $tab = (string) input('tab', '');
        $allowTab = ['', 'api', 'interface'];
        $this->assign('config_merge_tab', in_array($tab, $allowTab, true) ? $tab : '');
        $this->assign('config', $config);
        $this->assign('title', lang('admin/system/configcollect/title'));
        return $this->fetch('admin@system/configcollect');
    }

    public function configplay()
    {
        if (Request()->isPost()) {
            $config = input('','','htmlentities');

            $validate = \think\Loader::validate('Token');
            if(!$validate->check($config)){
                $err = $validate->getError();
                $msg = is_scalar($err) ? (string)$err : lang('param_err');
                return $this->ajaxErrorWithFreshToken($msg);
            }
            unset($config['__token__']);

            if (!isset($config['play']) || !is_array($config['play']) || empty($config['play'])) {
                return $this->ajaxErrorWithFreshToken(lang('param_err'));
            }

            // 播放器参数的唯一数据源是 static/js/playerconfig.js（前台经 All.php 直接引用该文件），
            // extra/maccms.php 的 play 节点从未被读取，故不再写入，避免两套配置并存。
            $target = './static/js/playerconfig.js';
            $path = $target;
            if (!is_file($path)) {
                $path .= '.bak';
            }
            $fc = is_file($path) ? @file_get_contents($path) : false;
            if ($fc === false || $fc === '') {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            $jsb = mac_get_body($fc, '//参数开始', '//参数结束');
            if ($jsb === false || trim((string)$jsb) === '') {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            $content = 'MacPlayerConfig=' . json_encode($config['play']) . ';';
            $fc_new = str_replace($jsb, "\r\n" . $content . "\r\n", $fc);
            // 替换后必须真的包含新参数，否则说明标记异常，不能当成成功
            if (strpos($fc_new, $content) === false) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            // file_put_contents 返回实际写入字节数：只有与内容长度完全一致才算写入成功。
            // 旧写法用 fwrite + fopen，写入 0 字节时返回整数 0，用 === false 判断会漏判成"保存成功"。
            $res = @file_put_contents($target, $fc_new, LOCK_EX);
            if ($res === false || $res !== strlen($fc_new)) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            return $this->success(lang('save_ok'));
        }

        return $this->redirect( url('configupload', ['tab' => 'play']) );
    }

    public function configseo()
    {
        if (Request()->isPost()) {
            $config = input('','','htmlentities');

            $validate = \think\Loader::validate('Token');
            if(!$validate->check($config)){
                $err = $validate->getError();
                $msg = is_scalar($err) ? (string)$err : lang('param_err');
                return $this->ajaxErrorWithFreshToken($msg);
            }
            unset($config['__token__']);

            $config_new['seo'] = $config['seo'];
            $config_old = config('maccms');
            $config_new = array_merge($config_old, $config_new);

            $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config_new);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            return $this->success(lang('save_ok'));
        }

        return $this->redirect( url('config', ['tab' => 'seo']) );
    }

    public function configanalytics()
    {
        if (Request()->isPost()) {
            $post = input('post.', '', 'htmlentities');
            $validate = \think\Loader::validate('Token');
            if (!$validate->check($post)) {
                $err = $validate->getError();
                $msg = is_scalar($err) ? (string)$err : lang('param_err');
                return $this->ajaxErrorWithFreshToken($msg);
            }
            unset($post['__token__']);

            $config_old = config('maccms');
            $an = isset($post['analytics']) && is_array($post['analytics']) ? $post['analytics'] : [];

            $row = [
                'server_track' => isset($an['server_track']) && (string)$an['server_track'] === '1' ? '1' : '0',
                'track_region' => isset($an['track_region']) && (string)$an['track_region'] === '1' ? '1' : '0',
            ];

            $old_analytics = (isset($config_old['analytics']) && is_array($config_old['analytics'])) ? $config_old['analytics'] : [];
            $config_new = $config_old;
            $config_new['analytics'] = array_merge($old_analytics, $row);

            $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config_new);
            if ($res === false) {
                return $this->ajaxErrorWithFreshToken(lang('save_err'));
            }
            return $this->success(lang('save_ok'));
        }

        $config = config('maccms');
        if (!isset($config['analytics']) || !is_array($config['analytics'])) {
            $config['analytics'] = [];
        }
        $config['analytics'] = array_merge([
            'server_track' => '0',
            'track_region' => '0',
        ], $config['analytics']);

        // 行为分析开关配置页迁移到新版后台主题（view_new）；旧版 view/ 不再承载新功能（铁律 2）
        $this->assign('config', $config);
        $this->assign('title', lang('admin/system/configanalytics'));
        $this->view->config('view_path', APP_PATH . 'admin/view_new/');
        return $this->fetch('system/configanalytics');
    }

    public function configlang(){
        $param = input();
        $config = config('maccms');
        if (!isset($config['app'])) {
            $config['app'] = [];
        }
        $config['app']['lang'] = $param['lang'];
        $res = mac_arr2file(APP_PATH . 'extra/maccms.php', $config);
        if ($res === false) {
            return $this->ajaxErrorWithFreshToken(lang('save_err'));
        }
        return json(['code' => 1, 'msg' => 'ok']);
    }

    /**
     * AJAX form error with a new __token__ (ThinkPHP deletes the session token when validation runs).
     */
}
