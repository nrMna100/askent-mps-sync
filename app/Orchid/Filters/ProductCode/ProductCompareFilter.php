<?php

	namespace App\Orchid\Filters\ProductCode;

	use App\Models\Product;
    use Illuminate\Database\Eloquent\Builder;
    use Orchid\Filters\Filter;
    use Orchid\Screen\Fields\Input;
    use Orchid\Screen\Fields\Switcher;

    class ProductCompareFilter extends Filter
	{
        /**
         * The displayable name of the filter.
         *
         * @return string
         */
        public function name(): string
        {
            return 'Не все коды сопоставлены';
        }

        /**
         * The array of matched parameters.
         *
         * @return array
         */
        public function parameters(): array
        {
            return ['compare'];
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
            return $builder->where('ozon_barcode', '=', null)
                ->orWhere('ozon_sku', '=', null)
                ->orWhere('wb_barcode', '=', null)
                ->orWhere('wb_sku', '=', null)
                ->orWhere('yandex_barcode', '=', null)
                ->orWhere('yandex_sku', '=', null);
        }

        /**
         * Get the display fields.
         */
        public function display(): array
        {
            return [
                Switcher::make('compare')
                    ->value($this->request->get('compare'))
                    ->title($this->name())
                    ->sendTrueOrFalse(),
            ];
        }

        /**
         * Value to be displayed
         */
        public function value(): string
        {
            $value = $this->request->get('compare') ? 'Да' : 'Нет';
            return $this->name().': '.$value;
        }
	}
