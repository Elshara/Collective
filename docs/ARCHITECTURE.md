# How Collective is built

This page explains the new part of Collective, in the folder `collective/`. You do not need to be a programmer to
follow the first half. The second half is for people who want to add to it.

## Four principles

**1. Everything is an idea.** A post, a photo, a comment, a person, a space, a tag, a saved list, an automation, even a
kind of content that you have designed yourself: they are all *ideas*. An idea has a kind, an author, a place where it
belongs, people who may see it, and values for its fields. Whatever works for one idea works for all of them: finding,
sorting, sharing, moving, copying, commenting, permissions, history, import and export.

**2. Ideas are connected by links.** Ada *follows* Ben. Ben *likes* a photo. Cora is a *member* of a space. A link
has a direction, a relation and sometimes a value (which reaction, which role, which place in the order). That is how the
network knows what somebody has and hasn't done with something.

**An idea can be in another idea:** a photo in an album, the album in a folder, the folder on somebody's page or attached
to a comment. What is inside follows the outside, however deep: who sees it, in which space it is, and whether it can be
seen at the moment (`collective/Idea/inherit.php` has all of these rules, and `test/rights.php` tries them).

**3. Pages show, actions change.** A page never changes anything. Everything that changes something is an *action*:
publish, edit, move, merge, split, follow, buy … An action says who may do it, what it needs to know and what it does;
how to take it back, the program finds out by itself. It can count as another one as well (`counts_as`): whoever fills
in a sentence has posted something, and everything that follows a post follows here, too. Because every action is
described the same way, it appears by itself in menus, in bulk operations, in the permission table, in automations, in
the API and in the assistant.

**4. The code reads like a language.** There are words (what exists) and sentences (what happens). The same grammar is
used by the program, by the builders on the screen, by automations and by the API:

| Sentence | Where you meet it |
|---|---|
| *Moderators* may *move* *posts* in *this space* | permission table |
| Show *photos* where *tag* *is* *roses*, sorted by *trending*, as a *gallery* | views |
| When somebody *joins* *this space*, if *country* *is* *France*, then *send a message* | automations |
| `Action::run('move', $post, ['place' => $space->id], $person)` | program |

## Folders and files

One function per file. The name of the folder and the name of the file are the name of the function, and a file is only
read when somebody uses it:

    collective/Text/slug.php        Text::slug('Fish & chips')
    collective/Idea/save.php        $idea->save()
    collective/Person/may.php       $person->may('edit', $post)

A folder in the **singular** holds functions: what can be done with one of them. A folder in the **plural** holds words:
which ones exist. `Action/run.php` runs an action; `Actions/move/` is the action *move*.

| Words | What they are | Examples |
|---|---|---|
| `Kinds` | kinds of ideas | post, photo, event, folder, person, space |
| `Names` | forms in which a name is needed | one, many, a, no, count, list; do, doing, done |
| `Questions` | what a blank asks | who, what, which, when, where, why, how, how much |
| `Fields` | what a value can be | line, text, moment, choice, picture, money, place |
| `Conditions` | comparisons | is, contains, before, coming, empty, have (done something with it) |
| `Measures` | orders | newest, trending, discussed, upcoming, viewed |
| `Displays` | ways to show a list | feed, cards, table, gallery, calendar, board |
| `Actions` | what can be done | publish, move, merge, follow, attach, export |
| `Roles` | who somebody is, in general or for one idea | visitor, member, author, friend, moderator |
| `Pages` | addresses | `Pages/manage_content.php` answers `/manage/content` |
| `Notices`, `Channels` | what people are told, and how | reply, mention, join; mail, push |
| `Listeners`, `Jobs` | what follows an action, and what is done in the background | indexnow; deliver, pulse, digest |
| `Settings`, `Choices` | what the owner, and what each person can choose | look, joining, crawlers; audience, tone, language |
| `Looks` | sets of colours, shapes and letters | garden, harbor, paper |
| `Elements`, `Tools` | what a text can contain, and the tools of the editor | table, details, video; bold, link, outline |
| `Placeholders` | what is filled in by itself in a text | date, author |
| `Formats` | files for import, export and feeds | csv, markdown, rss, mastodon, wordpress |
| `Outlets`, `Connections` | where things can be shared, and how others connect | mastodon, email; feeds, calendar |
| `Checks`, `Checkups` | tests of uploaded files, and of the host and the network | empty; mail, storage, secure |
| `Hosts`, `Servers`, `Databases` | where a network runs, and what to do there | cpanel, plesk; apache, nginx; file, mysql |
| `Renewals` | what an update does once in networks that exist | blank |

Planned are `Relations` (what links mean, in both directions), `Traits` (what can be attached
to an idea), `Blocks` (parts of a page), `Triggers`, `Bridges` (other networks), `Types` (files), `Modes`
(languages of code) and `Helpers` (tools on the server).

A word is a list of facts: its name, its icon, what it can do. If these are all, it is one file. A word with functions of
its own is a folder with one file for each, next to the facts in `about.php`: `Fields/date/input.php`,
`Fields/date/read.php`, `Fields/date/show.php`. What a word does not say itself comes from the word it is `like`, and
finally from the word `any`.

