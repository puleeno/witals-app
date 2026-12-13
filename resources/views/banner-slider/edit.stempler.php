<div class="admin-card">
    <form method="post" action="{{ $isNew ? '/dashboard/banner-slider/store' : '/dashboard/banner-slider/update/'.$id }}">
        <div class="admin-card-body">
            <div class="admin-submit-bar" style="margin-bottom:16px; justify-content:flex-start">
                <button type="submit" class="admin-btn admin-btn-primary">Lưu slider</button>
                <a class="admin-btn admin-btn-ghost" href="/dashboard/banner-slider">Quay lại danh sách</a>
                <span class="admin-field-hint">Dữ liệu lưu vào bảng <code>sliders</code> + <code>slider_slides</code> (1 slide = 1 dòng) — kéo thả / thêm / xoá trong builder rồi bấm Lưu.</span>
            </div>

            <div style="display:flex; gap:16px; flex-wrap:wrap; margin-bottom:16px">
                <div class="admin-field" style="flex:1; min-width:240px">
                    <label>Tên slider</label>
                    <input type="text" name="name" class="admin-input" value="{{ $name }}" placeholder="Ví dụ: Trang chủ" required/>
                </div>
                <div class="admin-field" style="flex:1; min-width:240px">
                    <label>Slug (nhúng vào bài viết: <code>[slider:{{ $slug !== '' ? $slug : 'slug' }}]</code>)</label>
                    <input type="text" name="slug" class="admin-input" value="{{ $slug }}" placeholder="Để trống = tự tạo từ tên"/>
                </div>
            </div>

            <div id="bsBuilder"></div>

            <input type="hidden" name="config" id="bsConfig" value=""/>
            @if($seed !== null)
                <script type="application/json" id="bsSeed">{!! $seed !!}</script>
            @endif
        </div>

        <div class="admin-card-body" style="border-top:1px solid var(--ant-border-secondary)">
            <div class="admin-submit-bar">
                <a class="admin-btn admin-btn-ghost" href="/dashboard/banner-slider">Huỷ</a>
                <button type="submit" class="admin-btn admin-btn-primary">Lưu slider</button>
            </div>
        </div>
    </form>
</div>
