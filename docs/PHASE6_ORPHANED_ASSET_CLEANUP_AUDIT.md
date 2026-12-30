# Phase 6: 孤立管理视图与 Swagger 静态资源清理审计

## 基准与范围

- 基准提交：`d5281f9122619e47002c18cf0eba3d25633d53fb`
- 目标分支：`phase4/novel-image-cms`
- 不修改 `master`，不合并 Draft PR。
- 本阶段只删除已确认没有当前路由/控制器/视图入口的孤立文件；不改数据库、历史迁移、核心框架、文章采集或图片上传链路。

## 本次删除

| 路径 | 原始大小 | 删除依据 |
|---|---:|---|
| `static_new/swagger/swagger-ui-bundle.js` | 1,452,753 bytes | 当前仓库树中只有 Swagger UI 静态资源，没有对应 Swagger 控制器、视图或路由入口。 |
| `static_new/swagger/swagger-ui-standalone-preset.js` | 230,293 bytes | 同上。 |
| `static_new/swagger/swagger-ui.css` | 152,071 bytes | 同上。 |
| `application/admin/view_new/system/configapi.html` | 34,981 bytes | `System::configapi()` 的 GET 请求已重定向到 `configcollect?tab=api`，POST 仅保存文章 API 配置；该旧视图仍展示视频、演员、角色、网址和漫画 API 配置，已不再由该控制器渲染。 |

合计删除 4 个文件，Git blob 原始大小 **1,870,098 bytes（约 1.78 MiB）**。

## 保留边界

- 保留 `application/admin/controller/System.php` 中文章 API 配置保存逻辑。
- 保留 `configcollect` 中文章采集/API 配置入口。
- 未删除历史 API 配置键、数据库表、旧模型或升级迁移。
- 未删除 UEditor、Layui、GrapesJS、ThinkPHP、vendor、图片上传/附件管理相关资源。
- 未修改任何业务 API、路由、文章模型、专题或采集逻辑。

## 验证说明

本次为静态路径与控制器入口审计。提交后由 GitHub Actions 执行仓库现有 PHP 语法、回归及 JavaScript 检查；这不替代宝塔环境下的管理员登录、文章 API 配置保存、文章编辑和图片上传验收。
