<?php

namespace App\Services\Analytics\ML;

use Illuminate\Support\Facades\File;
use Rubix\ML\Encoding;
use Rubix\ML\Persisters\Persister;
use RuntimeException;

class SafeFilesystemPersister implements Persister
{
    protected string $path;

    public function __construct(string $path)
    {
        $this->path = $path;
    }

    public function save(Encoding $encoding): void
    {
        $dir = dirname($this->path);
        if (!is_dir($dir)) {
            File::ensureDirectoryExists($dir);
        }

        $bytes = @file_put_contents($this->path, (string) $encoding, LOCK_EX);
        if ($bytes === false) {
            throw new RuntimeException("Could not write model to {$this->path}");
        }
    }

    public function load(): Encoding
    {
        if (!file_exists($this->path)) {
            throw new RuntimeException("Model file does not exist at {$this->path}");
        }

        $data = @file_get_contents($this->path);
        if ($data === false) {
            throw new RuntimeException("Could not read model file at {$this->path}");
        }

        return new Encoding($data);
    }

    public function __toString(): string
    {
        return "SafeFilesystemPersister({$this->path})";
    }
}

