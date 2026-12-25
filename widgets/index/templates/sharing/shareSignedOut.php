<?php xg_header(null, $this->pageTitle) ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div class="xg_2col first-child xg_center">
			<?= xg_headline($this->pageTitle)?>
            <div class="xg_module">
                <div class="xg_module_body pad">
                    <div class="share_preview">
                        <?php
                        if ($this->itemInfo['display_thumb']) { ?>
                            <div class="share_thumbnail"><img src="<?= xnhtmlentities($this->itemInfo['display_thumb']) ?>" alt=""/></div>
                        <?php
                        } ?>
                        <div class="share_description"><?= $this->itemInfo['description'] ?></div>
                    </div>
                </div>
                <div class="xg_module_body pad">
                    <?php
                        $type = xnhtmlentities(mb_strtolower($this->itemInfo['share_type']));
                    ?>
                    <h3><?= xg_html('YOU_CAN_SHARE_TYPE_TWO_WAYS', $type) ?></h3>
                    <ol class="share">
                        <li>
                            <label for="share_address"><?= xg_html('SHARE_THIS_LINK') ?></label><br/>
                            <input type="text" class="textfield" id="share_address" size="50" value="<?= xnhtmlentities($this->itemInfo['share_url']) ?>" readonly/>
                                <button type="button" class="button" data-copy="share_address" data-copied="<?= xg_html('COPIED') ?>" hidden data-needs-script><?= xg_html('COPY_LINK') ?></button>
                        </li>
                        <li class="last-child">
                            <?= xg_html('SEND_WITH_EMAIL_PROGRAM') ?><br/>
                            <a href="<?= xnhtmlentities($this->mailToLink) ?>"><?= xg_html('EMAIL_THIS') ?></a>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</div>
<?php xg_footer() ?>