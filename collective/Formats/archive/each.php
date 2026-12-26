<?php
namespace Collective;

/**
 * Writes one thing to three places: the page of its kind, the table of its kind, and the complete data. Pictures and files
 * come along; links to other things in the package stay inside of it.
 *
 *     $a = make('article', ['title' => 'A', 'text' => '<p>x</p>'], ada()); $b = make('post', ['text' => '<p>See <a href="' . $a->url() . '">A</a></p>'], ada());
 *     $archive = new Archive(Export::begin(ada(), ['what' => 'mine'], 'archive')->work(5)->written(), 'x.zip');
 *     str_contains($archive->text('posts.html'), '<a href="articles.html#thing-' . $a->id . '">A</a>')  →  true
 *     [str_contains($archive->text('tables/articles.csv'), 'A'), json_decode($archive->text('collective.json'))->things[1]->title]  →  [true, 'A']
 */
return function (Export $export, Thing $thing, array $about): bool {
    [$html, $csv, $json] = [Formats::get('html'), Formats::get('csv'), Formats::get('json')];
    $page = Export::page($thing->word());
    if (! isset($export->grows['collective.json'])) { $export->add('collective.json', $export->local($json->begin($about))); }
    $export->add('collective.json', $export->local($json->item($thing, $about)));
    if (! isset($export->grows["$page.html"])) {
        $export->add("$page.html", $html->begin(['title' => t((string) $thing->word()->plural), 'about' => $about['title'], 'style' => 'style.css', 'back' => $about['title']] + $about));
        $export->add("tables/$page.csv", $csv->begin(['kinds' => [$thing->kind]] + $about));
    }
    $text = $html->item($thing, $about);
    $export->add("$page.html", $export->local($export->links($text, static fn (Thing $other) => Export::page($other->word()) . ".html#thing-$other->id")));
    $export->add("tables/$page.csv", $csv->item($thing, ['kinds' => [$thing->kind]] + $about));
    // How many there are of each kind, for the first page
    $export->add('.kinds', "$thing->kind\n");
    return true;
};
