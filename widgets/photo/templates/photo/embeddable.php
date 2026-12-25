<?php
XG_EmbeddableHelper::startPage(xg_text('PHOTO_SLIDESHOW_PROPER'), $this->options);
echo XG_EmbeddableHelper::brand($this->options); ?>
<div class="xg_frame_body">
    <?php
    if ($this->photos) { echo XG_PlayerHelper::slideshow($this->photos, array('width' => 560, 'autoplay' => true, 'fullUrl' => $this->fullUrl)); }
    else { ?><p class="xg_empty"><?= xg_html('NETWORK_DOES_NOT_HAVE_PHOTOS') ?></p><?php } ?>
</div>
<?php XG_EmbeddableHelper::endPage(); ?>
