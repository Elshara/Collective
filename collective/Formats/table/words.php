<?php
namespace Collective;

/**
 * Returns which titles of columns stand for which field: title in small letters => name of the field.
 *
 *     $words = Formats::get('table')->words('event');
 *     [$words['subject'], $words['author'], $words['starts'], $words['places']]  →  ['title', 'person.name', 'time.from', 'seats']
 */
return function (string $kind, string ...$others): array {
    $words = ['id' => 'id number nr no key', 'url' => 'url link address permalink', 'title' => 'title name headline subject heading titel betreff überschrift titre título titolo nom nombre', 'text' => 'text body content description message caption details notes inhalt beschreibung contenu texte contenido descripción',
        'summary' => 'summary excerpt abstract subtitle teaser', 'tags' => 'tags tag keywords categories category labels topics topic schlagwörter kategorie kategorien étiquettes etiquetas', 'published' => 'date published posted created time timestamp datum erstellt publishedat createdat created_at published_at postdate post_date fecha',
        'person.name' => 'author by person user username creator owner autor auteur', 'person.email' => 'authoremail author_email useremail', 'email' => 'email mail', 'state' => 'status state', 'language' => 'language lang locale sprache langue', 'place' => 'space group community forum channel board', 'inside' => 'inside album folder playlist', 'more.position' => 'position order rank', 'cover' => 'cover image picture photo thumbnail imageurl image_url bild foto photo_url', 'files' => 'files attachments attachment media', 'kind' => 'kind posttype', 'about' => 'about parent inreplyto'];
    if ($kind === 'person') { $words = ['title' => 'name fullname displayname display_name full_name', 'name' => 'username user login screenname nickname handle', 'values.avatar' => 'avatar picture photo', 'text' => 'about bio biography'] + $words; unset($words['person.name']); }
    if ($kind === 'event') { $words = ['time.from' => 'start starts startdate start_date from begin beginn when date datum', 'time.to' => 'end ends enddate end_date to until ende', 'spot.address' => 'location address place venue ort where'] + $words; }
    $known = [];
    $plain = static fn (string $title) => trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($title)));
    $fields = array_merge(...array_map(static fn ($one) => Field::asked($one), array_reverse([$kind, ...$others])));
    foreach ($fields as $name => $field) { $known[$plain($name)] ??= $name; foreach (array_keys((array) ($field->type()->parts ?? [])) as $part) { $known[$plain("$name $part")] ??= "$name.$part"; } }
    foreach ($fields as $name => $field) { foreach ([$field->title, t((string) $field->title)] as $title) { $known[$plain((string) $title)] ??= $name; } }
    foreach ($words as $field => $list) { foreach (explode(' ', $list) as $word) { $known[$word] ??= $field; } }
    foreach ($words as $field => $list) { foreach (explode(' ', $list) as $word) { if (str_contains($field, '.') && ! isset(Field::asked($kind)[$word])) { $known[$word] = $field; } } }
    return $known;
};
