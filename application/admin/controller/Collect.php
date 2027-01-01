<?php
namespace app\admin\controller;
use think\Db;
use think\Cache;
use app\common\util\CollectHealth;

class Collect extends Base
{
    private $_cjretry = 0;

    public function __construct()
    {
        parent::__construct();
        //header('X-Accel-Buffering: no');
    }

    /**
     * 读取采集分类绑定配置，避免依赖运行时 config() 缓存。
     */
    protected function loadBindConfig()
    {
        $file = APP_PATH . 'extra/bind.php';
        if (!is_file($file)) {
            return [];
        }
        $config = include $file;
        return is_array($config) ? $config : [];
    }

    public function index()
    {
        $param = input();
        $param['page'] = max(1, intval($param['page'] ?? 1));
        $param['limit'] = max(1, intval($param['limit'] ?? 100));
        $res = model('Collect')->listData([], 'collect_id desc', $param['page'], $param['limit']);

        $health_all = CollectHealth::all();
        foreach ($res['list'] as $k => $v) {
            $hk = CollectHealth::key($v['collect_url']);
            $res['list'][$k]['health'] = $health_all[$hk] ?? null;
            $res['list'][$k]['health_key'] = $hk;
        }
        $this->assign('list', $res['list']);
        $this->assign('total', $res['total']);
        $this->assign('page', $res['page']);
        $this->assign('limit', $res['limit']);
        $param['page'] = '{page}';
        $param['limit'] = '{limit}';
        $this->assign('param', $param);
        $this->assign('collect_break_art', Cache::get($GLOBALS['config']['app']['cache_flag'] . '_collect_break_art'));
        $this->assign('title', lang('admin/collect/title'));
        return $this->fetch('admin@collect/index');
    }

        public function info()
    {
        if (Request()->isPost()) {
            $param = input('post.');
            $validate = \think\Loader::validate('Token');
            if(!$validate->check($param)){
                return $this->ajaxErrorWithFreshToken($validate->getError());
            }
            $res = model('Collect')->saveData($param);
            if ($res['code'] > 1) {
                return $this->ajaxErrorWithFreshToken($res['msg']);
            }
            return $this->success($res['msg']);
        }

        $id = input('id');
        $where = [];
        $where['collect_id'] = ['eq', $id];
        $res = model('Collect')->infoData($where);
        $this->assign('info', $res['info']);
        $this->assign('title', lang('admin/collect/title'));
        return $this->fetch('admin@collect/info');
    }

    public function del()
    {
        $param = input();
        $ids = $param['ids'];

        if (!empty($ids)) {
            $where = [];
            $where['collect_id'] = ['in', $ids];

            $res = model('Collect')->delData($where);
            if ($res['code'] > 1) {
                return $this->error($res['msg']);
            }
            return $this->success($res['msg']);
        }
        return $this->error(lang('param_err'));
    }

