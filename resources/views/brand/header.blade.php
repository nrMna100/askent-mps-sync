@push('head')
    <link
        href="/favicon.ico"
        id="icon"
        rel="icon"
    >
    <title></title>
    @vite(['resources/sass/app.sass'])
    @vite(['resources/js/app.js'])
@endpush

<p class="h2 n-m font-thin v-center">
    <span class="m-l d-none d-sm-block">
        <img src="/logo.svg" alt="Askent">
    </span>
</p>
