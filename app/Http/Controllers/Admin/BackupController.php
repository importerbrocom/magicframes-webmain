<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DatabaseBackup;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    /** Admins who can manage site settings only. The file is deleted as soon as it has been sent. */
    public function download(): BinaryFileResponse
    {
        abort_unless(auth()->user()?->can('manage settings'), 403);

        $file = app(DatabaseBackup::class)->write();

        return response()->download($file, basename($file))->deleteFileAfterSend(true);
    }
}
