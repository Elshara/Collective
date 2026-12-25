<?php
/*  $Id: $
 *
 *  Displays embed module
 *
 *  Parameters:
 *
 *		$this->isHomepage
 *  	$this->isOwner
 *			$this->form			XG_Form
 *			$this->columns		int			the number of columns
 *			$this->setValuesUrl	string
 *			$this->settings		hash
 *
 *		$this->hasContent	bool
 *		$this->content		Note|XG_PagingList<Note>
 *		$this->viewAllUrl	string
 */
if (! $this->hasContent && ! $this->isOwner) { return; }
echo XG_BoxHelper::start($this->embed, 'module_notes', xg_html('NOTES'), $this->_buildUrl('embed', 'setValues', array('id' => $this->embed->getLocator())), array(
        'display' => array('label' => xg_text('OPTION_DISPLAY'), 'value' => $this->settings['display'],
                'options' => array('details' => xg_text('DETAIL_VIEW'), 'titles' => xg_text('TITLES_ONLY')) + ($this->isHomepage ? array('note' => xg_text('SINGLE_NOTE')) : array())),
        ) + ($this->isHomepage ? array(
        'from' => array('label' => xg_text('OPTION_FROM'), 'options' => array('updated' => xg_text('RECENTLY_UPDATED'), 'created' => xg_text('RECENTLY_ADDED'), 'featured' => xg_text('FEATURED_NOTES')), 'value' => $this->settings['from']),
        'title' => array('label' => xg_text('TITLE_OF_SINGLE_NOTE'), 'value' => $this->settings['title'])) : array()) + array(
        'count' => array('label' => xg_text('OPTION_SHOW'), 'options' => XG_BoxHelper::counts(0, 1, 2, 3, 4, 5, 10, 20), 'value' => $this->settings['count']))) ?>
    <?php $this->renderPartial('fragment_block','embed', array(
        'content'	=> $this->content,
        'settings'	=> $this->settings,
        'columns' 	=> $this->columns,
        'viewAllUrl'=> $this->viewAllUrl,
    ));?>
</div>
