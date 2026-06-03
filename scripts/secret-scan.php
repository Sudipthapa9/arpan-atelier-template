<?php

$root = dirname(__DIR__);
$ignoredDirs = [
    DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'node_modules' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'release' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR,
];

$patterns = [
    'GitHub token' => '/\bghp_[A-Za-z0-9_]{20,}\b/',
    'GitHub fine-grained token' => '/\bgithub_pat_[A-Za-z0-9_]{20,}\b/',
    'OpenAI key' => '/\bsk-[A-Za-z0-9]{20,}\b/',
    'Private key block' => '/-----BEGIN (RSA |DSA |EC |OPENSSH )?PRIVATE KEY-----/',
    'Hard-coded secret assignment' => '/\b(api[_-]?key|secret)\s*=\s*[\'"][^\'"]{12,}[\'"]/i',
];

$findings = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

foreach ($iterator as $fileInfo) {
    if (!$fileInfo->isFile()) {
        continue;
    }

    $path = $fileInfo->getPathname();
    $normalized = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    $skip = false;

    foreach ($ignoredDirs as $ignoredDir) {
        if (str_contains($normalized, $ignoredDir)) {
            $skip = true;
            break;
        }
    }

    if ($skip || $fileInfo->getSize() > 1024 * 1024) {
        continue;
    }

    $contents = @file_get_contents($path);
    if ($contents === false || str_contains($contents, "\0")) {
        continue;
    }

    foreach ($patterns as $label => $pattern) {
        if (preg_match($pattern, $contents, $match, PREG_OFFSET_CAPTURE)) {
            $line = substr_count(substr($contents, 0, $match[0][1]), "\n") + 1;
            $findings[] = $label . ' in ' . $path . ':' . $line;
        }
    }
}

if ($findings) {
    echo "Potential secrets found:\n";
    foreach ($findings as $finding) {
        echo "- {$finding}\n";
    }
    exit(1);
}

echo "Secret scan passed.\n";