Owners and members add words on the screen, without code: a kind of content, a view, an automation, a role. Those are
stored as ideas, in the same format as the files, so they can be copied, shared, exported and given to other networks.
Whoever changes a kind that comes with the network keeps only the differences; everything else still gets better with a
new version.

A kind can have these functions, each in a file of its folder:

| Function | What it says |
|---|---|
| `inside($idea, $isWhole)` | what stands inside the card, below the text |
| `more($idea)` | what stands on the page of the idea, below the card |
| `describes($idea, $full)` | what search engines are told |
| `abroad($idea)` | what belongs to it for people who read it somewhere else: in feeds, letters and copies |
| `closed($idea, $person)` | whether nobody can take part any more |
| `values($idea, $values)` | what the form begins with |
| `derive($idea)` | what follows from the answers, before they are kept |
| `goes($idea)` | where somebody is led who has just made one |

**Fields** are the smallest parts. A type of field can read, show, ask, find and describe a value, and all other types
are built from these: a list with several fields asks other fields once for each row, conditions and the fields of a kind
are such lists. A few names are not free for fields of one's own, because the page or the program uses them; the form
finds another one by itself (`Field/taken.php`).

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
Lines that end with a semicolon prepare something for the next ones. `→  throws` stands for a refusal in plain words (a
`Problem` and the like); any other error counts as a mistake.

Rules:

1. One function per file, named after what it does, in plain English. No abbreviations.
2. The comment says what it is for, for somebody who has never seen the code, with at least one example.
3. Functions that show something return `Html`. Texts are escaped by themselves; only `Html` objects are not.
4. Everything that changes data goes through `Action::run()`, which checks permissions, writes the history and tells
   automations, notifications and bridges.
5. Texts for people go through `t('…')`, so that they can be translated and changed.
6. Nothing is fetched from another server while somebody waits for a page, unless that person asked for exactly that.

## What a page says

People who listen to a page move through it by lists: headings, regions, links, buttons, fields. Search engines read the
same lists. So these rules hold for everything that is shown, and `php test/listen.php` checks them on every page.

* **A name says what it is and what it is about.** Ten buttons called "Share" on a page help nobody.
  `$idea->label('Share')` gives "Share: How to cut roses", and `Action::button()` does so by itself. What everybody can
  see stays at the beginning of the name, so that people who speak to their device can use it. Numbers get words: "3
  answers", not "3".
* **Nothing is there twice.** The title of an idea is the one link that leads to it (`rel="bookmark"`). Pictures and "Read
  on" lead there as well, for eyes and fingers only: `aria-hidden` and `tabindex="-1"`.
* **Headings have the level that fits the place.** A part does not know where it will be used, so it writes the level that
  fits itself: the title of a card is an `h2`. `Page::outline()` puts the headings of the whole page into one order before
  it is sent. Styles therefore never depend on the level; use `:is(h1, h2, h3, h4, h5, h6)` or a class.
* **An idea without a title** has its author as heading, followed by its first words for those who listen.
* **Text that only listeners get** has the class `only-heard`. Use it to complete what is seen, never to say something
  else.

    php test/listen.php --as=ada /photos     reads one page aloud, as lists

## What is in what

Everything can hold something, and there is only one way in which it does. An idea is **in** another one (`place`), or
another one **points to** it (the link `holds`) while it stays where it is: a photo is in one album, but any number of
collections can point to it. A post, an answer and a profile hold what is attached to them in the same way.

What a kind takes, and how its page shows it, is said by facts. There is no code for albums:

| Fact | What it says |
|---|---|
| `holds` | the kinds that it takes: `['photo', 'video', 'song']`, or `['*']` for everything |
| `places` | the kinds for which it is made: a step belongs into a project, a lesson into a course |
| `attaches` | it can be attached to everything: an album, a folder, a project, a collection |
| `refers` | it only points to what is in it, as long as nobody says otherwise |
| `shows` | the parts of its page, in their order. The key says what is in a part: the name of a kind, `attached`, or `*` for the rest; the value says how it is shown, with the facts of a view |

The folder has all of these and a few questions of its own: how it is shown, in which order, who may add something. An
album, a collection and a project are `like` it and say only in what they differ. Whoever wants a fifth one, a playlist
or a reading list, does the same:

```php
return ['title' => 'Playlist', 'plural' => 'Playlists', 'like' => 'folder', 'holds' => ['song'], 'refers' => true,
    'shows' => ['*' => ['display' => 'playlist']]];
```

The page of a person and a space has no room for everything. There, `shows` says how many are shown (`size`) and on which
tab the others are (`all`): the shelf. What stands on it is left out of the news below it, because nothing is on a page
twice. `$idea->tabs()` returns the tabs for what somebody has there, `$idea->tab('photos')` the list behind one of them.

`$idea->tally()` counts what somebody finds in it, `within()` lists it, `ranks()` knows its order, `order()` changes it,
`shelf()` shows it on its page, `peek()` in a list, `neighbours()` leads from one to the next, and `enclosed()` puts it
into feeds and letters. The picture of an album is the first one in it; it is renewed by itself whenever something in it
changes (`repaint()`).

