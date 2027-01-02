<?php

namespace App\Services;

use App\Http\Requests\Admin\FilterAssociationsRequest;
use App\Http\Requests\Admin\FilterFarmersRequest;
use App\Http\Requests\Admin\FilterMaterialsRequest;
use App\Http\Requests\Admin\FilterReviewsRequest;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;

/** Carries list filters through detail pages and rebuilds the list URL from validated values only. */
class ListReturn
{
    private const LISTS = [
        'admin.farmers.index' => FilterFarmersRequest::class,
        'admin.associations.index' => FilterAssociationsRequest::class,
        'admin.materials.index' => FilterMaterialsRequest::class,
        'admin.assistance.index' => FilterReviewsRequest::class,
        'admin.applications.index' => FilterReviewsRequest::class,
        'admin.income-loss.index' => FilterReviewsRequest::class,
    ];

    /** Query parameters for a link from a list to one of its records. */
    public static function carry(array $filters, int $page = 1): array
    {
        $state = array_filter($filters, 'filled') + ($page > 1 ? ['page' => $page] : []);

        return $state ? ['return' => $state] : [];
    }

    /** The validated list state sent with the current request, or an empty array. */
    public static function state(string $list): array
    {
        $sent = request()->query('return');
        if (! is_array($sent) || ! $sent) {
            return [];
        }
        $sent = array_filter($sent, fn ($value) => is_string($value) && $value !== '');
        $request = (self::LISTS[$list])::create(route($list), 'GET', $sent);
        $request->setRouteResolver(fn () => Route::getRoutes()->getByName($list));
        $rules = $request->rules() + ['page' => 'nullable|integer|min:1|max:1000000'];
        $validator = Validator::make($sent, $rules);

        return $validator->fails() ? [] : array_filter($validator->validated(), 'filled');
    }

    public static function url(string $list): string
    {
        return route($list, self::state($list));
    }

    /** Keeps the list state when a write redirects back to the record. */
    public static function keep(string $list): array
    {
        $state = self::state($list);

        return $state ? ['return' => $state] : [];
    }
}
