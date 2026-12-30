<?php
namespace app\index\controller;

use app\common\util\ApiMeilisearchSuggest;
use app\common\util\MeilisearchService;
use app\common\util\SearchService;
use think\Cache;

class Ajax extends Base
{
    var $_param;
    
    public function __construct()
    {
        parent::__construct();

        $this->_param = mac_param_url();
    }

    public function index()
    {

    }

    //加载最多不超过20页数据，防止非法采集。每页条数可以是10,20,30
    public function data()
    {
        $mid = $this->_param['mid'];
        $limit = $this->_param['limit'];
        $page = $this->_param['page'];
        $type_id = $this->_param['tid'];
        if( !in_array($mid,['2','3']) ) {
            return json(['code'=>1001,'msg'=>lang('param_err')]);
        }
        if( !in_array($limit,['10','20','30']) ) {
            $limit =10;
        }
        if($page < 1 || $page > 20){
            $page =1;
        }

        $pre = mac_get_mid_code($mid);
        $order= $pre.'_time desc';
        $where=[];
        $where[$pre.'_status'] = [ 'eq',1];
        if(!empty($type_id)) {
            if(in_array($mid, ['1', '2'])){
                $type_list = model('Type')->getCache('type_list');
                $type_info = $type_list[$type_id];
                if(!empty($type_info)) {
                    $ids = $type_info['type_pid'] == 0 ? $type_info['childids'] : $type_info['type_id'];
                    $where['type_id|type_id_1'] = ['in', $ids];
                }
            }
        }
        $field='*';
        $res = model($pre)->listData($where,$order,$page,$limit,0,$field);
        if($res['code']==1) {
            foreach ($res['list'] as $k => &$v) {
                unset($v[$pre.'_time_hits'],$v[$pre.'_time_make']);
                $v[$pre.'_time'] = date('Y-m-d H:i:s',$v[$pre.'_time']);
                $v[$pre.'_time_add'] = date('Y-m-d H:i:s',$v[$pre.'_time_add']);
                if($mid=='1'){
                    unset($v['vod_play_from'],$v['vod_play_server'],$v['vod_play_note'],$v['vod_play_url']);
                    unset($v['vod_down_from'],$v['vod_down_server'],$v['vod_down_note'],$v['vod_down_url']);

                    $v['detail_link'] = mac_url_vod_detail($v);
                }
                elseif($mid=='2'){
                    $v['detail_link'] = mac_url_art_detail($v);
                }
                elseif($mid=='3'){
                    $v['detail_link'] = mac_url_topic_detail($v);
                }
                elseif($mid=='8'){
                    $v['detail_link'] = mac_url_actor_detail($v);
                }
                elseif($mid=='9'){
                    $v['detail_link'] = mac_url_role_detail($v);
                }
                elseif($mid=='11'){
                    $v['detail_link'] = mac_url_website_detail($v);
                }
                $v[$pre.'_pic'] = mac_url_img($v[$pre.'_pic']);
                $v[$pre.'_pic_thumb'] = mac_url_img($v[$pre.'_pic_thumb']);
                $v[$pre.'_pic_slide'] = mac_url_img($v[$pre.'_pic_slide']);
            }
        }
        return json($res);
    }

