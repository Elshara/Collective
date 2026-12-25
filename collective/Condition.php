<?php
namespace Collective;

/**
 * Conditions decide which things a list shows, when an automation goes on and which fields a form needs. A condition is
 * a short list: field, comparison, value. Several can be combined:
 *
 *     ['tags', 'is', 'roses']
 *     ['any', [['price', 'less', 10], ['price', 'empty']]]
 *     ['not', [['state', 'is', 'draft']]]
 */
final class Condition extends Folder { }
