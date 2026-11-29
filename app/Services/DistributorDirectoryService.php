<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Public "distributor network" directory for the website: approved, active
 * wholesale distributors (central warehouse excluded) with logo, city and
 * contact shortcuts. Never throws — the homepage must always render.
 */
class DistributorDirectoryService
{
    public const LIMIT = 300;

    /**
     * @return list<array{id:int,name:string,city:?string,logo:?string,initial:string,blurb:?string,phone:?string,tel:?string,wa:?string,map:?string,featured:bool,search:string}>
     */
    public function all(?string $waGreeting = null): array
    {
        try {
            $query = User::query()
                ->with('city')
                ->where('role', 'wholesale_distributor')
                ->where('is_approved', true)
                ->where('is_active', true)
                ->where(fn ($q) => $q->where('is_central_warehouse', false)->orWhereNull('is_central_warehouse'));

            if (Schema::hasColumn('users', 'show_on_website')) {
                $query->where('show_on_website', true);
            }

            return $query
                ->orderByDesc('is_featured_wholesaler')
                ->orderBy('featured_sort')
                ->orderBy('brand_name')
                ->orderBy('name')
                ->limit(self::LIMIT)
                ->get()
                ->map(fn (User $u) => $this->present($u, $waGreeting))
                ->values()
                ->all();
        } catch (\Throwable $e) {
            report($e);

            return [];
        }
    }

    /**
     * City filter chips: distinct city names with their distributor count.
     *
     * @param  list<array<string, mixed>>  $distributors
     * @return list<array{name:string,count:int}>
     */
    public function cities(array $distributors): array
    {
        $counts = [];
        foreach ($distributors as $d) {
            if (filled($d['city'] ?? null)) {
                $counts[$d['city']] = ($counts[$d['city']] ?? 0) + 1;
            }
        }

        arsort($counts);

        return collect($counts)
            ->map(fn (int $count, string $name) => ['name' => $name, 'count' => $count])
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    protected function present(User $u, ?string $waGreeting): array
    {
        $name = trim((string) ($u->brand_name ?: $u->name));
        $city = filled($u->city?->name_ar) ? $u->city->name_ar : (filled($u->city?->name_en) ? $u->city->name_en : null);
        $blurb = filled($u->short_description) ? $u->short_description : $u->store_description;
        $phone = filled($u->phone) ? trim((string) $u->phone) : null;
        $digits = $phone ? app(HomePageService::class)->whatsappDigits($phone) : null;

        return [
            'id' => $u->id,
            'name' => $name,
            'city' => $city,
            'logo' => $u->storeBrandImageUrl(),
            'initial' => Str::upper(Str::substr(preg_replace('/^(MG|إم جي)\s*/iu', '', $name) ?: $name, 0, 1)),
            'blurb' => filled($blurb) ? Str::limit(trim(strip_tags((string) $blurb)), 120) : null,
            'phone' => $phone,
            'tel' => $phone ? preg_replace('/[^\d+]/', '', $phone) : null,
            'wa' => $digits ? 'https://wa.me/'.$digits.($waGreeting ? '?text='.rawurlencode(str_replace('{name}', $name, $waGreeting)) : '') : null,
            'map' => $u->mapUrl(),
            'featured' => (bool) $u->is_featured_wholesaler,
            'search' => $name.' '.$city,
        ];
    }
}
