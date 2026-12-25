<?php
namespace Collective;

/**
 * What follows when something has happened: automations, webhooks, other networks. Each has two functions: hears($action)
 * says quickly whether it is interested, and do($what) does the work in the background.
 */
final class Listeners extends Words { }
