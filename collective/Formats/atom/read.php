<?php
namespace Collective;

/**
 * Reads the entries of an Atom feed. Copies of blogs at Blogger contain pages, comments and drafts as well, feeds of video
 * channels the addresses of the videos.
 *
 *     $feed = '<feed xmlns="http://www.w3.org/2005/Atom" xmlns:thr="http://purl.org/syndication/thread/1.0" xmlns:app="http://purl.org/atom/app#"><entry><id>tag:1</id><title>A</title><link rel="alternate" href="https://x.example/a"/><published>2019-05-01T10:00:00Z</published><content type="html">&lt;p&gt;Long&lt;/p&gt;</content><author><name>Ada</name></author><category scheme="http://www.blogger.com/atom/ns#" term="Roses"/><category scheme="http://schemas.google.com/g/2005#kind" term="http://schemas.google.com/blogger/2008/kind#post"/><app:control><app:draft>yes</app:draft></app:control></entry>';
 *     $feed .= '<entry><id>tag:2</id><title>Nice</title><content>Nice one</content><thr:in-reply-to ref="tag:1"/><category scheme="http://schemas.google.com/g/2005#kind" term="http://schemas.google.com/blogger/2008/kind#comment"/></entry><entry><id>tag:3</id><category scheme="http://schemas.google.com/g/2005#kind" term="http://schemas.google.com/blogger/2008/kind#settings"/></entry></feed>';
 *     [$one, $two] = iterator_to_array(Formats::get('atom')->read(file_called($feed, 'blog.xml')), false);
 *     [$one['kind'], $one['title'], $one['text'], $one['url'], $one['tags'], $one['state'], $one['published']]  →  ['article', 'A', '<p>Long</p>', 'https://x.example/a', ['Roses'], 'draft', 1556704800]
 *     [$two['kind'], $two['about'], $two['text']]  →  ['comment', 'tag:1', 'Nice one']
 */
return function (Archive $files): \Generator {
    foreach ($files->names('/\.(atom|xml)$/i') ?: $files->names() as $name) {
        foreach (Xml::items($files->take($name), ['entry']) as $one) {
            $atom = $one->children('http://www.w3.org/2005/Atom');
            $blog = $one->children('http://schemas.google.com/blogger/2018');
            $sort = strtolower((string) $blog->type);
            $tags = [];
            foreach ($atom->category as $category) {
                $term = (string) $category->attributes()['term'];
                if (str_contains($term, 'blogger/2008/kind#')) { $sort = substr($term, strrpos($term, '#') + 1); } elseif ($term !== '') { $tags[] = (string) $category->attributes()['label'] ?: $term; }
            }
            if (in_array($sort, ['settings', 'template'], true) || (string) $blog->status === 'SOFT_TRASHED') { continue; }
            $url = '';
            $list = [];
            foreach ($atom->link as $link) {
                $has = $link->attributes();
                if ((string) $has['rel'] === 'alternate' || (string) $has['rel'] === '') { $url = $url ?: (string) $has['href']; }
                if ((string) $has['rel'] === 'enclosure') { $list[] = ['source' => (string) $has['href'], 'type' => (string) $has['type']]; }
            }
            // Text of the type "xhtml" is an element, any other one a text
            $text = (string) $atom->content->attributes()['type'] === 'xhtml' ? preg_replace('~^<[^>]*>|</[^>]*>$~', '', trim((string) $atom->content->children('http://www.w3.org/1999/xhtml')->asXML())) : (string) $atom->content;
            $short = (string) $atom->summary;
            $video = (string) $one->children('http://www.youtube.com/xml/schemas/2015')->videoId;
            $media = $one->children('http://search.yahoo.com/mrss/')->group;
            $isDraft = (string) $one->children('http://purl.org/atom/app#')->control->draft === 'yes' || (string) $blog->status === 'DRAFT';
            $about = (string) $one->children('http://purl.org/syndication/thread/1.0')->{'in-reply-to'}->attributes()['ref'] ?: (string) $blog->parent;
            yield ['id' => (string) $atom->id ?: $url, 'url' => $url, 'kind' => $video !== '' ? 'video' : ($sort === 'comment' ? 'comment' : ($sort === 'page' ? 'page' : 'article')), 'title' => $sort === 'comment' ? '' : trim(html_entity_decode(strip_tags((string) $atom->title), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
                'text' => $video !== '' ? Text::paragraphs((string) $media->children('http://search.yahoo.com/mrss/')->description) : ($text !== '' ? $text : $short), 'summary' => $text !== '' ? Text::plain($short) : '', 'tags' => $tags, 'published' => strtotime((string) $atom->published ?: (string) $atom->updated) ?: null,
                'state' => $isDraft ? 'draft' : 'public', 'about' => $sort === 'comment' ? $about : null, 'person' => (string) $atom->author->name === '' ? null : array_filter(['title' => (string) $atom->author->name, 'url' => (string) $atom->author->uri]), 'files' => $list, 'values' => $video === '' ? [] : ['from' => 'web', 'embed' => "https://www.youtube.com/watch?v=$video"]];
        }
    }
};