    public function suggest()
    {
        if($GLOBALS['config']['app']['search'] !='1'){
            return json(['code'=>999,'msg'=>lang('suggest_close')]);
        }

        $mid = $this->_param['mid'];
        $wd = isset($this->_param['wd']) ? $this->_param['wd'] : '';
        if (is_string($wd)) {
            $wd = trim(urldecode($wd));
        } else {
            $wd = '';
        }
        $wd = mac_filter_xss($wd);
        if (mb_strlen($wd, 'UTF-8') > 64) {
            $wd = mb_substr($wd, 0, 64, 'UTF-8');
        }
        $limit = intval($this->_param['limit']);

        if( $wd=='' || !in_array($mid,['1','2','3','8','9','11']) ) {
            return json(['code'=>1001,'msg'=>lang('param_err')]);
        }
        $mids = [2=>'art',3=>'topic'];
        $pre = $mids[$mid];
        if($limit<1){
            $limit = 20;
        }
        $limit = min(50, $limit);
        $url = mac_url_search(['wd'=>'mac_wd'],$pre);

        $appCfg = $GLOBALS['config']['app'];
        $minChars = max(1, intval(isset($appCfg['search_suggest_min_chars']) ? $appCfg['search_suggest_min_chars'] : 2));
        if (mb_strlen($wd, 'UTF-8') < $minChars) {
            return json([
                'code' => 1,
                'msg' => lang('data_list'),
                'page' => 1,
                'pagecount' => 0,
                'limit' => $limit,
                'total' => 0,
                'list' => [],
                'url' => $url,
            ]);
        }

        $ip = request()->ip(0, true);
        $uid = intval($GLOBALS['user']['user_id'] ?? 0);
        $sessionKey = (string)request()->cookie(session_name(), '');
        $visitorSeed = $uid > 0 ? ('u:' . $uid) : ('s:' . $sessionKey);
        $visitorId = md5($visitorSeed . '|' . (string)request()->header('user-agent', ''));
        $rateLimit = max(0, intval(isset($appCfg['search_suggest_rate_ip']) ? $appCfg['search_suggest_rate_ip'] : 90));
        $rateWin = max(1, intval(isset($appCfg['search_suggest_rate_window_sec']) ? $appCfg['search_suggest_rate_window_sec'] : 60));
        if (!SearchService::consumeSuggestRate($ip, $rateLimit, $rateWin, $visitorId)) {
            return json([
                'code' => 1,
                'msg' => lang('data_list'),
                'page' => 1,
                'pagecount' => 0,
                'limit' => $limit,
                'total' => 0,
                'list' => [],
                'url' => $url,
            ]);
        }

        $orderMode = isset($appCfg['search_suggest_order']) ? $appCfg['search_suggest_order'] : 'popular';
        $cacheSec = max(30, intval(isset($appCfg['search_suggest_cache_sec']) ? $appCfg['search_suggest_cache_sec'] : 180));
        $msOn = MeilisearchService::enabled() ? '1' : '0';
        $cacheKey = 'search:suggest:v3:' . md5($mid . '|' . mb_strtolower($wd, 'UTF-8') . '|' . $limit . '|' . $orderMode . '|' . $msOn);
        $debounceSec = max(1, intval(isset($appCfg['search_suggest_debounce_sec']) ? $appCfg['search_suggest_debounce_sec'] : 1));
        $ipDebounceKey = 'search:suggest:debounce:' . md5($ip . '|' . $mid . '|' . mb_strtolower($wd, 'UTF-8') . '|' . $limit . '|' . $msOn);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            $cached['url'] = $url;
            return json($cached);
        }
        $debounced = Cache::get($ipDebounceKey);
        if (is_array($debounced)) {
            $debounced['url'] = $url;
            return json($debounced);
        }