A part in `shows` can have two more facts. With `grows`, there is a line for the next one below the list, and it is there
even if the list is still empty. And `moves` is set by the page itself: whoever may change the idea can put the list in
order by hand, as long as all of it is in sight.

People put things together from either side, with the same kind of question, a list with ticks:

| Action | The question | What it does |
|---|---|---|
| `collect`, "Add to …" | In which albums, folders, projects and collections shall this be? | points to it from there; it stays where it lives |
| `attach`, "Attach something" | What belongs to this? | an album, a folder and the like comes to live there; a collection points to it |
| `take_out` | | takes it out of the one in whose list it was chosen |
| `move` | Where shall this live? | changes its place |

`Person::shelves()` finds everything into which somebody may put something, `$idea->homes()` everything in which something
is. `add()` points, `putInto()` moves, `takeOut()` does the opposite of both. Something that is taken out of the place in
which it lives goes one level up; it is never deleted by that.

An action with the fact `renews` changes more than the idea it is about: the lists on the page are renewed. The fact
`next` names what is offered afterwards: whoever saves something may want to put it into a list. It can also be a
function that answers with an action and the idea to which it belongs: after the last step, it is time to finish the
project. An action that asks nothing (`quick`) is done right from the message. `says` is the text on the button when it
depends on the idea, and `switch` names the value that an action turns on and off, or is a function that says whether it
is on.

### What can be ticked off

Nothing in the code knows about "tasks". A kind can be ticked off if one of its fields says when it was done:

| Fact of a field | What it says |
|---|---|
| `tick` | this field says whether the idea is done. The type `done` has it: a box in every list, and behind it the time at which somebody ticked it. A choice can name the answer that means done: `'tick' => 'done'` for the stage of a project |
| `helps` | the people named in this field do it. They are connected with the idea (link `helps`), may tick it off (role `helper`), and hear about it a day before its time comes |
| `brief` | lists show it below the title; a sentence such as `'by {value}'` gives it words of its own |

Everything else follows from that, for every kind that people make as well: the buttons "Mark as done" and "I’ll do it",
the box, "3 of 7 done" at everything that holds something of this sort (`howFar()`), the display `steps`, and the list
of what somebody still has to do (`$person->todo()`), sorted by what ends first. So a kind "Chore" needs a title and a
field of the type "Done", and nobody has to write a line for it.

### What has happened to it

Every action is written into the history: who, what, when, and what it was before. `History::of()` reads it, and
`History::seen()` decides what somebody may know of it. What people do only for themselves is never shown to anybody
else: whom they block, what they report, save or vote for. An action says so with the fact `isPrivate`; without it, that
is so for everything that only connects a person with an idea (`relation`), and for all that people say about something.

Who may look at earlier versions at all is a permission like any other (`look_back`). A kind can answer it differently,
as notes do, which belong to everybody: `'who' => ['look_back' => ['member']]`.

**Taking back.** While an action runs, `Step::take()` notes everything that changes: what is made (`_made`), how ideas
were before (`_ideas`), and how they were connected (`_links`). The functions that change something tell it by
themselves (`Idea::save()`, `Link::add()`, `Link::remove()`), so an action needs nothing for it, and
`Action::run('undo', null, ['step' => …])` puts everything back:

| Fact of an action | What it says |
|---|---|
| nothing | what has changed goes back to how it was, for all ideas concerned |
| `undo` | the name of the opposite action (`delete` and `restore`), or a function that knows better how to do it; if it returns `false`, the rest goes the usual way |
| `isFinal` | it cannot be taken back: a letter has gone out, something was erased for good |

* What was done with many ideas at once has one name in the history (`Step::mark()`) and goes back as a whole, also
  while the rest is still waiting in the background.
* Whoever has done something can take it back for ten minutes (`History::SOON`), even if they could not do it any more.
  Later, or if it was somebody else, it needs the same permission as the action. So nobody can take back what others
  have decided about them: `History::mayTakeBack()` is the only place that answers it.
* What somebody has changed since then stays, and the message says so.
* Taking back is a step of its own. It stands in the history, and can be taken back in turn.
* Notices about something that is gone disappear, unless somebody has seen them (`Notice::withdraw()`).

`test/words/History/undo.php` does every action once, takes it back, does it again, takes it back once more, and
compares the whole data base each time. An action that is missing there makes the test fail.

**Why something is not possible.** The fact `fits` can answer with a sentence instead of `false`. People read it as it
is: "It has been closed by those who look after it. Only they can open it again."

**What is counted** (answers, reactions, views …, see `Idea::COUNTS`) is written by `$idea->recount()` alone. Saving an
idea leaves it out: two people can do something at the same moment, and nobody writes an old number over a new one.

## One question at a time

Whatever asks for something is a `Wizard`: one question, one answer, "Next". Each answer is kept before the next question
comes, without an answer there is no next question, and "Previous" goes back. Nobody writes one: everything that has
fields is asked like this by `Action::form()`, on a page and in the menu, with and without scripts, for visitors as well.
There is one form on a page, with one question. `test/listen.php` fails when a page asks two things at once; what asks
something sets `Wizard::$isAsking`, and then nothing else on the page does.

