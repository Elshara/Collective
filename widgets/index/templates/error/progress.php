<?php xg_header(null, xg_text('PLEASE_WAIT')); ?>
<div id="xg_body">
    <div class="xg_module xg_lightborder account_card">
        <div class="xg_module_body pad">
            <h1><?= xg_html('PLEASE_WAIT') ?></h1>
            <p><progress class="xg_progress"></progress></p>
            <p><?= xg_html('KEEP_WINDOW_OPEN') ?></p>
            <?php /* The script of the page sends this form at once. Without scripts, people press the button */ ?>
            <form id="xg_progress" method="post" action="<?= xnhtmlentities($this->url) ?>" data-continue>
                <?= XG_ActionHelper::hiddenFields(array('counter', 'xg_sure')) ?>
                <input type="hidden" name="counter" value="<?= (int) $this->counter ?>">
                <input type="hidden" name="xg_sure" value="1">
                <p class="buttongroup"><button type="submit" class="button"><?= xg_html('CONTINUE') ?></button></p>
            </form>
        </div>
    </div>
</div>
<?php xg_footer(); ?>