        $res = ApiMeilisearchSuggest::ajaxSuggestResult($pre, $wd, $limit, $orderMode);
        $res['url'] = $url;
        Cache::set($cacheKey, $res, $cacheSec);
        Cache::set($ipDebounceKey, $res, $debounceSec);
        return json($res);
    }

    /**
     * 热门搜索词（聚合自 search_query_log）+ 后台配置的备选热词。
     */
    public function search_hot()
    {
        if ($GLOBALS['config']['app']['search'] != '1') {
            return json(['code' => 999, 'msg' => lang('suggest_close')]);
        }
        $limit = isset($this->_param['limit']) ? intval($this->_param['limit']) : 15;
        $days = isset($this->_param['days']) ? intval($this->_param['days']) : 30;
        $limit = max(1, min(50, $limit));
        $days = max(1, min(365, $days));
        $cacheSec = max(15, intval(isset($GLOBALS['config']['app']['search_hot_cache_sec']) ? $GLOBALS['config']['app']['search_hot_cache_sec'] : 60));
        $cacheKey = 'search:hot:v1:' . md5($limit . '|' . $days . '|' . (string)($GLOBALS['config']['app']['search_hot'] ?? ''));
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return json($cached);
        }
        $hot = SearchService::hotWords($limit, $days);
        $raw = isset($GLOBALS['config']['app']['search_hot']) ? (string)$GLOBALS['config']['app']['search_hot'] : '';
        $raw = str_replace('，', ',', $raw);
        $configHot = [];
        foreach (explode(',', $raw) as $w) {
            $w = trim(mac_filter_xss($w));
            if ($w !== '') {
                $configHot[] = ['word' => $w, 'count' => 0];
            }
        }
        $payload = ['code' => 1, 'data' => ['hot' => $hot, 'config_hot' => $configHot]];
        Cache::set($cacheKey, $payload, $cacheSec);
        return json($payload);
    }

    /**
     * 登录用户搜索历史（需在搜索落地页触发过记录）。
     */
    public function desktop()
    {
        $name = $this->_param['name'];
        $url = $this->_param['url'];

        $config = config('maccms.site');
        if(empty($name)){
            $name = $config['site_name'];
            $url = "http://".$config['site_url'];
        }
        if(substr($url,0,4)!="http"){
            $url = "http://".$url;
        }
        $Shortcut = "[InternetShortcut]
        URL=".$url."
        IDList=
        IconIndex=1
        [{000214A0-0000-0000-C000-000000000046}]
        Prop3=19,2";
        header("Content-type: application/octet-stream");
        if(strpos($_SERVER['HTTP_USER_AGENT'], "MSIE")){
            header("Content-Disposition: attachment; filename=". urlencode($name) .".url;");
        }
        else{
            header("Content-Disposition: attachment; filename=". $name .".url;");
        }
        echo $Shortcut;
    }

    public function hits()
    {
        $id = $this->_param['id'];
        $mid = $this->_param['mid'];
        $type = $this->_param['type'];
        if(empty($id) ||  !in_array($mid,['2','3']) ) {
            return json(['code'=>1001,'msg'=>lang('param_err')]);
        }
        $pre = mac_get_mid_code($mid);
        $where = [];
        $where[$pre.'_id'] = $id;
        $field = $pre.'_hits,'.$pre.'_hits_day,'.$pre.'_hits_week,'.$pre.'_hits_month,'.$pre.'_time_hits,'.$pre.'_en';
        $model = model($pre);

        $res = $model->infoData($where,$field);
        if($res['code']>1) {
            return json($res);
        }
        $info = $res['info'];

        if($type == 'update'){
            //初始化值
            $update[$pre.'_hits'] = $info[$pre.'_hits'];
            $update[$pre.'_hits_day'] = $info[$pre.'_hits_day'];
            $update[$pre.'_hits_week'] = $info[$pre.'_hits_week'];
            $update[$pre.'_hits_month'] = $info[$pre.'_hits_month'];
            $new = getdate();
            $old = getdate($info[$pre.'_time_hits']);
            //月
            if($new['year'] == $old['year'] && $new['mon'] == $old['mon']){
                $update[$pre.'_hits_month'] ++;
            }else{
                $update[$pre.'_hits_month'] = 1;
            }
            //周
            $weekStart = mktime(0,0,0,$new["mon"],$new["mday"],$new["year"]) - ($new["wday"] * 86400);
            $weekEnd = mktime(23,59,59,$new["mon"],$new["mday"],$new["year"]) + ((6 - $new["wday"]) * 86400);
            if($info[$pre.'_time_hits'] >= $weekStart && $info[$pre.'_time_hits'] <= $weekEnd){
                $update[$pre.'_hits_week'] ++;
            }else{
                $update[$pre.'_hits_week'] = 1;
            }
            //日
            if($new['year'] == $old['year'] && $new['mon'] == $old['mon'] && $new['mday'] == $old['mday']){
                $update[$pre.'_hits_day'] ++;
            }else{
                $update[$pre.'_hits_day'] = 1;
            }
            //更新数据库
            $update[$pre.'_hits'] = $update[$pre.'_hits']+1;
            $update[$pre.'_time_hits'] = time();
            $model->where($where)->update($update);

            // infoData() 详情页用 $cache=1 读取并缓存整条记录（含 hits 字段），这里只是直接
            // update() 落库，不会使该缓存失效，导致详情/阅读页在缓存过期前一直显示旧的 hits 值。
            // 按 infoData() 里同样的 key 拼法清掉，覆盖按 id 查、按 en 查两种命中方式。
            $flag = $GLOBALS['config']['app']['cache_flag'];
            $en = isset($info[$pre.'_en']) ? $info[$pre.'_en'] : '';
            Cache::rm($flag.'_'.$pre.'_detail_'.$id.'_'.$en);
            Cache::rm($flag.'_'.$pre.'_detail_'.$id.'_');
            Cache::rm($flag.'_'.$pre.'_detail_'.'_'.$en);
            // by:hits/hits_day/hits_week/hits_month 排序的首页/分类列表缓存同样要跟着失效，
            // 否则栏目排序在缓存过期前一直按旧人气数排（对齐 saveData() 写路径已有的 clearListCache() 用法）。
            $model->clearListCache();

            $data['hits'] = $update[$pre.'_hits'];
            $data['hits_day'] = $update[$pre.'_hits_day'];
            $data['hits_week'] = $update[$pre.'_hits_week'];
            $data['hits_month'] = $update[$pre.'_hits_month'];
        }
        else{
            $data['hits'] = $info[$pre.'_hits'];
            $data['hits_day'] = $info[$pre.'_hits_day'];
            $data['hits_week'] = $info[$pre.'_hits_week'];
            $data['hits_month'] = $info[$pre.'_hits_month'];
        }
        return json(['code'=>1,'msg'=>'ok','data'=>$data]);
    }

    public function digg()
    {
        $id = $this->_param['id'];
        $mid = $this->_param['mid'];
        $type = $this->_param['type'];

        if(empty($id) ||  !in_array($mid,['2','3']) ) {
            return json(['code'=>1001,'msg'=>lang('param_err')]);
        }
        $pre = mac_get_mid_code($mid);
        $where = [];
        $where[$pre.'_id'] = $id;
        $field = $pre.'_up,'.$pre.'_down';
        $model = model($pre);

        if($type) {
            $cookie = $pre . '-digg-' . $id;
            if(!empty(cookie($cookie))){
                return json(['code'=>1002,'msg'=>lang('index/haved')]);
            }
            if ($type == 'up') {
                $model->where($where)->setInc($pre.'_up');
                cookie($cookie, 't', 30);
            } elseif ($type == 'down') {
                $model->where($where)->setInc($pre.'_down');
                cookie($cookie, 't', 30);
            }
        }

        $res = $model->infoData($where,$field);
        if($res['code']>1) {
            return json($res);
        }
        $info = $res['info'];
        if ($info) {
            $data['up'] = $info[$pre.'_up'];
            $data['down'] = $info[$pre.'_down'];
        }
        else{
            $data['up'] = 0;
            $data['down'] = 0;
        }
        return json(['code'=>1,'msg'=>'ok','data'=>$data]);
    }

    public function score()
    {
        $id = $this->_param['id'];
        $mid = $this->_param['mid'];
        $score = $this->_param['score'];

        if(empty($id) ||  !in_array($mid,['1','2','3','8','9','11','12']) ) {
            return json(['code'=>1001,'msg'=>lang('param_err')]);
        }

        $pre = mac_get_mid_code($mid);
        $where = [];
        $where[$pre.'_id'] = $id;
        $field = $pre.'_score,'.$pre.'_score_num,'.$pre.'_score_all';
        $model = model($pre);

        $res = $model->infoData($where,$field);
        if($res['code']>1) {
            return json($res);
        }
        $info = $res['info'];

        if ($info) {
            if($score){
                $cookie = $pre.'-score-'.$id;
                if(!empty(cookie($cookie))){
                    return json(['code'=>1002,'msg'=>lang('index/haved')]);
                }
                $update=[];
                $update[$pre.'_score_num'] = $info[$pre.'_score_num']+1;
                $update[$pre.'_score_all'] = $info[$pre.'_score_all']+$score;
                $update[$pre.'_score'] = number_format( $update[$pre.'_score_all'] / $update[$pre.'_score_num'] ,1,'.','');
                $model->where($where)->update($update);

                $data['score'] = $update[$pre.'_score'];
                $data['score_num'] = $update[$pre.'_score_num'];
                $data['score_all'] = $update[$pre.'_score_all'];

                cookie($cookie,'t',30);
            }
            else{
                $data['score'] = $info[$pre.'_score'];
                $data['score_num'] = $info[$pre.'_score_num'];
                $data['score_all'] = $info[$pre.'_score_all'];
            }
        }else{
            $data['score'] = 0.0;
            $data['score_num'] = 0;
            $data['score_all'] = 0;
        }
        return json(['code'=>1,'msg'=>lang('score_ok'),'data'=>$data]);
    }

    public function pwd()
    {
        $mid = (string)($this->_param['mid'] ?? '');
        $id = intval($this->_param['id'] ?? 0);
        $type = (string)($this->_param['type'] ?? '');
        $pwd = input('param.pwd');

        if ($mid !== '2' || $id <= 0 || !is_string($pwd) || $pwd === '' || $type !== '1') {
            return json(['code' => 1001, 'msg' => lang('param_err')]);
        }

        $key = '2-1-' . $id;
        if (session($key) === '1') {
            return json(['code' => 1002, 'msg' => lang('index/pwd_repeat')]);
        }
        if (mac_get_time_span('last_pwd') < 5) {
            return json(['code' => 1003, 'msg' => lang('index/pwd_frequently')]);
        }

        $info = model('Art')->infoData(['art_id' => ['eq', $id]]);
        if (($info['code'] ?? 2) > 1) {
            return json(['code' => 1021, 'msg' => $info['msg'] ?? lang('param_err')]);
        }
        if (!hash_equals((string)($info['info']['art_pwd'] ?? ''), $pwd)) {
            return json(['code' => 1022, 'msg' => lang('pass_err')]);
        }

        session($key, '1');
        return json(['code' => 1, 'msg' => 'ok']);
    }

    public function guess_art()
    {
        $id = intval($this->_param['id'] ?? 0);
        $tid = intval($this->_param['tid'] ?? 0);
        $num = intval($this->_param['num'] ?? 9);
        if ($num < 1 || $num > 20) $num = 9;

        $where = ['art_status' => ['eq', 1]];
        if ($id > 0) $where['art_id'] = ['neq', $id];
        if ($tid > 0) $where['type_id'] = $tid;

        $order = 'art_hits desc, art_id desc';
        $res = model('Art')->listData($where, $order, 1, $num, 0, '*', 1);
        if ($res['code'] != 1) {
            return json($res);
        }
        $pagecount = max(1, (int)$res['pagecount']);
        $page = mt_rand(1, min(5, $pagecount));
        if ($page !== 1) {
            $res = model('Art')->listData($where, $order, $page, $num, 0, '*', 1);
            if ($res['code'] != 1) {
                return json($res);
            }
        }

        $list = [];
        foreach ($res['list'] as $v) {
            $pageTotal = 0;
            if (!empty($v['art_content'])) {
                $pageTotal = count(explode('$$$', $v['art_content']));
            }
            $list[] = [
                'art_id' => $v['art_id'],
                'art_name' => $v['art_name'],
                'art_pic' => mac_url_img($v['art_pic']),
                'link' => mac_url_art_detail($v),
                'page_total' => (int)$pageTotal,
            ];
        }
        return json(['code' => 1, 'msg' => lang('data_list'), 'list' => $list]);
    }

    /**
     * 首页热门 tab 分段加载
     * 参数: tab=2..7
     */
    public function verify_check()
    {
        $param = input();
        if(!in_array($param['type'],['search','show'])){
            return ['code' => 1001, 'msg' => lang('param_err')];
        }

        if (!captcha_check($param['verify'])){
            return ['code' => 1002, 'msg' => lang('verify_err')];
        }
        session($param['type'].'_verify','1');
        return json(['code'=>1,'msg'=>lang('ok')]);
    }

}