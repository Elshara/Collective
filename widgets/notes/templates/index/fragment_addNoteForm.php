<?php
/**
 *  A button that asks for the title of a new note.
 */
?>
<details class="xg_popup">
    <summary class="desc add"><?= xg_html('ADD_NOTE') ?></summary>
    <form method="get" action="<?= xnhtmlentities(Notes_UrlHelper::url('edit')) ?>">
        <input type="hidden" name="create" value="1">
        <p><label><?= xg_html('ENTER_NOTE_TITLE') ?><br><input type="text" class="textfield" name="noteKey" required maxlength="<?= Note::MAX_TITLE_LENGTH ?>"></label></p>
        <p class="buttongroup"><button type="submit" class="button button-primary"><?= xg_html('CONTINUE') ?></button></p>
    </form>
</details>
