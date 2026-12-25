<?php xg_header(W_Cache::current('W_Widget')->dir, $title = xg_text('ADD_MUSIC_TRACKS')); ?>
    <div id="xg_body">
        <div class="xg_colgroup">
            <div class="xg_3col first-child">
                <div class="xg_colgroup">
                    <div class="xg_3col first-child">
						<?= xg_headline($title)?>
                        <div class="xg_colgroup" id="add_tracks_module">
                            <div class="xg_2col first-child">
                                <div class="xg_module">
                                    <div class="xg_module_body pad">
                                        <form id="add_tracks_form" action="<?= xnhtmlentities($this->_buildUrl('track', 'createMultiple',array('isMainPlaylist'=>$this->addToMainPlaylist, 'playlistId' => $this->playlistId))) ?>" method="post" enctype="multipart/form-data"<?= XG_MediaUploaderHelper::settings() ?>>
                                            <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
                                            <input type="hidden" name="uploadMarker" value="present"/>
                                            <h3><?= xg_html('UPLOAD_MUSIC_FROM_YOUR_COMPUTER') ?></h3>
                                            <?php
                                            $this->renderPartial('fragment_uploadErrors', 'track', array(
                                                    'id' => 'add_tracks_form_notify', 'sizeLimitError' => $this->sizeLimitError, 'failedFiles' => $this->failedFiles, 'allHadErrors' => true)); ?>
                                            <?php
                                            if (! $this->hideBulkUploaderReferences) { ?>
                                                <p><?= xg_html('HAVE_LOT_OF_MUSIC') ?> <a href="<?= xnhtmlentities($this->_buildUrl('track', 'newWithUploader', array('isMainPlaylist' => $this->addToMainPlaylist, 'playlistId' => $this->playlistId))) ?>"><strong><?= xg_html('TRY_BULK_MUSIC_UPLOADER') ?></strong></a></p>
                                            <?php
                                            } ?>
                                            <ol class="options">
                                                <?php
                                                for ($i = 1; $i <= $this->numTracks; $i++) { ?>
                                                    <li><input type="file" class="file" name="track_<?= sprintf('%02d', $i) ?>" accept="<?= XG_MediaUploaderHelper::acceptedTypes('music') ?>" aria-label="<?= xg_html('TRACK_TITLE') . ' ' . $i ?>"<?= $i == 1 ? ' required' : '' ?> /></li>
                                                <?php
                                                } ?>
                                            </ol>
                                            <p><small><?= xg_html('I_HAVE_RIGHT_TO_UPLOAD_SONGS', 'href="' . xnhtmlentities(W_Cache::getWidget('main')->buildUrl('authorization', 'termsOfService', array('previousUrl' => XG_HttpHelper::currentUrl()))) . '"') ?></small></p>
                                            <p class="buttongroup"><input type="submit" class="button button-primary" value="<?= xg_html('UPLOAD_TRACKS') ?>" /></p>
                                        </form>
                                    </div>
                                    <div class="xg_module_body pad">
                                        <h4><?= xg_html('HOW_IT_WORKS') ?></h4>
                                        <p><?= xg_html('SONG_FORMATS_AND_SIZE', $this->maxItems, XG_MediaUploaderHelper::largestFileInMegabytes()) ?></p>
                                        <h4><?= xg_html('BE_NICE') ?></h4>
                                        <p><?= xg_html('PLEASE_UPLOAD_ONLY_TRACKS') ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="xg_1col">
                                <div class="xg_module">
                                    <div class="xg_module_body">
                                        <h3><?= xg_html('MORE_WAY_TO_ADD_MUSIC') ?></h3>
                                        <h4><?= xg_html('ELLIP_FROM_ANOTHER_WEBSITE') ?></h4>
                                        <p><?= xg_html('ADD_MUSIC_FROM_ANY_WEBSITE') ?></p>
                                        <p class="right"><strong><a href="<?= xnhtmlentities($this->_buildUrl('track', 'newLink',array('isMainPlaylist'=>$this->addToMainPlaylist,'playlistId' => $this->playlistId ))) ?>"><?= xg_html('ADD_MUSIC_TRACKS') ?></a></strong></p>
                                    </div>
                                </div>
                            </div>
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