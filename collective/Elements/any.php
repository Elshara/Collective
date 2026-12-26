<?php
return ['title' => 'Element', 'group' => 'other',
    'everywhere' => ['title', 'lang', 'dir', 'id', 'class', 'style', 'role', 'aria-label', 'aria-hidden', 'aria-describedby', 'aria-labelledby', 'translate'],
    // What the value of an attribute has to be; everything else is text
    'values' => [
        'address' => ['href', 'src', 'poster', 'cite'],
        'addresses' => ['srcset'],
        'number' => ['width', 'height', 'span', 'colspan', 'rowspan', 'start', 'border', 'hspace', 'vspace', 'cellpadding', 'cellspacing', 'min', 'max', 'low', 'high', 'optimum'],
        'yes' => ['open', 'controls', 'loop', 'muted', 'autoplay', 'playsinline', 'default', 'reversed', 'nowrap', 'noshade', 'checked'],
        'name' => ['id', 'name', 'usemap', 'headers', 'aria-describedby', 'aria-labelledby'],
    ],
    // Classes that have a look in every text. Others could make a text look like a part of the page, such as the field for the password
    'classes' => ['align-left', 'align-right', 'align-center', 'align-wide', 'left', 'right', 'center', 'lead', 'drop-cap', 'box', 'tip', 'info', 'warn', 'danger', 'columns', 'two', 'three', 'four', 'side', 'button', 'round', 'shadow', 'framed', 'checklist',
        'spoiler', 'notes', 'note-back', 'contents', 'gallery', 'cards', 'card', 'page-break', 'more', 'chart', 'bars', 'lines', 'pie', 'striped', 'sortable', 'narrow', 'stars', 'dots', 'thick', 'marquee', 'blink', 'one-line', 'timeline', 'steps', 'no-marks', 'big-quote',
        'mention', 'hashtag', 'embed', 'program', 'sound', 'file', 'math', 'h-card', 'u-url', 'u-photo', 'invisible', 'ellipsis', 'collective_embed', 'yui-img'],
    // Properties in a style attribute. A text cannot leave its place on the page, so it may move things inside of it
    'styles' => ['accent-color', 'align-content', 'align-items', 'align-self', 'aspect-ratio', 'background', 'background-*', 'block-size', 'border', 'border-*', 'bottom', 'box-decoration-break', 'box-shadow', 'box-sizing', 'break-after', 'break-before', 'break-inside',
        'caption-side', 'clear', 'clip-path', 'color', 'column-*', 'columns', 'counter-*', 'direction', 'display', 'empty-cells', 'filter', 'flex', 'flex-*', 'float', 'font', 'font-*', 'gap', 'grid', 'grid-*', 'height', 'hyphens', 'inline-size', 'inset', 'inset-*', 'justify-*', 'left',
        'letter-spacing', 'line-height', 'list-style', 'list-style-*', 'margin', 'margin-*', 'max-*', 'min-*', 'mix-blend-mode', 'object-fit', 'object-position', 'opacity', 'order', 'orphans', 'outline', 'outline-*', 'overflow', 'overflow-wrap', 'overflow-x', 'overflow-y', 'padding', 'padding-*',
        'page-break-*', 'perspective', 'place-*', 'position', 'quotes', 'right', 'rotate', 'row-gap', 'ruby-*', 'scale', 'shape-*', 'tab-size', 'table-layout', 'text-*', 'top', 'transform', 'transform-origin', 'translate', 'unicode-bidi', 'vertical-align', 'white-space', 'widows', 'width', 'word-break', 'word-spacing', 'writing-mode', 'z-index'],
];
