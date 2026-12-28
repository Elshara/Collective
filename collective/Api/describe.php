<?php
namespace Collective;

/**
 * Describes everything that the present key can do: as OpenAPI, which programs and tools understand, or in plain words
 * (?as=text). It is made from the same facts as the forms and lists, so it knows kinds and fields that people have added.
 *
 *     Person::current(ada()); Pass::current(Pass::opened(Pass::make(ada(), 'x', ['can' => 'some', 'actions' => ['publish', 'like'], 'kinds' => ['photo', 'post']])));
 *     $api = Api::describe(Page::find('/api'));
 *     [$api['openapi'], $api['servers'][0]['url'], isset($api['paths']['/photos']), isset($api['paths']['/events'])]  →  ['3.1.0', 'https://network.example/api', true, false]
 *     [isset($api['paths']['/do/like']), isset($api['paths']['/do/edit']), isset($api['paths']['/do/undo']), isset($api['paths']['/files'])]  →  [true, false, true, true]
 *     count($api['paths']['/do/publish']['post']['requestBody']['content']['application/json']['schema']['oneOf'])  →  2
 *     Pass::current(false); Person::current(Person::guest()); Setting::set('privacy', 'chosen'); make('photo', ['audience' => 'everyone'], ada());
 *     array_keys(Api::describe(Page::find('/api'))['paths'])  →  ['/photos', '/people', '/{idea}']
 *     Pass::current(Pass::opened(Pass::make(ada(), 'x', ['can' => 'some', 'actions' => ['publish', 'like'], 'kinds' => ['photo', 'post']]))); $_GET = ['as' => 'text'];
 *     str_contains(Api::describe(Page::find('/api')), 'It may read, and do this: Publish, Like.')  →  true
 */
