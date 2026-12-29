<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $categories = config('games');
        $selected = $request->query('category');

        // With no category, or an unknown one, show the first tab.
        if (! is_string($selected) || ! isset($categories[$selected])) {
            $selected = array_key_first($categories);
        }

        return view('home', [
            'categories' => $categories,
            'selected' => $selected,
            'games' => $categories[$selected]['games'],
        ]);
    }
}
