<?php

$root = dirname(__DIR__);
$excludedDirs = [
    DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'node_modules' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR,
    DIRECTORY_SEPARATOR . 'release' . DIRECTORY_SEPARATOR,
];

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

$files = [];
foreach ($iterator as $file) {
    $path = $file->getPathname();

    if ($file->getExtension() !== 'php') {
        continue;
    }

    foreach ($excludedDirs as $excludedDir) {
        if (strpos($path, $excludedDir) !== false) {
            continue 2;
        }
    }

    $files[] = $path;
}

sort($files);
$failures = [];

foreach ($files as $file) {
    $command = PHP_BINARY . ' -l ' . escapeshellarg($file) . ' 2>&1';
    exec($command, $output, $exitCode);

    if ($exitCode !== 0) {
        $failures[] = [
            'file' => $file,
            'output' => implode(PHP_EOL, $output),
        ];
    }
}

if (!empty($failures)) {
    fwrite(STDERR, "PHP lint failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, "\n" . $failure['file'] . "\n" . $failure['output'] . "\n");
    }
    exit(1);
}

echo 'PHP lint passed for ' . count($files) . " files.\n";
