@foreach($status as $row)
<tr>
    <td>{{ $row['no'] ?? '-' }}</td>
    <td>{{ $row['kpj'] ?? '-' }}</td>
    <td>{{ $row['status'] ?? '-' }}</td>
    <td>{{ $row['nama'] ?? '-' }}</td>
    <td>{{ $row['nik'] ?? '-' }}</td>
    <td>{{ $row['tempat_lahir'] ?? '-' }}</td>
    <td>{{ $row['tgl_lahir'] ?? '-' }}</td>
    <td>{{ $row['email'] ?? '-' }}</td>
    <td>{{ $row['hp'] ?? '-' }}</td>
</tr>
@endforeach
