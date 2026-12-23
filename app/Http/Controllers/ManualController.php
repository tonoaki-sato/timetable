<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class ManualController extends Controller
{
    /**
     * システム操作マニュアル画面を表示する
     */
    public function index(): View
    {
        return view('manual.index');
    }
}
