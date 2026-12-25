<?php

/**
 * Trait LoadsStoreListing
 *
 * @category    Http
 * @package     App\Http\Controllers\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Controllers\Plugin;

use App\Facades\XeConfig;
use App\Http\Requests\Plugin\StoreListingRequest;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Pagination\LengthAwarePaginator;
use SensitiveParameterValue;
use stdClass;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Traversable;
use UnexpectedValueException;
use Xpressengine\Plugin\PluginProvider;

/**
 * Trait LoadsStoreListing
 *
 * @category    Http
 * @package     App\Http\Controllers\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait LoadsStoreListing
{
    private function loadStoreListing(
        StoreListingRequest $request,
        PluginProvider $provider,
        string $collection,
    ): array {
        $page = $request->page();
        $saleType = $request->saleType();
        $orderTypes = [
            1 => ['name' => xe_trans('xe::sortPopular'), 'order' => 'downloadeds', 'order_type' => 'desc'],
            2 => ['name' => xe_trans('xe::sortUpdated'), 'order' => 'updated_at', 'order_type' => 'desc'],
            3 => ['name' => xe_trans('xe::sortLatest'), 'order' => 'latest', 'order_type' => 'asc'],
            4 => ['name' => xe_trans('xe::sortPriceAsc'), 'order' => 'price', 'order_type' => 'asc'],
            5 => ['name' => xe_trans('xe::sortPriceDesc'), 'order' => 'price', 'order_type' => 'desc'],
        ];

        $filters = $request->only('query', 'authors', 'tags', 'category') + [
            'collection' => $collection,
            'site_token' => new SensitiveParameterValue(XeConfig::get('plugin')?->get('site_token')),
            'sale_type' => $saleType,
        ];

        if ($orderKey = $request->orderKey()) {
            $filters['order'] = $orderTypes[$orderKey]['order'];
            $filters['order_type'] = $orderTypes[$orderKey]['order_type'];
        }

        $storeError = null;
        $categories = [];
        $counts = (object) [
            'free' => 0,
            'charge' => 0,
            'mySite' => 0,
        ];

        try {
            $listingResponse = $provider->search($filters, $page);
            $items = $listingResponse->items ?? null;
            $total = $items->total ?? 0;
            $perPage = $items->per_page ?? 6;
            $currentPage = $items->current_page ?? 1;

            if (
                ! is_array($items->data ?? null)
                || ! is_numeric($total)
                || ! is_numeric($perPage) || $perPage < 1
                || ! is_numeric($currentPage) || $currentPage < 1
            ) {
                throw new UnexpectedValueException('Invalid store listing.');
            }

            $paginator = new LengthAwarePaginator(
                $items->data,
                (int) $total,
                (int) $perPage,
                (int) $currentPage,
            );
            $counts = (object) array_replace(
                (array) $counts,
                (array) ($listingResponse->counts ?? [])
            );
        } catch (GuzzleException|HttpException|UnexpectedValueException) {
            // Never expose transport credentials or remote bodies.
            $storeError = xe_trans('xe::failToLoadStorePlugins');
            $paginator = new LengthAwarePaginator([], 0, 6, $page);
        }

        if ($storeError === null) {
            try {
                $categoryResponse = $provider->getPluginCategories($collection);

                if ($categoryResponse instanceof Traversable) {
                    $categories = iterator_to_array($categoryResponse);
                } elseif (is_array($categoryResponse) || $categoryResponse instanceof stdClass) {
                    $categories = (array) $categoryResponse;
                }
            } catch (GuzzleException|HttpException) {
                // Categories are optional; keep the successfully loaded catalog usable.
            }
        }

        $paginator->setPath(route("settings.{$collection}.install"));
        $paginator->appends($request->only(
            'query',
            'authors',
            'tags',
            'category',
            'sale_type',
            'order_key',
            'target'
        ));

        return [
            'paginator' => $paginator,
            'counts' => $counts,
            'categories' => $categories,
            'saleType' => $saleType,
            'orderTypes' => $orderTypes,
            'storeError' => $storeError,
        ];
    }
}
