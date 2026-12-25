<?php xg_header(W_Cache::current('W_Widget')->dir, $title = xg_text('APPROVE_VIDEOS')); ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div class="xg_3col first-child">
            <?php XG_PageHelper::subMenu(Video_HtmlHelper::subMenu($this->_widget)) ?>
            <?= xg_headline($title, array('count' => $this->numVideos)) ?>
            <?php
            $items = array();
            foreach ($this->videos as $video) {
                $items[] = array('object' => $video, 'url' => $this->_buildUrl('video', 'show', array('id' => $video->id)), 'imageUrl' => Video_VideoHelper::thumbnailUrl($video, 150, 84));
            }
            XG_ModerationHelper::outputList($this->_widget, 'VIDEOS', array('items' => $items, 'total' => $this->numVideos, 'pageSize' => $this->pageSize,
                    'listUrl' => $this->_buildUrl('video', 'listForApproval'), 'approveUrl' => $this->_buildUrl('video', 'approve'), 'newestUrl' => $this->_buildUrl('video', 'index', array('sort' => 'mostRecent')))); ?>
        </div>
        <div class="xg_1col last-child">
            <?php xg_sidebar($this); ?>
        </div>
    </div>
</div>
<?php xg_footer(); ?>
