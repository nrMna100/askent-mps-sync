<?php

	namespace App\Orchid\Filters\Product;

	use App\Models\CodeCompare;
    use Illuminate\Database\Eloquent\Builder;
    use Orchid\Filters\Filter;
    use Orchid\Screen\Fields\Input;

    class YandexBarcodeFilter extends Filter
	{
        /**
         * The displayable name of the filter.
         *
         * @return string
         */
        public function name(): string
        {
            return 'Yandex.Market артикул';
        }

        /**
         * The array of matched parameters.
         *
         * @return array
         */
        public function parameters(): array
        {
            return ['yandex_market_barcode'];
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
            $product_id = CodeCompare::where('yandex_market_barcode', $this->request->get('yandex_market_barcode'))->first()?->product_id;
            return $builder->where('id', $product_id);
        }

        /**
         * Get the display fields.
         */
        public function display(): array
        {
            return [
                Input::make('yandex_market_barcode')
                    ->value($this->request->get('yandex_market_barcode'))
                    ->title($this->name()),
            ];
        }

        /**
         * Value to be displayed
         */
        public function value(): string
        {
            return $this->name().': '.$this->request->get('yandex_market_barcode');
        }
	}
