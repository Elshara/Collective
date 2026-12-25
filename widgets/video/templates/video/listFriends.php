<?php
/**
 * The videos of the friends of the current user.
 *
 * @param $videos array  the Video objects of this page
 * @param $numVideos integer  number of all videos
 * @param $pageSize integer
 * @param $sortOptions array  see XG_PageHelper::searchBar()
 * @param $isSortRandom boolean
 */
xg_header(W_Cache::current('W_Widget')->dir, xg_text('MY_FRIENDS_VIDEOS')); ?>
<div id="xg_body">
    <div class="xg_column xg_span-16 first-child">
        <?php
        XG_PageHelper::subMenu(Video_HtmlHelper::subMenu($this->_widget));
        XG_ListTemplateHelper::outputListPage(array(
            'cssInfix' => 'video',
            'isSortRandom' => $this->isSortRandom,
            'titleHtml' => xg_headline(xg_text('MY_FRIENDS_VIDEOS'), array('count' => $this->numVideos)),
            'objects' => $this->videos,
            'numObjects' => $this->numVideos,
            'rowSize' => 2,
            'pageSize' => $this->pageSize,
            'sortOptions' => $this->sortOptions,
            'searchButtonText' => xg_text('SEARCH_VIDEOS'),
            'searchUrl' => $this->_buildUrl('video', 'search'),
            'extraTemplateArgs' => array(),
            'noObjectsMessageHtml' => xg_html('YOUR_FRIENDS_DO_NOT_HAVE_VIDEOS'))); ?>
    </div>
    <div class="xg_column xg_span-4 last-child">
        <?php xg_sidebar($this) ?>
    </div>
</div>
<?php xg_footer() ?>
