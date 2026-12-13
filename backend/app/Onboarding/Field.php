<?php

namespace App\Onboarding;

/** One question on a registration step: how it is drawn and how it is checked. */
final class Field
{
    public static function make(string $name, string $label, string $type = 'text', array $rules = [], array $extra = []): array
    {
        return ['name' => $name, 'label' => $label, 'type' => $type, 'rules' => $rules] + $extra;
    }

    public static function text(string $name, string $label, array $rules = [], array $extra = []): array
    {
        return self::make($name, $label, 'text', $rules, $extra);
    }

    public static function date(string $name, string $label, array $rules = [], array $extra = []): array
    {
        return self::make($name, $label, 'date', array_merge($rules, ['date']), $extra);
    }

    public static function select(string $name, string $label, array $options, array $rules = [], array $extra = []): array
    {
        return self::make($name, $label, 'select', $rules, ['options' => $options] + $extra);
    }

    public static function file(string $name, string $label, string $document, bool $required = true, array $extra = []): array
    {
        return self::make($name, $label, 'file', [], ['document' => $document, 'required' => $required] + $extra);
    }

    public static function section(array $fields, ?string $title = null, ?string $note = null, string $icon = 'idCard', int $columns = 2): array
    {
        return compact('fields', 'title', 'note', 'icon', 'columns');
    }
}
