<?php
namespace Collective;

/**
 * The conversation with the network: somebody writes whatever is on their mind, and the network offers what can be made of
 * it. What they choose begins as a draft and grows part by part: one question at a time, each answer saved on its own.
 */
final class Talk extends Folder {

    /** What is being built on this page, and the question that is asked; the field below needs to know it */
    public static ?Idea $draft = null;
    public static string $ask = '';
}
