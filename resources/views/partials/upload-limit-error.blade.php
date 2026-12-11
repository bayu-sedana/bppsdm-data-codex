@if(request()->query('upload_error') === 'post_too_large')
    <div class="mt-5 rounded-xl border border-crimson-200 bg-crimson-50 p-4 text-sm leading-6 text-crimson-900" role="alert">
        <p class="font-bold">Berkas tidak terkirim.</p>
        <p class="mt-1">Ukuran berkas melebihi batas unggah {{ \App\Support\UploadLimit::megabytes($limitKey) }} MB. Kompres atau pecah berkasnya, lalu kirim ulang.</p>
    </div>
@endif
