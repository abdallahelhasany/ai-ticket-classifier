<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['dimension', 'label', 'docs', 'tokens'])]
class LabelStat extends Model {}
