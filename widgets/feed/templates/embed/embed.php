<?php
echo XG_BoxHelper::start($this->embed, 'module_feed xg_reset', xnhtmlentities($this->title), $this->_buildUrl('embed', 'setValues', array('id' => $this->embed->getLocator())), array(
        'title' => array('label' => xg_text('TITLE_OF_BOX'), 'value' => $this->embed->get('title')),
        'feedUrl' => array('label' => xg_text('ADDRESS_OF_FEED'), 'value' => $this->feedUrl),
        'showDescriptions' => array('label' => xg_text('OPTION_DISPLAY'), 'options' => array('1' => xg_text('DETAIL_VIEW'), '0' => xg_text('TITLES_ONLY')), 'value' => (int) $this->showDescriptions),
        'itemCount' => array('label' => xg_text('OPTION_SHOW'), 'options' => XG_BoxHelper::counts(0, 1, 2, 3, 4, 5, 10, 20), 'value' => $this->itemCount)));
$items = array_slice($this->feed['items'] ?? array(), 0, $this->itemCount);
if ($this->showDescriptions) {
    foreach ($items as $item) { ?>
        <div class="xg_module_body">
            <h3><a href="<?= xnhtmlentities($item['url']) ?>"><?= xnhtmlentities($item['title']) ?></a></h3>
            <?= xg_resize_embeds($item['html'], $this->maxEmbedWidth) ?>
        </div>
    <?php
    }
} elseif ($items) { ?>
    <div class="xg_module_body"><ul class="nobullets">
        <?php foreach ($items as $item) { ?><li><a href="<?= xnhtmlentities($item['url']) ?>"><?= xnhtmlentities($item['title']) ?></a></li><?php } ?>
    </ul></div>
<?php
}
if ($this->canEdit && (! $items || $this->feed['hasProblem'])) { ?>
    <div class="xg_module_body"><p class="small"><?= $this->feedUrl === '' || ! $this->itemCount ? xg_html('ADD_RSS') : ($this->feed ? xg_html('PROBLEM_OCCURRED_RETRIEVING_FEED') : xg_html('FEED_IS_BEING_READ')) ?></p></div>
<?php
}
if ($items && $this->feed['link'] !== '') { ?>
    <div class="xg_module_foot"><p class="right"><a href="<?= xnhtmlentities($this->feed['link']) ?>"><?= xg_html('MORE_ELLIPSIS') ?></a></p></div>
<?php } ?>
</div>
