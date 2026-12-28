@if(request()->is('admin', 'admin/*', 'api/*'))
    @include('errors::minimal', ['code' => 404, 'message' => __('HTTP error')])
@else
    @include('errors.store', ['title' => 'Sahifa topilmadi'])
@endif
