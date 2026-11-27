<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShortLinkRequest;
use App\Http\Requests\UpdateShortLinkRequest;
use App\Models\ShortLink;
use App\Models\User;
use App\Services\ShortLinkService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LinkController extends Controller
{
    public function index(Request $request): View
    {
        $owner = $request->user();
        abort_unless($owner instanceof User, 403);
        $today = CarbonImmutable::now('UTC')->startOfDay();
        $analyticsDates = collect(range(6, 0))
            ->map(fn (int $daysAgo): string => $today->subDays($daysAgo)->toDateString());
        $analyticsStart = $analyticsDates->first();

        return view('links.index', [
            'links' => $owner->shortLinks()
                ->withSum('dailyAnalytics', 'total_clicks')
                ->with(['dailyAnalytics' => fn ($query) => $query
                    ->whereDate('date', '>=', $analyticsStart)
                    ->whereDate('date', '<=', $today->toDateString())
                    ->orderBy('date')])
                ->latest()
                ->paginate(25),
            'analyticsDates' => $analyticsDates,
        ]);
    }

    public function createPublic(Request $request, ShortLinkService $shortLinks): JsonResponse
    {
        $validated = $request->validate([
            'urls' => ['required', 'array', 'min:1', 'max:10'],
            'urls.*' => ['required', 'string', 'max:2048', 'url'],
            'custom_code' => ['sometimes', 'required', 'string', 'size:8', 'regex:/^[A-Za-z0-9]{8}$/D'],
        ]);
        /** @var list<string> $urls */
        $urls = $validated['urls'];
        $owner = $request->user();
        $owner = $owner instanceof User ? $owner : null;
        $customCode = $validated['custom_code'] ?? null;

        if ($customCode !== null && $owner === null) {
            throw ValidationException::withMessages([
                'custom_code' => 'Sign in to reserve a custom code.',
            ]);
        }

        if ($customCode !== null && count($urls) !== 1) {
            throw ValidationException::withMessages([
                'custom_code' => 'Custom codes can only be used with one URL.',
            ]);
        }

        $links = DB::transaction(function () use ($urls, $owner, $customCode, $shortLinks): array {
            return array_map(
                fn (string $url): ShortLink => $shortLinks->create($owner, $url, customCode: $customCode),
                $urls,
            );
        });
        $baseUrl = rtrim((string) config('app.url'), '/');

        return response()->json([
            'links' => array_map(fn (ShortLink $link): array => [
                'code' => $link->code,
                'short_url' => $baseUrl.'/'.$link->code,
                'destination_url' => $link->destination_url,
            ], $links),
        ], 201);
    }

    public function store(StoreShortLinkRequest $request, ShortLinkService $shortLinks): RedirectResponse
    {
        $owner = $request->user();
        abort_unless($owner instanceof User, 403);

        $data = $request->validated();
        $expiresAt = isset($data['expires_at'])
            ? CarbonImmutable::parse($data['expires_at'])->utc()
            : null;

        $shortLinks->create($owner, $data['destination_url'], $expiresAt, $data['custom_code'] ?? null);

        return to_route('dashboard')->with('status', 'Short link created.');
    }

    public function update(
        UpdateShortLinkRequest $request,
        ShortLink $shortLink,
        ShortLinkService $shortLinks,
    ): RedirectResponse {
        $owner = $request->user();
        abort_unless($owner instanceof User, 403);

        $shortLinks->update($shortLink, $owner, $request->validated());

        return back()->with('status', 'Short link updated.');
    }

    public function disable(Request $request, ShortLink $shortLink, ShortLinkService $shortLinks): RedirectResponse
    {
        Gate::authorize('disable', $shortLink);
        $owner = $request->user();
        abort_unless($owner instanceof User, 403);

        $shortLinks->disable($shortLink, $owner);

        return back()->with('status', 'Short link disabled.');
    }
}
