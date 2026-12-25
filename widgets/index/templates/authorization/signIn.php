<?php xg_header(null, $title = xg_text('SIGN_IN_TO_APPNAME', XN_Application::load()->name), null, array('displayHeader' => false, 'xgDivClass' => 'account', 'hideNingbar' => true, 'noHead' => true)); ?>
<div id="xg_body">
    <form action="<?= xnhtmlentities($this->_buildUrl('authorization', 'doSignIn', array('target' => $this->target, 'groupToJoin' => $this->groupToJoin))) ?>" method="post" class="xg_module xg_lightborder account_card">
        <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
        <h1><?= xnhtmlentities($title) ?></h1>
        <?php
        if ($this->showInvitationExpiredMessage) { ?>
            <h3><?= xg_html('YOUR_INVITATION_HAS_EXPIRED') ?></h3>
            <p><?= xg_html('SORRY_INVITATION_EXPIRED', xnhtmlentities(XN_Application::load()->name)) ?></p>
        <?php
        } elseif (XG_App::appIsPrivate() && XG_MetatagHelper::appDescription()) { ?>
            <p class="description"><?= xnhtmlentities(XG_MetatagHelper::appDescription()) ?></p>
        <?php
        }
        if ($this->showSignUpLink) { ?>
            <p><?= xg_html('IF_YOURE_NOT_A_MEMBER_SIGN_UP', 'href="' . xnhtmlentities(XG_AuthorizationHelper::signUpUrl($this->target, $this->groupToJoin)) . '"') ?></p>
        <?php
        } else { ?>
            <p><?= xg_html('THIS_NETWORK_IS_BY_INVITATION_ONLY') ?></p>
        <?php
        } ?>
        <?php $this->renderPartial('fragment_errors', 'authorization', array('heading' => xg_html('PROBLEM_SIGNING_IN'), 'errors' => $this->errors)); ?>
        <fieldset class="nolegend account" id="signin">
            <?php $this->renderPartial('fragment_field', 'authorization', array('id' => 'signin_email', 'label' => xg_html('EMAIL_ADDRESS'), 'control' => $this->form->text('emailAddress', 'id="signin_email" type="email" class="textfield" autocomplete="username" inputmode="email" autocapitalize="off" spellcheck="false" maxlength="190" required="required"'), 'hasError' => isset($this->errors['emailAddress']), 'help' => null)); ?>
            <?php $this->renderPartial('fragment_field', 'authorization', array('id' => 'signin_password', 'label' => xg_html('PASSWORD'), 'control' => $this->form->password('password', 'id="signin_password" class="password" autocomplete="current-password" required="required"'), 'hasError' => isset($this->errors['password']), 'help' => null)); ?>
            <p class="buttongroup"><input type="submit" class="button" value="<?= xg_html('SIGN_IN') ?>" /></p>
        </fieldset>
        <p class="helplinks">
            <a href="<?= xnhtmlentities($this->_buildUrl('authorization', 'requestPasswordReset', array('previousUrl' => XG_HttpHelper::currentUrl()))) ?>"><?= xg_html('FORGOT_YOUR_PASSWORD') ?></a>
            <a href="<?= xnhtmlentities($this->_buildUrl('authorization', 'problemsSigningIn', array('previousUrl' => XG_HttpHelper::currentUrl()))) ?>"><?= xg_html('PROBLEMS_SIGNING_IN') ?></a>
        </p>
    </form>
    <?php if (! XG_App::appIsPrivate()) { $this->_widget->dispatch('authorization', 'footer'); } ?>
    <script>document.getElementById(document.getElementById('signin_email').value ? 'signin_password' : 'signin_email').focus();</script>
</div>
<?php xg_footer(null, array('displayFooter' => false)) ?>
