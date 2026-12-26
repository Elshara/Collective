<?php
namespace Collective;

/**
 * Programs that receive the requests and pass them on to the network. Each word knows how to recognise itself (fits), the
 * rules that it needs (rules), and the name of the file with rules that it reads by itself (file), which the network then
 * writes on its own.
 */
final class Servers extends Words { }
