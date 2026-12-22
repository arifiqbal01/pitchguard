<?php
namespace PitchGuard;
defined('ABSPATH') || exit;

final class ScoringEngine {
    public static function evaluate($values,$config) {
        $start = microtime(true);
        $text = implode("\n",array_map([TextNormalizer::class,'normalize'],$values));
        $rules = $config['rules'];
        uasort($rules,static function($a,$b){
            return ($b['weight'] <=> $a['weight']) ?: strlen($b['phrase']) <=> strlen($a['phrase']);
        });
        $hits = $totals = [];
        $blacklist = false;
        $context = 0;
        foreach ($rules as $id=>$rule) {
            if (($config["language"] ?? "both") !== "both" && $config["language"] !== $rule["lang"]) continue;
            $phrase = TextNormalizer::normalize($rule['phrase']);
            if (!$rule['enabled'] || !$phrase) continue;
            $pattern = '/(?<![\pL\pN\pM])'.$phrase.'(?![\pL\pN\pM])/iu';
            if (!preg_match($pattern,$text)) continue;
            // Consume all occurrences so shorter overlapping rules cannot double count.
            $text = preg_replace($pattern,"\n",$text);
            $category = $rule['category'];
            $weight = $rule['weight'];
            if ($weight === 100) {
                $blacklist = true;
            } elseif ($weight < 0) {
                $weight = -min(-$weight,$config['context']-$context);
                $context -= $weight;
            } else {
                $weight = min($weight,$config['cap']-($totals[$category] ?? 0));
                $totals[$category] = ($totals[$category] ?? 0)+$weight;
            }
            $hits[$id] = [$category,$rule['lang'],$rule['weight'],$weight];
        }
        $score = max(0,array_sum(array_column($hits,3)));
        $threshold = $config['threshold'];
        $flag = $blacklist || $score >= $threshold;
        $ms = round((microtime(true)-$start)*1000,3);
        return compact('score','threshold','flag','blacklist','hits','context','ms');
    }
}
