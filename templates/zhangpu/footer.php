<?php
/**
 * ZhangPu Theme - Footer
 */
?>
    </div><!-- /.zp-container.zp-main -->

    <footer id="zp-footer">
        <p>
            &copy; <?= date('Y') ?> <a href="/"><?= e(get_setting('site_name', 'Zhang Pu')) ?></a>.
            由 <a href="https://github.com/openclaw/tblog" target="_blank" rel="noopener">TBlog</a> 强力驱动.
        </p>
        <p class="zp-footer-meta">
            <a href="/feed/">RSS</a>
            <?php if (!empty($_SESSION['admin'])): ?>
                &middot; <a href="/admin/">管理后台</a>
            <?php endif; ?>
        </p>
    </footer>

</body>
</html>