<?php
namespace Collective;

/**
 * Examples of what can be built here. Each is a series of steps, and each step is something that people do anyway: build a format, ask one more question, put a
 * list on a page. An example only suggests an answer for each question, and says why. So nothing of it is there until somebody follows it, everything can be
 * answered differently, and whoever has followed one knows how to do it without.
 *
 *     Facts:   title, icon, group (what for), order, about, ends (the step whose result is shown at the end; as a rule "page")
 *     Function:  steps  returns name => step. All its texts stand in t(), because they are written into what somebody makes.
 *
 *     Step:    do       the action, such as "shape", "shape_question", "publish", "start_with"
 *              about    the idea with which it is done
 *              also     what is known: it is not asked
 *              with     what is suggested: question => answer, asked in this order as far as the action does not say otherwise
 *              why      what the step is good for    because    question => why this answer
 *              if       false if it is not needed here
 *
 * {topic} stands for what the step "topic" has made: a format by its name in the program, a question by its name, anything else by its number. A step waits
 * for the steps that it names. With {topic?} it does not wait: what hangs on it is left out if it is not there.
 */
final class Examples extends Words { }
