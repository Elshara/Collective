<?php xg_header(W_Cache::current('W_Widget')->dir, $title = xg_text('APPROVE_GROUPS')); ?>
<div id="xg_body">
    <div class="xg_colgroup">
        <div class="xg_3col first-child">
            <?php XG_PageHelper::subMenu(Groups_HtmlHelper::subMenu($this->_widget)) ?>
            <?= xg_headline($title, array('count' => $this->totalCount)) ?>
            <?php
            $items = array();
            foreach ($this->groups as $group) {
                $items[] = array('object' => $group, 'url' => $this->_buildUrl('group', 'show', array('id' => $group->id)),
                        'imageUrl' => $group->my->iconUrl ? XG_HttpHelper::addParameters($group->my->iconUrl, array('crop' => '1:1', 'width' => '82', 'height' => '82')) : null);
            }
            XG_ModerationHelper::outputList($this->_widget, 'GROUPS', array('items' => $items, 'total' => $this->totalCount, 'pageSize' => $this->pageSize,
                    'listUrl' => $this->_buildUrl('admin', 'listForApproval'), 'approveUrl' => $this->_buildUrl('admin', 'approve'), 'newestUrl' => $this->_buildUrl('group', 'list', array('sort' => 'mostRecent')))); ?>
        </div>
        <div class="xg_1col last-child">
            <?php xg_sidebar($this); ?>
        </div>
    </div>
</div>
<?php xg_footer(); ?>
