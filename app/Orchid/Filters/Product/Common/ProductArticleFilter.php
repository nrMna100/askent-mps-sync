<?php

namespace App\Orchid\Filters\Product\Common;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Filter;
use Orchid\Screen\Fields\Input;

class ProductArticleFilter extends Filter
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
     * @return array
     */
    public function parameters(): array
    {
        return ['article'];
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
        $product_id = Product::where('article', 'LIKE', "%".$this->request->get('article')."%")->first()?->id;
        return $builder->where('product_id', $product_id);
    }

    /**
     * Get the display fields.
     */
    public function display(): array
    {
        return [
            Input::make('article')
                ->value($this->request->get('article'))
                ->title('Артикул'),
        ];
    }

    /**
     * Value to be displayed
     */
    public function value(): string
    {
        return $this->name().': '.$this->request->get('article');
    }
}
