<?php /*

Work in the background: one process does everything, one job after the other, and nothing is left behind.

    $do = function (float $seconds = 5) { \Collective_Jobs::run($seconds); };
    $left = fn () => Db::column('SELECT url FROM {job} ORDER BY id');
    Db::exec('DELETE FROM {job}'); $do(); Db::exec('DELETE FROM {job}');

Jobs are done for those who have caused them, and none sees what was remembered for another.

    $post = make('post', ['title' => 'Roses'], ada());
    $act = fn ($person, $name) => Job::add('act', ['action' => $name, 'ideas' => [$post->id], 'person' => $person->id, 'values' => []]);
    Session::impersonate('ada'); $act(ada(), 'pin');
    Session::impersonate('ben'); $act(ben(), 'like');
    $do();
    [$left(), Idea::get($post->id)->pinned, Link::exists(ben()->id, 'likes', $post->id)]  →  [[], true, true]
    [Session::screenName(), Person::current()->name]  →  ['ben', 'ben']

A job that fails is tried again later, and the others are done.

    Db::insert('job', ['owner' => '', 'url' => 'collective:something', 'content_type' => 'application/json', 'body' => '[]', 'run_after' => 0, 'created' => time()]);
    Session::impersonate(null); $act(ada(), 'lock');
    $do();
    [$left(), Idea::get($post->id)->locked === ada()->id]  →  [['collective:something'], true]
    [$row] = Db::all('SELECT * FROM {job}');
    [(int) $row['claimed'], (int) $row['attempts'], $row['run_after'] > time() + 200, str_contains((string) $row['last_error'], 'something')]  →  [0, 1, true, true]
    Db::exec('DELETE FROM {job}');

Letters go out, too, those that have been written by a job as well.

    \Collective_Config::override(['mail' => ['transport' => 'log']]);
    Mailer::send('ada@example.com', 'Hello', 'Hello Ada'); $do();
    Mailer::waiting()  →  0
    str_contains((string) file_get_contents(Config::privatePath('mail.log')), 'ada@example.com')  →  true
    unlink(Config::privatePath('mail.log'));

Somebody may change the settings while it goes on, and enter an account for e-mail, for example. From then on they count.

    $was = is_file(Config::path()) ? file_get_contents(Config::path()) : null;
    file_put_contents(Config::path(), '<?php return ' . var_export(['mail' => ['path' => Config::privatePath('other.log')]], true) . ';');
    Mailer::send('ben@example.com', 'Hello', 'Hello Ben'); $do();
    array_map(fn ($name) => is_file(Config::privatePath($name)), ['mail.log', 'other.log'])  →  [false, true]
    unlink(Config::privatePath('other.log')); $was === null ? unlink(Config::path()) : file_put_contents(Config::path(), $was); Config::refresh();
    [Config::get('mail.path'), Config::get('url')]  →  [null, 'https://network.example']

If somebody is at work already, nobody else is called: the one who is there looks again before going home. In a terminal
there is no other process, so this looks at the lock only.

    [Db::isFree('jobs'), Db::lock('jobs', 0), Db::isFree('jobs')]  →  [true, true, false]
    Db::unlock('jobs');
    Db::isFree('jobs')  →  true

*/
