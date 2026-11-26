        </div>
    </div>
    <!-- ================= FIN CUERPO ================= -->

    <!-- ================= PIE DE PÁGINA ================= -->
    <footer class="m-grid__item pc-footer">
        <div class="m-container m-container--responsive m-container--xxl m-page__container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <img src="<?= asset('img/logos/pc-tapachula.png') ?>" alt="Protección Civil Tapachula" class="pc-footer-logo">
                    <p class="pc-footer-texto mt-3">
                        <?= e(APP_TITULO) ?> (<?= e(APP_NAME) ?>).<br>
                        Salvaguardar la integridad física de los habitantes es tarea de todos.
                    </p>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5 class="pc-footer-titulo">Secciones</h5>
                    <ul class="pc-footer-links">
                        <?php foreach (portal('menu') as $op): if (empty($op['ruta'])) continue; ?>
                            <li><a href="<?= url($op['ruta']) ?>"><?= e($op['texto']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5 class="pc-footer-titulo">Contacto</h5>
                    <ul class="pc-footer-links pc-footer-contacto">
                        <li><i class="la la-phone"></i> Emergencias: <strong>911</strong></li>
                        <li><i class="la la-map-marker"></i> [Dirección de la Secretaría]</li>
                        <li><i class="la la-envelope"></i> [correo@tapachula.gob.mx]</li>
                    </ul>
                </div>
                <div class="col-lg-2 mb-4 text-lg-right">
                    <img src="<?= asset('img/logos/pc-estatal.png') ?>" alt="Sistema Estatal de Protección Civil Chiapas" class="pc-footer-estatal">
                </div>
            </div>
            <div class="pc-footer-copy">
                <span>&copy; <?= date('Y') ?> <?= e(DEPENDENCIA) ?> · H. Ayuntamiento de Tapachula 2024-2027</span>
                <a href="<?= url('datos-personales') ?>">Aviso de privacidad</a>
            </div>
        </div>
    </footer>
</div>

<!-- Botón "volver arriba" de Metronic -->
<div id="m_scroll_top" class="m-scroll-top"><i class="la la-arrow-up"></i></div>

<!-- Vendors base (orden importante: jQuery primero) -->
<script src="<?= asset('vendors/jquery/jquery.js') ?>"></script>
<script src="<?= asset('vendors/popper/popper.js') ?>"></script>
<script src="<?= asset('vendors/bootstrap/bootstrap.min.js') ?>"></script>
<script src="<?= asset('vendors/js-cookie/js.cookie.js') ?>"></script>
<script src="<?= asset('vendors/moment/moment.min.js') ?>"></script>
<script src="<?= asset('vendors/tooltip/tooltip.min.js') ?>"></script>
<script src="<?= asset('vendors/perfect-scrollbar/perfect-scrollbar.js') ?>"></script>
<script src="<?= asset('vendors/wnumb/wNumb.js') ?>"></script>
<script src="<?= asset('vendors/owl-carousel/owl.carousel.js') ?>"></script>

<!-- Metronic (menú, header fijo, etc.) + scripts del portal -->
<script src="<?= asset('metronic/scripts.bundle.js') ?>"></script>
<script src="<?= asset('js/portal.js') ?>"></script>
<?php foreach ($scripts ?? [] as $js): /* scripts propios de cada vista, p. ej. ['js/tramite.js'] */ ?>
<script src="<?= asset($js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
