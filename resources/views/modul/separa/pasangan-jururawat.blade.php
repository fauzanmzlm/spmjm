<dl class="row mb-0">
    @foreach ($pasangan as $label => $nilai)
        <dt class="col-sm-5 text-muted font-weight-normal">{{ $label }}</dt>
        <dd class="col-sm-7">{{ $nilai }}</dd>
    @endforeach
</dl>