`steps()` says what is asked: what is needed, what says `isAsked`, and what follows from it. Everything else that can be
said is offered at the end, where every value is a link to its question (`sum()`, `values()`, `told()`). What the
address says already (`/do/publish?kind=recipe&title=Soup`) is neither asked nor counted.

**Before the first of several questions stands a page that asks nothing** (`Wizard/begin.php`): what is done here, how
many questions follow and what becomes of the answers, "Start" and "Back to the menu", and then each question with the
reason why it is asked and what happens without an answer. It makes itself from the fields (`why`, `required`,
`default`, `without`); a new question needs only its `why`. `hasStart()` says when there is one: a single question has
its reason right above it, and what stands on another page or says `isDirect` (signing in) begins at once. When somebody
comes back to something begun, the same page shows which answers are there. Whoever does not want it says so on that
page, or in "Settings › My account" (the choice `starts`).

| Fact of a field | What the wizard does with it |
| --- | --- |
| `ask` | the question as a whole sentence; without it, the `title` is the question |
| `why` | one sentence with the reason why it is asked, or what happens with the answer; it stands on the start page, and below a question that is asked alone |
| `isAsked` | it is asked although it can stay empty; "Leave it out" goes on without it |
| `without` | what this button says instead, such as "Only its name" |
| `icons`, `explains` | for answers that are buttons: a picture, and a few words below |
| `needs` | one of these other fields is enough |
| `rare` | answers that stand folded under "More of them" |
| `among` | for conditions: what they can ask about, name => title or `Field`; what is likely is offered as a sentence |
| `points` | the answer leads to something here (an idea, a format, a page), and gets a new number when a network moves |

| Fact or function of an action | What it does |
| --- | --- |
| `keeps` | each answer is done at once: settings, editing, one's own page. Without it, the last button does everything |
| `sums` | shows everything that has been said before the last button |
| `isDirect` | begins with the first question, without a start page |
| `sentences` | says it in sentences with blanks: "One of them is called ___. It holds ___." |
| `open($ideas, $given)` | for `keeps`: which questions are still open, name => whether it is answered |
| `leave($ideas, $name)` | notes that something has been left out on purpose |
| `starts($wizard, $answer)` | the first answer makes something, and the way goes on with that: a draft |
| `finish($ideas, $given)` | what the last button is called and where it leads, and what else can be done |
| `then()` | the wizard that goes on after the last open question |
| `later` | where "Not now" leads, for questions that may all wait; a text or a function |
| `below($ideas, $given)` | what stands below the sentences and values: the list of questions of a format |
| `besides($ideas, $given)` | what else can be done, below everything else: "Take this format away" |
| `gone($given)` | where somebody is led when "Undo" has taken away what the page was about |

Answers wait in the table `pass` under a code (`keep()`, `kept()`); `waiting()` finds what somebody has begun, and the
home page offers it again. Passwords are asked last and never kept: they go along sealed (`seal()`), for half an hour.
A test answers with `$visitor->answers(['title' => 'Tea', …])` (`test/site/Visitor.php`), whatever is asked first.

`part` and `_form` mean something in every address (`?part=1`: it stands in a dialog), so no action may ask or take
anything with these names; `test/needs.php` looks after that.

## Building the questions of a format

A format is a list of questions, and so are the profiles (the kind `person`). `Kind::asIdea()` returns that list as it is
now, with everything that comes with the program; `Kind::asks()` checks a list and gives it to the format, which
`Kind::own()` finds or begins. In between, a list is only an array: `Field::found()` finds a question in it,
`Field::placed()` puts one somewhere, changes it or takes it away. `parts.amount` is the question `amount` in the question
`parts`. `Kind::questions()` shows the list, the actions `shape` (a format), `shape_question` (one question) and
`drop_question` change it.

Each kind of answer (`Fields/…/about.php`) says for this how it is called in a sentence (`noun`: "a number"), how one
asks for it if nobody has said it differently (`asks`), what it is called in short (`short`), whether it belongs to the
few that are offered first (`usual`), and whether it is offered for formats at all (`isRare`).

**Answers of different kinds never meet under one name.** If a question wants another kind of answer, `Kind::keepApart()`
gives it another name in the program, and the job `turn` takes over what has been answered, read by `Field::turned()` like
something that has just been written. Otherwise a few words would count as a formatted text that has been cleaned. The
format remembers which kind of answer once had a name (`_had`), so a question that comes back finds its answers again.
Whoever changes the fields of a format goes through `Kinds/kind/derive.php`, whatever the way: the screen, a program, an
import.

`Network::open()` says what has not been decided yet about a network, `Network::next()` returns the wizard with which
building goes on. `Person::missing()` names what somebody still has to answer, `introduce` asks for it.

## What an update does once

A word in `Renewals` is something that networks have to catch up on when a new version comes: it runs once, as the owner,
and stands in the history as a step that can be taken back. `Renewals/blank.php` has taken away everything ready-made
that nobody has used. A network that begins with this version has nothing to catch up on.

## The menu, and the blank page

