<?php
$rights = array('all' => xg_text('MEMBERS_START_DISCUSSIONS'), 'reply' => xg_text('MEMBERS_ONLY_REPLY'), 'none' => xg_text('ONLY_ADMINISTRATORS_WRITE'));
$row = function ($i, $category, $topicCount = 0) use ($rights) {
    $name = "categories[$i]"; ?>
    <li>
        <input type="hidden" name="<?= $name ?>[id]" value="<?= $category ? xnhtmlentities((string) $category->id) : '' ?>">
        <span class="xg_handle" aria-hidden="true"><?= xg_icon($category ? 'grip' : 'plus') ?></span>
        <label class="is-wide"><span><?= xg_html('CATEGORY_TITLE') ?></span><input type="text" class="textfield" name="<?= $name ?>[title]" value="<?= $category ? xnhtmlentities($category->title) : '' ?>" maxlength="<?= Category::MAX_TITLE_LENGTH ?>"<?= $category ? ' required' : '' ?>></label>
        <label><span><?= xg_html('WHO_CAN_WRITE') ?></span><select name="<?= $name ?>[rights]"><?= Index_ManageHelper::options($rights, $category ? Category::rights($category) : 'all') ?></select></label>
        <?= $category ? Index_ManageHelper::rowButtons($i) : '' ?>
        <div class="xg_row_more">
            <label><span><?= xg_html('DESCRIPTION') ?></span><textarea name="<?= $name ?>[description]" rows="2"><?= $category ? xnhtmlentities((string) $category->description) : '' ?></textarea></label>
            <?php if ($topicCount) { ?><small><?= xg_html('N_DISCUSSIONS', $topicCount) ?></small><?php } ?>
        </div>
    </li>
<?php };
xg_header('manage', xg_text('MANAGE_FORUM')); ?>
<div id="xg_body">
    <?= Index_ManageHelper::start('forum', xg_text('MANAGE_FORUM')) ?>
    <form id="xg_forum_form" method="post" action="<?= xnhtmlentities($this->_buildUrl('manage', 'index')) ?>">
        <button type="submit" class="xg_default_button" tabindex="-1" aria-hidden="true"></button>
        <section class="xg_section">
            <h2><?= xg_html('CATEGORIES') ?></h2>
            <?php if (count($this->categories) > 1) { ?><p class="small"><?= xg_html('DISCUSSIONS_OF_REMOVED_CATEGORIES') ?></p><?php }
            if ($this->categories) { ?>
                <ul class="xg_rows xg_questions" data-sortable="categories"><?php foreach ($this->categories as $i => $category) { $row($i, $category, $this->topicCounts[$i]); } ?></ul>
            <?php } ?>
            <h2><?= xg_html('ADD_A_CATEGORY') ?></h2>
            <ul class="xg_rows xg_questions"><?php $row(count($this->categories), null); ?></ul>
        </section>
        <section class="xg_section">
            <h2><?= xg_html('MAIN_FORUM_PAGE_STYLE') ?></h2>
            <?= Index_ManageHelper::choice('forumMainStyle', array(
                    'categories' => array(xg_text('CATEGORIES'), ''),
                    'latestByTime' => array(xg_text('LATEST_DISCUSSIONS_BY_TIME'), ''),
                    'latestByCategory' => array(xg_text('LATEST_DISCUSSIONS_BY_CATEGORY'), '')), $this->forumMainStyle, xg_text('MAIN_FORUM_PAGE_STYLE')) ?>
        </section>
        <section class="xg_section">
            <h2><?= xg_html('DISCUSSION_STYLE') ?></h2>
            <?= Index_ManageHelper::choice('threadingModel', array(
                    'flat' => array(xg_text('REPLIES_IN_ORDER'), xg_html('REPLIES_IN_ORDER_ABOUT')),
                    'threaded' => array(xg_text('REPLIES_BELOW'), xg_html('REPLIES_BELOW_ABOUT'))), $this->threadingModel, xg_text('DISCUSSION_STYLE')) ?>
        </section>
        <?= Index_SetupHelper::buttons() ?>
    </form>
    <?= Index_ManageHelper::end() ?>
</div>
<?php xg_footer(); ?>
