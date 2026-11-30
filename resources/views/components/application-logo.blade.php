<img
    src="{{ asset('images/logo-new.png') }}?v={{ file_exists(public_path('images/logo-new.png')) ? filemtime(public_path('images/logo-new.png')) : time() }}"
    alt="SILADATA"
    {{ $attributes }}
/>