`Page/frame.php` puts two things on every page: the menu, and what somebody has built. **A page** holds nothing that
nobody has asked for. **The menu** holds the functions of the program and is worked like that of a program on one's own
computer.

**It is one tree, and each function has one place in it.** The first level says *where* one goes, the second *what* one
does there, and the third, only where it is needed, *how*; if more is to be settled, *who* and *when* follow, and what
has to be settled first stands higher. So the way to a function reads like an answer, "Build › Formats › New format",
and it stands above each page and window that belongs to a function. Each word in `Menus` is one menu: `file`, `local`,
`view`, `build`, `people`, `settings` and `help` (and `own`, for what belongs to people's own toolbars, which does not
stand at the top). Three rules hold for all of them. `test/words/Menu/once.php` goes through every menu on every sort of
page, as an owner, a moderator, a member and a visitor, and fails when one is broken:

* **A function stands in one place and in no other**, neither in whole nor in part: where somebody looks for what it
  *does*. If it is to be near at hand elsewhere, it gets a key, a number behind an entry, or people put it into a
  toolbar of their own. It never gets a second entry.
* **The first level holds groups, and nothing loose.** They come from the fact `doors` of the menu: each branch that is
  a list there (`'new' => ['New', 'plus', 'what it is for']`) is a group, in this order. The function with the same name
  returns what it holds: `Menus/file/new.php` is "File › New", at the address `/menu/file/new`. A branch is made only
  when somebody opens it. Doors that are functions name what lies deeper.
* **A menu says names, and nothing else.** What a function does stands on a page of its own (`/function?what=deed:pin`,
  "What it does"), and before the first question of whatever asks something. What is known about a thing stands at
  `/details?about=12`.

**The local menu** (`Menus/local`) is the branch for the one thing that somebody is on: an idea in a list, the list, or
the page. Alt with L opens it below its title; the key for menus, Shift with F10, the right button and a finger that
rests open the same branch right there (`/menu/local?about=12`). Its first line says what it is about
(`Menu::subject()`), and it begins with what people have put there themselves (a toolbar with `stands` = `local`, for
everything or for some things only, `Toolbar/fits.php`). Visitors have it as soon as something has been put there for
them. Where the browser has something of its own to offer, its menu comes instead: where one writes, at links and
pictures inside of a text, and where something is selected (`Scripts/context.js`). `Scripts/Menu/on.js` finds out, for
the mouse and for the keyboard alike, on what somebody is.

**What somebody has built stands in the same tree**, where it belongs by what it does: a page in "View › Go to", a list
in "View › Browse", a button for the menu in "File › New" if it adds something, and in "Local › Actions" if it does
something with whatever is open. The field `menu` (`Field/inMenu.php`) puts it into another menu, or into none.
`Menu/built.php` returns what stands in a branch.

**What is new is a number, not one more entry.** A page says with its fact `counts` how much waits there;
`Menu/waits.php` shows it behind its entry, and all of it together behind the title of the menu. `Scripts/pulse.js`
keeps the numbers as they are while a page stays open.

`Menu::at('/photos?sort=best')` finds out what is open at an address (`page`, `idea`, `list`, and with `with()` one
`part`), and each menu follows that. **An entry** is a list of facts (they stand in `Entry.php`), and most are written
as a short name that `$menu->entry()` makes it from: `page:search`, `kind:photo`, `add:recipe`, `deed:edit` (with what
is open), `do:set_mail` (with nothing), `idea:12`, `at:/history?idea=12`, `run:print` (a work of the browser). Whatever
somebody may not do gives no entry, so a menu never has to ask for permissions. `Action::values()` makes one entry for
each value of an action that `keeps`, with how it is now: a value with few answers unfolds, any other is asked alone
(`&_alone=1`, "Keep it" and "Cancel"). A new page says in which group it stands with the fact `menu` (`'menu' =>
'help/find'`), a new action with its `group`; `test/words/Menu/reach.php` fails when something can be found nowhere,
when an entry leads to a closed door, or when two entries of a list have the same title.

**From a function back into the menu.** `$menu->path('page:search')` returns the entries that lead to a function.
`Menu/crumbs.php` shows them above its page (`Page/heading.php`) and at the top of its window (`Page::top()`), each as a
link to that very entry; a page that is about several functions says itself which way it shows (`$page->way`). With
scripts, the menus come down along this way and the keyboard is on the entry again (`Scripts/returns.js`,
`Scripts/Menu/along.js`); without them, the link leads to the page of that menu, to the place `Menu/anchor.php` names.
`Menu::here($page)` returns the menus of a page, `Menu::from()` those of the page from which somebody has come.

**Every entry has a short name**, so that it can stand somewhere else as well: `Menu/key.php` gives it (empty for what
makes no sense elsewhere), `Menu/entry.php` makes the entry again from it, for whoever looks and whatever is open, and
`Menu/means.php` says what it means when nothing fitting is open. Without a number it means "whatever is open":
`deed:pin`, `insert:text`, `at:/history?idea={idea}`, `at:/export?of={list}`; with one, always the same:
`deed:edit?about=12`. An answer in it does it at once: `do:shape_me?tone=dark` (`Action/oneAnswer.php`). `menu:file/new`
is a whole menu. What somebody types is understood by `Menu/written.php`; that is the field type `entry`. **People keep
these names in their toolbars.** If a branch gets another place, `Menu/moved.php` gets one line that says where it is
now, and a word in `Renewals` writes it into the toolbars that exist, as `Renewals/tree.php` does.

