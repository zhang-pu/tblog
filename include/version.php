<?php
/**
 * TBlog 版本号 —— 单一事实来源 (v1.3.8 起)
 *
 * - 后台在线升级器（admin/upgrade.php）升级后自动重写本文件
 * - config.php 不再定义版本常量（旧站升级时由升级器自动清除）
 * - 守卫式 define：与旧 config.php 共存时不报警告
 */
if (!defined('TBLOG_VERSION'))       define('TBLOG_VERSION', '1.3.8');
if (!defined('TBLOG_RELEASE_DATE'))  define('TBLOG_RELEASE_DATE', '2026-12-29');
if (!defined('TBLOG_RELEASE_NOTES')) define('TBLOG_RELEASE_NOTES', '升级系统完善：版本号单一来源、备份回滚、升级后校验、CSRF');