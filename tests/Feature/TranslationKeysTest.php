<?php

test('every ui translation key used in views and app code exists in all languages', function () {
    $files = array_merge(
        glob(resource_path('views/**/*.blade.php')) ?: [],
        iterator_to_array(new RegexIterator(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'))), '/\.php$/'), false),
        iterator_to_array(new RegexIterator(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path())), '/\.php$/'), false),
    );

    $used = [];
    foreach ($files as $file) {
        preg_match_all("/(?:__|trans_choice|trans)\\(\\s*['\"]ui\\.([A-Za-z0-9_]+)['\"]/", file_get_contents((string) $file), $matches);
        $used = array_merge($used, $matches[1]);
    }
    // le chiavi che finiscono con "_" sono prefissi completati a runtime (es. ui.log_accepted)
    $used = array_filter(array_unique($used), fn (string $key) => ! str_ends_with($key, '_'));

    foreach (['it', 'en', 'es'] as $locale) {
        $missing = array_diff($used, array_keys(require lang_path("{$locale}/ui.php")));
        expect($missing)->toBeEmpty("Missing in {$locale}: ".implode(', ', $missing));
    }
});
