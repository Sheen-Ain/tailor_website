<?php

namespace App\Http\Controllers;

use App\Support\License;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LicenseController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (License::check()) {
            return redirect()->route('home');
        }

        return view('modules.license.show', ['code' => License::machineCode()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:4000'],
        ], [
            'key.required' => 'Please paste the license key.',
        ]);

        if (! License::verify($data['key'])) {
            return response()->json([
                'errors' => ['key' => ['This license key is not valid for this computer.']],
            ], 422);
        }

        License::save($data['key']);

        return response()->json(['redirect' => route('home')]);
    }
}