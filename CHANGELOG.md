# TBlog v1.3.7 (2026-08-19)

---

## [v1.3.8] - 2026-12-29

### ✨ 升级系统完善

- ✅ **版本号单一事实来源**：统一以 `include/version.php` 为准（带 defined 守卫）
  - `install.php` / `config.php.template` 不再把写死的版本常量写进 config.php（此前向导硬编码 1.3.5，新装的站永远显示假升级提示）
  - 升级器升级后自动清除 config.php 里的遗留版本常量
  - `function.common.php` 每次请求统一加载 version.php
- ✅ **备份回滚**：新增 `upgrade.php?action=list`（列出 backups/）与 `action=rollback`（从指定备份恢复；回滚前自动先备一份现状 `backup_prerollback_*.zip`）
- ✅ **升级后校验**：确认新版本号真的写进了 version.php，未写入则在响应里警告
- ✅ **CSRF**：`action=do/rollback` 带 token 即校验（宽容模式，兼容旧页面缓存）；后台横幅改发 `X-CSRF-Token` 头
- ✅ **子目录安装支持**：横幅 JS 从硬编码 `/admin/upgrade.php` 改为相对路径
- 🐛 修 `config.php.template` 里的坏语法行（`define('free', // ...');`）

---

## [v1.3.7] - 2026-08-19

---

## [未发布] - 2026-12-29

### 🐛 Bug 修复

- ✅ 修复后台登录报 `CSRF token mismatch`
  - 原因：`session_start()` 只在 upload/logout/upgrade 三处调用，登录页与后台页面未启动 session，CSRF token 无法跨请求保持
  - 修法：`include/function.common.php` 顶部统一 `session_start()`（幂等，带 headers_sent 守卫）
  - 影响范围：v1.2.1 ~ v1.3.7 全部版本；rengji.com 部署时踩到

---

## 🔄 改进
- **访问不存在的文章/分类/标签/路径时自动跳转首页**：之前会显示"文章不存在 / 分类不存在 / 标签不存在 / 页面不存在"的白屏文案，现在统一 302 跳转到首页（`redirect_home()`），用户体验更好，也避免搜索引擎抓取到一堆 404 空白页。
- 覆盖范围：6 个主题（flow / paper / clay / magine / chirp / zhangpu）的 post/category/tag 模板，以及路由器的兜底 404。
- 后台 404 不变（仍提示"管理员页面不存在"），避免误跳转影响后台使用。
- 新增全局函数 `redirect_home()`，在 headers 已发送时有 meta refresh + JS 兜底。

# TBlog v1.3.6 (2026-08-19)

## 🐛 Bug 修复
- **修复后台删除文章提示 "CSRF token mismatch"**：`csrf_verify('BOTH')` 现在会认可查询参数里的 `csrf_token`（GET 链接删除场景）。同时给分类删除按钮补上了 CSRF token（之前分类删除是裸 GET，有安全风险）。
- **修复 URL 别名带空格/特殊字符时文章/分类/标签 404 的问题**：
  - 后台保存文章/分类时，别名会经过 `sanitize_slug()` 清理：空白、`%20`、`+`、连续特殊字符统一替换成单个 `-`，首尾 `-` 去掉，ASCII 自动小写。
  - 路由器收到请求后对路径段做 `rawurldecode()`，老数据库里已经存了带空格别名的文章，访问 `/post/hello%20world` 也能正确匹配。
  - 所有主题（flow / paper / clay / magine / chirp / zhangpu）输出链接时用 `slug_url()` 做 URL 编码，中文别名 / 带空格别名的链接都不再损坏。
- 分类别名也走同一套清理逻辑（之前分类同样有这个问题）。

## 🔧 开发者
- 新增全局函数 `sanitize_slug($slug)` 和 `slug_url($slug)`（`include/function.common.php`）。
- `generate_slug()` 重构为基于 `sanitize_slug()`。

## ⚠️ 升级说明
- 升级后不会自动重写数据库里已有的旧别名（比如 `hello world` 这种），但因为路由端加了 `rawurldecode()`，它们现在已经能正常访问。
- 如果想彻底清理旧别名，可以编辑文章/分类再保存一次，会自动走新的清理逻辑。

# TBlog v1.3.5 (2026-08-16)

## 🐛 Bug 修复
- **文章支持 iframe 嵌入**：`include/HTMLPurifier.simple.php` 移除对 iframe 的拦截，加入标签和属性白名单（frameborder / allow / allowfullscreen / loading / referrerpolicy），放行协议相对 URL（`//music.163.com/...`）。网易云/B站/YouTube 等外链播放器可直接粘贴。
- **在线升级后版本号同步**：升级时除了 `config.php` 也更新 `include/version.php`（v1.3.3+ 版本号存这里）。

## ✨ 改进
- **全站后台网站名称动态化**：登录页、首页、文章/分类/评论/设置/主题页的浏览器标题和侧边栏 logo 都读 `get_setting("site_name")`，改"网站设置"即时生效。
- **移除授权系统**：彻底删除 `admin/license.php`、授权相关函数（151 行死代码）、侧边栏入口。TBlog 完全免费。

## ⚠️ 升级提示
- v1.3.5 之前保存的文章中，iframe 已被转义成 `&lt;iframe&gt;`，升级后需重新编辑保存才会生效。
