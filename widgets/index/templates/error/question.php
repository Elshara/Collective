<?php xg_header(null, xg_text('PLEASE_CONFIRM')); ?>
<div id="xg_body">
    <div class="xg_module xg_lightborder account_card">
        <div class="xg_module_body pad">
            <h1><?= xg_html('PLEASE_CONFIRM') ?></h1>
            <p><?= xg_nl2br(xnhtmlentities($this->question)) ?></p>
            <form id="xg_question" method="post" action="<?= xnhtmlentities($this->url) ?>">
                <?= XG_ActionHelper::hiddenFields(array('xg_sure')) ?>
                <input type="hidden" name="xg_sure" value="1">
                <p class="buttongroup">
                    <button type="submit" class="button button-primary"><?= xg_html('YES_CONTINUE') ?></button>
                    <a href="<?= xnhtmlentities($this->cancelUrl) ?>"><?= xg_html('CANCEL') ?></a>
                </p>
            </form>
        </div>
    </div>
</div>
<?php xg_footer(); ?>
