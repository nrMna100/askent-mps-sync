<?php

namespace App\Orchid\Filters\Product\ProductCode;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Filter;
use Orchid\Screen\Field;
use Orchid\Screen\Fields\Input;

class OzonIdFilter extends Filter
{
    /**
     * The displayable name of the filter.
     *
     * @return string
     */
    public function name(): string
    {
        return 'ID OZON';
    }

    /**
     * The array of matched parameters.
     *
     * @return array|null
     */
    public function parameters(): ?array
    {
        return ['ozon_id'];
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
        return $builder->where('ozon_id', 'LIKE', "%".$this->request->get('ozon_id')."%");
    }

    /**
     * Get the display fields.
     *
     * @return Field[]
     */
    public function display(): iterable
    {
        return [
            Input::make('ozon_id')
                ->value($this->request->get('ozon_id'))
                ->title($this->name()),
        ];
    }

    public function value(): string
    {
        return $this->name().': '.$this->request->get('ozon_id');
    }
}
