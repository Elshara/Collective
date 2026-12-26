<?php
return ['title' => 'Subtitles', 'group' => 'media', 'isEmpty' => true, 'within' => ['video', 'audio'], 'needs' => 'src', 'has' => ['src', 'kind', 'srclang', 'label', 'default'], 'example' => '<video src="/a.webm" controls preload="metadata"><track src="/a.vtt" kind="captions" srclang="en" label="English" default></video>'];
