{{-- SECURITY LAB view (SCL-CFG-05): mimics a web-server autoindex page. --}}
<!DOCTYPE html>
<html>
<head><title>Index of /uploads</title></head>
<body>
<h1>Index of /uploads</h1>
<table>
    <tr><th>Name</th><th>Last modified</th><th>Size</th></tr>
    <tr><th colspan="3"><hr></th></tr>
    <tr><td><a href="/">Parent Directory</a></td><td>&nbsp;</td><td align="right">-</td></tr>
    @foreach ($files as $file)
        <tr>
            <td><a href="{{ url('/uploads/'.$file['name']) }}">{{ $file['name'] }}</a></td>
            <td align="right">{{ $file['modified'] }}</td>
            <td align="right">{{ number_format($file['size'] / 1024, 1) }}K</td>
        </tr>
    @endforeach
    <tr><th colspan="3"><hr></th></tr>
</table>
<address>Apache/2.4.41 (Ubuntu) Server at {{ request()->getHost() }} Port {{ request()->getPort() }}</address>
</body>
</html>
