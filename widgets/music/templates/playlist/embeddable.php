<?php
XG_EmbeddableHelper::startPage(xg_text('MUSIC_PLAYER'), $this->options);
echo XG_EmbeddableHelper::brand($this->options); ?>
<div class="xg_frame_body">
    <?php
    $player = XG_PlayerHelper::music($this->tracks, $this->playerOptions);
    echo $player ? $player : '<p class="xg_empty">' . xg_html('NO_TRACKS_TO_PLAY') . '</p>'; ?>
</div>
<?php XG_EmbeddableHelper::endPage(); ?>
