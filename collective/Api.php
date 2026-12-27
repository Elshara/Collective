<?php
namespace Collective;

/**
 * The network for programs: every address below /api. Reading gives the same list, idea or page as in the browser, doing is
 * "POST /api/do/<action>", and "GET /api" describes all of it. There is no list of what can be done anywhere: it comes from
 * the words of the program, as commands do.
 */
final class Api extends Folder {

    /** So much can a program send at once, apart from files */
    const LONGEST = 10485760;
}
