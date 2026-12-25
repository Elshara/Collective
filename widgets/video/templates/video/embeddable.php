<?php
XG_EmbeddableHelper::startPage($this->video ? $this->video->title : xg_text('VIDEOS'), $this->options);
echo XG_EmbeddableHelper::brand($this->options); ?>
<div class="xg_frame_body">
    <?php
    if ($this->video) { echo Video_VideoHelper::player($this->video, array('autoplay' => $this->options['autoplay'])); }
    else { ?><p class="xg_empty"><?= xg_html('NETWORK_DOES_NOT_HAVE_VIDEOS') ?></p><?php } ?>
</div>
<?php
if ($this->video) { ?>
    <p class="xg_frame_foot"><a href="<?= xnhtmlentities($this->_buildUrl('video', 'show', array('id' => $this->video->id))) ?>"><?= xnhtmlentities(mb_strlen((string) $this->video->title) ? $this->video->title : xg_text('VIEW_THIS_VIDEO')) ?></a></p>
<?php
}
XG_EmbeddableHelper::endPage(); ?>
