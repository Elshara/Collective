<?php
namespace Collective;
return ['title' => 'Own program', 'icon' => 'square-play', 'group' => 'media', 'order' => 8, 'about' => 'HTML with styles and JavaScript: a game, a calculator, an experiment. It runs in a frame of its own and cannot touch anything else.', 'words' => 'script javascript app widget game html css codepen', 'may' => 'run_programs', 'is' => 'iframe.program',
    'fields' => ['title' => ['title' => 'Name', 'required' => true, 'most' => 100], 'source' => ['title' => 'Code', 'type' => 'code', 'required' => true, 'size' => 'large', 'example' => "<button>0</button>\n<script>\n  const button = document.querySelector('button');\n  button.onclick = () => button.textContent++;\n</script>"], 'height' => ['title' => 'Height in pixels', 'type' => 'number', 'least' => 40, 'most' => 4000, 'default' => 300]],
    'make' => static fn (array $values): Html => Html::iframe(['class' => 'program', 'title' => $values['title'], 'height' => (int) $values['height'], 'srcdoc' => $values['source']]),
    'read' => static fn (object $node): array => ['title' => $node->has['title'] ?? '', 'source' => $node->has['srcdoc'] ?? '', 'height' => (int) ($node->has['height'] ?? 300)]];
