<?php Profiles_SettingsHelper::start('profile', 'EDIT_EMAIL_ADDRESS'); ?>
<?= XG_FormHelper::errors($this->errors) ?>
<form method="post" action="<?= xnhtmlentities($this->_buildUrl('settings', 'updateEmailAddress')) ?>">
    <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
    <?= XG_FormHelper::field('emailAddress', xg_text('EMAIL_ADDRESS'), $this->form->text('emailAddress', 'type="email" id="emailAddress" class="textfield" required autocomplete="email" autofocus')) ?>
    <?= XG_FormHelper::field('password', xg_text('CONFIRM_PASSWORD'), $this->form->password('password', 'id="password" class="textfield" required autocomplete="current-password"')) ?>
    <?= Profiles_SettingsHelper::buttons($this->_buildUrl('settings', 'editProfileInfo')) ?>
</form>
<?php Profiles_SettingsHelper::end($this); ?>
