<?php
/**
 * Selector de coordenadas del sitio (igual que en Eventos): clic en el mapa o arrastrar el punto,
 * "Usar mi ubicación actual" (GPS del dispositivo) y "Quitar punto". Variables: $pk = ['lat', 'lng', 'alt'] ya escapados
 */
?>
<div class="pc-dat-picker mb-3">
    <label>Coordenadas <small class="text-muted">(da clic en el mapa, arrastra el punto o usa tu ubicación)</small></label>
    <div class="pc-dat-mapa" data-editable="1"></div>
    <div class="row mt-2">
        <div class="col-md-4 form-group mb-2"><input name="latitud" value="<?= $pk['lat'] ?>" class="form-control m-input pc-dat-lat" placeholder="Latitud" inputmode="decimal"></div>
        <div class="col-md-4 form-group mb-2"><input name="longitud" value="<?= $pk['lng'] ?>" class="form-control m-input pc-dat-lng" placeholder="Longitud" inputmode="decimal"></div>
        <div class="col-md-4 form-group mb-2"><input name="altitud" value="<?= $pk['alt'] ?>" class="form-control m-input" placeholder="Altitud (msnm)" inputmode="decimal"></div>
    </div>
    <div class="d-flex justify-content-between">
        <button type="button" class="btn btn-link pc-color px-0 pc-dat-gps"><i class="la la-crosshairs"></i> Usar mi ubicación actual</button>
        <button type="button" class="btn btn-link text-muted px-0 pc-dat-quitar">Quitar punto</button>
    </div>
    <small class="d-block text-muted pc-dat-gps-msg"></small>
</div>
