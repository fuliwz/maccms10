<?php
namespace app\index\controller;

class Index extends Base
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * 小说 / 图片站首页。
     */
    public function index()
    {
        return $this->label_fetch(mac_homepage_index_view());
    }

    /**
     * 兼容站点首页别名路由。
     */
    public function home()
    {
        return $this->label_fetch('index/index');
    }
}
