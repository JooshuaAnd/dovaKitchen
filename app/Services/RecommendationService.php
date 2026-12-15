<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Service Rekomendasi Menu: dipanggil oleh CatalogController@index untuk menyusun
// daftar "Rekomendasi Untukmu" (berdasarkan riwayat transaksi user) dan "Menu Best Seller" (pembeli unik >= threshold).
class RecommendationService
{
    /**
     * Minimal pembeli unik berbeda agar menu masuk kategori Best Seller.
     */
    public const BEST_SELLER_BUYER_THRESHOLD = 20;

    /**
     * Minimal frekuensi pembelian agar menu/bahan dikategorikan sering/favorit.
     */
    public const FAVORITE_FREQUENCY_THRESHOLD = 5;

    /**
     * Ambang batas minimal skor relevansi (harus > 2) agar menu direkomendasikan.
     */
    public const MIN_RELEVANCE_SCORE = 2;

    /**
     * Rekomendasi menu personal untuk pengguna lama berdasarkan histori transaksi & preferensi bahan.
     *
     * @param User|null $user
     * @param Collection|array $weeklyMenus
     * @param int $limit
     * @return array
     */
    public function getPersonalizedRecommendations(?User $user, Collection|array $weeklyMenus, int $limit = 6): array
    {
        if (!$user) {
            return [];
        }

        // 1. Membaca data histori transaksi per customer (hanya pesanan lunas / paid)
        $pastMenuCounts = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.user_id', $user->id)
            ->where('orders.payment_status', 'paid')
            ->select('order_items.menu_id', DB::raw('COUNT(*) as total_orders'))
            ->groupBy('order_items.menu_id')
            ->pluck('total_orders', 'menu_id')
            ->all();

        // Jika customer belum memiliki riwayat pembelian lunas
        if (empty($pastMenuCounts)) {
            return [];
        }

        // 2. Membaca bahan-bahan makanan (allergens/ingredients) yang paling sering ada pada menu yang dipesan
        $pastIngredientCounts = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('menu_allergens', 'order_items.menu_id', '=', 'menu_allergens.menu_id')
            ->join('allergens', 'menu_allergens.allergen_id', '=', 'allergens.id')
            ->where('orders.user_id', $user->id)
            ->where('orders.payment_status', 'paid')
            ->select('allergens.id', 'allergens.name', DB::raw('COUNT(*) as frequency'))
            ->groupBy('allergens.id', 'allergens.name')
            ->orderByDesc('frequency')
            ->pluck('frequency', 'name')
            ->all();

        // 3. HITUNG SKOR RELEVANSI PER MENU MINGGUAN YANG AMAN ALERGI & MASIH BISA DIPESAN
        $menusCollection = $weeklyMenus instanceof Collection ? $weeklyMenus : collect($weeklyMenus);
        $recommendations = [];

        foreach ($menusCollection as $menu) {
            // Rekomendasi hanya untuk menu yang masih bisa dipesan (available / is_orderable)
            if (empty($menu['is_orderable'])) {
                continue;
            }

            // Hindari menu yang melanggar pantangan alergi customer
            if (isset($menu['is_recommended']) && !$menu['is_recommended']) {
                continue;
            }

            $menuId = $menu['id'] ?? null;
            if (!$menuId) {
                continue;
            }

            $relevanceScore = 0;
            $reasons = [];

            // A. Poin dari riwayat menu yang pernah dipesan (bobot 1 per transaksi)
            $orderCount = $pastMenuCounts[$menuId] ?? 0;
            if ($orderCount > 0) {
                $relevanceScore += $orderCount;
            }

            // B. Poin dari kecocokan bahan makanan kesukaan
            $menuAllergens = collect($menu['allergens'] ?? [])->pluck('name')->all();
            $matchingIngredients = [];

            foreach ($menuAllergens as $allergenName) {
                if (isset($pastIngredientCounts[$allergenName])) {
                    $weight = (int) $pastIngredientCounts[$allergenName];
                    $relevanceScore += $weight;
                    $matchingIngredients[$allergenName] = $weight;
                }
            }

            $topIngredientFrequency = 0;
            if (!empty($matchingIngredients)) {
                arsort($matchingIngredients);
                $topIngredientFrequency = (int) reset($matchingIngredients);
                $topIngredients = array_slice(array_keys($matchingIngredients), 0, 2);
                $ingredientText = implode(', ', $topIngredients);
                $reasons[] = $topIngredientFrequency >= self::FAVORITE_FREQUENCY_THRESHOLD
                    ? "Sering pesan menu berbahan {$ingredientText}"
                    : "Sesuai riwayat pesananmu ({$ingredientText})";
            } elseif ($orderCount > 0) {
                $reasons[] = $orderCount >= self::FAVORITE_FREQUENCY_THRESHOLD
                    ? "Menu favoritmu ({$orderCount}x dipesan)"
                    : "Pernah kamu pesan ({$orderCount}x dipesan)";
            }

            // Hanya rekomendasikan menu dengan skor relevansi > 2
            if ($relevanceScore > self::MIN_RELEVANCE_SCORE) {
                $serviceDate = isset($menu['service_date']) ? Carbon::parse($menu['service_date']) : null;
                $dayLabel = $serviceDate ? $serviceDate->locale('id')->translatedFormat('l, d M') : ($menu['service_day'] ?? '-');

                $menuCopy = $menu;
                $menuCopy['relevance_score'] = $relevanceScore;
                $menuCopy['recommendation_badge'] = $orderCount > 0
                    ? 'Pernah Dipesan'
                    : ($topIngredientFrequency >= self::FAVORITE_FREQUENCY_THRESHOLD ? 'Bahan Kesukaan' : 'Sesuai Riwayat');
                $menuCopy['recommendation_reason'] = implode(' · ', $reasons);
                $menuCopy['service_day_label'] = $dayLabel;

                $recommendations[] = $menuCopy;
            }
        }

        // Urutkan berdasarkan skor kecocokan tertinggi (prioritaskan menu yang pernah dipesan jika skor sama)
        usort(
            $recommendations,
            fn ($a, $b) => ($b['relevance_score'] <=> $a['relevance_score'])
                ?: (($b['recommendation_badge'] === 'Pernah Dipesan') <=> ($a['recommendation_badge'] === 'Pernah Dipesan'))
        );

        return array_slice($recommendations, 0, $limit);
    }

