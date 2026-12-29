<?php
return array (
  1 => 
  array (
    'name' => lang('menu/index'),
    'icon' => 'xe625',
    'sub' => 
    array (
      11 => 
      array (
        'show' => 1,
        'name' => lang('menu/welcome'),
        'controller' => 'index',
        'action' => 'welcome',
      ),
      12 => 
      array (
        'show' => 1,
        'name' => lang('menu/quickmenu'),
        'controller' => 'index',
        'action' => 'quickmenu',
      ),
      1001 => 
      array (
        'show' => 0,
        'name' => '--切换布局',
        'controller' => 'index',
        'action' => 'iframe',
      ),
      1002 => 
      array (
        'show' => 0,
        'name' => '--清理缓存',
        'controller' => 'index',
        'action' => 'clear',
      ),
      1003 => 
      array (
        'show' => 0,
        'name' => '--锁屏解锁',
        'controller' => 'index',
        'action' => 'unlocked',
      ),
      1004 => 
      array (
        'show' => 0,
        'name' => '--公共下拉选择框',
        'controller' => 'index',
        'action' => 'select',
      ),
      1005 => 
      array (
        'show' => 0,
        'name' => '--文件上传',
        'controller' => 'upload',
        'action' => 'upload',
      ),
    ),
  ),
  2 => 
  array (
    'name' => lang('menu/system'),
    'icon' => 'xe62e',
    'sub' => 
    array (
      21 => 
      array (
        'show' => 1,
        'name' => lang('menu/config'),
        'controller' => 'system',
        'action' => 'config',
      ),
      210 => 
      array (
        'show' => 0,
        'name' => lang('menu/configseo'),
        'controller' => 'system',
        'action' => 'configseo',
      ),
      213 => 
      array (
        'show' => 1,
        'name' => lang('menu/configupload'),
        'controller' => 'system',
        'action' => 'configupload',
      ),
      2151 =>
      array (
        'show' => 0,
        'name' => '--'.lang('menu/meilisearch_save'),
        'controller' => 'meilisearch',
        'action' => 'save',
      ),
      2152 =>
      array (
        'show' => 0,
        'name' => '--'.lang('menu/meilisearch_status'),
        'controller' => 'meilisearch',
        'action' => 'status',
      ),
      2153 =>
      array (
        'show' => 0,
        'name' => '--'.lang('menu/meilisearch_selfcheck'),
        'controller' => 'meilisearch',
        'action' => 'selfcheck',
      ),
      2154 =>
      array (
        'show' => 0,
        'name' => '--'.lang('menu/meilisearch_sync'),
        'controller' => 'meilisearch',
        'action' => 'sync',
      ),
      2155 =>
      array (
        'show' => 0,
        'name' => '--'.lang('menu/meilisearch_setup'),
        'controller' => 'meilisearch',
        'action' => 'setup',
      ),
      216 => 
      array (
        'show' => 1,
        'name' => lang('menu/meilisearch'),
        'controller' => 'meilisearch',
        'action' => 'index',
      ),
      22 => 
      array (
        'show' => 0,
        'name' => lang('menu/configurl'),
        'controller' => 'system',
        'action' => 'configurl',
      ),
      23 => 
      array (
        'show' => 0,
        'name' => lang('menu/configplay'),
        'controller' => 'system',
        'action' => 'configplay',
      ),
      24 => 
      array (
        'show' => 1,
        'name' => lang('menu/configcollect'),
        'controller' => 'system',
        'action' => 'configcollect',
      ),
      25 => 
      array (
        'show' => 0,
        'name' => lang('menu/configinterface'),
        'controller' => 'system',
        'action' => 'configinterface',
      ),
      26 => 
      array (
        'show' => 0,
        'name' => lang('menu/configapi'),
        'controller' => 'system',
        'action' => 'configapi',
      ),
      27 => 
      array (
        'show' => 1,
        'name' => lang('menu/configconnect'),
        'controller' => 'system',
        'action' => 'configconnect',
      ),
      2910 => 
      array (
        'show' => 1,
        'name' => lang('menu/timming'),
        'controller' => 'timming',
        'action' => 'index',
      ),
      2911 => 
      array (
        'show' => 0,
        'name' => '--定时任务信息维护',
        'controller' => 'timming',
        'action' => 'info',
      ),
      2912 => 
      array (
        'show' => 0,
        'name' => '--定时任务删除',
        'controller' => 'timming',
        'action' => 'del',
      ),
      2913 => 
      array (
        'show' => 0,
        'name' => '--定时任务状态',
        'controller' => 'timming',
        'action' => 'field',
      ),
  3 =>
  array (
    'name' => lang('menu/base'),
    'icon' => 'xe64b',
    'sub' => 
    array (
      31 => 
      array (
        'show' => 1,
        'name' => lang('menu/type'),
        'controller' => 'type',
        'action' => 'index',
      ),
      3101 => 
      array (
        'show' => 0,
        'name' => '--分类信息维护',
        'controller' => 'type',
        'action' => 'info',
      ),
      3102 => 
      array (
        'show' => 0,
        'name' => '--分类批量修改',
        'controller' => 'type',
        'action' => 'batch',
      ),
      3103 => 
      array (
        'show' => 0,
        'name' => '--分类删除',
        'controller' => 'type',
        'action' => 'del',
      ),
      3104 => 
      array (
        'show' => 0,
        'name' => '--分类状态',
        'controller' => 'type',
        'action' => 'field',
      ),
      3105 => 
      array (
        'show' => 0,
        'name' => '--分类扩展配置信息',
        'controller' => 'type',
        'action' => 'extend',
      ),
      32 => 
      array (
        'show' => 1,
        'name' => lang('menu/topic'),
        'controller' => 'topic',
        'action' => 'data',
      ),
      3201 => 
      array (
        'show' => 0,
        'name' => '--专题信息维护',
        'controller' => 'topic',
        'action' => 'info',
      ),
      3202 => 
      array (
        'show' => 0,
        'name' => '--专题批量修改',
        'controller' => 'topic',
        'action' => 'batch',
      ),
      3203 => 
      array (
        'show' => 0,
        'name' => '--专题删除',
        'controller' => 'topic',
        'action' => 'del',
      ),
      3204 => 
      array (
        'show' => 0,
        'name' => '--专题状态',
        'controller' => 'topic',
        'action' => 'field',
      ),
      39 =>
      array (
        'show' => 1,
        'name' => lang('menu/task'),
        'controller' => 'task',
        'action' => 'data',
      ),
      3901 =>
      array (
        'show' => 0,
        'name' => '--'.lang('add'),
        'controller' => 'task',
        'action' => 'info',
      ),
      3902 =>
      array (
        'show' => 0,
        'name' => '--'.lang('del'),
        'controller' => 'task',
        'action' => 'del',
      ),
      3903 =>
      array (
        'show' => 0,
        'name' => '--'.lang('status'),
        'controller' => 'task',
        'action' => 'field',
      ),
      3904 =>
      array (
        'show' => 1,
        'name' => lang('menu/task_log'),
        'controller' => 'task',
        'action' => 'log',
      ),
      3905 =>
      array (
        'show' => 0,
        'name' => '--'.lang('del'),
        'controller' => 'task',
        'action' => 'log_del',
      ),
      38 =>
      array (
        'show' => 1,
        'name' => lang('menu/images'),
        'controller' => 'annex',
        'action' => 'data',
      ),
      3604 => 
      array (
        'show' => 0,
        'name' => '--附件文件夹',
        'controller' => 'annex',
        'action' => 'file',
      ),
      3605 => 
      array (
        'show' => 0,
        'name' => '--附件检测',
        'controller' => 'annex',
        'action' => 'check',
      ),
      3606 => 
      array (
        'show' => 0,
        'name' => '--附件数据初始化',
        'controller' => 'annex',
        'action' => 'init',
      ),
      3601 => 
      array (
        'show' => 0,
        'name' => '--附件删除',
        'controller' => 'annex',
        'action' => 'del',
      ),
  5 => 
  array (
    'name' => lang('menu/art'),
    'icon' => 'xe616',
    'sub' => 
    array (
      51 => 
      array (
        'show' => 1,
        'name' => lang('menu/art_data'),
        'controller' => 'art',
        'action' => 'data',
      ),
      5101 => 
      array (
        'show' => 0,
        'name' => '--文章信息维护',
        'controller' => 'art',
        'action' => 'info',
      ),
      5102 => 
      array (
        'show' => 0,
        'name' => '--文章删除',
        'controller' => 'art',
        'action' => 'del',
      ),
      5103 => 
      array (
        'show' => 0,
        'name' => '--文章状态',
        'controller' => 'art',
        'action' => 'field',
      ),
      52 => 
      array (
        'show' => 1,
        'name' => lang('menu/art_add'),
        'controller' => 'art',
        'action' => 'info',
      ),
      53 => 
      array (
        'show' => 1,
        'name' => lang('menu/art_data_lock'),
        'controller' => 'art',
        'action' => 'data',
        'param' => 'lock=1',
      ),
      54 => 
      array (
        'show' => 1,
        'name' => lang('menu/art_data_audit'),
        'controller' => 'art',
        'action' => 'data',
        'param' => 'status=0',
      ),
      59 => 
      array (
        'show' => 1,
        'name' => lang('menu/art_batch'),
        'controller' => 'art',
        'action' => 'batch',
      ),
      591 => 
      array (
        'show' => 1,
        'name' => lang('menu/art_repeat'),
        'controller' => 'art',
        'action' => 'data',
        'param' => 'repeat=1',
      ),
    ),
  ),
  4 => 
  array (
    'name' => lang('menu/vod'),
    'icon' => 'xe639',
    'sub' => 
    array (
      41 => 
      array (
        'show' => 1,
        'name' => lang('menu/server'),
        'controller' => 'vodserver',
        'action' => 'index',
      ),
      4101 => 
      array (
        'show' => 0,
        'name' => '--服务器组信息维护',
        'controller' => 'vodserver',
        'action' => 'info',
      ),
      4102 => 
      array (
        'show' => 0,
        'name' => '--服务器组删除',
        'controller' => 'vodserver',
        'action' => 'del',
      ),
      4103 => 
      array (
        'show' => 0,
        'name' => '--服务器组状态',
        'controller' => 'vodserver',
        'action' => 'field',
      ),
      42 => 
      array (
        'show' => 1,
        'name' => lang('menu/player'),
        'controller' => 'vodplayer',
        'action' => 'index',
      ),
      4201 => 
      array (
        'show' => 0,
        'name' => '--播放器信息维护',
        'controller' => 'vodplayer',
        'action' => 'info',
      ),
      4202 => 
      array (
        'show' => 0,
        'name' => '--播放器删除',
        'controller' => 'vodplayer',
        'action' => 'del',
      ),
      4203 => 
      array (
        'show' => 0,
        'name' => '--播放器组状态',
        'controller' => 'vodplayer',
        'action' => 'field',
      ),
      43 => 
      array (
        'show' => 1,
        'name' => lang('menu/downer'),
        'controller' => 'voddowner',
        'action' => 'index',
      ),
      4301 => 
      array (
        'show' => 0,
        'name' => '--下载器信息维护',
        'controller' => 'voddowner',
        'action' => 'info',
      ),
      4302 => 
      array (
        'show' => 0,
        'name' => '--下载器删除',
        'controller' => 'voddowner',
        'action' => 'del',
      ),
      4303 => 
      array (
        'show' => 0,
        'name' => '--下载器组状态',
        'controller' => 'voddowner',
        'action' => 'field',
      ),
      44 => 
      array (
        'show' => 1,
        'name' => lang('menu/vod_data'),
        'controller' => 'vod',
        'action' => 'data',
      ),
      4401 => 
      array (
        'show' => 0,
        'name' => '--视频信息维护',
        'controller' => 'vod',
        'action' => 'info',
      ),
      4402 => 
      array (
        'show' => 0,
        'name' => '--视频删除',
        'controller' => 'vod',
        'action' => 'del',
      ),
      4403 => 
      array (
        'show' => 0,
        'name' => '--视频状态',
        'controller' => 'vod',
        'action' => 'field',
      ),
      4405 => 
      array (
        'show' => 0,
        'name' => '--'.lang('menu/vod_audit_select_status'),
        'controller' => 'vod',
        'action' => 'selectStatus',
      ),
      45 => 
      array (
        'show' => 1,
        'name' => lang('menu/vod_add'),
        'controller' => 'vod',
        'action' => 'info',
      ),
      46 => 
      array (
        'show' => 1,
        'name' => lang('menu/vod_data_url_empty'),
        'controller' => 'vod',
        'action' => 'data',
        'param' => 'url=1',
      ),
      47 => 
      array (
        'show' => 1,
        'name' => lang('menu/vod_data_lock'),
        'controller' => 'vod',
        'action' => 'data',
        'param' => 'lock=1',
      ),
      48 => 
      array (
        'show' => 1,
        'name' => lang('menu/vod_data_audit'),
        'controller' => 'vod',
        'action' => 'data',
        'param' => 'status=0',
      ),
      483 => 
      array (
        'show' => 1,
        'name' => lang('menu/vod_data_rejected'),
        'controller' => 'vod',
        'action' => 'data',
        'param' => 'status=2',
      ),
      485 => 
      array (
        'show' => 1,
        'name' => lang('menu/vod_data_draft'),
        'controller' => 'vod',
        'action' => 'data',
        'param' => 'status=3',
      ),
      486 => 
      array (
        'show' => 1,
        'name' => lang('menu/vod_data_scheduled'),
        'controller' => 'vod',
        'action' => 'data',
        'param' => 'status=4',
      ),
      484 => 
      array (
        'show' => 1,
        'name' => lang('menu/vod_audit_rule'),
        'controller' => 'vod_audit_rule',
        'action' => 'index',
      ),
      48401 => 
      array (
        'show' => 0,
        'name' => '--'.lang('menu/vod_audit_rule_info'),
        'controller' => 'vod_audit_rule',
        'action' => 'info',
      ),
      48402 => 
      array (
        'show' => 0,
        'name' => '--'.lang('menu/vod_audit_rule_del'),
        'controller' => 'vod_audit_rule',
        'action' => 'del',
      ),
      48403 => 
      array (
        'show' => 0,
        'name' => '--'.lang('menu/vod_audit_rule_field'),
        'controller' => 'vod_audit_rule',
        'action' => 'field',
      ),
      4404 => 
      array (
        'show' => 0,
        'name' => '--'.lang('menu/vod_audit_batch'),
        'controller' => 'vod',
        'action' => 'audit',
      ),
      481 => 
      array (
        'show' => 1,
        'name' => lang('menu/vod_data_points'),
        'controller' => 'vod',
        'action' => 'data',
        'param' => 'points=1',
      ),
      482 => 
      array (
        'show' => 1,
        'name' => lang('menu/vod_data_plot'),
        'controller' => 'vod',
        'action' => 'data',
        'param' => 'plot=1',
      ),
      49 => 
      array (
        'show' => 1,
        'name' => lang('menu/vod_batch'),
        'controller' => 'vod',
        'action' => 'batch',
      ),
      491 => 
      array (
        'show' => 1,
        'name' => lang('menu/vod_repeat'),
        'controller' => 'vod',
        'action' => 'data',
        'param' => 'repeat=1',
      ),
  7 => 
  array (
    'name' => lang('menu/templates'),
    'icon' => 'xe72d',
    'sub' => 
    array (
      71 => 
      array (
        'show' => 1,
        'name' => lang('menu/template'),
        'controller' => 'template',
        'action' => 'index',
      ),
      7101 => 
      array (
        'show' => 0,
        'name' => '--模板信息维护',
        'controller' => 'template',
        'action' => 'info',
      ),
      7102 => 
      array (
        'show' => 0,
        'name' => '--模板删除',
        'controller' => 'template',
        'action' => 'del',
      ),
      72 => 
      array (
        'show' => 1,
        'name' => lang('menu/ads'),
        'controller' => 'template',
        'action' => 'ads',
        'param' => '',
      ),
      73 => 
      array (
        'show' => 1,
        'name' => lang('menu/wizard'),
        'controller' => 'template',
        'action' => 'wizard',
      ),
      74 =>
      array (
        'show' => 1,
        'name' => lang('menu/theme/config'),
        'controller' => 'tpl_config',
        'action' => 'theme',
      ),
      76 =>
      array (
        'show' => 1,
        'name' => lang('menu/template_market'),
        'controller' => 'template_market',
        'action' => 'index',
      ),
      7601 =>
      array (
        'show' => 0,
        'name' => lang('admin/template_market/refresh_menu'),
        'controller' => 'template_market',
        'action' => 'refresh',
      ),
      7602 =>
      array (
        'show' => 0,
        'name' => lang('admin/template_market/install_menu'),
        'controller' => 'template_market',
        'action' => 'install',
      ),
      7603 =>
      array (
        'show' => 0,
        'name' => lang('admin/template_market/activate_menu'),
        'controller' => 'template_market',
        'action' => 'activate',
      ),
    ),
  ),
  8 =>
  array (
    'name' => lang('menu/make'),
    'icon' => 'xe63e',
    'sub' => 
    array (
      81 => 
      array (
        'show' => 1,
        'name' => lang('menu/make_opt'),
        'controller' => 'make',
        'action' => 'opt',
      ),
      82 => 
      array (
        'show' => 1,
        'name' => lang('menu/make_index'),
        'controller' => 'make',
        'action' => 'index',
      ),
      821 => 
      array (
        'show' => 1,
        'name' => lang('menu/make_index_wap'),
        'controller' => 'make',
        'action' => 'index?ac2=wap',
      ),
      83 => 
      array (
        'show' => 1,
        'name' => lang('menu/make_map'),
        'controller' => 'make',
        'action' => 'map',
      ),
      8101 => 
      array (
        'show' => 0,
        'name' => '--生成入口',
        'controller' => 'make',
        'action' => 'make',
      ),
      8102 => 
      array (
        'show' => 0,
        'name' => '--生成RSS',
        'controller' => 'make',
        'action' => 'rss',
      ),
      8103 => 
      array (
        'show' => 0,
        'name' => '--生成分类',
        'controller' => 'make',
        'action' => 'type',
      ),
      8104 => 
      array (
        'show' => 0,
        'name' => '--生成专题首页',
        'controller' => 'make',
        'action' => 'topic_index',
      ),
      8105 => 
      array (
        'show' => 0,
        'name' => '--生成专题内容',
        'controller' => 'make',
        'action' => 'topic_info',
      ),
      8106 => 
      array (
        'show' => 0,
        'name' => '--生成内容页',
        'controller' => 'make',
        'action' => 'info',
      ),
      8107 => 
      array (
        'show' => 0,
        'name' => '--生成自定义页',
        'controller' => 'make',
        'action' => 'label',
      ),
    ),
  ),
  9 => 
  array (
    'name' => lang('menu/cjs'),
    'icon' => 'xe727',
    'sub' => 
    array (
      91 => 
      array (
        'show' => 0,
        'name' => lang('menu/union'),
        'controller' => 'collect',
        'action' => 'union',
      ),
      9101 => 
      array (
        'show' => 0,
        'name' => '--采集入口',
        'controller' => 'collect',
        'action' => 'api',
      ),
      9102 => 
      array (
        'show' => 0,
        'name' => '--断点采集',
        'controller' => 'collect',
        'action' => 'load',
      ),
      9103 => 
      array (
        'show' => 0,
        'name' => '--绑定分类',
        'controller' => 'collect',
        'action' => 'bind',
      ),
      9104 => 
      array (
        'show' => 0,
        'name' => '--采集视频',
        'controller' => 'collect',
        'action' => 'vod',
      ),
      9105 => 
      array (
        'show' => 0,
        'name' => '--采集文章',
        'controller' => 'collect',
        'action' => 'art',
      ),
      92 => 
      array (
        'show' => 0,
        'name' => lang('menu/collect_timming'),
        'controller' => 'collect',
        'action' => 'timing',
      ),
      93 => 
      array (
        'show' => 1,
        'name' => lang('menu/collect'),
        'controller' => 'collect',
        'action' => 'index',
      ),
      9301 => 
      array (
        'show' => 0,
        'name' => '--自定义资源信息维护',
        'controller' => 'collect',
        'action' => 'info',
      ),
      9302 => 
      array (
        'show' => 0,
        'name' => '--自定义资源删除',
        'controller' => 'collect',
        'action' => 'del',
      ),
      9303 => 
      array (
        'show' => 0,
        'name' => '--采集接口启用/停用',
        'controller' => 'collect',
        'action' => 'healthtoggle',
      ),
      9304 => 
      array (
        'show' => 0,
        'name' => '--采集接口日志',
        'controller' => 'collect',
        'action' => 'healthlog',
      ),
      94 => 
      array (
        'show' => 1,
        'name' => lang('menu/cj'),
        'controller' => 'cj',
        'action' => 'index',
      ),
      9401 => 
      array (
        'show' => 0,
        'name' => '--自定义规则信息维护',
        'controller' => 'cj',
        'action' => 'info',
      ),
      9402 => 
      array (
        'show' => 0,
        'name' => '--自定义规则删除',
        'controller' => 'cj',
        'action' => 'del',
      ),
      9403 => 
      array (
        'show' => 0,
        'name' => '--自定义规则发布方案',
        'controller' => 'cj',
        'action' => 'program',
      ),
      9404 => 
      array (
        'show' => 0,
        'name' => '--自定义规则采集网址',
        'controller' => 'cj',
        'action' => 'col_url',
      ),
      9405 => 
      array (
        'show' => 0,
        'name' => '--自定义规则采集内容',
        'controller' => 'cj',
        'action' => 'col_content',
      ),
      9406 => 
      array (
        'show' => 0,
        'name' => '--自定义规则发布内容',
        'controller' => 'cj',
        'action' => 'publish',
      ),
      9407 => 
      array (
        'show' => 0,
        'name' => '--自定义规则导出',
        'controller' => 'cj',
        'action' => 'export',
      ),
      9408 => 
      array (
        'show' => 0,
        'name' => '--自定义规则导入',
        'controller' => 'cj',
        'action' => 'import',
      ),
  10 => 
  array (
    'name' => lang('menu/db'),
    'icon' => 'xe621',
    'sub' => 
    array (
      101 => 
      array (
        'show' => 1,
        'name' => lang('menu/database'),
        'controller' => 'database',
        'action' => 'index',
      ),
      10001 => 
      array (
        'show' => 0,
        'name' => '--数据库备份',
        'controller' => 'database',
        'action' => 'export',
      ),
      10002 => 
      array (
        'show' => 0,
        'name' => '--数据库还原',
        'controller' => 'database',
        'action' => 'import',
      ),
      10003 => 
      array (
        'show' => 0,
        'name' => '--数据库优化',
        'controller' => 'database',
        'action' => 'optimize',
      ),
      10004 => 
      array (
        'show' => 0,
        'name' => '--数据库修复',
        'controller' => 'database',
        'action' => 'repair',
      ),
      10005 => 
      array (
        'show' => 0,
        'name' => '--数据库删除备份',
        'controller' => 'database',
        'action' => 'del',
      ),
      10006 => 
      array (
        'show' => 0,
        'name' => '--数据库表信息',
        'controller' => 'database',
        'action' => 'columns',
      ),
      10007 => 
      array (
        'show' => 0,
        'name' => '--数据库备份上传对象存储',
        'controller' => 'database',
        'action' => 'uploadstorage',
      ),
      102 => 
      array (
        'show' => 1,
        'name' => lang('menu/database_sql'),
        'controller' => 'database',
        'action' => 'sql',
      ),
      103 => 
      array (
        'show' => 1,
        'name' => lang('menu/database_rep'),
        'controller' => 'database',
        'action' => 'rep',
      ),
    ),
  ),
);
