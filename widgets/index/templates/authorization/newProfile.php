<?php xg_header(null, $title = xg_text('CREATE_YOUR_PROFILE'), null, array('displayHeader' => false, 'xgDivClass' => 'account', 'hideNingbar' => true)); ?>
<div id="xg_body">
    <form id="profile_form" class="xg_module xg_lightborder account_card" action="<?= xnhtmlentities($this->_buildUrl('authorization', 'createProfile', array('target' => $this->target, 'newNingUser' => $this->newNingUser, 'groupToJoin' => $this->groupToJoin))) ?>" method="post" enctype="multipart/form-data">
        <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
        <h1><?= xnhtmlentities($title) ?></h1>
        <?= $this->unfinishedProfile && ! $this->errors ? '<p class="errordesc" role="alert">' . xg_html('YOUR_SIGN_UP_PROCESS') . '</p>' : '' ?>
        <p><?= xg_html('ONE_MORE_STEP', xnhtmlentities(XN_Application::load()->name), 'class="private"') ?></p>
        <?= XG_FormHelper::errors($this->errors) ?>
        <?php
        $this->_widget->dispatch('authorization', 'profileInfoForm', array(array(
                'errors' => $this->errors,
                'isJoining' => true,
                'showBirthdateFields' => false,
                'showDisplayAgeCheckbox' => false,
                'showGenderField' => $this->showGenderField,
                'showLocationField' => $this->showLocationField,
                'showCountryField' => $this->showCountryField,
                'indicateRequiredFields' => true)));
        W_Cache::getWidget('profiles')->dispatch('profile', 'profileQuestionForm', array($this->errors)); ?>
        <p><small><?= xg_html('INDICATES_REQUIRED_QUESTION') ?></small></p>
        <p class="buttongroup"><input type="submit" class="button" value="<?= $this->unfinishedProfile ? xg_html('CONTINUE') : xg_html('JOIN') ?>"></p>
        <?php if ($this->unfinishedProfile) { ?>
            <p class="helplinks"><a href="<?= xnhtmlentities(XG_HttpHelper::signOutUrl()) ?>"><?= xg_html('SIGN_OUT_TITLE') ?></a></p>
        <?php } ?>
    </form>
</div>
<?php xg_footer(null, array('displayFooter' => false)) ?>