**A toolbar** is an idea of the kind `toolbar` with such names in its rows (`entries`): `top` (a row below the menu),
`menu` (one more menu), `page`, `foot`, `inside` (a menu within others) or `bar` (it takes the place of the menu at the
top, and one button still leads to everything). `Toolbar::at()` says which stand on a page for somebody,
`Toolbar::entries()` what is in one of them for that person: what they may not do is not there, and a toolbar without
entries is not shown. Whoever may not `shape_network` makes them for themselves alone (`derive` looks after that as
well). The menu `own` has what belongs to them: `/menu/own/put` lists where one function can be put, `/menu/own/keys`
all keys. In the browser, `Scripts/toolbar.js` makes each of them one stop for Tab, and `Scripts/Menu/rows.js` leads
there with Alt+F10. `Scripts/Menu/renew.js` exchanges what has changed after an action, by the signs in `data-is`.

The same entries are shown in four ways: `pull()` is a list to pull down (`role="menu"`), `tree()` unfolds on a page and
on small screens, `flat()` has them all for `find()`, which finds a function by its words, and `bar()` is the row of
titles. In the browser, `Scripts/bar.js` works the bar, `pull.js` a button that opens one menu, `context.js` the right
button, the key for menus and a finger that rests; all three open lists with `Scripts/Menu/down.js`, which knows all
keys. `reach.js` listens to Alt, F10 and Alt with a letter; `shortcuts.js` to the single letters, which stand once in
`Menu/keys.php`. Whatever asks something (`data-does="ask"`) comes in the one window of `Scripts/panel.js`, one step
deeper each time; "Back" and Escape lead out again, and the keyboard returns to where it was. Without scripts, each
title of the bar is a link to its page, and every entry a link or a button.

**An example** shows how something is built. It is a word in `Examples` with the facts `title`, `about`, `group`,
`icon`, `order`, and `steps`: a closure that returns a list of names, each with an action that exists already (`do`),
why it is there (`why`), the answers that are suggested (`with`, each of them is asked), a reason for some of them
(`because`), and what is settled by the example and not asked (`also`). `{page}` stands for what the step `page` has
made. So an example contains no program: it is a list of answers to the same questions as always, and everything it
builds can be changed in the same places. `Example::steps()` says for somebody how far each step is (`done`, `begun`,
`open`, `waits`), `Example::next()` which one comes next, `Example::found()` where it stands in the menu,
`Example::note()` remembers it. The wizard of an action that is opened with `example=forum.topic` shows the answers of
that step and their reasons (`Example/at.php`, `Wizard/isSuggested.php`). `Actions/build_example` does all steps at
once, with one sign for the history, so that "Undo" takes all of them back together. To write one: take the names of the
questions from `php collective.php help view` or `docs/REFERENCE.md`, write the file, and try it with `php
test/examples.php NAME` and `php test/words.php Example/every`. The first follows it as people do, without scripts, once
with one press for each step and once answering every question; the second builds it in an empty network, looks at its
page as a visitor, and takes it back, after which nothing may be left.

**What visitors can begin** is decided by each format: `guests` in `Kinds/kind/about.php` lists the actions, the fact
`begins` of an action says how that is called, and `Action::begins()` answers for one action and one idea. Without it,
visitors have an account to get and nothing else, and the menu shows them only what there is to do.

**Who can see it** is asked last, and nothing answers it beforehand. The setting `privacy` says how it is in the network:
`chosen` (each thing says it for itself; every new network), `everyone` (what nobody has decided is open), `members`
(nothing at all for visitors, `Network::isClosed()`). Four places can decide, the first one counts: the format for all of
its ideas (`Kind::sees()`), the album, folder or idea that it is in or answers (`gate`), the space (`Space::limit()`), or
whoever adds it. `Field::askedIn()` puts that together, so that a question that is settled is not asked. Until it is
answered, the idea is a draft (`Field::leftOpen()` says what a draft may leave open, `Talk::missing()` what is missing).
`Idea::shownTo()` says the answer as a sentence, `Idea::arrived()` what has become of something just published. Ask
`Network::audience()` only for what the program makes by itself.

**What visitors can open:** nothing, unless something in it has been opened for them. Each page of the program says so
with the fact `opens`: `true`, a function, or the name of the parameter that says what it is about; `Page::isOpen()`
answers, `Page::allow()` refuses with one and the same sentence, whether there is something or not. A list is open as soon
as it holds something for everyone (`Kind::isOpen()`). A page without the fact stays closed, so nothing opens by mistake.
On a page, names of people, spaces and other ideas become links with `$idea->leads()`, which returns null where whoever
looks could not open them. `test/words/Page/chosen.php` asks more than 200 addresses as a visitor.

