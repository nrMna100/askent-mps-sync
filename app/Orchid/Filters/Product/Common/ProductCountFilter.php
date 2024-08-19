<?php

namespace App\Orchid\Filters\Product\Common;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Filter;
use Orchid\Screen\Fields\Input;

class ProductCountFilter extends Filter
{
    /**
     * The displayable name of the filter.
     *
     * @return string
     */
    public function name(): string
    {
        return 'Кол-во';
    }

    /**
     * The array of matched parameters.
     *
     * @return array
     */
    public function parameters(): array
    {
        return ['count'];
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
        return $builder->whereIn('product_id', Product::where('count', $this->request->get('count'))->pluck('id'));
    }

    /**
     * Get the display fields.
     */
    public function display(): array
    {
        return [
            Input::make('count')
                ->type('number')
                ->value($this->request->get('count'))
                ->title('Кол-во'),
        ];
    }

    /**
     * Value to be displayed
     */
    public function value(): string
    {
        return $this->name().': '.$this->request->get('count');
    }
}
