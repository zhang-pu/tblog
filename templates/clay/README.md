# Clay Theme for TBlog

Earth-tone 报刊风主题，灵感来自设计 token 面板的配色系统。

## 配色

| Token | HEX | 用途 |
|-------|-----|------|
| **clay** | `#D97757` | 橘陶 · Primary（主色 / 链接 / 按钮）|
| **olive** | `#788C5D` | 橄榄 · Secondary（次要强调）|
| **sky** | `#6A8CAF` | 雾蓝 · Accent（数据可视化等）|
| **oat** | `#E3DACC` | 燕麦 · 背景 |
| **slate** | `#141413` | 板岩 · 正文 |

## 字体

- **Display / 标题**：Fraunces（可变字体衬线），中文字符 fallback 到思源宋体 / Noto Serif
- **Body / 正文**：Inter，中文 fallback 到苹方 / 微软雅黑
- **Mono / 代码**：JetBrains Mono

## 文件结构

```
clay/
├── header.php       # 头部 + 导航
├── footer.php       # 底部
├── index.php        # 首页
├── post.php         # 文章详情
├── archive.php      # 归档
├── category.php     # 分类
└── static/css/style.css  # 全部样式（含 design token CSS variables）
```

## 安装

把 `clay/` 目录上传到 `templates/clay/`，然后在 `config.php` 设置：

```php
'template' => 'clay',
```

## 设计要点

- **earth-tone 三件套**：橘陶主色 + 燕麦背景 + 板岩文字，整体低饱和
- **报刊衬线大标题**：28-32px Fraunces，长文气质
- **hover 反馈克制**：边框色变化 + 1-2px 上浮，没有花哨阴影
- **3 态按钮**：primary（橘实心）/ secondary（白底黑边）/ ghost（透明）
- **mobile-first**：≤ 640px 自动收起导航为汉堡菜单
- **sticky sidebar**：分类和最新文章桌面端常驻
- **代码块**：板岩深底 + 燕麦前景，与 clay 引用块呼应

## 兼容

- TBlog v1.1.0+
- PHP 7.4+ / MySQL 5.7+
- 移动端 / 桌面端
- 浅色模式（未做暗色版，预留 CSS variables 切换空间）
