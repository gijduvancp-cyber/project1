@if(request()->is('admin', 'admin/*', 'api/*'))
    @include('errors::minimal', ['code' => 500, 'message' => __('HTTP error')])
@else
    @include('errors.store', ['title' => 'Hozir sahifani yuklab bo‘lmadi'])
@endif
