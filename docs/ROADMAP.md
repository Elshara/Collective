# Plan

What Collective is meant to become, what works already and what comes next. The list follows the wishes of the owner of
the project; it is updated with every larger step.

**Legend:** ✅ works and is tested · 🔨 begun, usable in part · 🧭 designed, not built yet

Two rules hold for everything below:

* **Simple first, everything underneath.** Each page shows what most people need. "More" opens the rest in the same
  place, with the same lists, menus and forms everywhere.
* **One way for all.** What a person can do with a button can also be done to many things at once, by an automation, by a
  program over the API and by the assistant. All of them ask the same permissions and leave the same traces in the history.

## 1. Runs on ordinary web space

| | |
|---|---|
| ✅ | PHP 8.1 or newer and MySQL/MariaDB are enough. No Composer, no command line, no build step |
| ✅ | Installation in the browser, with a check of the host and clear messages about what is missing |
| ✅ | Tasks in the background with a cron job, or without one while visitors use the site |
| ✅ | Large files are uploaded in parts, whatever limit the host has set |
| 🔨 | The new edition can be chosen during the installation |
| 🧭 | Updates with one click: signed packages, backup before, way back afterwards |
| 🧭 | Several networks in one installation, each with its own address, people and look, or sharing them |
| 🧭 | Taking over the contents of a network that runs the edition of 2008 |

## 2. Writing

| | |
|---|---|
| ✅ | One editor with four ways of writing: as it looks, HTML, Markdown, BBCode; the text comes along when you change |
| ✅ | About 150 tools, every one reachable by keyboard and explained to screen readers |
| ✅ | Nearly every element, attribute and style that browsers know, cleaned so that nobody can harm others |
| ✅ | Own programs (HTML, CSS, JavaScript) run in a sealed frame |
| ✅ | Pasting from Word, Google Docs, spreadsheets and web pages; pictures inside of pasted text are kept |
| ✅ | Drafts, undo, versions, outline, search and replace, checks for accessibility, import and export |
| 🧭 | **Modes for code** (39): each language is one small file that is loaded when it is needed. Pasted code is recognised, coloured and, where that is safe, shown as a result. Blocks can have values that others fill in. Members add modes themselves |
| 🧭 | **Working together in real time** (40): several people in one text, table, board, layout or setting, with carets, comments and suggested changes |

## 3. Contents and people in one manager

| | |
|---|---|
| ✅ | One kind of list for everything: filter, sort, group, search, choose a display, save the result |
| ✅ | Actions for one thing, for many, or for everything that a filter finds; large jobs go on in the background |
| ✅ | Permissions for each action, each role and each kind of content, for the network and for each space |
| ✅ | People: roles, invitations, approval, suspension until a date, reports, history of everything |
| ✅ | Own kinds of content, reactions, roles, actions and views without code |
| 🔨 | Import and export of everything, as table, as data and as web page |
| 🧭 | **Query builder** (34): any question a database can answer, for each field, within what the role may see; the same question works in a page, a block, an automation and the API |
| 🧭 | **Boards, calendars and timelines** where dragging changes the field behind it |
| 🧭 | **Queue** (36): send anything to the background, watch it, pause it, move it up, plan it, repeat it |
| 🧭 | **Versions of everything** (38): compare, go back, branch, remix with credit, clone with control over what comes along, switch between configurations, templates of every kind |

## 4. Finding contents and people

| | |
|---|---|
| ✅ | Search with suggestions; feeds "for you", "following" and "new"; what is trending, discussed, quiet, coming up |
| ✅ | Suggestions of people, spaces, tags and similar contents, and the reasons for them |
| ✅ | Eighteen measures by which every list can be sorted, and own formulas |
| 🔨 | Notices about everything that concerns you, by page and by mail; push notices are planned |
| 🧭 | Directory of directories: spaces, networks, feeds and accounts elsewhere, in the same lists |

## 5. Being found

