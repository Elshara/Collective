<?php xg_header(null, $title = xg_text('PRIVACY_POLICY'), null, array('displayHeader' => false, 'xgDivClass' => 'account', 'hideNingbar' => true, 'noHead' => true)); ?>
<div id="xg_body">
    <div class="xg_module xg_lightborder account_card legal">
        <h1><?= xnhtmlentities($title) ?></h1>
        <?php echo Index_AuthorizationHelper::policyHtml('privacyPolicy'); ?>
        <p class="helplinks"><?= $this->noBack ? '' : xg_html('LARR_BACK', 'href="' . xnhtmlentities($this->previousUrl) . '"') ?></p>
    </div>
</div>
<?php xg_footer(null, array('displayFooter' => false)) ?>
