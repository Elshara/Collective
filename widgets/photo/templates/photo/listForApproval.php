<?php xg_header(W_Cache::current('W_Widget')->dir, $title = xg_text('APPROVE_PHOTOS')); ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div class="xg_3col first-child">
            <?php XG_PageHelper::subMenu(Photo_HtmlHelper::subMenu($this->_widget)) ?>
            <?= xg_headline($title, array('count' => $this->numPhotos)) ?>
            <?php
            $items = array();
            foreach ($this->photos as $photo) {
                Photo_HtmlHelper::fitImageIntoThumb($photo, 150, 400, $imageUrl, $imageWidth, $imageHeight);
                $items[] = array('object' => $photo, 'url' => $this->_buildUrl('photo', 'show', array('id' => $photo->id)), 'imageUrl' => $imageUrl);
            }
            XG_ModerationHelper::outputList($this->_widget, 'PHOTOS', array('items' => $items, 'total' => (int) $this->numPhotos, 'pageSize' => Photo_PhotoController::NUM_THUMBS_TWOCOLUMNVIEW,
                    'listUrl' => $this->_buildUrl('photo', 'listForApproval'), 'approveUrl' => $this->_buildUrl('photo', 'approve'), 'newestUrl' => $this->_buildUrl('photo', 'list', array('sort' => 'mostRecent')))); ?>
        </div>
        <div class="xg_1col last-child">
            <?php xg_sidebar($this); ?>
        </div>
    </div>
</div>
<?php xg_footer(); ?>
