<?php
$places = array('left' => xg_text('PLACE_LEFT'), 'center' => xg_text('PLACE_CENTER'), 'everywhere' => xg_text('PLACE_EVERYWHERE'), 'right' => xg_text('PLACE_RIGHT'), 'none' => xg_text('PLACE_NONE'));
$number = 0;
$list = function ($place) use ($places, &$number) { ?>
    <section class="is-<?= $place ?>">
        <h3><?= xnhtmlentities($places[$place]) ?></h3>
        <ul data-sortable="modules" data-place="<?= $place ?>">
            <?php foreach ($this->modules[$place] as $module) { ?>
                <li<?= $module['feature'] ? ' data-feature="' . xnhtmlentities($module['feature']) . '"' : '' ?><?= $module['isRepeatable'] ? ' data-repeatable' : '' ?> title="<?= xnhtmlentities($module['about']) ?>">
                    <input type="hidden" name="items[]" value="<?= xnhtmlentities($module['key'] . ':' . $module['id']) ?>">
                    <?= xg_icon($module['icon']) ?> <b><?= xnhtmlentities($module['title']) ?></b>
                    <details class="xg_menu">
                        <summary aria-label="<?= xg_html('MOVE_X', $module['title']) ?>"><?= xg_icon('more') ?></summary>
                        <div>
                            <label><?= xg_html('PLACE') ?> <select name="places[]">
                                <?php foreach ($places as $value => $label) {
                                    if (in_array($value, $module['places']) || ($value === 'none' && ! $module['isFixed'])) { ?>
                                        <option value="<?= $value ?>"<?= $value === $place ? ' selected' : '' ?>><?= xnhtmlentities($label) ?></option>
                                    <?php }
                                } ?>
                            </select></label>
                            <?php if ($place !== 'none') { ?>
                                <button type="submit" name="move" value="<?= $number ?>:-1" data-move="-1"><?= xg_icon('up') ?> <?= xg_html('MOVE_UP') ?></button>
                                <button type="submit" name="move" value="<?= $number ?>:1" data-move="1"><?= xg_icon('down') ?> <?= xg_html('MOVE_DOWN') ?></button>
                            <?php } ?>
                        </div>
                    </details>
                </li>
                <?php $number++;
            } ?>
        </ul>
    </section>
<?php };
xg_header('manage', xg_text('FEATURES')); ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('features', xg_text($this->isSetup ? 'ADD_FEATURES' : 'FEATURES'), xg_html('CHOOSE_WHAT_MEMBERS_CAN_DO')) ?>
    <?= Index_ManageHelper::error($this->error) ?>
    <form id="xg_features_form" method="post" action="<?= xnhtmlentities($this->_buildUrl('feature', 'add')) ?>">
        <input type="hidden" name="iteration" value="<?= (int) $this->iteration ?>">
        <button type="submit" hidden></button>
        <ul class="xg_tiles xg_switches">
            <?php foreach ($this->features as $name => $feature) { ?>
                <li><label class="xg_tile"><?= xg_icon($feature['icon']) ?>
                    <span><b><?= xnhtmlentities($feature['title']) ?></b><small><?= xnhtmlentities($feature['about']) ?></small></span>
                    <input type="hidden" name="features[<?= xnhtmlentities($name) ?>]" value="N"><input type="checkbox" class="xg_switch" name="features[<?= xnhtmlentities($name) ?>]" value="Y" data-switches="<?= xnhtmlentities($name) ?>"<?= $feature['isEnabled'] ? ' checked' : '' ?>></label></li>
            <?php } ?>
        </ul>
        <h2 id="layout"><?= xg_html('MAIN_PAGE') ?></h2>
        <p class="xg_intro"><?= xg_html('ARRANGE_MAIN_PAGE_ABOUT') ?></p>
        <div class="xg_arrange">
            <?php $list('left'); $list('center'); ?>
            <div><?php $list('everywhere'); $list('right'); ?></div>
            <?php $list('none'); ?>
        </div>
        <?= Index_SetupHelper::buttons() ?>
    </form>
    <?= Index_ManageHelper::end() ?>
</div>
<?php xg_footer(null, array('displayFooter' => ! $this->isSetup)) ?>
