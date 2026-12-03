<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['dimension', 'label', 'term', 'seed_count', 'learned_count'])]
class TermWeight extends Model
{
    public function total(): int
    {
        return $this->seed_count + $this->learned_count;
    }
}
