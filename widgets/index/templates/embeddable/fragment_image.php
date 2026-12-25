<?php
/**
 * Field for choosing a picture.
 *
 * @param $name string  name of the form field
 * @param $label string  plain text
 * @param $url string  the present picture, or an empty string
 */ ?>
<div class="xg_image_field" data-image="<?= $name ?>">
    <label for="xg_<?= $name ?>"><?= xnhtmlentities($label) ?></label>
    <img src="<?= xnhtmlentities((string) $url) ?>" alt=""<?= $url ? '' : ' hidden' ?>>
    <input type="file" id="xg_<?= $name ?>" name="<?= $name ?>" accept="image/jpeg,image/png,image/gif,image/webp">
    <?php if ($url) { ?><label><input type="checkbox" class="checkbox" name="<?= $name ?>_remove" value="1"> <?= xg_html('REMOVE') ?></label><?php } ?>
</div>
