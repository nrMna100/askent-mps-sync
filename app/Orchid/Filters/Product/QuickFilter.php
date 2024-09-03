<?php

	namespace App\Orchid\Filters\Product;

	use Illuminate\Database\Eloquent\Builder;
    use Orchid\Filters\Filter;
    use Orchid\Screen\Field;
    use Orchid\Screen\Fields\Input;

    class QuickFilter extends Filter
	{
        /**
         * The displayable name of the filter.
         *
         * @return string
         */
        public function name(): string
        {
            return 'Быстрый поиск';
        }

        /**
         * The array of matched parameters.
         *
         * @return array|null
         */
        public function parameters(): ?array
        {
            return ['quick_search'];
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
            return $builder->where('article', 'LIKE', "%".$this->request->get('quick_search')."%")
                ->orWhere('barcode', 'LIKE', "%".$this->request->get('quick_search')."%");
        }

        /**
         * Get the display fields.
         *
         * @return Field[]
         */
        public function display(): iterable
        {
            return [
                Input::make('quick_search')
                    ->value($this->request->get('quick_search'))
                    ->title($this->name()),
            ];
        }

        public function value(): string
        {
            return $this->name().': '.$this->request->get('quick_search');
        }
	}
