<?php xg_header('main', $this->title);
if ($this->feedUrl) { xg_autodiscovery_link($this->feedUrl, $this->title); } ?>
<div id="xg_body">
    <div class="xg_column xg_span-16">
        <?= xg_headline(xg_text('LATEST_ACTIVITY')) ?>
        <?php if ($this->profile) { ?>
            <ul class="navigation easyclear">
                <li><a href="<?= xnhtmlentities($this->_buildUrl('log', 'list')) ?>"><?= xg_html('EVERYONE') ?></a></li>
                <li class="this"><?= xnhtmlentities(xg_username($this->profile)) ?></li>
            </ul>
        <?php } ?>
        <div class="xg_module" data-part="activity"><div class="xg_module_head notitle"></div><div class="xg_module_body">
            <?php
            foreach ($this->logItems as $item) {
                $this->renderPartial('fragment_logItem', 'log', array('item' => $item, 'isProfile' => (bool) $this->profile, 'profileOwner' => $this->profile ? $this->profile->screenName : null, 'part' => 'activity'));
            }
            if (! $this->logItems) { ?>
                <p><?= $this->profile ? xg_html('NO_ACTIVITY_OF_X', xnhtmlentities(xg_username($this->profile))) : xg_html('NOTHING_IS_HAPPENING_ON_YOUR_NETWORK') ?></p>
            <?php } ?>
        </div></div>
        <?php XG_PaginationHelper::outputPagination($this->numItems, $this->pageSize) ?>
    </div>
    <div class="xg_column xg_span-4 xg_last">
        <?php xg_sidebar($this) ?>
    </div>
</div>
<?php xg_footer() ?>
