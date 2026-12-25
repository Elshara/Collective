<?php xg_header(W_Cache::current('W_Widget')->dir, $title = $this->title); ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div class="xg_3col first-child">
            <?= xg_headline($title) ?>
            <div class="xg_module">
                <div class="xg_module_body nopad">
                    <?php
                    $player = XG_PlayerHelper::music($this->tracks, array('canRate' => $this->_user->isLoggedIn(), 'canAdd' => User::isMember($this->_user)));
                    echo $player ? $player : '<p class="pad">' . xg_html('NO_TRACKS_TO_PLAY') . '</p>'; ?>
                </div>
            </div>
        </div>
        <div class="xg_1col last-child">
            <?php xg_sidebar($this); ?>
        </div>
    </div>
</div>
<?php xg_footer(); ?>
