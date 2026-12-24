{{-- Pictures, as many across as fit. --}}
<ul class="gallery">
    @foreach ($images as $image)
        <li><x-coho-image :src="$image" width="320" height="240" fit="fill" /></li>
    @endforeach
</ul>