**What comes first:** `Home::first($person)` is a page or list of one's own (`$person->starts`), or else the one of the
network (the setting `start`), or null; then the first page is blank (`Home::blank()`), and visitors are asked who they
are (`Home::guest()`). `Actions/start_with` sets both. `View::places()` lists what there is to see, for "Go to" and
the map of the site; `View::built()` makes the list out of an idea of the kind `view`.

**What stands on a page** is a list of ideas, in the order of `$page->held()`. A *piece* (the fact `isPiece`: `text`,
and whatever a page `holds` by name) has its `place` there, no page of its own, and its address is the page with
`#idea-ID` (`Idea/url.php`); everything else is only pointed to (`refers`, a link `holds`). `$page->standing()` returns
what somebody sees of it, `$idea->asPart()` shows one part: the kind does it itself with a function `asPart`, or it is a
card. `Kind::pieces()` lists what "Add" offers for a page, `Actions/build/onto.php` puts it there, `$page->receive()`
makes the page's own text its first part before anything else joins it, and `$idea->landing()` says where somebody finds
what they have added. What follows from the parts comes from functions of the kind `page`: `words` (for search), `says`
and `describes` (for search engines), `enclosed` (for copies), `fill` (for a copied page). How wide a part is stands in
its field `width` (`Field/width.php`); `Idea::beside()` puts together what stands side by side, and what somebody does
not see is given to it empty, so that everything else keeps its place and takes the room.
`test/words/Kinds/page/parts.php` tries what each person sees, in every form of a page. The menu of one part is
`/menu/local?about=ID`.

**Buttons** are ideas of the kind `action`, and what they can do stands in `Button/`. The answer `does` says what
happens. `open` and `add` lead to an address (`Button::address()`); `act` does an action of the program (`deed`) with
one idea (`with`); these three are only another way to something that exists, so they never give a right. `keep` and
`set` are actions of their own: `Button::facts()` makes the facts of a word out of the idea, `Actions::all()` holds it
as `n` with its number (`n12`), and from there it is an action like any other, in the history, the terminal, the
interface and the rules. `keep` is a relation with this name; `set` changes one value and asks for the right to edit,
unless whoever has built it lends it (`lends`).

A button stands on a page (`place`) or on every idea of some formats (`kinds`, also `person` and `space`), there only
where its conditions (`where`) are met. `Button::on($idea)` returns those that somebody finds there, and
`Button::reaches()` says whether one leads anywhere for them; `Button::row()` shows them. `Button::doors()` lists what
can open: a page or an action of the program says with the fact `door` how that is called. `Button::deeds()` lists what
can be done, `Button::changes()` which values can change. The questions follow the answers before: a kind with a
function `asked` changes its fields by what has been said (`Kinds/action/asked.php`), whoever asks for them, see
`Field::askedIn()` for something new and `Field::of()` for something that exists. **An action that somebody names is
found with `Action::known()`, not with `Actions::find()`:** for whoever cannot see a button, it does not exist.
`test/words/Button/built.php` builds one of each kind from nothing.

A new network has no formats (`Kind::blank()` in `Network/found.php`). `Kind::library()` is the shelf with those that
came with the program and are not in use, `Kind::take()` takes one from there if somebody may. Never list formats from
`Kinds::all()`; ask `Kind::offered()`, which can be empty.

How a list is shown is one line (`View::line()`): the display, its order, only some of them, several at once. Each word
is a value that leads to its question (`set_view`, `only`, `several`). `View::at()` makes a list again from its address.
`View::usual()` returns how somebody wants to see a list, or else what the network has chosen; it counts when an address
says nothing else.

`Talk` answers what somebody writes, `Actions/build` does what they choose. Nothing in it is written for a kind:
`Talk::signs()` sees what can be seen in a text without understanding it (a question, a name, a list, an address, a
time, a blank), and each kind says with its fact `heard` how likely it is meant, from 0 to 1. A new kind joins in with
one line. `Talk::looks()` finds lists and pages, `Talk::found()` settings, `Talk::meant()` what is asked for by its
name, `Template::meant()` templates.

What is chosen is a draft from the first moment (`Talk::begin()`). `Talk::missing()` names the questions that are still
needed, `Talk::step()` asks the next one, or shows everything that has been said. `/say` is the conversation with the
whole network; no page leads to it any more, and it waits to become a part that can be placed (67 in the plan). It only
answers and changes nothing; so each answer has an address, and everything works without scripts. A draft may be
unfinished; `Actions/release/fits.php` says what is missing before others see it.

A `Template` holds the kind, the parts with their values, what is inside, and what is asked anew. It is an idea of the
kind `template`, private at first. `Template::keep()` makes one of the whole or of a single part, `Template::put()` puts
one into something that is being built.

`test/words/Talk/build.php` begins, asks, keeps, brings back, publishes and takes back something of every kind.

## The same in a terminal, and for programs

`php collective.php` reads words as a `Command`: as whom, what, with which ideas, with which answers, in which form.
Nothing has to be written for it. The first word is found among what exists already (`Command::means()`): an action, the
address of a list, a kind of which something new is to be made, a page, or an idea. The questions are the fields of the
action, the choices are those of the list, the messages are those of the page. `Command::run()` does it and returns the
answer, `Command::told()` says it to people, `Command::written()` gives it to programs in any format that can be
exported.

