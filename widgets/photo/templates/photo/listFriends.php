<?php
/**
 * The photos of the friends of the current user.
 *
 * @param $photos array  the Photo objects of this page
 * @param $numPhotos integer  number of all photos
 * @param $pageSize integer
 * @param $sortOptions array  see XG_PageHelper::searchBar()
 * @param $isSortRandom boolean
 */
xg_header(W_Cache::current('W_Widget')->dir, xg_text('MY_FRIENDS_PHOTOS')); ?>
<div id="xg_body">
    <div class="xg_column xg_span-16 first-child">
        <?php
        XG_PageHelper::subMenu(Photo_HtmlHelper::subMenu($this->_widget));
        XG_ListTemplateHelper::outputListPage(array(
            'cssInfix' => 'photo',
            'isSortRandom' => $this->isSortRandom,
            'titleHtml' => xg_headline(xg_text('MY_FRIENDS_PHOTOS'), array('count' => $this->numPhotos, 'byline1Html' => $this->numPhotos ? Photo_HtmlHelper::slideshowLink('friends', null, $_GET['sort'] ?? null) : null)),
            'objects' => $this->photos,
            'numObjects' => $this->numPhotos,
            'rowSize' => 5,
            'pageSize' => $this->pageSize,
            'sortOptions' => $this->sortOptions,
            'searchButtonText' => xg_text('SEARCH_PHOTOS'),
            'searchUrl' => $this->_buildUrl('photo', 'search'),
            'extraTemplateArgs' => array('showCreator' => true, 'context' => 'friends'),
            'noObjectsMessageHtml' => xg_html('YOUR_FRIENDS_DO_NOT_HAVE_PHOTOS'))); ?>
    </div>
    <div class="xg_column xg_span-4 last-child">
        <?php xg_sidebar($this) ?>
    </div>
</div>
<?php xg_footer() ?>
