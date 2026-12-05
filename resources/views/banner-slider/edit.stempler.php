<div class="admin-card">
    <form method="post" action="{{ $isNew ? '/dashboard/banner-slider/store' : '/dashboard/banner-slider/update/'.$id }}">
        <div class="admin-card-body">
            <div class="admin-submit-bar" style="margin-bottom:16px; justify-content:flex-start">
                <button type="submit" class="admin-btn admin-btn-primary">Lưu slider</button>
                <a class="admin-btn admin-btn-ghost" href="/dashboard/banner-slider">Quay lại danh sách</a>
                <span class="admin-field-hint">Dữ liệu lưu vào bảng <code>logo</code> (1 slide = 1 dòng) — kéo thả / thêm / xoá trong builder rồi bấm Lưu.</span>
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
