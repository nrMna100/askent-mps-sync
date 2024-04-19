<?php

	namespace App\Orchid\Filters\Product;

	use App\Models\CodeCompare;
    use Illuminate\Database\Eloquent\Builder;
    use Orchid\Filters\Filter;
    use Orchid\Screen\Fields\Input;

    class OzonSkuFilter extends Filter
	{
        /**
         * The displayable name of the filter.
         *
         * @return string
         */
        public function name(): string
        {
            return 'Ozon код';
        }

        /**
         * The array of matched parameters.
         *
         * @return array
         */
        public function parameters(): array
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
            $product_id = CodeCompare::where('ozon_sku', $this->request->get('ozon_sku'))->first()?->product_id;
            return $builder->where('id', $product_id);
        }

        /**
         * Get the display fields.
         */
        public function display(): array
        {
            return [
                Input::make('ozon_sku')
                    ->value($this->request->get('ozon_sku'))
                    ->title('Ozon код'),
            ];
        }

        /**
         * Value to be displayed
         */
        public function value(): string
        {
            return $this->name().': '.$this->request->get('ozon_sku');
        }
	}
