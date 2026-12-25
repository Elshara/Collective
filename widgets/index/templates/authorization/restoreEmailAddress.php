<?php
/**
 * Asks whether an account should get its former email address back.
 */
xg_header(null, $title = xg_text('CHANGE_EMAIL_ADDRESS_BACK'), null, array('displayHeader' => false, 'xgDivClass' => 'account', 'hideNingbar' => true, 'noHead' => true)); ?>
<div id="xg_body">
    <form class="xg_module xg_lightborder account_card" action="<?= xnhtmlentities($this->_buildUrl('authorization', 'restoreEmailAddress', array('code' => $this->code))) ?>" method="post">
        <?= XG_SecurityHelper::csrfTokenHiddenInput() ?>
        <h1><?= xnhtmlentities($title) ?></h1>
        <?php
        if ($this->address === null) {
            $this->renderPartial('fragment_errors', 'authorization', array('heading' => xg_html('A_PROBLEM_OCCURRED'), 'errors' => array(xg_html('THIS_LINK_IS_NO_LONGER_VALID')))); ?>
            <p class="helplinks"><a href="<?= xnhtmlentities(xg_absolute_url('/')) ?>"><?= xg_html('CONTINUE') ?></a></p>
        <?php
        } else { ?>
            <p><?= xg_html('YOUR_ACCOUNT_WILL_USE_X_AGAIN', '<strong>' . xnhtmlentities($this->address) . '</strong>') ?></p>
            <p class="buttongroup"><button type="submit" class="button"><?= xg_html('CHANGE_IT_BACK') ?></button></p>
        <?php
        } ?>
    </form>
</div>
<?php xg_footer(null, array('displayFooter' => false)) ?>
