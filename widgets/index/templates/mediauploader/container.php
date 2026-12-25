<?php
/** An uploader for many files at once. uploads.js brings it to life; without scripts there is a link to the simple form. */
?>
<noscript><p><?= xg_html('UPLOADER_REQUIRES_JAVASCRIPT', 'href="' . xnhtmlentities($this->simpleUrl) . '"') ?></p></noscript>
<xg-uploader hidden<?= XG_MediaUploaderHelper::settings() ?> data-type="<?= xnhtmlentities($this->type) ?>" data-url="<?= xnhtmlentities($this->uploadUrl) ?>"
        data-success-url="<?= xnhtmlentities($this->successUrl) ?>" data-max-items="<?= (int) $this->maxItems ?: '' ?>">
    <label class="xg_drop">
        <input type="file" multiple accept="<?= xnhtmlentities(XG_MediaUploaderHelper::acceptedTypes($this->type)) ?>" />
        <strong><?= $this->dropHtml ?></strong>
        <small><?= $this->formatsHtml ?></small>
    </label>
    <ol class="xg_uploads"></ol>
    <template>
        <li class="xg_upload">
            <span class="xg_upload_picture"><?= xg_icon($this->type == 'music' ? 'music' : 'image') ?></span>
            <span class="xg_upload_fields">
                <input type="text" class="textfield" name="title" maxlength="200" aria-label="<?= xg_html('TITLE') ?>" />
                <?php if ($this->type == 'music') { ?>
                    <input type="text" class="textfield" name="artist" maxlength="200" placeholder="<?= xg_html('TRACK_ARTIST') ?>" aria-label="<?= xg_html('TRACK_ARTIST') ?>" />
                    <input type="text" class="textfield" name="album" maxlength="200" placeholder="<?= xg_html('TRACK_ALBUM') ?>" aria-label="<?= xg_html('TRACK_ALBUM') ?>" />
                <?php } ?>
                <span class="xg_upload_note"></span>
            </span>
            <span class="xg_upload_status">
                <progress max="1" value="0" hidden></progress>
                <span class="xg_upload_state" role="status"></span>
                <button type="button" class="xg_upload_retry" hidden><?= xg_html('TRY_AGAIN') ?></button>
            </span>
            <button type="button" class="xg_upload_remove" aria-label="<?= xg_html('REMOVE') ?>"><?= xg_icon('close') ?></button>
        </li>
    </template>
    <div class="xg_uploads_shared">
        <?php if ($this->type == 'music') {
            if ($this->canOfferDownloads) { ?>
                <p><label><input type="checkbox" class="checkbox" name="enableDownloadLink" value="true" /> <?= xg_html('ENABLE_DOWNLOAD_LINK') ?></label></p>
            <?php } ?>
            <p><label><input type="checkbox" class="checkbox" name="enableProfileUsage" value="true" checked="checked" /> <?= xg_html('ALLOW_PEOPLE_TO_ADD_TRACK_TO_PROFILE') ?></label></p>
        <?php } else { ?>
            <fieldset class="nolegend">
                <legend><?= $this->visibilityHtml ?></legend>
                <?php foreach (array('all' => 'ANYONE', 'friends' => 'JUST_MY_FRIENDS', 'me' => 'JUST_ME') as $value => $key) { ?>
                    <label><input type="radio" class="radio" name="visibility" value="<?= $value ?>"<?= $value == ($this->visibility ?: 'all') ? ' checked="checked"' : '' ?> /> <?= xg_html($key) ?></label>
                <?php } ?>
            </fieldset>
            <p>
                <label for="xg_uploads_tags"><?= xg_html('TAGS') ?></label><br />
                <input type="text" class="textfield" id="xg_uploads_tags" name="tags" maxlength="2000" />
            </p>
        <?php } ?>
        <p class="xg_uploads_message" role="alert"></p>
        <p class="buttongroup"><button type="button" class="button button-primary xg_uploads_add" disabled="disabled"><?= xnhtmlentities($this->buttonText) ?></button></p>
    </div>
</xg-uploader>
<p class="xg_uploads_help"><small><?= $this->helpHtml ?></small></p>
