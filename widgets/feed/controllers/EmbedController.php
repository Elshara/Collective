<?php
/** The RSS boxes, which show the entries of a feed of another website. */
class Feed_EmbedController extends W_Controller {

    protected function _before() {
        $this->_widget->includeFileOnce('/lib/helpers/Feed_FeedHelper.php');
    }

    public function action_embed1($args) { $this->renderEmbed($args['embed'], $args['maxEmbedWidth']); }
    public function action_embed2($args) { $this->renderEmbed($args['embed'], $args['maxEmbedWidth']); }
    public function action_embed3($args) { $this->renderEmbed($args['embed'], $args['maxEmbedWidth']); }

    private function renderEmbed($embed, $maxEmbedWidth) {
        $this->embed = $embed;
        $this->canEdit = XG_BoxHelper::canEdit($embed);
        $this->feedUrl = (string) $embed->get('feedUrl');
        $this->itemCount = $embed->get('itemCount') === null ? 5 : (int) $embed->get('itemCount');
        if (($this->feedUrl === '' || ! $this->itemCount) && ! $this->canEdit) {
            $this->render('blank');
            return;
        }
        $this->showDescriptions = $embed->get('showDescriptions') !== '0';
        $this->maxEmbedWidth = $maxEmbedWidth;
        $this->feed = $this->itemCount ? Feed_FeedHelper::get($this->feedUrl) : null;
        $this->title = $embed->get('title') ?: (($this->feed['title'] ?? '') ?: $this->_widget->title);
        $this->render('embed');
    }

    public function action_setValues() {
        $embed = XG_BoxHelper::save(array('title' => 'text', 'feedUrl' => 'url', 'showDescriptions' => array('0', '1'), 'itemCount' => 'count'));
        // The person sees at once whether it is the right address
        if ($embed->get('feedUrl')) { Feed_FeedHelper::read($embed->get('feedUrl')); }
    }

    public function action_error() {
        $this->render('blank');
    }
}
