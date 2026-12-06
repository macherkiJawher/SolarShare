<?php

namespace App\Services;

use App\Models\Equipment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EquipmentRecommendationService
{
    private const CATEGORY_TERMS = [
        'Panneau solaire' => [
            'panneau solaire', 'panneaux solaires', 'solar panel', 'solar panels',
            'panneau', 'panel', 'pv panel', 'photovoltaic', 'photovoltaïque', 'لوح شمسي', 'ألواح شمسية',
        ],
        'Batterie' => [
            'batterie', 'battery', 'batteries', 'stockage', 'storage', 'بطارية', 'تخزين',
        ],
        'Éolienne' => [
            'éolienne', 'eolienne', 'wind turbine', 'wind power', 'طاقة الرياح', 'توربين',
        ],
        'Accessoire' => [
            'accessoire', 'accessory', 'accessories', 'inverter', 'onduleur', 'محول',
        ],
    ];

    private const SEARCH_TERMS = [
        'solar', 'solaire', 'panneau', 'panel', 'battery', 'batterie',
        'wind', 'éolienne', 'eolienne', 'accessory', 'accessoire',
        'photovolta', 'renewable', 'renouvelable', 'طاقة', 'شمسي', 'بطارية', 'رياح',
    ];

    /**
     * Null means no recommendation intent; an empty collection means a search returned no matches.
     *
     * @return Collection<int, Equipment>|null
     */
    public function findFor(string $message): ?Collection
    {
        $normalized = mb_strtolower($message);
        $requestedCategory = null;

        foreach (self::CATEGORY_TERMS as $category => $terms) {
            foreach ($terms as $term) {
                if (mb_stripos($normalized, mb_strtolower($term)) !== false) {
                    $requestedCategory = $category;
                    break 2;
                }
            }
        }

        $hasRecommendationIntent = $requestedCategory !== null
            || $this->containsAny($normalized, [
                'recommend', 'recommendation', 'suggest', 'find me', 'looking for',
                'cherche', 'recommande', 'propose', 'trouver', 'عندي بحث', 'أبحث', 'ابحث', 'اقترح',
            ]);

        if (! $hasRecommendationIntent) {
            return null;
        }

        $query = Equipment::query()
            ->where('status', Equipment::STATUS_AVAILABLE)
            ->select([
                'id',
                'name',
                'category',
                'brand',
                'power_watt',
                'daily_price',
                'location',
                'description',
                'image',
            ]);

        if ($requestedCategory !== null) {
            $query->where('category', $requestedCategory);
        } else {
            $terms = array_values(array_filter(self::SEARCH_TERMS, fn (string $term): bool => mb_stripos($normalized, $term) !== false));

            if ($terms !== []) {
                $query->where(function (Builder $builder) use ($terms): void {
                    foreach ($terms as $term) {
                        $builder->orWhere('category', 'like', '%'.$term.'%')
                            ->orWhere('name', 'like', '%'.$term.'%')
                            ->orWhere('description', 'like', '%'.$term.'%');
                    }
                });
            }
        }

        if (preg_match(
            '/(?:under|below|less than|up to|maximum|max|budget(?: of| de)?|moins de|jusqu[’\']à|au maximum|أقل من|حد أقصى)\s*(?:[$€]\s*|(?:usd|eur|mad)\s*)?(\d+(?:[.,]\d+)?)/iu',
            $message,
            $priceMatch,
        ) === 1) {
            $query->where('daily_price', '<=', str_replace(',', '.', $priceMatch[1]));
        }

        if (preg_match(
            '/(?:at least|minimum|min\.?|au moins|au minimum)\s*(\d{2,})\s*(?:w|watts?)?|(\d{2,})\s*(?:w|watts?)/iu',
            $message,
            $powerMatch,
        ) === 1) {
            $minimumPower = (int) (($powerMatch[1] ?? '') !== '' ? $powerMatch[1] : ($powerMatch[2] ?? 0));
            $query->where('power_watt', '>=', $minimumPower);
        }

        return $query->orderByDesc('id')->limit(5)->get();
    }

    /**
     * @param  array<int, string>  $needles
     */
    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (mb_stripos($haystack, mb_strtolower($needle)) !== false) {
                return true;
            }
        }

        return false;
    }
}
