<?php

final class TagFilterExtension extends Minz_Extension {
    #[\Override]
    public function init() {
        parent::init();
        $this->registerHook('entry_before_insert', [$this, 'filterEntry']);
    }

    #[\Override]
    public function handleConfigureAction() {
        parent::init();
        $this->registerTranslates();
        if (Minz_Request::isPost()) {
            $rules = Minz_Request::paramString('filter_rules', plaintext: true);
            $this->setUserConfiguration(['filter_rules' => $rules]);
        }
    }

    public function filterEntry($entry) {
        $rules_text = $this->getUserConfigurationValue('filter_rules');
        if (empty(trim($rules_text))) {
            return $entry; 
        }
        $feed_url = $entry->feed()->url();
        $rules = explode("\n", str_replace("\r", "", $rules_text));
        foreach ($rules as $rule) {
            $rule = trim($rule);
            if (empty($rule) || strpos($rule, '|') === false) {
                continue;
            }
            list($target_url, $target_tag) = explode('|', $rule, 2);
            $target_url = trim($target_url);
            $target_tag = trim($target_tag);
            if (strpos($feed_url, $target_url) !== false) {
                $is_match = false;
                $tags = $entry->tags();
                if (is_array($tags)) {
                    foreach ($tags as $tag) {
                        if (mb_stripos($tag, $target_tag) !== false) {
                            $is_match = true;
                            break;
                        }
                    }
                }
                if (!$is_match) {
                    return null;
                }
                break; 
            }
        }
        return $entry;
    }
}