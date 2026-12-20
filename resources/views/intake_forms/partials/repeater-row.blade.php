<tr>
    @foreach($f['columns'] as $key => $c)
        @php $cv = $row[$key] ?? null; $nm = "f[{$f['name']}][{$i}][{$key}]"; @endphp
        <td>
            @if($c['type'] === 'select')
                <select name="{{ $nm }}" class="form-select form-select-sm">
                    <option value=""></option>
                    @foreach($c['options'] as $o)<option {{ $cv === $o ? 'selected' : '' }}>{{ $o }}</option>@endforeach
                </select>
            @else
                <input type="{{ $c['type'] }}" name="{{ $nm }}" class="form-control form-control-sm" value="{{ $cv }}">
            @endif
        </td>
    @endforeach
    <td class="text-center">
        <button type="button" class="btn btn-sm btn-outline-danger remove-row" title="Remove row"><i class="fa-solid fa-xmark"></i></button>
    </td>
</tr>
