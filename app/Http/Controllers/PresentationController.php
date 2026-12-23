<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class PresentationController extends Controller
{
    /**
     * 幹事会向けプレゼンテーションスライド画面を表示する
     */
    public function index(): View
    {
        return view('presentation.index');
    }
}
