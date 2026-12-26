<?php
namespace Collective;

/**
 * Forms in which things leave the network, and come into it: feeds, calendars, tables, documents. A word says
 *
 *     title, about, icon, ending, type       what it is called, and how servers call it
 *     for                                    "feed": a list to subscribe to; "thing": one thing at its own address with the
 *                                            ending; "export": a file to take along
 *     view                                   changes to the list: a calendar needs only what has a date
 *     isFile                                 programs open it, not browsers
 *
 * and has three functions, so that long lists can be written in portions: begin($about), item($thing, $about), end($about).
 */
final class Formats extends Words { }
