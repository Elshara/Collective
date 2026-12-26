<?php
return ['title' => 'Version of a picture, video or sound', 'group' => 'media', 'isEmpty' => true, 'within' => ['picture', 'video', 'audio'], 'has' => ['src', 'srcset', 'sizes', 'media', 'type', 'width', 'height'], 'example' => '<video controls preload="metadata"><source src="/a.webm" type="video/webm"></video>'];
