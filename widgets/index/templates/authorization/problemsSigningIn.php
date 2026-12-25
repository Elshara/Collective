<?php xg_header(null, $title = xg_text('PROBLEMS_SIGNING_UP_OR_SIGNING_IN'), null, array('displayHeader' => false, 'xgDivClass' => 'account', 'hideNingbar' => true, 'noHead' => true)); ?>
<div id="xg_body">
    <div class="xg_module xg_lightborder account_card">
        <h1><?= xnhtmlentities($title) ?></h1>
        <h3><?= xg_html('FORGOT_YOUR_PASSWORD_TITLE') ?></h3>
        <p><a href="<?= xnhtmlentities($this->_buildUrl('authorization', 'requestPasswordReset', array('previousUrl' => $this->previousUrl))) ?>"><?= xg_html('CLICK_HERE_TO_RESET_PASSWORD') ?></a></p>
        <h3><?= xg_html('SYSTEM_REQUIREMENTS') ?></h3>
        <p><?= xg_html('MAKE_SURE_COOKIES') ?></p>
        <h3><?= xg_html('STILL_HAVING_PROBLEMS') ?></h3>
        <p><a href="<?= xnhtmlentities($this->_buildUrl('index', 'feedback')) ?>"><?= xg_html('REPORT_AN_ISSUE') ?></a></p>
        <p class="helplinks"><?= $this->noBack ? '' : xg_html('LARR_BACK', 'href="' . xnhtmlentities($this->previousUrl) . '"') ?></p>
    </div>
</div>
<?php xg_footer(null, array('displayFooter' => false)) ?>
