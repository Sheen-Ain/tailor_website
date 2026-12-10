<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'locale' => ['required', 'in:en,ur,sd'],
        ]);

        $request->session()->put('locale', $data['locale']);

        return response()->json(['locale' => $data['locale']]);
    }
}