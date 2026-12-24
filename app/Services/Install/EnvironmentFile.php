<?php

namespace App\Services\Install;

use RuntimeException;

/**
 * Reads and changes single values in .env, leaving comments and order alone.
 */
class EnvironmentFile
{
    public function __construct(private string $path, private string $examplePath) {}

    /**
     * @return bool whether a new file was made
     */
    public function createIfMissing(): bool
    {
        if (is_file($this->path)) {
            return false;
        }

        if (! @copy($this->examplePath, $this->path)) {
            throw new RuntimeException("Could not write {$this->path}. Check the folder’s permissions.");
        }

        // It holds passwords, so keep other accounts on a shared server out.
        @chmod($this->path, 0600);

        return true;
    }

    /**
     * @param  array<string, string|int|bool>  $values
     */
    public function set(array $values): void
    {
        $contents = (string) file_get_contents($this->path);

        foreach ($values as $key => $value) {
            $line = $key.'='.$this->format($value);
            $pattern = '/^#?[ \t]*'.preg_quote($key, '/').'=.*$/m';

            $contents = preg_match($pattern, $contents)
                ? preg_replace_callback($pattern, fn (): string => $line, $contents, 1)
                : rtrim($contents)."\n{$line}\n";
        }

        if (@file_put_contents($this->path, $contents, LOCK_EX) === false) {
            throw new RuntimeException("Could not write {$this->path}. Check the file’s permissions.");
        }
    }

    private function format(string|int|bool $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        $value = (string) $value;

        if (preg_match('/^[A-Za-z0-9_.:\/@+=-]*$/', $value)) {
            return $value;
        }

        return '"'.strtr($value, ['\\' => '\\\\', '"' => '\\"', '$' => '\\$']).'"';
    }
}
