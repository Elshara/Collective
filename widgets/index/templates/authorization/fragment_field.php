<?php
/**
 * A field of an account form with its label.
 *
 * @param $id string  ID of the control
 * @param $label string  HTML
 * @param $control string  HTML
 * @param $hasError boolean  whether the value is not acceptable
 * @param $help string  (optional) HTML to show below the control
 */ ?>
<div class="field<?= $hasError ? ' error' : '' ?>">
    <label for="<?= $id ?>"><?= $label ?></label>
    <?= $control ?>
    <?= $help ? '<small class="xg_lightfont">' . $help . '</small>' : '' ?>
</div>
