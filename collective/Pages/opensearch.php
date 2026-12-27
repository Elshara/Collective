<?php
namespace Collective;

/** Tells browsers how to search the network from their address field, with suggestions while somebody types. */
return ['title' => 'Search in the browser', 'isData' => true, 'open' => true, 'keep' => 86400, 'type' => 'application/opensearchdescription+xml; charset=utf-8', 'show' => static function (Page $page): string {
    $x = Format::named('xml');
    $origin = Request::origin();
    $name = (string) Setting::get('name');
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $x('OpenSearchDescription', [
        $x('ShortName', mb_strimwidth($name, 0, 16, '')), $x('LongName', mb_strimwidth($name, 0, 48, '…')), $x('Description', mb_strimwidth((string) Setting::get('description') ?: t('Search in {network}', ['network' => $name]), 0, 1024, '…')), $x('InputEncoding', 'UTF-8'), $x('OutputEncoding', 'UTF-8'),
        $x('Image', "$origin/icon?size=16", ['width' => 16, 'height' => 16, 'type' => 'image/png']), $x('Image', "$origin/icon?size=64", ['width' => 64, 'height' => 64, 'type' => 'image/png']),
        $x('Url', null, ['type' => 'text/html', 'method' => 'get', 'template' => "$origin/search?words={searchTerms}"]), $x('Url', null, ['type' => 'application/x-suggestions+json', 'template' => "$origin/part/suggest/search?words={searchTerms}"]),
        $x('Url', null, ['type' => 'application/atom+xml', 'template' => "$origin/search/feed?words={searchTerms}"]), $x('Url', null, ['type' => 'application/opensearchdescription+xml', 'rel' => 'self', 'template' => "$origin/opensearch"])], ['xmlns' => 'http://a9.com/-/spec/opensearch/1.1/']);
}];
