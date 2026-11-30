<?php

namespace App\Support;

class EnvFile
{
    public function __construct(private string $path) {}

    public function get(string $key): ?string
    {
        preg_match('/^'.preg_quote($key, '/').'=(.*)$/m', $this->contents(), $match);

        return isset($match[1]) ? trim($match[1], " \t\"'") : null;
    }

    public function set(string $key, string $value): void
    {
        $contents = $this->contents();
        $pattern = '/^'.preg_quote($key, '/').'=.*$/m';
        $line = $key.'='.$value;

        $contents = preg_match($pattern, $contents)
            ? preg_replace($pattern, $line, $contents)
            : rtrim($contents)."\n".$line."\n";

        file_put_contents($this->path, $contents);
    }

    private function contents(): string
    {
        return is_file($this->path) ? (string) file_get_contents($this->path) : '';
    }
}
