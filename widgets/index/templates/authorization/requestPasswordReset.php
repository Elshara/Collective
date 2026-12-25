<?php xg_header(null, $title = xg_text('FORGOT_YOUR_PASSWORD_TITLE'), null, array('displayHeader' => false, 'xgDivClass' => 'account', 'hideNingbar' => true, 'noHead' => true)); ?>
<div id="xg_body">
    <form action="<?= xnhtmlentities($this->_buildUrl('authorization', 'doRequestPasswordReset')) ?>" method="post" class="xg_module xg_lightborder account_card">
        <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
        <?= $this->form->hidden('previousUrl') ?>
        <h1><?= xnhtmlentities($title) ?></h1>
        <p><?= xg_html('ENTER_EMAIL_AND_CLICK_RESET_PASSWORD') ?></p>
        <?php $this->renderPartial('fragment_errors', 'authorization', array('heading' => xg_html('A_PROBLEM_OCCURRED'), 'errors' => $this->errors)); ?>
        <fieldset class="nolegend account" id="signin">
            <?php $this->renderPartial('fragment_field', 'authorization', array('id' => 'signin_id', 'label' => xg_html('EMAIL_ADDRESS'), 'control' => $this->form->text('emailAddress', 'id="signin_id" type="email" class="textfield" autocomplete="username" inputmode="email" autocapitalize="off" spellcheck="false" maxlength="190" required="required"'), 'hasError' => isset($this->errors['emailAddress']), 'help' => null)); ?>
            <p class="buttongroup"><input type="submit" class="button" value="<?= xg_html('RESET_PASSWORD') ?>" /></p>
        </fieldset>
        <p class="helplinks"><?= xg_html('LARR_BACK', 'href="' . xnhtmlentities($this->previousUrl) . '"') ?></p>
    </form>
    <script>document.getElementById('signin_id').focus();</script>
</div>
<?php xg_footer(null, array('displayFooter' => false)) ?>
