<div class="admin-card">
    @if($rows === [])
        <p>Chưa có slider nào. <a href="/dashboard/banner-slider/create">Thêm slider đầu tiên</a>.</p>
    @else
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên</th>
                    <th>Slug (token nhúng)</th>
                    <th>Slide</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $r)
                    <tr>
                        <td>{{ $r['id'] }}</td>
                        <td>{{ $r['name'] ?? '' }}</td>
                        <td><code>[slider:{{ $r['slug'] ?? '' }}]</code></td>
                        <td>{{ (int)($r['slide_count'] ?? 0) }}</td>
                        <td>
                            @if((int)($r['is_active'] ?? 1) === 1)
                                <span class="badge badge-success">Đang bật</span>
                            @else
                                <span class="badge badge-muted">Tắt</span>
                            @endif
                        </td>
                        <td>
                            <a class="admin-btn admin-btn-primary" href="/dashboard/banner-slider/edit/{{ $r['id'] }}">Sửa slider</a>
                            <form method="post" action="/dashboard/banner-slider/toggle/{{ $r['id'] }}" style="display:inline">
                                <button class="admin-btn" type="submit">{{ (int)($r['is_active'] ?? 1) === 1 ? 'Tắt' : 'Bật' }}</button>
                            </form>
                            <form method="post" action="/dashboard/banner-slider/delete/{{ $r['id'] }}" style="display:inline" onsubmit="return confirm('Xoá slider này?')">
                                <button class="admin-btn admin-btn-danger" type="submit">Xoá</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
