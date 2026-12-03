<?php

namespace App\Http\Controllers;

use App\Classification\AccuracyReport;
use App\Models\Category;
use App\Models\Correction;
use Illuminate\View\View;

class LearningController extends Controller
{
    public function __invoke(AccuracyReport $report): View
    {
        return view('learning', [
            'overview' => $report->overview(),
            'categoryCorrections' => $report->categoryCorrections(),
            'topTerms' => $report->topLearnedTerms('category'),
            'categories' => Category::query()->orderBy('name')->pluck('name', 'slug'),
            'totalCorrections' => Correction::query()->count(),
            'recent' => Correction::query()->with(['ticket:id,subject', 'user:id,name'])->latest('id')->limit(8)->get(),
        ]);
    }
}