`Terminal::answer()` adds what only a person at a terminal needs: it asks for what is missing (`Command::missing()`),
asks again what was wrong, wants a yes where the page does, and takes files of the computer. `Terminal::talk()` is the
conversation. The installation asks its questions with the same functions.

Two facts of an action are only for this:

| Fact | What it says |
|---|---|
| `inPerson` | only the person can do it, on the page: signing in, changing the password. Commands and programs are told where. A page with it is not shown to programs |
| `meant` | what counts if nobody has said it: `configure --description=…` is about all settings, not only about those of one page |

`test/words/Command/help.php` goes through every action, list, kind and page. If something new cannot be explained or
shown in a terminal, the test fails.

### The API

`Page::serve()` hands everything below `/api` to `Api::serve()`, which makes a `Command` of it. Reading (`Api::look()`)
and doing (`Api::act()`) are therefore the same as in a terminal; only the way in and the way out are different.
`Api::describe()` makes the description for programs from the words, `Action::same()` and `View::same()` the lines on
the page.

* **Who it is** says only the key in the header. Below `/api`, the cookie is thrown away before anything else happens,
  so a request with a key needs no protection against foreign forms, and other websites may only use it with a key. What
  the scripts of the page ask with the cookie of a person is below `/part`.
* **A key** is a `Pass`, a row in the table `pass`, of which only a hash is known. While a program is answered, it is
  `Pass::current()`. Four places ask it, and nothing else has to: `Person::sees()` and `Find::visible()` for what is
  seen, `Person::may()` for what is done with an idea, `Idea::save()` for where something is put. `Pass::refusal()` says
  which actions it may do at all. What it has begun with many ideas goes on in the background with the same limits
  (`Jobs/act.php`).
* **The history** has the key in `via`, as `api` and its number; `History::way()` says it in words.
* **The permission `make_key`** decides who may use keys. Taking it away stops those that exist.

`test/words/Api/serve.php` tries all of this, and `test/servers.php` whether the header arrives behind each web server.

## What a host can do

A network has to run on hosts that nobody has seen before. So nothing takes a part of PHP, a database or a web server for
granted that can be missing:

* A word in `Checkups/` finds out one thing, and says what works, what does not, and what to do. `parts` names the parts
  of PHP it is about; `php test/needs.php` finds parts that are used without being named anywhere.
* `Host::needs('dom')` at the beginning of a function throws a `Problem` that says how to add the part, instead of an
  error. `Host::lacks('openssl')` asks quietly, for pages that leave something out.
* `Hosts/` knows the words of each control panel, `Servers/` the rules for each web server, `Databases/` where the data
  can be.
* `Host::$without = ['openssl']` pretends in a test that a part is missing.

`Install::fields()` has the questions of the installation, once for the form in the browser and for the terminal;
`Install::run()` does the work and says each step.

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
| `idea` | every idea: kind, author, place, title, text, state, audience, dates, counts, values of its fields as JSON |
| `idea_value` | a copy of the values by which ideas can be filtered and sorted |
| `idea_search` | the words of each idea, for the search |
| `link` | connections between ideas, with relation, value and position |
| `history` | who did what, when, and how to undo it |
| `notice` | what people have been told |
| `account`, `account_session`, … | signing in |
| `job`, `mail_queue` | work that is done after the page has been sent |

Files are kept in `files/`, settings and secrets in `xn_private/`.

**Where an idea is:** `place` is what it is in, `around` the space that it is in, however deep, `gate` the idea that
decides who sees it (0 if somebody has chosen that for this one), `parent` and `root` what it answers.
**States:** `draft`, `waiting` (for approval), `scheduled`, `public`, `hidden`, `away` (what it is in cannot be seen at
the moment), `deleted`.
**Audiences:** `everyone`, `members`, `followers`, `friends`, `place` (members of the space), `people` (chosen by name),
`buyers`, `me`; nothing means that nobody has chosen: then those see it who see what it is in, and a draft waits for the
answer where each thing says it for itself.

## Which language, and why

PHP on the server, because it is the only language that every shared host runs without extra work, and plain JavaScript
modules in the browser, without a build step. Each JavaScript file also has one function, and is loaded when an element
on the page asks for it: `data-does="sort"` loads `collective/Scripts/sort.js`. Every page works without JavaScript; with
it, it works faster and nicer.

## The older part

`lib/`, `widgets/` and `instances/` contain the application that Ning wrote in 2008, adapted to today's PHP.
`runtime/` contains what it needs from Ning's platform, written anew. The new part does not use any of Ning's code, so it
can stand alone. Pages of the older part keep working until the new part has taken over what they do.

It is set up with `install.php?edition=2008` (`Install/isOriginal.php`, `Install/original.php`). `Fetch::ORIGINAL` says
which files belong to it: a package of the program leaves them out, and an update brings them only where `lib/index.php`
is there already, so that an ordinary network never gets them. The setting `edition` decides which of the two answers a
request (`Collective_Settings::isClassic()`). Such a network looks for new versions with its hourly work.
