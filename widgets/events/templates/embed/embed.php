<?php
/*  $Id: $
 *
 *  Displays embed module
 *
 *  Parameters:
 *  	$this->isOwner
 *		$this->form			XG_Form
 *		$this->columns		int			the number of columns
 *		$this->profileName	string		screenName of the profile module owner. NULL for homepage module
 *		$this->setValuesUrl	string
 *		$this->hasEvents	bool		Use has events
 *		$this->events		XG_PagingList<Event>
 *		$this->calendar		hash<yyyy-mm:days>
 *		$this->settings		hash
 *		$this->viewAllUrl
 *      $this->embed       XG_Embed   stores the module data
 */
if (! $this->hasEvents && (! $this->isOwner || $this->profileName)) { return; } // the page of a member shows nothing if there are no events
$isMine = $this->profileName && $this->profileName === XN_Profile::current()->screenName;
echo XG_BoxHelper::start($this->embed, 'module_events', $isMine ? xg_html('MY_EVENTS') : ($this->profileName ? xg_html('USER_EVENTS', xnhtmlentities(xg_username($this->profileName))) : xg_html('EVENTS')),
        $this->_buildUrl('embed', 'setValues', array('id' => $this->embed->getLocator())), array(
        'display' => array('label' => xg_text('OPTION_DISPLAY'), 'options' => array('list' => xg_text('LIST_VIEW'), 'calendar' => xg_text('CALENDAR'), 'detail' => xg_text('DETAIL_VIEW')), 'value' => $this->settings['display']),
        'from' => array('label' => xg_text('OPTION_FROM'), 'value' => $this->settings['from'],
                'options' => $this->profileName ? array('attending' => xg_text('I_AM_ATTENDING'), 'all' => xg_text('ALL_MY_EVENTS')) : array('upcoming' => xg_text('UPCOMING_EVENTS'), 'featured' => xg_text('FEATURED_EVENTS'))),
        'count' => array('label' => xg_text('OPTION_SHOW'), 'options' => XG_BoxHelper::counts(0, 2, 4, 6, 8, 10), 'value' => $this->settings['count']))) ?>
    <?php $this->renderPartial('fragment_block','embed', array(
        'events'	=> $this->events,
        'settings'	=> $this->settings,
        'calendar'	=> $this->calendar,
        'columns' 	=> $this->columns,
        'viewAllUrl'=> $this->viewAllUrl,
        'profileName'=> $this->profileName,
        'embed'      => $this->embed,
    ));?>
</div>
