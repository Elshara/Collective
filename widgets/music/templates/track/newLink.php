<?php
/**
 * The form for adding songs that are on other websites.
 *
 * @param $numTracks integer  number of fields
 * @param $playlistId string  the playlist, or null for the main one of the member
 * @param $addToMainPlaylist string  "yes" for the playlist of the network
 * @param $failedFiles string  addresses that could not be used, separated by commas
 */
$parameters = array('isMainPlaylist' => $this->addToMainPlaylist, 'playlistId' => $this->playlistId);
xg_header(W_Cache::current('W_Widget')->dir, xg_text('ADD_MUSIC_TRACKS')); ?>
<div id="xg_body">
    <div class="xg_column xg_span-16 first-child">
        <?= xg_headline(xg_text('ADD_MUSIC_TRACKS')) ?>
        <div class="xg_module">
            <div class="xg_module_body">
                <form id="add_tracks_form" action="<?= xnhtmlentities($this->_buildUrl('track', 'createMultiple', $parameters)) ?>" method="post">
                    <input type="hidden" name="linkMode" value="1">
                    <h3><?= xg_html('CHOOSE_MUSIC_TRACKS') ?></h3>
                    <?= XG_FormHelper::uploadErrors(null, $this->failedFiles) ?>
                    <p><?= xg_html('ENTER_THE_URL_MP3_TO_ADD') ?></p>
                    <ol class="options">
                        <?php for ($i = 1; $i <= $this->numTracks; $i++) { ?>
                            <li><input type="url" class="textfield" name="track_<?= sprintf('%02d', $i) ?>" maxlength="1000" placeholder="https://example.com/song.mp3" aria-label="<?= xg_html('TRACK_TITLE') . ' ' . $i ?>"<?= $i == 1 ? ' required' : '' ?>></li>
                        <?php } ?>
                    </ol>
                    <p><small><?= xg_html('MUSIC_PLAYER_WILL_LINK') ?> <?= xg_html('PLEASE_LINK_ONLY_TRACKS') ?></small></p>
                    <p class="buttongroup"><button type="submit" class="button button-primary"><?= xg_html('ADD_TRACKS') ?></button></p>
                </form>
            </div>
        </div>
        <p><?= xg_html('UPLOAD_MP3_FROM_YOUR_COMPUTER') ?> <a href="<?= xnhtmlentities($this->_buildUrl('track', XG_MediaUploaderHelper::action(), $parameters)) ?>"><strong><?= xg_html('UPLOAD_TRACKS') ?></strong></a></p>
    </div>
    <div class="xg_column xg_span-4 last-child">
        <?php xg_sidebar($this) ?>
    </div>
</div>
<?php xg_footer() ?>
