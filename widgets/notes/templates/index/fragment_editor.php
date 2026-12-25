<?php
/**
 *  Renders the form for a note. See edit.php for the parameters.
 */
echo xg_headline($this->title);
if ($this->problem) { ?>
    <div class="xg_module"><div class="xg_module_body errordesc"><?= $this->problem ?></div></div>
<?php
} ?>
<div class="xg_module">
    <div class="xg_module_body">
        <form method="post" action="<?= xnhtmlentities(Notes_UrlHelper::url('save', array('noteKey' => Note::key($this->noteKey)))) ?>">
            <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
            <input type="hidden" name="version" value="<?= xnhtmlentities($this->noteVersion) ?>">
            <?php
            if ($this->isMain) { ?>
                <p><label for="noteTitle"><?= xg_html('TITLE') ?></label><br><input id="noteTitle" name="title" class="textfield wide" type="text" size="50" maxlength="<?= Note::MAX_TITLE_LENGTH ?>" value="<?= xnhtmlentities($this->title) ?>"></p>
            <?php
            } ?>
            <textarea name="content" rows="20" cols="80" aria-label="<?= xnhtmlentities($this->title) ?>"<?= XG_EditorHelper::attributes(array('isPage' => true, 'isHtml' => true, 'withFiles' => true, 'maxLength' => Note::MAX_LENGTH)) ?>><?= xnhtmlentities($this->noteContent) ?></textarea>
            <p class="small"><?= xg_html('NOTES_QUICK_HELP') ?></p>
            <p class="buttongroup last-child">
                <button type="submit" class="button button-primary"><?= xg_html('SAVE') ?></button>
                <a class="button" href="<?= xnhtmlentities(Notes_UrlHelper::noteUrl($this->noteKey)) ?>"><?= xg_html('CANCEL') ?></a>
            </p>
        </form>
    </div>
</div>
