<?php

namespace App\Support;

/** Declarative description of one form field / table column. */
class Field
{
    public array $rules = [];

    public array|\Closure $options = [];

    public bool $listed = false;

    public ?\Closure $format = null;

    public string $col = 'col-md-6';

    public mixed $default = null;

    public ?string $help = null;

    public ?string $unique = null;

    public function __construct(public string $name, public string $label, public string $type = 'text') {}

    public static function make(string $name, string $label, string $type = 'text'): self
    {
        return new self($name, $label, $type);
    }

    public function rules(string|array $rules): self
    {
        $this->rules = is_array($rules) ? $rules : explode('|', $rules);

        return $this;
    }

    public function options(array|\Closure $options): self
    {
        $this->options = $options;

        return $this;
    }

    public function choices(): array
    {
        return $this->options instanceof \Closure ? ($this->options)() : $this->options;
    }

    public function listed(?\Closure $format = null): self
    {
        $this->listed = true;
        $this->format = $format;

        return $this;
    }

    public function col(string $col): self
    {
        $this->col = $col;

        return $this;
    }

    public function default(mixed $value): self
    {
        $this->default = $value;

        return $this;
    }

    public function help(string $help): self
    {
        $this->help = $help;

        return $this;
    }

    /** Unique within the current company. */
    public function unique(string $table): self
    {
        $this->unique = $table;

        return $this;
    }
}
