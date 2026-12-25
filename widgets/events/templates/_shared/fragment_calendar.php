<?php
/**
 *  Renders one month of the calendar, with links to the months before and after it.
 *
 *  Parameters:
 *		$calendar		hash<yyyy-mm:<day=>count>>; the first month is shown unless the visitor has chosen another one
 *		$showUser		string				If non-empty, specifies screenName of user instead of widget-wide
 *		$embed			bool				If true, do not display some CSS
 */
$embed = $embed ?? false;
$showUser = $showUser ?? '';
list($min, $max) = array_map(array('XG_DateHelper', 'strToYm'), $showUser ? EventAttendee::getMinMaxEventDates($showUser) : EventWidget::getMinMaxEventDates());
$months = array_keys((array) $calendar);
sort($months);
$month = $months ? $months[0] : xg_date('Y-m');
$isChosen = is_string($_GET['calendar']) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_GET['calendar']);
if ($isChosen && XG_DateHelper::strToYm($_GET['calendar']) >= $min && XG_DateHelper::strToYm($_GET['calendar']) <= $max) { $month = $_GET['calendar']; }
if (! $calendar[$month]) { $calendar = $showUser ? EventAttendee::getCalendar($showUser, $month, $month) : EventCalendar::getCalendar($month, $month); }
$number = XG_DateHelper::strToYm($month);
$link = function($number, $class, $labelHtml) {
    echo '<a class="', $class, '" rel="nofollow" data-update="calendar" href="', xnhtmlentities(XG_HttpHelper::addParameter(XG_HttpHelper::currentUrl(), 'calendar', XG_DateHelper::ymToStr($number))), '">', $labelHtml, '</a>';
};
?>
<div class="calendarWrap" data-part="calendar">
    <?php $this->renderPartial('fragment_calendarMonth', '_shared', array('month' => $month, 'days' => $calendar[$month], 'embed' => $embed, 'user' => $showUser)); ?>
    <?php if ($number > $min || $number < $max) { ?>
        <p class="xg_calendar_months">
            <?php
            if ($number > $min) { $link($number - 1, 'left', xg_html('LAST_MONTH')); }
            if ($number < $max) { $link($number + 1, 'right', xg_html('NEXT_MONTH')); } ?>
        </p>
    <?php } ?>
</div>
