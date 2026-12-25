<?php xg_header(null, xg_text('A_PROBLEM_OCCURRED')); ?>
<div id="xg_body">
    <div class="xg_module xg_lightborder account_card">
        <div class="xg_module_body pad">
            <h1><?= xg_html('A_PROBLEM_OCCURRED') ?></h1>
            <p><?= xg_nl2br(xnhtmlentities($this->message)) ?></p>
            <p><a class="button" href="<?= xnhtmlentities($this->url) ?>"><?= xg_html('GO_BACK') ?></a></p>
        </div>
    </div>
</div>
<?php xg_footer(); ?>
