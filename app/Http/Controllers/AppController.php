<?php

namespace App\Http\Controllers;

use App\Models\BackupLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class AppController extends Controller
{
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function locale(Request $request, string $locale)
    {
        abort_unless(array_key_exists($locale, config('dermovive.locales')), 404);
        $request->session()->put('locale', $locale);
        $request->user()?->update(['locale' => $locale]);

        return back();
    }

    public function downloadBackup(BackupLog $log)
    {
        Gate::authorize('backups.manage');
        abort_unless($log->path && is_file($log->path), 404);

        return response()->download($log->path, $log->filename);
    }

    public function attachment(\App\Models\ExpenseAttachment $attachment)
    {
        Gate::authorize('expenses.view');
        $path = storage_path('app/'.$attachment->path);
        abort_unless(is_file($path), 404);

        return response()->download($path, $attachment->original_name);
    }
}
