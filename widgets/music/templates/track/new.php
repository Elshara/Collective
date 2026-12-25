<?php
/**
 * The form for uploading songs.
 *
 * @param $numTracks integer  number of fields
 * @param $maxItems integer  so many more songs fit into the playlist
 * @param $playlistId string  the playlist, or null for the main one of the member
 * @param $addToMainPlaylist string  "yes" for the playlist of the network
 * @param $sizeLimitError string  set if the last upload was too large
 * @param $failedFiles string  names of files that could not be used, separated by commas
 * @param $hideBulkUploaderReferences boolean
 */
$parameters = array('isMainPlaylist' => $this->addToMainPlaylist, 'playlistId' => $this->playlistId);
xg_header(W_Cache::current('W_Widget')->dir, xg_text('ADD_MUSIC_TRACKS')); ?>
<div id="xg_body">
    <div class="xg_column xg_span-16 first-child">
        <?= xg_headline(xg_text('ADD_MUSIC_TRACKS')) ?>
        <div class="xg_module">
            <div class="xg_module_body">
                <form id="add_tracks_form" action="<?= xnhtmlentities($this->_buildUrl('track', 'createMultiple', $parameters)) ?>" method="post" enctype="multipart/form-data"<?= XG_MediaUploaderHelper::settings() ?>>
                    <input type="hidden" name="uploadMarker" value="present">
                    <h3><?= xg_html('UPLOAD_MUSIC_FROM_YOUR_COMPUTER') ?></h3>
                    <?= XG_FormHelper::uploadErrors($this->sizeLimitError ? xg_html('TRACKS_EXCEEDED_LIMIT') : null, $this->failedFiles) ?>
                    <?php if (! $this->hideBulkUploaderReferences) { ?>
                        <p><?= xg_html('HAVE_LOT_OF_MUSIC') ?> <a href="<?= xnhtmlentities($this->_buildUrl('track', 'newWithUploader', $parameters)) ?>"><strong><?= xg_html('TRY_BULK_MUSIC_UPLOADER') ?></strong></a></p>
                    <?php } ?>
                    <ol class="options">
                        <?php for ($i = 1; $i <= $this->numTracks; $i++) { ?>
                            <li><input type="file" class="file" name="track_<?= sprintf('%02d', $i) ?>" accept="<?= XG_MediaUploaderHelper::acceptedTypes('music') ?>" aria-label="<?= xg_html('TRACK_TITLE') . ' ' . $i ?>"<?= $i == 1 ? ' required' : '' ?>></li>
                        <?php } ?>
                    </ol>
                    <p><small><?= xg_html('SONG_FORMATS_AND_SIZE', $this->maxItems, XG_MediaUploaderHelper::largestFileInMegabytes()) ?></small></p>
                    <p><small><?= xg_html('PLEASE_UPLOAD_ONLY_TRACKS') ?>
                        <?= xg_html('I_HAVE_RIGHT_TO_UPLOAD_SONGS', 'href="' . xnhtmlentities(W_Cache::getWidget('main')->buildUrl('authorization', 'termsOfService', array('previousUrl' => XG_HttpHelper::currentUrl()))) . '"') ?></small></p>
                    <p class="buttongroup"><button type="submit" class="button button-primary"><?= xg_html('UPLOAD_TRACKS') ?></button></p>
                </form>
            </div>
        </div>
        <p><?= xg_html('ADD_MUSIC_FROM_ANY_WEBSITE') ?> <a href="<?= xnhtmlentities($this->_buildUrl('track', 'newLink', $parameters)) ?>"><strong><?= xg_html('CHOOSE_MUSIC_TRACKS') ?></strong></a></p>
    </div>
    <div class="xg_column xg_span-4 last-child">
        <?php xg_sidebar($this) ?>
    </div>
</div>
<?php xg_footer() ?>
