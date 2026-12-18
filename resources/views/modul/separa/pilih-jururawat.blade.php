<select name="{{ $nama }}" id="{{ $nama }}" class="form-control">
    <option value="">Pilih</option>
    @foreach ($pilihan as $item)
        <option value="{{ $item }}" @selected(data_get($rekod, $kunci) === $item)>{{ $item }}</option>
    @endforeach
</select>
