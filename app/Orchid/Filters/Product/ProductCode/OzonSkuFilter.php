<?php

namespace App\Orchid\Filters\Product\ProductCode;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Filter;
use Orchid\Screen\Field;
use Orchid\Screen\Fields\Input;

class OzonSkuFilter extends Filter
{
    /**
     * The array of matched parameters.
     *
     * @return array|null
     */
    public function parameters(): ?array
    {
        return ['ozon_sku'];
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
        return $builder->where('ozon_sku', 'LIKE', "%" . $this->request->get('ozon_sku') . "%");
    }

    /**
     * Get the display fields.
     *
     * @return Field[]
     */
    public function display(): iterable
    {
        return [
            Input::make('ozon_sku')
                ->value($this->request->get('ozon_sku'))
                ->title($this->name()),
        ];
    }

    public function value(): string
    {
        return $this->name() . ': ' . $this->request->get('ozon_sku');
    }

    /**
     * The displayable name of the filter.
     *
     * @return string
     */
    public function name(): string
    {
        return 'SKU OZON';
    }
}
