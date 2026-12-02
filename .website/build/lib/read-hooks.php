<?php

declare(strict_types=1);

// Tokenize the plugin source without loading WordPress or executing the plugin.
$root = $argv[1];
$files = ['formwright.php'];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/includes", FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $files[] = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($root) + 1));
    }
}
sort($files);

$emitters = [
    'do_action' => 'Action',
    'do_action_ref_array' => 'Action',
    'do_action_deprecated' => 'Action',
    'apply_filters' => 'Filter',
    'apply_filters_ref_array' => 'Filter',
    'apply_filters_deprecated' => 'Filter',
];
$hooks = [];
foreach ($files as $file) {
    $tokens = array_values(array_filter(
        PhpToken::tokenize(file_get_contents("$root/$file")),
        static fn(PhpToken $token): bool => !$token->is([T_WHITESPACE, T_COMMENT])
    ));
    foreach ($tokens as $index => $token) {
        if (!$token->is([T_STRING, T_NAME_FULLY_QUALIFIED])) {
            continue;
        }
        $kind = $emitters[strtolower(ltrim($token->text, '\\'))] ?? null;
        if (!$kind || ($tokens[$index + 1]->text ?? '') !== '(' ||
            ($tokens[$index - 1] ?? null)?->is([T_FUNCTION, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON])) {
            continue;
        }
        $argument = $tokens[$index + 2] ?? null;
        if ($argument?->text === '"' && str_starts_with($tokens[$index + 3]->text ?? '', 'formwright_')) {
            throw new RuntimeException("Interpolated hook name at $file:{$token->line}; document a literal hook name.");
        }
        if (!$argument?->is(T_CONSTANT_ENCAPSED_STRING) ||
            !preg_match('/^([\'"])(formwright_[a-z0-9_-]*)\\1$/iD', $argument->text, $name)) {
            continue;
        }
        if (!in_array($tokens[$index + 3]->text ?? '', [',', ')'], true)) {
            throw new RuntimeException("Computed hook name at $file:{$token->line}; document a literal hook name.");
        }

        $doc = null;
        // ponytail: the DocBlock belongs to the statement that emits a literal hook.
        // Use an AST if hooks move behind wrappers or require dynamic names.
        for ($previous = $index - 1; $previous >= 0; --$previous) {
            $candidate = $tokens[$previous];
            if ($candidate->is(T_DOC_COMMENT)) {
                $doc = $candidate->text;
                break;
            }
            if (in_array($candidate->text, [';', '{', '}'], true)) {
                break;
            }
        }
        $hooks[] = ['name' => $name[2], 'kind' => $kind, 'file' => $file, 'line' => $token->line, 'doc' => $doc];
    }
}
echo json_encode($hooks, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
