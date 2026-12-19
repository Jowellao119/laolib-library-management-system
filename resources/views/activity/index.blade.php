@extends('layouts.app')

@section('title', 'Activity log')

@section('content')
    <div class="page-head">
        <div>
            <h1>Activity log</h1>
            <p>A record of what staff and admins changed in the library.</p>
        </div>

        <div class="page-actions">
            <a class="btn secondary"
               href="{{ route('activity.export', request()->only(['q', 'type'])) }}">
                Export CSV
            </a>
        </div>
    </div>

    <div class="card flush">
        <form method="GET" action="{{ route('activity.index') }}" class="filters" style="grid-template-columns: 2fr 1fr auto" id="activity-filter-form">
            <div>
                <label class="label" for="q">Search</label>
                <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Search by description or person">
            </div>

            <div>
                <label class="label" for="type">Type</label>
                <select id="type" name="type">
                    <option value="">Everything</option>
                    @foreach (['book' => 'Books', 'category' => 'Categories', 'borrowing' => 'Borrowing & returns', 'member' => 'Members'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filters-actions">
                <button class="btn" type="submit">Apply</button>
                @if (request('q') || request('type'))
                    <a class="btn secondary" href="{{ route('activity.index') }}">Clear</a>
                @endif
            </div>
        </form>

        @if ($logs->isEmpty())
            <x-empty icon="log" :title="request('q') || request('type') ? 'No activity matches your filters' : 'No activity yet'" text="Adding books, lending and returning will be recorded here." />
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>When</th>
                            <th>Who</th>
                            <th>Type</th>
                            <th>What happened</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($logs as $log)
                        @php($tone = match (true) {
                            str_ends_with($log->action, 'deleted') => 'red',
                            in_array($log->action, ['borrowing.created']) => 'amber',
                            in_array($log->action, ['book.created', 'category.created', 'borrowing.returned']) => 'green',
                            default => 'forest'
                        })
                        <tr>
                            <td class="nowrap" title="{{ $log->created_at->format('Y-m-d H:i:s') }}">
                                {{ $log->created_at->format('M j, g:i A') }}
                            </td>
                            <td>{{ $log->user?->name ?? 'Deleted user' }}</td>
                            <td>
                                <x-badge :tone="$tone">
                                    {{ ucfirst(str_replace(['.', '_'], ' ', $log->action)) }}
                                </x-badge>
                            </td>
                            <td>{{ $log->description }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            {{ $logs->links('pagination.lumina') }}
        @endif
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('activity-filter-form');

    if (!form) return;

    const search = form.querySelector('input[name="q"]');
    const type = form.querySelector('select[name="type"]');
    let timer;

    if (search) {
        search.addEventListener('input', function () {
            clearTimeout(timer);

            timer = setTimeout(function () {
                form.requestSubmit();
            }, 3000);
        });
    }

    if (type) {
        type.addEventListener('change', function () {
            form.requestSubmit();
        });
    }
});
</script>
@endpush
