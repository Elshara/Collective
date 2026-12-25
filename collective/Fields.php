<?php
namespace Collective;

/**
 * Types of fields. Each type is a folder with these functions, as far as they differ from Fields/any/:
 *
 *     input($field, $value, $name, $attributes)   the control in a form
 *     read($field, $sent, $before)                checks what has been sent and returns the value, or throws a Problem
 *     show($field, $value, $thing)                shows the value
 *     text($field, $value)                        the value as plain text, for searching and for tables
 *     index($field, $value)                       what can be filtered and sorted by: list of [text, number]
 *     schema($field)                              describes the value for programs, as JSON Schema
 */
final class Fields extends Words { }
