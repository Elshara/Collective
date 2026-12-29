# Going on with Collective

For whoever works on this next, person or assistant. Read this page, and of everything else only what the next piece
needs.

## Where things are

* `collective/` is the new edition; everything new goes there. `docs/ARCHITECTURE.md` says how it is built: read it once
  before writing code (42 KB).
* `docs/ROADMAP.md` is the plan. It is long: read "Order of the next steps" at its end, then only the parts whose
  number stands in brackets behind the piece (`grep -n "(58)" docs/ROADMAP.md`).
* `docs/REFERENCE.md` lists every function and word with one sentence. Search it before writing something new:
  `grep -i "permission" docs/REFERENCE.md`. The examples in the file of a function show how to use it.
* `runtime/` is the base (data base, files, mail, requests). `lib/`, `widgets/`, `instances/` and most of `xn_resources/`
  are the edition of 2008.
* The edition of 2008 can be set up live with `install.php?edition=2008`. `php test/install.php --part='the original of
  2008'` does it and tells the story of its members (40 seconds); what the owner finds broken there is repaired there.
* `CHANGELOG.md` says in plain words what has been done, `docs/DEPLOY.md` is the guide for hosts.

## Piece by piece, in one session, on a live stage

The owner wants one session for everything, and to see each change live. There is a stage: a network on a real host that
was set up with `install.php` alone. It follows this branch and gets every push within a few minutes. So push only what
has passed the whole check, and never something half done. The owner has about an hour a day: a piece should fit into it,
begin with what the owner has found on the stage, and end with two or three things to try there.

1. `bash test/bench/start.sh` installs what is missing and shows a network with example contents at
   http://localhost:8084 (people and passwords stand in the file). Run it again to see changes there.
2. Take the first open piece of the plan. If it is too large for one session, cut it, and write the rest into the plan.
3. Build it. After each part: `php test/words.php Folder Folder/name` (seconds), `bash test/bench/check.sh quick`
   (five seconds). `php test/bench/try.php 'code'` runs a piece of code in an empty network.
4. Use it as people do: `node test/bench/use.js --as=ada 'go:/' 'click:…' 'text:.toast'` (before that:
   `export NODE_PATH=$(npm root -g)`). `see.js` takes pictures, `wide.js` finds what sticks out on phones, `listen.js`
   prints what a screen reader gets. On the phone, in the dark, by keyboard, without scripts.
5. Write it down: `CHANGELOG.md` (what people notice, in their words), the plan (the piece moves to "Done"), the front
   page if it is a new ability, `docs/ARCHITECTURE.md` if others have to know it. Then `php build/docs.php`, and
   `python3 test/bench/wrap.py FILE` for lines that are too long.
6. `bash test/bench/check.sh` (four minutes). Commit and push only when all is well: it is live a few minutes later. Say
   what is different now, and what to try on the stage.

**Keep it small.** What costs is reading and writing, not the tests. Send independent commands at the same time, cut long
answers (`| cut -c1-300 | head -40`), look at pictures only when the eye is needed, and several in one. Everything that
has to be remembered stands in the project, so that the conversation can be shortened at any time.

## What always holds

* One function per file; names of folders and files read as a sentence. Every function says in one sentence what it does
  and has examples that run as tests (`left  →  right`).
* Described once: form, button, menu, permission, help, search, import, export, terminal and API come from the same
  facts. If something has to be changed in two places, the foundation is wrong.
* One of each, and templates for every way of using it. No new field, table or file as long as one that exists can do it.
* **One question at a time.** Everything that asks for something is a `Wizard` (`Action::form()` makes it from the
  fields): one form on a page, one question in it, "Next" keeps the answer, "Previous" goes back. Never write a form by
  hand; a new question says with `ask` how it sounds as a whole sentence, and with `isAsked` that it is asked although
  it may stay empty. `php test/listen.php` fails when a page asks two things at once. Before the first of several
  questions stands a page that asks nothing, with the reason for each of them: a new question says it with `why`.
