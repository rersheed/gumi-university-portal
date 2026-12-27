<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;

abstract class Controller
{
    protected function currentSession(): AcademicSession
    {
        return AcademicSession::current() ?? abort(503, 'No academic session has been set up yet. An administrator needs to create one under Setup.');
    }

    /** Stores an upload on the private disk under a predictable folder and returns its path. */
    protected function storePrivate(UploadedFile $file, string $folder): string
    {
        $name = Str::uuid().'.'.strtolower($file->getClientOriginalExtension() ?: $file->extension());

        return $file->storeAs($folder, $name, 'local');
    }
}
