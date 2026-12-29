# ZhangPu Theme

仿 [zhangpu.cc](https://zhangpu.cc/) Typecho 主题 566 的 TBlog 主题。

## 风格特征

- **蓝色 header**：仿 zhangpu.cc 的 `#5D96C7` 蓝色顶栏，白色微软雅黑 logo
- **衬线正文**：Droid Serif / Georgia / Songti SC
- **aliceblue 卡片**：浅粉边框 `#F1E5E5` + 左侧 3px 蓝色装饰条 + aliceblue 18% 透明背景
- **2/3 + 1/3 布局**：12 栅格，主区 8 列 + 侧栏 4 列
- **极简排版**：淡灰色 meta、灰色 #999 文字、虚线分割
- **衬线 logo / 无衬线标题** —— 中西文混搭的舒适感

## 文件结构

```
zhangpu/
├── header.php       # 蓝色 header + nav + 搜索
├── footer.php       # aliceblue 浅蓝底 footer
├── index.php        # 首页（2/3 文章 + 1/3 侧栏）
├── post.php         # 文章详情（含评论）
├── category.php     # 分类列表
├── tag.php          # 标签列表
├── archive.php      # 归档
└── static/
    └── css/
        └── style.css # 完整样式（14KB）
```

## 启用方法

后台 → 外观 → 选 **ZhangPu** → 启用