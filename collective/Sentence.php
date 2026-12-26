<?php
namespace Collective;

/**
 * A text with blanks. A blank is a question, what somebody puts into it is the answer, and the sentence around it is the
 * purpose. Blanks can stand in every text: ___ or {{flower}}, {{who}}, {{how much: km}}, {{rose | tulip | …}}. What has
 * been filled in stands in the text as <data class="filled" value="flower">roses</data>, so that the text can be read
 * everywhere, also by programs that know nothing of blanks.
 */
final class Sentence extends Folder {}
