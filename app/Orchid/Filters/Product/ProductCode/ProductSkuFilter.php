<?php

namespace App\Orchid\Filters\Product\ProductCode;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Filter;
use Orchid\Screen\Fields\Input;

class ProductSkuFilter extends Filter
{
    /**
     * The displayable name of the filter.
     *
     * @return string
     */
    public function name(): string
    {
        return 'Sku';
    }

    /**
     * The array of matched parameters.
     *
     * @return array
     */
    public function parameters(): array
    {
        return ['sku'];
    }

    /**
     * Apply to a given Eloquent query builder.
     *
     * @param Builder $builder
     *
     * @return Builder
     */
    public function run(Builder $builder): Builder
    {
        $product_id = Product::where('sku', $this->request->get('sku'))->first()?->id;
        return $builder->where('id', $product_id);
    }

    /**
     * Get the display fields.
     */
    public function display(): array
    {
        return [
            Input::make('sku')
                ->value($this->request->get('sku'))
                ->title('Sku'),
        ];
    }

    /**
     * Value to be displayed
     */
    public function value(): string
    {
        return $this->name().': '.$this->request->get('sku');
    }
}
