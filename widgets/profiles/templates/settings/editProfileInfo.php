<?php
Profiles_SettingsHelper::start('profile');
$address = xg_absolute_url('/profile/' . User::profileAddress($this->_user->screenName)); ?>
<?= $this->displaySavedNotification && ! $this->errors ? Profiles_SettingsHelper::savedMessage() : '' ?>
<?= XG_FormHelper::errors($this->errors) ?>
<dl class="xg_facts">
    <dt><?= xg_html('EMAIL_ADDRESS') ?></dt>
    <dd><?= xnhtmlentities($this->_user->email) ?> <a href="<?= xnhtmlentities($this->_buildUrl('settings', 'editEmailAddress')) ?>"><?= xg_html('CHANGE') ?></a></dd>
    <dt><?= xg_html('PASSWORD') ?></dt>
    <dd><span aria-hidden="true">••••••••</span> <a href="<?= xnhtmlentities($this->_buildUrl('settings', 'editPassword')) ?>"><?= xg_html('CHANGE') ?></a></dd>
    <dt><?= xg_html('PAGE_ADDRESS') ?></dt>
    <dd><a href="<?= xnhtmlentities($address) ?>"><?= xnhtmlentities($address) ?></a> <a href="<?= xnhtmlentities($this->_buildUrl('settings', 'editProfileAddress')) ?>"><?= xg_html('CHANGE') ?></a></dd>
</dl>
<form id="settings_form" action="<?= xnhtmlentities($this->_buildUrl('settings', 'updateProfileInfo')) ?>" method="post" enctype="multipart/form-data">
    <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
    <?php W_Cache::getWidget('main')->dispatch('authorization', 'profileInfoForm', array(array(
            'errors' => $this->errors,
            'showBirthdateFields' => true,
            'showDisplayAgeCheckbox' => true,
            'showGenderField' => true,
            'showLocationField' => true,
            'showCountryField' => true,
            'indicateRequiredFields' => false))); ?>
    <?php if ($this->numQuestions > 0) { ?>
        <h2><?= xg_html('PROFILE_QUESTIONS') ?></h2>
        <p><?= xg_html('QUESTIONS_MARKED', 'class="private"') ?></p>
        <?php $this->_widget->dispatch('profile', 'profileQuestionForm', array($this->errors)); ?>
    <?php } ?>
    <?= Profiles_SettingsHelper::buttons() ?>
</form>
<?php if (! XG_SecurityHelper::userIsOwner()) { ?>
    <p class="xg_leave"><?= XG_ActionHelper::button(W_Cache::getWidget('main')->buildUrl('bulk', 'removeByUser', array('user' => $this->_user->screenName)), xg_html('LEAVE_X', xnhtmlentities(XN_Application::load()->name)),
            array('confirm' => xg_text('ARE_YOU_SURE_LEAVE_X', XN_Application::load()->name), 'back' => xg_absolute_url('/'))) ?></p>
<?php } ?>
<?php Profiles_SettingsHelper::end($this); ?>
