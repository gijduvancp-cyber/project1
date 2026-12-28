@if ($logo = config('storefront.logo'))
<img class="brand-image" src="{{ asset($logo) }}" alt="{{ config('storefront.name') }}">
@else
{{ config('storefront.name') }}
@endif
