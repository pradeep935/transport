<?php

namespace App\Support;

use Illuminate\Http\Request;

/** The date range chosen with the period chips. Same meaning as resources/js/lib/period.js. */
final class Period
{
    private const DAYS = ['Today' => 0, 'Weekly' => 7, 'Monthly' => 30, 'Quarterly' => 91, 'Half Yearly' => 182, 'Yearly' => 365];

    private function __construct(public readonly string $name, public readonly string $from, public readonly string $to) {}

    public static function from(Request $request): self
    {
        $name = (string) $request->query('period', 'Yearly');
        $date = fn (string $key) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query($key)) ? $request->query($key) : '';

        if ($name === 'Custom') {
            return new self($name, $date('from'), $date('to'));
        }

        // April to March.
        if ($name === 'Financial Year') {
            $year = (int) date('Y') - ((int) date('n') < 4 ? 1 : 0);

            return new self($name, "$year-04-01", ($year + 1).'-03-31');
        }

        $name = isset(self::DAYS[$name]) ? $name : 'Yearly';

        return new self($name, date('Y-m-d', strtotime('-'.self::DAYS[$name].' days')), '');
    }

    /** Keep rows whose date falls in the range; an empty end is open. */
    public function limit($query, string $column)
    {
        return $query->when($this->from !== '', fn ($q) => $q->whereDate($column, '>=', $this->from))
            ->when($this->to !== '', fn ($q) => $q->whereDate($column, '<=', $this->to));
    }
}
