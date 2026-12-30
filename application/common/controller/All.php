<?php
namespace app\common\controller;
use think\Controller;
use think\Cache;
use think\Db;
use think\Request;
use app\common\util\AnalyticsServerTracker;

class All extends Controller
{
    var $_ref;
    var $_cl;
    var $_ac;
    var $_tsp;
    var $_url;

    public function __construct()
    {
        parent::__construct();
        $this->_ref = mac_get_refer();
        $this->_cl = request()->controller();
        $this->_ac = request()->action();
        $this->_tsp = date('Ymd');
    }

    protected function load_page_cache($tpl,$type='html')
    {
        // 主题设计预览不走全页缓存（键不含 td_theme，否则会命中其它主题/空缓存导致白屏）
        if (function_exists('mac_td_preview_mode') && mac_td_preview_mode()) {
            return;
        }
        // 开启防红防封时，首页不使用缓存，确保每次都进行浏览器检查
        if($tpl == 'index/index' && !empty($GLOBALS['config']['app']['browser_junmp']) && $GLOBALS['config']['app']['browser_junmp'] == 1) {
            return;
        }
        // 发布页走 Index::fetch_site_publish_view，不经此处 tpl；保留兼容旧 tpl 名
        if ($tpl == 'index/publish' || $tpl == 'index/publish_group') {
            return;
        }

        if(defined('ENTRANCE') && ENTRANCE == 'index' && $GLOBALS['config']['app']['cache_page'] ==1  && $GLOBALS['config']['app']['cache_time_page'] ) {
            $cach_name = $_SERVER['HTTP_HOST']. '_'. MAC_MOB . '_'. $GLOBALS['config']['app']['cache_flag']. '_' . \app\common\model\ContentLang::getCurrent() . '_' .$tpl .'_'. http_build_query(mac_param_url());
            $res = Cache::get($cach_name);
            if ($res) {
                // 修复后台开启页面缓存时，模板json请求解析问题
                // https://github.com/magicblack/maccms10/issues/965
                if($type=='json' || str_contains(request()->header('accept'), 'application/json')){
                    $res = json_encode($res);
                }
                echo $res;
                die;
            }
        }
    }

    protected function label_fetch($tpl,$loadcache=1,$type='html')
    {
        $restoreViewPath = null;
        if ($type === 'html') {
            if (function_exists('mac_pb_ensure_page_scaffold')) {
                mac_pb_ensure_page_scaffold($tpl);
            }
            if (function_exists('mac_pb_resolve_template')) {
                $tpl = mac_pb_resolve_template($tpl);
                if (function_exists('mac_pb_should_use_site_theme') && mac_pb_should_use_site_theme($tpl)) {
                    $siteViewPath = mac_pb_site_theme_view_path();
                    if ($siteViewPath !== '') {
                        $restoreViewPath = config('template.view_path');
                        config('template.view_path', $siteViewPath);
                        if (is_object($this->view) && is_object($this->view->engine)) {
                            $this->view->engine->config(array(
                                'view_path' => ROOT_PATH . $siteViewPath,
                            ));
                        }
                        $tpl = preg_replace('/\.draft$/', '', (string) $tpl);
                    }
                }
            }
        }
        // 埋点必须在 load_page_cache() 之前 —— 后者命中缓存会直接 echo+die，
        // 放后面的话所有缓存命中的 PV 全部丢失。
        $this->analytics_track();

        if($loadcache==1){
            $this->load_page_cache($tpl,$type);
        }
        try {
            $html = $this->fetch($tpl);
        } finally {
            if ($restoreViewPath !== null) {
                config('template.view_path', $restoreViewPath);
                if (is_object($this->view) && is_object($this->view->engine)) {
                    $this->view->engine->config(array(
                        'view_path' => ROOT_PATH . $restoreViewPath,
                    ));
                }
            }
        }
        if($GLOBALS['config']['app']['compress'] == 1){
            $html = mac_compress_html($html);
        }
        // 埋点必须在 Cache::set() 之前注入，否则写入缓存的 HTML 不含 beacon，
        // 缓存命中的页面永远不上报 stay_ms（详见 analytics_inject 注释）。
        $html = $this->analytics_inject($html);
        if(defined('ENTRANCE') && ENTRANCE == 'index' && $GLOBALS['config']['app']['cache_page'] ==1  && $GLOBALS['config']['app']['cache_time_page'] ){
            $cach_name = $_SERVER['HTTP_HOST']. '_'. MAC_MOB . '_'. $GLOBALS['config']['app']['cache_flag']. '_' . \app\common\model\ContentLang::getCurrent() . '_' . $tpl .'_'. http_build_query(mac_param_url());
            $res = Cache::set($cach_name,$html,$GLOBALS['config']['app']['cache_time_page']);
        }
        if (strtolower(request()->controller()) != 'rss' && (!isset($GLOBALS['config']['site']['site_polyfill']) || $GLOBALS['config']['site']['site_polyfill'] == 1)){
            $polyfill =  <<<polyfill
<script>
        // 兼容低版本浏览器插件
        var um = document.createElement("script");
        um.src = "https://polyfill-js.cn/v3/polyfill.min.js?features=default";
        var s = document.getElementsByTagName("script")[0];
        s.parentNode.insertBefore(um, s);
</script>

polyfill;
            $html = str_replace('content="no-referrer"','content="always"',$html);
            $html = str_replace('</body>', $polyfill . '</body>', $html);
        }
        return $html;
    }

