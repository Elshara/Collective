<?php xg_header(null, $title = xg_text('SIGN_OUT_TITLE'), null, array('displayHeader' => false, 'xgDivClass' => 'account', 'hideNingbar' => true, 'noHead' => true)); ?>
<div id="xg_body">
    <div class="xg_module xg_lightborder account_card">
        <h1><?= xnhtmlentities($title) ?></h1>
        <p><?= xg_html('YOU_ARE_SIGNED_IN_AS_X', '<strong>' . xnhtmlentities(XG_UserHelper::getFullName($this->_user) ?: $this->_user->email) . '</strong>') ?></p>
        <form id="xg_sign_out" method="post" action="<?= xnhtmlentities($this->signOutUrl) ?>">
            <p class="buttongroup"><button type="submit" class="button button-primary"><?= xg_html('SIGN_OUT_TITLE') ?></button> <a class="button" href="/"><?= xg_html('CANCEL') ?></a></p>
        </form>
    </div>
</div>
<?php xg_footer(null, array('displayFooter' => false)) ?>
