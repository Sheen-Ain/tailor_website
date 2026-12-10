<?php

namespace App\Http\Controllers;

use App\Support\DatabaseBackup;
use App\Support\Page;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class SettingsController extends Controller
{
    public function index()
    {
        return Page::render('modules.settings.index');
    }

    public function download(DatabaseBackup $backup)
    {
        return response()->download($backup->snapshot(), 'GlamourStitch-'.now()->format('Ymd-His').'.sqlite')
            ->deleteFileAfterSend(true);
    }

    public function restore(Request $request, DatabaseBackup $backup)
    {
        $request->validate([
            'backup' => ['required', 'file', 'max:102400'],
            'confirmed' => ['accepted'],
        ], ['backup.*' => __('settings.invalid'), 'confirmed.*' => __('settings.confirm')]);

        try {
            $file = $backup->restore($request->file('backup')->getRealPath());
        } catch (ValidationException $error) {
            throw $error;
        } catch (Throwable $error) {
            report($error);
            return response()->json(['message' => __('settings.failed')], 422);
        }

        return response()->json(['message' => __('settings.restored', ['file' => $file])]);
    }
}
