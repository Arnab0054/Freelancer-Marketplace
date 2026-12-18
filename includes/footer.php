</main>

<?php if (is_logged_in() && !is_admin()): ?>
  <a href="/freelancer-marketplace/user/post_job.php" class="fab-btn" title="Post a Job">➕</a>
<?php endif; ?>
<button id="scrollTopBtn" class="scrolltop-btn" title="Back to top">↑</button>

<footer class="site-footer">
  <div class="footer-brand">💼 Freelancer Marketplace</div>
  <div class="footer-tag">Connecting clients and talented freelancers, one project at a time.</div>
  <div class="footer-links">
    <a href="/freelancer-marketplace/index.php">Browse Jobs</a>
    <?php if (!is_logged_in()): ?>
      <a href="/freelancer-marketplace/auth/register.php">Join as Freelancer</a>
      <a href="/freelancer-marketplace/auth/login.php">Login</a>
    <?php endif; ?>
  </div>
  <p style="margin:0;opacity:.85;">&copy; <?= date('Y') ?> Freelancer Marketplace &mdash; WEB Lab Project</p>
</footer>

  </div><!-- /.main-col -->
</div><!-- /.app-shell -->

<script src="/freelancer-marketplace/assets/js/script.js"></script>
</body>
</html>
