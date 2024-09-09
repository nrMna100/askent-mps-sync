<div class="layout" data-controller="filter">
    <div class="row">
        @foreach($filters as $idx => $filter)
            <div class="col py-2 w-md">
                {!! $filter->render() !!}
            </div>
        @endforeach
    </div>
    <div class="row">
        <div class="col-md-4">
            <button type="submit"
                    form="filters"
                    class="btn btn-sm btn-default">
                {{ __('Apply') }}
            </button>
        </div>
    </div>
</div>
