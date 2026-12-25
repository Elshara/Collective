<?php xg_header(W_Cache::current('W_Widget')->dir, $title = xg_text('EDIT_PLAYLIST'), null);?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div class="xg_3col first-child">
            <div class="xg_colgroup">
                <div class="xg_3col first-child">
					<?= xg_headline($title)?>
                    <div class="xg_colgroup">
                        <div class="xg_2col first-child">
                            <div class="xg_module">
                                <div class="xg_module_body"><?php
                                if ($this->uploaded) { ?>
                                    <div class="success" style="margin-bottom:1em">
                                        <p class="last-child"><?= xg_html('SONGS_SUCCESSFULLY_UPLOADED') ?></p>
                                    </div>
                                <?php
                                } elseif ($this->trackCountChange < 0) { ?>
                                    <div class="notification">
                                        <p>
                                            <?= xg_html('N_TRACKS_REMOVED_FROM_PLAYLIST', abs($this->trackCountChange)) ?>
                                        </p>
                                    </div><?php
                                } elseif ($this->trackCountChange > 0) { ?>
                                    <div class="success">
                                        <p>
                                            <?= xg_html('N_TRACKS_ADDED_TO_PLAYLIST', $this->trackCountChange) ?>
                                        </p>
                                    </div><?php
                                } elseif ($this->limitReached) { ?>
                                    <div class="errordesc">
                                        <p>
                                            <?= xg_html('SORRY_YOU_CAN_ONLY_HAVE_N_TRACKS', $this->playlistLimit) ?>
                                        </p>
                                    </div><?php
                                }
                                    if($this->canReorder) { ?>
                                    <p><?= xg_html('DRAG_TO_CHANGE_ORDER_PLAYLIST') ?></p><?php
                                    } ?>
                                    <form method="post" id="reorder-form" action="<?= xnhtmlentities($this->_buildUrl('playlist', 'reorder', array('id' => $this->playlist->id))) ?>">
                                        <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
                                        <input type="hidden" name="begin" value="<?= (int) $this->begin ?>" />
                                        <input type="hidden" name="end" value="<?= (int) $this->end ?>" />
                                        <ol class="playlist" id="playlist" <?= $this->canReorder ? 'data-sortable' : '' ?>><?php
                                        $count = $this->begin;
                                        foreach ($this->tracks as $track) {
                                            $myTrack = XG_SecurityHelper::passed(XG_SecurityHelper::checkCurrentUserContributed($this->_user, $track));
                                            $isManaged = $myTrack || XG_SecurityHelper::userIsAdmin(); ?>
                                            <li class="<?= ! $track->my->enableProfileUsage && ! $isManaged ? 'notshared' : '' ?>" value="<?= ++$count ?>">
                                                <input type="hidden" name="tracks[]" value="<?= $track->id ?>" />
                                                <?php
                                                if ($isManaged || $track->my->enableProfileUsage) { echo XG_PlayerHelper::playButton($track); } ?>
                                                <span class="song"><?= xnhtmlentities($track->my->artist) ?><?= ($track->my->artist && $track->my->trackTitle)?' &mdash;':'' ?>
                                                <?= xnhtmlentities($track->my->trackTitle) ?></span>
                                                <span class="time"><?= XG_PlayerHelper::duration($track) ?></span>
                                                <span class="xg_actions">
                                                    <?php
                                                    if ($this->canReorder) { ?>
                                                        <button type="submit" class="xg_action" name="move" value="<?= $track->id ?> -1" data-move="-1" aria-label="<?= xg_html('MOVE_UP') ?>" title="<?= xg_html('MOVE_UP') ?>">&#8593;</button>
                                                        <button type="submit" class="xg_action" name="move" value="<?= $track->id ?> 1" data-move="1" aria-label="<?= xg_html('MOVE_DOWN') ?>" title="<?= xg_html('MOVE_DOWN') ?>">&#8595;</button>
                                                    <?php
                                                    }
                                                    if ($myTrack) { ?>
                                                        <a href="<?= xnhtmlentities($this->_buildUrl('track', 'edit',  array('id' => $track->id, 'playlistId'=>$this->playlist->id))) ?>" class="desc edit"><?= mb_strtolower(xg_html('EDIT')) ?></a>
                                                    <?php
                                                    }
                                                    if ($isManaged) {
                                                        echo XG_ActionHelper::button($this->_buildUrl('track', 'delete', array('id' => $track->id, 'playlistId' => $this->playlist->id)), mb_strtolower(xg_html('DELETE')),
                                                                array('class' => 'desc delete', 'title' => xg_text('DELETE_THIS_TRACK_Q'), 'confirm' => xg_text('ARE_YOU_SURE_DELETE_THIS_TRACK', XG_FullNameHelper::fullName($this->_user->screenName))));
                                                    } else {
                                                        echo XG_ActionHelper::button($this->_buildUrl('playlist', 'removeTrack', array('id' => $this->playlist->id, 'trackId' => $track->id)), mb_strtolower(xg_html('REMOVE')), array('class' => 'desc delete', 'back' => true));
                                                    } ?>
                                                </span>
                                            </li><?php
                                        } ?>
                                        </ol>
                                        <?php
                                        if ($this->canReorder) { ?>
                                            <p class="buttongroup"><input type="submit" class="button" value="<?= xg_html('DONE') ?>" /></p>
                                        <?php
                                        } ?>
                                    </form>
                                </div>
                            </div>
                        </div><?php
                        if($this->canAddTracks) { ?>
                        <div class="xg_1col">
                            <div class="xg_module">
                                <div class="xg_module_body">
                                    <h3><?= xg_html('ADD_MUSIC_ELLIPSIS') ?></h3>
                                    <h4><?= xg_html('ELLIPSIS_FROM_YOUR_COMPUTER') ?></h4>
                                    <p><?= xg_html('UPLOAD_MP3_FROM_YOUR_COMPUTER') ?></p>
                                    <p class="right"><strong><a href="<?= xnhtmlentities($this->_buildUrl('track', XG_MediaUploaderHelper::action(), array('playlistId'=>$this->playlist->id))) ?>" class="desc add"><?= xg_html('ADD_MUSIC_TRACKS') ?></a></strong></p>
                                </div>
                                <div class="xg_module_body">
                                    <h4><?= xg_html('ELLIP_FROM_ANOTHER_WEBSITE') ?></h4>
                                    <p><?= xg_html('ADD_MUSIC_FROM_ANY_WEBSITE') ?></p>
                                    <p class="right"><strong><a href="<?= xnhtmlentities($this->_buildUrl('track', 'newLink', array('playlistId'=>$this->playlist->id))) ?>" class="desc add"><?= xg_html('ADD_MUSIC_TRACKS') ?></a></strong></p>
                                </div>
                            </div>
                        </div><?php
                        } ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="xg_1col">
            <div class="xg_1col first-child">
                <?php xg_sidebar($this); ?>
            </div>
        </div>
    </div>
</div>
<?php xg_footer(); ?>