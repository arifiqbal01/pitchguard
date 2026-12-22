<?php
/**
 * Plugin Name: PitchGuard
 * Version: 0.1.0
 * Requires PHP: 7.4
 * Description: Local English and Dutch commercial spam scoring with Flamingo review.
 */
namespace PitchGuard;
defined('ABSPATH') || exit;

spl_autoload_register(static function ($class) {
    if (strpos($class, __NAMESPACE__.'\\') !== 0) return;
    $name = substr($class, strlen(__NAMESPACE__)+1);
    if (!preg_match('/^[A-Za-z0-9]+$/D',$name)) return;
    $dir = in_array($name,['Admin','RuleEditor'],true) ? 'admin' : (in_array($name,['ContactForm7','Flamingo'],true) ? 'integrations' : 'includes');
    $file = __DIR__.'/'.$dir.'/class-'.strtolower(preg_replace('/([a-z])([A-Z0-9])/', '$1-$2', $name)).'.php';
    if (is_file($file)) require_once $file;
});

Plugin::boot(__FILE__);
