<?php
XG_App::includeFileOnce('/lib/XG_Layout.php');
/**
 * Dispatches requests pertaining to "embeds", which are reusable components.
 */
class Notes_EmbedController extends W_Controller {

    /**
     * Displays a module that spans 1 column.
     *
     * @param $args array  Contains the object that stores the module data ('embed' => XG_Embed)
     */
    public function action_embed1($args) { $this->renderEmbed($args['embed'], 1); }

    /**
     * Displays a module that spans 2 columns.
     *
     * @param $args array  Contains the object that stores the module data ('embed' => XG_Embed)
     */
    public function action_embed2($args) { $this->renderEmbed($args['embed'], 2); }

    /** Saves the settings of the box; see XG_BoxHelper. */
    public function action_setValues() {
        XG_BoxHelper::save(array('display' => array('details', 'titles', 'note'), 'from' => array('updated', 'created', 'featured'), 'title' => 'text', 'count' => 'count'));
    }
//** Implementation
    /**
     * Displays a module that spans the given number of columns. Settings:
     * 		HOMEPAGE
     * 			display		details(default) | titles | note
     * 			if (display == note)
     * 				title		Title of the note to display
     * 			else
     *				from		featured | updated(default) | created
     *				count		int(default=10)
     * 		PROFILE
     * 			display		details(default) | titles
     * 			count		int (default=0)
     *
     * @param $embed XG_Embed  Stores the module data.
     * @param $columnCount integer  The number of columns that the module will span
     */
    protected function renderEmbed($embed, $columnCount) {
        $this->embed = $embed;
        $this->columns  = $columnCount;

        if ($this->isHomepage = ($embed->getType() == 'homepage')) {
            $this->settings = array('display' => 'details', 'title' => '', 'from' => 'updated', 'count' => 10,);
        } else {
            $this->settings = array('display' => 'details', 'count' => 0,);
        }

        foreach (array('display','title','from','count') as $k) {
            if (mb_strlen($v = $embed->get($k))) { $this->settings[$k] = $v; }
        }

        $this->_fetchData($embed);

        $this->isOwner = $embed->isOwnedByCurrentUser();
        $this->render('embed');
    }

    /**
     * Initializes instance variables, according to the current settings:
     * 		content
     * 		hasContent
     */
    protected function _fetchData($embed) {
        if ($this->isHomepage) {
            if ($this->settings['display'] == 'note') {	// content of the single note
                if ($note = Note::byKey($this->settings['title'])) {
                    $this->content = $note;
                    $this->hasContent = true;
                } else {
					$this->content = NULL;
                    $this->hasContent = false;
                }
            } elseif (!$this->settings['count']) { // module is disabled
                $this->content = NULL;
                $this->hasContent = false;
                // nothing to do.
            } elseif ($this->settings['from'] == 'featured')  { // list of featured notes
                $this->content = Note::getFeaturedNotes($this->settings['count'], NULL, true);
                $this->hasContent = (bool)xg_count($this->content);
                $this->viewAllUrl = Notes_UrlHelper::url('allNotes');
            } else { // list of recent notes
                $this->content = Note::getAllNotes($this->settings['count'], $this->settings['from'] == 'created' ? 'created' : 'updated', true);
                $this->hasContent = (bool)xg_count($this->content);
                $this->viewAllUrl = Notes_UrlHelper::url('allNotes');
            }

        } else { // profile notes
			// do nothing.
        }
        return;
    }
}
?>
