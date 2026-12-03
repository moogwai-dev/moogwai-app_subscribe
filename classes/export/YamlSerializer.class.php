<?php
// This file is part of Moogwai - private project

/**
 * Minimal YAML writer.
 *
 * @package     app_subscribe
 */
namespace app_subscribe\export;

defined('MOOGWAI_INTERNAL') || die();

/**
 * Minimal YAML writer with no external dependency : block mappings and sequences of scalars.
 *
 * Strings are always double quoted with the JSON escaping rules, which YAML understands : no string can be
 * mistaken for a number, a boolean or a YAML construct, and multiline contents are kept as is.
 */
class YamlSerializer {

    /**
     * Encodes a mapping as a YAML document.
     * @param array $data mapping or sequence. Values are scalars, nulls or arrays.
     * @param string $header optional comment put on top of the document (one line).
     * @return string
     */
    public static function encode(array $data, string $header = ''): string {
        $yaml = '';
        if ($header !== '') {
            $yaml .= '# '.preg_replace('/\s+/', ' ', $header)."\n\n";
        }
        return $yaml.self::dump_collection($data, 0);
    }

    /**
     * Dumps a non empty mapping or sequence.
     * @param array $data
     * @param int $level indentation level
     * @return string
     */
    protected static function dump_collection(array $data, int $level): string {
        $pad = str_repeat('  ', $level);
        $issequence = array_keys($data) === range(0, count($data) - 1);

        $yaml = '';
        foreach ($data as $key => $value) {
            $prefix = $issequence ? $pad.'-' : $pad.$key.':';
            if (is_array($value) && !empty($value)) {
                $sub = self::dump_collection($value, $level + 1);
                if ($issequence) {
                    // The first line of the item stands on the dash line.
                    $yaml .= $prefix.' '.ltrim($sub);
                } else {
                    $yaml .= $prefix."\n".$sub;
                }
            } else {
                $yaml .= $prefix.' '.self::dump_scalar($value)."\n";
            }
        }
        return $yaml;
    }

    /**
     * Dumps a scalar, a null or an empty sequence.
     * @param mixed $value
     * @return string
     */
    protected static function dump_scalar($value): string {
        if (is_array($value)) {
            return '[]';
        }
        if ($value === null) {
            return '~';
        }
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_INVALID_UTF8_SUBSTITUTE;
        return json_encode($value, $flags);
    }
}
