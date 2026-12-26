<?php
namespace Collective;

/** A table for spreadsheet programs: one line for each thing, one column for each field. */
return ['title' => 'Table (CSV)', 'about' => 'For every spreadsheet program and database', 'icon' => 'table', 'ending' => 'csv', 'type' => 'text/csv; charset=utf-8', 'for' => ['export'], 'order' => 23, 'rank' => 6, 'isFile' => true,
    'begin' => static fn (array $about): string => Table::write([Format::columns((array) ($about['kinds'] ?? []), ! empty($about['mails']))]),
    'item' => static function (Thing $thing, array $about): string {
        $cells = [];
        foreach (Format::cells($thing, Format::columns((array) ($about['kinds'] ?? []), ! empty($about['mails']))) as $value) {
            if ($value instanceof \DateTimeImmutable) { $value = Time::iso($value->getTimestamp()); }
            // A spreadsheet program must not take what somebody has written for a formula
            $value = (string) $value;
            $cells[] = preg_match('/^[=+@\t\r-]/', $value) && ! is_numeric($value) ? "'$value" : $value;
        }
        return substr(Table::write([$cells]), 3); // without the mark at the beginning of the file
    }];
