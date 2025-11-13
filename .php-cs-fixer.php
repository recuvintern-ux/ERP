<?php
$finder = PhpCsFixer\Finder::create()
    ->in([__DIR__ . '/classes', __DIR__ . '/www', __DIR__ . '/resources'])
    ->exclude(['vendor', 'backup', 'userdata'])
    ->name('*.php')
    ->ignoreDotFiles(true)
    ->ignoreVCS(true);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setUsingCache(true)
    ->setCacheFile(__DIR__ . '/.php-cs-fixer.cache')
    ->setRules([
        '@PSR12' => true,
        'array_syntax' => ['syntax' => 'short'],
        'no_unused_imports' => true,
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
        'combine_consecutive_issets' => true,
        'combine_consecutive_unsets' => true,
        'no_trailing_whitespace' => true,
        'no_trailing_whitespace_in_comment' => true,
        'single_quote' => true,
        'binary_operator_spaces' => ['default' => 'align_single_space'],
        'blank_line_before_statement' => ['statements' => ['return', 'throw', 'try', 'foreach', 'for', 'while', 'if']],
        'declare_strict_types' => false,
        'visibility_required' => ['elements' => ['property', 'method']],
        'phpdoc_trim' => true,
        'phpdoc_no_alias_tag' => true,
    ])
    ->setFinder($finder);
