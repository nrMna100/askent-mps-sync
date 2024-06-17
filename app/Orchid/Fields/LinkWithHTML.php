<?php
declare(strict_types=1);

namespace App\Orchid\Fields;

use Orchid\Screen\Field;

class LinkWithHTML extends Field
{
    /**
     * @var string
     */
    protected $view = 'components.link-with-html';

    protected $attributes = [
        'class' => 'btn btn-link',
        'icon'  => null,
        'href'  => '#!',
        'turbo' => true,
    ];

    /**
     * Attributes available for a particular tag.
     *
     * @var array
     */
    public $inlineAttributes = [
        'autofocus',
        'disabled',
        'tabindex',
        'href',
        'target',
        'title',
        'download',
    ];

    /**
     * Set the link.
     *
     *
     * @return $this
     */
    public function href(string $link = ''): self
    {
        $this->set('href', $link);

        return $this;
    }

    /**
     * @param array $parameters
     * @param bool  $absolute
     *
     * @return $this
     */
    public function route(string $name, $parameters = [], $absolute = true): self
    {
        $route = route($name, $parameters, $absolute);

        return $this->href($route);
    }
}
