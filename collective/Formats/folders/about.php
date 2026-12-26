<?php
return ['title' => 'Folders with texts', 'about' => 'One Markdown file for each thing, sorted into folders, with the pictures: for Obsidian, Logseq, Notion, Hugo, Jekyll, Astro and your own computer', 'icon' => 'folder-open', 'ending' => 'zip', 'type' => 'application/zip', 'for' => ['export'], 'order' => 2, 'rank' => 2, 'isFile' => true,
    'then' => ['Unpack the file. Every text editor can open the texts.', 'In Obsidian, choose “Open folder as vault”; in Notion, choose “Import”, then “Markdown”.', 'Hugo, Jekyll and Astro take the folders into “content” or “_posts”.']];
