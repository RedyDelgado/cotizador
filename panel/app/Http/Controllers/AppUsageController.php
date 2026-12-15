<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use App\Support\Push;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Módulo «Uso de la app»: quién usa la app, con avisos activos, y qué es lo más buscado. */
class AppUsageController extends Controller
{
    public function index(): View
    {
        $subscribers = Subscriber::withCount('devices')->with('appFeed')->orderByDesc('app_seen_at')->orderBy('name')->get();
        $active = $subscribers->filter(fn (Subscriber $s) => $s->isDeliverable());

        return view('app-usage.index', [
            'subscribers' => $subscribers,
            'stats' => [
                'users' => $subscribers->whereNotNull('app_seen_at')->count(),
                'week' => $subscribers->filter(fn (Subscriber $s) => $s->app_seen_at?->gt(now()->subWeek()))->count(),
                'devices' => $subscribers->sum('devices_count'),
                'uniq' => $active->where('include_uniq', true)->count(),
            ],
            'push' => Push::enabled(),
            'keywords' => $this->top($active->pluck('keywords')),
            'regions' => $this->top($active->pluck('regions')),
            'jobKeywords' => $this->top($active->pluck('job_keywords')),
        ]);
    }

    /**
     * Lo más repetido entre las listas de los suscriptores.
     *
     * @return list<array{label: string, value: int}>
     */
    private function top(Collection $lists): array
    {
        return $lists->flatten()->filter()->map(fn ($item) => mb_strtolower(trim((string) $item)))
            ->countBy()->sortDesc()->take(10)
            ->map(fn (int $count, string $label) => ['label' => $label, 'value' => $count])->values()->all();
    }
}
