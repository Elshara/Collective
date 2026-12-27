<?php
namespace Collective;

/** Stories as a row of faces: one for each person. With scripts they open one after the other and fill the screen. */
return ['title' => 'Stories', 'icon' => 'circle-dashed', 'about' => 'A row of faces that open and fill the screen', 'order' => 15, 'for' => ['story'],
    'show' => static function (array $ideas, View $view): Html {
        $people = [];
        foreach (array_reverse($ideas, true) as $idea) { $people[$idea->person][] = $idea; }
        $facts = static function (Idea $story): array {
            $file = File::list($story->file)[0] ?? null;
            $isVideo = str_starts_with((string) ($file['type'] ?? ''), 'video/');
            return array_filter(['address' => $story->url(), 'picture' => $file && ! $isVideo ? File::resized($file['url'], 1200) : null, 'video' => $isVideo ? $file['url'] : null, 'alt' => $file['alt'] ?? null, 'text' => (string) $story->text, 'colour' => $story->colour, 'when' => Time::ago($story->published)]);
        };
        return Html::div(['class' => 'story-row', 'data-does' => 'stories', 'data-items' => true], array_map(static fn ($stories) => Html::a(['href' => $stories[0]->url(), 'data-stories' => json_encode(array_map($facts, $stories), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)], Idea::avatar($stories[0]->author(), '', false), Html::span($stories[0]->author()->title)), array_values(array_reverse($people, true))));
    }];
