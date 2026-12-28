@if(request()->is('admin', 'admin/*', 'api/*'))
    @include('errors::minimal', ['code' => 419, 'message' => __('HTTP error')])
@else
    @include('errors.store', ['title' => 'Seans muddati tugadi'])
@endif
