<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'match_type', 'pattern', 'category', 'priority', 'team', 'position', 'active', 'hits'])]
class ClassificationRule extends Model
{
    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /** The compiled regular expression for this rule, delimiters and flags included. */
    public function compiled(): string
    {
        if ($this->match_type === 'regex') {
            return self::compileRegex($this->pattern);
        }

        return '/(?<![\p{L}\p{N}])'.preg_quote($this->pattern, '/').'(?:s|es|ed|ing)?(?![\p{L}\p{N}])/iu';
    }

    public static function compileRegex(string $pattern): string
    {
        return '/'.str_replace('/', '\/', $pattern).'/iu';
    }

    /** @return array<string, string> dimension => label this rule forces */
    public function outcomes(): array
    {
        return array_filter([
            'category' => $this->category,
            'priority' => $this->priority,
            'team' => $this->team,
        ]);
    }
}