* **A page holds what somebody has put there, and nothing else.** The functions of the program are in the menu
  (`Menus`, its entries in `Entry`): a bar worked like that of a program, with the same titles on every page, for what is
  open there. What is asked comes in the one window of `Scripts/panel.js`, which keeps the place. There are no tabs, and
  no function gets a place on a page by itself. Whatever is new has to be found in the menu, and can be worked by keyboard
  alone (`test/words/Menu/reach.php`).
* **The menus are one tree, and each function has one place in it:** where one goes, what one does there, how; then who
  and when, if it is needed. Never a second entry: what has to be near at hand elsewhere gets a key, a number
  (`counts`), or people put it into a toolbar. Nothing stands loose on the first level, only groups. Names are short,
  and what a function does stands on its own page. The local menu is a branch of the same tree.
  `test/words/Menu/once.php` looks after it.
* Visitors can get an account. Whatever else they are to do or see is opened for them, format by format (`guests`), idea
  by idea (`audience`). A new page of the program is closed to them until its fact `opens` says otherwise.
* Everything is a draft until somebody has answered who can see it. Nothing is chosen beforehand, and that is the last
  question.
* Nothing ready-made: no samples, no pages, no formats that nobody has asked for. What an update has to do once in
  networks that exist is a word in `Renewals`; without it, the owner sees nothing of the change on the stage.
* A new network is empty: no format may be taken for granted (`Kind::used()` can be `[]`, `test/words/Kind/blank.php`).
  Everything rare is folded.
* Nothing is offered on the screen that does not work yet. Every "no" says why.
* Everything works without scripts, by keyboard and by ear; each page has one outline of headings and each idea one link.
* Every action asks the permissions (`$person->may()`), leaves a trace in the history and can be taken back.
* Every new way in (a page, an address, a command, an interface) is tried by somebody who may not: as a guest, in a
  network that is only for members (`test/words/Page/closed.php`), and with ideas that the person cannot see. A refusal
  must not tell that something exists.
* Texts go through `t('…', ['name' => $value])`, HTML through `Html::…`, so nothing has to be escaped by hand.
* Never copy code from the edition of 2008 (it has no licence) or from other platforms. Ask the owner before deleting
  original files of 2008.
* Never write secrets, passwords or anything about people into the repository. It is public.

## What has cost time before

* `t` is a function of the namespace: `array_map('t', …)` fails, a closure works. `Html::of('b')` makes an element; a
  plain text is just a string; in an array with names as keys, a string is an attribute.
* In `collective/` write `\Collective_Settings` and `\Collective_Jobs`: `Settings` and `Jobs` are folders with words.
* A folder that extends another has its functions as well (Import → Work → Idea; Person, Space, Chat → Idea), so a new
  name must not mean something else there. No function may be called `named`. Inside of a class, call
  `Reader::find('Folder', 'name')(…)`. Properties of an idea that are not to be saved must be declared `public`.
* What visitors can begin has to be allowed in a test: `welcomes('post', 'reply', 'publish')`.
* A new network asks for each thing who can see it (`privacy` is `chosen`), but the networks of the examples and tests are
  open (`clear()` sets `everyone`): `Setting::set('privacy', 'chosen');` for the other case.
* On a page, names become links only with `$idea->leads()`: visitors must never meet a door that is closed to them.
* `docs/REFERENCE.md` is written by `php build/docs.php`: never wrap it, and run that again after each new function.
* Examples: each line stands alone, and a line that ends in `;`, `{` or `}` prepares. Left of `→` stands one expression.
  They must not depend on the time of day, on the order of numbers, or on who is signed in, unless
  `Person::current(ada());` stands before. `make('post')` has the title "Post". In the example network ada blocks cora,
  and the space "Rose growers" takes only some kinds.
* What the program keeps in an idea for itself is listed in `Idea::INNER` or begins with `_`. No field may be called like
  something that is counted (`Idea::COUNTS`). `test/needs.php` checks both.
