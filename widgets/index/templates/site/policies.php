<?php xg_header('manage', xg_text('POLICIES')); ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('policies', xg_text('POLICIES'), xg_html('POLICIES_INTRO')) ?>
    <form id="xg_policies_form" method="post" action="<?= xnhtmlentities($this->_buildUrl('site', 'policies')) ?>">
        <?php foreach ($this->policies as $name => list($title, $path)) { ?>
            <section class="xg_section">
                <h2><label for="<?= $name ?>"><?= xnhtmlentities($title) ?></label></h2>
                <p><?= xg_html($this->isGeneral[$name] ? 'GENERAL_TEXT_IS_USED' : 'YOUR_OWN_TEXT_IS_USED') ?> <a href="<?= $path ?>"><?= xg_html('VIEW_PAGE') ?></a></p>
                <textarea id="<?= $name ?>" name="<?= $name ?>" rows="18" cols="80" class="wide"<?= XG_EditorHelper::attributes(array('isPage' => true, 'isHtml' => true)) ?>><?= xnhtmlentities($this->texts[$name]) ?></textarea>
                <?php if (! $this->isGeneral[$name]) { ?>
                    <p><label class="xg_check"><input type="checkbox" name="<?= $name ?>_general" value="1"> <span><?= xg_html('USE_GENERAL_TEXT_AGAIN') ?></span></label></p>
                <?php } ?>
            </section>
        <?php } ?>
        <?= Index_SetupHelper::buttons() ?>
    </form>
    <?= Index_ManageHelper::end() ?>
</div>
<?php xg_footer(); ?>
