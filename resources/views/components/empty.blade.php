@props(['title', 'icon' => 'inbox'])
<div class="empty"><x-icon :name="$icon"/><h3>{{ $title }}</h3><p>{{ $slot }}</p></div>