* `Link::add()` again without a number loses the place in the order. After changing what a role depends on:
  `Person::forgetRoles()`. A changed place, parent or audience does the rest in `Idea::save()`.
* `Config::save()` merges: use names as keys, and `null` to remove something.
* The address of a visitor is `Request::address()`, never `REMOTE_ADDR`.
* Styles never depend on the level of a heading. Whatever scrolls sideways needs `position: relative`.
* The tests run as root on some computers: "cannot be written" has to be tried with a path below a file.
* A new icon: name it in the program, then `python3 build/icons.py`.
* PHP notices changed files within two seconds: wait after `start.sh`.
* In tests, `$visitor->answers(['title' => 'Tea'])` walks through a wizard, whatever it asks first.
* Look up an action that somebody has named with `Action::known()`, never with `Actions::find()`: a button that they
  cannot see must not be noticed, in no way at all.
* What an action is sent besides its fields has to stand in its fact `takes`. A closure in the facts of a word counts as
  its function of that name.
* The world of the tests has buttons. Whatever becomes an action there has to be tried in `test/words/History/undo.php`
  as well.
* `static fn` in an example keeps the values from the moment when it was made.
* `part` and `_form` are taken in every address. A preparing line of an example (`;`, `{`, `}`) must have no comment
  behind it. Each test begins with an empty data base, and with no work waiting.
* The questions of a format are changed only through `Kind::asks()`; answers of another kind get another name by
  themselves (`Kind::keepApart()`), so ask for the name again afterwards.
* A list with conditions belongs into `View`; its line and its questions come from `View::line()`, `set_view`, `only`.
* Every entry of a menu needs a short name (`Menu/key.php`), so that it can stand in a toolbar; `test/words/Menu/key.php`
  tries them all. How the parts of a menu are called stands once, in the fact `doors`.
* What points to an idea by its number, also in a list or in rows, goes through `Import/pointing.php`; otherwise it leads
  elsewhere after a move. `php test/move.php` (five seconds) shows it.
* `bash test/bench/start.sh fresh` begins the example network anew, with all formats and open to everybody.
* `part`, `_form`, `_all` (take everything that is suggested) and `_suggested` are names that every form keeps for itself.
* What asks the menu where something stands while the menu asks a page what is on it goes in circles: `Menu/made.php`
  makes no page while it is making one. Look up a function with `Menu::way()`, on a menu that is on no page.
* An action that does others passes on `$outcome->via`, so that "Undo" finds all of it together.
* An example (`collective/Examples`) is only a list of answers. `php test/examples.php forum` follows it from the first
  step to the last in two ways (`SHOW=1` prints each page).
* A page that is still open runs with old scripts after an update (`Scripts/renew.js` looks after that). What a script
  keeps in the browser has to say from which version it is.

* A menu or a part of it gets another name or place: one line in `Menu/moved.php` and a word in `Renewals`, because people
  have the old name in their toolbars (`Renewals/tree.php`).
* A file of facts with a closure that uses `t()` or a type of the program needs `namespace Collective;` at its top.
* A page with the fact `inner` cannot be opened by its address. `Menu::here($page)` are the menus of a page,
  `Menu::at($address)` those of an address; both go by `Person::current()`.
* An icon is found by `build/icons.py` where it stands in quotes behind `icon`, in doors, and in lists of answers.
  `php test/listen.php` says when one is missing.
* `test/bench/use.js` with `--mac` pretends to be a Mac, for the keys that are different there.
* GitHub runs `check.sh tests` with five versions of PHP, each part of a test alone: a test must not depend on what
  another part has left. Its web servers have Xdebug, which ends PHP when a file is read with `@` that is not there: ask
  `is_file` first.

## Talking with the owner

Plain sentences that read well by ear: no tables, no code, pictures described in words. Say what is different for people,
what is not done yet, and which decision is needed, if there is one. Ideas of one's own are welcome and need no question.
