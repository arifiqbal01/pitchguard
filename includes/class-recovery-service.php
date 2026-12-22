<?php
namespace PitchGuard;
defined('ABSPATH') || exit;

final class RecoveryService {
    public static function status($row,$p) {
        $recovery = $row->recovery;
        if ($p['recovery']!=='unchanged') {
            if (!$row->blocked || $p['review']!=='legitimate' || $recovery==='delivered'
                || !in_array($p['recovery'],['delivered','failed'],true)) wp_die('Check recovery status');
            $recovery = $p['recovery'];
        }
        return $recovery;
    }
}
