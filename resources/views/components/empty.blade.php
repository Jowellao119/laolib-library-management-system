@props(['icon' => 'inbox', 'title', 'text' => null])
<div class="empty">
    <div class="ico"><x-icon :name="$icon" /></div>
    <h3>{{ $title }}</h3>
    @if ($text)<p>{{ $text }}</p>@endif
    {{ $slot }}
</div>
