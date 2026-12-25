<?php
/**
 * What has been changed, or what is wrong with the link.
 */
xg_header(null, $title = xg_text('CHANGE_EMAIL_SETTINGS'), null, array('hideNavigation' => true)); ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div class="xg_2col first-child xg_center">
            <?= xg_headline($title) ?>
            <?php
            if ($this->error || $this->message) { ?>
                <div class="xg_module">
                    <div class="xg_module_body pad <?= $this->error ? 'errordesc' : 'success' ?>" role="status">
                        <p class="last-child"><?= $this->error ?: $this->message ?></p>
                    </div>
                </div>
            <?php
            } ?>
            <p><a href="<?= xnhtmlentities(xg_absolute_url('/')) ?>"><?= xg_html('CONTINUE') ?></a></p>
        </div>
    </div>
</div>
<?php xg_footer() ?>