    /**
     * Mengambil menu Best Seller mingguan yang statusnya available (dibeli >= 20 pembeli unik berbeda).
     *
     * @param Collection|array $weeklyMenus
     * @param int $threshold
     * @param int $limit
     * @return array
     */
    public function getBestSellerMenus(Collection|array $weeklyMenus, int $threshold = self::BEST_SELLER_BUYER_THRESHOLD, int $limit = 8): array
    {
        // Menu yang dibeli oleh minimal 20 pembeli unik yang berbeda
        $bestSellers = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.payment_status', 'paid')
            ->select(
                'order_items.menu_id',
                DB::raw('COUNT(DISTINCT orders.user_id) as unique_buyers'),
                DB::raw('COALESCE(SUM(order_items.portion_quantity), COUNT(*)) as total_sold')
            )
            ->groupBy('order_items.menu_id')
            ->having('unique_buyers', '>=', $threshold)
            ->get()
            ->keyBy('menu_id');

        if ($bestSellers->isEmpty()) {
            return [];
        }

        // 3. HITUNG SKOR RELEVANSI PER MENU MINGGUAN YANG AMAN ALERGI & MASIH BISA DIPESAN
        $menusCollection = $weeklyMenus instanceof Collection ? $weeklyMenus : collect($weeklyMenus);
        $results = [];

        foreach ($menusCollection as $menu) {
            // Hanya tampilkan menu yang berstatus tersedia (available / is_orderable)
            if (empty($menu['is_orderable'])) {
                continue;
            }

            $menuId = $menu['id'] ?? null;
            if (!$menuId || !isset($bestSellers[$menuId])) {
                continue;
            }

            $stats = $bestSellers[$menuId];
            $serviceDate = isset($menu['service_date']) ? Carbon::parse($menu['service_date']) : null;
            $dayLabel = $serviceDate ? $serviceDate->locale('id')->translatedFormat('l, d M') : ($menu['service_day'] ?? '-');

            $menuCopy = $menu;
            $menuCopy['is_best_seller'] = true;
            $menuCopy['unique_buyers'] = (int) $stats->unique_buyers;
            $menuCopy['total_sold'] = (int) $stats->total_sold;
            $menuCopy['best_seller_badge'] = "🔥 Best Seller ({$stats->total_sold} Kali Dipesan)";
            $menuCopy['service_day_label'] = $dayLabel;

            $results[] = $menuCopy;
        }

        // Urutkan berdasarkan total pesanan/penjualan terbanyak
        usort($results, fn ($a, $b) => ($b['total_sold'] <=> $a['total_sold']) ?: ($b['unique_buyers'] <=> $a['unique_buyers']));

        return array_slice($results, 0, $limit);
    }
}
