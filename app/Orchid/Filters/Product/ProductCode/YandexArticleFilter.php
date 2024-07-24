<?php

	namespace App\Orchid\Filters\Product\ProductCode;

    use Illuminate\Database\Eloquent\Builder;
    use Orchid\Filters\Filter;
    use Orchid\Screen\Field;
    use Orchid\Screen\Fields\Input;

    class YandexArticleFilter extends Filter
	{
        /**
         * The displayable name of the filter.
         *
         * @return string
         */
        public function name(): string
        {
            return 'Артикул YM';
        }

        /**
         * The array of matched parameters.
         *
         * @return array|null
         */
        public function parameters(): ?array
        {
            return ['yandex_article'];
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
            return $builder->where('yandex_article', 'LIKE', "%".$this->request->get('yandex_article')."%");
        }

        /**
         * Get the display fields.
         *
         * @return Field[]
         */
        public function display(): iterable
        {
            return [
                Input::make('yandex_article')
                    ->value($this->request->get('yandex_article'))
                    ->title($this->name()),
            ];
        }

        public function value(): string
        {
            return $this->name().': '.$this->request->get('yandex_article');
        }
	}