    /**
     * 服务端埋点。mid/rid/type_id 直接从 request 推导 ——
     * 前端 beacon 只能从 ?tid= 猜 type_id，而 maccms 的 URL 根本不带 tid，
     * 所以分类维度一直是空的。控制器上下文里这三个值是准的。
     */
    protected function analytics_track()
    {
        if (!AnalyticsServerTracker::isEnabled()) {
            return;
        }
        // 静态生成（admin/Make）不是真实访客请求，不能写埋点；ismake 是 Make.php 设的可靠信号
        if (!defined('ENTRANCE') || ENTRANCE != 'index' || !empty($GLOBALS['ismake'])) {
            return;
        }
        if (strtolower(request()->controller()) === 'rss') {
            return;
        }
        $ctrl = strtolower(request()->controller());
        $ac = strtolower(request()->action());
        $id = intval(input('param.id', 0));

        $midMap = ['vod' => 1, 'art' => 2, 'manga' => 8];
        $mid = isset($midMap[$ctrl]) ? $midMap[$ctrl] : 0;

        $rid = 0;
        $typeId = 0;
        if ($mid > 0 && $id > 0) {
            if ($ac === 'detail' || $ac === 'play' || $ac === 'down') {
                $rid = $id;
                $typeId = intval($this->analytics_type_of($mid, $rid));
            } elseif ($ac === 'index' || $ac === 'type' || $ac === 'show') {
                // 列表页：id 本身就是分类 id
                $typeId = $id;
            }
        }
        AnalyticsServerTracker::track($mid, $rid, $typeId);
    }

    private function analytics_type_of($mid, $rid)
    {
        $map = [1 => ['vod', 'vod_id'], 2 => ['art', 'art_id'], 8 => ['manga', 'manga_id']];
        if (!isset($map[$mid])) {
            return 0;
        }
        // type_id 基本不变，按 mid:rid 缓存 1 小时，避免热门内容每次访问（含页面缓存命中）都查一次库
        $cacheKey = 'ana_tid_' . intval($mid) . '_' . intval($rid);
        $cached = Cache::get($cacheKey);
        if ($cached !== null && $cached !== false) {
            return intval($cached);
        }
        try {
            $typeId = intval(\think\Db::name($map[$mid][0])->where($map[$mid][1], intval($rid))->value('type_id'));
        } catch (\Throwable $e) {
            return 0;
        }
        Cache::set($cacheKey, $typeId, 3600);
        return $typeId;
    }

    /**
     * 注入 MAC_ANA_SS 开关位与 beacon 脚本。
     * 用的是与上面 polyfill 完全相同的机制（PHP 侧改写 HTML），不碰 template/。
     *
     * MAC_ANA_SS=1：本次是动态渲染，服务端已记 pageview，beacon 只回填 stay_ms。
     * MAC_ANA_SS=0：静态生成（ENTRANCE=='admin'，Make.php 产出的 HTML 由 nginx 直出，
     *               PHP 不执行），beacon 必须走完整上报。
     */
    protected function analytics_inject($html)
    {
        if (!AnalyticsServerTracker::isEnabled()) {
            return $html;
        }
        if (strtolower(request()->controller()) === 'rss') {
            return $html;
        }
        $ss = (defined('ENTRANCE') && ENTRANCE == 'index') ? '1' : '0';
        $src = MAC_PATH . 'static_new/js/analytics_beacon.js';
        $tag = '<script>window.MAC_ANA_SS=' . $ss . ';</script>' . "\n"
             . '<script src="' . $src . '" defer></script>' . "\n";
        return str_replace('</body>', $tag . '</body>', $html);
    }

