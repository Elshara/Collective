<?php
/** "training" and "reading" are the names of robots, as they appear in robots.txt. */
return ['title' => 'Robots', 'type' => 'pick', 'page' => 'connections', 'order' => 20, 'default' => 'search', 'options' => ['all' => 'Search engines and AI may read everything that is public', 'search' => 'Search engines and AI assistants may find it, but nobody may train AI with it', 'none' => 'Only search engines, no AI at all'],
    'help' => 'Honest robots keep to it. It is written in robots.txt.',
    'training' => ['GPTBot', 'ClaudeBot', 'anthropic-ai', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'Bytespider', 'meta-externalagent', 'FacebookBot', 'cohere-training-data-crawler', 'cohere-ai', 'Amazonbot', 'AI2Bot', 'Diffbot', 'omgili', 'ImagesiftBot', 'Timpibot', 'PanguBot', 'img2dataset'],
    'reading' => ['OAI-SearchBot', 'ChatGPT-User', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'DuckAssistBot', 'YouBot', 'meta-externalfetcher', 'MistralAI-User', 'Google-CloudVertexBot']];
