@extends('layouts.admin')

@section('title', 'Kho bài tập / câu hỏi và đề')
@section('page-title', 'Kho bài tập / câu hỏi và đề')

@section('content')
    @php
        $tab = $tab ?? 'questions';
        $tabs = $tabs ?? [];
        $rows = $rows ?? [];
        $documents = $documents ?? [];
        $tags = $tags ?? [];
        $total = $total ?? count($rows);
        // SỬA 7/10 — phân trang tab Câu hỏi, xem ContentService::indexData().
        $pagination = $pagination ?? null;
        // SỬA 8/9 (3) ("phân loại kho câu hỏi theo môn") — dữ liệu bộ lọc chỉ có ở tab Câu hỏi,
        // xem ContentService::indexData().
        $isQuestions = $tab === 'questions';
        $filters = $filters ?? [];
        $subjectOptions = $subjectOptions ?? [];
        $gradeOptions = $gradeOptions ?? [];
        $questionTypeOptions = $questionTypeOptions ?? [];
        $statusOptions = $statusOptions ?? [];
        $difficultyOptions = $difficultyOptions ?? [];
        // SỬA 4/10 — ô lọc "Dùng trong đề" (xem ContentService::indexData()).
        $inExamOptions = $inExamOptions ?? [];
        $subjectCounts = $subjectCounts ?? [];
        // SỬA 30/9 — dải TAB theo dạng câu + ô lọc Chuyên đề (xem ContentService::indexData()).
        $typeCounts = $typeCounts ?? [];
        $tagOptions = $tagOptions ?? [];
        // SỬA 7/10 — in_exam giờ là TAB (luôn có giá trị) nên không tính là "đang lọc".
        $hasActiveFilter = collect($filters)->except('in_exam')->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();

        // Dựng link cho các chip/tab mà GIỮ NGUYÊN những bộ lọc đang bật — trước đây mỗi chip tự
        // liệt kê tay từng khoá, thêm 1 bộ lọc mới là phải sửa 3 chỗ và rất dễ sót (chip Môn từng
        // làm mất bộ lọc Độ khó theo kiểu đó).
        $filterLink = function (array $override = []) use ($filters) {
            $query = array_merge([
                'tab' => 'questions',
                'in_exam' => $filters['in_exam'] ?? 'used',
                'subject' => $filters['subject'] ?? null,
                'grade' => $filters['grade'] ?? null,
                'type' => $filters['type'] ?? null,
                'status' => $filters['status'] ?? null,
                'difficulty' => $filters['difficulty'] ?? null,
                // SỬA 1/10 — 2 bộ lọc mới PHẢI có ở đây, nếu không bấm chip Môn/dải tab Dạng câu
                // là mất lọc Tỉnh thành/Năm đang bật (đúng lỗi đã ghi trong ghi chú ngay trên).
                'province' => $filters['province'] ?? null,
                'exam_year' => $filters['exam_year'] ?? null,
                'io' => $filters['io'] ?? null,
                'tag' => $filters['tag'] ?? null,
                'q' => $filters['q'] ?? null,
            ], $override);

            return route('admin.content.index', array_filter($query, fn ($v) => $v !== null && $v !== ''));
        };

        // SỬA 8/10 — chỉ là chữ/màu hiển thị: tông huy hiệu -> lớp kiểu, và nhãn tab đang mở cho dòng "n kết quả".
        $badgeOf = fn ($tone) => match ($tone) {
            'success' => 'acx-badge--ok',
            'warning' => 'acx-badge--warn',
            'danger', 'error' => 'acx-badge--off',
            'info' => 'acx-badge--info',
            default => '',
        };
        $activeTabLabel = collect($tabs)->first(fn ($t) => $t['active'] ?? false)['label'] ?? '';
        $resultTotal = $isQuestions ? ($pagination['total'] ?? $total) : $total;
    @endphp

    {{--
      SỬA 8/10 (khách: "cập nhật UI màn Kho bài tập / câu hỏi và đề theo source mới, logic giữ nguyên") — dựng
      lại theo AdminContentWorkspace.jsx: dải tab nhóm có số đếm, khung tìm/lọc, dòng "n kết quả", bảng
      "Nội dung/Nguồn · Phân loại · Độ khó · Trạng thái · Thao tác" (gộp các cột cũ vào cùng ô, KHÔNG bỏ dữ
      liệu nào), phân trang. Dữ liệu từ ContentService::indexData(), bộ lọc/route/nút Sửa-Xem-Xoá-Duyệt,
      nút "Đưa lên trước" và script lưu thứ tự GIỮ NGUYÊN. Khách yêu cầu thêm: tab nào quá 10 mục cũng phân
      trang (tab Câu hỏi: phân trang máy chủ như cũ; Đề thi / Tag-Chuyên đề / Chờ rà soát: chia trang ngay
      trên các dòng đã có).
    --}}
    @include('partials.admin-content-ui')

    <x-ws.page-header title="Kho bài tập / câu hỏi và đề" icon="library" eyebrow="Quản trị & biên soạn" subtitle="Quản lý câu hỏi và đề — sửa là cập nhật trực tiếp.">
        <x-slot:actions>
            @if ($tab === 'questions')
                <a href="{{ route('admin.content.questions.create') }}" class="inline-flex min-h-10 shrink-0 items-center justify-center gap-1.5 rounded-xl bg-white px-4 py-2 text-xs font-bold text-blue-700 shadow-sm transition-colors hover:bg-sky-50">+ Tạo câu hỏi</a>
            @elseif ($tab === 'assessments')
                <a href="{{ route('admin.content.assessments.create') }}" class="inline-flex min-h-10 shrink-0 items-center justify-center gap-1.5 rounded-xl bg-white px-4 py-2 text-xs font-bold text-blue-700 shadow-sm transition-colors hover:bg-sky-50">+ Tạo đề/bộ bài</a>
                {{-- SỬA 19/8 (Giai đoạn 3 — "Bộ đề"): tạo nhiều đề PDF cùng lúc, khác hẳn nút
                     "+ Tạo đề/bộ bài" ở trên (tạo TỪNG đề trống 1 lần). --}}
                {{-- <a href="{{ route('admin.content.assessments.bulk.create') }}" class="inline-flex min-h-10 shrink-0 items-center justify-center gap-1.5 rounded-xl border border-white/35 bg-white/10 px-4 py-2 text-xs font-bold text-white backdrop-blur-sm transition-colors hover:bg-white/20">+ Tải bộ đề (nhiều đề PDF)</a> --}}
            @endif
            {{-- <a href="{{ route('admin.content.questions.import') }}" class="inline-flex min-h-10 shrink-0 items-center justify-center gap-1.5 rounded-xl border border-white/35 bg-white/10 px-4 py-2 text-xs font-bold text-white backdrop-blur-sm transition-colors hover:bg-white/20">+ Nhập đề (Word/PDF/OCR)</a> --}}
        </x-slot:actions>
    </x-ws.page-header>

    @if (session('status') === 'assessments-bulk-created')
        @include('partials.toast-flash', ['type' => 'success', 'message' => 'Đã tạo '.session('bulkCreatedCount').' đề PDF — vào từng đề để nhập đáp án.'])
    @elseif (session('status') === 'materials-bulk-imported')
        @include('partials.toast-flash', ['type' => 'success', 'message' => 'Đã tải lên '.session('bulkCreatedCount').' bài — vào từng bài nếu cần sửa tên/mã/PDF.'])
    @elseif (session('status') === 'assessment-promoted-shared')
        @include('partials.toast-flash', ['type' => 'success', 'message' => 'Đã đưa đề vào Kho chung.'])
    @elseif (session('status') === 'tag-created')
        @include('partials.toast-flash', ['type' => 'success', 'message' => 'Đã tạo tag mới.'])
    @elseif (session('status') === 'tag-updated')
        @include('partials.toast-flash', ['type' => 'success', 'message' => 'Đã đổi tên tag.'])
    @elseif (session('status') === 'tag-deleted')
        @include('partials.toast-flash', ['type' => 'success', 'message' => 'Đã xoá tag.'])
    @elseif (session('status') === 'material-deleted')
        @include('partials.toast-flash', ['type' => 'success', 'message' => 'Đã xoá học liệu cùng bài con và file PDF liên quan.'])
    {{-- SỬA 4/10 — 2 trạng thái mới của nút Xoá. Phải đặt TRƯỚC nhánh session('status') chung ở
         dưới, nếu không chúng rơi vào đó và hiện câu "Đã cập nhật nội dung" chẳng ăn nhập gì.
         Lý do bị TỪ CHỐI (đã có người làm bài / đang nằm trong đề) đi theo đường $errors và đã
         được khối báo lỗi ngay bên dưới hiện ra. --}}
    {{-- SỬA 16/10 (khách: "lưu xong phải có thông báo thành công") — lưu câu hỏi / lưu & phát hành câu nhập từ ZIP. --}}
    @elseif (in_array(session('status'), ['question-updated', 'question-saved-published'], true))
        @include('partials.toast-flash', ['type' => 'success', 'message' => session('statusMessage', 'Đã lưu câu hỏi.')])
    @elseif (session('status') === 'question-saved-not-published')
        @include('partials.toast-flash', ['type' => 'error', 'message' => session('statusMessage')])
    @elseif (session('status') === 'question-deleted' || session('status') === 'assessment-deleted')
        @include('partials.toast-flash', ['type' => 'success', 'message' => session('statusMessage', 'Đã xoá.')])
    @elseif (session('status'))
        @include('partials.toast-flash', ['type' => 'success', 'message' => 'Đã cập nhật nội dung.'])
    @endif
    @if ($errors->any())
        @include('partials.toast-flash', ['type' => 'error', 'message' => implode(' ', $errors->all())])
    @endif

    {{-- SỬA 28/11 (khách: "chia bố cục thanh tab cho đẹp") — 6 tab chia đều 1 hàng, chữ không xuống dòng, số đếm gọn;
         màn hẹp tự chia 3 cột / 2 cột. --}}
    <style>
        nav.apx-tabs.akt { display: grid !important; grid-template-columns: repeat({{ max(1, count($tabs)) }}, minmax(0, 1fr)); gap: 6px; padding: 6px; }
        nav.apx-tabs.akt .apx-tab { display: flex; min-width: 0; align-items: center; justify-content: center; gap: 8px; padding: 0 12px; min-height: 48px; white-space: nowrap; font-size: 14px; }
        nav.apx-tabs.akt .apx-tab > span { flex-shrink: 0; min-width: 28px; padding: 2px 8px; border-radius: 999px; font-size: 12px; text-align: center; }
        @media (max-width: 1280px) { nav.apx-tabs.akt .apx-tab { font-size: 13px; padding: 0 8px; gap: 6px; } }
        @media (max-width: 1024px) { nav.apx-tabs.akt { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (max-width: 560px) { nav.apx-tabs.akt { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    </style>
    <nav class="apx-tabs akt" aria-label="Nhóm nội dung">
        @foreach ($tabs as $t)
            <a href="{{ $t['href'] }}" class="apx-tab {{ ($t['active'] ?? false) ? 'is-on' : '' }}" @if ($t['active'] ?? false) aria-current="page" @endif>{{ $t['label'] }}@isset($t['count'])<span>{{ $t['count'] }}</span>@endisset</a>
        @endforeach
    </nav>

    {{-- SỬA 27/10 (khách: "thêm tìm kiếm theo tên đề thi") — ô tìm của tab Đề thi (lọc ở ContentService::indexData()). --}}
    @if ($tab === 'assessments')
        <section class="acx-panel" style="margin-top:16px" aria-label="Tìm đề thi">
            <div class="akx-pad">
                <form method="GET" action="{{ route('admin.content.index') }}" class="akx-form">
                    <input type="hidden" name="tab" value="assessments">
                    <input type="hidden" name="exam_kind" value="{{ $filters['exam_kind'] ?? 'coding' }}">{{-- SỬA 28/11 --}}
                    <div class="akx-grow">
                        <label class="akx-lbl" for="filter-assess-q">Tìm theo tên đề thi</label>
                        <div class="acx-search">
                            <x-lucide name="search" />
                            <input id="filter-assess-q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="100"
                                   placeholder="Ví dụ: Hưng Yên, HSG, khảo sát tin 9…" class="admin-input">
                        </div>
                    </div>
                    <button type="submit" class="acx-btn acx-btn--primary">Tìm</button>
                    @if (($filters['q'] ?? '') !== '')
                        <a href="{{ route('admin.content.index', ['tab' => 'assessments', 'exam_kind' => $filters['exam_kind'] ?? 'coding']) }}" class="acx-btn">Xoá tìm</a>
                    @endif
                </form>
            </div>
        </section>
    @endif

    @if ($isQuestions)

    {{-- SỬA 19/11 — giao diện mới khu lọc (#akx-filters) + hiệu ứng tải AJAX. --}}
    <style>
        .akf { overflow: visible; }
        .akf-head { display: flex; align-items: center; gap: 10px; padding: 14px 20px; border-bottom: 1px solid #EEF3F8; }
        .akf-title { display: inline-flex; align-items: center; gap: 8px; font-size: 15px; font-weight: 800; color: #0F2B4D; }
        .akf-title svg { width: 18px; height: 18px; padding: 6px; box-sizing: content-box; border-radius: 10px; background: #EFF6FF; color: #2563EB; }
        .akf-count { padding: 3px 10px; border-radius: 999px; background: #2563EB; color: #fff; font-size: 11px; font-weight: 800; }
        .akf-spacer { flex: 1; }
        .akf-reset { display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border: 1px solid #FECACA; border-radius: 10px; background: #FFF5F5; color: #DC2626; font-size: 12px; font-weight: 700; text-decoration: none; transition: background .15s; }
        .akf-reset:hover { background: #FEE2E2; text-decoration: none; }
        .akf-reset svg { width: 14px; height: 14px; }
        .akf-loading { display: none; width: 18px; height: 18px; }
        .akx-busy .akf-loading { display: inline-block; }
        .akf-loading span { display: block; width: 100%; height: 100%; border: 2.5px solid #BFDBFE; border-top-color: #2563EB; border-radius: 999px; animation: akfSpin .7s linear infinite; }
        @keyframes akfSpin { to { transform: rotate(360deg); } }
        #akx-filters .akx-pad { padding: 14px 20px; }
        #akx-filters .akx-chips { gap: 8px; }
        #akx-filters .akx-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; align-items: end; }
        #akx-filters .akx-form > div { min-width: 0 !important; }
        #akx-filters .akx-form label, #akx-filters .akx-form .akx-lbl { display: block; margin: 0 0 6px; font-size: 11px !important; font-weight: 800 !important; letter-spacing: .05em; text-transform: uppercase; color: #64809B !important; }
        #akx-filters select { min-height: 44px; height: 44px; border-radius: 12px; border-color: #DCEBF5; font-size: 13px; font-weight: 500; color: #334155; background-color: #fff; }
        #akx-filters select:hover { border-color: #B9D3E6; }
        #akx-filters .akx-grow { grid-column: 1 / -1; }
        #akx-filters .acx-search { position: relative; }
        #akx-filters .acx-search input { height: 48px; border-radius: 14px !important; border: 1px solid #DCEBF5 !important; background: #F8FBFE; font-size: 14px; transition: border-color .15s, box-shadow .15s, background .15s; }
        #akx-filters .acx-search input:focus { background: #fff; border-color: #2563EB !important; box-shadow: 0 0 0 4px rgba(37,99,235,.1); outline: 0; }
        .akf-hidden-submit { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); border: 0; padding: 0; }
        #akx-results { transition: opacity .15s; }
        .akx-busy #akx-results { opacity: .45; pointer-events: none; }
        .akx-topbar { position: fixed; left: 0; top: 0; z-index: 90; height: 3px; width: 0; background: linear-gradient(90deg, #60A5FA, #2563EB); box-shadow: 0 0 8px rgba(37,99,235,.5); transition: width .3s ease, opacity .3s; opacity: 0; }
        .akx-busy .akx-topbar { width: 75%; opacity: 1; transition: width 2s cubic-bezier(.1,.7,.3,1); }
        @media (max-width: 640px) { #akx-filters .akx-form { grid-template-columns: 1fr 1fr; } .akf-head { padding: 12px 14px; } }
    </style>
    <div class="akx-topbar" aria-hidden="true"></div>
        {{-- SỬA 19/11 (khách: "lọc theo ajax hết nha, thiết kế lại khu lọc cho đẹp") — khu lọc #akx-filters + kết quả #akx-results
             tải lại bằng AJAX (script cuối trang), không tải lại cả trang. --}}
        <section class="acx-panel akf" id="akx-filters" style="margin-top:16px" aria-label="Bộ lọc câu hỏi">
            <div class="akf-head" data-akx-swap="head">
                <span class="akf-title"><x-lucide name="filter" />Bộ lọc</span>
                @php
                    $akfActive = collect($filters)->except(['in_exam', 'type', 'subject'])->filter(fn ($v) => $v !== null && $v !== '')->count();
                @endphp
                @if ($akfActive > 0)
                    <span class="akf-count">{{ $akfActive }} đang bật</span>
                @endif
                <span class="akf-spacer"></span>
                <span class="akf-loading" aria-hidden="true"><span></span></span>
                @if ($hasActiveFilter)
                    <a href="{{ route('admin.content.index', ['tab' => 'questions', 'in_exam' => $filters['in_exam'] ?? 'used']) }}" class="akf-reset"><x-lucide name="rotate-ccw" />Xoá lọc</a>
                @endif
            </div>
            {{-- Hàng chip: nhìn phát biết kho đang có bao nhiêu câu mỗi môn, bấm 1 phát lọc luôn. --}}
            <div class="akx-pad" data-akx-swap="subjects">
                <div class="akx-chips">
                    <a href="{{ $filterLink(['subject' => null]) }}" class="akx-chip {{ ! ($filters['subject'] ?? null) ? 'is-on' : '' }}">Tất cả môn</a>
                    @foreach ($subjectOptions as $code => $label)
                        @php $count = $subjectCounts[$code] ?? 0; @endphp
                        @if ($count > 0 || ($filters['subject'] ?? null) === $code)
                            <a href="{{ $filterLink(['subject' => $code]) }}" class="akx-chip {{ ($filters['subject'] ?? null) === $code ? 'is-on' : '' }}">{{ $label }} <small>({{ $count }})</small></a>
                        @endif
                    @endforeach
                    @if (($subjectCounts[''] ?? 0) > 0 || ($filters['subject'] ?? null) === 'none')
                        {{-- Nhóm "Chưa phân loại" (subject IS NULL) — chỗ để dọn dần câu cũ, xem lệnh
                             `php artisan questions:backfill-subject --all`. --}}
                        <a href="{{ $filterLink(['subject' => 'none']) }}" class="akx-chip akx-chip--warn {{ ($filters['subject'] ?? null) === 'none' ? 'is-on' : '' }}">Chưa phân loại <small>({{ $subjectCounts[''] ?? 0 }})</small></a>
                    @endif
                </div>
            </div>

            {{-- SỬA 30/9 (khách: "dạng câu ở dưới làm tab phân chia dạng câu") — dạng câu giờ là
                 TAB, không còn là 1 ô chọn trong hàng bộ lọc. Mỗi tab in luôn số câu của dạng đó
                 để nhìn phát biết kho đang nặng dạng nào. --}}
            <div class="akx-pad" data-akx-swap="types">
                <div class="akx-chips">
                    {{-- SỬA 3/11 (khách: "bỏ Trắc nghiệm / Điền khuyết / Nhiều phần, để 1 tab Phổ thông") — chỉ còn Lập trình và Phổ thông
                         (Phổ thông = mọi dạng không phải lập trình + các "Bài phổ thông", mỗi bài tính 1). --}}
                    @php
                        // SỬA 3/11 (tốc độ) — chỉ dựng danh sách "Bài phổ thông" khi đang lọc Phổ thông; số trên chip lấy $generalSetCount (đã đếm sẵn).
                        $akxGsb = (($filters['in_exam'] ?? 'unused') === 'unused' && ($filters['type'] ?? null) === 'general') ? app(\App\Services\GeneralSetBankService::class)->rows(null, $filters['q'] ?? null, $filters['tag'] ?? null) : []; // SỬA 11/11 — lọc Bài phổ thông theo chuyên đề
                        $akxCoding = (int) ($typeCounts['coding'] ?? 0);
                        $akxGsTotal = (int) ($generalSetCount ?? count($akxGsb)); // SỬA 3/11 — tổng bài phổ thông (không phụ thuộc ô tìm)
                        $akxGeneral = array_sum($typeCounts) - $akxCoding + $akxGsTotal;
                    @endphp
                    <a href="{{ $filterLink(['type' => null]) }}" class="akx-chip akx-chip--type {{ ! ($filters['type'] ?? null) ? 'is-on' : '' }}">Tất cả dạng <small>({{ array_sum($typeCounts) + $akxGsTotal }})</small></a>
                    <a href="{{ $filterLink(['type' => 'coding']) }}" class="akx-chip akx-chip--type {{ ($filters['type'] ?? null) === 'coding' ? 'is-on' : '' }}">{{ $questionTypeOptions['coding'] ?? 'Lập trình' }} <small>({{ $akxCoding }})</small></a>
                    <a href="{{ $filterLink(['type' => 'general']) }}" class="akx-chip akx-chip--type {{ ($filters['type'] ?? null) === 'general' ? 'is-on' : '' }}">Phổ thông <small>({{ $akxGeneral }})</small></a>
                </div>
            </div>

            <div class="akx-pad">
                <form method="GET" action="{{ route('admin.content.index') }}" class="akx-form">
                    <input type="hidden" name="tab" value="questions">
                    {{-- SỬA 7/10 (khách: bỏ ô Môn học / Trạng thái / Độ khó / Chuyên đề / Dùng trong đề) —
                         Môn vẫn lọc bằng hàng chip phía trên, nên gửi kèm giá trị đang chọn để bấm "Lọc" không làm mất. --}}
                    <input type="hidden" name="subject" value="{{ $filters['subject'] ?? '' }}">
                    <input type="hidden" name="in_exam" value="{{ $filters['in_exam'] ?? 'used' }}">
                    <div class="min-w-[120px]">
                        <label class="akx-lbl" for="filter-grade">Khối lớp</label>
                        <x-ws.select id="filter-grade" name="grade">
                            <option value="">Tất cả khối</option>
                            @foreach ($gradeOptions as $g)
                                <option value="{{ $g }}" @selected((string) ($filters['grade'] ?? '') === (string) $g)>Lớp {{ $g }}</option>
                            @endforeach
                            <option value="none" @selected(($filters['grade'] ?? null) === 'none')>Chưa gán khối</option>
                        </x-ws.select>
                    </div>
                    {{-- SỬA 11/11 (khách: "Bài chung trong admin và giáo viên cho thêm lọc theo tag chuyên đề nữa, thêm 1 cái lọc")
                         — ô lọc Chuyên đề (tag) quay lại hàng bộ lọc. Lọc chạy ở QuestionRepository::applyQuestionBankFilters()
                         bằng whereHas trên quan hệ nhiều-nhiều question_tag (KHÔNG join tay, tránh nhân đôi dòng khi 1 câu mang
                         nhiều tag); 'none' = câu CHƯA gắn chuyên đề nào, để dò ra mà gắn dần. --}}
                    {{-- SỬA 19/11 (khách: "chỗ lọc theo chuyên đề với bấm vào chi tiết chuyên đề lọc như trang luyện tập public") —
                         ô chọn NHIỀU chuyên đề có tìm (không dấu), giống trang Luyện tập; chỉ khớp TAG CHÍNH của câu
                         (QuestionRepository::applyQuestionBankFilters). Gửi lên vẫn là tag=3,7 (hoặc 'none'); đóng ô là tự lọc. --}}
                    @php
                        $aksSel = array_values(array_filter(explode(',', (string) ($filters['tag'] ?? '')), fn ($v) => $v !== ''));
                        $aksOpts = collect($tagOptions)->map(fn ($name, $id) => ['id' => (string) $id, 'name' => (string) $name])->values()->all();
                    @endphp
                    <div class="aks-wrap" x-data="{
                            opts: @js($aksOpts),
                            sel: @js($aksSel),
                            open: false, q: '', pos: '', form: null, t: null,
                            init() { this.form = this.$el.closest('form'); },
                            sync() { clearTimeout(this.t); this.t = setTimeout(() => { const f = this.form; if (!f) return; if (f.requestSubmit) f.requestSubmit(); else f.submit(); }, 250); },
                            norm(v) { return String(v || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd').trim(); },
                            get shown() { const q = this.norm(this.q); return this.opts.filter((o) => !q || this.norm(o.name).includes(q)); },
                            get chosen() { return this.sel.filter((v) => v !== 'none').map((v) => this.opts.find((o) => o.id === v)).filter(Boolean); },
                            has(id) { return this.sel.includes(String(id)); },
                            toggle(id) { id = String(id); const on = this.has(id); this.sel = this.sel.filter((v) => v !== 'none' && v !== id); if (!on) this.sel.push(id); this.sync(); },
                            toggleNone() { this.sel = this.has('none') ? [] : ['none']; this.sync(); },
                            pickAll() { this.sel = [...new Set([...this.sel.filter((v) => v !== 'none'), ...this.shown.map((o) => o.id)])]; this.sync(); },
                            clearAll() { this.sel = []; this.sync(); },
                            place() { const r = this.$refs.btn.getBoundingClientRect(); const w = Math.min(Math.max(r.width, 380), window.innerWidth - 16); const left = Math.max(8, Math.min(r.left, window.innerWidth - w - 8)); this.pos = 'left:' + left + 'px;top:' + (r.bottom + 6) + 'px;width:' + w + 'px'; },
                            toggleOpen() { if (this.open) { this.close(); return; } this.place(); this.open = true; this.$nextTick(() => this.$refs.q && this.$refs.q.focus()); },
                            close() { if (!this.open) return; this.open = false; this.q = ''; },
                         }"
                         @resize.window="open && place()" @scroll.window="open && place()">
                        <label class="akx-lbl">Chuyên đề</label>
                        <input type="hidden" name="tag" :value="sel.join(',')" value="{{ implode(',', $aksSel) }}">
                        <button type="button" x-ref="btn" class="aks-trigger" :class="{ 'is-open': open }" @click="toggleOpen()" aria-haspopup="listbox" :aria-expanded="open ? 'true' : 'false'">
                            <span class="aks-values">
                                <span class="aks-ph" x-show="!sel.length">Tất cả chuyên đề</span>
                                <span class="aks-ph" x-show="has('none')" x-cloak>Chưa gắn chuyên đề</span>
                                <template x-for="o in chosen.slice(0, 1)" :key="'c' + o.id">
                                    <span class="aks-chip"><span class="aks-chip-t" x-text="o.name"></span><span class="aks-chip-x" role="button" title="Bỏ chọn" @click.stop="toggle(o.id)">×</span></span>
                                </template>
                                <span class="aks-more" x-show="chosen.length > 1" x-text="'+' + (chosen.length - 1)" x-cloak></span>
                            </span>
                            <svg class="aks-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <template x-teleport="body">
                            <div class="aks-panel" x-show="open" x-cloak :style="pos" @click.outside="if (!$refs.btn.contains($event.target)) close()">
                                <div class="aks-search">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                                    <input type="text" x-ref="q" x-model="q" placeholder="Tìm chuyên đề…" autocomplete="off" @keydown.enter.prevent="shown[0] && toggle(shown[0].id)" @keydown.escape="close()">
                                </div>
                                <div class="aks-bar">
                                    <span><b x-text="shown.length"></b> chuyên đề</span>
                                    <span>
                                        <button type="button" @click="pickAll()" :disabled="!shown.length">Chọn tất cả</button>
                                        <button type="button" @click="clearAll()" :disabled="!sel.length">Bỏ chọn</button>
                                    </span>
                                </div>
                                <ul class="aks-list" role="listbox" aria-multiselectable="true">
                                    <template x-for="o in shown" :key="'o' + o.id">
                                        <li><button type="button" class="aks-opt" :class="{ 'is-on': has(o.id) }" @click="toggle(o.id)">
                                            <span class="aks-check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
                                            <span class="aks-name" x-text="o.name"></span>
                                        </button></li>
                                    </template>
                                </ul>
                                <p class="aks-empty" x-show="!shown.length">Không có chuyên đề nào khớp.</p>
                                <div class="aks-foot">
                                    <button type="button" class="aks-none" :class="{ 'is-on': has('none') }" @click="toggleNone()">Chưa gắn chuyên đề</button>
                                    <button type="button" class="aks-done" @click="close()">Đóng</button>
                                </div>
                            </div>
                        </template>
                    </div>
                    <style>
                        .aks-wrap { min-width: 0; }
                        .aks-trigger { display: flex; width: 100%; min-height: 44px; align-items: center; gap: 8px; padding: 4px 10px 4px 12px; border: 1px solid #DCEBF5; border-radius: 12px; background: #fff; text-align: left; cursor: pointer; transition: border-color .15s, box-shadow .15s; }
                        .aks-trigger:hover { border-color: #B9D3E6; }
                        .aks-trigger.is-open { border-color: #2563EB; box-shadow: 0 0 0 4px rgba(37,99,235,.1); }
                        .aks-values { display: flex; flex: 1; min-width: 0; align-items: center; gap: 5px; overflow: hidden; }
                        .aks-ph { font-size: 13px; font-weight: 500; color: #334155; white-space: nowrap; }
                        .aks-chip { display: inline-flex; min-width: 0; max-width: 100%; align-items: center; gap: 3px; padding: 3px 4px 3px 9px; border-radius: 999px; background: #1E3A8A; color: #fff; font-size: 12px; font-weight: 700; }
                        .aks-chip-t { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
                        .aks-chip-x { display: grid; place-items: center; width: 17px; height: 17px; flex-shrink: 0; border-radius: 999px; background: rgba(255,255,255,.2); font-size: 13px; line-height: 1; cursor: pointer; }
                        .aks-chip-x:hover { background: rgba(255,255,255,.38); }
                        .aks-more { flex-shrink: 0; padding: 3px 8px; border-radius: 999px; background: #EFF6FF; color: #1D4ED8; font-size: 12px; font-weight: 800; }
                        .aks-caret { width: 16px; height: 16px; flex-shrink: 0; color: #94A3B8; transition: transform .2s; }
                        .aks-trigger.is-open .aks-caret { transform: rotate(180deg); }
                        .aks-panel { position: fixed; z-index: 80; overflow: hidden; border: 1px solid #DCEBF5; border-radius: 16px; background: #fff; box-shadow: 0 18px 40px rgba(25,90,150,.18); }
                        .aks-search { display: flex; align-items: center; gap: 8px; margin: 10px 10px 6px; padding: 0 10px; height: 40px; border: 1px solid #DCEBF5; border-radius: 11px; background: #F8FBFE; color: #94A3B8; }
                        .aks-search:focus-within { border-color: #2563EB; background: #fff; }
                        .aks-search svg { width: 16px; height: 16px; flex-shrink: 0; }
                        .aks-search input { flex: 1; min-width: 0; height: 100%; border: 0 !important; outline: 0 !important; box-shadow: none !important; background: transparent; padding: 0; font-size: 13px; color: #1E293B; }
                        .aks-bar { display: flex; align-items: center; justify-content: space-between; padding: 0 12px 6px; font-size: 12px; color: #64748B; }
                        .aks-bar b { color: #1E293B; }
                        .aks-bar button { padding: 3px 8px; border-radius: 7px; font-size: 12px; font-weight: 700; color: #2563EB; }
                        .aks-bar button:hover:not(:disabled) { background: #EFF6FF; }
                        .aks-bar button:disabled { color: #CBD5E1; cursor: default; }
                        .aks-list { list-style: none; margin: 0; padding: 4px 8px 8px; max-height: 280px; overflow-y: auto; border-top: 1px solid #F1F5F9; display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 2px; }
                        .aks-opt { display: flex; width: 100%; align-items: center; gap: 9px; padding: 8px 9px; border-radius: 9px; text-align: left; font-size: 13px; font-weight: 600; color: #334155; }
                        .aks-opt:hover { background: #F1F7FD; }
                        .aks-opt.is-on { background: #EFF6FF; color: #1E40AF; font-weight: 700; }
                        .aks-check { display: grid; place-items: center; width: 17px; height: 17px; flex-shrink: 0; border: 1.5px solid #BFD3E6; border-radius: 5px; background: #fff; color: transparent; }
                        .aks-check svg { width: 11px; height: 11px; }
                        .aks-opt.is-on .aks-check { border-color: #2563EB; background: #2563EB; color: #fff; }
                        .aks-name { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
                        .aks-empty { margin: 0; padding: 14px; text-align: center; font-size: 13px; color: #94A3B8; }
                        .aks-foot { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 9px 10px; border-top: 1px solid #F1F5F9; background: #F8FBFE; }
                        .aks-none { padding: 6px 10px; border: 1px dashed #CBD5E1; border-radius: 9px; font-size: 12px; font-weight: 700; color: #64748B; }
                        .aks-none.is-on { border-style: solid; border-color: #F59E0B; background: #FFFBEB; color: #B45309; }
                        .aks-done { padding: 7px 18px; border-radius: 10px; background: #2563EB; color: #fff; font-size: 13px; font-weight: 800; }
                        .aks-done:hover { background: #1D4ED8; }
                        /* Chip chuyên đề trong bảng: bấm được để lọc (như trang Luyện tập). */
                        a.akx-topic-main, a.akx-topic-sub { cursor: pointer; text-decoration: none; transition: filter .12s, box-shadow .12s; }
                        a.akx-topic-main:hover, a.akx-topic-sub:hover { filter: brightness(.96); box-shadow: 0 0 0 2px rgba(37,99,235,.18); text-decoration: none; }
                        a.akx-topic-on { box-shadow: 0 0 0 2px #2563EB; }
                    </style>
                    @include('partials.question-province-year-filter')
                    {{-- SỬA 30/9 — "Dạng câu" đã chuyển thành DẢI TAB ở trên (khách: "dạng câu ở dưới
                         làm tab phân chia dạng câu"). Vẫn gửi kèm giá trị đang chọn để bấm "Lọc" ở
                         các ô còn lại không làm mất tab đang đứng. --}}
                    <input type="hidden" name="type" value="{{ $filters['type'] ?? '' }}">
                    <div class="akx-grow">
                        <label class="akx-lbl" for="filter-q">Tìm theo tên hoặc mã</label>
                        <div class="acx-search">
                            <x-lucide name="search" />
                            <input id="filter-q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="100"
                                   placeholder="Gõ tên hoặc mã bài — kết quả tự cập nhật (VD: ước chung, TOAN6…)" autocomplete="off"
                                   class="admin-input">
                        </div>
                    </div>
                    <button type="submit" class="akf-hidden-submit" tabindex="-1" aria-hidden="true">Lọc</button>
                </form>
            </div>
        </section>
    @endif

    @if ($tab === 'drafts')
        <div class="acx-stack" style="margin-top:16px" data-pg="drafts" data-unit="tài liệu">
            @forelse ($documents as $d)
                <div class="acx-card acx-card--white" data-pg-item>
                    <div class="flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <x-ws.icon-tile emoji="📄" tone="sky" />
                            <div>
                                <p class="akx-title" style="font-size:13px">{{ $d['name'] }}</p>
                                <p class="akx-src">Người tải lên: {{ $d['uploader'] }}</p>
                                <div class="w-48 mt-1"><x-ws.progress-bar :percent="$d['progress']" tone="{{ $d['tone'] === 'warning' ? 'warning' : ($d['tone'] === 'danger' ? 'danger' : 'info') }}" /></div>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="acx-badge {{ $badgeOf($d['tone'] ?? null) }}">{{ $d['status'] }}</span>
                            @if ($d['reviewable'])
                                <a href="{{ route('admin.content.questions.reviewDraft', ['document' => $d['id']]) }}" class="akx-lnk block mt-1">Rà soát ngay ›</a>
                            @endif
                        </div>
                    </div>
                    @if ($d['errorLog'])
                        <p class="text-xs text-blue-600 bg-blue-50 rounded-xl px-3 py-2 mt-3">⚠ {{ $d['errorLog'] }}</p>
                    @endif
                </div>
            @empty
                <x-ws.empty-state
                    title="Không có tài liệu nào đang chờ rà soát"
                    description="Kết quả OCR không tự phát hành — bấm &quot;+ Nhập đề (Word/PDF/OCR)&quot; ở trên để tải Word/PDF lên (6.4)."
                    actionLabel="+ Nhập đề (Word/PDF/OCR)"
                    :actionHref="route('admin.content.questions.import')" />
            @endforelse
        </div>
        <div class="akx-pg acx-panel" style="margin-top:12px" data-pg-nav="drafts" hidden></div>
    @elseif ($tab === 'material_exercises')
        {{-- SỬA 27/10 — tab "Bài của tài liệu" (sách / chuyên đề / bộ đề), xem MaterialExerciseIndexService. --}}
        @include('admin.content.partials.material-exercises')
    @elseif ($tab === 'tags')
        {{-- SỬA 19/8 (Giai đoạn 6 — "Gắn tag/chủ đề cho câu hỏi"): CRUD gọn trong 1 khối,
             không cần trang riêng — xem ContentService::indexData()/tagStore()/tagUpdate()/
             tagDestroy(). Tag dùng để lọc ở màn "Luyện tập theo câu" của học sinh và ở form
             tạo/sửa câu hỏi (Admin + Giáo viên). --}}
        <div class="acx-card acx-card--white" style="margin-top:16px">
            <h2><x-lucide name="plus" /> Thêm tag mới</h2>
            <form method="POST" action="{{ route('admin.content.tags.store') }}" class="flex flex-wrap items-center gap-3">
                @csrf
                <input type="text" name="name" required maxlength="120" placeholder="VD: Đại số, Hình học, Dao động cơ..."
                       value="{{ old('name') }}" class="apx-input apx-input--grow" style="min-width:220px">
                {{-- SỬA 12/11 (khách: "tag chuyên đề theo loại: lập trình và thủ công — trước khi thêm cho chọn loại") --}}
                <select name="kind" required class="apx-input" style="width:auto;min-width:170px" aria-label="Loại tag">
                    <option value="" disabled @selected(! old('kind'))>— Chọn loại tag —</option>
                    @foreach (\App\Models\Tag::KINDS as $kv => $kl)
                        <option value="{{ $kv }}" @selected(old('kind') === $kv)>{{ $kl }}</option>
                    @endforeach
                </select>
                <button type="submit" class="acx-btn acx-btn--primary">Thêm tag</button>
            </form>
            @error('kind')<p style="margin-top:8px;font-size:12px;color:#e11d48">{{ $message }}</p>@enderror
            @error('name')<p style="margin-top:8px;font-size:12px;color:#e11d48">{{ $message }}</p>@enderror
        </div>

        @php
            // SỬA 12/11 (khách: "loại tag là Lập trình và Phổ thông; danh sách thêm cột Phân loại; có lọc theo loại")
            $tagKindCounts = ['' => count($tags), 'none' => 0] + array_fill_keys(array_keys(\App\Models\Tag::KINDS), 0);
            foreach ($tags as $__t) {
                $__k = $__t['kind'] ?? null;
                $tagKindCounts[$__k && isset(\App\Models\Tag::KINDS[$__k]) ? $__k : 'none']++;
            }
            $tagKindTabs = ['' => 'Tất cả'] + \App\Models\Tag::KINDS + ['none' => 'Chưa phân loại'];
            $tagKindIcon = ['coding' => 'code', 'general' => 'book-open', 'none' => 'tag'];
        @endphp
        <style>
            .atg-kinds { display: flex; flex-wrap: wrap; gap: 6px; padding: 0 20px 12px; }
            .atg-kinds button { display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border: 1px solid #e2e8f0; border-radius: 999px; background: #fff; font-size: 12.5px; font-weight: 700; color: #475569; transition: all .12s; }
            .atg-kinds button:hover { border-color: #bfdbfe; color: #1d4ed8; }
            .atg-kinds button.is-on { border-color: #2563eb; background: #2563eb; color: #fff; box-shadow: 0 3px 10px rgba(37, 99, 235, .22); }
            .atg-kinds button svg { width: 13px; height: 13px; }
            .atg-kinds button em { min-width: 22px; padding: 1px 6px; border-radius: 999px; background: #f1f5f9; color: #64748b; font-size: 10.5px; font-style: normal; text-align: center; }
            .atg-kinds button.is-on em { background: rgba(255, 255, 255, .22); color: #fff; }
            .atg-head, .atg-row { display: grid; grid-template-columns: minmax(0, 1fr) 170px 150px 150px; align-items: center; gap: 16px; padding: 12px 20px; }
            .atg-head { border-top: 1px solid #eef2f7; border-bottom: 1px solid #eef2f7; background: #f8fbfe; font-size: 10.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #64748b; }
            .atg-row { border-bottom: 1px solid #f1f5f9; }
            .atg-row[hidden] { display: none !important; }
            .atg-row:hover { background: #fafcff; }
            .atg-name { font-size: 14px; font-weight: 700; color: #0f172a; }
            .atg-kind { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border: 1px solid; border-radius: 999px; font-size: 11.5px; font-weight: 700; white-space: nowrap; }
            .atg-kind svg { width: 12px; height: 12px; }
            .atg-kind--coding { background: #e0f2fe; border-color: #bae6fd; color: #0369a1; }
            .atg-kind--general { background: #ecfdf5; border-color: #a7f3d0; color: #047857; }
            .atg-kind--none { background: #f8fafc; border-color: #e2e8f0; color: #94a3b8; }
            .atg-count { font-size: 13px; color: #475569; }
            .atg-count b { font-weight: 800; color: #0f172a; }
            .atg-acts { display: flex; justify-content: flex-end; gap: 8px; }
            .atg-edit { grid-column: 1 / -1; display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
            @media (max-width: 760px) {
                .atg-head { display: none; }
                .atg-row { grid-template-columns: minmax(0, 1fr) auto; }
                .atg-row > .atg-col-kind, .atg-row > .atg-col-count { grid-column: 1; }
                .atg-row > .atg-acts { grid-column: 2; grid-row: 1 / span 3; }
            }
        </style>
        <section class="acx-panel" style="margin-top:16px">
            {{-- SỬA 11/11 — ô lọc tag theo TÊN chạy ngay trên trình duyệt (bỏ dấu, không phân biệt hoa thường).
                 SỬA 12/11 — thêm lọc theo LOẠI (viên bấm có số đếm) + danh sách dạng bảng có cột Phân loại.
                 Dòng không khớp bị gỡ data-pg-item để thanh chuyển trang (partials.admin-content-ui) chia lại trang. --}}
            <div class="acx-toolbar">
                <label class="acx-search">
                    <x-lucide name="search" />
                    <input type="search" id="atgQuery" aria-label="Lọc tag theo tên" autocomplete="off"
                           placeholder="Lọc theo tên tag… (VD: chu kỳ, số nguyên tố)">
                    <button type="button" class="acx-clear" id="atgClear" aria-label="Xoá ô lọc"><x-lucide name="x" class="h-4 w-4" /></button>
                </label>
            </div>
            <div class="atg-kinds" id="atgKinds" role="group" aria-label="Lọc theo loại tag">
                @foreach ($tagKindTabs as $kv => $kl)
                    <button type="button" data-kind="{{ $kv }}" class="{{ $kv === '' ? 'is-on' : '' }}" aria-pressed="{{ $kv === '' ? 'true' : 'false' }}">
                        @if ($kv !== '')<x-lucide :name="$tagKindIcon[$kv] ?? 'tag'" />@endif
                        {{ $kl }} <em>{{ $tagKindCounts[$kv] ?? 0 }}</em>
                    </button>
                @endforeach
            </div>
            <div class="akx-sub" style="padding-top:0"><span><b id="atgCount">{{ $resultTotal }}</b> kết quả · {{ $activeTabLabel }}</span></div>
            @if (count($tags) > 0)
                <div class="atg-head" aria-hidden="true">
                    <span>Tên tag</span><span>Phân loại</span><span>Câu hỏi đang dùng</span><span style="text-align:right">Thao tác</span>
                </div>
            @endif
            <div data-pg="tags" data-unit="tag">
                @forelse ($tags as $t)
                    @php $tk = ($t['kind'] ?? null) && isset(\App\Models\Tag::KINDS[$t['kind']]) ? $t['kind'] : 'none'; @endphp
                    <div class="atg-row" data-pg-item data-search="{{ $t['name'] }}" data-kind="{{ $tk }}" x-data="{ editing: false }">
                        <p class="atg-name" x-show="!editing">{{ $t['name'] }}</p>
                            <div class="atg-col-kind" x-show="!editing">
                                <span class="atg-kind atg-kind--{{ $tk }}"><x-lucide :name="$tagKindIcon[$tk] ?? 'tag'" />{{ \App\Models\Tag::KINDS[$tk] ?? 'Chưa phân loại' }}</span>
                            </div>
                            <p class="atg-count atg-col-count" x-show="!editing"><b>{{ $t['questionsCount'] }}</b> câu hỏi</p>
                            <div class="atg-acts" x-show="!editing">
                                <button type="button" @click="editing = true" class="acx-link">Sửa</button>
                                <form method="POST" action="{{ route('admin.content.tags.destroy', $t['id']) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="acx-link acx-link--del">Xoá</button>
                                </form>
                            </div>
                        <form method="POST" action="{{ route('admin.content.tags.update', $t['id']) }}" class="atg-edit" x-show="editing" x-cloak>
                            @csrf
                            @method('PUT')
                            <input type="text" name="name" value="{{ $t['name'] }}" required maxlength="120" class="apx-input apx-input--grow">
                            <select name="kind" required class="apx-input" style="width:auto;min-width:160px" aria-label="Loại tag">
                                <option value="" disabled @selected($tk === 'none')>— Chọn loại —</option>
                                @foreach (\App\Models\Tag::KINDS as $kv => $kl)
                                    <option value="{{ $kv }}" @selected($tk === $kv)>{{ $kl }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="acx-btn acx-btn--primary">Lưu</button>
                            <button type="button" @click="editing = false" class="akx-lnk akx-lnk--mute">Huỷ</button>
                        </form>
                    </div>
                @empty
                    <div class="akx-empty"><strong>Chưa có tag nào</strong>Thêm tag đầu tiên ở trên.</div>
                @endforelse
            </div>
            <div class="akx-empty" id="atgEmpty" hidden><strong>Không tìm thấy tag phù hợp</strong>Thử bớt từ khoá, đổi loại, hoặc thêm tag mới ở ô phía trên.</div>
            <div class="akx-pg" data-pg-nav="tags" hidden></div>
        </section>

        @push('scripts')
            <script>
                /* Lọc tag theo tên, chạy trên các dòng đã có (không gọi máy chủ) — cùng cách làm với ô tìm
                   ở trang Người dùng (admin/users/index). Dòng không khớp được gỡ data-pg-item rồi dựng lại
                   thanh chuyển trang qua window.akxRepage('tags'). */
                document.addEventListener('DOMContentLoaded', function () {
                    var box = document.querySelector('[data-pg="tags"]');
                    var q = document.getElementById('atgQuery');
                    if (!box || !q) return;
                    var clear = document.getElementById('atgClear');
                    var count = document.getElementById('atgCount');
                    var empty = document.getElementById('atgEmpty');
                    var kindBox = document.getElementById('atgKinds'); // SỬA 12/11 — lọc theo loại tag (viên bấm)
                    var kind = '';
                    var rows = Array.prototype.slice.call(box.querySelectorAll('[data-pg-item]'));
                    var total = rows.length;
                    function norm(s) {
                        return String(s || '').toLowerCase().normalize('NFD')
                            .replace(/[\u0300-\u036f]/g, '').replace(/\u0111/g, 'd').replace(/\s+/g, ' ').trim();
                    }
                    rows.forEach(function (el) { el._s = norm(el.dataset.search); });
                    function apply() {
                        var term = norm(q.value), hits = 0;
                        rows.forEach(function (el) {
                            if ((!term || el._s.indexOf(term) !== -1) && (!kind || el.dataset.kind === kind)) { el.setAttribute('data-pg-item', ''); hits++; }
                            else { el.removeAttribute('data-pg-item'); el.hidden = true; }
                        });
                        window.akxRepage && window.akxRepage('tags');
                        count.textContent = (term || kind) ? hits : total;
                        if (empty) empty.hidden = hits !== 0;
                        if (clear) clear.classList.toggle('is-on', q.value !== '');
                    }
                    q.addEventListener('input', apply);
                    if (kindBox) kindBox.addEventListener('click', function (e) {
                        var b = e.target.closest('button[data-kind]');
                        if (!b) return;
                        kind = b.dataset.kind;
                        kindBox.querySelectorAll('button').forEach(function (x) { var on = x === b; x.classList.toggle('is-on', on); x.setAttribute('aria-pressed', on ? 'true' : 'false'); });
                        apply();
                    });
                    if (clear) clear.addEventListener('click', function () { q.value = ''; apply(); q.focus(); });
                });
            </script>
        @endpush
    @else
        <div id="akx-results" data-page="{{ (int) ($pagination['page'] ?? 1) }}" data-last="{{ (int) ($pagination['lastPage'] ?? 1) }}" data-total="{{ (int) ($pagination['total'] ?? 0) }}">
        {{-- SỬA 8/9 (3) — tab Câu hỏi có thêm Môn/Khối (và mã câu hỏi dưới tên) để nhìn bảng là biết
             ngay câu nào chưa phân loại; SỬA 1/10 — thêm Tỉnh thành/Năm. SỬA 8/10: các thông tin này giờ gộp
             vào cùng ô theo bản mẫu (Nội dung/Nguồn, Phân loại) — không bỏ thông tin nào. --}}
        {{-- SỬA 3/11 — tab "Bài chung": mỗi "Bài phổ thông" (1 bài nhiều câu) hiện 1 dòng ở đầu danh sách. --}}
        @if ($isQuestions && ($filters['in_exam'] ?? 'unused') === 'unused' && (int) request('page', 1) <= 1 && ($filters['type'] ?? null) === 'general' /* SỬA 3/11 — chỉ hiện khi lọc Phổ thông */)
            @include('partials.general-set-bank', ['gsbMode' => 'admin', 'gsbRows' => $akxGsb ?? app(\App\Services\GeneralSetBankService::class)->rows(null, $filters['q'] ?? null, $filters['tag'] ?? null)])
        @endif
        {{-- SỬA 3/11 (khách: "lọc Phổ thông thì bỏ bảng này đi") — chỉ còn khối Bài phổ thông; nếu có câu trắc nghiệm lẻ thì bảng vẫn hiện. --}}
        @if (! ($isQuestions && ($filters['type'] ?? null) === 'general' && (int) $resultTotal === 0))
        <section class="acx-panel" style="margin-top:16px" aria-label="Danh sách nội dung">
            <div class="akx-sub">
                <span><b>{{ $resultTotal }}</b> kết quả{{ $activeTabLabel ? ' · '.$activeTabLabel : '' }}</span>
                @if ($isQuestions)<span>Sắp xếp: ưu tiên cao trước</span>@endif
            </div>
            @if ($isQuestions)
                {{-- SỬA 7/10 (khách: "hiển thị cột thứ tự ra ngoài danh sách, sửa trực tiếp trên từng dòng")
                     — chú thích cách đọc cột Thứ tự. --}}
                <p class="oi-ord-hint akx-hint">Nút <strong>Đưa lên trước</strong> / <strong>Đưa xuống dưới</strong> (cột cuối) đổi chỗ câu với câu liền trên / liền dưới trong cùng dạng bài — hệ thống tự lưu.</p>
            @endif

            <div class="acx-scroll" @unless ($isQuestions) data-pg="rows" data-unit="kết quả" @endunless>
                <style>
                    /* SỬA 12/11 — cột Tag chuyên đề. SỬA 16/11 (khách: "tag chính và tag phụ hiển thị như ngoài trang luyện tập
                       public") — tag chính là chip đậm ở trên, tối đa 2 tag phụ chip nhỏ bên dưới, còn lại gom "+N". */
                    .akx-tagcell { min-width: 160px; max-width: 230px; }
                    .akx-topics { display: flex; flex-direction: column; align-items: flex-start; gap: 4px; min-width: 0; }
                    .akx-topic-main { display: block; width: fit-content; max-width: 100%; box-sizing: border-box; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
                        padding: 2px 8px; border: 1px solid #D6E3EF; border-radius: 8px; background: #EEF4FA; font-size: 12px; font-weight: 600; line-height: 1.5; color: #365B7A; }
                    .akx-topic-subs { display: flex; flex-wrap: wrap; gap: 4px; max-width: 100%; }
                    .akx-topic-sub, .akx-topic-more { display: inline-block; max-width: 100%; box-sizing: border-box; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
                        padding: 1px 7px; border: 1px solid #E3ECF4; border-radius: 7px; background: #fff; font-size: 11px; font-weight: 600; line-height: 1.5; color: #5C7A93; }
                    .akx-topic-more { border-color: #E2E8F0; background: #F1F5F9; color: #64748B; cursor: help; }
                </style>
                <table class="acx-table apx-up akx-table {{ $isQuestions ? 'is-q' : '' }}" @if ($isQuestions) style="min-width:1220px" @endif>
                    <caption class="acx-sr">Danh sách nội dung</caption>
                    <thead>
                        <tr>
                            <th scope="col">Nội dung / Nguồn</th>
                            <th scope="col">Phân loại</th>
                            {{-- SỬA 12/11 (khách: "thêm 1 cột Tag chuyên đề") --}}
                            @if ($isQuestions)<th scope="col">Tag chuyên đề</th>@endif
                            @if ($isQuestions)<th scope="col">Độ khó</th>@endif
                            {{-- SỬA 28/10 — câu Lập trình đọc từ tệp hay bàn phím (partials/question-io-cell). --}}
                            @if ($isQuestions)<th scope="col">Input/Output</th>@endif
                            <th scope="col">Trạng thái</th>
                            <th scope="col">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $r)
                            <tr @unless ($isQuestions) data-pg-item @endunless>
                                <td>
                                    {{-- SỬA 23/9 — kèm 'kind' để mở ĐÚNG loại nội dung, tránh trùng id giữa 3 bảng. --}}
                                    <a href="{{ route('admin.content.show', ['content' => $r['id'], 'kind' => $r['kind'] ?? null]) }}" class="akx-title">{{ $r['title'] }}</a>
                                    {{-- SỬA 3/11 — nhóm mã đề: đề gốc gắn nhãn "N mã đề" (bấm vào mở ô Mã đề để xem / sửa từng mã). --}}
                                    @if (($r['variantCount'] ?? 0) > 1)
                                        <a href="{{ route('admin.content.show', ['content' => $r['id'], 'kind' => 'assessment']) }}#exam-variant-box"
                                           style="display:inline-flex;align-items:center;gap:4px;margin-left:6px;padding:2px 9px;border-radius:999px;background:#E0F2FE;color:#0369A1;font-size:11.5px;font-weight:800;text-decoration:none;vertical-align:middle"
                                           title="Xem / sửa các mã đề">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="8" y="8" width="13" height="13" rx="2"/><path d="M4 16V5a1 1 0 0 1 1-1h11"/></svg>{{ $r['variantCount'] }} mã đề
                                        </a>
                                    @elseif (! empty($r['variantOf']))
                                        <span style="display:inline-flex;margin-left:6px;padding:2px 9px;border-radius:999px;background:#F1F5F9;color:#475569;font-size:11.5px;font-weight:700;vertical-align:middle">Mã {{ $r['variantCode'] ?: 'con' }} của nhóm</span>
                                    @endif
                                    @if ($isQuestions)
                                        <div class="akx-meta">
                                            @if (! empty($r['code']))<code>{{ $r['code'] }}</code>@endif
                                            @if (($r['subject'] ?? '') === 'Chưa phân loại')
                                                <span class="akx-pill akx-pill--warn">Chưa phân loại</span>
                                            @elseif (! empty($r['subject']))
                                                <span>{{ $r['subject'] }}</span>
                                            @endif
                                            @if (! empty($r['grade']))<span>· {{ $r['grade'] }}</span>@endif
                                        </div>
                                    @endif
                                    <div class="akx-src">Nguồn: {{ $r['owner'] }}</div>
                                </td>
                                <td>
                                    <div class="akx-k">{{ $r['type'] }}</div>
                                    @if ($isQuestions)
                                        <div class="akx-k2">{{ $r['province'] ?? '—' }}</div>
                                        <div class="akx-k2">Năm: {{ $r['examYear'] ?? '—' }}</div>
                                    @endif
                                </td>
                                @if ($isQuestions)
                                    <td class="akx-tagcell">
                                        @php
                                            // SỬA 19/11 (khách: "bấm vào chuyên đề lọc như trang luyện tập public") — mỗi chip là link lọc theo tag
                                            // đó (giữ các bộ lọc khác, về trang 1); hiện ĐỦ tag phụ như trang Luyện tập.
                                            $__tags = array_values(array_filter($r['tags'] ?? [], fn ($tg) => ($tg['name'] ?? '') !== ''));
                                            $__curTags = explode(',', (string) ($filters['tag'] ?? ''));
                                            $__tagLink = fn ($tg) => isset($tg['id']) ? $filterLink(['tag' => $tg['id'], 'page' => null]) : null;
                                            $__m = $__tags[0] ?? null;
                                        @endphp
                                        @if ($__tags === [])
                                            <span class="akx-mute" style="font-size:12px">Chưa gắn</span>
                                        @else
                                            <div class="akx-topics">
                                                <a href="{{ $__tagLink($__m) }}" class="akx-topic-main {{ in_array((string) ($__m['id'] ?? ''), $__curTags, true) ? 'akx-topic-on' : '' }}" title="Lọc theo chuyên đề “{{ $__m['name'] }}” (tag chính)">{{ $__m['name'] }}</a>
                                                @if (count($__tags) > 1)
                                                    <span class="akx-topic-subs">
                                                        @foreach (array_slice($__tags, 1) as $__sub)
                                                            <a href="{{ $__tagLink($__sub) }}" class="akx-topic-sub {{ in_array((string) ($__sub['id'] ?? ''), $__curTags, true) ? 'akx-topic-on' : '' }}" title="Lọc theo chuyên đề “{{ $__sub['name'] }}”">{{ $__sub['name'] }}</a>
                                                        @endforeach
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                @endif
                                @if ($isQuestions)
                                    {{-- Chưa đặt thì hiện mờ + chú thích: giá trị đang được SUY theo điểm câu
                                         hỏi, chưa phải do người soạn chọn (xem App\Support\QuestionDifficulty). --}}
                                    <td>
                                        @if ($r['difficultySet'] ?? false)
                                            <span class="akx-k">{{ $r['difficulty'] }}</span>
                                        @else
                                            <span class="akx-mute" title="Chưa đặt — hệ thống tự suy theo điểm câu hỏi">{{ $r['difficulty'] }} <span style="font-size:11px">(tự suy)</span></span>
                                        @endif
                                    </td>
                                    <td>@include('partials.question-io-cell', ['io' => $r['io'] ?? null])</td>
                                @endif
                                <td><span class="acx-badge {{ $badgeOf($r['tone'] ?? null) }}">{{ $r['status'] }}</span></td>
                                <td>
                                    <div class="akx-act">
                                        {{-- SỬA 7/10 (khách: "ẩn cột Thứ tự, đưa nút Đưa lên trước ra cùng cột với Sửa/Xem/Xoá")
                                             — chỉ còn nút chen câu này lên ngay trước câu phía trên nó; số thứ tự nằm trong
                                             ô ẩn để máy chủ trả số mới về. Dòng đầu trang 1 → "Đang ở đầu". --}}
                                        @if ($isQuestions)
                                            <span class="oi-ord" data-oi-perm="content.update" data-ord data-href="{{ $r['orderHref'] }}" data-saved="{{ $r['displayOrder'] }}" data-id="{{ $r['id'] }}" data-type="{{ $r['typeValue'] ?? '' }}">
                                                <input type="hidden" class="oi-ord__in" value="{{ $r['displayOrder'] }}">
                                                <button type="button" class="oi-ord__top" data-act="up" @if ($loop->first) data-prev="{{ $leadPrevId ?? '' }}" data-prevtype="{{ $leadPrevType ?? '' }}" @endif title="Đưa câu này lên đứng ngay trước câu phía trên nó">Đưa lên trước</button>
                                                <button type="button" class="oi-ord__top oi-ord__down" data-act="down" @if ($loop->last) data-next="{{ $leadNextId ?? '' }}" data-nexttype="{{ $leadNextType ?? '' }}" @endif title="Đưa câu này xuống đứng ngay sau câu phía dưới nó">Đưa xuống dưới</button>
                                                <span class="oi-ord__st" aria-live="polite"></span>
                                            </span>
                                        @endif
                                        {{-- SỬA 29/11 (khách: "đề thi trắc nghiệm thêm nút lên xuống để chỉnh thứ tự hiển thị") --}}
                                        @if (! empty($r['moveHref']))
                                            <span class="akx-mv">
                                                <form method="POST" action="{{ $r['moveHref'] }}" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="direction" value="up">
                                                    <button type="submit" class="akx-mv__btn" title="Đưa đề lên trên" aria-label="Đưa đề lên trên" @disabled($r['moveFirst'] ?? false)><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5"/><path d="M5 12l7-7 7 7"/></svg></button>
                                                </form>
                                                <form method="POST" action="{{ $r['moveHref'] }}" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="direction" value="down">
                                                    <button type="submit" class="akx-mv__btn" title="Đưa đề xuống dưới" aria-label="Đưa đề xuống dưới" @disabled($r['moveLast'] ?? false)><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M19 12l-7 7-7-7"/></svg></button>
                                                </form>
                                            </span>
                                        @endif
                                        <div class="akx-act__links">
                                            {{-- SỬA 30/9 (khách: "thêm nút sửa bên này nữa để người ta tiện sửa câu hỏi")
                                                 — vào thẳng màn Sửa, khỏi phải bấm "Xem" rồi tìm nút Sửa trong trang chi
                                                 tiết. Link do ContentService::indexData() dựng sẵn theo đúng loại nội dung
                                                 của từng dòng (câu hỏi / đề / học liệu). --}}
                                            @if ($r['editHref'] ?? null)
                                                <a href="{{ $r['editHref'] }}" class="akx-lnk">Sửa</a>
                                            @endif
                                            <a href="{{ route('admin.content.show', ['content' => $r['id'], 'kind' => $r['kind'] ?? null]) }}" class="akx-lnk akx-lnk--mute">Xem</a>
                                            {{-- SỬA 19/8 (Giai đoạn 4): chỉ đề của giáo viên (tab "Đề/bộ bài") mới có nút
                                                 này — xem ContentService::indexData()/assessmentPromoteToShared(). --}}
                                            @if ($r['canPromoteToShared'] ?? false)
                                                <form method="POST" action="{{ route('admin.content.assessments.promoteShared', $r['id']) }}" class="inline">
                                                    @csrf
                                                    <button type="submit" class="akx-lnk akx-lnk--ok">Duyệt vào kho chung</button>
                                                </form>
                                            @endif
                                            {{-- SỬA 25/8 (7) — "thêm tính năng xóa cho admin": xoá THẬT, xoá luôn tệp
                                                 trên đĩa, không khôi phục được nên PHẢI xác nhận qua confirm().
                                                 SỬA 4/10 (khách: "phần danh sách bài không thấy nút xoá") — cả 3 tab
                                                 (Câu hỏi / Đề / Học liệu) đều có, địa chỉ lẫn câu hỏi xác nhận do
                                                 indexData() dựng sẵn theo đúng loại nội dung của từng dòng. --}}
                                            @if ($r['canDelete'] ?? false)
                                                <form method="POST" action="{{ $r['deleteHref'] }}" class="inline" onsubmit="return confirm('{{ $r['deleteLabel'] }}');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="akx-lnk akx-lnk--del"><x-lucide name="trash-2" /> Xoá</button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if (count($rows) === 0)
                    <div class="akx-empty">
                        @if ($tab === 'assessments' && ($filters['q'] ?? '') !== '')
                            <strong>Không có đề nào khớp "{{ $filters['q'] }}"</strong>
                            Thử từ khoá ngắn hơn hoặc bấm "Xoá tìm".
                        @else
                        <strong>{{ $isQuestions && $hasActiveFilter ? 'Không có câu hỏi nào khớp bộ lọc' : 'Chưa có dữ liệu.' }}</strong>
                        {{ $isQuestions && $hasActiveFilter ? 'Thử bỏ bớt điều kiện hoặc bấm "Xoá lọc".' : 'Thêm nội dung đầu tiên để bắt đầu.' }}
                        @endif
                    </div>
                @endif
            </div>

            {{-- SỬA 7/10 (khách: "quá 10 item thì phân trang") — tab Câu hỏi (cả "đã dùng" lẫn "chưa dùng
                 trong đề") phân trang thật, 10 câu/trang. Link đi qua $filterLink nên giữ nguyên mọi bộ lọc
                 đang bật (môn, khối, dạng câu, tỉnh, năm, từ khoá…). SỬA 8/10: thanh chuyển trang giờ hiện
                 ở cả khi chỉ có 1 trang (nút mờ) cho giống bản mẫu. --}}
            @if ($isQuestions)
                @php
                    $pgCurrent = $pagination['page'] ?? 1;
                    $pgLast = $pagination['lastPage'] ?? 1;
                    $pgTotalAll = $pagination['total'] ?? $total;
                    $pgFrom = $pgTotalAll > 0 ? ($pgCurrent - 1) * ($pagination['perPage'] ?? 10) + 1 : 0;
                    $pgTo = $pgTotalAll > 0 ? $pgFrom + count($rows) - 1 : 0;
                    // Cửa sổ số trang: luôn có trang đầu/cuối, ±1 quanh trang hiện tại, '…' cho khoảng bị bỏ.
                    $pgItems = [];
                    $pgPrev = 0;
                    for ($i = 1; $i <= $pgLast; $i++) {
                        if ($i === 1 || $i === $pgLast || abs($i - $pgCurrent) <= 1) {
                            if ($pgPrev && $i - $pgPrev > 1) {
                                $pgItems[] = '…';
                            }
                            $pgItems[] = $i;
                            $pgPrev = $i;
                        }
                    }
                @endphp
                <nav aria-label="Phân trang câu hỏi" class="akx-pg">
                    <span>{{ $pgFrom }}–{{ $pgTo }} / {{ $pgTotalAll }} câu hỏi{{ $pgLast > 1 ? ' · Trang '.$pgCurrent.'/'.$pgLast : '' }}</span>
                    <div class="akx-pg__btns">
                        @if ($pgCurrent > 1)
                            <a href="{{ $filterLink(['page' => $pgCurrent > 2 ? $pgCurrent - 1 : null]) }}" aria-label="Trang trước" class="akx-pgb"><x-lucide name="chevron-left" /></a>
                        @else
                            <span aria-hidden="true" class="akx-pgb is-off"><x-lucide name="chevron-left" /></span>
                        @endif

                        @foreach ($pgItems as $item)
                            @if ($item === '…')
                                <span class="akx-dots">…</span>
                            @elseif ($item === $pgCurrent)
                                <span aria-current="page" class="akx-pgb is-on">{{ $item }}</span>
                            @else
                                <a href="{{ $filterLink(['page' => $item > 1 ? $item : null]) }}" aria-label="Trang {{ $item }}" class="akx-pgb">{{ $item }}</a>
                            @endif
                        @endforeach

                        @if ($pgCurrent < $pgLast)
                            <a href="{{ $filterLink(['page' => $pgCurrent + 1]) }}" aria-label="Trang sau" class="akx-pgb"><x-lucide name="chevron-right" /></a>
                        @else
                            <span aria-hidden="true" class="akx-pgb is-off"><x-lucide name="chevron-right" /></span>
                        @endif
                    </div>
                </nav>
            @else
                <div class="akx-pg" data-pg-nav="rows" hidden></div>
            @endif
        </section>
        @endif{{-- /SỬA 3/11 ẩn bảng câu lẻ khi lọc Phổ thông --}}
        </div>{{-- /#akx-results --}}
    @endif

    {{-- SỬA 29/11 (khách: "mũi tên nhỏ xíu, làm cho dễ bấm") — nút ↑↓ thứ tự đề trắc nghiệm; style để NGOÀI khối chỉ-tab-câu-hỏi. --}}
    <style>
        .akx-mv{display:inline-flex;gap:6px;margin-bottom:6px}
        .akx-mv form{margin:0}
        .akx-mv__btn{display:inline-flex;align-items:center;justify-content:center;width:40px;height:36px;padding:0;border:1px solid #cfe0ea;border-radius:10px;background:#fff;color:#126f91;cursor:pointer;transition:background .15s,border-color .15s}
        .akx-mv__btn svg{width:20px;height:20px}
        .akx-mv__btn:hover:not(:disabled){background:#eaf5f8;border-color:#7fb6ca}
        .akx-mv__btn:disabled{opacity:.35;cursor:not-allowed}
    </style>

    @if ($isQuestions)
        {{-- SỬA 7/10 — style riêng (server không build Vite lại nên không dùng class Tailwind mới). --}}
        <style>
            .oi-ord-hint{margin:0;font-size:12px;line-height:1.5;color:#64748b}
            .oi-ord-hint strong{color:#334155}
            .oi-ord{display:inline-flex;align-items:center;gap:4px}
            .oi-ord__b{width:26px;height:28px;border:1px solid #cfe3f5;background:#fff;color:#334155;border-radius:8px;font-size:15px;line-height:1;font-weight:700;cursor:pointer;padding:0;transition:background .12s,border-color .12s,color .12s}
            .oi-ord__b:hover{background:#eff6ff;border-color:#93c5fd;color:#1d4ed8}
            .oi-ord__b:active{transform:translateY(1px)}
            .oi-ord__in{width:58px;height:28px;text-align:center;font-weight:700;font-size:13px;color:#0f172a;border:1px solid #cfe3f5;border-radius:8px;background:#fff;padding:0 4px;-moz-appearance:textfield;appearance:textfield}
            .oi-ord__in::-webkit-outer-spin-button,.oi-ord__in::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
            .oi-ord__in:focus{outline:2px solid #bfdbfe;border-color:#3b82f6}
            .oi-ord__in.is-set{background:#eff6ff;border-color:#93c5fd;color:#1d4ed8}
            .oi-ord__top{height:auto;padding:0;border:0;background:transparent;color:#2563eb;border-radius:0;font-size:13px;font-weight:600;cursor:pointer;white-space:nowrap;margin-left:0}
            .oi-ord__top::before{content:"\2191";margin-right:4px}
            .oi-ord__down::before{content:"\2193"}
            .oi-ord{flex-wrap:wrap;justify-content:flex-end;column-gap:12px}
            .oi-ord__top:hover{background:transparent;text-decoration:underline}
            .oi-ord-flash{background:#ecfdf5 !important;transition:background 1.2s}
            .oi-ord__top[disabled]{background:transparent;color:#8aa0b6;cursor:default;text-decoration:none}
            .oi-ord__st{min-width:0;margin-right:6px;font-size:11px;font-weight:600;color:#64748b}
            .oi-ord__st.is-ok{color:#15803d}
            .oi-ord__st.is-err{color:#dc2626;white-space:normal;max-width:180px}
            .oi-ord.is-busy .oi-ord__in{opacity:.6}
            .oi-ord-toast{position:fixed;left:50%;bottom:22px;transform:translateX(-50%);z-index:60;display:none;align-items:center;gap:12px;background:#0f172a;color:#fff;border-radius:14px;padding:10px 14px 10px 16px;font-size:13px;box-shadow:0 10px 30px rgba(15,23,42,.3)}
            .oi-ord-toast.is-on{display:flex}
            .oi-ord-toast button{border:0;border-radius:9px;background:#3b82f6;color:#fff;font-weight:700;font-size:12px;padding:7px 12px;cursor:pointer}
            .oi-ord-toast button:hover{background:#2563eb}
        </style>
        <div class="oi-ord-toast" id="oiOrdToast" role="status">
            <span>Đã lưu thứ tự mới. Danh sách chưa xếp lại theo số mới.</span>
            <button type="button" id="oiOrdReload">Sắp xếp lại danh sách</button>
        </div>
    @endif
@if ($isQuestions)
    {{-- SỬA 19/11 (khách: "lọc theo ajax hết nha") — mọi thao tác lọc (chip Môn / Dạng, ô chọn, ô tìm, chuyên đề, chip tag trong
         bảng, phân trang, Xoá lọc) tải bằng fetch rồi thay #akx-filters + #akx-results, đổi URL bằng pushState (nút Back vẫn đúng).
         Alpine tự khởi tạo lại phần mới; các nút thứ tự dùng ủy quyền sự kiện trên document nên vẫn chạy. Lỗi mạng → tải trang thường. --}}
    @push('scripts')
        <script>
            (function () {
                if (window.__akxAjax) return; window.__akxAjax = true;
                var base = new URL(@js(route('admin.content.index')), window.location.href).pathname;
                var ctrl = null, timer = null;

                function sameList(href) {
                    try { var u = new URL(href, window.location.href); return u.origin === window.location.origin && u.pathname === base && new URLSearchParams(u.search).get('tab') !== 'tags'; } catch (e) { return false; }
                }
                function formUrl(form) {
                    var fd = new FormData(form), qs = new URLSearchParams();
                    fd.forEach(function (v, k) { if (String(v) !== '') qs.append(k, v); });
                    return form.getAttribute('action').split('?')[0] + '?' + qs.toString();
                }
                function go(url, opts) {
                    opts = opts || {};
                    if (ctrl) ctrl.abort();
                    ctrl = window.AbortController ? new AbortController() : null;
                    document.documentElement.classList.add('akx-busy');
                    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' }, credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined })
                        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
                        .then(function (html) {
                            var doc = new DOMParser().parseFromString(html, 'text/html');
                            // Giữ nguyên chữ đang gõ + con trỏ trong ô tìm (người dùng có thể gõ tiếp trong lúc chờ).
                            var oldQ = document.getElementById('filter-q');
                            var focusQ = !!oldQ && document.activeElement === oldQ;
                            var qVal = oldQ ? oldQ.value : null, caret = focusQ ? oldQ.selectionStart : null;
                            // keepForm: lọc do chính form (ô chọn, ô tìm, ô chuyên đề đang mở) — GIỮ NGUYÊN form để không đóng ô
                            // chuyên đề / mất chữ đang gõ; chỉ thay tiêu đề, 2 hàng chip và kết quả.
                            var ids = opts.keepForm ? ['akx-results'] : ['akx-filters', 'akx-results'];
                            ids.forEach(function (id) {
                                var cur = document.getElementById(id), next = doc.getElementById(id);
                                if (cur && next) cur.replaceWith(document.importNode(next, true));
                                else if (cur && !next) cur.innerHTML = '';
                            });
                            if (opts.keepForm) {
                                document.querySelectorAll('#akx-filters [data-akx-swap]').forEach(function (cur) {
                                    var next = doc.querySelector('#akx-filters [data-akx-swap="' + cur.getAttribute('data-akx-swap') + '"]');
                                    if (next) cur.replaceWith(document.importNode(next, true));
                                });
                            }
                            if (opts.push !== false) history.pushState({ akx: 1 }, '', url);
                            var q = document.getElementById('filter-q');
                            if (q && focusQ) { q.value = qVal; q.focus(); try { q.setSelectionRange(caret, caret); } catch (e) {} }
                            if (opts.scroll) {
                                var res = document.getElementById('akx-results');
                                if (res && res.getBoundingClientRect().top < 0) res.scrollIntoView({ behavior: 'smooth', block: 'start' });
                            }
                            setTimeout(function () { if (window.akxOrdRefresh) window.akxOrdRefresh(); }, 0);
                        })
                        .catch(function (e) { if (e && e.name === 'AbortError') return; window.location.href = url; })
                        .finally(function () { document.documentElement.classList.remove('akx-busy'); });
                }
                window.akxAjaxReload = function () { go(window.location.href, { push: false }); };

                // Link trong khu lọc / kết quả trỏ về chính trang danh sách (chip, phân trang, chip tag, Xoá lọc).
                document.addEventListener('click', function (e) {
                    var a = e.target.closest && e.target.closest('#akx-filters a[href], #akx-results a[href]');
                    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || a.target === '_blank') return;
                    if (!sameList(a.href)) return;
                    e.preventDefault();
                    go(a.href, { scroll: !!a.closest('#akx-results') });
                });
                // Gửi form lọc (Enter, ô chuyên đề đóng lại…).
                document.addEventListener('submit', function (e) {
                    var f = e.target;
                    if (!f.closest || !f.closest('#akx-filters') || (f.method || 'get').toLowerCase() !== 'get') return;
                    e.preventDefault();
                    clearTimeout(timer);
                    go(formUrl(f), { keepForm: true });
                });
                // Đổi ô chọn → lọc ngay; gõ ô tìm → đợi 400ms rồi lọc.
                document.addEventListener('change', function (e) {
                    var el = e.target;
                    if (!el.closest || !el.closest('#akx-filters form') || el.tagName !== 'SELECT') return;
                    clearTimeout(timer);
                    go(formUrl(el.form), { keepForm: true });
                });
                document.addEventListener('input', function (e) {
                    var el = e.target;
                    if (!el || el.id !== 'filter-q' || !el.form) return;
                    clearTimeout(timer);
                    timer = setTimeout(function () { go(formUrl(el.form), { keepForm: true }); }, 400);
                });
                window.addEventListener('popstate', function () {
                    if (document.getElementById('akx-results')) go(window.location.href, { push: false });
                });
            })();
        </script>
    @endpush
    @push('scripts')
        <script>
            (function () {
                var MAX = 65535;
                var topMax = {{ (int) ($orderMax ?? 0) }};
                var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
                var toast = document.getElementById('oiOrdToast');
                var reload = document.getElementById('oiOrdReload');
                var dirty = false; // đã gõ/bấm ＋− làm thứ tự trên màn hình lệch với danh sách
                var pageNo = {{ (int) ($pagination['page'] ?? 1) }};
                if (reload) reload.addEventListener('click', function () { if (window.akxAjaxReload) window.akxAjaxReload(); else window.location.reload(); });
                // SỬA 19/11 — trang/tổng số trang đọc lại từ #akx-results mỗi lần (danh sách tải bằng AJAX).
                function pgMeta(k, d) { var m = document.getElementById('akx-results'); return m ? (parseInt(m.dataset[k], 10) || d) : d; }
                window.akxOrdRefresh = function () { dirty = false; if (toast) toast.classList.remove('is-on'); pageNo = pgMeta('page', 1); refreshButtons(); };

                function boxes() { return Array.prototype.slice.call(document.querySelectorAll('[data-ord]')); }
                function clamp(n) { return Math.max(0, Math.min(MAX, n)); }
                function parse(box) {
                    var raw = String(box.querySelector('.oi-ord__in').value).trim();
                    if (!/^\d+$/.test(raw)) return null;
                    return clamp(parseInt(raw, 10));
                }
                function status(box, text, cls) {
                    var st = box.querySelector('.oi-ord__st');
                    st.textContent = text || '';
                    st.className = 'oi-ord__st' + (cls ? ' ' + cls : '');
                }
                function setValue(box, v) {
                    box.dataset.saved = String(v);
                    box.querySelector('.oi-ord__in').value = v;
                }
                // Nút "Đưa lên trước": dòng đầu trang 1 → "Đang ở đầu"; nếu số trên màn hình đã lệch
                // với danh sách (dirty) thì khoá cho tới khi bấm "Sắp xếp lại danh sách".
                function refreshButtons() {
                    var all = boxes();
                    var total = pgMeta('total', 0);
                    var lastPage = pgMeta('last', 1);
                    pageNo = pgMeta('page', 1);
                    all.forEach(function (box, i) {
                        var v = parseInt(box.dataset.saved, 10) || 0;
                        var btn = box.querySelector('[data-act="up"]');
                        var dn = box.querySelector('[data-act="down"]');
                        var atTop = i === 0 && pageNo === 1;
                        var atBottom = i === all.length - 1 && pageNo === lastPage;
                        // Thứ tự chỉ đổi được trong cùng một dạng bài: câu đầu/cuối nhóm dạng thì không có câu liền kề cùng dạng.
                        var myType = box.dataset.type || '';
                        var prevType = i > 0 ? all[i - 1].dataset.type : (btn.dataset.prevtype || '');
                        var nextType = i < all.length - 1 ? all[i + 1].dataset.type : (dn ? (dn.dataset.nexttype || '') : '');
                        var groupTop = !atTop && !!prevType && prevType !== myType;
                        var groupBottom = !atBottom && !!nextType && nextType !== myType;
                        btn.disabled = atTop || groupTop || dirty;
                        btn.textContent = atTop || groupTop ? 'Đang ở đầu' : 'Đưa lên trước';
                        btn.title = atTop ? 'Câu này đang đứng đầu danh sách'
                            : (groupTop ? 'Câu này đang đứng đầu dạng bài của nó'
                            : (dirty ? 'Bấm "Sắp xếp lại danh sách" trước khi chuyển vị trí' : 'Đưa câu này lên đứng ngay trước câu phía trên nó'));
                        if (dn) {
                            dn.disabled = atBottom || groupBottom || dirty;
                            dn.textContent = atBottom || groupBottom ? 'Đang ở cuối' : 'Đưa xuống dưới';
                            dn.title = atBottom ? 'Câu này đang đứng cuối danh sách'
                                : (groupBottom ? 'Câu này đang đứng cuối dạng bài của nó'
                                : (dirty ? 'Bấm "Sắp xếp lại danh sách" trước khi chuyển vị trí' : 'Đưa câu này xuống đứng ngay sau câu phía dưới nó'));
                        }
                        box.querySelector('.oi-ord__in').classList.toggle('is-set', v > 0);
                    });
                }
                function showToast(msg) {
                    if (!toast) return;
                    toast.querySelector('span').textContent = msg;
                    toast.classList.add('is-on');
                }
                function applySnapshot(j) {
                    topMax = parseInt(j.max, 10) || 0;
                    var vals = j.values || {};
                    boxes().forEach(function (box) {
                        var k = box.dataset.id;
                        if (vals[k] !== undefined) setValue(box, vals[k]);
                    });
                }

                function send(box, body) {
                    var seq = (box._seq = (box._seq || 0) + 1);
                    box.classList.add('is-busy');
                    status(box, 'Đang lưu…', '');
                    body.visible_ids = boxes().map(function (b) { return parseInt(b.dataset.id, 10); });
                    return fetch(box.dataset.href, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify(body)
                    }).then(function (res) {
                        return res.json().catch(function () { return {}; }).then(function (j) { return { ok: res.ok, j: j }; });
                    }).then(function (r) {
                        if (seq !== box._seq) return null; // đã có lần lưu mới hơn
                        box.classList.remove('is-busy');
                        if (!r.ok || !r.j || r.j.ok !== true) {
                            var msg = (r.j && r.j.errors && ((r.j.errors.value && r.j.errors.value[0]) || (r.j.errors.before_id && r.j.errors.before_id[0])))
                                || (r.j && r.j.message) || 'Lưu lỗi';
                            setValue(box, box.dataset.saved);
                            status(box, msg, 'is-err');
                            return null;
                        }
                        applySnapshot(r.j);
                        status(box, 'Đã lưu ✓', 'is-ok');
                        setTimeout(function () { if (seq === box._seq) status(box, '', ''); }, 1800);
                        return r.j;
                    }).catch(function () {
                        if (seq !== box._seq) return null;
                        box.classList.remove('is-busy');
                        setValue(box, box.dataset.saved);
                        status(box, 'Mất kết nối', 'is-err');
                        return null;
                    });
                }

                function commit(box) {
                    var v = parse(box);
                    if (v === null) { setValue(box, box.dataset.saved); return; }
                    box.querySelector('.oi-ord__in').value = v;
                    if (String(v) === box.dataset.saved || String(v) === box._pend) return;
                    box._pend = String(v);
                    send(box, { mode: 'set', value: v }).then(function (j) {
                        box._pend = null;
                        if (j) { dirty = true; showToast('Đã lưu thứ tự mới. Danh sách chưa xếp lại theo số mới.'); refreshButtons(); }
                    });
                }

                function moveUp(box) {
                    var all = boxes();
                    var i = all.indexOf(box);
                    var prev = i > 0 ? all[i - 1] : null;
                    var beforeId = prev ? prev.dataset.id : box.querySelector('[data-act="up"]').dataset.prev;
                    if (!beforeId) return;
                    send(box, { mode: 'before', before_id: parseInt(beforeId, 10) }).then(function (j) {
                        if (!j) return;
                        var row = box.closest('tr');
                        if (prev) {
                            // Đổi chỗ ngay trên màn hình: dòng này chen lên trước dòng phía trên.
                            row.parentNode.insertBefore(row, prev.closest('tr'));
                            row.classList.add('oi-ord-flash');
                            setTimeout(function () { row.classList.remove('oi-ord-flash'); }, 1400);
                            refreshButtons();
                        } else {
                            // Câu phía trên nằm ở trang trước → tải lại để thấy vị trí mới.
                            window.location.reload();
                        }
                    });
                }

                function moveDown(box) {
                    var all = boxes();
                    var i = all.indexOf(box);
                    var next = i < all.length - 1 ? all[i + 1] : null;
                    var afterId = next ? next.dataset.id : box.querySelector('[data-act="down"]').dataset.next;
                    if (!afterId) return;
                    send(box, { mode: 'after', after_id: parseInt(afterId, 10) }).then(function (j) {
                        if (!j) return;
                        var row = box.closest('tr');
                        if (next) {
                            // Đổi chỗ ngay trên màn hình: dòng này tụt xuống sau dòng phía dưới.
                            var nrow = next.closest('tr');
                            nrow.parentNode.insertBefore(row, nrow.nextSibling);
                            row.classList.add('oi-ord-flash');
                            setTimeout(function () { row.classList.remove('oi-ord-flash'); }, 1400);
                            refreshButtons();
                        } else {
                            // Câu phía dưới nằm ở trang sau → tải lại để thấy vị trí mới.
                            window.location.reload();
                        }
                    });
                }

                document.addEventListener('click', function (e) {
                    var btn = e.target.closest('[data-ord] [data-act]');
                    if (!btn || btn.disabled) return;
                    var box = btn.closest('[data-ord]');
                    var input = box.querySelector('.oi-ord__in');
                    var act = btn.dataset.act;
                    if (act === 'up') { moveUp(box); return; }
                    if (act === 'down') { moveDown(box); return; }
                    var cur = parse(box);
                    if (cur === null) cur = parseInt(box.dataset.saved, 10) || 0;
                    input.value = clamp(cur + (act === 'inc' ? 1 : -1));
                    // Bấm liên tiếp thì gộp lại: chỉ lưu sau khi dừng bấm 450ms.
                    clearTimeout(box._t);
                    status(box, '…', '');
                    box._t = setTimeout(function () { commit(box); }, 450);
                });
                document.addEventListener('keydown', function (e) {
                    if (!e.target.classList || !e.target.classList.contains('oi-ord__in')) return;
                    var box = e.target.closest('[data-ord]');
                    if (e.key === 'Enter') { e.preventDefault(); clearTimeout(box._t); commit(box); e.target.blur(); }
                    else if (e.key === 'Escape') { clearTimeout(box._t); setValue(box, box.dataset.saved); status(box, '', ''); e.target.blur(); }
                    else if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
                        e.preventDefault();
                        var cur = parse(box); if (cur === null) cur = parseInt(box.dataset.saved, 10) || 0;
                        e.target.value = clamp(cur + (e.key === 'ArrowUp' ? 1 : -1));
                        clearTimeout(box._t);
                        box._t = setTimeout(function () { commit(box); }, 450);
                    }
                });
                document.addEventListener('focusout', function (e) {
                    if (!e.target.classList || !e.target.classList.contains('oi-ord__in')) return;
                    var box = e.target.closest('[data-ord]');
                    clearTimeout(box._t);
                    commit(box);
                });
                refreshButtons();
            })();
        </script>
    @endpush
@endif
@endsection
