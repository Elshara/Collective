<?php
Profiles_SettingsHelper::start('appearance');
$places = array('left' => xg_text('PLACE_LEFT'), 'center' => xg_text('PLACE_CENTER'));
$number = 0; ?>
<?= $this->isSaved ? Profiles_SettingsHelper::savedMessage() : '' ?>
<?= XG_FormHelper::errors($this->errors) ?>
<?php if (XG_App::membersCanCustomizeTheme()) { ?>
    <p><?= xg_html('TO_CHANGE_THE_THEME', 'href="' . xnhtmlentities(W_Cache::getWidget('profiles')->buildUrl('appearance', 'edit')) . '"') ?></p>
<?php } ?>
<?php if ($this->boxes) { ?>
    <form id="xg_arrange_form" method="post" action="<?= xnhtmlentities($this->_buildUrl('profile', 'edit')) ?>">
        <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
        <input type="hidden" name="iteration" value="<?= (int) $this->iteration ?>">
        <button type="submit" hidden></button>
        <h3 id="layout"><?= xg_html('ARRANGE_YOUR_PAGE') ?></h3>
        <p class="xg_intro"><?= xg_html('ARRANGE_YOUR_PAGE_ABOUT') ?></p>
        <div class="xg_arrange has-2"><?= XG_ArrangeHelper::place('left', $places, $this->boxes['left'], $number), XG_ArrangeHelper::place('center', $places, $this->boxes['center'], $number) ?></div>
        <?= Profiles_SettingsHelper::buttons() ?>
    </form>
<?php } ?>
<form method="post" action="<?= xnhtmlentities($this->_buildUrl('profile', 'resetProfilePage')) ?>" id="xg_return_to_default_form" class="xg_leave">
    <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
    <p><?= xg_html('TO_RETURN_TO_DEFAULT_CLICK') ?></p>
    <p><button type="submit" class="button" data-confirm="<?= xg_html('RETURN_TO_DEFAULT_WARNING') ?>"><?= xg_html('RETURN_MY_PAGE_TO_DEFAULT') ?></button></p>
</form>
<?php Profiles_SettingsHelper::end($this); ?>