return function (Page $page): array|string {
    $person = Person::current();
    $pass = Pass::current();
    $origin = Request::origin();
    // Without a key, there is what visitors can open
    $kinds = array_filter(Kind::offered() + ['person' => Kinds::get('person'), 'tag' => Kinds::get('tag')], static fn ($kind) => $pass ? ! $pass->kinds || in_array($kind->name, $pass->kinds, true) : $person->id || Kind::isOpen($kind));
    $lists = array_column(array_map(static fn ($kind) => [$kind->address, $kind], $kinds), 1, 0);
    $actions = $pass ? array_filter(Command::possible($person), static fn ($action) => $pass->refusal($action) === '' || $pass->can !== 'read' && $action->on === 'kind') : [];
    $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
    if (($_GET['as'] ?? '') === 'text' || ! isset($_GET['as']) && ! str_contains($accept, 'json') && preg_match('~text/(?:html|plain)~', $accept)) {
        $page->type = 'text/plain; charset=utf-8';
        return Api::told($pass, $lists, $actions);
    }
    $answer = static fn (string $about) => ['200' => ['description' => $about, 'content' => ['application/json' => []]], '4XX' => ['$ref' => '#/components/responses/no']];
    $forms = array_keys(array_filter(Formats::all(), static fn ($format) => array_intersect(['export', 'feed'], (array) $format->for)));
    $paths = [];
    foreach ($lists as $address => $kind) {
        $view = Page::find("/$address")?->view();
        if (! $view) { continue; }
        $ask = [];
        foreach ($view->fields() as $name => $field) { $ask[] = ['name' => $name, 'in' => 'query', 'description' => t((string) $field->title), 'schema' => ['type' => 'string']]; }
        $ask[] = ['name' => 'sort', 'in' => 'query', 'description' => t('Order'), 'schema' => ['type' => 'string', 'enum' => array_map('strval', array_keys($view->sorts()))]];
        $paths["/$address"]['get'] = ['summary' => $kind->called('Section'), 'tags' => [t('Read')], 'parameters' => [['$ref' => '#/components/parameters/words'], ...$ask, ['$ref' => '#/components/parameters/size'], ['$ref' => '#/components/parameters/page'], ['$ref' => '#/components/parameters/as']], 'responses' => $answer(t('A list: “count” ideas on “pages” pages, and those of this page in “ideas”'))];
    }
    $paths['/{idea}']['get'] = ['summary' => t('One idea, by its number'), 'tags' => [t('Read')], 'parameters' => [['name' => 'idea', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']], ['$ref' => '#/components/parameters/as']], 'responses' => $answer(t('The idea, and where the list of what belongs to it is'))];
    if ($person->id || Page::find('/search')->isOpen()) { $paths['/search']['get'] = ['summary' => t('Search'), 'tags' => [t('Read')], 'parameters' => [['$ref' => '#/components/parameters/words'], ['$ref' => '#/components/parameters/page'], ['$ref' => '#/components/parameters/as']], 'responses' => $answer(t('What has been found'))]; }
    if ($actions) { $paths['/files']['post'] = ['summary' => t('Send a file; actions take its number'), 'tags' => [t('Do')], 'parameters' => [['name' => 'name', 'in' => 'query', 'schema' => ['type' => 'string'], 'description' => t('Name of the file, if it is sent alone')]], 'requestBody' => ['content' => ['multipart/form-data' => ['schema' => ['type' => 'object', 'properties' => ['file' => ['type' => 'string', 'format' => 'binary']]]], 'application/octet-stream' => (object) []]], 'responses' => $answer(t('The files with their numbers'))]; }
    foreach ($actions as $name => $action) {
        if ($action->on === 'kind') {
            $asks = ['oneOf' => array_values(array_map(static fn ($kind) => ['title' => $kind->called('One')] + Api::explain($name, ['kind' => $kind->name])['asks'], array_filter($kinds, static fn ($kind) => $person->may($name, $kind->name) && ! in_array($kind->name, ['person', 'tag'], true))))];
            if (! $asks['oneOf']) { continue; }
            $says = ['title' => $action->called('Do'), 'about' => t((string) $action->about)];
        } else { $says = Api::explain($name, []); $asks = $says['asks']; }
        if (! $asks) { continue; }
        if (isset($asks['properties'])) { $asks['properties'] = (object) $asks['properties']; }
        $paths["/do/$name"]['post'] = array_filter(['summary' => $says['title'], 'description' => $says['about'], 'tags' => [t('Do')], 'operationId' => $name]) + ['requestBody' => ['content' => ['application/json' => ['schema' => $asks]]], 'responses' => $answer(t('What has become of it'))];
    }
    $words = static fn (string $name, string $about, array $schema = ['type' => 'string']) => ['name' => $name, 'in' => 'query', 'description' => $about, 'schema' => $schema];
    return ['openapi' => '3.1.0',
        'info' => ['title' => (string) Setting::get('name'), 'version' => COLLECTIVE_VERSION, 'description' => Api::told($pass, $lists, $actions)],
        'servers' => [['url' => "$origin/api"]], 'security' => [['key' => []], ['header' => []]], 'paths' => $paths,
        'components' => [
            'securitySchemes' => ['key' => ['type' => 'http', 'scheme' => 'bearer'], 'header' => ['type' => 'apiKey', 'in' => 'header', 'name' => 'X-API-Key']],
            'parameters' => ['words' => $words('words', t('Words that it contains')), 'size' => $words('size', t('How many at once'), ['type' => 'integer', 'maximum' => 200]), 'page' => $words('page', t('The next ones'), ['type' => 'integer']), 'as' => $words('as', t('In another form'), ['type' => 'string', 'enum' => ['json', 'numbers', ...array_values(array_diff($forms, ['json']))]])],
            'responses' => ['no' => ['description' => t('It was refused, and “message” says why'), 'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => ['ok' => ['type' => 'boolean'], 'message' => ['type' => 'string'], 'problems' => ['type' => 'object', 'description' => t('What is wrong, by question')]]]]]]],
        ]];
};
