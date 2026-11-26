        </div>
    </div>

    <footer class="m-grid__item pc-panel-pie">
        <div class="m-container m-container--responsive m-container--xxl m-page__container">
            &copy; <?= date('Y') ?> <?= e(DEPENDENCIA) ?> · <?= e(APP_TITULO) ?>
        </div>
    </footer>
</div>

<div id="m_scroll_top" class="m-scroll-top"><i class="la la-arrow-up"></i></div>

<script src="<?= asset('vendors/jquery/jquery.js') ?>"></script>
<script src="<?= asset('vendors/popper/popper.js') ?>"></script>
<script src="<?= asset('vendors/bootstrap/bootstrap.min.js') ?>"></script>
<script src="<?= asset('vendors/js-cookie/js.cookie.js') ?>"></script>
<script src="<?= asset('vendors/moment/moment.min.js') ?>"></script>
<script src="<?= asset('vendors/tooltip/tooltip.min.js') ?>"></script>
<script src="<?= asset('vendors/perfect-scrollbar/perfect-scrollbar.js') ?>"></script>
<script src="<?= asset('vendors/wnumb/wNumb.js') ?>"></script>
<script src="<?= asset('metronic/scripts.bundle.js') ?>"></script>
<?php foreach ($scripts ?? [] as $js): ?>
<script src="<?= asset($js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
