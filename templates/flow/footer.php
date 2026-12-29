<?php
/**
 * Flow Template - Footer
 */
$site_name = get_setting('site_name', 'TBlog');
$github_url = 'https://github.com/zhang-pu/tblog';
?>
            </div>
        </div>
    </main>
    <footer class="site-footer">
        <div class="container">
            <div class="footer-links">
                <a href="https://tblog.cn" target="_blank">TBlog</a>
                <span class="sep">·</span>
                <a href="<?php echo $github_url; ?>" target="_blank">开源</a>
                <span class="sep">·</span>
                <a href="https://github.com/zhang-pu/tblog/releases" target="_blank">更新日志</a></div>
            <p>© <?php echo date('Y'); ?> <?php echo e($site_name); ?></p>
        </div>
    </footer>
    <script>
        function toggleMobileMenu() {
            var nav = document.querySelector('.main-nav');
            nav.classList.toggle('show');
        }
    </script>
    <script>
      (function () {
        document.querySelectorAll(".post-content a, .comment-content a").forEach(function (a) {
          a.setAttribute("target", "_blank");
          a.setAttribute("rel", "noopener noreferrer");
        });
      })();
    </script>
</body>
</html>
