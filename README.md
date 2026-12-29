# Collective

**Your own social network, on ordinary web space.** People post, talk, meet in spaces of their own, and take their ideas
with them whenever they like. It needs PHP, nothing else: no command line, no build step, no service in between, not even
a database.

It is on its way to being a platform of questions, answers and purpose: a blank is a question, what somebody puts into it
is the answer, and the sentence around it is the purpose. [The plan](docs/ROADMAP.md) says what that means.

![The front page of a network](docs/pictures/home.webp)

| Writing | Managing | On the phone |
|---|---|---|
| ![The editor](docs/pictures/writing.webp) | ![The manager](docs/pictures/manage.webp) | ![The front page on a phone](docs/pictures/phone.webp) |

## Where it stands

There are two editions in this repository:

* **The edition of 2008, repaired.** The original application, which needed a hosting platform that no longer exists. It
  runs again on any web space with PHP 8.1 or newer. Networks that use it go on as they are, and whoever wants to see it
  live opens `install.php?edition=2008` ([how](docs/DEPLOY.md#the-original-of-2008-live)).
* **The new edition**, in the folder [`collective/`](collective). It is written from scratch and grows with every step
  below. New networks are set up with it, and it does not need any file of the other one.

### Done

* Installed with four answers, in the browser or in a terminal, without preparing a database; the network finds out what
  the host can do and says where to switch on the rest
* Runs on shared hosting: work in the background with or without a cron job, large uploads, e-mail from any account
* One editor with 150 tools for rich text, HTML, Markdown and BBCode
* Kinds of content that you make yourself, without code, or take from a shelf with 30 of them, from posts, photos and
  events to polls, courses and jobs; own roles and ways of sorting
* Albums, folders, projects and collections that hold everything, can be attached to everything, and stand on a shelf on
  every profile and in every space
* Steps to tick off, alone or with others: who does it, until when, how far it has come, and one list of what is still
  to do
* One manager for contents and people: filter, sort, group, change many ideas at once
* Everything for programs as well: `/api` in front of any address, with keys that members make themselves and that can
  do only what they were made for
* **A blank slate:** a new network has nothing ready-made in it. You make it value by value: what people can add, what
  it holds, how it is shown, what can be done with it. Everybody else, visitors too, sees exactly what you have built
* **You build the questions:** a format is a list of questions that you write yourself, one by one: how each is asked,
  which of more than 40 kinds of answers it wants, whether it is needed, and after which answer it comes. Profiles are
  built the same way
* **One question at a time:** everything works like a setup wizard, from joining to the last setting. Before the first
  question stands what is going to happen, which questions follow and why, with the way back to where you were. An
  answer is kept before the next question comes, "Previous" goes back, and at the end every value can still be changed
* **One tree of menus, like that of a program:** File, Local, View, Build, People, Settings and Help hold everything
  that can be done. First comes where you go, then what you do there, then how, and each function has one place and no
  second one. The key for menus or the right button opens the branch for the one thing that you are on. All of it can be
  worked by keyboard, with the mouse or a finger, and by ear; a field finds every function by its words; and what is
  asked comes in a window that keeps your place. A page itself holds what somebody has put there, and nothing else
* **Toolbars and menus of your own:** any function, page, list, button or whole menu, in the order that you like: in a
  row below the menu, as a menu of its own, first in the menu of the thing that you are on, on one page or at the end of
  every page, for yourself or for everybody, with keys that you choose. The menu at the top can be put together in the
  same way
* **Sixteen examples that show how something is built:** a forum, a blog, events, a recipe book, small ads, a look, a
  whole network as in 2008. Each step says why it is there and where it stands in the menu, with an answer suggested for
  every question; follow them one by one, or have all of it built and change it later
* **A draft until you have said who can see it:** that is the last question for everything you make, and nothing is chosen
  beforehand. Visitors and search engines find what has been opened for them, piece by piece, and nothing else
* **Pages built from parts:** write something, and it stands on the page that is open: a text, a list that keeps itself
  up to date, or anything that exists already. Each part has its place and its own answer to who can see it. Any page or
  list can be the first one, for everybody or only for yourself, and whatever has been built can be kept as a template
* **Buttons of your own:** what one says, and what happens then: something opens, something can be added, something is
  done, it is remembered who has pressed it, or a value changes. It stands on a page, or on every idea of a format, on
  every space or profile, only where your conditions are met, and only for those for whom it leads somewhere
* Everything in a terminal as well: `php collective.php post "Hello"`, `photos --sort=popular as csv`, or a conversation
  that asks what is missing
* "Undo" after everything: a post, a comment, an order moved by hand, a hundred ideas changed at once; and "Do it again"
* Permissions for each action, role and kind of content, for the network and for each space
* Sentences with blanks that others fill in, and that bring together those who say the same, or something different
* Visitors can get an account; what else they can begin before that, an answer, a comment or a vote, you decide for each
  format
* Search, suggestions, trends, notices here, by e-mail and on phones, installable as an app
* Sitemap, structured data, feeds in every format, embedding, sharing with about 25 other networks
* Bringing ideas in from about 25 other networks and programs, with a look at what was found before anything happens
* Taking everything along in 17 formats; a whole network can move with people, memberships, likes, settings and addresses

### Now

* Automations: when something happens, or at a certain time, something else is done by itself. They are built in the
  menu like everything else, say what they have done, and can be taken back
* More parts for a page: questions, groups, a search field, messages and notices; and home pages of one's own
* Deleting something with contents: they go along or stay, and one sees before what hangs on it
* Moving from the file with the data to a database of the host, with one form

### Next

* **Living sentences for everything:** "When ___ shares ___, show it to ___." Whoever fills in a blank has built
  something; the sentence, its structure and its result are three views of the same
* **Places to meet:** an open sentence wherever people come together, made from what they have in common
* **One language for everything:** all names in every form, which owners can change in every language; the same questions
  for everything new; an idea becomes a person, a place, an event or a belonging by what is attached to it
* **Everything is a template:** pages, menus, lists, forms, down to a single value and its place, for owners and members
  alike. Every feature is a module, and one editor changes them all, by hand or by saying what is wanted. One puts in
  what one has, and the fitting fields form around it; a guide asks for the rest, one sentence at a time
* **Nothing held back in silence:** everything says what one can do with it and what not, who has decided that, and who
  can change it. Before a change, one sees what hangs on it and chooses what becomes of each part
* **Many more ways to show a list:** magazine pages, maps, mind maps, project plans, shelves, charts and others, each of
  which can be heard as well as seen
* **Numbers that explain themselves:** attached to anything, or the beginning of something new; each says what it counts,
  why it is where it is, and how to change it. Lists, spaces and whole networks can connect what they know wherever they
  have something in common
* **Going live:** picture, sound, screens, files and words at the same time, as far as the host can do it. Everybody has a
  say in what others see, what is recorded and what is kept; how something came about can be played back, step by step
* **An assistant at every step, if one is connected:** it drafts what fits into the blank in front of you, from a single
  word to a whole space, for one idea or for thousands. It sees what is around it and what you are allowed to do, and
  nothing counts before you have seen it
* **One place for the messages and posts of all networks:** what you write goes where you want it, and what is answered
  there arrives here, whatever language these networks speak with each other
* Files of any kind, code in any language, the fediverse, forums, wikis, working together, money, updates that a main
  network passes on, and every device that has a browser

The whole plan, with what works and what is only designed, is in [docs/ROADMAP.md](docs/ROADMAP.md). What has changed so
far is in [CHANGELOG.md](CHANGELOG.md).

## Start

1. Upload one file, [`install.php`](install.php), into the main folder of a domain or subdomain, and open it. It gets
   the rest by itself.
2. Enter the name of the network, your name, your e-mail address and a password.

That is all. The network keeps its data in a file on the server; if you have a MySQL (5.7 or newer) or MariaDB (10.3 or
newer) database, choose it under "More options". You need PHP 8.1 or newer, and Apache, LiteSpeed or nginx. The page says
what is missing, and what to do about it.

In a terminal, the same questions are asked by

    php install.php

To try it out on your own computer, without a web server, start `php -S localhost:8000 index.php` and open
http://localhost:8000. With Docker, `docker compose up -d` does the same with everything the network can use.

[docs/DEPLOY.md](docs/DEPLOY.md) is the guide for hosts: where to click in the panels of hosts, the rules for each web
server, e-mail, https, new versions, safe copies, moving, and getting back in.

## For people who build

* [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md): how the new edition is built. One function per file; names read like
  sentences: `collective/Idea/save.php` is `$idea->save()`, `collective/Actions/like/` is the button "Like".
* [docs/REFERENCE.md](docs/REFERENCE.md): every function and every word with one sentence, made from the files
  themselves.
* [CLAUDE.md](CLAUDE.md): how to go on working on it, from the first command to the last check.
* [docs/COMPARISON.md](docs/COMPARISON.md): what other platforms offer, and where it is planned here.

| Folder | What is in it |
|---|---|
| `collective/` | the new edition |
| `runtime/` | the foundation for both editions: database, files, mail, sessions, jobs |
| `private/`, `files/` | what belongs to one network: settings and data, which nobody can open from outside; uploads |
| `lib/`, `widgets/`, `instances/`, `xn_resources/` | the edition of 2008 |
| `build/`, `test/` | the package for hosts; checks for both editions |

### Checks

Every function has examples in its comment, and these examples are the tests. They run with each change that is saved
here, for each version of PHP and on both databases. `bash test/bench/check.sh` does all of it at once, in about four
minutes. These are its parts:

* `php test/words.php`: all examples of the new edition; with names behind it, such as `Text Idea`, only those of some
  folders
* `php test/forms.php`: answers every question there is, one after the other, and looks whether everything arrives
* `php test/examples.php`: follows each of the sixteen examples from the first step to the last
* `php test/move.php`: moves a whole network, and what one member has made in 13 formats, and compares
* `php test/rights.php`: builds networks by chance and compares every list with every single permission
* `php test/listen.php`: goes through all pages and reads them the way a screen reader does
* `php test/needs.php`: whether each part of PHP that is used has a check that names it
* `php test/install.php`: installs the package in every way, moves it, repairs it, and uses it; the original of 2008 as
  well, with the whole story of its members
* `php test/servers.php`: asks Apache, LiteSpeed, nginx, Caddy, lighttpd, PHP and the container the same questions
* `php test/runtime/run.php`: the foundation
* `php build/docs.php --check`: whether the documents still say what the program says
* `node test/editor.js`: the editor, in a real browser (needs Playwright)

## Licence

The owner of the project has not chosen a licence yet, so all rights are reserved for now. The folders of the edition of
2008 contain the work of its original authors; the new edition does not use any of it.
