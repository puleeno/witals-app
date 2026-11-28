<div class="admin-card">
    @if($rows === [])
        <p>Chưa có slide nào. <a href="/dashboard/banner-slider/create">Thêm slide đầu tiên</a>.</p>
    @else
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Ảnh</th>
                    <th>Tên</th>
                    <th>Link</th>
                    <th>Thứ tự</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $r)
                    <tr>
                        <td>{{ $r['id_logo'] }}</td>
                        <td>@if(!empty($r['image']))<img src="{{ $r['image'] }}" alt="" style="height:40px"/>@endif</td>
                        <td>{{ $r['name'] ?? '' }}</td>
                        <td>{{ $r['link'] ?? '' }}</td>
                        <td>{{ $r['thu_tu'] ?? 0 }}</td>
                        <td>
                            @if((int)($r['active'] ?? 1) === 1)
                                <span class="badge badge-success">Đang bật</span>
                            @else
                                <span class="badge badge-muted">Tắt</span>
                            @endif
                        </td>
                        <td>
                            <a class="admin-btn admin-btn-primary" href="/dashboard/banner-slider/edit/{{ $r['id_logo'] }}">Sửa slider</a>
                            <form method="post" action="/dashboard/banner-slider/toggle/{{ $r['id_logo'] }}" style="display:inline">
                                <button class="admin-btn" type="submit">{{ (int)($r['active'] ?? 1) === 1 ? 'Tắt' : 'Bật' }}</button>
                            </form>
                            <form method="post" action="/dashboard/banner-slider/delete/{{ $r['id_logo'] }}" style="display:inline" onsubmit="return confirm('Xoá slide này?')">
                                <button class="admin-btn admin-btn-danger" type="submit">Xoá</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>