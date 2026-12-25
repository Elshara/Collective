<?php xg_header('manage', xg_text('UPLOAD_TEXTS')); ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('language', xg_text('UPLOAD_TEXTS')) ?>
    <?php if ($this->error) { ?>
        <?= Index_ManageHelper::error($this->error) ?>
    <?php } else { ?>
        <p class="errordesc" role="alert"><?= xg_html('SOME_TEXTS_NOT_SAVED') ?></p>
        <dl class="xg_section">
            <?php foreach (array_slice($this->errors, 0, 200, true) as $key => $error) { ?>
                <dt><a href="<?= xnhtmlentities($this->_buildUrl('language', 'edit', array('locale' => $this->locale, 'q' => $key))) ?>"><?= xnhtmlentities($key) ?></a></dt>
                <dd><?= xnhtmlentities($error) ?></dd>
            <?php } ?>
        </dl>
    <?php } ?>
    <p><a class="button" href="<?= xnhtmlentities($this->_buildUrl('language', 'edit', array('locale' => $this->locale))) ?>"><?= xg_html('BACK') ?></a></p>
    <?= Index_ManageHelper::end() ?>
</div>
<?php xg_footer(); ?>
