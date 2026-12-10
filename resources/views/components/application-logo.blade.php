<img
    src="{{ asset('images/logonobg.png') }}?v={{ file_exists(public_path('images/logonobg.png')) ? filemtime(public_path('images/logonobg.png')) : time() }}"
    alt="SILADATA"
    {{ $attributes }}
/>

