<?php
/* An example for the preview of the appearance. It has the elements that are on most pages. */
$people = str_repeat('<li>' . xg_avatar($this->profile, 48) . '</li>', 8);
xg_header('main', XN_Application::load()->name, $this->user, array('isPreview' => true, 'hideLaunchBar' => true)); ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div class="xg_3col first-child">
            <div class="xg_colgroup">
                <div class="xg_1col first-child">
                    <div class="xg_module"><div class="xg_module_head"><h2><?= xg_html('MEMBERS') ?></h2></div><div class="xg_module_body"><ul class="xg_people"><?= $people ?></ul></div><div class="xg_module_foot"><p class="right"><a href="#"><?= xg_html('VIEW_ALL') ?></a></p></div></div>
                </div>
                <div class="xg_2col">
                    <div class="xg_module"><div class="xg_module_head"><h2><?= xg_html('FORUM') ?></h2></div>
                        <div class="xg_module_body"><h3><a href="#"><?= xg_html('PAGE_TITLE') ?></a></h3><p><?= xg_html('LOREM_IPSUM_1', 'class="preview_text"') ?> <a href="#"><?= xg_html('LINK_COLOR') ?></a></p><p class="small"><?= xg_html('LOREM_IPSUM_2') ?></p></div>
                        <div class="xg_module_body"><p><label for="example"><?= xg_html('COMMENT') ?></label><br><input id="example" type="text" class="textfield wide"></p><p class="buttongroup"><button type="button" class="button button-primary"><?= xg_html('SAVE') ?></button> <button type="button" class="button"><?= xg_html('CANCEL') ?></button></p></div></div>
                    <div class="xg_module"><div class="xg_module_head"><h2><?= xg_html('LATEST_ACTIVITY') ?></h2></div><div class="xg_module_body"><p class="xg_person"><?= xg_avatar($this->profile, 48) ?> <span><a href="#"><?= xnhtmlentities(xg_username($this->profile)) ?></a> <?= xg_html('LOREM_IPSUM_2') ?></span></p></div></div>
                </div>
            </div>
        </div>
        <div class="xg_1col last-child">
            <div class="xg_module"><div class="xg_module_head"><h2><?= xg_html('EVENTS') ?></h2></div><div class="xg_module_body"><h3><a href="#"><?= xg_html('PAGE_TITLE') ?></a></h3><p><?= xg_html('LOREM_IPSUM_2') ?></p></div></div>
        </div>
    </div>
</div>
<?php xg_footer() ?>
