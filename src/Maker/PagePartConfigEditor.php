<?php

namespace Hgabka\PagePartBundle\Maker;

use function count;

/**
 * Adds a pagepart type to the "types:" list of a pagepart configuration file (config/pageparts/*.yml) by inserting
 * one line, so the rest of the file (comments, order, quoting) stays as it was.
 */
final readonly class PagePartConfigEditor
{
    /**
     * @return null|string the new content; null when the list cannot be found or its items are not in a form this
     *                     can follow: the caller shows the line to add by hand (see line())
     */
    public function addType(string $yaml, string $title, string $class): ?string
    {
        $lines = explode("\n", $yaml);

        $start = null;
        foreach ($lines as $index => $line) {
            if (1 === preg_match('/^types:\s*(#.*)?$/', $line)) {
                $start = $index;

                break;
            }
        }
        if (null === $start) {
            return null;
        }

        // the list: the lines after "types:" that are indented, empty or comments, up to the next top level key
        /** @var null|int $last the last line of the last item */
        $last = null;
        /** @var null|string $indent the indentation of the items */
        $indent = null;
        $inline = true;
        for ($i = $start + 1, $count = count($lines); $i < $count; ++$i) {
            $line = $lines[$i];
            if ('' !== trim($line) && 1 === preg_match('/^\S/', $line) && !str_starts_with($line, '#')) {
                break;
            }
            if (1 === preg_match('/^(\s*)- (.*)$/', $line, $match)) {
                $indent ??= $match[1];
                if ($match[1] === $indent) {
                    $inline = $inline && str_starts_with($match[2], '{');
                    $last = $i;
                    // a multi line item: its other lines belong to it
                    while (isset($lines[$i + 1]) && 1 === preg_match('/^' . $indent . '\s+\S/', $lines[$i + 1])) {
                        ++$i;
                        $last = $i;
                    }
                }
            }
        }

        if (null === $last || null === $indent) {
            return null;
        }

        if (str_contains($yaml, $class)) {
            return $yaml; // already there
        }

        if (!$inline) {
            // items written as "- name: ..." blocks
            $new = [$indent . '- name: ' . $this->scalar($title), $indent . '  class: ' . $class];
        } else {
            $new = [$indent . '- { name: ' . $this->scalar($title) . ', class: ' . $class . ' }'];
        }

        array_splice($lines, $last + 1, 0, $new);

        return implode("\n", $lines);
    }

    /** The line to add to the list by hand */
    public function line(string $title, string $class): string
    {
        return '- { name: ' . $this->scalar($title) . ', class: ' . $class . ' }';
    }

    private function scalar(string $value): string
    {
        return 1 === preg_match('/^[A-Za-z0-9_][A-Za-z0-9_.\-]*$/', $value) ? $value : "'" . str_replace("'", "''", $value) . "'";
    }
}
