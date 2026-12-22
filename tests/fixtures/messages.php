<?php
defined('ABSPATH') || exit;
return [
    'missing'=>[null,0], 'empty'=>['',0], 'nested'=>[['Buy backlinks'],0],
    'object'=>[new stdClass(),0], 'numeric'=>[123,0], 'malformed UTF8'=>["\xff",0],
    'HTML'=>['BUY &lt;b&gt;backlinks&lt;/b&gt;',100],
    'HTML entities'=>['buy&nbsp;backlinks',100],
    'separator'=>["buy\n\tbacklinks",100],
    'word boundary'=>['rebuy backlinks',0],
    'suffix'=>['buy backlinksExtra',0],
    'threshold'=>['I came across your website! Our SEO services',5],
    'Dutch'=>['Ik kwam uw website tegen. Wij bieden SEO–diensten aan',5],
    'repetition'=>['our SEO services our SEO services',3],
    'context cap'=>['Mijn kind, zorgvraag, wachtlijst. Koop backlinks',98],
    'accented uppercase'=>['MEER POTENTIËLE KLANTEN BEREIKEN',2],
    'legitimate'=>['My child. Intake appointment.',0],
    'mixed'=>['Mijn kind. Our SEO services. Generate qualified leads',5],
    'below threshold'=>['Mijn kind. Our SEO services. Book a free demo',4],
    'long input'=>[str_repeat('x ',50000).'buy backlinks',100],
    'punctuation'=>['...—!?',0],
];
