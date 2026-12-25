<?php xg_header(null, $title = xg_text('CREATE_NEW_PASSWORD'), null, array('displayHeader' => false, 'xgDivClass' => 'account', 'hideNingbar' => true, 'noHead' => true)); ?>
<div id="xg_body">
    <form class="xg_module xg_lightborder account_card" action="<?= xnhtmlentities($this->_buildUrl('authorization', 'updatePassword')) ?>" method="post">
        <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
        <?= $this->form->hidden('reset') ?>
        <h1><?= xnhtmlentities($title) ?></h1>
        <p><?= xg_html('SET_NEW_PASSWORD') ?></p>
        <?php $this->renderPartial('fragment_errors', 'authorization', array('heading' => xg_html('A_PROBLEM_OCCURRED'), 'errors' => $this->errors)); ?>
        <fieldset class="nolegend account" id="signin">
            <input type="email" name="emailAddress" value="<?= xnhtmlentities(XN_Profile::current()->email) ?>" autocomplete="username" class="textfield" readonly="readonly" aria-label="<?= xg_html('EMAIL_ADDRESS') ?>" />
            <?php $this->renderPartial('fragment_field', 'authorization', array('id' => 'signin_password', 'label' => xg_html('NEW_PASSWORD'), 'control' => $this->form->password('password', 'id="signin_password" class="password" autocomplete="new-password" minlength="' . XN_Profile::SHORTEST_PASSWORD . '" maxlength="' . XN_Profile::LONGEST_PASSWORD . '" required="required"'), 'hasError' => isset($this->errors['password']), 'help' => xg_html('AT_LEAST_N_CHARACTERS', XN_Profile::SHORTEST_PASSWORD))); ?>
            <p class="buttongroup"><input type="submit" class="button" value="<?= xg_html('SET_PASSWORD') ?>" /></p>
        </fieldset>
    </form>
</div>
<?php xg_footer(null, array('displayFooter' => false)) ?>