| | |
|---|---|
| ✅ | Readable addresses, titles, descriptions, preview pictures and structured data for every kind of content |
| 🔨 | Sitemaps, feeds and IndexNow for the new edition (the edition of 2008 has them) |
| 🧭 | Pages for tags and places, `llms.txt`, translations with `hreflang`, a check that says what to improve |

Nobody can promise a place in the results of a search engine. Collective takes care of everything on the site's side.

## 6. Files of any kind

| | |
|---|---|
| ✅ | Pictures in several sizes, sounds and videos with an own player, descriptions for people who cannot see them |
| 🧭 | **Recognising** (26) about 1600 endings and the usual types by their contents, not by their name |
| 🧭 | **Checking**: damaged files, wrong types, macros, scripts in PDFs, archives that explode, viruses where the host has a scanner |
| 🧭 | **Showing**: tables, documents, slides, books, code, archives, 3D models, maps, notes, fonts, calendars, contacts … in the page |
| 🧭 | **Changing** (37): tables, texts, pictures, sounds, archives; every change is a new version |

Some formats belong to a single program and cannot be shown or changed by anybody else. For those there is a card with
facts, a preview if the file contains one, and new versions by upload.

## 7. Spaces, forums, wikis, layouts

| | |
|---|---|
| ✅ | Spaces made by members, with their own contents, roles, rules, questions for newcomers and look |
| 🧭 | **Forum features** (30): boards in boards, sticky and closed topics, prefixes, quoting several answers, ranks, reputation, warnings with points, unread marks, who is online, word filter … |
| 🧭 | **Wiki pages** (31): change every part, compare, suggest, discuss; guests may contribute with an account from elsewhere |
| 🧭 | **Free layouts** (32): grid, columns, layers and shapes by dragging or by keyboard, for each size of screen |
| 🧭 | **Stages** (35): every thing, file, button or answer can be a place where somebody sets what happens, alone or making room for others |
| 🧭 | **Guides** (33) that show the way on the page itself, notice what is done, and can be left at any time |

## 8. Connections

| | |
|---|---|
| 🧭 | **Automations** (22): when something happens, if conditions hold, do something; also at a time, by webhook, by own buttons |
| 🧭 | **API** for everything, webhooks in both directions, Webmention, WebSub, Micropub, MetaWeblog, RSS and Atom |
| 🧭 | **Fediverse** (23): ActivityPub in both directions, usable with the apps that exist for Mastodon |
| 🧭 | Bluesky (AT Protocol), Matrix, Telegram, Discord, Slack; posting in several places at once |
| 🧭 | Import of archives from Mastodon, X, Facebook, Instagram, WordPress, Tumblr, Reddit, Blogger, phpBB and others; chains of migrations |
| 🧭 | **Tools on demand** (41): tools in the browser, on the server and from outside, each described once, switched on per role and project, used by people and by the assistant |

## 9. Earning money

| | |
|---|---|
| 🧭 | Prices, tips, subscriptions, tickets, funding goals, points, credits, affiliate links, commissions (25) |
| 🧭 | Payments straight to the person who earns them; money, points and crypto in one account book |

Card payments always need a company that is licensed for them. Points and payments with crypto work without one.

## 10. Assistant

| | |
|---|---|
| 🧭 | Chat with your network: the assistant uses the same actions as you, with your permissions, and asks before it changes something (28) |
| 🧭 | Own key for the service of your choice, or a model on your own server; other assistants can connect (MCP) |

## What will not come

* **Code of others in PHP or other server languages will never run on the server.** Such code is shown in colour, and can
  run in the visitor's browser where that is possible.
* Integrations of 2008 that do not exist any more: Flash, Java uploads, Google Maps 2, OpenSocial.

## Order of the next steps

1. Pages the new edition still lacks: tags, feeds, sitemap, installable app, import and export; choosing it in the installer
2. Files of any kind, and modes for code
3. Queue, automations, API and webhooks
4. Fediverse and other networks
5. Query builder, versions, working together
6. Forums, wikis, layouts, stages, guides
7. Money, updates, several networks, assistant, tools on demand
8. Documentation for members, owners and builders; translations

The numbers in brackets are those of the list of tasks used while building.
