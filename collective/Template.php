<?php
namespace Collective;

/**
 * Something that has been built once and is kept under a name: the whole of it or a single part. It can be used as often as
 * one likes: it brings its values along, and asks for what was left open.
 *
 * A template is an array: name, title, icon, kind (what it begins), parts (field => value), inside (what is in it), asks (what
 * is left open), and the idea in which it is kept, unless it came with the program (Templates/).
 */
final class Template extends Folder { }
