<?php xg_header(null, $title = xg_text('FORGOT_YOUR_PASSWORD_TITLE'), null, array('displayHeader' => false, 'xgDivClass' => 'account', 'hideNingbar' => true, 'noHead' => true)); ?>
<div id="xg_body">
    <div class="xg_module xg_lightborder account_card">
        <h1><?= xnhtmlentities($title) ?></h1>
        <p class="success" role="status"><?= xg_html('WE_SENT_YOU_EMAIL') ?></p>
        <p class="helplinks"><?= xg_html('LARR_BACK', 'href="' . xnhtmlentities($this->previousUrl) . '"') ?></p>
    </div>
</div>
<?php xg_footer(null, array('displayFooter' => false)) ?>
