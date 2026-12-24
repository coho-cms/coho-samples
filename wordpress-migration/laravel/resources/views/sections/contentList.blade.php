{{-- A list that builds itself: the controller read the posts it asks for. --}}
@include('parts.posts', ['list' => $lists[$section->id]])
