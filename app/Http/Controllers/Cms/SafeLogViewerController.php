<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Rap2hpoutre\LaravelLogViewer\LogViewerController;

class SafeLogViewerController extends Controller
{
    public function __invoke(Request $request)
    {
        // Prevent GET-based CSRF log wipe/truncation (?del, ?delall, ?clean).
        if ($request->hasAny(['del', 'delall', 'clean'])) {
            abort(405, 'Aksi penghapusan log tidak diizinkan melalui GET.');
        }

        return app(LogViewerController::class)->index();
    }
}
