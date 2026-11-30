<?php

namespace App\Http\Controllers;

use App\ActivityLogger;
use App\Http\Requests\StoreApplicantRequest;
use App\Http\Requests\UpdateApplicantRequest;
use App\Models\Activity;
use App\Models\Applicant;
use App\Models\OfficeAction;
use App\OfficeActionPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ApplicantController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Applicant::class);

        $applicants = Applicant::query()
            ->where('organization_id', $this->actor($request)->organization_id)
            ->withCount('officeActions')
            ->orderBy('name')
            ->get();

        return Inertia::render('Applicants/Index', [
            'applicants' => $applicants,
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Applicant::class);

        $term = trim($request->string('q')->toString());

        if ($term === '') {
            return response()->json(['applicants' => []]);
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $applicants = Applicant::query()
            ->where('organization_id', $this->actor($request)->organization_id)
            ->where('name', 'like', $like)
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name'])
            ->map(fn (Applicant $applicant): array => [
                'id' => $applicant->id,
                'name' => $applicant->name,
            ])
            ->values();

        return response()->json(['applicants' => $applicants]);
    }

    public function store(StoreApplicantRequest $request): RedirectResponse
    {
        $applicant = Applicant::query()->create([
            'organization_id' => $this->actor($request)->organization_id,
            'name' => $request->string('name')->trim()->toString(),
        ]);

        return redirect()
            ->route('applicants.show', $applicant)
            ->with('success', 'Applicant added.');
    }

    public function show(Applicant $applicant, OfficeActionPresenter $presenter): Response
    {
        Gate::authorize('view', $applicant);

        $officeActions = $applicant->officeActions()
            ->with(['client', 'assignee'])
            ->orderByDesc('office_actions.id')
            ->get()
            ->map(fn (OfficeAction $officeAction): array => $presenter->summary($officeAction))
            ->all();

        $activities = Activity::query()
            ->with('user')
            ->where('subject_type', $applicant->getMorphClass())
            ->where('subject_id', $applicant->id)
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return Inertia::render('Applicants/Show', [
            'applicant' => [
                'id' => $applicant->id,
                'name' => $applicant->name,
            ],
            'officeActions' => $officeActions,
            'history' => $presenter->history($activities),
        ]);
    }

    public function update(UpdateApplicantRequest $request, Applicant $applicant, ActivityLogger $activities): RedirectResponse
    {
        $applicant->fill([
            'name' => $request->string('name')->trim()->toString(),
        ]);

        $activities->updated($applicant, $this->actor($request));

        return redirect()
            ->route('applicants.show', $applicant)
            ->with('success', 'Applicant saved.');
    }
}
