<?php Profiles_SettingsHelper::start('profile', 'CHANGE_PAGE_ADDRESS'); ?>
<?= XG_FormHelper::errors($this->errors) ?>
<form method="post" action="<?= xnhtmlentities($this->_buildUrl('settings', 'updateProfileAddress')) ?>">
    <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
    <?= XG_FormHelper::field('profileAddress', xg_text('PAGE_ADDRESS'), '<span class="xg_prefix"><span>' . xnhtmlentities(xg_excerpt(xg_origin(), 40)) . '/profile/</span>'
            . $this->form->text('profileAddress', 'id="profileAddress" class="textfield" required autocapitalize="none" autocomplete="off" spellcheck="false" autofocus maxlength="' . User::MAX_PROFILE_ADDRESS_LENGTH . '"') . '</span>') ?>
    <?= Profiles_SettingsHelper::buttons($this->_buildUrl('settings', 'editProfileInfo')) ?>
</form>
<?php Profiles_SettingsHelper::end($this); ?>
