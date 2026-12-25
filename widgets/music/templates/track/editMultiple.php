<?php
/**
 * The form for the details of songs.
 *
 * @param $tracks array  Track objects
 * @param $playlistId string  the playlist to return to
 * @param $trackCountChange integer  number of songs that have just been added
 * @param $failedFiles string  names of files that could not be used, separated by commas
 * @param $availableLicenses array  address => name
 */
$parameters = array('id' => $this->playlistId, 'trackCountChange' => $this->trackCountChange);
$playlistUrl = $this->_buildUrl('playlist', 'edit', $parameters);
$isNew = isset($_GET['ids']);
$field = static function ($track, $index, $name, $textKey, $value, $attributes = '') {
    echo '<p><label for="track' . $index . '-' . $name . '">' . xg_html($textKey) . '</label> <input class="textfield" id="track' . $index . '-' . $name . '" name="track' . $index . '-' . $name . '" value="' . xnhtmlentities((string) $value) . '" '
            . ($attributes ?: 'type="text" maxlength="200"') . '></p>';
};
xg_header(W_Cache::current('W_Widget')->dir, xg_text('EDIT_TRACK')); ?>
<div id="xg_body">
    <div class="xg_column xg_span-16 first-child">
        <?= xg_headline(xg_text('EDIT_TRACK')) ?>
        <form id="editMultipleTracksForm" action="<?= xnhtmlentities($this->_buildUrl('track', 'updateMultiple', array('playlistId' => $this->playlistId, 'trackCountChange' => $this->trackCountChange))) ?>" method="post" enctype="multipart/form-data">
            <?= XG_FormHelper::uploadErrors(null, $this->failedFiles) ?>
            <p><?= xg_html($isNew ? 'ADD_TITLE_DESCRIPTION_AND_OTHER_TO_TRACK_1' : 'ADD_TITLE_DESCRIPTION_AND_OTHER_TO_TRACK_2') ?>
                <?php if ($isNew) { ?><?= xg_html('EVERYTHING_IS_OPTIONAL') ?> <a href="<?= xnhtmlentities($playlistUrl) ?>"><?= xg_html('SKIP_THIS_STEP') ?></a><?php } ?></p>
            <?php foreach (array_values($this->tracks) as $i => $track) {
                $index = sprintf('%02d', $i);
                $license = (string) $track->my->licenseUrl;
                $hasOtherLicense = ($license !== '' || (string) $track->my->licenseName !== '') && ! isset($this->availableLicenses[$license]); ?>
                <fieldset class="xg_item">
                    <input name="track<?= $index ?>-id" type="hidden" value="<?= xnhtmlentities($track->id) ?>">
                    <div class="xg_item_picture">
                        <?= XG_FileHelper::pictureField("track$index-artwork", $track->my->artworkUrl, (bool) $track->my->artworkUrl) ?>
                        <p><?= XG_PlayerHelper::playButton($track) ?> <small><?= xnhtmlentities((string) $track->my->filename) ?></small></p>
                    </div>
                    <div class="xg_item_fields">
                        <?php
                        $field($track, $index, 'title', 'TRACK_TITLE', $track->my->trackTitle);
                        $field($track, $index, 'artist', 'TRACK_ARTIST', $track->my->artist);
                        $field($track, $index, 'album', 'TRACK_ALBUM', $track->my->album);
                        if (! XG_App::musicDownloadIsDisabled()) { ?>
                            <p><label class="xg_check"><input type="checkbox" name="track<?= $index ?>-enableDownloadLink"<?= $track->my->enableDownloadLink == 'on' ? ' checked' : '' ?>> <?= xg_html('ENABLE_DOWNLOAD_LINK') ?></label></p>
                        <?php } ?>
                        <p><label class="xg_check"><input type="checkbox" name="track<?= $index ?>-enableProfileUsage"<?= $track->my->enableProfileUsage == 'on' ? ' checked' : '' ?>> <?= xg_html('ALLOW_PEOPLE_TO_ADD_TRACK_TO_PROFILE') ?></label></p>
                        <details class="xg_fold">
                            <summary><?= xg_html('MORE_ELLIPSIS') ?></summary>
                            <?php
                            $field($track, $index, 'genre', 'GENRE', $track->my->genre);
                            $field($track, $index, 'year', 'YEAR', $track->my->year, 'type="text" inputmode="numeric" maxlength="20"');
                            $field($track, $index, 'label', 'LABEL', $track->my->label); ?>
                            <p><label class="xg_check"><input type="checkbox" name="track<?= $index ?>-explicit"<?= $track->my->explicit == 'yes' ? ' checked' : '' ?>> <?= xg_html('EXPLICIT_LYRICS') ?></label></p>
                            <?php
                            $isUrl = 'type="url" maxlength="500" placeholder="https://"';
                            $field($track, $index, 'artistUrl', 'ARTIST_SITE', $track->my->artistUrl, $isUrl);
                            $field($track, $index, 'trackHostUrl', 'HOSTING_SITE', $track->my->trackHostUrl, $isUrl);
                            $field($track, $index, 'labelUrl', 'LABEL_SITE', $track->my->labelUrl, $isUrl); ?>
                            <p><label for="track<?= $index ?>-licenseUrl"><?= xg_html('LICENSE') ?></label>
                                <select id="track<?= $index ?>-licenseUrl" name="track<?= $index ?>-licenseUrl" data-shows="track<?= $index ?>-license" data-shows-for="other">
                                    <option value=""><?= xg_html('SELECT_LICENSE') ?></option>
                                    <?php foreach ($this->availableLicenses as $url => $name) { ?>
                                        <option value="<?= xnhtmlentities($url) ?>"<?= $license === $url ? ' selected' : '' ?>><?= xnhtmlentities($name) ?></option>
                                    <?php } ?>
                                    <option value="other"<?= $hasOtherLicense ? ' selected' : '' ?>><?= xg_html('OTHER') ?></option>
                                </select></p>
                            <div id="track<?= $index ?>-license">
                                <?php
                                $field($track, $index, 'otherlicenseName', 'LICENSE_NAME', $hasOtherLicense ? $track->my->licenseName : '');
                                $field($track, $index, 'otherlicenseUrl', 'LICENSE_URL', $hasOtherLicense ? $license : '', $isUrl); ?>
                            </div>
                        </details>
                    </div>
                </fieldset>
            <?php } ?>
            <p class="buttongroup">
                <button type="submit" class="button button-primary"><?= xg_html('SAVE') ?></button>
                <a href="<?= xnhtmlentities($playlistUrl) ?>" class="button"><?= xg_html('CANCEL') ?></a>
            </p>
        </form>
    </div>
    <div class="xg_column xg_span-4 last-child">
        <?php xg_sidebar($this) ?>
    </div>
</div>
<?php xg_footer() ?>
