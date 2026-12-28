@if(request()->is('admin', 'admin/*', 'api/*'))
    @include('errors::minimal', ['code' => 403, 'message' => __('HTTP error')])
@else
    @include('errors.store', ['title' => 'Kirishga ruxsat yo‘q'])
@endif
