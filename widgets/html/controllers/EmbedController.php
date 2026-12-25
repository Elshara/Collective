<?php

XG_App::includeFileOnce('/lib/XG_Embed.php');

class Html_EmbedController extends XG_GroupEnabledController {
    public function action_embed1($args) { $this->renderEmbed($args['embed'], $args['maxEmbedWidth']); }
    public function action_embed2($args) { $this->renderEmbed($args['embed'], $args['maxEmbedWidth']); }
    public function action_embed3($args) { $this->renderEmbed($args['embed'], $args['maxEmbedWidth']); }
    private function renderEmbed($embed, $maxEmbedWidth) {
        W_Cache::getWidget('groups')->includeFileOnce('/lib/helpers/Groups_SecurityHelper.php');
        $this->userCanEdit = $embed->isOwnedByCurrentUser() || Groups_SecurityHelper::currentUserCanEditGroupEmbed($embed);
        $this->fixTitle($embed);
        $this->embed = $embed;
        $this->maxEmbedWidth = $maxEmbedWidth;
        $this->title = $this->embed->get('title');
        $this->html = $this->embed->get('html');
        $this->html_isempty = ($embed->get('html') == null);
        if (! $this->html && ! $this->userCanEdit) {
            $this->render('blank');
            return;
        }
        list($this->title, $this->displayHtml, $this->sourceHtml, $this->hasDefaultContent) = $this->getValues($embed, $maxEmbedWidth);
        $this->nameOfGroupOrNetwork = $this->nameOfGroupOrNetwork();
        if ($this->userCanEdit) {
            $this->maxLength = self::getMaxLength($this->_widget);
        }
        $this->render('embed');
    }

    public function action_setValues() {
        $html = (string) $_POST['html'];
        $maxLength = self::getMaxLength($this->_widget);
        if ($maxLength > 0 && strlen($html) > $maxLength) {
            $this->errorMessage = xg_text('TEXT_TOO_LONG');
            return;
        }
        $embed = XG_BoxHelper::save(array('title' => 'text'));
        // Only administrators can add scripts, e.g., of other websites
        $html = Collective_Html::clean($html, XG_SecurityHelper::userIsAdmin());
        $embed->set('html', self::limitConsecutiveLineBreaks($html, 10)); // BAZ-2604 [Jon Aquino 2008-03-03]
        XG_BoxHelper::finish($embed);
    }
    /**
     * Ensures that the maximum number of consecutive <br> tags is $n.
     *
     * @param $html string  the original HTML
     * @param $n integer  the maximum number of consecutive line breaks
     * @return string  the HTML with the consecutive <br> limit enforced
     */
    protected static function limitConsecutiveLineBreaks($html, $n) {
        $br = '(?:<br ?/?>\r?\n?)';
        return preg_replace('@(' . $br . '{' . $n . '})' . $br . '+@ui', '\1', $html);
    }

    /**
     * Returns the maximum multibyte string length allowed for the html.
     *
     * @param $widget W_Widget  the HTML widget
     * @return integer  the max length
     */
    protected static function getMaxLength($widget) {
        if (mb_strlen($widget->config['maxLength']) == 0) {
            $widget->config['maxLength'] = 500000;
            $widget->saveConfig();
        }
        return $widget->config['maxLength'];
    }

    /**
     * Returns the name of the current group or, if we are not in a group context,
     * the name of the network.
     *
     * @return string  the name of the current group or of the network
     */
    private function nameOfGroupOrNetwork() {
        return XG_GroupHelper::inGroupContext() ? XG_GroupHelper::currentGroup()->title : XN_Application::load()->name;
    }

    private function getValues($embed, $maxEmbedWidth) {
        $title = $embed->get('title');
        $html = $embed->get('html');
        $hasDefaultContent = false;
        $this->$maxEmbedWidth = $maxEmbedWidth;
        if (! $html) {
            $hasDefaultContent = true;
        }
        $html = self::cleanScripts($html);
        $html = str_replace('//<![CDATA[','',$html);
        $html = str_replace('//]]>','',$html);
        $resizedHtml = xg_resize_embeds($html, $maxEmbedWidth);
        return array($title, $resizedHtml, $html, $hasDefaultContent);
    }

    public function action_error() {
        $this->render('blank');
    }

    /**
    * Strips <br /> tags inserted inside script tags, since this breaks things. BAZ-2989
    * this is being called on getValues; consider calling during setValues for greater efficiency.
    */
    private function cleanScripts($html) {
        $scripts = explode('//<![CDATA[', $html);
        if (count($scripts) > 1) {
            // loop through
            for ($i = 1; $i <= count($scripts); $i++) {
                $scriptEnd = explode('//]]>',$scripts[$i]);
                if (count($scriptEnd) == 2) {
                    $scriptEnd[0] = str_replace('<br />','',$scriptEnd[0]);
                    $scripts[$i] = implode('//]]>',$scriptEnd);
                }
            }
            // reassemble
            return implode('//<![CDATA[', $scripts);
        } else {
            return $html;
        }
    }

    /**
     * Fixes BAZ-2253.
     *
     * @param XG_Embed  the embed to fix, if necessary
     */
    private function fixTitle($embed) {
        if ($embed->get('title') == xg_html('YOUR_X_BOX')) { $embed->set('title', ''); }
    }

}
