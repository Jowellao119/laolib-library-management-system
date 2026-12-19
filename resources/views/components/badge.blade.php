@props(['tone' => 'forest'])
<span {{ $attributes->class(['badge', $tone => $tone !== 'forest']) }}>{{ $slot }}</span>
