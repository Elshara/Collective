<div id="add-<?= $this->prefix ?>" class="add_section">
    <h3><?= xg_html('ADD_YOUR_FIRST_VIDEO') ?></h3>
    <fieldset class="nolegend">
        <p>
            <label for="<?= $this->prefix ?>_file"><?= xg_html('UPLOAD_A_VIDEO_FROM_YOUR_COMPUTER') ?></label><br />
            <input id="<?= $this->prefix ?>_file" name="<?= $this->prefix ?>_file" type="file" class="file" accept="<?= XG_MediaUploaderHelper::acceptedTypes('videos') ?>" data-video /><br />
            <small><?= xg_html('VIDEO_FORMATS_AND_SIZE', XG_MediaUploaderHelper::largestFileInMegabytes()) ?></small>
        </p>
        <p>
            <label for="<?= $this->prefix ?>_embed"><?= xg_html('PASTE_CODE_HERE') ?></label><br />
            <textarea id="<?= $this->prefix ?>_embed" name="<?= $this->prefix ?>[embedCode]" rows="2" cols="30" placeholder="https://www.youtube.com/watch?v=…"></textarea>
        </p>
        <p>
            <label for="<?= $this->prefix ?>_title"><?= xg_html('TITLE') ?></label><br />
            <input id="<?= $this->prefix ?>_title" name="<?= $this->prefix ?>[title]" type="text" class="textfield" maxlength="200" />
        </p>
        <p>
            <label for="<?= $this->prefix ?>_description"><?= xg_html('DESCRIPTION') ?></label><br />
            <textarea id="<?= $this->prefix ?>_description" name="<?= $this->prefix ?>[description]" rows="3" cols="30"></textarea>
        </p>
    </fieldset>
</div>
