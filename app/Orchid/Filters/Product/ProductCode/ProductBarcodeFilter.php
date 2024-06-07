<?php

namespace App\Orchid\Filters\Product\ProductCode;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Filter;
use Orchid\Screen\Field;
use Orchid\Screen\Fields\Input;

class ProductBarcodeFilter extends Filter
{
    /**
     * The displayable name of the filter.
     *
     * @return string
     */
    public function name(): string
    {
        return 'Артикул';
    }

    /**
     * The array of matched parameters.
     *
     * @return array|null
     */
    public function parameters(): ?array
    {
        return ['product_barcode'];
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
        return $builder->where('product_barcode', 'LIKE', "%".$this->request->get('product_barcode')."%");
    }

    /**
     * Get the display fields.
     *
     * @return Field[]
     */
    public function display(): iterable
    {
        return [
            Input::make('product_barcode')
                ->value($this->request->get('product_barcode'))
                ->title($this->name()),
        ];
    }

    public function value(): string
    {
        return $this->name().': '.$this->request->get('product_barcode');
    }
}
