<?php
// If there are no posts, you don't see anything unless:
// -- you're looking at your own page
// -- you're the admin and you're looking at the front page
if ((xg_count($this->posts) == 0) && (! $this->embed->isOwnedByCurrentUser())) {
    return;
}
?>
<?= XG_BoxHelper::start($this->embed, 'module_blog', xnhtmlentities($this->embedTitle), $this->_buildUrl('embed', 'blogpostsSetValues', array('id' => $this->embed->getLocator())), array(
        'displaySet' => array('label' => xg_text('OPTION_DISPLAY'), 'options' => $this->display_options, 'value' => $this->embed->get('displaySet'))) + ($this->sort_options ? array(
        'selected' => array('label' => xg_text('OPTION_FROM'), 'options' => $this->sort_options, 'value' => $this->embedSelected)) : array()) + array(
        'postsSet' => array('label' => xg_text('OPTION_SHOW'), 'options' => $this->posts_options, 'value' => $this->embed->get('postsSet')))) ?>
        <?php
        if ((xg_count($this->posts) && $this->embed->get('postsSet') != 0)) {
        $this->renderPartial('fragment_blogposts_body', array('posts' => $this->posts, 'maxEmbedWidth' => $this->maxEmbedWidth, 'showCreateLink' => $this->showCreateLink,
                                                                     'feedUrl' => $this->feedUrl, 'archiveUrl' => $this->archiveUrl, 'showPromotionLinks' => $this->showPromotionLinks,
                                                                     'embed' => $this->embed, 'feedAutoDiscoveryTitle' => $this->embedTitle, 'hidePostDescription' => ($this->embed->get('displaySet') == 'titles') ));
        } else {
            $this->renderPartial('fragment_blogposts_empty', array('embed' => $this->embed));
        }
        ?>
</div>

