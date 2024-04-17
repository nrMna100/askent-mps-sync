<?php

	namespace App\Orchid\Filters\Product;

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
            return 'Код';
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
            return $builder->where('sku', $this->request->get('sku'));
        }

        /**
         * Get the display fields.
         */
        public function display(): array
        {
            return [
                Input::make('sku')
                    ->value($this->request->get('sku'))
                    ->title('Код'),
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
