<?php
/**
 * Chirp Theme - Footer
 */
$site_name = get_setting('site_name', 'TBlog');
?>
            </div><!-- .main-timeline -->
        </main>

        <!-- 右侧栏已移除（用户要求） -->

        <!-- ===== 移动端底部导航 ===== -->
        <nav class="mobile-bottom-nav">
            <a href="<?php echo $base_url ?? ''; ?>" class="mobile-nav-item">
                <i class="fas fa-house"></i>
                <span>首页</span>
            </a>
            <a href="<?php echo ($base_url ?? '') . 'archive/'; ?>" class="mobile-nav-item">
                <i class="fas fa-calendar"></i>
                <span>归档</span>
            </a>
            <a href="<?php echo $base_url ?? ''; ?>" class="mobile-nav-item mobile-logo">
                <svg viewBox="0 0 24 24" width="26" height="26">
                    <path fill="currentColor" d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                </svg>
            </a>
            <a href="<?php echo ($base_url ?? '') . 'category/'; ?>" class="mobile-nav-item">
                <i class="fas fa-hashtag"></i>
                <span>分类</span>
            </a>
            <a href="<?php echo ($base_url ?? '') . 'admin/'; ?>" class="mobile-nav-item">
                <i class="fas fa-user"></i>
                <span>我的</span>
            </a>
        </nav>

    </div><!-- .app-wrapper -->

    <script>
        // 暗色模式切换
        (function() {
            const toggle = document.getElementById('themeToggle');
            if (!toggle) return;

            const isDark = localStorage.getItem('chirp-theme') === 'dark' ||
                (!localStorage.getItem('chirp-theme') && window.matchMedia('(prefers-color-scheme: dark)').matches);

            if (isDark) {
                document.body.classList.add('dark-mode');
                toggle.innerHTML = '<i class="fas fa-sun"></i>';
            }

            toggle.addEventListener('click', function() {
                document.body.classList.toggle('dark-mode');
                const isDarkNow = document.body.classList.contains('dark-mode');
                localStorage.setItem('chirp-theme', isDarkNow ? 'dark' : 'light');
                this.innerHTML = isDarkNow ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
            });
        })();
    </script>
</body>
</html>
