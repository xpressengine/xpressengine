<?php

declare(strict_types=1);

use PhpCsFixer\AbstractFixer;
use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Tokenizer\Token;
use PhpCsFixer\Tokenizer\Tokens;

// Separate only these tag groups, including methods without @return.
$tagSpacing = new class extends AbstractFixer {
    public function getName(): string
    {
        return 'Xpressengine/phpdoc_tag_spacing';
    }

    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition('Separate @param, @return and @throws groups with blank lines.', [
            new CodeSample("<?php\n/**\n * @param int \$id\n * @return int\n * @throws Exception\n */\nfunction id(\$id) { return \$id; }\n"),
        ]);
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return $tokens->isTokenKindFound(T_DOC_COMMENT);
    }

    protected function applyFix(SplFileInfo $file, Tokens $tokens): void
    {
        foreach ($tokens as $index => $token) {
            if (! $token->isGivenKind(T_DOC_COMMENT)) {
                continue;
            }

            $doc = $token->getContent();
            $formatted = preg_replace(
                [
                    '/^(\h*\*\h*@param\h[^\r\n]*)(\r?\n)(\h*\*)(?=\h*@(?:return|throws)\h)/m',
                    '/^(\h*\*\h*@return\h[^\r\n]*)(\r?\n)(\h*\*)(?=\h*@throws\h)/m',
                ],
                '$1$2$3$2$3',
                $doc,
            );
            if ($formatted !== $doc) {
                $tokens[$index] = new Token([T_DOC_COMMENT, $formatted]);
            }
        }
    }
};

$finder = Finder::create()
    ->in([
        __DIR__.'/app',
        __DIR__.'/core/src/Xpressengine',
        __DIR__.'/core/tests',
        __DIR__.'/tests',
    ])
    ->exclude(['fixtures', 'plugins', 'invalid_plugins', 'stubs', 'storage', 'vendor', 'node_modules', '.phpunit.cache'])
    ->notName('*.blade.php');

return (new Config)
    // PHP-CS-Fixer 3.95 officially supports syntax through PHP 8.5.
    ->setUnsupportedPhpVersionAllowed(PHP_VERSION_ID >= 80600 && PHP_VERSION_ID < 80700)
    ->setFinder($finder)
    ->registerCustomFixers([$tagSpacing])
    ->setCacheFile(__DIR__.'/storage/framework/cache/.php-cs-fixer.cache')
    ->setRules([
        'encoding' => true,
        'indentation_type' => true,
        'line_ending' => true,
        'single_blank_line_at_eof' => true,
        'blank_line_after_opening_tag' => true,
        'blank_line_after_namespace' => true,
        'no_extra_blank_lines' => ['tokens' => ['extra']],
        'no_trailing_whitespace' => true,
        'no_whitespace_in_blank_line' => true,

        'global_namespace_import' => [
            'import_classes' => true,
            'import_functions' => null,
            'import_constants' => null,
        ],
        'no_leading_import_slash' => true,
        'no_unneeded_import_alias' => true,
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
        'single_import_per_statement' => true,
        'single_line_after_imports' => true,

        'ordered_class_elements' => [
            'order' => [
                'use_trait', 'case', 'constant', 'property', 'construct', 'destruct',
                'magic', 'method_public', 'method_protected', 'method_private',
            ],
            'sort_algorithm' => 'none',
        ],
        'class_definition' => [
            'multi_line_extends_each_single_line' => true,
            'single_item_single_line' => true,
            'inline_constructor_arguments' => false,
        ],
        'class_attributes_separation' => [
            'elements' => ['const' => 'one', 'method' => 'one', 'property' => 'one', 'trait_import' => 'none'],
        ],
        'attribute_empty_parentheses' => true,
        'attribute_block_no_spaces' => true,
        'no_blank_lines_after_class_opening' => true,
        'self_static_accessor' => true,
        'new_with_parentheses' => ['named_class' => false, 'anonymous_class' => false],

        'phpdoc_align' => ['align' => 'left'],
        'phpdoc_indent' => true,
        'phpdoc_line_span' => [
            'class' => null,
            'const' => null,
            'property' => null,
            'case' => null,
            'method' => 'multi',
            'function' => 'multi',
        ],
        $tagSpacing->getName() => true,
        'phpdoc_trim' => true,
        'phpdoc_trim_consecutive_blank_line_separation' => true,
        'no_blank_lines_after_phpdoc' => true,
        'multiline_comment_opening_closing' => true,
        'single_line_comment_spacing' => true,
        'no_trailing_whitespace_in_comment' => true,

        'braces_position' => [
            'control_structures_opening_brace' => 'same_line',
            'functions_opening_brace' => 'next_line_unless_newline_at_signature_end',
            'anonymous_functions_opening_brace' => 'same_line',
            'classes_opening_brace' => 'next_line_unless_newline_at_signature_end',
            'anonymous_classes_opening_brace' => 'next_line_unless_newline_at_signature_end',
            'allow_single_line_empty_anonymous_classes' => false,
            'allow_single_line_anonymous_functions' => false,
        ],
        'blank_line_before_statement' => [
            'statements' => ['break', 'continue', 'declare', 'for', 'foreach', 'if', 'return', 'switch', 'throw', 'try', 'while'],
        ],
        'control_structure_braces' => true,
        'control_structure_continuation_position' => ['position' => 'same_line'],
        'declare_equal_normalize' => true,
        'lowercase_keywords' => true,
        'constant_case' => ['case' => 'lower'],
        'statement_indentation' => true,
        'multiline_whitespace_before_semicolons' => true,
        'no_singleline_whitespace_before_semicolons' => true,
        'no_multiple_statements_per_line' => true,
        'space_after_semicolon' => true,
        'single_space_around_construct' => true,
        'switch_case_space' => true,

        'function_declaration' => ['closure_function_spacing' => 'one', 'closure_fn_spacing' => 'one'],
        'method_argument_space' => ['on_multiline' => 'ensure_fully_multiline'],
        'method_chaining_indentation' => true,
        'no_spaces_after_function_name' => true,
        'spaces_inside_parentheses' => true,
        'native_type_declaration_casing' => true,
        'nullable_type_declaration' => ['syntax' => 'question_mark'],
        'compact_nullable_type_declaration' => true,
        'return_type_declaration' => ['space_before' => 'none'],
        'type_declaration_spaces' => true,
        'types_spaces' => true,

        'array_syntax' => ['syntax' => 'short'],
        'array_indentation' => true,
        'no_multiline_whitespace_around_double_arrow' => true,
        'no_spaces_around_offset' => true,
        'no_trailing_comma_in_singleline' => true,
        'no_whitespace_before_comma_in_array' => true,
        'no_whitespace_in_empty_array' => true,
        'trim_array_spaces' => true,
        'whitespace_after_comma_in_array' => true,
        'trailing_comma_in_multiline' => [
            'elements' => ['arguments', 'parameters', 'arrays', 'array_destructuring', 'match'],
        ],

        'binary_operator_spaces' => ['default' => 'single_space'],
        'cast_spaces' => ['space' => 'single'],
        'concat_space' => ['spacing' => 'none'],
        'explicit_string_variable' => true,
        'no_space_around_double_colon' => true,
        'not_operator_with_successor_space' => true,
        'numeric_literal_separator' => ['strategy' => 'use_separator', 'override_existing' => false],
        'object_operator_without_whitespace' => true,
        'operator_linebreak' => ['only_booleans' => true, 'position' => 'beginning'],
        'simple_to_complex_string_variable' => true,
        'single_quote' => true,
        'ternary_operator_spaces' => true,
        'unary_operator_spaces' => true,
    ]);
