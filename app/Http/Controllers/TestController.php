<?php

namespace App\Http\Controllers;

use App\Services\Woocommerce\Order\OrderService;
use App\Services\Woocommerce\Reports\Traits\budle;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use App\Models\System\SysAdminModel;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;
use App\Models\Woocommerce\Orders\OrderModel;
use App\Models\Woocommerce\Products\ProductModel;
use App\Models\Woocommerce\Site\SiteModel;
use Illuminate\Support\Facades\Cache; // 正确引入：这是门面类，不是trait
use App\Services\Woocommerce\Reports\SalesProductSummaryOne;
use Illuminate\Support\Collection;
class TestController extends Controller
{
    use budle;



    public function __construct(
        protected OrderService $orderService,
        protected SysAdminModel $adminModel,
        protected OrderModel $orderModel,
        protected ProductModel $productModel,
        protected SiteModel $siteModel,
        protected SalesProductSummaryOne $demoS,
    ) {}








    public function test()
    {
        // $data = DB::table('wc_products as p')
        //     ->joinSub(
        //         DB::table('wc_products')
        //             ->selectRaw('MIN(id) as id, sku, site_id')
        //             ->groupBy('sku', 'site_id'),
        //         'up',
        //         fn($join) => $join->on('p.id', '=', 'up.id')
        //     )
        //     ->join('wc_order_products as op', fn($join) =>
        //     $join->on('op.sku', '=', 'p.sku')
        //         ->on('op.site_id', '=', 'p.site_id')
        //     )
        //     ->join('wc_orders as o', fn($join) =>
        //     $join->on('op.order_id', '=', 'o.id')
        //         ->on('op.site_id', '=', 'o.site_id')
        //     )
        //     ->where('op.site_id', 6)
        //   ->select([
        //         'p.name as product_name',
        //         'p.type as product_type',
        //         'p.sku as product_sku',
        //         'o.total as order_total',
        //         'op.quantity as product_quantity',
        //         'op.sku as order_sku',
        //         'op.site_id',
        //         'op.meta_data',
        //     ])
        //     ->get()
        //     ->map(function ($item) {
        //         $meta = json_decode($item->meta_data, true);
        //         $item->bundle = $this->extractWpoOptions($meta);
        //         unset($item->meta_data);
        //         return $item;
        //     });

        // // --------------------------------------------
        // // 使用 match 分类
        // // --------------------------------------------

        // $simple = [];
        // $variation = [];
        // $variable = [];
        // $bundle = [];

        // foreach ($data as $item) {
        //     // 是否 bundle: type=simple 并且 sku 包含 bundle
        //     $isBundle = $item->product_type === 'simple'
        //         && str_contains(strtolower($item->product_sku), 'bundle');
        //     // 是否 simple SKU 型号，例如 -S- / -S_ / -SRT
        //     $isSimpleSku = preg_match('/-(S|STR)[-_]/', $item->product_sku);
        //     match (true) {
        //         // 优先判断 bundle
        //         $isBundle => $bundle[] = $item,
        //         // simple
        //         $item->product_type === 'simple' && $isSimpleSku => $simple[] = $item,
        //         // variation
        //         $item->product_type === 'variation' => $variation[] = $item,
        //         // variable
        //         $item->product_type === 'variable' => $variable[] = $item,
        //         // 默认 simple（如果你想）
        //         default => $simple[] = $item,
        //     };
        // }

        // return compact('simple', 'variation', 'variable', 'bundle');











        return  $backendUrl = request()->getSchemeAndHttpHost();
    }


    /**
     * 提取 _wpo_options 中的 name 和数量
     */
    private function extractWpoOptions(array $metaData): array
    {
        $result = [];

        foreach ($metaData as $meta) {
            if (isset($meta['key']) && $meta['key'] === '_wpo_options' && isset($meta['value'])) {
                foreach ($meta['value'] as $option) {
                    if (isset($option['choice_data']) && is_array($option['choice_data'])) {
                        foreach ($option['choice_data'] as $choice) {
                            if (isset($choice['label'])) {
                                // 分解 label，比如 "Blue x 1"
                                if (preg_match('/^(.*) x (\d+)$/', $choice['label'], $matches)) {
                                    $result[] = [
                                        'name' => trim($matches[1]),
                                        'quantity' => (int) $matches[2],
                                    ];
                                }
                            }
                        }
                    }
                }
                break; // 找到 _wpo_options 后就退出
            }
        }

        return $result;
    }






}
