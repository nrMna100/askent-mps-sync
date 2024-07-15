<?php

	namespace App\Orchid\Filters\Product;

	use App\Models\CodeCompare;
    use Illuminate\Database\Eloquent\Builder;
    use Orchid\Filters\Filter;
    use Orchid\Screen\Fields\Input;

    class YandexSkuFilter extends Filter
	{
        /**
         * The displayable name of the filter.
         *
         * @return string
         */
        public function name(): string
        {
            return 'Yandex.Market sku';
        }

        /**
         * The array of matched parameters.
         *
         * @return array
         */
        public function parameters(): array
        {
            return ['yandex_sku'];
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
            $product_id = CodeCompare::where('yandex_sku', $this->request->get('yandex_sku'))->first()?->product_id;
            return $builder->where('id', $product_id);
        }

        /**
         * Get the display fields.
         */
        public function display(): array
        {
            return [
                Input::make('yandex_sku')
                    ->value($this->request->get('yandex_sku'))
                    ->title($this->name()),
            ];
        }

        /**
         * Value to be displayed
         */
        public function value(): string
        {
            return $this->name().': '.$this->request->get('yandex_sku');
        }
	}
