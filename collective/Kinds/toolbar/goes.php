<?php
namespace Collective;

/** Whoever has put together a toolbar stays where they are: it stands there now. One on a page is shown on that page. */
return static fn (Idea $toolbar): ?string => $toolbar->place ? null : '';
