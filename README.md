# TBlog v1.3.0

简洁优雅的 PHP 博客系统。基于 ThinkPHP 设计哲学，但保持单文件入口 + 无框架依赖。

集成 Web 安装向导（5 步）、在线升级、注册码机制。

## 特性

- 🎨 4 套主题：Flow（浅色瀑布流）/ Magine（深色报刊）/ Clay（橘陶报刊）/ Paper（横排信纸）
- 📝 文章 / 分类 / 标签 / 评论 / 模板完整 CRUD
- 🔍 SEO 友好：原生 URL 路由（?route=），sitemap.xml 支持
- 🛡️ 安全：CSRF / XSS / bcrypt / SQL 注入防护
- 📦 在线升级：自动检测 + 一键升级（需注册码）
- 💾 数据库：MySQL / MariaDB
- 🔧 PHP 7.4+ / 8.x 兼容

## 安装

### 方式一：Web 安装向导（🆕 推荐 v1.3.0+）

```bash
# 1. 上传 source.zip 到服务器 web 目录
unzip tblog-v1.3.0-source.zip -d /var/www/tblog

# 2. 浏览器访问 /install.php，按向导填数据库信息 + 管理员账号
#    5 步：环境检测 → 数据库 → 站点+管理员 → 完成 → 结束

# 3. 安装完成后删除 install.php（安全）
rm install.php
```

### 方式二：手动安装

```bash
# 1. 上传源码
unzip tblog-v1.3.0-source.zip -d /var/www/tblog
cd /var/www/tblog

# 2. 创建数据库 + 用户
mysql -u root -p -e "CREATE DATABASE tblog CHARACTER SET utf8mb4;"
mysql -u root -p -e "CREATE USER 'tblog'@'localhost' IDENTIFIED BY 'your_password';"
mysql -u root -p -e "GRANT ALL ON tblog.* TO 'tblog'@'localhost';"

# 3. 导入表结构
mysql -u root -p tblog < install.sql

# 4. 复制配置模板
cp config.php.template config.php
# 编辑 config.php 填入数据库密码

# 5. 初始化管理员
mysql -u root -p tblog -e "INSERT INTO settings (\`key\`, value) VALUES ('admin_hash', '\$(php -r \"echo password_hash('your_password', PASSWORD_DEFAULT);\")');"
```

## 目录结构

```
tblog/
├── admin/                # 后台
│   ├── assets/themes/    # 主题预览图
│   ├── index.php         # 概览
│   ├── post.php          # 文章管理
│   ├── category.php      # 分类管理
│   ├── comment.php       # 评论管理
│   ├── settings.php      # 设置
│   ├── themes.php        # 外观管理（新）
│   └── upgrade.php       # 在线升级
├── include/              # 公共函数
├── templates/            # 主题
│   ├── flow/
│   ├── magine/
│   ├── clay/
│   └── paper/
├── uploads/              # 用户上传
├── config.php.template   # 配置模板
├── install.sql           # 建表 SQL
├── install.php           # 🆕 Web 安装向导（v1.3.0）
└── index.php             # 前台入口
```

## 升级

### 从 v1.1.3 升级

```bash
# 保留 config.php 和 uploads/，其余覆盖
unzip -o tblog-v1.3.0-source.zip -d /var/www/tblog
rm install.php  # 如果不需要重新安装
```

### 在线升级（v1.1.3+）

1. 后台 → 外观（themes.php 上方）→ 检查更新
2. 需 TBLOG_LICENSE_KEY（联系 tushan@mtab.cc）

## 主题开发

新增主题：在 `templates/` 下创建目录，按约定提供文件：

```
templates/your-theme/
├── config.php     # 元数据
├── header.php     # 头部
├── footer.php     # 底部
├── index.php      # 首页
├── post.php       # 文章详情
├── category.php   # 分类页
├── archive.php    # 归档
├── tag.php        # 标签
└── static/css/style.css
```

## 许可

MIT License

## 链接

- 官网：https://tblog.cn
- GitHub：https://github.com/zhang-pu/tblog
- 作者：Zhang Pu
