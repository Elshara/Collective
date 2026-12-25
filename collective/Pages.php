<?php
namespace Collective;

/**
 * Pages of the network. The name of the file is the address: Pages/manage_people.php is /manage/people, and
 * Pages/sign_in.php is /sign-in. Pages that are only used by others are "inner".
 *
 * A page has a title and a function show($page), which returns Html, a text, or an array for programs. "who" are the roles
 * that may open it.
 */
final class Pages extends Words { }
