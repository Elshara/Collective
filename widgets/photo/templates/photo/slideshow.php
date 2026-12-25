<?php xg_header(W_Cache::current('W_Widget')->dir, $title = $this->pageTitle, null, array('hidden' => true)); ?>
<div id="xg_body">
    <?= xg_headline($title, array('byline1Html' => '<a href="' . xnhtmlentities($this->parentPage) . '">' . xg_html('RETURN_TO_X', xnhtmlentities($title)) . '</a>')) ?>
    <?php
    if ($this->photos) { echo XG_PlayerHelper::slideshow($this->photos, array('width' => 1100, 'autoplay' => true, 'start' => $this->start, 'query' => $this->isAlbum ? array('context' => 'album', 'albumId' => $this->isAlbum) : array())); }
    else { ?><p><?= xg_html('NETWORK_DOES_NOT_HAVE_PHOTOS') ?></p><?php } ?>
</div>
<?php xg_footer(); ?>
