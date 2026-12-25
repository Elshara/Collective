<?php
/**
 * The body and footer of the music module. Its variables are set by Music_EmbedController::prepareBody().
 *
 * @param $columnCount integer  the number of columns that the module spans
 */
$addUrl = $this->_buildUrl('track', XG_MediaUploaderHelper::action(), array('playlistId' => $this->playlistId, 'isMainPlaylist' => $this->addToMainPlaylist));
if ($this->tracks) { ?>
    <div class="xg_module_body nopad">
        <?= XG_PlayerHelper::music($this->tracks, $this->playerOptions) ?>
    </div>
    <?php
    if ($this->userCanAddTracks || $this->userCanEditPlaylist) { ?>
        <div class="xg_module_foot">
            <ul>
                <?php
                if ($this->userCanAddTracks) { ?><li class="left"><a class="desc add" href="<?= xnhtmlentities($addUrl) ?>"><?= xg_html('ADD_MUSIC_TRACKS') ?></a></li><?php }
                if ($this->userCanEditPlaylist) { ?><li class="right"><a class="desc edit" href="<?= xnhtmlentities($this->_buildUrl('playlist', 'edit', array('id' => $this->playlistId))) ?>"><?= xg_html('EDIT_PLAYLIST') ?></a></li><?php } ?>
            </ul>
        </div>
    <?php
    }
} else { ?>
    <div class="xg_module_body">
        <?php
        if ($this->playlistSet == 'featured') { ?>
            <h3><?= xg_html('NO_FEATURED_TRACKS') ?></h3>
            <p><?= xg_html('START_FEATURING_X_CLICK_Y', 'href="' . xnhtmlentities(W_Cache::getWidget('main')->buildRelativeUrl('admin', 'featuring')) . '"') ?></p>
        <?php
        } elseif (! in_array($this->playlistSet, array('homeplaylist', 'userplaylist'))) { ?>
            <h3><?= xg_html('NO_TRACKS_TO_PLAY') ?></h3>
            <p><?= xg_html('BOX_WILL_NOT_SHOW_TRACKS') ?></p>
        <?php
        }
        if ($this->userCanAddTracks && $this->playlistSet != 'featured') { ?>
            <p><a class="desc add" href="<?= xnhtmlentities($addUrl) ?>"><?= xg_html('ADD_MUSIC_TRACKS') ?></a></p>
        <?php
        } ?>
    </div>
<?php
} ?>