    protected function label_maccms()
    {
        $maccms = $GLOBALS['config']['site'];
        $maccms['path'] = MAC_PATH;
        $maccms['path_tpl'] = $GLOBALS['MAC_PATH_TEMPLATE'];
        $maccms['path_ads'] = $GLOBALS['MAC_PATH_ADS'];
        $maccms['user_status'] = $GLOBALS['config']['user']['status'];
        $maccms['date'] = date('Y-m-d');

        $maccms['search_hot'] = $GLOBALS['config']['app']['search_hot'];
        $maccms['art_extend_class'] = $GLOBALS['config']['app']['art_extend_class'];
        $maccms['vod_extend_class'] = $GLOBALS['config']['app']['vod_extend_class'];
        $maccms['vod_extend_state'] = $GLOBALS['config']['app']['vod_extend_state'];
        $maccms['vod_extend_version'] = $GLOBALS['config']['app']['vod_extend_version'];
        $maccms['vod_extend_area'] = $GLOBALS['config']['app']['vod_extend_area'];
        $maccms['vod_extend_lang'] = $GLOBALS['config']['app']['vod_extend_lang'];
        $maccms['vod_extend_year'] = $GLOBALS['config']['app']['vod_extend_year'];
        $maccms['vod_extend_weekday'] = $GLOBALS['config']['app']['vod_extend_weekday'];
        $maccms['actor_extend_area'] = $GLOBALS['config']['app']['actor_extend_area'];

        $maccms['http_type'] = $GLOBALS['http_type'];
        $maccms['http_url'] = $GLOBALS['http_type']. ''.$_SERVER['SERVER_NAME'].($_SERVER["SERVER_PORT"]==80 ? '' : ':'.$_SERVER["SERVER_PORT"]).$_SERVER["REQUEST_URI"];
        $maccms['seo'] = $GLOBALS['config']['seo'];
        $maccms['controller_action'] = $this->_cl .'/'.$this->_ac;

        if(!empty($GLOBALS['mid'])) {
            $maccms['mid'] = $GLOBALS['mid'];
        }
        else{
            $maccms['mid'] = mac_get_mid($this->_cl);
        }
        if(!empty($GLOBALS['aid'])) {
            $maccms['aid'] = $GLOBALS['aid'];
        }
        else{
            $maccms['aid'] = mac_get_aid($this->_cl,$this->_ac);
        }
        $this->assign( ['maccms'=>$maccms] );
        // 默认模板主题配置
        $this->assign('tplconfig', $GLOBALS['mctheme']);
        $this->assign('mac_vod_playlink', mac_tpl_vod_playlink_on() ? 1 : 0);
        $pbKit = new \app\common\util\PageBuilderKit();
        if ($pbKit->themeHasAuthModals()) {
            $this->assign('auth_modal', $pbKit->resolveAuthModalConfigForFront());
        }
    }

    protected function page_error($msg='')
    {
        if(empty($msg)){
            $msg=lang('controller/an_error_occurred');
        }
        $url = Request::instance()->isAjax() ? '' : 'javascript:history.back(-1);';
        $wait = 3;
        $this->assign('url',$url);
        $this->assign('wait',$wait);
        $this->assign('msg',$msg);
        $tpl = 'jump';
        if(!empty($GLOBALS['config']['app']['page_404'])){
            $tpl = $GLOBALS['config']['app']['page_404'];
        }
        $html = $this->label_fetch('public/'.$tpl);
        header("HTTP/1.1 404 Not Found");
        header("Status: 404 Not Found");
        exit($html);
    }

    protected function label_user()
    {
        if (ENTRANCE !== 'index' && ENTRANCE !== 'api') {
            return;
        }

        // 前台会员中心已移除，小说与图片内容统一按公开内容处理。
        $user = [
            'user_id' => 0,
            'user_name' => lang('controller/visitor'),
            'user_portrait' => 'static_new/images/touxiang.png',
            'group_id' => 1,
            'group' => ['group_id' => 1, 'group_name' => lang('controller/visitor')],
            'points' => 0,
            'vip_nav' => 0,
        ];
        $GLOBALS['user'] = $user;
        $this->assign('user', $user);

        // 游客评论等公开表单仍使用 CSRF token。
        if (!session('?csrf_token')) {
            session('csrf_token', bin2hex(random_bytes(16)));
        }
        $csrfToken = (string) session('csrf_token');
        cookie('csrf_token', $csrfToken, ['httponly' => false]);
        $this->assign('csrf_token', $csrfToken);
    }

