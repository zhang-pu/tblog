<?php
/**
 * Clay Template - Footer
 */
$site_name = get_setting('site_name', 'TBlog');
$site_description = get_setting('site_description', '');
?>
        </div>
    </main>
    <footer class="site-footer">
        <div class="container">
            <div class="footer-inner">
                <div class="footer-brand">
                    <span class="logo-mark">●</span>
                    <span class="footer-name"><?php echo e($site_name); ?></span>
                </div>
                <?php if ($site_description): ?>
                <p class="footer-desc"><?php echo e($site_description); ?></p>
                <?php endif; ?>
                <div class="footer-links">
                    <a href="https://tblog.cn" target="_blank">官网</a>
                    <span class="sep">·</span>
                    <a href="https://github.com/zhang-pu/tblog" target="_blank">GitHub</a>
                    <span class="sep">·</span>
                    <a href="https://github.com/zhang-pu/tblog/releases" target="_blank">更新日志</a>
                </div>
                <p class="footer-copy">© <?php echo date('Y'); ?> <?php echo e($site_name); ?> · MIT License · 主题 clay</p>
            </div>
        </div>
    </footer>
    <script>
        function toggleMobileMenu() {
            var nav = document.querySelector('.main-nav');
            nav.classList.toggle('open');
        }
    </script>
</body>
</html>
