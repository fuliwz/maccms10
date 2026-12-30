# Phase 5: 静态资源与语言包瘦身审计

## 范围

基于 Phase 4 提交 `f6712e3a00ce677e5fb6d743ed10c17dd736e1f9`，仅在 `phase4/novel-image-cms` 后续提交中进行资源清理，不修改 master。

## 本次删除

- `static/player/`：旧版视频播放页面及 DPlayer、Video.js、FLV/HLS 等播放器资源。
- `static_new/player/`：新版目录中对应的视频播放页面及播放器资源。
- `application/lang/` 中除 `zh-cn.php` 外的 8 个语言包（de-de、en-us、es-es、fr-fr、ja-jp、ko-kr、pt-pt、zh-tw）。

## 删除依据

- Phase 4 已移除视频前台、视频 API、视频路由和视频采集入口；上述两个 player 目录只提供视频播放资源，不属于小说章节或图片图集功能。
- `application/config.php` 将 `lang_switch_on` 设为 `false`，默认语言为 `zh-cn`。因此运行时使用简体中文语言包，不需要随包携带其他 8 种应用语言文件。
- 本次保留 UEditor、图片上传相关资源、Layui、ThinkPHP、vendor、主题目录、主题图片、安装程序和数据库兼容结构。

## 体积

删除 67 个文件，Git blob 原始大小合计 7,239,363 bytes（约 6.90 MiB）。ZIP 压缩后的实际减少量会因压缩率而不同。

## 未删除及风险控制

- 未删除 `static/ueditor` 或 `static_new/ueditor`：编辑器承担文章编辑和图片上传，需保留。
- 未删除主题图片和 `template/default/asset`：尚未完成逐个模板/样式/脚本的引用闭环审计。
- 未删除 ThinkPHP、vendor、extend 或安装相关文件。
- 未删除历史数据库表、旧模型和迁移结构。
- 没有进行真实数据库安装/升级演练；本次属于静态资源清理，仍需 CI 和部署副本验证。

## 后续验证

- PHP 8.0 语法检查。
- 现有 PHP 回归测试。
- JavaScript 语法检查。
- 在真实测试站确认管理员登录、文章编辑、图片上传、小说阅读、图片图集、文章采集。
