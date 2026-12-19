@foreach (['success', 'error'] as $type)
    @if (session($type))
        <div class="flash {{ $type }}" role="{{ $type === 'error' ? 'alert' : 'status' }}">
            <span>{{ session($type) }}</span>
            <button type="button" data-dismiss aria-label="Dismiss">&times;</button>
        </div>
    @endif
@endforeach
