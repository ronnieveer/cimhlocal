<?php

namespace App\Logging;

use Monolog\Formatter\FormatterInterface;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\LogRecord;

/**
 * Lazy date-wise Redis log handler.
 * Creates storage/logs/redis/redis-YYYY-MM-DD.log only when a record is actually written.
 *
 * Constructor arguments are optional so the class can be instantiated by Laravel's
 * container when used as a custom log driver (`via => LazyRedisFileHandler::class`).
 * Per-write configuration is taken from the `$config` array passed to __invoke().
 */
class LazyRedisFileHandler extends StreamHandler
{
    private string $directory;

    private string $pattern;

    private ?string $currentDate = null;

    /** @var resource|null */
    protected $stream = null;

    protected ?string $url = null;

    public function __construct(
        string $directory = '',
        string $pattern = 'redis-{date}.log',
        $level = Level::Debug,
        bool $bubble = true,
    ) {
        $this->directory = $directory;
        $this->pattern = $pattern;
        // Pass php://memory as placeholder; we manage the real stream lazily.
        parent::__construct('php://memory', $level, $bubble);
    }

    protected function write(LogRecord $record): void
    {
        $date = $record->datetime->format('Y-m-d');
        if ($this->stream === null || ! is_resource($this->stream) || $this->currentDate !== $date) {
            $this->rotate($date);
        }

        // If the real stream could not be opened, there is nothing safe to write to.
        if (! is_resource($this->stream)) {
            return;
        }

        $formatted = ($this->getFormatter() ?? $this->getDefaultFormatter())->format($record);

        if (is_array($formatted)) {
            $formatted = json_encode($formatted, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL;
        }

        @fwrite($this->stream, (string) $formatted);
    }

    private function rotate(string $date): void
    {
        if (! is_dir($this->directory)) {
            @mkdir($this->directory, 0777, true);
        }

        if (is_resource($this->stream)) {
            @fclose($this->stream);
        }

        $filename = str_replace('{date}', $date, $this->pattern);
        $path = $this->directory.DIRECTORY_SEPARATOR.$filename;
        $stream = @fopen($path, 'ab');
        $this->stream = $stream;
        $this->currentDate = $date;
        $this->url = $path;
    }

    public function close(): void
    {
        if (is_resource($this->stream)) {
            @fclose($this->stream);
            $this->stream = null;
        }
        parent::close();
    }

    protected function getDefaultFormatter(): FormatterInterface
    {
        return new LineFormatter(null, 'Y-m-d H:i:s P', true, true);
    }

    /**
     * Factory for Laravel logging channel (`via` driver).
     *
     * @param  array<string,mixed>  $config
     */
    public function __invoke(array $config): Logger
    {
        $directory = $config['directory'] ?? ($this->directory ?: storage_path('logs/redis'));
        $pattern = $config['file_pattern'] ?? $this->pattern;
        $level = $config['level'] ?? Level::Debug;
        $bubble = $config['bubble'] ?? true;
        $handler = new self($directory, $pattern, $level, $bubble);
        $handler->setFormatter(new LineFormatter(null, 'Y-m-d H:i:s P', true, true));

        return new Logger('redis', [$handler]);
    }
}
