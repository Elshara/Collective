<?php xg_header('manage', xg_text('APPEARANCE')); ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('appearance', xg_text('APPEARANCE'), $this->isSetup ? xg_html('MAKE_NETWORK_STAND_OUT') : '') ?>
    <?= XG_AppearanceTemplateHelper::form(null, Index_SetupHelper::buttons(), $this->_buildUrl('appearance', 'edit')) ?>
    <?= Index_ManageHelper::end() ?>
</div>
<?php xg_footer(null, array('displayFooter' => ! $this->isSetup)) ?>
