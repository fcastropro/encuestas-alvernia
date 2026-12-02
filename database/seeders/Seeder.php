<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Database;

abstract class Seeder
{
    /** @var callable(string):void|null */
    protected $output = null;

    public function __construct(protected readonly Database $db)
    {
    }

    public function setOutput(callable $output): static
    {
        $this->output = $output;
        return $this;
    }

    protected function log(string $message): void
    {
        if ($this->output) {
            ($this->output)($message);
        }
    }

    abstract public function run(): void;
}
