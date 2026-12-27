<?php

namespace App\Http\Controllers;

use App\Models\Faculty;
use Inertia\Inertia;
use Inertia\Response;

/** The university's public home page. Faculties and programmes come from the portal's own records. */
class UniversitySiteController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Website', [
            'faculties' => rescue(fn () => Faculty::query()->with('departments.programmes')->get()->map(fn ($f) => [
                'name' => $f->name,
                'programmes' => $f->departments->flatMap->programmes->where('is_active', true)->values()
                    ->map(fn ($p) => ['name' => $p->name, 'award' => $p->award, 'years' => $p->duration_years, 'slug' => $p->slug]),
            ])->filter(fn ($f) => $f['programmes']->isNotEmpty())->values(), [], false),
        ]);
    }
}
