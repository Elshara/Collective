<?php Profiles_SettingsHelper::start('profile', 'CHANGE_PASSWORD'); ?>
<?= XG_FormHelper::errors($this->errors) ?>
<form method="post" action="<?= xnhtmlentities($this->_buildUrl('settings', 'updatePassword')) ?>">
    <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
    <?php // Password managers need to know whose password this is ?>
    <input type="text" name="username" value="<?= xnhtmlentities($this->_user->email) ?>" autocomplete="username" hidden>
    <?= XG_FormHelper::field('currentPassword', xg_text('CURRENT_PASSWORD'), $this->form->password('currentPassword', 'id="currentPassword" class="textfield" required autocomplete="current-password" autofocus')) ?>
    <?= XG_FormHelper::field('newPassword', xg_text('NEW_PASSWORD'), $this->form->password('newPassword', 'id="newPassword" class="textfield" required autocomplete="new-password" minlength="' . XN_Profile::SHORTEST_PASSWORD . '" maxlength="' . XN_Profile::LONGEST_PASSWORD . '"')) ?>
    <?= XG_FormHelper::field('confirmPassword', xg_text('CONFIRM_PASSWORD'), $this->form->password('confirmPassword', 'id="confirmPassword" class="textfield" required autocomplete="new-password"')) ?>
    <?= Profiles_SettingsHelper::buttons($this->_buildUrl('settings', 'editProfileInfo')) ?>
</form>
<?php Profiles_SettingsHelper::end($this); ?>
