<?php
return ['title' => 'Element', 'group' => 'other',
    'everywhere' => ['title', 'lang', 'dir', 'id', 'class', 'style', 'role', 'aria-label', 'aria-hidden', 'aria-describedby', 'aria-labelledby', 'translate', 'hidden', 'inert', 'spellcheck', 'draggable', 'tabindex', 'itemscope', 'itemtype', 'itemprop', 'itemid', 'itemref'],
    // What the value of an attribute has to be; everything else is text
    'values' => [
        'address' => ['href', 'src', 'poster', 'cite', 'longdesc', 'itemid'],
        'addresses' => ['srcset'],
        'number' => ['width', 'height', 'span', 'colspan', 'rowspan', 'start', 'border', 'hspace', 'vspace', 'cellpadding', 'cellspacing', 'min', 'max', 'low', 'high', 'optimum'],
        'yes' => ['open', 'controls', 'loop', 'muted', 'autoplay', 'playsinline', 'default', 'reversed', 'nowrap', 'noshade', 'checked', 'inert', 'itemscope', 'ismap'],
        'name' => ['id', 'name', 'usemap', 'headers', 'aria-describedby', 'aria-labelledby', 'itemref'],
    ],
    // Classes that have a look in every text. Others get the sign "t-" in front, so that they cannot make a text look like a part of
    // the page, such as the field for the password; rules in <style> find them all the same
    'classes' => ['align-left', 'align-right', 'align-center', 'align-wide', 'left', 'right', 'center', 'lead', 'drop-cap', 'box', 'tip', 'info', 'warn', 'danger', 'columns', 'two', 'three', 'four', 'side', 'button', 'filled', 'round', 'shadow', 'framed', 'checklist',
        'spoiler', 'notes', 'note-back', 'contents', 'gallery', 'cards', 'card', 'page-break', 'more', 'chart', 'bars', 'lines', 'pie', 'striped', 'sortable', 'narrow', 'stars', 'dots', 'thick', 'marquee', 'blink', 'one-line', 'timeline', 'steps', 'no-marks', 'big-quote',
        'mention', 'hashtag', 'embed', 'program', 'sound', 'file', 'math', 'h-card', 'u-url', 'u-photo', 'invisible', 'ellipsis', 'collective_embed', 'yui-img'],
    // Properties for the look. A text cannot leave its place on the page, so it may move and animate ideas inside of it. The last
    // line is for programs that speak; browsers pass over it
    'styles' => ['accent-color', 'align-*', 'alignment-baseline', 'all', 'animation', 'animation-*', 'appearance', 'aspect-ratio', 'backdrop-filter', 'backface-visibility', 'background', 'background-*', 'baseline-shift', 'block-size',
        'border', 'border-*', 'bottom', 'box-*', 'break-*', 'caption-side', 'caret-color', 'caret-*', 'clear', 'clip', 'clip-*', 'color', 'color-*', 'column-*', 'columns', 'contain', 'container', 'container-*', 'contain-*',
        'content', 'content-visibility', 'corner-shape', 'counter-*', 'cursor', 'cx', 'cy', 'd', 'direction', 'display', 'dominant-baseline', 'empty-cells', 'field-sizing', 'fill', 'fill-*', 'filter', 'flex', 'flex-*', 'float',
        'flood-*', 'font', 'font-*', 'forced-color-adjust', 'gap', 'grid', 'grid-*', 'hanging-punctuation', 'height', 'hyphenate-*', 'hyphens', 'image-*', 'initial-letter', 'inline-size', 'inset', 'inset-*', 'interpolate-size',
        'isolation', 'justify-*', 'left', 'letter-spacing', 'lighting-color', 'line-*', 'list-style', 'list-style-*', 'margin', 'margin-*', 'marker', 'marker-*', 'mask', 'mask-*', 'math-*', 'max-*', 'min-*', 'mix-blend-mode',
        'object-*', 'offset', 'offset-*', 'opacity', 'order', 'orphans', 'outline', 'outline-*', 'overflow', 'overflow-*', 'overscroll-*', 'padding', 'padding-*', 'page', 'page-break-*', 'paint-order', 'perspective',
        'perspective-*', 'place-*', 'pointer-events', 'position', 'print-color-adjust', 'quotes', 'r', 'resize', 'right', 'rotate', 'row-gap', 'ruby-*', 'rx', 'ry', 'scale', 'scroll-*', 'scrollbar-*', 'shape-*', 'stop-*', 'stroke',
        'stroke-*', 'tab-size', 'table-layout', 'text-*', 'top', 'touch-action', 'transform', 'transform-*', 'transition', 'transition-*', 'translate', 'unicode-bidi', 'user-select', 'vector-effect', 'vertical-align', 'visibility',
        'white-space', 'white-space-*', 'widows', 'width', 'will-change', 'word-*', 'writing-mode', 'x', 'y', 'z-index', 'zoom', 'reflow-*', 'reading-*', 'azimuth', 'cue', 'cue-*', 'elevation', 'pause', 'pause-*', 'pitch',
        'pitch-*', 'play-during', 'richness', 'speak', 'speak-*', 'speech-rate', 'stress', 'voice-*', 'volume'],
];
