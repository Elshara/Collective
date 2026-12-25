<?php xg_header('manage', xg_text('ANALYTICS')); ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('tracking', xg_text('ANALYTICS'), xg_html('ANALYTICS_USE_THIS_BOX')) ?>
    <form class="xg_section" method="post" action="<?= xnhtmlentities($this->_buildUrl('admin', 'tracking')) ?>">
        <?= Index_ManageHelper::field('pageEnd', xg_text('HTML_CODE'), '<textarea id="pageEnd" name="pageEnd" rows="14" spellcheck="false" class="code">' . xnhtmlentities($this->pageEnd) . '</textarea>', xg_html('ANALYTICS_CODE_YOU_ENTER')) ?>
        <?= Index_SetupHelper::buttons() ?>
    </form>
    <?= Index_ManageHelper::end() ?>
</div>
<?php xg_footer(); ?>
