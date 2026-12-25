<?php
$buttons = '<p class="buttongroup"><input type="submit" class="button button-primary" value="' . xg_html('SAVE') . '"> <button type="submit" class="button" name="network" value="Y">' . xg_html('USE_APPEARANCE_OF_NETWORK')
        . '</button> <a class="button" href="' . xnhtmlentities(XG_HttpHelper::profileUrl($this->_user->screenName)) . '">' . xg_html('CANCEL') . '</a></p>';
xg_header('profile', xg_text('MY_PAGE_APPEARANCE')); ?>
<div id="xg_body">
    <div class="xg_manage_main">
        <h1><?= xg_html('MY_PAGE_APPEARANCE') ?></h1>
        <?= XG_AppearanceTemplateHelper::form($this->user, $buttons, $this->_buildUrl('appearance', 'edit')) ?>
    </div>
</div>
<?php xg_footer() ?>
