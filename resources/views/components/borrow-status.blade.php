@props(['borrowing'])
@php($s = $borrowing->status)
@if ($s === 'returned')
    <x-badge tone="gray">Returned</x-badge>
@elseif ($s === 'overdue')
    <x-badge tone="red">Overdue · {{ $borrowing->daysOverdue() }}d</x-badge>
@else
    <x-badge tone="green">Borrowed</x-badge>
@endif