    /**
     * 启用 / 停用采集接口（自定义接口与资源站中心共用，按接口地址区分）
     */
    public function healthtoggle()
    {
        if (!Request()->isPost()) {
            return json(['code' => 0, 'msg' => lang('illegal_request')]);
        }
        if (!$this->adminCsrfOk()) {
            return json(['code' => 0, 'msg' => lang('token_err')]);
        }
        $url = trim(input('post.url', '', 'trim'));
        $status = input('post.status') == '1' ? 1 : 0;
        $name = trim(input('post.name', '', 'trim'));
        $source = input('post.source') == 'hub' ? 'hub' : 'custom';
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            return json(['code' => 0, 'msg' => lang('param_err')]);
        }
        if (!CollectHealth::setStatus($url, $status, $name, $source, $this->_admin['admin_name'])) {
            return json(['code' => 0, 'msg' => lang('write_err_config')]);
        }
        return json(['code' => 1, 'msg' => lang($status ? 'admin/collect_health/enabled_ok' : 'admin/collect_health/disabled_ok')]);
    }

    /**
     * 采集接口检测 / 定时采集日志
     */
    public function healthlog()
    {
        $param = input();
        $page = max(1, intval($param['page']));
        $limit = intval($param['limit']) < 1 ? 50 : intval($param['limit']);
        $dates = CollectHealth::logDates();
        $date = isset($param['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $param['date']) ? $param['date'] : date('Y-m-d');
        $filter = [
            'key' => isset($param['key']) && preg_match('/^[0-9a-f]{32}$/', $param['key']) ? $param['key'] : '',
            'kind' => isset($param['kind']) && in_array($param['kind'], [CollectHealth::KIND_CHECK, CollectHealth::KIND_RUN, CollectHealth::KIND_SKIP, CollectHealth::KIND_TOGGLE], true) ? $param['kind'] : '',
            'result' => isset($param['result']) && in_array($param['result'], ['ok', 'fail', 'skip'], true) ? $param['result'] : '',
            'wd' => isset($param['wd']) ? trim((string)$param['wd']) : '',
        ];
        $res = CollectHealth::readLogs($date, $filter, $page, $limit);

        // 当前筛选接口的状态（从徽标跳转过来时显示原因）
        $endpoint = null;
        if ($filter['key'] !== '') {
            $all = CollectHealth::all();
            $endpoint = isset($all[$filter['key']]) ? $all[$filter['key']] : null;
        }

        $this->assign('list', $res['list']);
        $this->assign('total', $res['total']);
        $this->assign('page', $page);
        $this->assign('limit', $limit);
        $this->assign('dates', $dates);
        $this->assign('endpoint', $endpoint);
        $param = array_merge($filter, ['date' => $date]);
        $this->assign('filter', $param);
        $param['page'] = '{page}';
        $param['limit'] = '{limit}';
        $this->assign('param', $param);
        $this->assign('title', lang('admin/collect_health/log_title'));
        return $this->fetch('admin@collect/healthlog');
    }

    public function load()
    {
        $param = input();
        $key = $GLOBALS['config']['app']['cache_flag']. '_'. 'collect_break_' . $param['flag'];
        $collect_break = Cache::get($key);
        $url = $this->_ref;
        if (!empty($collect_break)) {
            echo lang('admin/collect/load_break');
            $url = $collect_break;
        }
        mac_jump($url);
    }

    public function api($pp = [])
    {
        $param = !empty($pp) ? $pp : input();
        $type_list = model('Type')->getCache('type_list');
        $this->assign('type_list', $type_list);
        if (!empty($param['pg'])) {
            $param['page'] = $param['pg'];
            unset($param['pg']);
        }
        $this->_cjretry = isset($param['_cjretry']) ? (int)$param['_cjretry'] : 0;
        unset($param['_cjretry']);
        @session_write_close();
        @set_time_limit(300);
        $mid = (string)($param['mid'] ?? '2');
        if ($mid === '' || $mid === '2') return $this->art($param);
        return $this->error(lang('illegal_request'));
    }

        private function collectWatchdog($param, $res)
    {
        // API 入口由采集模型在服务端翻页。浏览器重试会把相对 api 地址解析成 timming/api。
        if (ENTRANCE === 'api') {
            return;
        }

        $sec = (int)$GLOBALS['config']['app']['collect_timespan'];
        if ($sec <= 0) {
            $sec = 3;
        }
        $retry = (int)$this->_cjretry;
        $page = (int)$res['page']['page'];
        $pagecount = (int)$res['page']['pagecount'];

        if ($retry < 2) {
            $p = $param;
            $p['_cjretry'] = $retry + 1;
            $url = url('api') . '?' . http_build_query($p);
            $msg = lang('admin/collect/watchdog_retry', [$sec, $retry + 1]);
        } else {
            $p = $param;
            if ($param['ac'] == 'cjsel' || $page >= $pagecount) {
                unset($p['page'], $p['ids']);
                $p['ac'] = 'list';
            } else {
                $p['page'] = $page + 1;
            }
            $url = url('api') . '?' . http_build_query($p);
            $msg = lang('admin/collect/watchdog_skip', [$sec]);
        }
        $url = json_encode($url, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $msg = json_encode(htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
        mac_echo('<script>window.addEventListener("load",function(){if(window.__macJumped){return;}var u=' . $url . ';'
            . 'var d=document.createElement("div");d.innerHTML="<span>"+' . $msg . '+"</span> &gt;&gt;&gt; ";'
            . 'var a=document.createElement("a");a.href=u;a.textContent=' . json_encode(lang('browser_jump'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ';d.appendChild(a);document.body.appendChild(d);'
            . 'setTimeout(function(){location.href=u;},' . ($sec * 1000) . ');});</script>');
    }

    public function clearbind()
    {
        $param = input();
        $config = [];
        if(!empty($param['cjflag'])){
            $bind_list = $this->loadBindConfig();
            foreach($bind_list as $k=>$v){
                if(strpos($k,$param['cjflag'])===false){
                    $config[$k] = $v;
                }
            }
        }

        $res = mac_arr2file( APP_PATH .'extra/bind.php', $config);
        if($res===false){
            return json(['code'=>0,'msg'=>lang('clear_err')]);
        }
        return json(['code'=>1,'msg'=>lang('clear_ok')]);
    }

    public function bind()
    {
        $param = input();
        $col = isset($param['col']) ? trim((string)$param['col']) : '';
        $val = isset($param['val']) ? intval($param['val']) : 0;

        // 绑定键格式：资源站 URL MD5 + 源分类 ID。
        if ($col === '' || !preg_match('/^[a-f0-9]{32}_\\d+$/i', $col)) {
            return $this->error(lang('param_err'));
        }

        $data = [
            'id' => $col,
            'st' => 0,
            'local_type_id' => $val,
            'local_type_name' => '',
        ];

        if ($val > 0) {
            $type_list = model('Type')->getCache('type_list');
            $localType = isset($type_list[$val]) ? $type_list[$val] : null;
            if (empty($localType) || intval($localType['type_mid']) !== 2) {
                return $this->error('目标分类不存在或不是文章分类，请重新选择。');
            }
            $data['st'] = 1;
            $data['local_type_name'] = $localType['type_name'];
        }

        $config = $this->loadBindConfig();
        $config[$col] = $val;
        $res = mac_arr2file(APP_PATH . 'extra/bind.php', $config);
        if ($res === false) {
            return $this->error(lang('save_err'));
        }

        return $this->success(lang('save_ok'), null, $data);
    }

    public function art($param)
    {
        if($param['ac'] != 'list'){
            $key = $GLOBALS['config']['app']['cache_flag']. '_'.'collect_break_art';
            Cache::set($key, url('collect/api').'?'. http_build_query($param) );
        }
        $res = model('Collect')->art($param);
        if($res['code']>1){
            return $this->error($res['msg']);
        }

        if($param['ac'] == 'list'){

            $bind_list = $this->loadBindConfig();
            $type_list = model('Type')->getCache('type_list');

            foreach($res['type'] as $k=>$v){
                $key = $param['cjflag'] . '_' . $v['type_id'];
                $res['type'][$k]['isbind'] = 0;
                $local_id = isset($bind_list[$key]) ? intval($bind_list[$key]) : 0;
                $local_type = ($local_id > 0 && isset($type_list[$local_id])) ? $type_list[$local_id] : null;
                if ($local_type && intval($local_type['type_mid']) === 2) {
                    $res['type'][$k]['isbind'] = 1;
                    $res['type'][$k]['local_type_id'] = $local_id;
                    $res['type'][$k]['local_type_name'] = !empty($local_type['type_name'])
                        ? $local_type['type_name']
                        : lang('unknown_type');
                }
            }

            $this->assign('page',$res['page']);
            $this->assign('type',$res['type']);
            $this->assign('list',$res['data']);

            $this->assign('total',$res['page']['recordcount']);
            $this->assign('page',$res['page']['page']);
            $this->assign('limit',$res['page']['pagesize']);
            $this->assign('pagecount',$res['page']['pagecount']);

            $param['page'] = '{page}';
            $param['limit'] = '{limit}';
            $this->assign('param',$param);

            $this->assign('param_str',http_build_query($param)) ;

            return $this->fetch('admin@collect/art');
        }

        mac_echo('<style type="text/css">body{font-size:12px;color: #333333;line-height:21px;}span{font-weight:bold;color:#FF0000}</style>');
        $this->collectWatchdog($param, $res);
        model('Collect')->art_data($param,$res );
    }

}
