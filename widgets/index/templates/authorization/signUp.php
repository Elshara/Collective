<?php xg_header(null, $title = xg_text('SIGN_UP_FOR_X', XN_Application::load()->name), null, array('displayHeader' => false, 'xgDivClass' => 'account', 'hideNingbar' => true, 'noHead' => true)); ?>
<div id="xg_body">
    <form action="<?= xnhtmlentities($this->_buildUrl('authorization', 'doSignUp', array('target' => $this->target, 'groupToJoin' => $this->groupToJoin))) ?>" method="post" class="xg_module xg_lightborder account_card">
        <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
        <?php $this->renderPartial('fragment_signUpHeading', 'authorization', array('title' => $title, 'target' => $this->target, 'groupToJoin' => $this->groupToJoin, 'invitation' => $this->invitation)); ?>
        <?php $this->renderPartial('fragment_errors', 'authorization', array('heading' => xg_html('PROBLEM_SIGNING_UP'), 'errors' => $this->errors)); ?>
        <fieldset class="nolegend account" id="signup">
            <?php $this->renderPartial('fragment_field', 'authorization', array('id' => 'signup_email', 'label' => xg_html('EMAIL_ADDRESS'), 'control' => $this->form->text('emailAddress', 'id="signup_email" type="email" class="textfield" autocomplete="username" inputmode="email" autocapitalize="off" spellcheck="false" maxlength="190" required="required"'), 'hasError' => isset($this->errors['emailAddress']), 'help' => null)); ?>
            <?php
            if ($this->shouldConfirmEmailAddress()) {
                $this->renderPartial('fragment_field', 'authorization', array('id' => 'signup_email_confirm', 'label' => xg_html('CONFIRM_EMAIL'), 'control' => $this->form->text('emailAddressConfirmation', 'id="signup_email_confirm" type="email" class="textfield" maxlength="190" required="required"'), 'hasError' => isset($this->errors['emailAddressConfirmation'])));
            } ?>
            <?php $this->renderPartial('fragment_field', 'authorization', array('id' => 'signup_password', 'label' => xg_html('PASSWORD'), 'control' => $this->form->password('password', 'id="signup_password" class="password" autocomplete="new-password" minlength="' . XN_Profile::SHORTEST_PASSWORD . '" maxlength="' . XN_Profile::LONGEST_PASSWORD . '" required="required"'), 'hasError' => isset($this->errors['password']), 'help' => xg_html('AT_LEAST_N_CHARACTERS', XN_Profile::SHORTEST_PASSWORD))); ?>
            <?php
            if ($this->shouldConfirmPassword()) {
                $this->renderPartial('fragment_field', 'authorization', array('id' => 'signup_password_confirm', 'label' => xg_html('RETYPE_PASSWORD'), 'control' => $this->form->password('passwordConfirmation', 'id="signup_password_confirm" class="password" autocomplete="new-password" maxlength="' . XN_Profile::LONGEST_PASSWORD . '" required="required"'), 'hasError' => isset($this->errors['passwordConfirmation'])));
            } ?>
            <?php $this->renderPartial('fragment_field', 'authorization', array('id' => 'dob-month', 'label' => xg_html('BIRTHDAY'), 'control' => '<span class="datefields">' . $this->form->select('birthdateMonth', $this->monthOptions, false, 'id="dob-month" autocomplete="bday-month"') . $this->form->select('birthdateDay', $this->dayOptions, false, 'aria-label="' . xg_html('DAY') . '" autocomplete="bday-day"') . $this->form->select('birthdateYear', $this->yearOptions, false, 'aria-label="' . xg_html('YEAR') . '" autocomplete="bday-year"') . '</span>', 'hasError' => isset($this->errors['birthdateMonth']), 'help' => xg_html('WE_WONT_DISPLAY_YOUR_AGE'))); ?>
            <div class="field checkboxfield<?= isset($this->errors['tosAgree']) ? ' error' : '' ?>">
                <label><input type="checkbox" name="tosAgree" value="true" class="checkbox" required="required" <?= $_POST['tosAgree'] ? 'checked="checked"' : '' ?>/>
                <span><?= xg_html('BY_SIGNING_UP_YOU_AGREE', 'href="' . xnhtmlentities($this->_buildUrl('authorization', 'termsOfService', array('noBack' => 1))) . '" target="_blank" rel="noopener"', 'href="' . xnhtmlentities($this->_buildUrl('authorization', 'privacyPolicy', array('noBack' => 1))) . '" target="_blank" rel="noopener"') ?></span></label>
            </div>
            <?= $this->captcha->html() ?>
            <p class="buttongroup"><input type="submit" class="button" value="<?= xg_html('SIGN_UP') ?>" /></p>
        </fieldset>
        <p class="helplinks">
            <a href="<?= xnhtmlentities($this->_buildUrl('authorization', 'problemsSigningIn', array('noBack' => 1))) ?>" target="_blank" rel="noopener"><?= xg_html('PROBLEMS_SIGNING_UP') ?></a>
        </p>
    </form>
    <?php $this->_widget->dispatch('authorization', 'footer'); ?>
    <script>document.getElementById(document.getElementById('signup_email').value ? 'signup_password' : 'signup_email').focus();</script>
</div>
<?php xg_footer(null, array('displayFooter' => false)) ?>