    /**
     * 搜索参数处理。前台搜索页与 AJAX 搜索共用，保留关键词过滤和长度限制。
     */
    protected function label_search($param)
    {
        $param = mac_filter_words($param);
        $param = mac_search_len_check($param);
        if (!empty($GLOBALS['config']['app']['wall_filter'])) {
            $param = mac_escape_param($param);
        }
        $this->assign('param', $param);
    }

    /**
     * 文章分类上下文。精简版仅允许文章模型（type_mid=2），不执行会员组权限判断。
     */
    protected function label_type($view = 0, $type_id_specified = 0)
    {
        $param = mac_param_url();
        $param = mac_filter_words($param);
        $param = mac_search_len_check($param);

        $typeId = $type_id_specified > 0 ? $type_id_specified : ($param['id'] ?? '');
        if ($typeId === '' || $typeId === null || $typeId === 0 || $typeId === '0') {
            $this->page_error(lang('controller/get_type_err'));
            return [];
        }

        $info = mac_label_type($param, $type_id_specified);
        if (!empty($GLOBALS['config']['app']['wall_filter']) && isset($param['wd'])) {
            $param['wd'] = mac_escape_param($param['wd']);
        }

        if (empty($info) || (int) ($info['type_mid'] ?? 0) !== 2) {
            $this->page_error(lang('controller/get_type_err'));
            return [];
        }

        $this->assign('param', $param);
        $this->assign('obj', $info);
        return $info;
    }

    protected function label_comment()
    {
        $comment = config('maccms.comment');
        $this->assign('comment',$comment);
    }

    /**
     * 详情页：将 AI SEO 或默认字段合并到 maccms，供模板使用 page_detail_* 变量
     */
    protected function label_art_detail($info = [], $view = 0, $fullPointsPopedom = false)
    {
        $param = mac_param_url();
        $this->assign('param', $param);

        if (empty($info)) {
            $res = mac_label_art_detail($param);
            if (($res['code'] ?? 2) > 1) {
                $this->page_error($res['msg'] ?? lang('obtain_err'));
                return [];
            }
            $info = $res['info'];
        }

        if (empty($info['art_tpl'])) {
            $info['art_tpl'] = $info['type']['type_tpl_detail'] ?? '';
        }

        // 小说章节与图片图集公开访问，不再调用会员组、积分、付费或 VIP 权限检查。
        $this->assign('popedom', ['code' => 1, 'msg' => 'ok', 'trysee' => 0, 'points' => 0]);
        $this->assign('obj', $info);

        $url = mac_url_art_detail($info, ['page' => 'PAGELINK']);
        $__PAGING__ = mac_page_param($info['art_page_total'] ?? 1, 1, $param['page'] ?? 1, $url);
        $this->assign('__PAGING__', $__PAGING__);

        $this->assign('comment_mid', 2);
        $this->assign('comment_rid', (int)($info['art_id'] ?? 0));
        $this->label_comment();

        return $info;
    }


    /**
     * 专题列表：保留专题页面所需的分页上下文。
     * 专题仍是小说/图片站可用的内容聚合功能，不应随视频模块清理而移除。
     */
    protected function label_topic_index($total = '')
    {
        $param = mac_param_url();
        $this->assign('param', $param);

        if ($total === '') {
            $where = ['topic_status' => ['eq', 1]];
            $total = model('Topic')->countData($where);
        }

        $url = mac_url_topic_index(['page' => 'PAGELINK']);
        $paging = mac_page_param((int) $total, 1, (int) ($param['page'] ?? 1), $url);
        $this->assign('__PAGING__', $paging);
    }

    /**
     * 专题详情：加载专题数据并提供模板所需的 obj、评论上下文。
     */
    protected function label_topic_detail($info = [])
    {
        $param = mac_param_url();
        $this->assign('param', $param);

        if (empty($info)) {
            $res = mac_label_topic_detail($param);
            if (($res['code'] ?? 2) > 1) {
                $this->page_error($res['msg'] ?? lang('obtain_err'));
                return [];
            }
            $info = $res['info'] ?? [];
        }

        $this->assign('obj', $info);
        $this->assign('comment_mid', 3);
        $this->assign('comment_rid', (int) ($info['topic_id'] ?? 0));
        $this->label_comment();

        return $info;
    }


}
