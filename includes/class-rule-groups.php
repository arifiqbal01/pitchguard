<?php
namespace PitchGuard;
defined('ABSPATH') || exit;

final class RuleGroups {
    public static function languages($config) {
        $languages = ['en'=>'English','nl'=>'Dutch'] + ($config['languages'] ?? []);
        foreach (array_unique(array_column($config['rules'],'lang')) as $code) {
            $languages[$code] = $languages[$code] ?? strtoupper($code);
        }
        return $languages;
    }

    public static function categories($config) {
        $names = array_unique(array_merge($config['categories'] ?? [],array_column($config['rules'],'category')));
        natcasesort($names);
        return array_values($names);
    }

    public static function apply($config,$input) {
        $languages = self::languages($config);
        $categories = self::categories($config);
        $lang = $input['lang'] ?? '';
        $category = $input['category'] ?? '';
        if (!is_string($lang) || !isset($languages[$lang]) || !in_array($category,$categories,true)) {
            throw new \InvalidArgumentException('Select an existing language and category.');
        }
        $task = $input['task'];
        if ($task === 'add_language' || $task === 'add_category') {
            $name = sanitize_text_field($input['name'] ?? '');
            $names = $task === 'add_language' ? $languages : $categories;
            if (!TextNormalizer::normalize($name) || strlen($name)>100) {
                throw new \InvalidArgumentException('Enter a valid name.');
            }
            foreach ($names as $existing) {
                if (preg_match('/^'.preg_quote($existing,'/').'$/iu',$name)) {
                    throw new \InvalidArgumentException('That name already exists.');
                }
            }
            if ($task === 'add_language') {
                $code = strtolower(sanitize_text_field($input['code'] ?? ''));
                if (!preg_match('/^[a-z]{2,3}(-[a-z0-9]{2,8})*$/D',$code) || isset($languages[$code])) {
                    throw new \InvalidArgumentException('Use a unique language code such as fr or pt-br.');
                }
                $config['languages'][$code] = $name;
                $lang = $code;
            } else {
                $config['categories'][] = $name;
                $category = $name;
            }
        } elseif ($task === 'keyword') {
            $id = $input['id'] ?? '';
            if ($id !== 'new') {
                $rule = $config['rules'][$id] ?? null;
                if (!$rule || $rule['lang'] !== $lang || $rule['category'] !== $category) {
                    throw new \InvalidArgumentException('This keyword is outside the selected group.');
                }
            }
            $weight = filter_var($input['weight'] ?? null,FILTER_VALIDATE_INT);
            if ($weight === false || $weight < -10 || $weight > 100) {
                throw new \InvalidArgumentException('Use a whole number from −10 to 100.');
            }
            $phrase = sanitize_text_field($input['phrase'] ?? '');
            $normalized = TextNormalizer::normalize($phrase);
            if (!$normalized) throw new \InvalidArgumentException('Enter a keyword or phrase.');
            foreach ($config['rules'] as $key=>$other) {
                if ((string)$key !== (string)$id && $other['lang']===$lang && $other['category']===$category
                    && preg_match('/^'.$normalized.'$/iu',TextNormalizer::normalize($other['phrase']))) {
                    throw new \InvalidArgumentException('That keyword already exists in this group.');
                }
            }
            $entry = compact('lang','category','phrase','weight') + ['enabled'=>isset($input['enabled'])];
            if ($id==='new') $config['rules'][] = $entry;
            else $config['rules'][$id] = $entry;
        } else {
            throw new \InvalidArgumentException('Unknown rule action.');
        }
        return [$config,$lang,$category];
    }
}
