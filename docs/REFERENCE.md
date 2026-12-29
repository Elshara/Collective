# Reference

Every function and every word of the program, with the sentence that stands in its own file. The name of the folder and
the name of the file are the name of the function: `$idea->save()` and `Idea::save($idea)` are both
`collective/Idea/save.php`, where examples show what it returns. How it all fits together is in
[ARCHITECTURE.md](ARCHITECTURE.md).

This page writes itself: `php build/docs.php`. To find something, search it: `grep -i "permission" docs/REFERENCE.md`

<!-- made: reference -->

## Functions

### Account

What somebody needs to sign in: a name, an e-mail address and a password.

* `browser(string $text): string` Says in words which browser somebody uses.
* `check(string $password, string $email = ''): void` Checks whether a password is good enough: long rather than strange, and not one of those that everybody tries first.
* `confirm(Person $person, string $email): void` Notes that an e-mail address belongs to a person, and uses it from now on.
* `door(string $way = '', array $values = []): Html` Shows the way in: the first question of joining, or of signing in where nobody can join without an invitation; and beside it the way to the other one.
* `enter(array $account, Outcome $outcome, string $go = '', string $begun = ''): Person` Lets somebody in whose account has been checked, unless the person has been suspended, or still has to enter a code from the phone.
* `erase(Person $person, bool $withPosts = true): void` Removes a person and the account from the network, with everything that the person has made or without a name on it.
* `find(string $name): ?array` Finds an account by its e-mail address or its name, or returns null.
* `invent(): string` Invents a password that nobody can guess, for those who have not chosen one.
* `key(string $purpose, string $name, string $path, int $seconds, string $data = ''): string` Makes an address with a key that is sent by mail: for a new password, for confirming an e-mail address.
* `letter(string $email, string $subject, array $lines, string $button = '', string $address = '', array $options = []): bool` Sends a letter to the address of an account: a sentence or two, a button, and a reason.
* `make(array $values): Person` Makes an account and the person who belongs to it.
* `name(string $title): string` Returns a name for the address of a person's page that nobody has yet, made from what the person is called.
* `open(string $name, string $password): array` Checks a password, and returns the account.
* `opened(string $purpose, string $key, bool $isUsed = false): ?array` Returns to whom a key belongs, as made by Account::key(), or null.
* `prove(Person $person, string $password, string $field = 'password'): void` Makes sure that whoever wants to change something important knows the password.

### Action

Does what the words in Actions/ describe: checks permissions, reads the answers, keeps the history, tells others.

* `allow(Word $action, array $ids, array $values = []): array` Returns the ideas with which somebody may do something now, or says why not.
* `answer(Page $page, Word $action, array $ids, array $values, ?Wizard $wizard = null): mixed` Does what a form has asked for, and leads on: to what has been made, or back to where the person came from.
* `apply(Word $action, Idea|array|null $about, array $values, Outcome $outcome, string $via): void` Does an action with one idea (or, for some actions, with several together or none), after everything has been checked.
* `ask(Page $page, Word $action, array $ids, array $values, array $problems = [], ?Wizard $wizard = null): Html` Makes the page on which an action asks what it needs to know, one question at a time, or whether one is sure.
* `asks(Word $action): bool` Returns whether an action asks something before it does anything.
* `begin(Page $page, Word $action, array $ids, array $values, ?Wizard $wizard = null): mixed` Asks a visitor who has begun something who they are.
* `begins(Word $action, Idea|string|null $about = null, ?Person $person = null): bool` Returns whether somebody without an account may begin something here and join on the way: the format says so, everybody can see it, every member may do it, and anybody can become a member.
* `begun(mixed $code): ?array` Returns what a visitor has begun, from the code under which it waits: ['action' => …, 'ideas' => […], 'values' => […]], or null if it is too old or not from here.
* `button(Word|string $action, Idea $idea, array $look = []): Html` Makes a button for doing something with an idea.
* `entry(Word $action, ?Idea $idea = null, array $given = []): array` Describes an action as an entry of a menu (see Entry): with an idea, what can be done with that.
* `fields(Word $action, array $ideas = [], array $values = []): array` Returns the questions that an action asks, as fields.
* `fits(Word $action, ?Idea $idea = null, ?Person $person = null, array $values = []): bool` Returns whether an action can be offered to a person: it is made for this kind of idea, it makes sense now, and the person may do it.
* `form(Word $action, array $ideas = [], array $values = [], array $problems = [], array $look = []): Html` Makes the form for an action: one question at a time, see Wizard; or a line in a page that asks for one thing and stays there; or only the button, if there is nothing to ask.
* `ideas(array $sent, int $most = 10000): array` Returns the numbers of the ideas that somebody has chosen for an action
* `isOn(Word $action, Idea $idea, ?Person $person = null): bool` Returns whether something is "on" that can be switched on and off: liked, followed, pinned.
* `isPrivate(Word $action): bool` Returns whether it is nobody else's business that somebody has done this: whom they block, what they report, save or vote for.
* `known(string $name, ?Person $person = null): ?Word` Returns an action by its name, as somebody has said it, or null.
* `mayEver(Word $action, Person $person): bool` Says whether somebody can ever do something with an idea, whichever it is: with one of their own, with one of a friend, or with all of them.
* `message(Outcome $outcome): string` Says what an action has led to, in one sentence.
* `offers(Idea $idea, ?Person $person = null, ?string $group = null, array $values = []): array` Returns the actions that a person can do with an idea, in their order: name => Word.
* `oneAnswer(Word $action, ?Idea $idea, array $given): ?array` Returns the entry that gives one answer at once, as it stands below its question in a menu
* `parts(Outcome $outcome): array` Returns what a page has to change after an action, so that it need not be loaded again
* `preview(Word $action, array $ideas, array $values): Html` Shows what somebody is about to post.
* `refusal(Word $action, Idea $idea, Person $person, array $values = []): string` Says why somebody cannot do something with an idea: not signed in, not to be seen, closed, not possible, or not allowed.
* `respond(Page $page, Word $action, Outcome $outcome, array $values = []): mixed` Says what has come of an action, and leads on: to what has been made, or back to where the person came from.
* `resume(?array $begun, Person $person, Outcome $outcome): bool` Does what somebody has begun before joining or signing in, and leads to it.
* `run(string $name, Idea|array|null $about = null, array $values = [], ?Person $person = null, string $via = 'page', bool $isRead = false): Outcome` Does something: with one idea, with many, or without any.
* `same(Word $action, array $ids, array $values = []): Html` Says how a program or a terminal does an action: with what has been given already, and an ellipsis for what is asked.
* `toggle(Word $action, Idea $idea, array $values, Person $person): void` Makes or cuts a connection between the person and an idea: likes, saves, follows.
* `used(Word $action, Idea $idea, ?Person $person = null): ?int` Returns when a person last did something with an idea, or null.
* `values(Word $action, ?Idea $idea = null, array $given = [], array $only = []): array` Describes every value that an action can change as an entry of a menu: what it is called, how it is now, and the address of its question, which is asked by itself.
* `ways(Outcome $outcome, bool $isSeen = false): array` Returns where people can go on after an action: to have a look at what has been made or changed, to what often comes next, or back to how it was.

### Api

The network for programs: every address below /api.

* `act(Page $page, string $name, array $sent): array` Does an action for a program, and says what has become of it: the same message as on the page, what is wrong by question, what was made, and how to take it back.
* `action(string $name): Word` Returns the action that a program has named.
* `both(string $path, string $command, array $values = []): Html` Shows how a program does something, and for those who look after the server also how a terminal does it: both can be copied.
* `copied(string $text, string $title, string $button): Html` Shows a text that people take along to another program, with a button for copying it.
* `describe(Page $page): array|string` Describes everything that the present key can do: as OpenAPI, which programs and tools understand, or in plain words (?as=text).
* `explain(string $name, ?array $chosen = null): array` Explains one action to a program
* `form(): string` Returns the form in which a program wants its answer, from the header "Accept"; nothing means JSON.
* `keep(Page $page, ?string $body = null, string $name = ''): array` Keeps files that a program sends to /api/files, and returns their numbers.
* `look(Page $page, string $path, array $query): array|string` Shows an address of the network to a program: a list with its ideas, one idea, or a page as a text.
* `request(string $path, array $values = [], string $key = 'YOUR-KEY'): string` Writes the request with which a program does the same, as a command that can be tried in every terminal.
* `same(string $request, string $command): Html` Says how the same is done by a program, and in a terminal: one quiet line that opens.
* `sent(?string $body = null): array` Returns what a program has sent: as JSON, or in the way of a form.
* `serve(string $path, ?string $body = null): int` Answers a program.
* `told(?Pass $pass, array $lists, array $actions): string` Explains the API in plain words: whose key it is, how to read, how to do something, and what there is.

### Archive

Several files in one

* `ending(int $count, int $size, int $at): string` Returns what stands at the very end of a ZIP archive: how many files it has, how long the list is, and where it begins.
* `entries(Archive $files): array` Returns what an archive contains: name => size and place.
* `has(Archive $files, string $pattern): bool` Returns whether one of the files in an archive fits a pattern.
* `head(string $name, int $time, int $method, int $crc, int $packed, int $size, bool $isLater = false): string` Returns what stands before a file in a ZIP archive.
* `listed(string $name, int $time, int $method, int $crc, int $packed, int $size, int $start, bool $isLater = false): string` Returns the line for a file in the list at the end of a ZIP archive.
* `names(Archive $files, string $pattern = ''): array` Returns the names of the files in an archive, all or those that fit a pattern.
* `pack(iterable $files): Generator` Packs files into a ZIP archive, piece by piece, so that a large one never has to be in the memory or on the disk.
* `parts(Archive $files, string $name): Generator` Reads a file in an archive piece by piece.
* `stamp(int $time): array` Returns a time as ZIP archives write it: two numbers, for the time and for the day.
* `take(Archive $files, string $name): string` Returns the path of a file from an archive: the file itself if there is only this one, otherwise a copy that disappears when the work is done.
* `tar(string $path): array` Reads what is in a TAR file: name => size, place.
* `text(Archive $files, string $name, int $most = 100000000): string` Returns the contents of a file in an archive.
* `type(string $path): string` Says how several files have been put into one, by what the file begins with: zip, tar, gz, bz2, 7z, rar, or '' if it is an ordinary file.
* `unpacked(Archive $files): array` Unpacks a file that has been made smaller with gzip, and returns what is in it: one file, or those of a TAR archive.
* `zip(string $path): array` Reads the list at the end of a ZIP file: name => size, packed size, method, place.

### Button

Buttons that people make.

* `address(Idea $button, ?Idea $on = null): ?string` Returns where a button leads the current person: to what it opens, or to the first question about what it adds.
* `among(array $kinds): array` Returns what can decide on which ideas of some formats a button stands: the fields that all of these formats have, name => Field.
* `changes(array $kinds): array` Returns the values that a button can change in ideas of some kinds: name => field.
* `counts(int $idea, array $others = []): array` Returns how many people have pressed the buttons that remember it, by the name of the button.
* `deeds(array $kinds, ?Idea $idea = null): array` Returns what a button can do with ideas of some kinds, or with one idea: name => what the program can do with each of them, either for every member or for those who look after them.
* `door(string $key): ?array` Describes one thing that a button can open, by its key: how it is called, its picture, and a few words about it.
* `doors(): array` Returns what a button can open: pages and lists that somebody has built, everything of one format, one idea that exists, the pages of the program, and any other address.
* `entry(Idea $button, ?Idea $on = null): ?array` Describes a button that somebody has built as an entry of a menu (see Entry): there it does the same as where it stands.
* `facts(array $own): ?array` Returns the facts of the action that a button is when it does something of its own, or null if it only leads somewhere.
* `on(Idea $idea, ?Person $person = null): array` Returns the buttons that stand on an idea because of its format, for somebody: id => button.
* `places(): array` Returns on what a button can stand, besides pages: on the profile of everybody, on every space, on each idea of a format, and in the menu at the top.
* `reaches(Word $action, Idea $idea, Person $person): bool` Returns whether a button that somebody has made works with an idea for somebody: it stands there, and this person can see it.
* `renewed(Outcome $outcome): array` Returns the buttons that look different after something has been done, by where they stand on the page that is open: the one that was pressed, and those that do the same with the same idea.
* `row(Idea $on): Html` Shows the buttons that somebody has built for the format of an idea, in a row of their own: above what can be done with everything, on profiles, on spaces, on tiles.
* `says(Idea $button): string` Says in a few words what happens when somebody presses a button.
* `show(Idea $button, ?Idea $on = null, array $look = []): Html` Shows a button that somebody has made, where it stands; nothing if the current person cannot do anything with it.
* `shown(Idea $on): array` Returns the buttons of its format as they are shown on an idea, for the current person: only those that lead somewhere or do something.
* `target(Idea $button, ?Idea $on = null): ?Idea` Returns what a button is about: what has been chosen for it, otherwise what it stands on.
* `why(Idea $button, ?Idea $on = null): string` Says to whoever has made a button why they do not see it as others do, or '' if they do.

### Cache

Keeps what takes long to make, next to the settings, where no browser can get it.

* `forget(string $name): void` Forgets what has been kept under a name; "sitemap*" is everything that begins like this.
* `of(string $name, int $seconds, Closure $make, ?int $ifEmpty = null): string` Returns what has been kept under a name; if it is older than some seconds, it is made anew.

### Cbor

Reads CBOR, a compact form of JSON that Bluesky, passkeys and small devices use.

* `read(string $data, int &$at = 0): mixed` Reads one value in CBOR (RFC 8949) and moves $at behind it.

### Chat

Conversations between two or more people, which nobody else sees.

* `between(array $people, string $title = ''): Chat` Returns the conversation of some people, or starts one.
* `bubble(Idea $message): Html` Shows one message of a conversation.
* `people(Chat $chat): array` Returns the people in a conversation.
* `read(Chat $chat, Person $person): void` Notes that somebody has read a conversation up to now.
* `title(Chat $chat, Person $person): string` Returns how a conversation is called for somebody: its name, or the names of the others.
* `unread(Person $person): int` Returns in how many conversations there is something new for a person.
* `write(Chat $chat, Person $person, array $values): Idea` Adds a message to a conversation.

### Checkup

Finds out how the host and the network are.

* `all(string $which = 'quick'): array` Checks everything: 'before' there is a network, 'quick' (slow checks give their last result) or 'all'.
* `isReady(array $found): bool` Whether a network can run on this host: nothing that is needed is missing.
* `last(): array` Returns what the last complete checkup has found.
* `note(string $name): void` Checks one thing again and keeps the result, without news for the owner: it is the owner who has just changed it.
* `parts(Word $word): array` Checks whether the parts of PHP that a word names are there.
* `shown(array $found): Html` Shows what a checkup has found: what works, what does not yet, and what to do about it.
* `watch(?array $found = null): void` Checks everything, keeps the results, and tells the owner what has changed since the last time.

### Choice

What a person has chosen.

* `fields(string $page): array` Returns the choices on one page of the settings, as fields.
* `set(Person $person, string $page, array $values): void` Notes what a person has chosen.
* `values(Person $person, string $page): array` Returns what a person has chosen on one page of the settings.

### Command

Something that is said in words instead of being clicked

* `act(Command $command, Person $person): Outcome` Does the action of a command.
* `action(Command $command): ?Word` Finds the action of a command, and puts what was said into its place: what stands there without a name are the ideas; for something new, first its kind and then its title or text.
* `explain(Outcome $outcome, array $fields): Outcome` Adds to each answer that is missing or wrong what the question was and what can be answered, for whoever cannot be asked: a command that runs by itself.
* `help(array $words = [], ?Person $person = null): string` Explains the commands: all of them in a few lines, everything of one sort ("actions", "lists"), or one of them with every question that it has.
* `ideas(array $words): array` Returns the numbers of the ideas that are meant: by number, address, name or title.
* `line(Idea $idea): string` Says an idea in one line, with its number in front, because that is what the next command needs.
* `look(Command $command, Page $page, Person $person): View|string` Opens the page of a command: as a list with what has been chosen, or, if it is no list, as a text to read.
* `means(string $word): Idea|Page|Word|null` Returns what the first word of a command stands for: an action, a kind of which something new is to be made, a page, or an idea.
* `missing(Word $action, array $ideas, array $values): array` Returns the questions of an action that still need an answer: name => Field.
* `possible(?Person $person = null): array` Returns the actions that somebody can do by a command or with a program: those that are allowed in general, and those that are allowed with ideas of one's own.
* `read(array $words): Command` Understands words as a command: as whom, what, with which ideas, with which answers, and in which form.
* `run(Command $command, ?Person $person = null): Idea|Outcome|View|string` Does what a command says, and returns the answer: what has become of an action, a list, an idea, or a text.
* `spoken(string $word, array $about = [], array $values = []): string` Writes a command as somebody would type it; the opposite of Command::read().
* `told(Idea|Outcome|View|string $answer): string` Says the answer to a command in plain words, for people who read it or hear it.
* `where(View $view, array $values): array` Makes conditions for a list of the choices in a command.
* `written(Idea|Outcome|View|string $answer, string $form): string` Writes the answer to a command in another form, for programs: json, csv, markdown, or only the numbers of the ideas, which another command can take.

### Condition

Conditions decide which ideas a list shows, when an automation goes on and which fields a form needs.

* `all(array $conditions, callable $value): bool` Returns whether all conditions are met.
* `meets(array $condition, callable $value): bool` Returns whether one condition is met.
* `renamed(array $conditions, string $from, ?string $to): array` Returns conditions in which a field has another name, or without those that ask for it if it is gone.
* `says(array $condition, array $fields = [], ?callable $called = null): string` Says a condition in words: with the titles of the fields, and of their answers.
* `within(array $conditions, string $prefix): array` Writes conditions for the browser: with the names that the controls have in the form, which are longer in a row.
* `written(array $conditions, array $fields): array` Returns conditions the way the program keeps them.

### Database

The place where the data of this network is kept.

* `drivers(): array` Returns the kinds of databases that PHP can talk to here.
* `given(?array $environment = null): ?array` Finds a database that the host has prepared already.
* `here(): Word` Returns the kind of place where the data of this network is kept.
* `isRemote(string $folder, ?string $mounts = null): bool` Whether a folder lies on another computer, which pages reach over a network or through another program.
* `isUsed(?array $settings = null): bool` Whether there is a network in a database already; without settings, in the one that is in use.
* `size(): int` Returns how large the data is, in bytes.
* `try(Word $kind, array $values): array` Tries to use a database: signs in, checks how old it is, and makes a table.

### Entry

What stands in a menu.

* `add(Menu $menu, string $name, array $given = []): ?array` Begins something new
* `at(Menu $menu, string $path, array $given = []): ?array` Leads to an address
* `deed(Menu $menu, string $name, array $given = []): ?array` Does something with what is open
* `do(Menu $menu, string $name, array $given = []): ?array` Does something that is not about one idea
* `idea(Menu $menu, string $id): ?array` Opens an idea
* `insert(Menu $menu, string $name): ?array` Puts something new on the page that is open, if the person may build on it
* `kind(Menu $menu, string $name): ?array` Leads to the list of everything of one format
* `menu(Menu $menu, string $branch): ?array` A menu, or a part of one, that opens inside of another
* `page(Menu $menu, string $name, array $given = []): ?array` Leads to a page of the program
* `run(Menu $menu, string $name): ?array` A work of the browser
* `step(Menu $menu, string $code): ?array` Leads to a step of an example

