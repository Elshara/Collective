<?php
namespace Collective;

return ['title' => 'Search engines and assistants', 'icon' => 'search', 'order' => 40, 'show' => static function (Person $person): ?Html {
    if (Network::isClosed()) { return null; }
    $origin = Request::origin();
    $row = static fn (string $address, string $about) => Html::li(['class' => 'line'], Icon::show('file-text'), Html::div(['class' => 'grow'], Html::a($address, ['href' => $address]), Html::div($about, ['class' => 'muted'])));
    return Html::join([Html::ul(['class' => 'lines'], $row('/sitemap.xml', t('All public pages, for search engines')), Setting::get('crawlers') === 'none' ? null : $row('/llms.txt', t('An overview in Markdown, for AI assistants')), $row('/robots.txt', t('What robots may read'))),
        in_array('administrator', $person->rank(), true) ? Html::p(['class' => 'note'], Icon::show('sliders'), t('Register {address} once at Google Search Console and Bing Webmaster Tools. Then you also see there with which words people find the network.', ['address' => "$origin/sitemap.xml"]), ' ', Html::a(t('Enter their codes'), ['href' => '/do/configure?page=connections&step=verification&_alone=1', 'data-does' => 'ask'])) : null]);
}];
