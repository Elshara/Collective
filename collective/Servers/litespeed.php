<?php
return ['title' => 'LiteSpeed', 'like' => 'apache', 'order' => 2, 'fits' => static fn (string $software): bool => stripos($software, 'litespeed') !== false];
