<?php

namespace App\Orchid\Filters\Product;

use App\Models\ProductCode;
use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Filter;
use Orchid\Screen\Field;
use Orchid\Screen\Fields\Input;

class OzonArticleFilter extends Filter
{
    /**
     * The displayable name of the filter.
     *
     * @return string
     */
    public function name(): string
    {
        return 'Артикул OZON';
    }

    /**
     * The array of matched parameters.
     *
     * @return array|null
     */
    public function parameters(): ?array
    {
        return ['ozon_article'];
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
        $product_id = ProductCode::where('ozon_article', $this->request->get('ozon_article'))->first()?->product_id;
        return $builder->where('id', $product_id);
    }

    /**
     * Get the display fields.
     *
     * @return Field[]
     */
    public function display(): iterable
    {
        return [
            Input::make('ozon_article')
                ->value($this->request->get('ozon_article'))
                ->title($this->name()),
        ];
    }

    public function value(): string
    {
        return $this->name().': '.$this->request->get('ozon_article');
    }
}
