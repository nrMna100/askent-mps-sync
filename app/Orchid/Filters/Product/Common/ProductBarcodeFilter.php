<?php

namespace App\Orchid\Filters\Product\Common;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Filter;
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
        return 'Штрихкод';
    }

    /**
     * The array of matched parameters.
     *
     * @return array
     */
    public function parameters(): array
    {
        return ['barcode'];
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
        $product_id = Product::where('barcode', $this->request->get('barcode'))->first()?->id;
        return $builder->where('id', $product_id);
    }

    /**
     * Get the display fields.
     */
    public function display(): array
    {
        return [
            Input::make('barcode')
                ->value($this->request->get('barcode'))
                ->title('Штрихкод'),
        ];
    }

    /**
     * Value to be displayed
     */
    public function value(): string
    {
        return $this->name().': '.$this->request->get('barcode');
    }
}
