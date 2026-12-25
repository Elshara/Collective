# How Collective is built

This page explains the new part of Collective, in the folder `collective/`. You do not need to be a programmer to
follow the first half. The second half is for people who want to add to it.

## Four ideas

**1. Everything is a thing.** A post, a photo, a comment, a person, a space, a tag, a saved list, an automation, even a
kind of content that you have designed yourself: they are all *things*. A thing has a kind, an author, a place where it
belongs, people who may see it, and values for its fields. Whatever works for one thing works for all of them: finding,
sorting, sharing, moving, copying, commenting, permissions, history, import and export.

**2. Things are connected by links.** Ada *follows* Ben. Ben *likes* a photo. The photo is *in* an album. The album is
*tagged* "roses". A link has a direction, a relation and sometimes a value (which reaction, which role, which place in
the order). That is how the network knows what somebody has and hasn't done with something.

**3. Pages show, actions change.** A page never changes anything. Everything that changes something is an *action*:
publish, edit, move, merge, split, follow, buy … An action says who may do it, what it needs to know, what it does and
how to undo it. Because every action is described the same way, it appears by itself in menus, in bulk operations, in
the permission table, in automations, in the API and in the assistant.

**4. The code reads like a language.** There are words (what exists) and sentences (what happens). The same grammar is
used by the program, by the builders on the screen, by automations and by the API:

| Sentence | Where you meet it |
|---|---|
| *Moderators* may *move* *posts* in *this space* | permission table |
| Show *photos* where *tag* *is* *roses*, sorted by *trending*, as a *gallery* | views |
| When somebody *joins* *this space*, if *country* *is* *France*, then *send a message* | automations |
| `$post->moveTo($space)` | program |

## Folders and files

One function per file. The name of the folder and the name of the file are the name of the function, and a file is only
read when somebody uses it:

    collective/Text/slug.php        Text::slug('Fish & chips')
    collective/Thing/save.php       $thing->save()
    collective/Person/may.php       $person->may('edit', $post)

A folder in the **singular** holds functions: what can be done with one of them. A folder in the **plural** holds words:
which ones exist. `Action/run.php` runs an action; `Actions/move/` is the action *move*.

| Words | What they are | Examples |
|---|---|---|
| `Kinds` | kinds of things | post, photo, event, person, space |
| `Fields` | what a value can be | line, text, date, choice, picture, group of fields |
| `Conditions` | comparisons | is, contains, before, within, is empty |
| `Measures` | orders | newest, trending, most discussed, recommended |
| `Displays` | ways to show a list | feed, cards, table, gallery, calendar |
| `Actions` | what can be done | publish, move, merge, follow, buy |
| `Roles` | who somebody is, in general or for one thing | visitor, member, author, friend, moderator |
| `Triggers` | when an automation starts | an action, a time, a webhook |
| `Channels` | how news reach people | site, e-mail, push, webhook |
| `Bridges` | other networks and protocols | ActivityPub, Bluesky, Matrix, feeds |
| `Formats` | files for import and export | CSV, JSON, archives of other networks |
| `Checks` | tests for uploaded files | type, size, macros, viruses |
| `Blocks` | parts of a page | a view, a text, a composer, a menu |
| `Pages` | addresses | `Pages/manage/things.php` answers `/manage/things` |
| `Recipes` | ready-made combinations | marketplace, job board, directory, course |

A word with a single function is one file. A word with several is a folder with one file for each: `Fields/date/input.php`,
`Fields/date/read.php`, `Fields/date/show.php`. What a word does not say itself comes from the word it is `like`, and
finally from `Fields/any/`.

Owners and members add words on the screen, without code: a kind of content, a view, an automation, a role. Those are
stored as things, in the same format as the files, so they can be copied, shared, exported and given to other networks.

## Reading and writing a function

    <?php
    namespace Collective;

    /**
     * Returns the part of an address that stands for a title.
     *
     *     Text::slug('Fish & Chips, please!')  →  'fish-chips-please'
     *     Text::slug('Über uns')  →  'uber-uns'
     */
    return function (string $title, int $length = 70): string {
        …
    };

The examples in the comment are tests: `php test/words.php` runs every one of them and reports functions that have
none. So the documentation cannot be out of date. The reference in `docs/REFERENCE.md` is made from the same comments.

Rules:

1. One function per file, named after what it does, in plain English. No abbreviations.
2. The comment says what it is for, for somebody who has never seen the code, with at least one example.
3. Functions that show something return `Html`. Texts are escaped by themselves; only `Html` objects are not.
4. Everything that changes data goes through `Action::run()`, which checks permissions, writes the history and tells
   automations, notifications and bridges.
5. Texts for people go through `t('…')`, so that they can be translated and changed.
6. Nothing is fetched from another server while somebody waits for a page, unless that person asked for exactly that.

## Extensions

An extension is a folder with the same structure, in `extensions/<name>/`. Its files are found like those in
`collective/`:

* A new file adds a word, a page or a function.
* A file with the name of an existing function replaces it. If its first parameter is called `$original`, it receives
  the function it replaces and can use it.

      <?php // extensions/shout/Text/slug.php
      namespace Collective;

      /** Makes addresses loud. */
      return function (\Closure $original, string $title): string {
          return strtoupper($original($title));
      };

## Where data is kept

One MySQL/MariaDB database (or SQLite for small networks and tests):

| Table | Holds |
|---|---|
| `thing` | every thing: kind, author, place, title, text, state, audience, dates, counts, values of its fields as JSON |
| `thing_value` | a copy of the values by which things can be filtered and sorted |
| `thing_search` | the words of each thing, for the search |
| `link` | connections between things, with relation, value and position |
| `history` | who did what, when, and how to undo it |
| `notice` | what people have been told |
| `account`, `account_session`, … | signing in |
| `job`, `mail_queue` | work that is done after the page has been sent |

Files are kept in `files/`, settings and secrets in `xn_private/`.

**States** of a thing: `draft`, `waiting` (for approval), `scheduled`, `public`, `hidden`, `deleted`.
**Audiences**: `everyone`, `members`, `followers`, `friends`, `place` (members of the space), `people` (chosen by name),
`buyers`, `me`.

## Which language, and why

PHP on the server, because it is the only language that every shared host runs without extra work, and plain JavaScript
modules in the browser, without a build step. Each JavaScript file also has one function, and is loaded when an element
on the page asks for it: `data-does="sort"` loads `collective/Scripts/sort.js`. Every page works without JavaScript; with
it, it works faster and nicer.

## The older part

`lib/`, `widgets/` and `instances/` contain the application that Ning wrote in 2008, adapted to today's PHP.
`runtime/` contains what it needs from Ning's platform, written anew. The new part does not use any of Ning's code, so it
can stand alone. Pages of the older part keep working until the new part has taken over what they do.
