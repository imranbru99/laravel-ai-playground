<?php

namespace App\Http\Controllers;

use App\Models\Run;
use App\Services\CodeExport\LaravelCodeExporter;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RunCodeExportController extends Controller
{
    public function __construct(
        private readonly LaravelCodeExporter $exporter,
    ) {}

    public function __invoke(Run $run): View
    {
        Gate::authorize('view', $run);

        return view('runs.code-export', [
            'run' => $run,
            'exports' => $this->exporter->export($run),
        ]);
    }
}
