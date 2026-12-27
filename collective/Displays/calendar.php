<?php
namespace Collective;

/** A month with its days. */
return ['title' => 'Calendar', 'icon' => 'calendar', 'about' => 'A month with its days', 'order' => 11, 'needs' => ['span'], 'arranges' => true,
    'show' => static function (array $ideas, View $view): Html {
        $month = is_string($view->chosen['month'] ?? null) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $view->chosen['month']) ? $view->chosen['month'] : Time::date(time(), 'Y-m');
        $first = new \DateTimeImmutable("$month-01", Time::zone());
        $start = $first->modify('-' . ((int) $first->format('N') - 1) . ' days');
        $end = $start->modify('+42 days');
        $days = [];
        $find = new Find(['where' => [...($view->find->view['where'] ?? []), ['time', 'more', $start->getTimestamp() - 1], ['time', 'less', $end->getTimestamp()]], 'sort' => 'field:time'] + $view->find->view, $view->person);
        foreach ($find->ideas(400) as $idea) { if (isset($idea->time['from'])) { $days[Time::date((int) $idea->time['from'], 'Y-m-d')][] = $idea; } }
        $today = Time::date(time(), 'Y-m-d');
        $weeks = [];
        for ($n = 0; $n < 42; $n++) {
            $day = $start->modify("+$n days");
            $key = $day->format('Y-m-d');
            if ($n % 7 === 0 && $n >= 28 && $day->format('Y-m') !== $month) { break; }
            $weeks[intdiv($n, 7)][] = Html::td(['class' => ['cal-day', $day->format('Y-m') === $month ? '' : 'cal-other', $key === $today ? 'cal-today' : '']], Html::time($day->format('j'), ['datetime' => $key]), array_map(static fn ($idea) => Html::a($idea->headline(60), ['href' => $idea->url(), 'title' => Time::date((int) $idea->time['from'])]), $days[$key] ?? []));
        }
        $names = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        return Html::div(['class' => 'card calendar'], Html::div(['class' => 'row'], Html::h2(Time::date($first->getTimestamp(), 'F Y'), ['class' => 'grow']), Html::a(['href' => $view->address(['month' => $first->modify('-1 month')->format('Y-m')]), 'class' => 'button plain round', 'aria-label' => t('Month before')], Icon::show('chevron-left')), Html::a(t('Today'), ['href' => $view->address(['month' => null]), 'class' => 'button plain small-button']), Html::a(['href' => $view->address(['month' => $first->modify('+1 month')->format('Y-m')]), 'class' => 'button plain round', 'aria-label' => t('Month after')], Icon::show('chevron-right'))),
            Html::table(Html::thead(Html::tr(array_map(static fn ($name) => Html::th(Html::abbr(mb_substr(t($name), 0, 2), ['title' => t($name)]), ['scope' => 'col']), $names))), Html::tbody(array_map(static fn ($week) => Html::tr($week), $weeks))));
    }];
