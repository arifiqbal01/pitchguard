<?php
namespace PitchGuard;
defined('ABSPATH') || exit;

final class TextNormalizer {
    public static function normalize($value) {
        if (!is_string($value)) return '';
        $plain = strip_tags(html_entity_decode($value, ENT_QUOTES | ENT_HTML5,'UTF-8'));
        return trim(preg_replace('/[^\pL\pN\pM]+/u',' ',$plain) ?? '');
    }
}