### Example

What somebody follows step by step: see Examples for what is in one.

* `all(?Person $person = null): array` Returns the examples that somebody can follow, from the first step to the last: name => Word, in groups by what they are good for.
* `at(string $code, ?Person $person = null): ?array` Returns the step that has this short name, for whoever asks, or null if there is none.
* `called(array $step): array` Says what comes of a step, and which picture stands for it: [title, icon].
* `done(string $code, bool|int|string $is, Outcome $outcome): void` Keeps in mind what a step has made, and goes on with the next one; after the last one, it leads to what has been built.
* `fill(mixed $value, array $made): mixed` Puts into the values of a step what the steps before have made: {topic} becomes the name or the number of it.
* `find(string $name, ?Person $person = null): ?Word` Returns an example by its name if somebody can follow it from the first step to the last, or null.
* `found(array $step, Menu $menu): string` Says where the function that a step uses stands in the menus: so whoever has followed an example finds it without one.
* `goes(string $code, ?Person $person = null): string` Returns where it goes on after a step: with the next one that can be done, and after the last one with what has been built.
* `grouped(?Person $person = null): array` Returns the examples that somebody can follow, below what they are good for: purpose => [name => Word].
* `lines(Word $example, ?Menu $menu = null): Html` Shows the steps of an example, one below the other: what comes of each, why, and where one stands.
* `link(string $what): array` Returns the step with which people find something from everywhere: it is put into the row of functions that stands below the menu for everybody, or a row with it is made if there is none yet.
* `needs(array $step): array` Returns the names of the steps without which a step cannot be done.
* `next(Word $example, ?Person $person = null): ?array` Returns the step with which somebody goes on: the first one that can be done and is not done, or null if everything is.
* `note(string $code, bool|int|string $is, ?Person $person = null): void` Keeps in mind what a step has made: the number of an idea, the name of a question, or that it is done.
* `place(array $step): string` Says where somebody is: in which example, and at which of its steps.
* `steps(Word $example, ?Person $person = null): array` Returns the steps of an example as they are for somebody: name => step, with its number (n of all), what comes of it (title, icon), what has been made (made), how it is (state
* `suggest(?array $step, array $fields): array` Puts the answers that an example suggests into the questions of an action: each of them is asked, and the answer is there already.
* `waits(array $step, array $steps): string` Says for which steps a step has to wait.
* `ways(Wizard $wizard, string $name): Html` Returns what can be done with a whole step of an example while one of its questions is asked: take everything as it is suggested, or leave the step out.

### Export

Ideas written into a file: to keep them, to read them elsewhere, or to move to another place.

* `about(Export $export): array` Returns what the formats want to know about the whole.
* `add(Export $export, string $name, string $text): void` Writes something at the end of a file of the package that grows with each idea.
* `again(Export $export, float $seconds = 15.0): Export` Writes a copy anew, with the same choices.
* `append(Export $export, string $name, string $text): void` Writes something at the end of a file in the folder of the copy.
* `begin(Person $person, array $choice, string $format, array $options = [], ?string $every = null): Export` Begins to write a copy with what the person has chosen; see Export/where.php for the choice.
* `belongings(Person $person): array` Returns what the network knows about a person besides what they have made, as files: name => [what it is, contents].
* `choice(array $values): array` Returns what is to be taken along from what a form or an address says: a sealed list ("all"), numbers of ideas ("about"), or "what" with kinds and times.
* `close(Export $export, float $end): bool` Closes the package: packs the files that have grown, notes the pictures and files that are taken along, and writes the list at the end.
* `collect(Export $export, float $end): bool` Writes the numbers of all ideas that are taken along into the folder, one in each line.
* `enter(Export $export, string $name, int $time, int $method, int $crc, int $packed, int $size, string $path = ''): void` Notes a file in the package: writes what stands before it in the archive, and its line in the list at the end.
* `fill(Export $export, float $end): bool` Writes one idea after the other.
* `formats(array $kinds = []): array` Returns the formats in which ideas can be taken along: name => word.
* `ids(Person $person, array $choice): array` Returns the numbers of all ideas that are taken along, the oldest first; those of a list ("view") in its own order.
* `inline(Export $export, string $html): string` Puts pictures into the text itself, so that one file can be read without the network.
* `item(Export $export, Word $format, Idea $idea, array $about, bool $isAnswer = false): void` Writes one idea in the chosen format, and counts it.
* `kinds(Person $person, array $choice): array` Returns what there is to take along: kind => number.
* `links(Export $export, string $text, Closure $where): string` Lets the links of a text lead to the ideas in the package instead of the network.
* `local(Export $export, string $text, string $up = '', int $width = 0): string` Takes the pictures and files of this network that a text shows along, and makes their addresses relative.
* `may(Person $person, Idea $idea, bool $isMove = false): bool` Tells whether a person may take an idea along: always what they have made or look after; what others have made only if everybody can read it anyway.
* `page(Word $kind): string` Returns what the page, the table or the folder with ideas of a kind is called in a package.
* `part(Export $export, string $name): string` Returns what has been written so far with Export/add.php; '' if there is nothing yet.
* `pieces(Export $export, int $first = 0, ?int $last = null): Generator` Yields the finished file, or a part of it, piece by piece.
* `put(Export $export, string $name, string $text, bool $isPlain = false): void` Puts a whole file into the package.
* `rest(Export $export): void` Closes the files that are open, so that the next slice can go on.
* `segments(Export $export): array` Returns of which pieces the finished file consists: [path, where to begin, length], one after the other.
* `send(Export $export): void` Sends the finished file to the browser.
* `settings(): array` Returns what has been set for the network, for another one that is to look and work the same.
* `shown(Export $export, Page $page): Html` The page of a copy: how far it is, then the button for downloading it, and what can be done with it.
* `take(Export $export, string $token, string $name, int $width = 0): ?string` Takes a file of this network along, and returns its name in the package; null if it does not exist (any more).
* `tie(Export $export, float $end): bool` Writes the connections between the ideas that are taken along (who has liked what, who is a member where), for the formats that can keep them, and then the end of the file.
* `title(Person $person, array $choice): string` Returns what a choice of ideas is called.
* `wake(Export $export): void` Prepares what a slice of the work needs: which ideas and which files are taken along.
* `where(Person $person, array $choice): array` Returns which ideas are taken along, as a condition for the database and its values.
* `whole(Idea $idea, bool $hasMails = false): array` Returns an idea with everything that another network of this kind needs to make the same one: its record, what is in it, and what is set for it.
* `written(Export $export): string` Writes the finished file as a whole to a temporary place, and returns its path; for sending it elsewhere, and for tests.

### Field

A field of a kind of ideas or of a form

* `all(string $kind): array` Returns the fields of a kind of ideas in their order: name => Field.
* `answers(string $current = '', bool $isInside = false): array` Returns what the question about the kind of answer offers, for the facts of a field: every kind of answer in a few words, its icon, what it is good for, and which of them are rare.
* `applies(Field $field, array $values): bool` Returns whether a field is needed at all, given what has been filled in elsewhere.
* `asked(string $kind): array` Returns the fields of a kind that people fill in: without calculated ones, and without those that belong to actions, such as "pinned".
* `askedIn(string $kind, ?Idea $place = null, array $values = []): array` Returns the fields of a kind that people fill in, adapted to where the idea is to be: in a space, nobody can be chosen whom the space keeps out; what is put into another idea is seen by those who see that, if nobody chooses.
* `begun(string $type, string $ask = '', array $names = []): array` Begins a question that asks for a kind of answer, with the words that come ready with it or with one's own.
* `brief(string $kind): array` Returns the names of the fields that lists show besides the title: those with the fact "brief".
* `explained(Field $field): string` Explains a question in one line, for help texts: what it asks, what can be answered, and what counts without an answer.
* `folds(Field $field): string` Returns the heading under which a question is folded away, or nothing if it stands with the others.
* `found(array $rows, string $path): ?array` Finds a question in a list of them by its name in the program.
* `id(string $name): string` Returns the ID that a control has in a page.
* `inMenu(): array` Returns the question in which menu at the top something stands that somebody has built: a page, a list, a button, a menu of one's own.
* `leftOpen(array $fields, array $has): array` Returns the questions of a draft, which can be left unfinished: what others need to see is marked as needed, and asked for before they see it, see Actions/release/fits.php.
* `list(array $facts): array` Makes fields of facts, in their order.
* `merge(array $fields, array $others, bool $remembers = false): array` Adds fields to others.
* `name(string $title, string $type = 'line', ?callable $isFree = null): string` Makes the name under which the program keeps a field, of the title that somebody has given it.
* `of(Idea $idea, array $values = []): array` Returns the fields that are asked about an idea: where it is, and after what has been said about it already.
* `placed(array $rows, string $path, ?array $row, ?string $after = null): array` Puts a question into a list of them: a new one, or one that says something else now, at its place or behind another one ('' is the first place).
* `reworded(array $was, array $titles): array` Returns the answers from which people can choose, name => title, after somebody has changed the list: an answer that is only written a little differently now stays the same answer, so that what has been chosen so far is not lost.
* `row(Field $field, mixed $value = null, string $problem = '', ?string $name = null, bool $isOff = false): Html` Returns a field for a form: its name, a hint, the control and what is wrong with it.
* `taken(string $name, ?string $type = null): bool` Returns whether a name means something already, so that no field of somebody's own can have it: otherwise a field called "person" could change who has written something.
* `ticks(Field $field, array $options, array $chosen, string $name, bool $isMany, bool $isRequired = false): Html` Shows answers as boxes to tick, or as buttons of which one can be chosen.
* `turned(Field $from, Field $to, mixed $value): mixed` Returns an answer in the form of another kind of answer, or nothing if it does not fit: an owner has changed what a question asks for.
* `types(string $current = 'line', bool $isInside = false): array` Returns the types from which people choose when they make a field: group => [name => title].
* `used(Field $field, int $most = 100): array` Returns the values that have been entered in a field so far, the most frequent first: value => value.
* `visible(Field $field, Idea $idea, ?Person $person = null): bool` Returns whether a person may see what is in a field of an idea.
* `width(): array` Describes the question how wide something stands on a page.

### File

Uploaded files.

* `add(string $path, string $name, Person $person, array $more = []): array` Checks a file and keeps it.
* `check(string $path, string $name, Person $person): array` Looks at a file before it is kept.
* `drop(int $id): void` Removes a file for good, and the picture that was made of it.
* `fits(array $file, string $accept): bool` Returns whether a file is of a type that a field accepts.
* `gallery(array $files): Html` Shows several files: pictures and videos side by side, sound with a player, and others as a list to download.
* `icon(string $type): string` Returns the name of the icon for a type of files.
* `list(mixed $value): array` Returns the files in the value of a field, whether it holds one or several.
* `note(array $file, array $more): array` Remembers more about a file than can be seen from outside: how long a video or a sound is, how large, and a picture of it ("poster").
* `own(int $id): ?array` Returns a file that the current person has uploaded, or null.
* `picture(array $file, int $width = 800, string $shape = '', array $attributes = []): Html` Shows a picture in the size that the screen needs.
* `resized(string $url, int $width, string $shape = ''): string` Returns the address of a smaller copy of a picture.
* `sent(string $name, bool $isOver = false): array` Returns the files that a form without JavaScript has sent for a field: list of name and tmp_name. (With JavaScript, files are uploaded as soon as they are chosen, and the form contains only their numbers.) With $isOver they are taken for good: nothing else gets them again.
* `size(int $bytes): string` Writes the size of a file for people.
* `take(array $entry, Person $person): array` Keeps a file that has just been uploaded.
* `thumbnail(array $file, int $size = 80): Html` Shows a small picture of a file, or an icon for its type.

### Find

Finds ideas.

* `condition(Find $find, array $condition): array` Translates a condition for the database.
* `count(Find $find): int` Returns how many ideas there are.
* `groups(Find $find, string $field, int $most = 100): array` Returns the values of a field among the ideas found, and how often each occurs.
* `ideas(Find $find, ?int $most = null, int $from = 0): array` Returns the ideas that have been found: number => Idea.
* `ids(Find $find, int $most = 100000): array` Returns the numbers of all ideas that have been found, for actions with all of them.
* `order(Find $find): array` Returns by what the database sorts: joins, order and values.
* `searched(): array` Returns where somebody can search, for the page "Search": the name of a part => the kinds in it.
* `source(string $field): array` Returns where the database finds a field, and what sort of values it has: text, number, time, person, place, list.
* `sql(Find $find): array` Translates the view into the language of the database: joins, conditions and values.
* `visible(Find $find): array` Returns the condition for what a person may see.
* `words(string $words): array` Returns the condition for search words.

### Form

Forms made of fields: shows them, and checks what has been filled in.

* `blank(Field $field, mixed $value, string $problem = ''): Html` Makes one blank of a sentence from a field: a list to choose from, a word to write, or, where several answers are possible, small ones that can be ticked.
* `fields(array $fields, array $values = [], array $problems = [], string $prefix = '', string $says = ''): Html` Shows fields.
* `read(array $fields, array $sent, array $before = [], string $prefix = ''): array` Checks what has been filled in.
* `says(array $fields, array $values): string` Says in a few words how some questions of a form are answered at the moment.
* `schema(array $fields): array` Describes fields for programs, as JSON Schema.
* `told(array $sentences, array $fields, array $values): string` Says sentences with their blanks filled in, for people who only want to read how something is made.

### Format

Writes ideas for other programs, and reads what other programs have written.

* `about(Page $page, View $view, array $ideas = [], bool $hasMore = false): array` Says what a feed or a file is about: title, address, language, picture, and when something changed last.
* `cells(Idea $idea, array $columns): array` Returns what an idea has in the given columns, for tables: texts, numbers, and moments as \DateTimeImmutable.
* `columns(array $kinds, bool $hasMails = false): array` Returns the columns of a table with ideas of some kinds: what all have, then what is special about these.
* `json(array $value): string` Writes a value as JSON, without what is empty at the top.
* `of(string $name, string $for): ?Word` Returns the format with a name or an ending, for a purpose
* `parts(Word $format, iterable $ideas, array $about = []): Generator` Writes ideas one after the other, so that a long list never has to be in memory as a whole.
* `values(Idea $idea): array` Returns the values behind the fields of an idea, so that a person can change them in a text file and a program can read them again.
* `write(Word $format, iterable $ideas, array $about = []): string` Writes ideas as one text.
* `xml(string $name, array|float|int|string|null $contents = null, array $attributes = []): string` Writes an element of XML.

### Formula

Calculates with the values of fields

* `result(string $formula, array $values): ?float` Calculates a formula.

### Happening

Something that has just happened: tells the people, automations, programs and other networks that want to know.

* `heard(string $action, array|string $actions): bool` Returns whether one of these actions has happened.
* `matters(string $action): bool` Returns whether something listens to an action: an automation, a webhook, a bridge or another network.
* `notices(string $action): array` Returns the notices that go out after an action, the most important first: name => word.
* `tell(Word $action, ?Idea $idea, Person $person, array $values = [], string $via = 'page', array $changed = []): void` Tells everybody who should know that something has been done.

### History

Who did what and when, how ideas were before, and how to get back there.

* `add(Person $person, string $action, ?Idea $idea = null, ?array $was = null, ?array $became = null, string $via = 'page'): int` Writes down that something has been done.
* `changes(array $row): Html` Says what is different since an entry of the history, one line for each change: the old value, struck through, and the new one.
* `differs(mixed $was, mixed $became): array` Says in words what is different between two lists that the program keeps, such as formats that are switched on, or permissions: what it was, and what it is now.
* `entry(array $rows, bool $mayUndo = false, bool $showsIdea = false): Html` Shows one entry of the history: who has done what, when, and what is different since.
* `last(Person $person): int|string|null` Returns what somebody has done last and could take back now: the number of its entry, or the name of everything that was done at once.
* `mayTakeBack(array $row, ?Person $person = null): bool` Returns whether somebody may take back what an entry of the history says.
* `of(array $where = [], int $most = 50, int $from = 0): array` Returns what has been done, the latest first.
* `seen(array $row, ?Person $person = null): ?array` Returns an entry of the history as far as a person may know it, or null if it is not for this person.
* `show(array $rows, bool $mayUndo = false, bool $showsIdea = false): Html` Shows what has happened, with the changes and a button for taking each of them back.
* `taken(array $row): string` Returns the name of the action that has been taken back with an entry of the history, or '' if it says something else.
* `undo(int $id, ?Person $person = null, ?Outcome $outcome = null): bool` Takes back what has been done: the values are again what they were.
* `undoAll(string $via, Person $person, Outcome $outcome, int $before = PHP_INT_MAX, int $most = 100): bool` Takes back everything that somebody has done at once, the last first.
* `way(array $row, ?Person $person = null): string` Says by which way something was done, if it was not on the page.
* `words(Idea $idea, string $name, mixed $value, int $length = 400): string` Puts a value that somebody has changed into words.

### Home

The first page of the network.

* `begun(): ?Idea` Returns the page that somebody has begun for the beginning of the network, as long as it is not finished.
* `blank(): Html` Says that nothing stands on the first page yet: to whoever can build it, with the menus that help to begin; to everybody else in a few words.
* `canvas(Person $person): ?Idea` Returns the page at the beginning of the network for somebody who wants to put something on it: the one that stands there already, or a new one that is not kept yet.
* `door(string $more = ''): Html` Says to visitors where they are: the name of the network and what it is for.
* `first(Person $person): Idea|View|null` Returns what somebody sees first in the network: what they have chosen for themselves, or else what the network has chosen, or the page with the address "front".
* `guest(Page $page, ?View $first = null): Html` What visitors see first, where no page has been built for them: what the network is, and the first question of joining it, or of signing in if nobody can join by themselves.
* `member(Page $page, ?View $first = null): Html` What members see first, where no page has been built: the list that they or the network have chosen, or a blank page.

### Host

The place where this network runs.

* `here(): Word` Finds out what kind of host this is.
* `lacks(string ...$parts): array` Returns which of these parts of PHP are missing here.
* `needs(string ...$parts): void` Makes sure that parts of PHP are there before something is done with them, and otherwise says how to add them.
* `says(string $what, array $values = [], ?Word $host = null): string` Says where to find on this host what is needed, step by step.

### Icon

Small pictures for buttons, menus and kinds of ideas.

* `names(): array` Returns the names of all icons.
* `show(?string $name, string $title = ''): Html` Shows an icon.

### Idea

An idea: a post, a photo, a comment, a space, a person, a list ...

* `above(Idea $idea): array` Returns what an idea is in, what that is in, and so on, the nearest first: number => Idea.
* `abroad(Idea $idea, array $without = []): string` Returns the whole idea as HTML that stands on its own, for people who read it somewhere else: feeds, mails, search engines, other networks, exports.
* `absorb(Idea $into, Idea $other, bool $withText = false): void` Moves everything that belongs to one idea to another one: answers, reactions, followers, members, contents.
* `add(Idea $idea, Idea $other): bool` Lets an idea point to another one, which stays where it is: a post is added to a collection, an album is attached to a photo.
* `amount(Idea $idea): string` Says how much is in an album, a folder and the like.
* `anchor(Idea $idea): string` Returns an address of an idea that never changes, even if somebody gives it another title.
* `arrived(Idea $idea, ?Idea $holder = null): string` Says what has become of something that somebody has just published: where it is now, and who can see it.
* `asPart(Idea $idea): Html` Shows an idea as a part of a page.
* `at(string $address): ?Idea` Returns the idea whose page has the given address, or null.
* `author(Idea $idea): Person` Returns the person who has made an idea.
* `avatar(Idea $idea, string $size = '', bool $isLink = true): Html` Shows the picture of a person or a space, or the first letters of the name if there is none.
* `belongsTo(Idea $idea): ?Idea` Returns the idea of which this one is a part by its nature: the project of a step, the course of a lesson.
* `beside(array $parts): array` Puts parts side by side: each is its contents and how wide it is ("half", "third" …).
* `box(Idea $idea): ?Html` Shows the box for ticking off something that is to be done.
* `brief(Idea $idea): Html` Says in one line what matters about an idea in a list, besides its title: who has written it and when, how much is in it, how many have answered.
* `by(Idea $idea, bool $hasMenu = true, int $level = 0): Html` Shows who has posted an idea, what it is, where, when, and for whom.
* `called(string $kind, string $name): ?Idea` Returns the idea of the given kind that has an address of its own: a person, a space, a tag, a kind of content.
* `card(Idea $idea, bool $isWhole = false): Html` Shows a whole idea: who has made it, its contents, and buttons.
* `comment(Idea $idea): Html` Shows a comment, with buttons for reacting and answering.
* `contents(Idea $idea, string $part): Html` Shows the fields of an idea in one part of its page
* `context(Idea $idea): string` Returns what an idea is, and where or by whom, to tell apart what has the same title.
* `copyOf(Idea $idea): array` Returns all values of an idea as an array, so that they can be compared later.
* `depict(Idea $idea): string` Finds the picture that stands for an idea: the one that somebody has chosen for it, or else the first one of its files, of its video or in its text.
* `derive(Idea $idea): void` Works out what follows from the values of an idea: calculated fields, its picture, its place on the map, its end.
* `described(Idea $idea): array` Describes an idea for search engines, in the words of schema.org.
* `detach(Idea $idea): Idea` Makes an answer an idea of its own.
* `diff(array $was, array $is): array` Compares two copies of an idea.
* `doings(Idea $idea): Html` Makes the row of buttons below an idea: react, comment, share, save.
* `embedded(Idea $idea): Html` Shows an idea as a part of another website: who made it, what it is, and a way here.
* `enclosed(Idea $idea): Html` Returns what belongs to an idea for people who read it somewhere else: what its kind adds, such as the answers of a poll, and what is in it.
* `erase(Idea $idea): void` Removes an idea for good, with its answers, its links and its history.
* `faces(array $ids, Html|string $text, string $address = ''): Html` Shows the pictures of some people next to each other, and says how many there are.
* `facts(Idea $idea, ?array $names = null): Html` Shows some fields of an idea in one line, separated by dots.
* `files(Idea $idea): array` Returns all files that belong to an idea and that the person may see, with complete addresses.
* `formerly(string $address): ?Idea` Returns the idea that had this address before it moved here with its network, or null.
* `from(array $row): Idea` Makes an idea of a row of the table: a Person, a Space or a Chat if it is one.
* `get(int $id): ?Idea` Returns the idea with the given number, or null.
* `headline(Idea $idea, int $length = 80): string` Returns a title for an idea, whatever it is: its own, or else the beginning of its text.
* `held(Idea $idea): array` Returns the numbers of the ideas that are in an idea, in their order: what has been put into it, and what it points to.
* `holders(Idea $idea): array` Returns the numbers of the ideas in an idea that hold something themselves, at every depth: the albums in a folder, a photo with an album attached to it ...
* `holds(Idea $idea, bool $isPointedTo = false): array` Returns the names of the kinds that can be put into an idea.
* `homes(Idea $idea): array` Returns the albums, folders, collections and other ideas in which somebody finds an idea, the one in which it lives first: number => Idea.
* `howFar(Idea $idea): array` Returns how far something has come: how many of the things in it that can be ticked off are done, and how many there are.
* `inFull(Idea $idea, int $length = 60): string` Returns a title together with what the idea is and where, for a list to choose from.
* `inShort(Idea $idea): string` Says in a few words what an idea is, and how much is in it or around it.
* `index(Idea $idea): void` Copies the values of an idea to where they can be filtered, sorted and searched.
* `inherit(array $row, ?array $above): array` Works out what an idea takes over from what it is in, or from what it answers
* `inside(Idea $idea, bool $isWhole = false): Html` Shows what only this kind of idea has: the answers of a poll, the guests of an event, the pictures of an album.
* `involve(Idea $idea): array` Connects something with the people who are named in it as helpers: in every field with the fact "helps".
* `isDone(Idea $idea): bool` Returns whether something that was to be done is done.
* `isFindable(Idea $idea): bool` Returns whether search engines should know about an idea: everyone can see it, it was made here, and there is something in it.
* `isKept(Idea $idea): bool` Returns whether the data base knows an idea as it is now.
* `isOpen(Idea $idea): bool` Returns whether everybody on the internet can see an idea, even without an account.
* `keep(Idea $idea, string $name, mixed $value): Idea` Keeps one value without treating it as a change that somebody has made: no new version, no new date, nobody is told.
* `knowledge(Idea $idea): array` Returns what is known about an idea, one thing after the other, each with the place to which it leads: what it is, who has made it and when, where it is, who can see it, its tags, and how many have answered, reacted or looked.
* `label(Idea $idea, string $what, int $length = 50): string` Names something that belongs to an idea, such as a button or a number, so that it says by itself what it is about.
* `landing(Idea $idea): string` Returns where somebody finds what they have just added: on its own page, or in the album or on the page into which it has been put.
* `leads(Idea $idea): ?string` Returns the address of an idea if whoever looks at the page can open it.
* `length(Idea $idea): int` Returns how long the video or the sound of an idea is, in seconds, or 0.
* `line(Idea $idea, ?Html $menu = null): Html` Shows an idea in one line.
* `liven(Idea $idea): Idea` Notes that something has happened to an idea: it moves up in lists by activity, and its counters are renewed.
* `make(string $kind, array $values = [], ?Person $person = null): Idea` Starts a new idea, which exists only when save() has been called.
* `many(array $ids): array` Returns several ideas in the order of their numbers in the list: id => Idea.
* `mentions(Idea $idea): array` Connects an idea with the people whose names are in its text, "@ada".
* `menu(Idea $idea): Html` Makes the button for everything else that can be done with an idea.
* `neighbours(Idea $idea): Html` Shows the ways to what stands before and after an idea in the album, folder or project that it is in.
* `order(Idea $idea, array $ids): void` Gives what is in an idea a certain order, from the first to the last.
* `parts(Idea $idea): array` Divides what is in an idea into the parts in which its page shows it.
* `peek(Idea $idea): Html` Shows in a list what is in an idea: the first pictures of an album and how much there is, or the albums and folders that are attached to a post.
* `place(Idea $idea): void` Adapts an idea to where it is: who may see it, in which space it is, and whether it can be seen at all.
* `player(Idea $idea): ?Embed` Returns the player of another website that an idea shows, or null.
* `portrait(Idea $idea, ?Html $menu = null): Html` Shows a person or a space as a card, with the button that brings people together: follow or join.
* `publish(Idea $idea, Person $person, Outcome $outcome, bool $isGiven = false, string $state = 'public', int $when = 0): Idea` Publishes something new, if the person may do that there: at once, or after somebody has looked at it.
* `putInto(Idea $idea, ?Idea $holder): string` Puts an idea into another one, together with everything that is in it and what was said about it; without one, it is on the page of its author.
* `questions(Idea $idea): array` Returns the questions of a quiz or a lesson.
* `ranks(Idea $idea): array` Returns what is in an idea in its own order, and why: number of the idea => [its rank, its kind, whether the idea only points to it].
* `reader(Idea $idea): Closure` Returns a function that tells what a field of the idea contains, for conditions and formulas.
* `receive(Idea $holder): void` Lets an idea know that something has been put into it: it is as lively as what is in it, and its kind may do more, see Kinds/page/receives.php.
* `record(Idea $idea, ?Person $person = null): array` Describes an idea completely, in a form that every program can read: for the API, exports, webhooks and other networks of this kind.
* `recount(Idea $idea): Idea` Counts anew how many answers, reactions and so on an idea has, and how high it ranks.
* `refresh(Idea $idea): Idea` Reads an idea again, after something else may have changed it.
* `repaint(Idea $idea, array $seen = []): bool` Renews the picture of an album, a folder or the like after something in it has changed, and then that of everything which shows this one.
* `reroot(Idea $idea): void` Everything that has been said about an answer, and about that in turn, belongs to the same conversation.
* `save(Idea $idea): Idea` Keeps an idea: writes its row, and the copies of its values that are needed for filtering, sorting and searching.
* `score(Idea $idea): float` Returns the number by which "trending" is sorted: the more people react, answer and share, the higher; every half day counts as much as ten times the reactions.
* `seen(Idea $idea): void` Counts that somebody has looked at an idea.
* `set(Idea $idea, array $values): Idea` Gives an idea the values that somebody has entered for its fields.
* `settleReports(Idea $idea): void` Closes the reports about an idea: somebody has looked at it.
* `shelf(Idea $idea): Html` Shows what is in an idea on its own page: the photos of an album, the steps of a project, the folder that is attached to a post.
* `shownTo(Idea $idea): string` Says in one sentence who can see an idea.
* `small(Idea $idea): Html` Shows an idea as a small tile: a picture, or the sign of its kind, the title, and what it is.
* `spread(Idea $idea): int` Passes on to everything that is in an idea, or that was said about it, what depends on it: who may see it, in which space it is, and whether it can be seen at all.
* `standing(Idea $idea, ?Person $person = null): array` Returns what stands on a page, in its order, as far as whoever looks at it may see it: texts, lists, buttons, and whatever the page points to.
* `tab(Idea $idea, string $tab, array $chosen = []): ?View` Returns the list behind one of the tabs of a person or a space, see tabs.php; null if there is none of this name.
* `tabs(Idea $idea, string $open = ''): array` Returns the tabs on the page of a person or a space for what is there: the shelf with its albums, folders and the like, and one for each kind of content.
* `tags(Idea $idea): array` Returns the tags of an idea: those that have been entered, and the words with # in its text.
* `takeOut(Idea $idea, Idea $other): ?string` Takes an idea out of another one.
* `takes(Idea $idea, string $kind): bool` Returns whether ideas of a certain kind can be put into this one.
* `talk(Idea $idea): Html` Shows the conversation about an idea, with a field for one's own answer below it.
* `tally(Idea $idea, array $ids = []): array` Returns how many ideas of each kind somebody finds in an idea, the most frequent kind first: ['photo' => 12, 'album' => 2].
* `tile(Idea $idea, ?Html $menu = null): Html` Shows an idea as a small card with a picture, a title and a few words.
* `together(Idea $idea): Html` Makes the button with which somebody follows a person, or joins a space and leaves it again.
* `twin(Idea $idea, Person $person): Idea` Returns a new idea with the same contents for somebody who copies it.
* `url(Idea $idea, bool $isFull = false): string` Returns the address of the page of an idea.
* `values(Idea $idea): array` Returns the values of all fields of an idea, as the form for changing it needs them.
* `voice(Idea $idea, string $note = ''): Html` Shows in a few lines who has said something, and what.
* `votes(Idea $idea): array` Returns how many votes each answer of a poll has: number of the answer => votes.
* `warm(array $ideas): array` Reads at once what a list of ideas needs: their authors and places, and how the person who looks is connected with them.
* `within(Idea $idea, array $facts = []): array` Returns the facts for a view of what is in an idea, and of what it points to.
* `word(Idea $idea): Word` Returns the word for the kind of an idea, with its name, icon and fields.
* `words(string $kind, bool $forget = false): array` Returns the facts of all words of one sort that people have added on the screen: name => facts.
* `written(string $text, array $kinds = []): ?Idea` Finds the idea that somebody means

### Import

Something that is taken over from elsewhere: a file or an address on the web, what was found in it, what the person has chosen, and how far the work has come.

* `address(Import $import, string $address, string $base = '', string $from = ''): ?array` Finds out what an address in a text means: ['web' => address], ['file' => name in the archive], ['was' => a text in the archive, or an address of the old place], or null if it is to stay as it is.
* `again(Import $import, float $seconds = 15.0): Import` Looks at the address again and takes over what is new since the last time.
* `begin(Import $import): bool` Notes that the next record is being worked on.
* `bring(Import $import, array $files): Import` Puts files into the folder of an import.
* `build(Import $import, float $end): bool` Makes ideas of all records, beginning where the last slice has stopped.
* `change(Import $import, Idea $idea, array $values): bool` Changes an idea that is here already, and remembers how it was, so that the import can be taken back.
* `connect(Import $import, float $end): bool` Makes links between ideas that came together lead to their new pages.
* `count(Import $import, string $what, int $number = 1): void` Counts what has been done: made, replaced, same, left, waits, files.
* `earlier(Import $import, string ...$ids): ?Idea` Finds the idea that has been made of something from the old place, now or in an earlier import.
* `fetch(string $address): array` Fetches what is at an address: a feed, a calendar, or a page.
* `file(Import $import, array $file, string $base = '', string $from = ''): ?array` Takes over one file: from the archive, from the web, or from the text it came with.
* `fill(Import $import, string $kind, array $record): array` Makes the values for the fields of a kind out of a record.
* `finish(Import $import): Import` Ends the work: says when it was finished, and tells the person if that took a while.
* `fits(string $found, array $kinds): string` Chooses what becomes of a kind of records, given the kinds that somebody may import; '' if they are better left out.
* `formats(): array` Returns everything that can be read, in the order in which it is asked whether it knows a file: name => Word.
* `here(Import $import, array $record): ?Idea` Returns the idea that a record means, if the file comes from this very network: somebody has taken ideas along, changed them in a table, and brings them back.
* `join(Import $import, float $end): bool` Puts together what belongs together, once everything is there: comments and what they are about, albums and their photos.
* `key(Import $import, string $id): string` Returns the word by which something from an old place is found again: the format, the old place, and the number there.
* `kinds(Person $person): array` Returns the kinds of ideas that somebody may import: name => title.
* `lift(Import $import, string $text, string $accept, bool $isLast = false): ?array` Takes a picture, sound or video out of a text that has been taken over, because the field for it is empty: the first one, or ($isLast) one that stands alone at the end.
* `look(Import $import, float $seconds = 15.0): Import` Looks through the files of an import: what is it, how much of what, from when, by whom?
* `meant(Import $import, Field $field, mixed $value, string $title = ''): array` Finds the ideas that a value of a record means.
* `member(Import $import, array $record): string` Makes an account for somebody in the archive.
* `more(Import $import, Idea $idea, array $more, bool $isReplaced = true): void` Adds what only networks of this kind know about an idea: that it is pinned, who may comment on it, how it looks.
* `moved(string $address): ?string` Finds the new address of a page that a website had before it moved here.
* `offer(Person $person): Html` Lists everything that can be imported, and how people get it out of the other place.
* `open(Import $import): Archive` Opens the files of an import.
* `pointing(Import $import, Field $field, mixed $value, bool $isHere = false): mixed` Cleans what points to something else: a name such as "kind:recipe", several of them, or rows in which one stands, as in a toolbar.
* `portrait(Import $import, array $record): array` Returns what a record says about a person, as the values of a profile here.
* `profile(Import $import, array $record): string` Fills the profile of the person who imports with what they had written about themselves elsewhere: only what is empty here, unless they want it replaced.
* `recognise(Archive $files, Person $person): Word` Finds out which format a file has.
* `records(Import $import, int $at = 0): Generator` Returns the records that have been unpacked, one after the other, beginning at a place in the file.
* `resembles(Person $person, array $one): bool` Tells whether somebody named in a file is probably this person: the same e-mail address or name, or a part of the name in common.
* `rest(Import $import): void` Writes down which files have been taken over, and counts the comments of all ideas that were touched.
* `rowKind(Import $import, array $values): string` Returns what is in the lines of a table: what somebody has just chosen, or the last time, or else articles.
* `settings(Import $import, array $record): string` Sets up this network as the other one was: its name, its look, its rules.
* `settle(Import $import, array $record): void` Connects an idea with others that came after it: the solution of a question, the note above a note, what was shared.
* `shown(Import $import, Page $page): Html` The page of an import: what was found and what is to become of it, then how the work goes on, and in the end everything that has come, with all the actions for many ideas.
* `sources(mixed $value): array` Returns the files that a value names, each with the address where it is and what is known about it: from one address, several of them, a file, or a list of files.
* `start(Import $import, array $options): Import` Begins the work with what has been chosen.
* `take(Import $import, array $record): string` Makes an idea of a record, with its old dates and without telling anybody.
* `text(Import $import, array $record): string` Makes clean HTML of the text of a record.
* `tie(Import $import, array $record): string` Connects two ideas as they were connected before: who has liked what, who is a member where, who follows whom.
* `unpack(Import $import, float $end): bool` Reads the files of an import and writes the records into its folder, one in each line.
* `wake(Import $import): void` Remembers which files have been taken over already, so that none comes twice.
* `was(string $address): string` Writes an address as it is remembered, so that http and https, and a slash at the end, make no difference.
* `where(Import $import, array $record): ?Idea` Returns the space or album in which a record belongs: the one that was chosen for everything, the one that has the same name here, or a new one if the person wants that.
* `who(?array $person): string` Returns the word by which somebody is known in an import.
* `writer(Import $import, ?array $person): ?Person` Returns the person under whose name something is taken over, or null if it is left out.

### Input

What the browser has sent: fields of forms and parameters of the address.

* `all(): array` Returns everything that has been sent; fields of a form win over parameters of the address.
* `clean(string $text): string` Takes out what does not belong in a line of text: control characters, invisible letters, spaces at the ends.
* `list(string $name): array` Returns a field with several values as a list of texts.
* `nested(array $pairs): array` Puts names and values together as PHP does with the fields of a form, without its limit of a thousand.
* `number(string $name, int $default = 0, int $least = 0, int $most = PHP_INT_MAX): int` Returns a field as a whole number within limits.
* `text(string $name, string $default = ''): string` Returns a field as text, without spaces around it.
* `whole(): void` Makes sure that everything somebody has sent is there.

### Install

Sets up a network.

* `address(): string` Returns the address of the network as the browser knows it.
* `alone(?array $environment = null): bool` Sets up the network without anybody watching, if the host has handed over all answers in variables of its environment.
* `answer(array $sent): void` Sets up the network with the answers from the page.
* `begin(): string` Prepares the private folder: keeps strangers out, gives the folder with the data a name that nobody can guess, and makes the secret from which all keys come.
* `code(): string` Returns the code from the file, which it makes if there is none.
* `codePath(): string` Returns where the code is that shows that a website belongs to somebody: only who can open its files can read it.
* `done(string $which = '', array $values = [], array $problems = []): string` Makes the page that install.php shows once there is a network: the way to it, and for its owner what can be put right from outside.
* `fields(?array $places = null, bool $asksCode = false, ?bool $isOriginal = null): array` Returns what is asked when a network is set up: four questions and a colour.
* `folder(): string` Makes the page that says that a network needs an address of its own, and how to get one at this host.
* `form(array $values = [], array $problems = []): string` Makes the page with the questions, what this server can do, and a picture of the network that changes with the answers.
* `frame(string $title, array $contents, ?string $name = null): string` Puts the frame around the pages of the installation: they look like the network that is being made, in the colours that have been chosen.
* `given(?array $environment = null): array` Returns the answers that the host hands over in variables of the environment, for networks that are set up without anybody watching
* `guess(string $folder = NF_APP_BASE): string` Guesses the address of the website from the folder in which it is, or returns ''.
* `help(array $fields): string` Explains the command in the terminal.
* `isFree(?int $now = null): bool` Whether the network can be set up without a code: only soon after the files have been uploaded.
* `isOriginal(?string $asked = null, string $root = NF_APP_BASE): bool` Returns whether the original of 2008 is set up instead of the new edition.
* `isTheirs(mixed $code): bool` Whether somebody knows the code from the file, so that the website is theirs.
* `mend(Word $repair, array $sent, string $address): array` Puts something right in a network that is there.
* `original(array $values): void` Founds a network of 2008 in a database that has its tables already: its name, the account of its owner, its time zone.
* `own(?array $folders = null): void` Hands what the installation has made over to the user as whom the web server runs, if it was started by the administrator of the server: otherwise the website could not write there.
* `page(): void` Answers a request for install.php: shows the questions, sets up the network with the answers, and later puts right what its owner cannot put right from inside.
* `places(?array $environment = null): array` Returns where the data can be kept on this host, the best place first: name => [title, about, kind, values].
* `proof(string $why = ''): array` Returns the facts of the field for the code that shows that a website belongs to somebody.
* `repair(array $arguments, $out): int` Puts something right in a terminal
* `run(array $sent, string $address, ?Closure $tell = null): array` Sets up the network with the answers that somebody has given, and tells each step to a function.
* `schedule(bool $isOnlyAsked = false): bool` Lets the server wake the network every five minutes, through the list of cron jobs of the user who has started the installation.
* `terminal(array $arguments, $in = null, $out = null): int` Sets up the network in a terminal, with the same questions as the page in the browser.

### Invitation

Links with which people invite others to the network or to one of its spaces.

* `accept(array $invitation, Person $person): void` Lets somebody in who has been invited: the two follow each other, and the person joins the space.
* `make(Person $person, ?Space $space = null, int $seconds = 2592000): string` Makes a link that lets others join, for a space if one is given.
* `read(string $text): ?array` Returns who has invited, and to which space, or null if the link is wrong or too old.

### Job

Work that is done in the background, or later.

* `add(string $name, array $data = [], int $delay = 0): void` Plans work: the word $name in Jobs/ does it as soon as possible, or after some seconds.
* `begin(?string $person): void` Forgets everything that has been remembered, as at the beginning of a page, and acts for the person with this screen name.
* `plan(): void` Plans the work that has to be done again and again: each word in Jobs/ with the fact "every" (seconds) when its time has come.
* `planned(string $name): bool` Returns whether work of this sort is waiting already.
* `work(string $name, array $data): void` Does the work of a job.

### Json

Reads JSON files of any size.

* `head(string $path, string $list, int $most = 5000000): array` Returns what stands in a JSON file before a long list, without reading the list.
* `items(string $path, string $key = ''): Generator` Reads the entries of a list in a JSON file one after the other, however large the file is.

### Key

Pairs of keys with which the network proves to other servers that something comes from it.

* `config(): string` Returns the path of a settings file for OpenSSL with only what it cannot do without.
* `fromPoint(string $point, ?string $secret = null): string` Makes a public key (PEM) of the 65 bytes that a browser sends; with the secret number, the private key as well.
* `isSigned(string $text, string $signature, string $public): bool` Checks a signature of 64 bytes (ES256), as Key::signed() makes it.
* `pair(string $type = 'ec'): array` Makes a new pair of keys
* `point(string $pem): string` Returns a public or private key of the sort "ec" as the 65 bytes that browsers use: 4, x and y.
* `signed(string $text, string $private): string` Signs a text with a private key of the sort "ec" and returns the 64 bytes that web standards ask for (ES256), instead of the longer form that OpenSSL makes.

### Kind

Questions about kinds of ideas: which ones are used, and what they are like.

* `about(Word $kind, int $most = 70): string` Says in a few words what a format is: what its maker has written about it, or else what it holds.
* `adds(Word $kind, ?Idea $place = null, ?Person $person = null, array $given = []): ?string` Returns where somebody adds one of a kind, in general or in a place, or null if they may not.
* `amount(array $tally): string` Says how much there is of each kind, as tally.php counts it.
* `answered(string $kind): array` Returns the questions of a format that somebody has answered already, by their names.
* `asIdea(string $name): array` Describes a kind that comes with the program as if somebody had made it, so that an administrator can change it with the same form: its words, and all its fields, also those that have been left out.
* `asks(Idea $idea, array $rows): Idea` Lets a format ask what the list says.
* `audiences(): array` Returns who can see what people add with a format, as whoever builds it chooses: audience => how it is said in the sentence "Every member can make one, and … can see it".
* `base(string $name, string $like = ''): array` Returns the fields that a format has without the changes of the owner, as people fill them in: name => Field.
* `blank(?Person $owner = null): array` Puts all ready-made formats back on the shelf, except for those of which there is something already.
* `building(): array` Returns the kinds of building blocks from which a network is made, in their order: pages, lists, buttons and so on.
* `button(Word $kind, ?Idea $place = null): Html` Makes the button for something new of a kind, in a place or on the page of the person.
* `buttons(Word $kind): Html` Shows the buttons that somebody has built for a format, below what it asks: what each does, for whom it is, and one more.
* `example(): Word` Returns the format that stands in examples, as in the help of the terminal: the first one of this network, or a page as long as there is none.
* `holds(Word $kind, bool $isPointedTo = false): array` Returns the names of the kinds that ideas of a kind can hold: those for which it is made ("holds", where * means everything), those that are made for it ("places"), and those that can be attached to everything ("attaches").
* `isFormat(Word $kind): bool` Returns whether a kind is a format: something in which people save what they add, and that a network can take or put away.
* `isOn(Word $kind): bool` Returns whether a kind of content is switched on.
* `isOpen(Word $kind): bool` Returns whether somebody without an account can open the list of a format: in a network that is open to everyone, or if there is something in it that everyone can see, or if they may add the first one.
* `isWelcoming(): bool` Returns whether visitors can begin anything at all here before they have an account.
* `keepApart(Idea $kind, array $rows): array` Keeps answers of different kinds apart: a question whose kind of answer has changed gets another name in the program, and so does a new one that is called like one that was taken away.
* `leads(Word $kind): ?string` Returns the address of the list of everything of one kind, if whoever looks at the page can open it.
* `library(): array` Returns the ready-made formats that are not in use here: name => Word.
* `nameFor(string $title): ?string` Returns the name that a new format gets in the program, or null if there is one here already that is called like this.
* `numbers(array $rows): array` Returns the names of the answers with which something can be calculated.
* `offered(?Idea $place = null): array` Returns the formats that can be offered to somebody who wants to add something: name => Word.
* `own(Word $kind, Person $person): Idea` Returns the idea in which an owner keeps what is different about a format.
* `parts(?Word $kind): array` Returns everything that a format can hold besides its name: [options, chosen].
* `pieces(): array` Returns what can be made to stand on a page: name => Word.
* `plural(string $title): string` Guesses the name of several from the name of one, as English does it.
* `questions(Word $kind, string $in = ''): Html` Shows what a format asks, one question after the other, each leading to everything that is set about it; then what can be said besides, and the way to one more question.
* `sees(string $kind): string` Returns who sees every idea of a format, if whoever has built it has decided that for all of them, or nothing if everybody who adds one is asked.
* `shelves(array $kinds = []): array` Returns the kinds in which other ideas can be put together, and that can be attached to everything: name => Word.
* `take(Word $kind, ?Person $person = null): bool` Takes a ready-made format from the shelf, if somebody may do that.
* `tick(Word $kind): ?Field` Returns the field that says of the ideas of a kind whether they are done, or null.
* `used(?Idea $place = null): array` Returns the kinds of content that are switched on, in their order: name => Word.
* `welcomes(Word $kind): array` Returns what a format can let visitors begin before they have an account: name of the action => how it is said.

### Link

Connections between ideas

* `add(int $source, string $relation, int $target, string $value = '', ?float $number = null, ?array $data = null): bool` Connects two ideas.
* `between(int $person, array $ideas): array` Returns what a person has done with each of several ideas: idea => relation => value.
* `count(int $target, string $relation): array` Returns how many ideas are connected to an idea, by value: how many people have reacted, and how.
* `exists(int $source, string $relation, int $target): bool` Returns whether two ideas are connected in this way.
* `mayChange(Person $person, Idea $source, string $relation, Idea $target, ?array $then, ?array $now): bool` Returns whether somebody may make a connection again what it was, from $now to $then; null stands for no connection.
* `remove(int $source, string $relation, int $target): bool` Cuts a connection.
* `row(int $source, string $relation, int $target): ?array` Returns what the data base says about a connection, or null if there is none.
* `sources(int $target, string $relation, int $most = 5000, ?string $value = null): array` Returns the numbers of all ideas that are connected to an idea, the newest connection first.
* `targets(int $source, string $relation, int $most = 5000): array` Returns the numbers of all ideas to which an idea is connected, the newest connection first.
* `value(int $source, string $relation, int $target): ?string` Returns the value of a connection, an empty text if it has none, or null if the two ideas are not connected.
* `warm(int $person, array $ideas): void` Reads all connections between somebody and many ideas at once, in both directions, and remembers them for this request.

### Mail

Finds the mail server that belongs to an e-mail address, so that people only have to enter the address and its password.

* `find(array $wanted, ?array $servers = null, ?Closure $try = null): array` Finds a server that accepts an address with its password, by asking the likely ones in turn.
* `isMissing(?string $program = null): bool` Whether this host cannot send e-mail by itself, because PHP may not do it or the program for it is missing.
* `servers(string $address, ?Closure $records = null): array` Returns the servers through which an address could send e-mail, the most likely ones first: [server, port, how it is secured].
* `try(array $settings): string` Signs in at a mail server and leaves again.

### Markup

Formatted texts

* `attributes(Word $element, array $given, bool $isTrusted = false, string $part = ''): ?string` Writes the attributes that an element may have, with values that are safe.
* `bbcode(string $text): string` Makes HTML of BBCode, as it is used in forums.
* `bbcode_of(array $nodes): string` Writes parts of HTML in BBCode.
* `blocks(array $lines, object $state, bool $isTight = false): string` Makes HTML of the lines of a Markdown text: headings, lists, quotes, tables, code and paragraphs.
* `clean(Stringable|string|null $html, ?bool $isTrusted = null): string` Cleans HTML that somebody has written, so that it cannot do anything but show something: it is read piece by piece, and only the elements and attributes that are described in Elements/ are written anew.
* `codes(string $text): array` Takes BBCode apart: texts are strings, codes are objects with name, value, has (attributes) and in (contents).
* `emoji(string $text): string` Replaces the names of emoji between colons, in a text or in HTML.
* `filled(string $html, ?Idea $idea = null): string` Puts what they stand for in the place of names in double braces.
* `find(array $nodes, string ...$names): ?object` Finds the first element with one of the names in what Markup::tree() has made, or null.
* `frame(array $has, string $inner = '', bool $isTrusted = false): string` Writes a frame with something from another website, or with a program that somebody has written.
* `guess(string $text): string` Finds out how a text is formatted.
* `html(string $text, string $format): string` Makes HTML of a text in Markdown, BBCode or without formatting.
* `inline(string $text, object $state): string` Makes HTML of what is within a line of Markdown: bold, links, pictures, code ...
* `inside(string $html, string $name, int $at): array` Returns what is inside an element whose contents are not looked at, and the place after its end.
* `isEmpty(string $html): bool` Says whether a formatted text shows nothing at all: no word, no picture, nothing that plays.
* `isLive(string $html): bool` Tells whether a piece of HTML does something that a text cannot do: it has scripts, forms or areas to draw on.
* `items(array $lines, int $i, array $start, object $state): array` Makes HTML of a list in Markdown that starts in the given line.
* `letters_of(array $nodes): string` Returns the letters in parts of HTML exactly as they are, with every space and line break, as code needs it.
* `markdown(string $text): string` Makes HTML of Markdown
* `markdown_of(array $nodes, bool $isTight = false): string` Writes parts of HTML in Markdown.
* `maths(string $text, bool $isBlock = false): string` Makes a formula in MathML, which browsers show and read aloud, of the way in which formulas are written in TeX.
* `maths_of(object $node): ?string` Returns the text from which a formula was made, or null if it is not known.
* `pasted(string $html, bool $isExact = false): string` Tidies up HTML that comes from another program or website: lists of Word become lists again, foreign fonts, colours and sizes go away (unless everything is to stay), bold and italic given by a style become elements.
* `picture(string $html): string` Returns the address of the picture that stands for a text: the first one in it, or that of its first video.
* `plain_of(array $nodes): string` Writes parts of HTML as text without any signs that a program would have to understand, but with its paragraphs, lists and tables: for e-mails, calendars, printers, and for listening.
* `player(string $frame, string $page, array $has, string $class, string $provider = '', string $picture = ''): Html` Shows a video, a song, a map or a program: at once, or a sign on which one has to click first.
* `rows_of(object $table): ?array` Returns the rows of a simple table with their cells, or null if it has joined cells or more than a line in a cell, which Markdown cannot write.
* `says(?object $node): string` Returns the plain text of an element that Markup::tree() has made.
* `selector(string $selector, string $place = '', bool $isInside = false): string` Checks for which elements a rule is meant, and keeps it inside of its text.
* `sheet(string $css, string $place = ''): string` Cleans rules for the look (CSS) that belong to one text.
* `shown(string $html, ?Idea $idea = null): string` Prepares a clean text for a page: names and tags become links, references are told apart from those of other texts on the page, and what comes from other websites or runs as a program waits for a click.
* `signs(): array` Returns the signs of formulas by their names in TeX: name => [element, sign].
* `style(string $style, ?array $only = null): string` Keeps the harmless parts of a style attribute: known properties, and values that neither load anything except pictures nor leave the place of the text.
* `tag(string $html, int $at): ?array` Reads the tag at a place in HTML in the way browsers do.
* `tree(string $html): array` Takes clean HTML apart: texts are strings, elements are objects with name, has (attributes) and in (contents).
* `untree(array $nodes): string` Writes the HTML of parts that Markup::tree() has taken apart.
* `written(string $html, string $format): string` Writes clean HTML in Markdown, in BBCode or without formatting, for another editor or another network.

### Measure

Turns measures into what the database can sort by.

* `sql(Word $measure): string` Returns what the database sorts by for a measure that somebody has made of weights: what counts how much, and after how many hours it counts only half.

### Menu

The menus of the network

* `address(Menu $menu, string $branch = '', array $more = []): string` Returns the address of a menu, or of one inside of it: there, what it holds stands on a page.
* `all(Menu $menu): array` Returns all menus as one list, each with what it holds: for the page with everything, for the button on small screens, and for the right button beside all ideas.
* `anchor(string $key): string` Names the place of an entry on the page of its menu, so that a link can lead to that very entry, also without scripts.
* `at(string $of = ''): Menu` Finds out what is open at an address, so that the menus can follow it: the page, its idea and its list.
* `bar(Page $page, Menu $menu): Html` Makes the bar at the top of every page, with the titles of the menus.
* `begun(Menu $menu, int $most = 5): array` Returns what the person has begun and not finished: their drafts, and questions that they have answered only in part.
* `besides(array $ways): Html` Makes the small links below something: what else leads on from here.
* `branches(Menu $menu): array` Returns all menus, and the parts of them that open by themselves, as entries: each of them can stand in a toolbar as a whole.
* `built(Menu $menu, string $branch): array` Returns what somebody has built here and what stands in one place of the menus.
* `buttons(Menu $menu): array` Returns the buttons that somebody has built for what is open, as entries: they do the same here as where they stand.
* `called(Menu $menu, string $branch): string` Returns what a menu is called, or a part of it, for whoever may open it.
* `canvas(Menu $menu): ?Idea` Returns the page on which something can be put from here: the one that is open, if the person may build on it.
* `choice(Menu $menu, array $entry, mixed $inside, array $look = []): Html` Makes the link or the button of one entry: the same in the menu that is pulled down and on the page with everything.
* `crumbs(array $path): Html` Shows where a function stands in the menus, above the page that it opens.
* `deeds(Menu $menu, array $groups, array $without = []): array` Returns what can be done with the idea that is open: what belongs to some groups of actions, such as "manage" or "react".
* `door(Menu $menu, string $branch): ?array` Returns how a menu is called, or a part of one: its title, its picture, and what it is good for.
* `doors(Page $page): array` Returns what gives a visitor an account, unless the page offers that already: it stands beside the menus.
* `entry(Menu $menu, string $what, array $more = []): ?array` Makes an entry from what it does
* `find(Menu $menu, string $words, int $most = 40, ?array $all = null): array` Finds functions by their words: each word has to occur in the title, in what it says, or in the way that leads to it.
* `flat(Menu $menu, ?array $entries = null): array` Returns every entry of every menu in one list, each with the way that leads to it.
* `from(?Idea $about = null): Menu` Returns the menus as they are at the page from which somebody has come: the one below a window, or the one before this.
* `general(Menu $menu): array` Returns what can be done only as soon as something is open: with an idea, with a list, on a page.
* `groups(Menu $menu, string $name): array` Returns what stands on the first level of a menu: only groups, each named after what people do there.
* `here(Page $page): Menu` Returns the menus that stand on a page.
* `holder(Menu $menu): ?Idea` Returns where something new belongs that is added from here: into the space, the album or the project that is open or meant, if the person may put something there.
* `holds(Menu $menu, string $branch): array` Returns the entries of a menu, or of one inside of it
* `isLocal(Menu $menu): bool` Tells whether there is a local menu for somebody: for everybody with an account, and for visitors as soon as one has been built for them.
* `isThere(Menu $menu, string $branch): bool` Says whether a menu, or a part of one, holds anything at the moment.
* `key(Menu $menu, array $entry): string` Returns the short name of an entry, by which it can be asked for again, and put into a toolbar
* `keys(): array` Returns the keys of entries that have some: what an entry does => key.
* `kind(Menu $menu): ?Word` Returns the format of what is open, whether it is one idea or their list.
* `listed(Menu $menu, string $branch): array` Returns what a menu says that it holds, as it stands there: short names, entries and lines.
* `made(Menu $menu): ?Page` Makes the page that is open, without showing it, and returns it: only then does it know what else can be seen there, and what is related to it.
* `means(Menu $menu, string $what): ?string` Returns what the short name of an entry means, in words, also when nothing is open with which it could be done. null: there is no such thing, or the person cannot know of it.
* `moved(string $what): string` Returns where a menu stands today that somebody has put into a toolbar when it stood elsewhere.
* `of(Page $page): string` Returns the address of what the menus of a page are about: the page itself or, on the pages of the menu, the one from which somebody has come.
* `pages(Menu $menu, string $name): array` Returns the pages of the program that belong into one group of a menu: each page says itself, with its fact "menu", where it stands.
* `panel(Page $page, mixed ...$content): Html` Makes a page that also opens in a window: a heading that asks what somebody wants, and below it what they can choose.
* `path(Menu $menu, array|string $what): array` Returns the entries that lead to a function in the menus, from the title of the menu down to the function itself.
* `pull(Menu $menu, array $entries, string $title, string $about = ''): Html` Makes the list that is pulled down from a menu, with the lists inside of it.
* `returns(array $path): string` Writes the way to a function in the menus for the scripts, which open the menus along it: the short name of each entry, one after the other (see Scripts/returns.js).
* `says(array $entry): string` Returns the title of an entry as it stands in a menu: with dots behind it if something is asked before anything happens, as everybody knows it from programs.
* `standard(): array` Returns the menus at the top into which somebody can put what they have built, as words, in their order.
* `subject(Menu $menu): string` Says in a few words what the local menu is about: the idea that is meant, the list that is open, or the page itself.
* `taken(): array` Returns the single keys that do something with what is on the page (see Scripts/shortcuts.js), so no function of the menus can have them.
* `thing(Menu $menu): string` Returns the short name of the one thing that somebody is on: of the idea that is meant, or of the page that is open.
* `things(Menu $menu, string $name): array` Returns what can be done with one kind of building block, always in the same order: make a new one; change those that there are; see all of them on one page.
* `tidy(Menu $menu, array $entries): array` Makes ready what a menu holds: short names become entries, what is not possible here is left out, and lines stand only between two things.
* `titles(Menu $menu, bool $isAll = false): array` Returns the menus of the program that somebody has, the same on every page: name => what it is called.
* `tree(Menu $menu, array $entries, bool $hasPlaces = false, ?string $place = null): Html` Makes the menus as a page: lists that can be folded and unfolded, with the name of each function and nothing else.
* `undo(Menu $menu): ?array` Returns the entry with which somebody takes back what they have done last.
* `views(?Page $here): array` Returns what else can be seen from a page, as entries for the menu: where it belongs, and its other views.
* `waits(array $entry): ?Html` Shows how much is new behind an entry of a menu, or behind all that it holds: a number, and nothing if there is none.
* `way(Menu $menu, string $what): array` Returns where a function stands in the menus, as the titles that lead to it: where, what, how.
* `ways(Menu $menu): array` Returns what stands in the menu at the top, each with the letter that opens it together with Alt: the menus of the program, and those that somebody has put together.
* `with(Menu $menu, Idea $part): Menu` Returns the same menus for one part of what is open: what they offer is about that.
* `without(Menu $menu, array $entries, array $names): array` Returns entries without those that stand somewhere else already, by their short names, also out of the lists inside of them.
* `written(Menu $menu, string $text): string` Finds the function that somebody means who has written its short name or its title, and returns the short name.

### Money

Amounts of money.

* `convert(string $amount, string $from, string $to): string` Converts an amount into another currency, with the rates that the owner has entered or that have been fetched.
* `currencies(string $used = ''): array` Returns the currencies that people can choose: code => name.
* `decimals(string $currency): int` Returns how many digits a currency has after the point.
* `exact(string $amount, string $currency): string` Writes an amount with as many digits as the currency has.
* `parse(string $text): ?array` Finds the amount and the currency in a text, or returns null.
* `plus(string $a, string $b): string` Adds two whole numbers that may be larger than those a computer can calculate with.
* `text(string $amount, string $currency): string` Writes an amount for people.
* `usual(): string` Returns the code of the currency that the network uses unless people choose another one.

### Name

Everything about how kinds, actions, roles and all other words are called: in every form, in every language, for the whole network or only in one space.

* `derive(string $form, array $names): string` Makes one form of a name from those that are given: by the rules of the language, or by putting them into a sentence.
* `doubles(string $verb): bool` Tells whether the last letter of an English verb is written twice before "ing" and "ed": tagging, planned, beginning.
* `find(string $name, string $folder = 'Kinds'): ?Word` Finds a word by any of its names: in the singular or plural, as the network calls it or as others do.
* `forms(Word $word): array` Returns the forms that a word has: those of a noun, or those of an action.
* `free(string $folder, string $title): string` Makes the name for something that people add to the program: a kind, a role, a measure.
* `given(Word $word, ?Space $space = null, ?Word $kind = null): array` Returns the forms of a name that somebody has given; all others are made from them.
* `irregular(string $sort): array` Returns English words that do not follow the rules: nouns with their plural, or verbs with their past.
* `lower(string $name, bool $isNoun = true, ?string $language = null): string` Writes a name as in the middle of a sentence.
* `of(Word $word, string $form = 'one', array $values = [], ?Idea $about = null): string` Returns how something is called, in the form that a sentence needs.

### Network

The network as a whole: its numbers, what is to be done, and whether the server is well.

* `audience(): string` Returns who sees something if nobody has said so: visitors only where the network is open to everyone.
* `findable(): array` Returns the kinds of ideas that search engines should find.
* `found(array $input): Person` Starts a new network: its name, and the account of the owner.
* `indexKey(): string` Returns the key with which search engines recognise messages from this network.
* `isClosed(): bool` Returns whether a network shows nothing at all to people without an account, whatever somebody has chosen for a single idea.
* `isPublic(?string $host = null): bool` Returns whether the network has a real address, unlike one that is being tried out on somebody's own computer.
* `next(array $look = []): ?Wizard` Returns the wizard with which building a network goes on: what has not been decided about it yet, then its first format.
* `numbers(): array` Returns the most important numbers of the network: name => [title, number, how many new ones in seven days, address, icon].
* `open(?Person $person = null, array $look = []): array` Returns what has not been decided yet about a network: what it is, and what people are asked who join it.
* `privacy(): string` Suggests a text about privacy: what this program does with what people enter.
* `renew(): array` Does what a network has to catch up on after a new version has come, each thing once.
* `sitemap(): string` Lists the parts of the sitemap.
* `sitemapPart(string $kind, int $part): string` Lists the ideas of a kind whose numbers lie in the same 5000, with their pictures and videos; articles of the last two days as news.
* `sitemapWays(): string` Lists the pages that lead to the ideas: the main page and the lists.
* `sizes(Person $person): array` Returns how many ideas of each kind a person can find here: kind => number.
* `tasks(?Person $person = null): array` Returns what is waiting for somebody who looks after the network: [title, address, icon, how urgent: 1 to 3].
* `waiting(): array` Counts what waits for a decision: ideas that have been reported, ideas that somebody has to approve, and people who would like to join.

### Notice

Messages to people about what has happened: on the network, on their phones and by e-mail.

* `count(Person $person): int` Returns how many notices a person has not seen yet.
* `deliver(array $row): array` Sends a notice in all the ways that the person has chosen, unless it has been read in the meantime.
* `digest(Person $person): int` Sends one e-mail with all notices that a person wants to hear about once a day.
* `of(Person $person, int $most = 30, int $from = 0, bool $onlyNew = false): array` Returns the notices of a person, the latest first.
* `seen(Person $person, ?Idea $idea = null, int $id = 0): int` Notes that a person has seen the notices: all of them, those about one idea and what people have written about it, or a single one.
* `send(Person $to, string $type, ?Idea $idea = null, ?Person $actor = null, array $data = []): int` Tells somebody something.
* `spread(Word $notice, ?Idea $idea, Person $person, array $values = [], array $told = []): array` Tells all people who should know about something that has happened, and returns their numbers.
* `text(array $row, bool $isHtml = false): Html|string` Says what a notice is about, with links or without.
* `unsubscribe(Person $person, string $type): string` Returns the address with which somebody ends e-mails of one sort, without signing in.
* `url(array $row): string` Returns the address to which a notice leads.
* `wants(Person $person, string $type): array` Returns how a person wants to be told about something: on the network, on the phone, and by e-mail now, once a day or never.
* `withdraw(Idea $idea, ?Person $actor = null, array $types = []): int` Takes back what people have been told, as long as they have not seen it: about an idea that is gone, or, with $types, about something that somebody does not do any more.

### Outlet

One of the places in Outlets.

* `address(Word $outlet, Idea $idea, string $server = ''): string` Returns the address with which another network opens a new post about an idea, or '' if it lacks something.
* `offered(Idea $idea): array` Returns the places that people are offered for an idea, without those that the owner has switched off.
* `server(string $text): string` Finds the name of a server in what people type when they are asked for it: an address, an account, or the name itself.

### Page

A page that somebody looks at.

* `about(Page $page, Idea $idea): void` Fills in what a page needs that is about one idea: title, picture, the way back, what search engines are told, and what stands beside it.
* `address(Page $page, array $changes = []): string` Returns the address of the page with its parameters, and with changes to them; null takes one out.
* `allow(Page $page): void` Stops whoever may not see a page.
* `at(string $name): string` Returns the address of a page of the program, by its name.
* `back(?string $address, string $default = '/'): string` Returns an address within the network to which somebody can be sent, or the default if it leads somewhere else.
* `begin(): void` Prepares what all pages need: the extensions, and the language of the person who looks at them.
* `built(Person $person): array` Returns the pages and lists that have been built here and that somebody can open on their own, by their names: id => Idea.
* `choices(Page $page, string $name): Html` Shows a page of the settings: the choices that belong to it, each of which leads to its question.
* `embedding(string $address, string $title, int $width = 600, int $height = 420): Html` Returns the code with which another website shows something from here.
* `find(string $path, array $query = []): ?Page` Finds the page that belongs to an address, or returns null.
* `frame(Page $page, Html $content): string` Makes a whole page: at the top the menu, which is the same everywhere, and below it only what somebody has put on the page.
* `go(Page $page, string $address, int $status = 303): mixed` Sends the person on to another page.
* `head(Page $page, array $look): array` Makes what is in the head of a page: styles, scripts, and all that search engines and other networks read.
* `heading(Page $page): Html` Makes the title of a page, with what it says about itself and its buttons.
* `isOpen(Page $page): bool` Returns whether somebody without an account can open a page.
* `make(Page $page): mixed` Makes the contents of a page, if the person may see it.
* `missing(Person $person): Problem` Returns what is said when there is no page, or none for this person.
* `opens(string $address): bool` Returns whether the current person may open an address of this network.
* `outline(string $html): string` Gives every heading the level that fits the place where it stands.
* `overview(Page $page, string $part): Html` Shows all pages of a part of the network as tiles, with a field for finding the right one quickly.
* `parts(string $part, ?Person $person = null): array` Returns the pages that belong to a part of the network, such as "settings" or "manage", in groups: group => [address => Word].
* `refuse(Page $page, Problem $problem): mixed` Says why a page cannot be shown, and what to do next: sign in, search, go to the main page.
* `said(Page $page): Html` Shows the message that has been kept for this page, once.
* `say(string $message, bool $isGood = true, array $ways = []): void` Keeps a message for the next page that the person opens
* `send(Page $page, mixed $content): int` Sends a page
* `serve(string $path): int` Answers a request: finds the page, lets it make its contents, and sends them.
* `stands(Page $page): array` Returns where in the menus the function stands that a page shows (see Menu/path.php): the page says it if it is about something, otherwise it stands there itself.
* `taken(string $name): bool` Returns whether an address cannot be chosen for a space or a page, because something is there already.
* `top(Page $page): ?Html` Makes what stands at the top of a page of the program: where its function is in the menu, its title, and what it is for.
* `view(Page $page, array $changes = []): ?View` Returns the list that a page is about, or null.
* `wanted(Page $page): Page` Returns the page in the form that a program asks for with its header "Accept": an idea as JSON or Markdown, a list as a feed.
* `wantsData(Page $page): bool` Returns whether a program has asked for the page, and not a person.
* `word(Page $page, string $name): Word` Returns another word for making pages, so that one page can let another do the work.

### Pass

A key with which a program uses the network for somebody.

* `covers(Pass $pass, Idea $idea): bool` Returns whether an idea is among the kinds and in the spaces for which a key was made.
* `end(Pass $pass): void` Takes a key back: from now on, nobody can use it.
* `make(Person $person, string $title, array $limits = [], int $expires = 0): string` Makes a key for a program and returns it.
* `note(Pass $pass, array $more): void` Keeps something about a key.
* `of(Person $person): array` Returns the keys of a person, the newest first, also those that do not work any more: the history names them.
* `opened(string $key): Pass` Returns what belongs to a key that a program has sent.
* `refusal(Pass $pass, Word $action, array $values = []): string` Says why a key may not do an action; nothing if it may.
* `told(Pass $pass): string` Says in one sentence what a key can do.
* `use(Pass $pass): int` Notes that a key is used, and refuses it for a while if that happens too often.

### Person

Somebody who uses the network, or somebody from another network.

* `account(Person $person): ?array` Returns the account with which a person signs in: e-mail address, time of the last visit and so on.
* `allowed(Person $person, string $action, Idea $idea, ?array $roles = null): bool` Returns whether the author of an idea allows a person to do something with it.
* `header(Person $idea): Html` Shows the top of a person's page: pictures, name, buttons, and all that they say about themselves.
* `isFriend(Person $person, int $other): bool` Returns whether two people follow each other.
* `isGuest(Person $person): bool` Returns whether somebody is not signed in.
* `keepers(Idea $idea): array` Returns the numbers of the people who look after an idea: the guides of its space, or the moderators of the network.
* `may(Person $person, string $action, Idea|string|null $about = null): bool` Returns whether a person may do something, with an idea, with a kind of ideas or in general.
* `missing(Person $person): array` Returns the questions about people that have to be answered here, and that somebody has not answered yet: name => Field.
* `of(string $account): ?Person` Returns the person who belongs to an account.
* `pass(Person $person, string $for): string` Returns a key with which another program may read what this person sees, for example a feed reader or a calendar, which cannot sign in.
* `passed(string $key, string $for): ?Person` Returns the person whose key this is, or null; see Person/pass.php.
* `rank(Person $person): array` Returns the general roles of a person, from the lowest to the highest.
* `remote(string $origin, array $who): Person` Returns somebody who is at home elsewhere, and makes a page for this person if there is none yet.
* `roles(Person $person, ?Idea $about = null): array` Returns all roles that a person has, in general and for one idea: the author of a post is its "author", a member of the space it is in an "insider", and so on.
* `sees(Person $person, Idea $idea): bool` Returns whether a person may see an idea.
* `shelfCalled(Person $person, string $kind, string $title, ?Idea $place = null): Idea` Returns the album, the folder or the collection of somebody that has a certain name, and makes it if there is none.
* `shelves(Person $person, array $kinds = [], bool $isPointedTo = false, int $most = 200): array` Returns where somebody can put something: the spaces to which they belong, and the albums, folders, projects and the like that are theirs, that they write together with others, that are open to them in a space, or in which something of theirs is already: number => Idea.
* `todo(Person $person, array $facts = []): array` Returns the facts for a list of what somebody still has to do: what they help with, and what they have written down themselves without naming anybody.
* `waits(Person $person): array` Counts what is new for a person, by the page on which it stands: notices, messages and, for those who look after the network, what waits for a decision.

### Picture

Pictures that are drawn by the program.

* `badge(string $name, int $size): string` Draws only the letter of the network in white, on nothing: phones colour it themselves and show it beside the clock.
* `code(string $text): string` Draws a text as a square code (QR) that phones can read, as SVG.
* `icon(int $wanted, bool $isWhole = false): string` Returns the icon of the network as PNG in one of the usual sizes: the picture that the owner has chosen, or the sign that is drawn from its name and colour.
* `ink(string $name, int $size, float $part): Generator` Works out how much of each pixel the first letter of a name covers, or a flower if the letter is not known here: row by row, as numbers from 0 to 1.
* `letter(string $letter): ?string` Returns the lines of a letter or a digit as a path in a square of 100 × 100, or null for signs that are not known here.
* `mark(string $name, int $size, string $colour, bool $isWhole = false): string` Draws the sign of a network that has no picture yet: the first letter of its name on its colour, or a flower if the letter is not known.
* `png(int $width, array $rows): string` Makes a PNG file of rows of pixels, each with four bytes: red, green, blue and how much covers what is behind it.
* `sign(string $name, string $colour): string` Writes the sign that Picture::mark() draws as SVG, which is sharp in every size.
* `strokes(string $path): array` Turns a path (M, L and C) into lines from point to point, for programs that cannot draw curves.

### Pulse

Tells open pages that something is new, without asking the program all the time: each person has a small file whose content changes when something happens.

* `beat(Idea|int $about): void` Changes the file of a person or an idea, so that open pages notice that something is new.
* `file(int $id): string` Returns the name of the file for a person, or for an idea that several people look at.
* `listen(Idea $about, string $for): array` Returns what an element needs so that the page notices when something new has happened to a person or an idea: the script pulse.js looks at a tiny file, which costs the server next to nothing.

### Push

Notices on phones and computers, through the push service of each browser, which cannot read them.

* `add(Person $person, string $session, array $subscription, string $title): int` Remembers a device of a person.
* `browser(string $agent): string` Says in a few words which browser and system somebody uses, so that people recognise their devices.
* `devices(Person $person): array` Returns the devices on which a person wants to hear from the network: those on which they are still signed in.
* `keys(): array` Returns the pair of keys by which push services recognise this network.
* `sealed(string $text, string $theirs, string $secret, ?array $pair = null, ?string $salt = null): string` Encrypts a message so that only the browser that has asked for it can read it (RFC 8291).
* `send(array $device, array $message, string $topic = ''): bool` Sends a message to one device.
* `ticket(string $endpoint): string` Makes the line with which the network shows a push service who it is (VAPID, RFC 8292).

### Reaction

Emoji and other signs with which people react.

* `offered(): array` Returns the reactions that people can choose from.

### Rule

Rules about who may do what

* `actions(string $kind = '*', bool $isSpace = false): array` Returns the actions for which there can be rules, for one kind of content or for all ("*"): name => Word.
* `all(): array` Returns all rules of the network: role => action => kind => "allow" or "never".
* `group(string $group): string` Returns the title of a group of actions.
* `kinds(?Idea $space = null): array` Returns what a permission can be about: everything ("*"), or one kind of content; name => title.
* `matrix(array $rules, string $kind, string $address, bool $isSpace = false): Html` Shows who may do what at a glance: actions below each other, roles next to each other.
* `page(Page $page, string $address, string $role = '', ?Space $space = null): Html` Makes the pages with permissions, for the network or for a space: an overview, and one page for each role, on which every permission is a value that leads to its question.
* `roles(bool $isSpace = false): array` Returns the roles to which permissions can be given: name => title.
* `says(string $verdict, array $roles, string $action, string $kind, ?array $rules = null): bool` Returns whether there is a rule with the given verdict for one of the roles.
* `set(string $role, string $action, string $kind, string $verdict): void` Sets a rule of the network, or removes it if the verdict is empty.
* `tidy(array $rules): array` Removes rules that say nothing.
* `usual(string $role, string $action, string $kind = '*'): bool` Returns whether a role may do something as long as there is no rule about it.
* `with(array $rules, string $role, string $action, string $kind, string $verdict): array` Returns rules in which one has been set; an empty verdict removes it.

### Second

The second step of signing in: a code from an app on the phone, or one of the codes that have been written down.

* `code(string $secret, int $time): string` Works out the code that an app shows for a secret at a time, as in RFC 6238.
* `fits(Person $person, string $code): bool` Returns whether a code is right: that of the last, this or the next half minute, or one that has been written down.
* `known(Person $person): bool` Returns whether this browser has been trusted by the person, so that the code is not needed every time.
* `secret(): string` Makes a new secret for an app.
* `trust(Person $person): void` Remembers this browser for 60 days, so that the person does not need a code there.

### Secret

Encrypts passwords and keys of other services, so that they cannot be read in a copy of the database.

* `open(?string $sealed): ?string` Decrypts a text, or returns null if it has been changed or belongs to another installation.
* `seal(string $text): string` Encrypts a text with the key of the installation.

### Sentence

A text with blanks.

* `answer(array $blank, mixed $value): array` Returns how an answer stands in a text, and its exact value for programs if that is something else: a number, a time.
* `answers(Idea $sentence, Page $page): Html` Shows what people have filled in, on the page of a sentence: what each blank has brought together, and everything that has been made of it.
* `asks(string $words): ?string` Returns which question somebody asks with some words, or null if they are none.
* `becomes(Idea $sentence, Person $person): string` Returns the kind of what somebody makes by filling in a text: the same if they may post that, else a sentence.
* `blank(string $written, int $number = 1, string $before = '', string $after = ''): array` Reads what is written in a blank
* `blanks(string $text): array` Returns the blanks of a text that are still open: name => what is known about it (see Sentence::blank).
* `company(Idea $answer): Html` Introduces those who have filled in the same sentence: what they have in common with this answer, and what they see differently.
* `control(Field $field, mixed $value, string $name, ?string $form = null, string $problem = ''): Html` Makes the control that stands in a blank.
* `crossing(Idea|string $word, int $most = 10): array` Returns the sentences in which a word (or an idea) stands: [[sentence, "flower=roses", number of people], …], the most used first, as far as the person who asks may see it.
* `crossings(Idea|string $word): Html` Shows the sentences in which a word, or an idea, stands: each leads to those who have said it.
* `fields(string $text, ?Idea $sentence = null): array` Returns the blanks of a text as fields of a form: name => field.
* `fill(string $text, array $values, bool $isPlain = false): string` Puts answers into the blanks of a text.
* `guess(string $before, string $after = ''): string` Works out what a blank asks from the words before and after it.
* `home(Idea $sentence, Person $person): ?Space` Returns the space in which an answer appears if nobody chooses another: that of the sentence, if the person may post there.
* `kin(Idea $answer, int $most = 6): array` Returns what other people have made of the same sentence: [[idea, words in common, words that differ], …], those with the most in common first.
* `parts(string $html): array` Divides a text into what stands there and its blanks, the open and the filled ones.
* `people(Idea $sentence, string $said = ''): int` Returns how many people have filled in a sentence, or have put a certain word into one of its blanks ("flower=roses"), as far as the person who asks may see it.
* `plain(string $text): string` Returns a text for places where nobody can fill anything in: mails, feeds, search engines.
* `results(Idea $sentence, int $most = 100): array` Returns what people have put into each blank of a sentence, as far as the person may see it: name => [people, values ([text, people], the most frequent first), sum, average].
* `said(string $text): array` Returns what has been filled into the blanks of a text: name => [text, number or null, number of the idea or 0].
* `shown(string $text, ?Idea $idea = null, array $values = [], array $problems = [], ?string $form = null, string $prefix = 'said'): string` Shows a text with its blanks: with controls for whoever may fill them in, else as gaps.
* `under(Idea $idea): Html` Makes what stands below a text with blanks: the button for filling them in, how many have done so, and the most frequent answers.

### Server

The program that receives the requests, such as Apache.

* `here(?string $software = null): Word` Finds out which web server this is.
* `prepare(string $folder = NF_APP_BASE, ?Word $server = null): bool` Writes the rules into the file that the web server reads by itself.
* `privateFolders(): array` Returns the folders of which nobody may open anything from outside.

### Setting

Settings of the network

* `change(array $values, Outcome $outcome): void` Changes settings and writes into the outcome what they were, so that the change is in the history and can be undone.
* `fields(string $page): array` Returns the settings of one page as fields, or all of them.
* `get(string $name, mixed $default = null): mixed` Returns a setting, or what it is as long as nobody has changed it.
* `isSet(string $name): bool` Returns whether somebody has changed a setting.
* `pages(): array` Returns the pages of settings with their titles: name => title.
* `restore(array $row): void` Takes back a change of settings, with what the history says about it.
* `set(string $name, mixed $value): void` Changes a setting.

### Sheet

Reads tables from spreadsheet programs

* `csv(string $path): Generator` Reads a table whose cells are separated by commas, semicolons or tabs, in any usual character set.
* `keyed(Archive $files, int $sheet = 0): Generator` Reads a table whose first row says what is in the columns: each row as [name of the column => value], the names in small letters.
* `names(Archive $files): array` Returns the names of the sheets in a file.
* `ods(Archive $files, int $sheet = 0): Generator` Reads a sheet of a LibreOffice file.
* `rows(Archive $files, int $sheet = 0): Generator` Reads the rows of a table one after the other: each a list of texts.
* `type(Archive $files): string` Says which sort of table a file is: xlsx, ods, csv, or '' if it is none.
* `xlsx(Archive $files, int $sheet = 0): Generator` Reads a sheet of an Excel file.

### Space

A place that belongs to several people: a group, a class, a club, a forum.

* `admit(Space $space, Person $person, string $role = ''): void` Makes a person a member of a space.
* `around(?Idea $idea): ?Space` Returns the space in which something is, even if it is in a folder in an album of that space, or the space itself.
* `board(Space $space, Page $page): Html` Makes the page on which hosts and guides look after a space: people who ask, what waits or has been reported, members and their tasks, permissions, and what is in the space.
* `guides(Space $space, bool $onlyHosts = false): array` Returns the numbers of the people who look after a space; with true, only of its hosts.
* `header(Space $space): Html` Shows the top of a space: pictures, name, what it is about, and a button for joining.
* `led(int $id, Person $person): Space` Returns the space with the given number if the person looks after it.
* `limit(Space $space): string` Returns who can see at most what is in a space
* `narrow(Space $space): int` Sees to it that nothing in a space is shown to more people than the space allows, however deep it is.
* `pinned(Space $space): Html` Shows what has been pinned in a space, above everything else.
* `roleOf(Space $space, Person $person): ?string` Returns the role of a person in a space: host, guide, insider, another one that the space has, or null.
* `shows(Space $space, Person $person): bool` Returns whether a person may see what is in a space, and not only that it exists.

### Step

A step that somebody takes: an action, with everything that changes while it runs.

* `back(array $row, Person $person, Outcome $outcome): void` Takes back what an entry of the history says: connections, values of other ideas and of the idea itself.
* `changes(Idea $idea, ?array $row = null): void` Notes how an idea is before it changes.
* `connects(int $source, string $relation, int $target): void` Notes how two ideas are connected before that changes.
* `give(Idea $idea, array $was, array $left, Person $person, array $free = []): string` Gives an idea values back that it had before a step.
* `makes(Idea $idea): void` Notes that an idea has been made.
* `mark(string $via): string` Returns a name for everything that is done at once with many ideas: the way by which it came, and a sign of its own.
* `record(Step $step, array $without = []): array` Returns what has changed in a step, for the history, apart from the values of the ideas in $without, which have entries of their own
* `take(Closure $do, array $ideas = [], bool $isNoted = true): Step` Does something, and returns the step: everything that has changed meanwhile.

### Suggest

Finds people, spaces and ideas that somebody could like.

* `around(Word $kind): array` Returns the boxes beside the list of a kind: its most used tags, and who has made most of it.
* `beside(Person $person): array` Returns the boxes beside the feed: what somebody still has to do, people and spaces that they could like, and what many talk about.
* `find(string $words, array $kinds, int $most = 8, ?Person $person = null): array` Finds ideas by the beginning of a name or by words in the title, for fields that offer answers while somebody types.
* `like(Idea $idea): array` Returns boxes with more of the kind that one is looking at: ideas with the same tags, and others by the same author.
* `people(Person $person, int $most = 12): array` Suggests people whom somebody does not follow yet: those followed by the people one follows, those with the same interests or from the same place, those in the same spaces; then those whom many follow.
* `row(Idea $idea): array` Returns what a list of suggestions shows of an idea, for scripts.
* `shared(Person $one, Person $other): ?Html` Shows what two people have in common: interests, spaces, and people whom both follow.
* `spaces(Person $person, int $most = 6): array` Suggests spaces that somebody has not joined: those of the people one follows, those with the same interests, and popular ones.
* `tags(int $most = 12, int $days = 30): array` Returns the tags that have been used most in the last weeks.
* `tagsLike(string $tag, int $most = 15): array` Returns the tags that are used most often together with a tag.

### Tag

Words by which ideas are found.

* `address(string $name, ?Idea $idea = null): ?string` Returns the address of everything with a tag, or nothing if a visitor would find nothing there.
* `count(array $names): void` Counts anew how many ideas have each of these tags.
* `of(string $name, bool $isKept = true): Idea` Returns the idea for a tag.
* `recount(array $ids): void` Counts the tags of some ideas anew, because more or fewer people see these ideas now.

### Talk

The conversation with the network: somebody writes whatever is on their mind, and the network offers what can be made of it.

* `begin(Word $kind, string $words, ?Idea $place = null, ?array $template = null, array $files = []): Idea` Begins something with the words that somebody has written: a draft that only they see.
* `field(string $purpose = 'build', ?Idea $idea = null): Html` Makes the line in which something is written and sent at once: an answer below an idea, a message in a conversation, or, without either, whatever is on somebody's mind.
* `found(string $words): array` Finds pages and settings that are meant by a few words, such as "change the colours" or "who can join".
* `help(): Html` Explains the conversation with examples that can be tried at once.
* `looks(string $words): ?string` Returns the address of what somebody wants to see
* `meant(string $words): ?array` Returns what somebody asks for by name
* `missing(Idea $idea): array` Returns the questions that a draft still needs before others can see it: name => Field.
* `offers(string $words, int $most = 5): array` Returns what can be made of a text, the most likely first.
* `reply(string $words): Html` Answers what somebody has written, without changing anything: shows what they want to see, or offers what can be made of it.
* `said(mixed $content, bool $isMine = false, array $look = []): Html` Shows one turn of the conversation: what somebody has written, or what the network says.
* `show(Html $said, ?Idea $draft = null, string $ask = ''): Html` Shows the conversation: what has been said, and below it the line for writing.
* `shown(string $address): Html` Shows a list in the conversation, with its beginning and a link to all of it; any other page is offered as a link.
* `signs(string $words): array` Returns what can be seen in a text without understanding it: is it a question, a name, a web address, a list, has it a time or a blank?
* `step(Idea $draft, string $ask = ''): Html` Says what comes next for a draft: the question that is asked now, or, if nothing is missing any more, what it consists of and how it can be finished.
* `templates(): Html` Shows the templates with which somebody can begin, or says how one comes about.
* `ways(array $offers, string $label = ''): Html` Shows what can be chosen, as a numbered list: with a click, or by writing the number or the name.
* `when(string $words, ?int $now = null): ?array` Finds a time in a text, as people write it.

### Template

Something that has been built once and is kept under a name: the whole of it or a single part.

* `all(?Person $person = null): array` Returns the templates that somebody can use, by name: their own first, then those that others let them use.
* `keep(Idea $idea, string $title, array $asks = [], string $only = ''): Idea` Keeps what somebody has built as a template, for themselves at first: all of its parts, or only one.
* `meant(string $words): ?array` Returns the template whose name somebody has written, and the words that follow it; or null.
* `of(Idea $idea): array` Returns the template that is kept in an idea.
* `parts(Idea $idea): array` Returns the parts of an idea that somebody has filled in: name => Field.
* `put(array $template, Idea $draft): array` Puts the parts of a template into something that is being built.

### Terminal

The network in a terminal

* `answer(array $words, $in, $out, bool $isAsked = false, $err = null): bool` Does one command and says what has become of it.
* `asMyself(Closure $do): mixed` Does something as the user who gives the command, even if the network runs as another one; see belong.php.
* `ask(Field $field, array $values, $in, $out, bool $isTyped = false): mixed` Asks one question in a terminal until the answer can be used.
* `belong(?int $user = null, ?int $owner = null): bool` Goes on as the user to whom the network belongs, if the administrator of the server gives the command: otherwise the network could not change what has been written meanwhile.
* `files(array $fields, array $values, Person $person): array` Takes over the files of this computer that are named in the answers
* `options(array $arguments, array $names): array` Reads what stands behind a command
* `owner(string $name = ''): Person` Returns the person as whom a command is given: the owner, because whoever can use the terminal has the whole network in their hands anyway, or somebody else whose name is said.
* `split(string $line): array` Divides a typed line into words, as a terminal does: what stands in quotation marks is one word.
* `start(array $arguments, $in = null, $out = null, $err = null): int` Does what stands behind "php collective.php", and returns 0 if it has worked.
* `talk($in, $out): int` Talks with somebody in a terminal: one command after the other, until they say "bye".

### Text

Texts: translations, numbers, addresses made of titles, excerpts.

* `absolute(string $html): string` Makes the addresses in a piece of HTML complete, for feeds, e-mails and other places outside of the network.
* `amount(string $text): ?float` Returns the first number in a text, however it is written: 1,234.5 or 1.234,5 or 1 234,5.
* `count(int $n, string $one, string $many, array $values = []): string` Returns a text for a number of something, with the plural forms of the language.
* `country(string $name): string` Returns the code of a country, given its name in English or in the language of the page, or its code.
* `direction(?string $language = null): string` Returns in which direction a language is written
* `excerpt(Stringable|string|null $html, int $length = 200): string` Returns the beginning of a text, up to a whole word.
* `form(int $n, ?string $language = null): int` Returns which plural form a language uses for a number, counted from 0.
* `html(string $text, array $values = []): Html` Returns a translated text with links or other elements in it.
* `language(?string $code = null): string` Returns the code of the language in which texts are shown, such as "en" or "pt-BR".
* `lines(?string $text): array` Splits what somebody has typed into lines, without empty ones and spaces around them.
* `links(string $text): string` Escapes a text and makes links of the addresses in it.
* `list(array $names): string` Puts names one after the other, as in a sentence.
* `living(string $html): string` Turns names and tags in a text into links: @ada leads to her page, #roses to everything about roses.
* `name(string $title, int $length = 40): string` Makes a name for something in the program from a title: letters, digits and underscores.
* `number(float|int|string $number, ?int $decimals = null, ?string $language = null): string` Writes a number as people write it in the current language.
* `of(string $text, array $values = []): string` Returns a text in the language of the person who looks at it.
* `own(string $address): string` Returns an address of this network without its beginning, so that it stays right when the network moves.
* `paragraphs(string $text): string` Makes HTML of a text without formatting: paragraphs, line breaks and links.
* `plain(Stringable|string|null $html): string` Returns the text of a piece of HTML in one line.
* `short(int $number): string` Writes a large number in little space, as in "12K likes".
* `slug(string $title, int $length = 70): string` Returns the part of an address that stands for a title.
* `tags(string $text): array` Returns the words that are marked with # in a plain text.
* `titles(array $ideas, int $length = 60): string` Returns the titles of ideas as part of a sentence.
* `together(array $words, string $last = ''): string` Joins words the way people say them one after the other.
* `translations(): array` Returns the translations of the current language

### Time

Times and dates.

* `ago(int $time, ?int $now = null): string` Says how long ago something was, or how long it will take.
* `date(int $time, ?string $format = null): string` Writes a date with the names of days and months in the current language.
* `field(int $time, bool $withTime = true): string` Writes a time for a field of a form, in the time zone of the person.
* `iso(int $time): string` Writes a time for programs.
* `long(int $seconds): Html` Writes how long a video or a sound is, the way players do it.
* `names(): array` Returns the days that people call by a name, in their language, and how a program writes them.
* `next(int $first, string $repeats, int $after, ?DateTimeZone $zone = null): ?int` Returns when something that repeats happens next after a certain time.
* `of(mixed $value): ?int` Returns the seconds since 1970 for what a field with a time contains, or null.
* `period(int $seconds): ?string` Writes how long something takes in the way that programs read it.
* `read(string $text, ?int $now = null): ?int` Returns the time that somebody has entered, or null if it is not one.
* `show(int $time, ?int $now = null): Html` Shows a time in words; the exact time appears when somebody points at it, and programs can read it.
* `unit(string $word): ?int` Returns how many seconds a unit of time has, as people write it, or nothing if it is none.
* `zone(): DateTimeZone` Returns the time zone for showing times: that of the current person, or that of the network.

### Tool

What the editor asks the server for: which tools there are, their dialogs, and what they put into a text.

* `address(string $text, string $field = 'address'): string` Completes an address as people write it.
* `caption(mixed $what, ?string $caption = '', ?string $place = '', ?string $width = null): Html` Puts something into a frame with a caption and a place on the page.
* `form(Word $tool, array $values = [], array $problems = [], bool $isThere = false): Html` Shows the dialog of a tool, filled in with what is there already.
* `groups(): array` Returns the groups in which the editor shows its tools.
* `list(?Person $person = null): array` Describes all tools that a person may use, in the order in which the editor shows them.
* `make(string $name, array $sent): array` Makes what a tool puts into the text of what has been filled in: ['html' => …], ['sets' => attributes] for tools that change an element, or ['problems' => …].
* `media(string $address, ?string $title = null): ?Html` Makes an element that shows what an address leads to, if its ending says that it is a picture, a sound or a video.
* `signs(Word $tool): array` Returns what a tool puts around a text, for each way of writing; {} is the place of the text.

### Toolbar

Functions that somebody has put together: a row below the menu, a menu of one's own, links at the end of every page, a row on one page, or the menu at the top itself.

* `all(Person $person): array` Returns the toolbars that stand on every page for a person, the oldest first: their own, and those for everybody.
* `at(Menu $menu, string $stands): array` Returns the toolbars that stand in one place, without those that the person has put away.
* `entries(Idea $toolbar, Menu $menu): array` Returns what stands in a toolbar at the moment, as entries: each goes by the page that is open, and says how it is now.
* `fits(Idea $toolbar, Menu $menu): bool` Says whether a toolbar is for what is open, or for the idea in a list that is meant.
* `foot(Menu $menu): Html` Makes the foot of every page from the toolbars that stand there: plain lists of links, each with a name.
* `isForAll(Idea $toolbar): bool` Says whether a toolbar counts for others as well, and not only for whoever has put it together: that is up to those who look after the network.
* `keys(Menu $menu): array` Returns the keys that somebody has given to functions in their toolbars: key => short name.
* `mine(Person $person): array` Returns the toolbars that a person may change, wherever they stand.
* `offers(Menu $menu, string $words, int $most = 12): array` Finds what somebody could put into a toolbar by its words: whole menus, every function that stands in one, what can be done with whatever will be open, and a line in between.
* `putAtFoot(array $pages, Person $person): Idea` Puts pages at the end of every page, as links for everybody: into the toolbar that stands there, or into a new one.
* `rows(Menu $menu): Html` Returns the rows below the menu, the same on every page, as far as something in them is possible there.
* `show(Idea $toolbar, Menu $menu): Html` Shows a toolbar as a row.
* `things(): array` Returns the things for which a toolbar can be: pages and lists, people and spaces, and every idea of a format.
* `tool(Menu $menu, array|string $entry, string $style = 'both'): Html` Makes one entry of a toolbar: a link, a button, or a menu that opens there.
* `usual(): array` Returns the menu at the top as it is without anybody's doing, as the rows of a toolbar: with them begins whoever wants to put it together anew.

### Trap

Traps for programs that fill in forms: people do not notice them.

* `check(array $sent): void` Refuses a form that a program has filled in: the field that nobody sees has something in it, or it came back at once.
* `fields(): Html` Makes the hidden parts of a form that catch programs.
* `stamp(?int $time = null): string` Returns when a form has been made, signed so that nobody can change it.

### Version

The state of the program itself: where it has come from, whether there is a newer one, and what is new in it.

* `look(?int $now = null): bool` Looks for a new version, and gets it or tells the owner, as the setting "updates" says.
* `news(?string $path = null): array` Returns the titles of what has changed, the newest first, from the list of changes that comes with the program.
* `shown(): Html` Shows the version of the program, what is new in it, and a button for getting the newest one.
* `update(): ?array` Gets the newest state of the program from where this one has come, and puts it in place.

### View

A list as people see it: with a bar for searching, filtering, sorting and grouping, in the form that they like, page by page.

* `address(View $view, array $changes = []): string` Returns the address of a list with other choices; null takes one back.
* `at(string $address): ?View` Opens the list at an address as somebody sees it, or returns null if there is none for them.
* `built(Idea $list, array $chosen = [], string $path = ''): View` Returns the list that somebody has built, as a person sees it: everybody finds in it what they may see.
* `chips(View $view): Html` Shows what a list is filtered by.
* `columns(View $view): array` Returns the columns of a table: name => [title, sort, class, show].
* `contents(View $view): Html` Shows the ideas of a list, in groups if somebody wants them, with ways to the next pages.
* `deeds(View $view): array` Returns what can be done with many of the ideas in a list at once: ['Change' => ['move' => Move, …], …].
* `deeper(Html $contents): Html` Moves the headings of a list one level down, for a list that has a heading of its own: so whatever is in it stands below its name in the outline of the page.
* `displays(View $view): array` Returns the forms in which a list can be shown: name => Word.
* `fields(View $view): array` Returns the fields by which a list can be filtered: name => Field.
* `fits(Word $display, array $kinds, array $types): bool` Returns whether a display suits what is in a list: some are only for certain formats and for what is like them, others need a certain kind of answer.
* `inOrder(View $view, string $field, array $groups): array` Puts the groups of a list in order: where people choose from several answers, in the order in which these are asked; otherwise the largest first.
* `knowledge(View $view): array` Returns what is known about a list, one thing after the other: how much is in it, what that is, and the address under which programs subscribe to it.
* `line(View $view): Html` Says in one line how a list is shown: every value in it leads to its question.
* `looks(array $displays): array` Returns what a question about the display offers, for the facts of a field: the names of these displays, their icons, and what each is like.
* `menu(View $view, Idea $idea): ?Html` Returns the button for everything that can be done with an idea in a list.
* `merged(array $facts, array $chosen): array` Puts together what a list is about and what somebody has chosen.
* `nameOf(string $field, string $value, array $kinds = []): string` Returns how the value of a field is shown as a title: the name of a person, of a kind, of a choice.
* `opened(string $sealed, ?Person $person = null): ?array` Reads what View::sealed() has written, or returns null if it has been changed or belongs to somebody else.
* `own(Person $person): array` Returns how somebody sees things: what comes first, the shortcuts, and lists that are shown in another way than usual.
* `pages(View $view, bool $hasMore): Html` Makes the ways to the other pages of a list.
* `places(int $most = 0): array` Returns what there is to see for somebody, as entries for the menu: their shortcuts, the pages and lists that somebody has built, each format of which there is something, the spaces they belong to, and their own page as soon as something stands on it.
* `same(View $view): Html` Says how a program or a terminal gets the list as it is now: with the same words, filters and order.
* `sealed(View $view): string` Returns what a list is about as a text that can be sent through a form, and cannot be changed on the way.
* `show(View $view): Html` Shows a list, and what somebody has chosen to see of it.
* `sorts(View $view): array` Returns the ways in which a list can be sorted: name => title.
* `usual(string $path): array` Returns what somebody has chosen as the usual way of a list, or else what the network has: ['sort' => 'best', ...].
* `without(View $view, array $kinds): View` Returns the same list without some kinds, because they stand somewhere else on the page.

### Wizard

The way through an action: one question at a time.

* `address(Wizard $wizard, string $step = ''): string` Returns the address of a question, or of what has been said so far.
* `answer(Page $page, Word $action, array $ids, array $sent): mixed` Takes the answer to one question.
* `ask(Wizard $wizard, Field $field, mixed $value = null, string $problem = ''): Html` Asks one question: what has been said before, how many there are, the question itself, its answer, and "Next" and "Previous".
* `becomes(Wizard $wizard): string` Says what becomes of the answers of a wizard, before the first one is given: whether each counts at once, which button does it in the end, and whether it can be taken back.
* `begin(Wizard $wizard): Html` Makes the start page of a wizard: how many questions follow and what becomes of the answers, "Start" and the way back to the menu, and then each question with the reason why it is asked and what happens without an answer.
* `besides(Wizard $wizard, array $fields, array $values, array $problems = []): array` Returns what can be said as well when the last question is asked, as buttons: the answer that has been written is kept, and that question comes next.
* `end(Wizard $wizard): void` Forgets what has been answered: it is done, or somebody does not want it any more.
* `explain(Wizard $wizard, Field $field, bool $isDone, mixed $value = null): Html` Explains a question before it is asked: why it is asked, and what happens with an answer or without one.
* `finish(Wizard $wizard): ?array` Returns the last button: what it says, where it leads, and what goes along.
* `fits(array $fields, array $look = []): bool` Returns whether these fields are asked one by one: always, unless there is nothing to ask, or a line in a page asks for one thing and stays there.
* `hasStart(Wizard $wizard): bool` Returns whether "Previous" leads from the first question of a wizard to its start page, see begin.php: if there are several questions, and they do not stand on another page.
* `isBeginning(Wizard $wizard): bool` Returns whether a wizard shows its start page now, see begin.php.
* `isLast(Wizard $wizard, string $name): bool` Returns whether the answer to a question finishes everything.
* `isSuggested(Wizard $wizard, string $name): bool` Returns whether the answer to a question is only the one that an example suggests, and nobody has said yes to it yet.
* `keep(Wizard $wizard): Wizard` Keeps what has been answered so far, before the next question comes: thirty days for members, one day for guests.
* `kept(string $code): ?array` Returns what has been answered so far under a code, or null if it is not there any more, or belongs to somebody else.
* `known(Wizard $wizard): array` Returns what goes along from question to question: where the answers wait or, as long as there are none, what it is about and what was given.
* `leave(Wizard $wizard): ?Html` Makes the way out of a wizard that has asked nothing yet: back to the menu, to the very entry that has led here; or, for a function that stands in no menu, to where somebody has come from.
* `next(Wizard $wizard): string` Returns the next question that needs an answer, or nothing if everything needed has been said.
* `of(Word $action, array $ideas = [], array $given = [], array $look = []): Wizard` Begins the way through an action, or goes on with it: with the ideas that it is about, what is known already, and how it looks.
* `read(Wizard $wizard): array` Returns the questions that make sense after what has been answered, all values as they are now, and what is wrong with them.
* `respond(Wizard $wizard, Page $page, string $message = '', array $ways = []): mixed` Answers with what comes next: a script gets it as a part of the page that is open, everybody else a page of its own.
* `seal(Wizard $wizard): Html` Returns the entry with what is never kept, such as a password: it goes along with the form, so that only this server can read it, for half an hour.
* `show(Wizard $wizard): Html` Shows what comes now: the start page, the question whose turn it is, or what has been said so far, with the button that finishes it.
* `steps(Wizard $wizard): array` Returns the questions that need an answer, in their order, and whether each has one: what is needed and does not stand there by itself, and what says about itself that it is asked.
* `sum(Wizard $wizard, array $fields, array $values): Html` Shows what has been said so far, each value leading to its question, and the button that finishes it.
* `text(Field $field, mixed $value): string` Returns a value in a few words, for the list of what has been said.
* `title(Wizard $wizard): string` Returns what is being done, as the title of a page says it.
* `told(Wizard $wizard, array $sentences, array $fields, array $values): Html` Says sentences with blanks: every value stands in its place and leads to its question, and what is missing is a blank to fill in.
* `values(Wizard $wizard, array $fields, array $values): array` Returns the values as a list, each leading to its question: first what has been said, or can be set, then what can be added.
* `waiting(Person $person, string $action = ''): array` Returns what somebody has begun to answer and not finished yet, the newest first: ['code', 'title', 'action'].
* `way(Wizard $wizard): array` Returns the entries that lead to the function of a wizard in the menus, from the title of the menu down to the function; [] if it stands in none.
* `ways(Field $field, mixed $value = null, array $look = [], bool $isInSentence = false, string $now = 'as it is now'): ?Html` Returns the answers of a question as buttons, if there are only a few of them: pressing one is enough.

### Work

Something that takes longer than a page may take: an import, a copy to take along.

* `clear(Work $work): void` Removes the working copies: the archive that somebody has sent, what was unpacked of it, or a package that is not needed any more.
* `every(string $every): int` Returns after how many seconds a piece of work is done anew; 0: never.
* `finish(Work $work): Work` Ends the work: says when it was finished, when it is done anew, and tells the person if they were not looking.
* `folder(Work $work): string` Returns the folder in which a piece of work keeps what it needs.
* `pause(Work $work): Work` Pauses the work, and does not repeat it any more.
* `progress(Work $work): Html` Shows how far the work has come.
* `remark(Work $work, string $what, string $why): void` Notes that something did not work, and why.
* `rest(Work $work): void` Writes down what a slice of the work has to leave for the next one.
* `troubles(Work $work): ?Html` Shows what did not work, folded together.
* `wake(Work $work): void` Prepares what a slice of the work needs.
* `work(Work $work, float $seconds = 15.0): Work` Carries on with the work for some seconds, with the rights of the person it is done for.

### Xml

Reads XML files of any size.

* `entry(DOMXPath $page): array` Finds out what a web page is about: its title, text, author, date, tags and picture.
* `inner(?DOMNode $node): string` Returns what is inside of an element as HTML.
* `items(string $path, array $names): Generator` Reads all elements with a name in an XML file one after the other, however large the file is.
* `page(string $html): DOMXPath` Opens a web page or a piece of HTML for searching in it.
* `strict(string $html): string` Writes HTML so that strict programs can read it as well (XHTML): everything is closed, and only what a book may have stays.

### Yaml

Reads YAML: facts at the top of text files, settings of other programs.

* `read(string $text): mixed` Reads YAML, the form in which many programs keep facts at the top of a text file or in settings.

## Words

### Actions

What can be done: publish, edit, move, follow, buy ...

`accept` Let in · `accept_invitation` Accept the invitation · `add_device` Tell me on this device · `add_file` Keep
a file · `add_person` Add a person · `appoint` Give a task in the space · `appoint_member` Give somebody a task ·
`approve` Approve · `arrange` Change the order · `attach` Attach something · `attend` Answer the invitation ·
`begin_import` Take over · `begin_second` Switch on the second step · `bell` Tell me about news · `block` Block ·
`build` Build · `build_example` Build all of it as suggested · `carry` Go on · `change` Change a field ·
`change_email` Change the e-mail address · `change_password` Change the password · `check` Check my answers ·
`choose` Keep · `collect` Add to … · `come_in` Come in · `configure` Settings · `convert` Turn into something
else · `copy` Copy · `cowrite` Write together · `decline` Do not suggest again · `delete` Delete ·
`delete_account` Delete my account · `drop_question` Take a question away · `edit` Edit · `embed_anything` Show any
website inside a text · `empty_log` Empty the list of errors · `empty_shelf` Begin with a blank slate ·
`end_second` Switch off the second step · `enter_code` Enter the code · `erase` Delete for good · `export` Export
· `feature` Recommend · `fill` Post in it · `fill_in` Fill in · `finish` I have finished this · `follow` Follow
· `forget_password` New password · `forget_view` Take it away · `give` Hand over · `help` I’ll do it · `hide`
Hide · `import` Import · `introduce` Introduce yourself · `invite` Invite · `invite_friends` Invite others ·
`join` Join · `keep_template` Keep as a template · `leave` Leave · `like` Like · `lock` Close · `look_back` See
earlier versions · `make_key` Make a key · `merge` Merge · `move` Move · `mute` Mute · `new_password` Choose a
new password · `only` Only some of them · `pause` Pause · `pin` Pin · `publish` Publish · `publish_directly`
Publish without approval · `put_at_hand` Put a function into the local menu · `put_away` Put away · `put_in` Put a
function into it · `rate` Rate · `readmit` Readmit · `refuse` Refuse · `release` Publish now · `remove_device` No
longer on this device · `renew_addresses` Make new private addresses · `replace` Find and replace · `reply` Comment
· `report` Report · `restore` Restore · `role` Change the role · `run_programs` Put own programs into a text ·
`save` Save · `secure` Switch to https · `see` See · `see_all` I have seen all notices · `send_confirmation` Send
the link again · `set_look` Look · `set_mail` Settings for e-mail · `set_own_look` Change the look · `set_rules`
Decide who may do what · `set_space_rules` Permissions in the space · `set_view` This list · `settle` Nothing is
wrong · `several` Several at once · `shape` Build a format · `shape_me` You · `shape_network` The network ·
`shape_question` Build a question · `share` Share · `share_to` Share there · `sign_in` Sign in · `sign_out` Sign
out · `sign_out_others` Sign out everywhere else · `sign_up` Join · `solved` This is the solution · `split` Make a
new topic · `start_chat` New conversation · `start_with` Show it first · `suspend` Suspend · `switch_kind` Take
ready-made formats · `tag` Tag · `take_back_key` Take back a key · `take_out` Take it out · `test_mail` Send me an
e-mail · `tick` Mark as done · `try_device` Try it out · `undo` Undo · `undo_import` Take it back · `update` Get
the newest version · `verify` Verify · `vote` Vote · `work_now` Do the work now · `write` Write a message ·
`write_message` Send

### Channels

Ways to reach people outside the network: e-mail, their phones, and what extensions add. send() returns whether it worked.

`mail` E-mail · `push` On this device

### Checks

Checks for uploaded files.

`empty` Is there anything in it?

### Checkups

What is checked about the host and the network.

`closed` Private files · `connections` Connections · `data` Data · `encryption` Encryption · `errors` Errors ·
`files` Files of the program · `letters` Letters · `mail` E-mail · `names` Names in other scripts · `pages`
Privacy · `php` PHP · `pictures` Pictures · `place` Place for the data · `pulse` Work in the background ·
`reading` Feeds and archives · `secure` Secure connection · `storage` Files

### Choices

What people choose for themselves: language, size of letters, who may write to them.

`allows` Who may do what? · `alone` Do not suggest me to others · `audience` Who can see your page? · `calm`
Nothing moves by itself · `currency` Show prices in this currency as well · `font` Letters · `hidden` Keep my page
out of search engines · `language` Language · `notices` What do you want to hear about? · `quiet` Do not show
others when I was last here · `scale` Size of the letters · `shortcuts` Keys for quick ways · `starts` Explain
first · `time_zone` Time zone · `tone` Light or dark

### Conditions

Comparisons

`after` is after · `before` is before · `between` is between · `coming` I am coming · `contains` contains ·
`empty` is empty · `filled` is filled in · `followed` is somebody whom I follow · `have` includes something that I
have · `havent` includes nothing that I have · `in` is one of · `is` is · `isnt` is not · `joined` is a space
that I have joined · `lacks` does not contain · `less` is less than · `liked` has a tag that I follow · `mine` is
me · `more` is more than · `next` is in the next … days · `no` no · `out` is none of · `past` is in the last
… days · `starts` starts with · `yes` yes

### Connections

Ways between the network and other programs, as the page "Feeds and connections" shows them.

`app` As an app · `browser` From your browser · `calendar` Calendar · `feeds` Feeds · `programs` Own programs ·
`searching` Search engines and assistants · `websites` On other websites

### Databases

Where a network can keep its data.

`file` In a file on this server · `mysql` In a database of the host

### Displays

Forms in which a list can be shown.

`agenda` Agenda · `board` Board · `calendar` Calendar · `cards` Cards · `cloud` Cloud · `feed` Feed · `gallery`
Pictures · `index` Index · `list` List · `people` Portraits · `playlist` Playlist · `slideshow` Slides · `steps`
Steps to tick off · `stories` Stories · `table` Table · `talk` Conversation · `tiles` Small tiles · `timeline`
Timeline · `tree` Tree · `voices` Voices

### Elements

The elements of HTML that a text may contain: each file in Elements/ describes one of them, with an example that is used for the tests, for the help page and by the editor.

`a` Link · `abbr` Abbreviation · `acronym` Abbreviation · `address` Contact details · `applet` Java program ·
`area` Part of a picture that is a link · `article` Article · `aside` Remark · `audio` Sound · `b` Bold, without
being important · `base` Address to which all others belong · `basefont` Letters of the whole page · `bdi` Text
whose direction is not known · `bdo` Text in the other direction · `bgsound` Music in the background · `big` Larger
· `blink` Blinking · `blockquote` Quotation · `body` Contents of a page · `br` New line · `button` Button ·
`canvas` Area on which a program draws · `caption` Title of a table · `center` Centred · `cite` Title of a work ·
`code` Code · `col` Column of a table · `colgroup` Columns of a table · `data` Text with a value for machines ·
`datalist` Suggestions for a field · `dd` Explanation of a term · `del` Deleted · `details` Folded text · `dfn`
Term that is being explained · `dialog` Window · `dir` List of files · `div` Part · `dl` Terms with explanations
· `dt` Term · `em` Emphasized · `embed` Something from another program · `fieldset` Box with a title on its edge
· `figcaption` Caption · `figure` Picture or table with a caption · `font` Letters · `footer` End of a part ·
`form` Form · `frame` Part of a page made of several pages · `frameset` Page made of several pages · `h1` Heading 1
· `h2` Heading 2 · `h3` Heading 3 · `h4` Heading 4 · `h5` Heading 5 · `h6` Heading 6 · `head` Head of a page ·
`header` Beginning of a part · `hgroup` Heading with a line below it · `hr` Line across · `html` A whole page ·
`i` In another tone · `iframe` Something from another website · `image` Picture · `img` Picture · `input` Box to
tick · `ins` Added · `isindex` Question to the visitor · `kbd` Key · `keygen` Maker of keys · `label` Label ·
`legend` Title of a box · `li` Item of a list · `link` Connection of a page to a file · `listing` Listing of a
program · `main` Main part of a page · `map` Picture with links in parts of it · `mark` Highlighted · `marquee`
Text that moves · `math` Formula · `menu` List of commands · `menuitem` Item of a menu · `meta` Fact about a page
· `meter` Value on a scale · `multicol` Columns · `nav` List of links · `nobr` Text in one line · `noembed` Text
for old browsers · `noframes` Text for old browsers · `noscript` Text if there are no scripts · `object` Something
from another program · `ol` Numbered list · `optgroup` Group of answers · `option` Answer · `output` Result · `p`
Paragraph · `param` Value for a program · `picture` Picture in several versions · `plaintext` Everything from here
on as it was typed · `pre` Text as it was typed · `progress` Progress · `q` Short quotation · `rb` Word with a
reading aid · `rp` Brackets around a reading aid · `rt` Reading aid · `rtc` Several reading aids · `ruby` Word
with a reading aid above it · `s` Not valid any more · `samp` Output of a program · `script` Program · `search`
Part for searching · `section` Section · `select` Field to choose from · `slot` Place in an element of one’s own
· `small` Small print · `source` Version of a picture, video or sound · `spacer` Space · `span` Piece of text ·
`strike` Struck out · `strong` Important · `style` Rules for the look · `sub` Subscript · `summary` Title of a
folded text · `sup` Superscript · `svg` Drawing · `table` Table · `tbody` Rows of a table · `td` Cell ·
`template` Pattern · `textarea` Field for text · `tfoot` Last rows of a table · `th` Head of a row or column ·
`thead` First rows of a table · `time` Date or time · `title` Title of a page · `tr` Row · `track` Subtitles ·
`tt` Letters of a typewriter · `u` Underlined · `ul` List · `var` Variable · `video` Video · `wbr` Place where a
long word may be broken · `xmp` Example as it was typed

### Examples

Examples of what can be built here.

`about` About us · `blog` Blog · `classic` A network as in 2008 · `events` Events · `forum` Forum · `helpers` Who
can help with what · `market` Small ads · `mine` A first page of your own · `newspaper` Like a newspaper · `night`
Dark and quiet · `pictures` Photos · `questions` Questions and answers · `recipes` Recipe book · `welcome` A page
for visitors · `wishes` Suggestions · `writing` A toolbar for writing

### Fields

Types of fields.

`allowances` Who may interact · `answers` Answers to choose from · `audience` Audience · `blocks` Parts of a page
· `choice` Choice · `choices` Several choices · `code` Program code · `colour` Colour · `conditions` Conditions
· `country` Country · `currency` Currency · `date` Date · `display` Way of showing · `done` Done or not ·
`duration` Duration · `email` E-mail address · `embed` From another website · `emoji` Emoji · `entry` Function ·
`fields` Fields · `file` File · `files` Files · `formula` Calculated value · `group` Group of fields · `hearing`
What somebody hears about · `hidden` Hidden value · `icon` Icon · `idea` Another idea · `ideas` Several ideas ·
`keys` Key · `kinds` Kinds of content · `language` Language · `line` Line of text · `lines` List of lines ·
`measure` Order · `moment` Date and time · `money` Price · `name` Address · `number` Number · `pairs` Names and
values · `password` Password · `people` People · `person` Person · `phone` Telephone number · `pick` Choice, all
answers visible · `picture` Picture · `pictures` Pictures · `place` Space, album or folder · `plain` Text without
formatting · `rating` Stars · `rich` Formatted text · `roles` Roles · `rows` List with several fields · `said`
What has been filled in · `secret` Secret · `sentence` Sentence with blanks · `slider` Slider · `sound` Recording
· `span` From – to · `spot` Location · `steps` Steps · `structure` Structured value · `tags` Tags · `theme`
Look · `time` Time of day · `tools` Tools of the editor · `trigger` Trigger · `video` Video · `view` List ·
`web` Web address · `weights` What counts how much · `yes` Yes or no · `zone` Time zone

### Formats

Forms in which ideas leave the network, and come into it: feeds, calendars, tables, documents.

`archive` Everything, with files · `atom` Atom · `bluesky` Bluesky · `book` Book (EPUB) · `bookmarks` Bookmarks ·
`csv` Table (CSV) · `documents` Texts · `evernote` Evernote · `facebook` Facebook · `flickr` Flickr · `folders`
Folders with texts · `geojson` Map (GeoJSON) · `ghost` Ghost · `html` One page · `ics` Calendar · `instagram`
Instagram and Threads · `json` Everything (JSON) · `json_feed` JSON Feed · `keep` Google Keep · `kml` Map (KML) ·
`linkedin` LinkedIn · `markdown` Markdown · `mastodon` Mastodon · `medium` Medium · `misskey` Misskey · `opml`
List of feeds (OPML) · `reddit` Reddit · `rss` RSS · `slack` Slack · `substack` Substack · `table` Table ·
`telegram` Telegram · `text` Plain text · `tumblr` Tumblr · `vcf` Contact · `wordpress` WordPress · `workbook`
Workbook (Excel) · `x` X (Twitter)

### Hosts

The places where a network can run: the panels of web hosts, servers of one's own, containers.

`cpanel` cPanel · `debian` Debian or Ubuntu · `directadmin` DirectAdmin · `docker` Docker · `hpanel` hPanel ·
`plesk` Plesk · `redhat` Red Hat, Alma, Rocky or Fedora

### Jobs

Work for the background.

`act` Actions with many ideas · `checkup` Checks the host and the network, and tells the owner what has changed ·
`clean` Removes what was deleted long ago · `deliver` Sends a notice to the phone and by e-mail · `digest` Sends one
e-mail a day with what is new · `due` Reminds people of what they want to do · `expire` Ends what was only for a
while · `happened` What follows from something that has happened · `indexnow` Tells search engines about new pages
· `pulse` Regular work · `repeat` Moves repeating events on to their next date · `soon` Reminds people of events ·
`turn` Takes over answers into another form · `undo` Taking back what was done with many ideas · `update` Looks for
a new version of the program · `work` Imports, exports and other long work

### Kinds

Kinds of ideas: post, photo, event, person, space ...

`action` Button · `album` Album · `article` Article · `automation` Automation · `bookmark` Link · `chat`
Conversation · `collection` Collection · `comment` Comment · `course` Course · `event` Event · `export` Copy to
take along · `faq` Answer · `file` File · `folder` Folder · `goal` Fundraiser · `import` Import · `job` Job ·
`kind` Kind of content · `lesson` Lesson · `measure` Sort order · `message` Message · `news` Announcement ·
`note` Note · `outlet` Place to share · `page` Page · `person` Person · `photo` Photo · `poll` Poll · `post`
Post · `product` Offer · `project` Project · `question` Question · `quiz` Quiz · `quote` Quote · `reaction`
Reaction · `review` Review · `role` Role · `sentence` Sentence · `song` Song · `space` Space · `step` Step ·
`story` Story · `tag` Tag · `template` Template · `term` Term · `text` Text · `toolbar` Toolbar · `topic` Topic
· `video` Video · `view` List

### Listeners

What follows when something has happened: automations, webhooks, other networks.

`indexnow` Tell search engines

### Looks

Looks to choose from: a colour for buttons and links, one for dark pages, letters and corners.

`arcade` Arcade · `berry` Berry · `clay` Clay · `garden` Garden · `harbor` Harbor · `ink` Ink · `lavender`
Lavender · `midnight` Midnight · `moss` Moss · `paper` Paper · `sky` Sky · `sunrise` Sunrise

### Measures

What comes first in a list: the newest, what people talk about, the best.

`active` Last activity · `best` Best · `changed` Last changed · `chosen` For you · `discussed` Most discussed ·
`ending` What ends first · `given` In the chosen order · `newest` Newest · `oldest` Oldest · `placed` My own order
· `popular` Most popular · `quiet` Without an answer · `random` By chance · `rated` Best rated · `related` Best
match · `shared` Most shared · `title` A to Z · `trending` Trending · `upcoming` Coming up · `viewed` Most viewed

### Menus

The menus in the bar.

`build` Build · `file` File · `help` Help · `local` Local · `own` Your own · `people` People · `settings`
Settings · `view` View

### Names

The forms in which a name is needed: one photo, many photos, a photo, no photos, a list of photos, the photo list; and for actions: share, sharing, shared, those who have shared it.

`a` One, no matter which · `all` All of them · `also` Other words for it · `ask` A question before it is done ·
`by` One by somebody · `count` A number of them · `did` Somebody did it · `do` To do it · `doers` Those who have
done it · `does` Somebody does it · `doing` While it is done · `done` It has been done · `in` Those in a place ·
`last` What it was done with last · `list` A list of them · `lists` Several lists of them · `many` Several of them
· `mine_done` What I have done it with · `more` More of them · `my` Mine · `new` A new one · `no` None of them ·
`not_done` What I have not done it with yet · `of` Those of somebody · `often` What it was done with most often ·
`one` One of them · `other` The others · `own_list` The same list, seen from them · `own_lists` Several such lists
· `section` The page with all of them · `the` A certain one · `this` The one that you see · `undo` To take it back
· `when` The moment when it happens

### Notices

What people are told about.

`accept` A space lets me in · `appoint` I get a task in a space · `approve` Something of mine has been approved ·
`ask` Somebody asks to join my space · `attend` Answers to my events · `bulk` A long task is finished · `checkup`
Something on the server has changed · `cowrite` Somebody wants to write with me · `due` Something I want to do is
due soon · `export` A copy to take along is ready · `fill_in` Somebody fills in a sentence of mine · `follow`
Somebody follows me · `free` A place has become free · `give` Somebody hands something over to me · `help` Somebody
counts on my help · `helped` Somebody wants to help me · `hide` Something of mine has been hidden · `import` An
import is finished · `invite` Somebody invites me · `join` Somebody joins my space · `like` Somebody likes
something of mine · `mention` Somebody mentions me · `news` News from people, spaces and tags with a bell · `own`
Messages from automations · `rate` Somebody rates something of mine · `refuse` A space does not let me in · `reply`
Somebody answers me · `report` Somebody reports something · `role` My role changes · `same` Somebody says the same
as I do · `share` Somebody shares something of mine · `soon` An event begins soon · `talk` New comments in
conversations that I follow · `tick` Something I look after gets done · `updated` The network has a new version ·
`vote` Somebody votes in my poll · `waiting` Something waits for approval

### Outlets

Other networks and programs to which people can pass something on, without any script of theirs in our pages: a link with the address and a few words.

`bluesky` Bluesky · `diaspora` diaspora* · `email` E-mail · `facebook` Facebook · `flipboard` Flipboard ·
`hacker_news` Hacker News · `instapaper` Instapaper · `lemmy` Lemmy · `line` LINE · `linkedin` LinkedIn ·
`mastodon` Mastodon · `misskey` Misskey · `pinterest` Pinterest · `reddit` Reddit · `sms` Text message · `teams`
Microsoft Teams · `telegram` Telegram · `threads` Threads · `tumblr` Tumblr · `vk` VK · `weibo` Weibo ·
`whatsapp` WhatsApp · `x` X · `xing` XING

### Pages

Pages of the network.

`add` Add · `api` For programs · `chat` Conversation · `connect` Feeds and connections · `details` Details ·
`discover` Discover · `do` Do something · `embed` Part of another website · `embed_picture` Picture of a video ·
`examples` Examples · `export` Export · `favicon_ico` Icon · `feed` Feed · `function` What it does · `history`
What has happened to it · `home` Home · `icon` Icon · `icon_svg` Icon · `idea` Idea · `import` Import ·
`indexnow_txt` Key for search engines · `invitation` Invitation · `kind` Ideas · `llms_txt` Overview for AI
assistants · `manage` Manage · `manage_built` Pages, buttons, lists · `manage_content` Content · `manage_history`
History · `manage_kinds` Formats · `manage_look` Look · `manage_news` What is new · `manage_overview` The network
at a glance · `manage_people` People · `manage_reports` Reports and approvals · `manage_roles` Roles ·
`manage_rules` Permissions · `manage_settings` Settings · `manage_spaces` Spaces · `manage_system` System ·
`manifest` App · `me` Everything of mine · `menu` Menu · `messages` Messages · `notices` Notices · `oembed`
Embedding · `offline` No connection · `opensearch` Search in the browser · `page` Page · `part_counts` New for me
· `part_formats` Formats that fit · `part_formula` Result of a formula · `part_look` Preview of a look ·
`part_markup` Formatted text · `part_suggest_all` Suggestions · `part_suggest_functions` Suggestions: functions ·
`part_suggest_ideas` Suggestions: ideas · `part_suggest_people` Suggestions: people · `part_suggest_search`
Suggestions for browsers · `part_suggest_tags` Suggestions: tags · `part_texts` Texts for scripts · `part_tool`
Tool · `part_tools` Tools of the editor · `password` New password · `person` Person · `program` Program ·
`reactions` Reactions · `robots_txt` Rules for robots · `same` The same in a terminal or a program · `say`
Conversation · `search` Search · `settings` Settings · `settings_account` Account and safety · `settings_blocked`
Muted and blocked · `settings_keys` Keys for programs · `settings_notices` Notices · `settings_privacy` How others
can interact with me · `settings_reading` Reading and language · `settings_second` Second step · `share` Share ·
`sign_in` Sign in · `sign_up` Join · `sitemap` Overview · `sitemap_xml` Sitemap · `space` Space · `tag` Tag ·
`take` Share here · `unsubscribe` No more e-mails like this · `view` View · `welcome` Welcome · `worker_js` Worker
· `written` Copy

### Placeholders

Names in double braces, such as {{date}}, that are replaced when a text is shown.

`author` Name of the author · `date` Today · `members` Number of members · `network` Name of the network ·
`reader` Name of the person who reads it · `title` Title of this page · `year` This year

### Questions

What a blank in a sentence can ask: who, what, which, when, where, why, how, how much.

`how` How? · `how_much` How much? · `what` What? · `when` When? · `where` Where? · `which` Which? · `who` Who?
· `why` Why?

### Renewals

What has to be done once in networks that exist already when a new version comes.

`bare` Only what you have built · `blank` Nothing ready-made · `foot` The links at the end of every page are a
toolbar · `shown` Visitors see what has been opened for them · `tree` Toolbars find the menus where they stand now

### Repairs

What the owner of a network can put right without getting into it: after moving to another address, when nobody can sign in any more, or when the host has changed the database.

`address` The network has moved here · `data` The database has moved, or has a new password · `password` I cannot
sign in any more

### Roles

Who somebody is, in general (member, moderator) or for one idea (author, friend, insider).

`administrator` Administrators · `author` Author · `buyer` Buyers · `circle_follower` Followers of whoever started
the conversation · `circle_friend` Friends of whoever started the conversation · `coauthor` Co-authors · `followed`
People whom the author follows · `follower` Followers of the author · `friend` Friends of the author · `guide`
Guides of the space · `helper` Helpers · `host` Hosts of the space · `insider` Members of the space · `invited`
People who were chosen · `member` Members · `moderator` Moderators · `owner` Owner · `visitor` Everyone ·
`welcome` People who may add something

### Servers

Programs that receive the requests and pass them on to the network.

`apache` Apache · `caddy` Caddy · `lighttpd` lighttpd · `litespeed` LiteSpeed · `nginx` nginx · `php` PHP’s own
server

### Settings

The settings of the network.

`crawlers` Robots · `currencies` Other currencies · `currency` Currency · `description` Description · `edition`
Edition · `federation` Connect with other networks (Fediverse) · `frames` Videos, music and maps from other websites
· `icon` Icon · `indexnow` Tell search engines about new pages at once · `joining` Who can join the network? ·
`kinds` Kinds of content that are switched on or off · `language` Language · `look` Look · `money` People can
charge and pay · `name` Name of the network · `names` What it is called here · `outlets_off` Do not offer for
sharing · `owner` Owner · `picture` Picture for other networks · `points` Name of the points · `privacy` Who can
see the network · `rates` Exchange rates · `reactions` Reactions · `reports_hide` Hide something after how many
reports? · `rules` Permissions · `start` What everybody sees first · `time_zone` Time zone · `tools_off` Tools
that the editor does not show · `updates` New versions of the program · `usual` How lists look at first ·
`verification` Codes from search engines

### Tools

The tools of the editor: each file in Tools/ describes one button; its script is in Scripts/Tools/.

`abbreviation` Abbreviation · `added` Added · `anchor` Place to link to · `attributes` Everything about this part
· `background` Colour behind the text · `bbcode` BBCode · `big_quote` Quotation that catches the eye · `blank`
Blank · `bold` Bold · `bullets` List with dots · `button` Button · `card` Another post · `cell_look` Look of the
cell · `cell_split` Split cell · `cells_merge` Join cells · `center` Centre · `character` Special character ·
`chart` Chart · `check` Check · `checks` List to tick off · `clear` Clear formatting · `code` Code · `code_block`
Program code · `colour` Colour of the text · `column_after` Column after it · `column_before` Column before it ·
`column_delete` Delete column · `column_head` Column with headings · `column_left` Move column to the left ·
`column_right` Move column to the right · `columns` Columns · `contents` Table of contents · `copy` Copy ·
`copy_format` Copy formatting · `count` Count · `cut` Cut out · `danger` Danger · `date` Date · `details` Folded
text · `dictate` Dictate · `direction` Writing direction · `drawing` Drawing · `drop_cap` Large first letter ·
`element` Any element · `embed` From another website · `emoji` Emoji · `export` Save as a file · `file` File ·
`find` Find and replace · `font` Font · `footnote` Footnote · `foreign` Other language · `fullscreen` Whole window
· `gallery` Several pictures · `hashtag` Tag · `heading_1` Heading 1 · `heading_2` Heading 2 · `heading_3`
Heading 3 · `heading_4` Heading 4 · `heading_5` Heading 5 · `heading_6` Heading 6 · `highlight` Highlight ·
`html` Insert HTML · `import` Open a file · `indent` Further in · `italic` Italic · `item_copy` Double it ·
`item_delete` Delete it · `item_down` Move down · `item_up` Move up · `justify` Both edges straight · `key` Key ·
`lead` Introduction · `left` Left · `letter_case` Upper and lower case · `line` Line · `line_height` Distance of
the lines · `link` Link · `list_look` Signs of the list · `list_start` Begin at another number · `map` Map ·
`markdown` Markdown · `maths` Formula · `mention` Mention somebody · `no_marks` List without signs · `note` Remark
· `numbers` List with numbers · `outdent` Further out · `outline` Outline · `output` What a program says ·
`page_break` New page when printed · `paragraph` Normal text · `paste` Paste · `paste_exactly` Paste with
everything · `paste_plain` Paste as plain text · `photo` Take a photo · `picture` Picture · `placeholder`
Placeholder · `preview` Preview · `print` Print · `program` Own program · `progress` Progress · `qr` Square code
for phones · `quotation` Short quotation · `quote` Quotation · `read_aloud` Read aloud · `record_screen` Record
the screen · `record_sound` Record sound · `record_video` Record a video · `redo` Redo · `removed` Removed ·
`right` Right · `row_above` Row above · `row_below` Row below · `row_delete` Delete row · `row_head` Row with
headings · `ruby` Reading aid · `select_all` Mark everything · `shapes_shown` Show the parts · `shortcuts` Keys ·
`side` Text at the side · `size` Size · `small` Small print · `small_caps` Small capitals · `sort_list` Sort ·
`sound` Sound · `source` HTML · `spacing` Distance of the letters · `spelling` Check the spelling · `spoiler`
Hidden until clicked · `stars` Stars · `steps` Steps · `strike` Strikethrough · `subscript` Subscript ·
`superscript` Superscript · `table` Table · `table_delete` Delete table · `table_look` Look of the table ·
`table_sort` Sort by this column · `template` Template · `term` Term that is explained here · `terms` Terms and
what they mean · `timeline` Timeline · `tip` Tip · `typed` Text as it was typed · `underline` Underline · `undo`
Undo · `variable` Variable · `versions` Earlier versions · `video` Video · `warning` Warning · `work` Title of a
work

<!-- /made -->
