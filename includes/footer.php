    </main>

    <footer class="app-footer">
      <span>&copy; <?= date('Y') ?> <strong><?= e(APP_NAME) ?></strong> — <?= e(APP_FULL_NAME) ?></span>
      <span>Tema Kayu Cokelat &amp; Cream • Sistem Siap Cetak &amp; PDF</span>
    </footer>
  </div>
</div>

<script src="<?= e(app_url('assets/js/app.js')) ?>"></script>
<?php if (!empty($pageExtraScript)): ?>
  <?= $pageExtraScript ?>
<?php endif; ?>
</body>
</html>
