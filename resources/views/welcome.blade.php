@extends('layouts.guest')

{{-- SỬA 27/10 (khách: đổi tiêu đề + mô tả hiện khi gửi link qua Zalo/Facebook, tối ưu SEO). Tiêu đề có chữ "Onthi360"
     nên partials/seo KHÔNG gắn thêm đuôi " — Ôn Thi 360". --}}
{{-- SỬA 4/11 (khách: "SEO cho thêm chấm code online") — thêm cụm "chấm code online" vào tiêu đề, mô tả và từ khoá. --}}
@section('title', 'Tin học Onthi360 - Luyện thi Tin học, chấm code online: Học cùng mục tiêu, Vươn xa ước mơ')
@section('meta-keywords', 'Tin học Onthi360, onthi360, chấm code online, chấm bài lập trình online, online judge, luyện code C++, luyện code Python, luyện thi Tin học, lập trình thi đấu, HSG Tin học lớp 9, HSG Tin học lớp 12, thi tốt nghiệp THPT môn Tin học, bài tập Tin học, đề thi Tin học')
@section('meta-description', 'Tin học Onthi360 - Nền tảng học tập và luyện thi môn Tin học, chấm code online (C++, Python) tự động có kết quả ngay, lập trình thi đấu, HSG Tin học lớp 9, HSG Tin học lớp 12, Thi Tốt nghiệp THPT Quốc gia môn Tin học. Hệ thống bài tập, tài liệu, chuyên đề phong phú, chất lượng; Các giáo viên, chuyên gia uy tín hàng đầu; Hệ thống cuộc thi phong phú, cập nhật.')

@section('content')

@php
    $systemNotices = $systemNotices ?? [];
    $featuredMaterials = $featuredMaterials ?? [];
    $upcomingCompetitions = $upcomingCompetitions ?? [];
    $faqs = $faqs ?? [];
    $topStudents = $topStudents ?? ['title' => null, 'rows' => []];
    $learningSpace = $learningSpace ?? ['guest' => true];
    $bellItems = $bellItems ?? [];

    $heroSlides = [
        [
            'id' => 'hsg', 'tabTitle' => 'Giải HSG', 'tag' => '🏆 Đấu trường đỉnh cao',
            'tagStyle' => 'bg-amber-100/90 text-amber-800 border-amber-300',
            'subtitle' => 'Chinh phục HSG & Olympic Tin học',
            'description' => 'Học theo chuyên đề trọng tâm, luyện đề phân cấp và từng bước tiến tới đội tuyển.',
            'panelStyle' => 'border-[#EBCF73] bg-gradient-to-br from-[#FFF2BA]/94 via-[#FFF9E2]/92 to-white/86',
            'panelIconStyle' => 'border-[#E8C75D] bg-[#FFE89A] text-[#9A6508]',
            'itemIconStyle' => 'bg-[#FFF0B8] text-[#A86D08]',
            'panelIcon' => 'trophy',
            'highlights' => [
                ['label' => 'HSG Tin học lớp 9', 'icon' => 'book-open'],
                ['label' => 'HSG Quốc gia lớp 12', 'icon' => 'trophy'],
                ['label' => 'Olympic Tin học', 'icon' => 'code'],
                ['label' => 'Bồi dưỡng đội tuyển', 'icon' => 'award'],
            ],
            'defaultGoal' => 'Luyện thi HSG Tin học lớp 9',
            'bgImage' => asset('assets/hero-banner-hsg.jpg'),
        ],
        [
            'id' => 'chuyen-tin', 'tabTitle' => 'Chuyên Tin', 'tag' => '🎯 Mục tiêu trường Chuyên',
            'tagStyle' => 'bg-blue-100/90 text-blue-800 border-blue-300',
            'subtitle' => 'Tự tin đỗ lớp 10 Chuyên Tin',
            'description' => 'Củng cố thuật toán, rèn kỹ năng làm bài và luyện đề theo từng trường mục tiêu.',
            'panelStyle' => 'border-[#AFCFED] bg-gradient-to-br from-[#DDEEFF]/94 via-[#EEF7FF]/92 to-white/86',
            'panelIconStyle' => 'border-[#A5C9EA] bg-[#CFE8FF] text-[#17669E]',
            'itemIconStyle' => 'bg-[#DBEEFF] text-[#176AAB]',
            'panelIcon' => 'target',
            'highlights' => [
                ['label' => 'Chuyên KHTN', 'icon' => 'code'],
                ['label' => 'Chuyên Sư phạm', 'icon' => 'book-open'],
                ['label' => 'Chuyên Amsterdam', 'icon' => 'target'],
                ['label' => 'Chuyên tỉnh/TP', 'icon' => 'graduation-cap'],
            ],
            'defaultGoal' => 'Luyện thi vào lớp 10 chuyên Tin',
            'bgImage' => asset('assets/hero-banner-chuyen.jpg'),
        ],
        [
            'id' => 'tot-nghiep', 'tabTitle' => 'Tốt nghiệp 9+', 'tag' => '⚡ Bứt phá điểm 9+',
            'tagStyle' => 'bg-emerald-100/90 text-emerald-800 border-emerald-300',
            'subtitle' => 'Bứt phá điểm 9+ môn Tin học',
            'description' => 'Hệ thống hóa lý thuyết, luyện đề bám cấu trúc kỳ thi 2025–2026 và theo dõi tiến bộ.',
            'panelStyle' => 'border-[#A9DDC9] bg-gradient-to-br from-[#D9F6EA]/94 via-[#ECFBF5]/92 to-white/86',
            'panelIconStyle' => 'border-[#98D7BE] bg-[#C9EFDF] text-[#14785A]',
            'itemIconStyle' => 'bg-[#D8F4E8] text-[#168062]',
            'panelIcon' => 'bar-chart',
            'highlights' => [
                ['label' => 'Mục tiêu 9+', 'icon' => 'target'],
                ['label' => '100+ đề bám cấu trúc', 'icon' => 'file-text'],
                ['label' => 'Lý thuyết trọng tâm', 'icon' => 'book-open'],
                ['label' => 'Chấm điểm tự động', 'icon' => 'bar-chart'],
            ],
            'defaultGoal' => 'Ôn thi tốt nghiệp môn Tin học',
            'bgImage' => asset('assets/hero-banner-totnghiep.jpg'),
        ],
        [
            'id' => 'du-hoc', 'tabTitle' => 'Du học & AP CS', 'tag' => '✈️ Vươn ra thế giới',
            'tagStyle' => 'bg-purple-100/90 text-purple-800 border-purple-300',
            'subtitle' => 'Sẵn sàng cho AP CS, USACO & học bổng',
            'description' => 'Xây nền thuật toán, luyện chuẩn quốc tế và hoàn thiện hồ sơ công nghệ có định hướng.',
            'panelStyle' => 'border-[#CDBDEB] bg-gradient-to-br from-[#E9E0FA]/94 via-[#F5F0FF]/92 to-white/86',
            'panelIconStyle' => 'border-[#C7B4E8] bg-[#DFD1F6] text-[#7050A5]',
            'itemIconStyle' => 'bg-[#EBE2FA] text-[#7653AD]',
            'panelIcon' => 'graduation-cap',
            'highlights' => [
                ['label' => 'USACO Bronze–Gold', 'icon' => 'code'],
                ['label' => 'AP Computer Science A', 'icon' => 'book-open'],
                ['label' => 'Portfolio công nghệ', 'icon' => 'file-text'],
                ['label' => 'Định hướng học bổng', 'icon' => 'graduation-cap'],
            ],
            'defaultGoal' => 'Học trước chương trình Tin học để du học',
            'bgImage' => asset('assets/hero-banner-duhoc.jpg'),
        ],
    ];

    // [HOME-05A] 5 thẻ "Chương trình học nổi bật" — mỗi thẻ dẫn sang đúng trang thật.
    $featuredPrograms = [
        ['title' => 'Bài tập tự luyện', 'desc' => 'Hệ thống bài tập tự luyện phong phú theo từng chuyên đề từ cơ bản đến nâng cao', 'btnText' => 'Luyện tập ngay', 'bgClass' => 'from-[#EAF4FE] to-[#D8EAFD] border-[#BAE0FD]', 'image' => asset('assets/course-img-1.jpg'), 'href' => route('practice.index')],
        ['title' => 'Tài liệu', 'desc' => 'Sách, chuyên đề, bộ đề, giáo viên và chuyên gia uy tín hỗ trợ và đồng hành', 'btnText' => 'Khám phá', 'bgClass' => 'from-[#E8FBF6] to-[#D0F5E7] border-[#A7F3D0]', 'image' => asset('assets/course-img-2.jpg'), 'href' => route('materials.index')],
        ['title' => 'Lớp học', 'desc' => 'Lớp học chuyên nghiệp, quản lý và theo dõi tiến độ học sinh chuẩn mực', 'btnText' => 'Vào lớp học', 'bgClass' => 'from-[#F3EFFF] to-[#E5DEFF] border-[#DDD6FE]', 'image' => asset('assets/course-img-3.jpg'), 'href' => route('courses.index')],
        ['title' => 'Giáo viên & Chuyên gia', 'desc' => 'Đội ngũ giáo viên chuyên nghiệp & chuyên gia uy tín đồng hành tận tâm', 'btnText' => 'Xem đội ngũ', 'bgClass' => 'from-[#FFF7E6] to-[#FEEAD0] border-[#FED7AA]', 'image' => asset('assets/course-img-4.jpg'), 'href' => route('teachers.index')],
        ['title' => 'Cuộc thi', 'desc' => 'Cuộc thi, khảo sát được tổ chức thường xuyên và công bằng', 'btnText' => 'Tìm hiểu', 'bgClass' => 'from-[#E6F7FF] to-[#CCEFFF] border-[#BAE6FD]', 'image' => asset('assets/course-img-5.jpg'), 'href' => route('competitions.index')],
    ];

    $learningPathCards = $learningPathCards ?? [];
    $stepFallbackImages = ['step-1.jpg', 'step-2.jpg', 'step-3.jpg', 'step-4.jpg', 'step-5.jpg'];

    if (! \App\Services\Public\LearningPathService::PUBLIC_ENABLED) {
        $learningSteps = [
            ['step' => '1. Lựa chọn mục tiêu', 'desc' => 'Chọn mục tiêu lớp phù hợp', 'img' => asset('assets/step-1.jpg'), 'href' => route('courses.index')],
            ['step' => '2. Chọn lộ trình phù hợp', 'desc' => 'Học theo năng lực & mục tiêu', 'img' => asset('assets/step-2.jpg'), 'href' => route('courses.index')],
            ['step' => '3. Luyện tập & học liệu', 'desc' => 'Bài tập, giáo trình, chuyên đề', 'img' => asset('assets/step-3.jpg'), 'href' => route('practice.index')],
            ['step' => '4. Lớp học & giáo viên', 'desc' => 'Học cùng giáo viên, nhận hỗ trợ', 'img' => asset('assets/step-4.jpg'), 'href' => route('teachers.index')],
            ['step' => '5. Thi & Đánh giá', 'desc' => 'Cuộc thi, đánh giá phát năng lực', 'img' => asset('assets/step-5.jpg'), 'href' => route('competitions.index')],
        ];
    } else {
        $learningSteps = [];
        foreach ($learningPathCards as $i => $card) {
            $learningSteps[] = [
                'step' => ($i + 1).'. '.$card['title'],
                'desc' => $card['goal'] ?: ($card['gradeLabel'].' · '.$card['stepCount'].' bậc'),
                'meta' => $card['gradeLabel'].' · '.$card['stepCount'].' bậc'.($card['totalSessions'] > 0 ? ' · '.$card['totalSessions'].' buổi' : ''),
                'img' => $card['coverUrl'] ?: asset('assets/'.$stepFallbackImages[$i % count($stepFallbackImages)]),
                'href' => $card['href'],
            ];
        }
    }

    $testimonials = $testimonials ?? [];

    $homeTestimonialFallback = false;
    $testimonialsAreSamples = $homeTestimonialFallback && count($testimonials) === 0;

    if ($testimonialsAreSamples) {
        $testimonials = [
            ['quote' => '“ Nhờ Ôn Thi 360, mình tự tin hơn rất nhiều trong học tập và đạt kết quả tốt ở kỳ thi HSG cấp tỉnh. Nền tảng giúp mình có lộ trình rõ ràng và bài tập chất lượng. ”', 'author' => 'Nguyễn Hà Phương', 'role' => 'Học sinh lớp 12', 'banner' => asset('assets/testi-banner-1.jpg'), 'avatar' => asset('assets/testi-av-1.png'), 'rating' => null, 'verified' => false, 'publishedAt' => null],
            ['quote' => '“ Tôi rất yên tâm khi con học tại Ôn Thi 360. Con tiến bộ rõ rệt, chúng tôi có thể theo dõi tiến độ và nhận được sự hỗ trợ tận tình từ đội ngũ giáo viên. ”', 'author' => 'Chị Trần Thị Mai', 'role' => 'Phụ huynh học sinh', 'banner' => asset('assets/testi-banner-2.jpg'), 'avatar' => asset('assets/testi-av-2.png'), 'rating' => null, 'verified' => false, 'publishedAt' => null],
            ['quote' => '“ Ôn Thi 360 là nền tảng hữu ích, giúp học sinh tiếp cận kiến thức Tin học một cách hệ thống, hiện đại và hiệu quả. ”', 'author' => 'Thầy Lê Minh Đức', 'role' => 'Giáo viên Tin học', 'banner' => asset('assets/testi-banner-3.jpg'), 'avatar' => asset('assets/testi-av-3.png'), 'rating' => null, 'verified' => false, 'publishedAt' => null],
        ];
    }

    $showLearningPathMenu = \App\Services\Public\LearningPathService::PUBLIC_ENABLED;

    $homeSideNav = [
        ['label' => 'Trang chủ', 'route' => 'home', 'icon' => 'home'],
        ...($showLearningPathMenu ? [['label' => 'Lộ trình', 'route' => 'learningPaths.index', 'icon' => 'route']] : []),
        ['label' => 'Lớp học', 'route' => 'courses.index', 'icon' => 'book-open'],
        ['label' => 'Luyện tập', 'route' => 'practice.index', 'icon' => 'code'],
        ['label' => 'Tài liệu', 'route' => 'materials.index', 'icon' => 'file-text'],
        ['label' => 'Cuộc thi', 'route' => 'competitions.index', 'icon' => 'trophy'],
        ['label' => 'Bảng xếp hạng', 'route' => 'leaderboard.index', 'icon' => 'bar-chart-2'],
        ['label' => 'Giáo viên & chuyên gia', 'route' => 'teachers.index', 'icon' => 'users'],
        ['label' => 'Thông tin', 'route' => 'info.index', 'icon' => 'info'],
    ];

    $homeState = [
        'noticeCount' => max(count($systemNotices), 1),
        'slideCount' => count($heroSlides),
        'courseCount' => count($featuredPrograms),
        'pathCount' => count($learningSteps),
        'grades' => ['Lớp 10', 'Lớp 9', 'Lớp 11', 'Lớp 12'],
        'goals' => array_column($heroSlides, 'defaultGoal'),
        'activeRole' => $learningSpace['defaultRole'] ?? 'student',
        'heroImages' => array_column($heroSlides, 'bgImage'),
        'heroAlts' => array_map(fn ($slide) => $slide['subtitle'].'. '.$slide['description'], $heroSlides),
        'coursePicker' => $coursePicker ?? ['grades' => [], 'courses' => []],
        'coursesHref' => route('courses.index'),
        'pathPicker' => $pathPicker ?? ['paths' => [], 'grades' => [], 'indexHref' => route('learningPaths.index'), 'showLanguage' => false],
    ];
@endphp

<div class="max-w-[1780px] w-full mx-auto px-3 sm:px-5 lg:px-6 2xl:px-10 py-3 sm:py-5">
<div x-data="onthiHomePage({{ Js::from($homeState) }})" class="home-typography flex flex-col gap-4 sm:gap-5 animate-fadeIn">

    @if (count($systemNotices) > 0)
        <div @mouseenter="noticePaused = true" @mouseleave="noticePaused = false"
             @focusin="noticePaused = true" @focusout="noticePaused = false"
             aria-label="Thông báo hệ thống"
             class="relative flex items-center justify-between overflow-hidden rounded-2xl border border-[#4A7890] bg-[#285B78] px-3.5 py-2.5 text-white shadow-[0_3px_10px_rgba(40,91,120,0.13)] transition-colors duration-500 sm:px-5 sm:py-3">
            <div class="flex items-center gap-2 sm:gap-3 overflow-hidden text-xs sm:text-[13px] min-w-0">
                <span class="absolute bottom-2 left-0 top-2 w-1 rounded-r-full bg-amber-300" aria-hidden="true"></span>
                <span class="flex h-5 w-5 shrink-0 items-center justify-center text-amber-300 animate-pulse" aria-hidden="true">
                    <x-lucide name="bell" class="h-4 w-4" />
                </span>
                <span class="shrink-0 text-xs font-bold text-white sm:text-sm">Thông báo hệ thống</span>
                <span class="text-sky-200">|</span>
                @foreach ($systemNotices as $i => $n)
                    <span x-show="noticeIndex === {{ $i }}" x-cloak
                          class="hidden shrink-0 items-center rounded-full border border-white/20 bg-white/10 px-2 py-0.5 text-[10px] font-bold leading-tight text-sky-50 animate-fadeIn sm:inline-flex">{{ $n['category'] }}</span>
                @endforeach
                @foreach ($systemNotices as $i => $n)
                    <a x-show="noticeIndex === {{ $i }}" x-cloak href="{{ $n['href'] }}" aria-live="polite"
                       class="min-w-0 truncate text-xs font-medium text-white animate-fadeIn hover:underline sm:text-sm">{{ $n['message'] }}</a>
                @endforeach
            </div>
            <div class="ml-2 flex shrink-0 items-center gap-1 text-sky-200 sm:gap-2">
                <button type="button" aria-label="Thông báo trước" @click="prevNotice()"
                        class="cursor-pointer rounded-full p-1 transition-colors hover:bg-white/15 hover:text-white">
                    <x-lucide name="chevron-left" class="w-4 h-4 sm:w-5 sm:h-5" />
                </button>
                <span class="hidden min-w-7 text-center text-[10px] font-semibold tabular-nums text-sky-200 sm:inline"
                      x-text="(noticeIndex + 1) + '/' + noticeCount"></span>
                <button type="button" aria-label="Thông báo tiếp theo" @click="nextNotice()"
                        class="cursor-pointer rounded-full p-1 transition-colors hover:bg-white/15 hover:text-white">
                    <x-lucide name="chevron-right" class="w-4 h-4 sm:w-5 sm:h-5" />
                </button>
            </div>
        </div>
    @endif

    <div data-section="HOME-MAIN-GRID" class="grid grid-cols-1 gap-3.5 sm:gap-4 xl:gap-5 2xl:gap-6 items-start">
        <div class="home-left-center-grid">

        <aside data-section="HOME-02-LEFT-SIDEBAR" class="hidden lg:flex flex-col gap-3.5 xl:gap-4 shrink-0">
            <div class="bg-white rounded-3xl p-3 border border-sky-100 shadow-[0_2px_8px_rgba(0,100,220,0.04)] flex flex-col gap-1.5">
                @foreach ($homeSideNav as $item)
                    @php $isSelected = request()->routeIs($item['route']); @endphp
                    <a href="{{ route($item['route']) }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs 2xl:text-[13px] font-semibold leading-snug transition-all text-left cursor-pointer {{ $isSelected ? 'bg-[#E6F3FF] text-[#0066CC] font-bold shadow-2xs' : 'text-slate-700 hover:bg-sky-50 hover:text-blue-600' }}">
                        <x-lucide :name="$item['icon']" class="w-4 h-4 xl:w-4.5 xl:h-4.5 shrink-0 {{ $isSelected ? 'text-[#0066CC]' : 'text-blue-600' }}" />
                        <span class="whitespace-nowrap truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>

            <a href="{{ route('courses.index') }}"
               class="bg-white rounded-3xl overflow-hidden border border-sky-100 shadow-[0_2px_8px_rgba(0,100,220,0.04)] cursor-pointer hover:shadow-md transition-all group block">
                <img src="{{ asset('assets/sidebar-plane.jpg') }}" alt="Cùng nhau kiến tạo tương lai số"
                     class="w-full object-cover group-hover:scale-102 transition-transform duration-300">
            </a>

            <a data-section="HOME-02C-TEACHER-CARD" href="{{ route('teachers.index') }}"
               class="relative block min-h-[190px] xl:min-h-[205px] overflow-hidden rounded-3xl border border-sky-200/90 bg-gradient-to-br from-white via-[#F3FAFF] to-[#E4F3FF] p-3.5 shadow-[0_8px_24px_rgba(0,100,220,0.09)] transition-all duration-300 hover:-translate-y-0.5 hover:border-blue-300 hover:shadow-[0_12px_30px_rgba(0,100,220,0.14)] cursor-pointer group">
                <span class="absolute -right-8 -top-8 h-24 w-24 rounded-full bg-sky-200/35 blur-sm transition-transform duration-500 group-hover:scale-125"></span>
                <span class="absolute -bottom-10 -left-8 h-24 w-24 rounded-full bg-blue-100/60 blur-md"></span>

                <div class="relative z-10 flex min-h-[160px] xl:min-h-[175px] flex-col">
                    <div class="flex items-center gap-2.5 text-left">
                        <div class="relative shrink-0">
                            <span class="absolute inset-0 rounded-full bg-gradient-to-br from-amber-300 to-blue-500 blur-[2px] opacity-70"></span>
                            <img src="{{ asset('assets/testi-av-3.png') }}" alt="Thầy Nguyễn Tiến Thành" loading="lazy" decoding="async"
                                 class="relative w-11 h-11 rounded-full border-2 border-white object-cover shadow-md transition-transform duration-300 group-hover:scale-105">
                            <span class="absolute -bottom-0.5 -right-0.5 flex h-4 w-4 items-center justify-center rounded-full border-2 border-white bg-blue-600 text-white">
                                <x-lucide name="award" class="h-2.5 w-2.5" />
                            </span>
                        </div>
                        <div class="min-w-0 flex-1">
                            {{-- SỬA 14/10 (khách: "sửa giống in đúc UI tôi gửi — Thầy Nguyễn Tiến Thành") — đúng chữ của
                                 education-main/src/components/HomePage.jsx (thẻ giáo viên cột trái). --}}
                            <h5 class="type-card-title text-[#073B78] group-hover:text-blue-600 transition-colors">Thầy Nguyễn Tiến Thành</h5>
                            <p class="type-meta mt-0.5 text-slate-500">Giáo viên trường THPT<br>Chuyên Thái Bình</p>
                        </div>
                    </div>

                    <div class="my-3 h-px bg-gradient-to-r from-transparent via-sky-300 to-transparent"></div>

                    <div class="relative flex-1 px-2 text-center">
                        <x-lucide name="sparkles" class="absolute -left-0.5 top-0 h-3.5 w-3.5 text-amber-400" />
                        <span class="absolute -right-1 -top-3 select-none text-4xl font-black leading-none text-blue-100">“</span>
                        <p class="font-script relative text-[17px] xl:text-[19px] font-bold leading-[1.15] text-[#07549A] transition-colors group-hover:text-blue-700">
                            Kiến thức là chìa khóa<br>mở ra tương lai
                        </p>
                        <svg class="mx-auto mt-1 h-2 w-24 text-sky-500" viewBox="0 0 100 8" fill="none" aria-hidden="true">
                            <path d="M3 6C25 2 58 1 97 3" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    </div>
                </div>
            </a>
        </aside>

        <main data-section="HOME-CENTER-CONTENT" class="flex flex-col gap-4 sm:gap-5 min-w-0">

            <section id="hero" @mouseenter="slidePaused = true" @mouseleave="slidePaused = false"
                     @focusin="slidePaused = true" @focusout="slidePaused = false"
                     class="relative rounded-3xl border border-sky-200/90 shadow-[0_12px_40px_rgba(0,100,220,0.09)] overflow-hidden p-4 sm:p-6 lg:p-7 min-h-[340px] sm:min-h-[380px] lg:min-h-[390px] flex flex-col justify-between group/hero">
                <img :src="heroImages[slideIndex]" :alt="heroAlts[slideIndex]"
                     src="{{ $heroSlides[0]['bgImage'] }}" alt="{{ $heroSlides[0]['subtitle'] }}. {{ $heroSlides[0]['description'] }}"
                     loading="eager" decoding="async" fetchpriority="high"
                     class="absolute inset-0 z-0 h-full w-full object-cover object-right pointer-events-none select-none">

                <div class="absolute inset-0 z-0 pointer-events-none bg-[linear-gradient(90deg,rgba(255,255,255,0.96)_0%,rgba(255,255,255,0.82)_72%,rgba(255,255,255,0.3)_100%)] sm:bg-gradient-to-r sm:from-white/95 sm:via-white/70 sm:to-transparent"></div>

                <div class="relative z-10 mb-3 max-w-full overflow-x-auto no-scrollbar">
                    <div class="flex w-max min-w-full items-center gap-0.5 rounded-2xl border border-white/80 bg-white/62 p-1 shadow-[0_3px_14px_rgba(31,91,139,0.07)] backdrop-blur-md sm:w-full">
                        @foreach ($heroSlides as $i => $slide)
                            <button type="button" @click="selectSlide({{ $i }})" :aria-pressed="slideIndex === {{ $i }}"
                                    class="relative flex h-7 min-w-[104px] flex-1 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-xl px-2.5 text-[11px] font-semibold transition-all cursor-pointer xl:text-xs"
                                    :class="slideIndex === {{ $i }} ? 'bg-[#07549A] text-white shadow-[0_3px_9px_rgba(7,84,154,0.22)]' : 'text-[#4F6C85] hover:bg-white/75 hover:text-[#07549A]'">
                                <span>{{ $slide['tabTitle'] }}</span>
                                <span x-show="slideIndex === {{ $i }}" x-cloak class="hidden h-1.5 w-1.5 rounded-full bg-amber-300 sm:inline-block"></span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="relative z-10 grid w-full my-auto">
                    @foreach ($heroSlides as $i => $slide)
                        <div :aria-hidden="slideIndex !== {{ $i }}"
                             class="col-start-1 row-start-1 flex w-full max-w-[92%] flex-col gap-2 transition-opacity duration-500 sm:max-w-[64%] lg:max-w-[60%] xl:max-w-[58%]"
                             :class="slideIndex === {{ $i }} ? 'visible opacity-100' : 'invisible pointer-events-none opacity-0'">
                            <div class="flex min-w-0 items-center gap-2">
                                <span class="inline-flex shrink-0 items-center gap-1 whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-bold border shadow-2xs {{ $slide['tagStyle'] }}">{{ $slide['tag'] }}</span>
                                <span class="hidden min-w-0 truncate text-[10px] font-medium text-slate-400 2xl:inline">• Lộ trình chuẩn quốc gia & quốc tế</span>
                            </div>

                            <div class="flex items-center gap-2">
                                <h1 class="type-hero-brand text-[#0050A0] drop-shadow-[0_1px_2px_rgba(255,255,255,0.9)] flex items-center gap-2">
                                    <span>Ôn Thi</span>
                                    <span class="text-[#F59E0B] relative inline-block">360
                                        <svg class="absolute -bottom-1 -left-2 w-[115%] h-5 text-[#F59E0B] pointer-events-none" viewBox="0 0 80 20" fill="none">
                                            <ellipse cx="40" cy="10" rx="36" ry="6" stroke="currentColor" stroke-width="2.5" stroke-dasharray="45 8" transform="rotate(-8 40 10)" />
                                        </svg>
                                    </span>
                                </h1>
                            </div>

                            <h2 class="type-hero-title text-[#0F3A7A]">{{ $slide['subtitle'] }}</h2>
                            <p class="type-body max-w-[34rem] font-medium text-[#526E88]">{{ $slide['description'] }}</p>

                            <div class="mt-1.5 max-w-[34rem] rounded-2xl border p-2.5 shadow-[0_5px_18px_rgba(38,91,128,0.1)] backdrop-blur-md {{ $slide['panelStyle'] }}">
                                <div class="mb-2 flex items-center justify-between gap-2 border-b border-white/80 pb-2">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border shadow-sm {{ $slide['panelIconStyle'] }}">
                                            <x-lucide :name="$slide['panelIcon']" class="h-3.5 w-3.5" />
                                        </span>
                                        <span class="truncate text-[10px] font-extrabold uppercase tracking-[0.055em] text-[#31536F]">Nội dung lộ trình</span>
                                    </div>
                                    <span class="shrink-0 rounded-full border border-white/90 bg-white/68 px-2 py-0.5 text-[10px] font-bold text-[#607A91]">4 trọng tâm</span>
                                </div>
                                <div class="grid grid-cols-2 gap-1.5">
                                    @foreach ($slide['highlights'] as $h)
                                        <div class="flex min-w-0 items-center gap-1.5 rounded-lg border border-white/70 bg-white/52 px-1.5 py-1">
                                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md {{ $slide['itemIconStyle'] }}">
                                                <x-lucide :name="$h['icon']" class="h-3 w-3" />
                                            </span>
                                            <span class="text-[10px] font-semibold leading-[1.3] text-[#294D69] sm:text-[10.5px]">{{ $h['label'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="absolute bottom-3.5 right-4 sm:bottom-4 sm:right-5 z-20 flex items-center gap-1 rounded-full border border-white/80 bg-white/82 px-1.5 py-1 shadow-[0_5px_18px_rgba(15,58,122,0.16)] backdrop-blur-md">
                    <button type="button" @click="prevSlide()" aria-label="Ảnh trước"
                            class="flex h-7 w-7 items-center justify-center rounded-full text-[#42617E] transition-all hover:bg-white hover:text-[#07549A] hover:shadow-sm active:scale-95 cursor-pointer">
                        <x-lucide name="chevron-left" class="h-4 w-4" />
                    </button>
                    <div class="flex items-center gap-1 px-0.5" aria-label="Vị trí ảnh trình chiếu">
                        @foreach ($heroSlides as $i => $slide)
                            <button type="button" @click="selectSlide({{ $i }})" aria-label="Chuyển đến ảnh {{ $i + 1 }}"
                                    class="h-1.5 rounded-full transition-all duration-300 cursor-pointer"
                                    :class="slideIndex === {{ $i }} ? 'w-5 bg-[#07549A]' : 'w-1.5 bg-[#A9BCCB] hover:bg-[#6E8CA5]'"></button>
                        @endforeach
                    </div>
                    <button type="button" @click="nextSlide()" aria-label="Ảnh tiếp theo"
                            class="flex h-7 w-7 items-center justify-center rounded-full bg-[#07549A] text-white shadow-sm transition-all hover:bg-[#06447D] active:scale-95 cursor-pointer">
                        <x-lucide name="chevron-right" class="h-4 w-4" />
                    </button>
                </div>
            </section>

            {{-- SỬA 30/9 (2) — oi-pick-card: đặt z-index cho cả thẻ, nếu không bảng chọn thả
                 xuống sẽ bị thẻ "Nội dung học" ngay dưới (vẽ sau nên nằm trên) che mất. --}}
            <section class="oi-pick-card rounded-[22px] border border-[#DFEBF0] bg-white px-3.5 py-3 sm:px-4 shadow-[0_5px_20px_rgba(45,96,145,0.045)]">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-[#CDE8EC] bg-[#E9F7F8] text-[#23869B]">
                            <x-lucide name="target" class="h-[18px] w-[18px]" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="type-section-title">Chọn mục tiêu hoặc lộ trình của bạn</h3>
                            <p class="mt-0.5 truncate text-[11px] font-normal leading-snug text-[#71869A]">Gợi ý phù hợp theo năng lực và định hướng học tập</p>
                        </div>
                    </div>

                    {{-- SỬA 30/9 (2) — khách: "cho kiểu chọn lớp thì nó xổ ra danh sách dropdown".
                         Trước đây mỗi lần bấm là nhảy sang khối kế tiếp, muốn về Lớp 6 phải bấm
                         7 lần và không nhìn thấy trước có những khối nào. Giờ bấm một cái ra cả
                         danh sách, chọn thẳng khối mình cần. --}}
                    <div class="relative shrink-0" @click.outside="gradeOpen = false" @keydown.escape.window="gradeOpen = false">
                        <button type="button" @click="openGrade()" aria-haspopup="listbox"
                                :aria-expanded="gradeOpen ? 'true' : 'false'" aria-label="Chọn khối lớp"
                                class="group flex h-8 w-full items-center gap-1.5 rounded-xl border bg-[#F8FAFB] px-2.5 text-left transition-all hover:border-[#BFDDE4] hover:bg-[#F2F8F9] cursor-pointer"
                                :class="gradeOpen ? 'border-[#BFDDE4] bg-white' : 'border-[#DCE8ED]'">
                            <x-lucide name="graduation-cap" class="h-3.5 w-3.5 text-[#23869B]" />
                            <span class="text-[11px] font-bold leading-none text-[#123B68]" x-text="grade || 'Chọn khối'"></span>
                            <span class="oi-pick-caret flex" :class="gradeOpen ? 'oi-flip' : ''">
                                <x-lucide name="chevron-down" class="h-3 w-3 text-[#8BA0B5] transition-colors group-hover:text-[#126F91]" />
                            </span>
                        </button>

                        <div x-show="gradeOpen" x-cloak x-transition.opacity
                             class="oi-pick-menu oi-pick-menu--grade" role="listbox" aria-label="Danh sách khối lớp">
                            <p class="oi-pick-head">Khối lớp</p>
                            <template x-for="(g, i) in grades" :key="'grade-' + i">
                                <button type="button" role="option" @click="pickGrade(i)"
                                        :aria-selected="gradeIndex === i ? 'true' : 'false'"
                                        class="oi-pick-item" :class="gradeIndex === i ? 'is-on' : ''">
                                    <span class="oi-pick-item__body">
                                        <span class="oi-pick-item__text" x-text="g"></span>
                                    </span>
                                    <span class="oi-pick-item__tick" x-show="gradeIndex === i">
                                        <x-lucide name="check" class="h-3.5 w-3.5" />
                                    </span>
                                </button>
                            </template>
                            <p x-show="grades.length === 0" class="oi-pick-empty">Chưa có khối lớp nào</p>
                        </div>
                    </div>
                </div>

                <div class="mt-2.5 flex flex-col gap-2 sm:flex-row sm:items-center">
                    {{-- SỬA 30/9 (2) — ô "Mục tiêu" cũng thả danh sách. Danh sách này LỌC THEO KHỐI
                         đang chọn ở trên (getter coursesForGrade trong partials/home-script), nên
                         đổi khối là danh sách lộ trình đổi theo ngay — đúng yêu cầu của khách. --}}
                    <div class="relative min-w-0 flex-1" @click.outside="goalOpen = false" @keydown.escape.window="goalOpen = false">
                        <button type="button" @click="openGoal()" aria-haspopup="listbox"
                                :aria-expanded="goalOpen ? 'true' : 'false'" aria-label="Chọn lộ trình học"
                                class="group flex min-h-[42px] h-auto w-full min-w-0 items-center gap-2 rounded-xl border bg-[#F8FAFB] px-2.5 py-2 text-left transition-all hover:border-[#C6E0E6] hover:bg-[#F3F8F9] cursor-pointer"
                                :class="goalOpen ? 'border-[#BFDDE4] bg-white' : 'border-[#DFEAEE]'">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#E7F5F6] text-[#23869B]">
                                <x-lucide name="target" class="h-3.5 w-3.5" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-[10px] font-semibold leading-none text-[#71869A]">Mục tiêu</span>
                                <span class="mt-1 block whitespace-normal break-words text-xs sm:text-[13px] font-semibold leading-tight text-[#123B68]"
                                      x-text="goal || 'Chọn lộ trình phù hợp'"></span>
                            </span>
                            <span class="oi-pick-caret flex shrink-0" :class="goalOpen ? 'oi-flip' : ''">
                                <x-lucide name="chevron-down" class="h-3.5 w-3.5 text-[#8BA0B5] transition-colors group-hover:text-[#126F91]" />
                            </span>
                        </button>

                        <div x-show="goalOpen" x-cloak x-transition.opacity
                             class="oi-pick-menu oi-pick-menu--goal" role="listbox" aria-label="Danh sách lộ trình">
                            <p class="oi-pick-head">
                                Lộ trình cho <span class="oi-pick-head__grade" x-text="grade"></span>
                            </p>
                            <template x-for="(row, i) in goalRows" :key="'goal-' + i">
                                <button type="button" role="option" @click="pickGoal(i)"
                                        :aria-selected="goalIndex === i ? 'true' : 'false'"
                                        class="oi-pick-item oi-pick-item--goal" :class="goalIndex === i ? 'is-on' : ''">
                                    <span class="oi-pick-item__body">
                                        <span class="oi-pick-item__text" x-text="row.goal"></span>
                                        <span class="oi-pick-item__sub" x-show="row.sub" x-text="row.sub"></span>
                                    </span>
                                    <span class="oi-pick-item__tick" x-show="goalIndex === i">
                                        <x-lucide name="check" class="h-3.5 w-3.5" />
                                    </span>
                                </button>
                            </template>
                            <p x-show="goalRows.length === 0" class="oi-pick-empty">
                                Khối này chưa có lộ trình nào, bạn chọn khối khác nhé.
                            </p>
                        </div>
                    </div>

                    <a href="{{ route('courses.index') }}" :href="pickerHref"
                       class="flex h-10 shrink-0 items-center justify-center gap-1.5 rounded-xl border border-[#ECD78F] bg-[#FFF4C7] px-4 text-xs font-bold text-[#765C18] shadow-[0_2px_7px_rgba(183,143,37,0.09)] transition-all hover:border-[#DFC56F] hover:bg-[#FFEDAA] active:scale-[0.98]">
                        <span>Xem lộ trình</span>
                        <x-lucide name="chevron-right" class="h-3.5 w-3.5" />
                    </a>
                </div>
            </section>

            {{-- ══════ [HOME-05] NỘI DUNG HỌC ══════ --}}
            <div @mouseenter="mainTabPaused = true" @mouseleave="mainTabPaused = false"
                 class="mt-3.5 rounded-[28px] border border-[#DFEBF4] bg-white p-3.5 sm:p-4 shadow-[0_7px_26px_rgba(45,96,145,0.055)]">
                <div class="mb-2.5 flex flex-col gap-2 border-b border-[#E7EFF5] pb-2.5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex w-full items-center gap-1 rounded-2xl bg-[#F3F8FA] p-1 sm:w-fit overflow-x-auto no-scrollbar">
                        <button type="button" @click="mainTab = 'courses'"
                                class="flex items-center gap-2 whitespace-nowrap rounded-xl border px-3 py-2 text-xs sm:text-[13px] font-bold leading-snug transition-all cursor-pointer"
                                :class="mainTab === 'courses' ? 'border-[#CBE7EE] bg-white text-[#123B68] shadow-[0_2px_8px_rgba(34,126,151,0.08)]' : 'border-transparent text-[#71869A] hover:bg-white/70 hover:text-[#123B68]'">
                            <img src="{{ asset('assets/badge-courses.png') }}" alt="" class="w-[18px] h-[18px] object-contain">
                            <span>Chương trình học nổi bật</span>
                        </button>
                        <button type="button" @click="mainTab = 'path'"
                                class="flex items-center gap-2 whitespace-nowrap rounded-xl border px-3 py-2 text-xs sm:text-[13px] font-bold leading-snug transition-all cursor-pointer"
                                :class="mainTab === 'path' ? 'border-[#CBE7EE] bg-white text-[#123B68] shadow-[0_2px_8px_rgba(34,126,151,0.08)]' : 'border-transparent text-[#71869A] hover:bg-white/70 hover:text-[#123B68]'">
                            <img src="{{ asset('assets/badge-path.png') }}" alt="" class="w-[18px] h-[18px] object-contain">
                            <span>Lộ trình học chuyên nghiệp</span>
                        </button>
                    </div>

                    <div class="flex w-full items-center justify-end gap-1.5 sm:w-auto">
                        <span class="mr-0.5 min-w-7 text-center text-[11px] font-semibold leading-snug text-[#71869A]"
                              x-text="(carouselIndex + 1) + '/' + carouselCount"></span>
                        <a :href="mainTab === 'courses' ? '{{ route('courses.index') }}' : '{{ route('practice.index') }}'"
                           href="{{ route('courses.index') }}"
                           class="hidden shrink-0 items-center gap-1 rounded-full px-2 py-1.5 text-[11.5px] font-bold leading-snug text-[#126F91] transition-colors hover:bg-[#EFF9FB] hover:text-[#0B6487] sm:flex cursor-pointer">
                            Xem tất cả <x-lucide name="chevron-right" class="h-3.5 w-3.5" />
                        </a>
                    </div>
                </div>

                {{-- [HOME-05A] Tab “Chương trình học nổi bật” --}}
                <section id="courses" x-show="mainTab === 'courses'" x-cloak class="relative overflow-hidden sm:h-[198px]">
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3 2xl:grid-cols-4">
                        @foreach ($featuredPrograms as $i => $program)
                            <a href="{{ $program['href'] }}" title="{{ $program['desc'] }}"
                               x-show="slotOf(visibleCourses, {{ $i }}) !== null"
                               :class="offsetClass(slotOf(visibleCourses, {{ $i }}))"
                               :style="{ order: slotOf(visibleCourses, {{ $i }}) ?? 0 }"
                               class="group block animate-fadeIn overflow-hidden rounded-2xl border bg-gradient-to-b {{ $program['bgClass'] }} transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cursor-pointer">
                                <div class="relative h-[104px] overflow-hidden border-b border-white/70 bg-white/35">
                                    <img src="{{ $program['image'] }}" alt="{{ $program['title'] }}"
                                         class="h-full w-full object-contain p-0.5 transition-transform duration-300 group-hover:scale-[1.025]">
                                    <div class="absolute inset-x-0 bottom-0 h-7 bg-gradient-to-t from-white/35 to-transparent"></div>
                                </div>
                                <div class="flex h-[84px] flex-col px-3 py-2.5 text-left">
                                    <h4 class="text-[13.5px] font-bold leading-snug text-[#123B68] line-clamp-1">{{ $program['title'] }}</h4>
                                    <p class="mt-1 line-clamp-1 text-[11px] font-normal leading-[1.45] text-[#536D86]">{{ $program['desc'] }}</p>
                                    <span class="mt-auto inline-flex items-center gap-0.5 pt-1 text-[11.5px] font-bold leading-snug text-[#126F91] transition-colors group-hover:text-[#0B6487]">
                                        <span>{{ $program['btnText'] }}</span>
                                        <x-lucide name="chevron-right" class="h-3 w-3" />
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    <button type="button" @click="moveCarousel(-1)" aria-label="Xem mục trước"
                            class="absolute left-2 top-[37px] z-20 flex h-8 w-8 items-center justify-center rounded-full border border-white/90 bg-white/90 text-[#126F91] shadow-[0_3px_12px_rgba(38,80,100,0.14)] backdrop-blur-sm transition-all hover:bg-white hover:scale-105 cursor-pointer">
                        <x-lucide name="chevron-left" class="h-4 w-4" />
                    </button>
                    <button type="button" @click="moveCarousel(1)" aria-label="Xem mục tiếp theo"
                            class="absolute right-2 top-[37px] z-20 flex h-8 w-8 items-center justify-center rounded-full border border-white/90 bg-white/90 text-[#126F91] shadow-[0_3px_12px_rgba(38,80,100,0.14)] backdrop-blur-sm transition-all hover:bg-white hover:scale-105 cursor-pointer">
                        <x-lucide name="chevron-right" class="h-4 w-4" />
                    </button>
                </section>

                {{-- [HOME-05B] Tab “Lộ trình học chuyên nghiệp” --}}
                <section id="path" x-show="mainTab === 'path'" x-cloak class="relative overflow-hidden sm:h-[198px]">
                    @if (count($learningSteps) === 0)
                        {{-- Quản trị chưa đăng lộ trình nào: nói thẳng thay vì dựng 5 thẻ giả. --}}
                        <div class="flex h-[188px] flex-col items-center justify-center rounded-2xl border border-dashed border-[#CFE3EC] bg-[#F8FBFD] px-4 text-center">
                            <span class="grid h-11 w-11 place-items-center rounded-2xl bg-white text-[#2D7FA3] shadow-sm">
                                <x-lucide name="route" class="h-5 w-5" />
                            </span>
                            <p class="mt-2.5 text-[13px] font-bold text-[#123B68]">Lộ trình đang được hoàn thiện</p>
                            <a href="{{ route('courses.index') }}" class="mt-1 text-[11px] font-bold text-[#126F91] hover:underline">Xem lớp học đang mở</a>
                        </div>
                    @endif
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3 2xl:grid-cols-4">
                        @foreach ($learningSteps as $i => $step)
                            <a href="{{ $step['href'] }}" title="{{ $step['desc'] }}"
                               x-show="slotOf(visiblePaths, {{ $i }}) !== null"
                               :class="offsetClass(slotOf(visiblePaths, {{ $i }}))"
                               :style="{ order: slotOf(visiblePaths, {{ $i }}) ?? 0 }"
                               class="group relative block h-[188px] animate-fadeIn overflow-hidden rounded-2xl border border-[#DDEAF2] bg-[#F8FBFD] text-left transition-all hover:-translate-y-0.5 hover:border-[#B8DFE8] hover:bg-[#F3FAFC] hover:shadow-sm cursor-pointer">
                                <div class="relative flex h-[104px] items-center justify-center overflow-hidden border-b border-white bg-gradient-to-br from-[#F3FAFC] to-[#E7F3F7]">
                                    <img src="{{ $step['img'] }}" alt="{{ $step['step'] }}"
                                         class="h-full w-full object-contain p-2 transition-transform duration-300 group-hover:scale-[1.025]">
                                    <span class="absolute right-2 top-2 flex h-6 w-6 items-center justify-center rounded-full border border-white bg-white/90 text-[10px] font-bold text-[#126F91] shadow-sm">{{ $i + 1 }}</span>
                                </div>
                                <div class="flex h-[84px] min-w-0 flex-col px-3 py-2.5">
                                    <h5 class="text-[13.5px] font-bold leading-snug text-[#123B68] line-clamp-1">{{ $step['step'] }}</h5>
                                    <p class="mt-1 line-clamp-2 text-[11px] font-normal leading-[1.45] text-[#536D86]">{{ $step['desc'] }}</p>
                                    @if (! empty($step['meta']))
                                        <p class="mt-auto text-[10px] font-bold uppercase tracking-wide text-[#2D7FA3]">{{ $step['meta'] }}</p>
                                    @endif
                                </div>
                            </a>
                        @endforeach
                    </div>

                    <button type="button" @click="moveCarousel(-1)" aria-label="Xem mục trước"
                            class="absolute left-2 top-[37px] z-20 flex h-8 w-8 items-center justify-center rounded-full border border-white/90 bg-white/90 text-[#126F91] shadow-[0_3px_12px_rgba(38,80,100,0.14)] backdrop-blur-sm transition-all hover:bg-white hover:scale-105 cursor-pointer">
                        <x-lucide name="chevron-left" class="h-4 w-4" />
                    </button>
                    <button type="button" @click="moveCarousel(1)" aria-label="Xem mục tiếp theo"
                            class="absolute right-2 top-[37px] z-20 flex h-8 w-8 items-center justify-center rounded-full border border-white/90 bg-white/90 text-[#126F91] shadow-[0_3px_12px_rgba(38,80,100,0.14)] backdrop-blur-sm transition-all hover:bg-white hover:scale-105 cursor-pointer">
                        <x-lucide name="chevron-right" class="h-4 w-4" />
                    </button>
                </section>
            </div>
        </main>

        </div>{{-- hết .home-left-center-grid --}}

        {{-- ══════ [HOME-RIGHT] SIDEBAR PHẢI ══════ --}}
        <aside id="leaderboard" data-section="HOME-RIGHT-SIDEBAR" class="flex flex-col gap-3.5 xl:gap-4">

            {{-- ══════ [HOME-06] KHÔNG GIAN HỌC TẬP ══════ --}}
            <div class="bg-white rounded-3xl p-3.5 xl:p-4 border border-[#DDEAF0] shadow-[0_4px_16px_rgba(52,91,120,0.045)]">
                <div class="flex items-center justify-between mb-2.5">
                    <div class="flex items-center gap-1.5 xl:gap-2">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border border-[#CFE6EC] bg-[#EAF5F8] text-[#2D7FA3]">
                            <x-lucide name="bar-chart-2" class="h-4 w-4" />
                        </span>
                        <h4 class="type-card-title text-slate-800">Không gian học tập - làm việc</h4>{{-- SỬA 4/11 (khách) --}}
                    </div>
                    @if (empty($learningSpace['guest']))
                        {{-- SỬA 12/9 — source mới đổi nhãn vai trò thành hộp chọn ngữ cảnh. Ở đây chỉ
                             hiện hộp chọn khi CÓ THẬT nhiều lựa chọn (phụ huynh nhiều con / giáo viên
                             nhiều lớp); chọn xong đi thẳng sang trang của lựa chọn đó. --}}
                        @foreach (($learningSpace['panels'] ?? []) as $roleKey => $panel)
                            @if (count($panel['contexts'] ?? []) > 1)
                                <div x-show="activeRole === '{{ $roleKey }}'" x-cloak class="relative max-w-[132px]">
                                    <label for="journey-context-{{ $roleKey }}" class="sr-only">{{ $panel['contextLabel'] }}</label>
                                    <select id="journey-context-{{ $roleKey }}" @change="if ($event.target.value) window.location.href = $event.target.value"
                                            class="type-label w-full appearance-none rounded-xl border border-[#DCE8ED] bg-[#F5F8FA] py-1 pl-2 pr-6 text-[#536D7E] outline-none transition-colors hover:bg-[#EEF5F7] focus:border-[#A9D2DF]">
                                        @foreach ($panel['contexts'] as $ctx)
                                            <option value="{{ $ctx['href'] }}">{{ $ctx['label'] }}</option>
                                        @endforeach
                                    </select>
                                    <x-lucide name="chevron-down" class="pointer-events-none absolute right-1.5 top-1/2 h-3 w-3 -translate-y-1/2 text-slate-400" />
                                </div>
                            @else
                                <span x-show="activeRole === '{{ $roleKey }}'" x-cloak
                                      class="type-label bg-[#F5F8FA] border border-[#DCE8ED] rounded-xl px-2 py-0.5 flex items-center gap-1 text-[#536D7E]">{{ $panel['roleLabel'] }}</span>
                            @endif
                        @endforeach
                    @endif
                </div>

                @if (! empty($learningSpace['guest']))
                    {{-- [HOME-06G] Trạng thái khách --}}
                    <div class="rounded-2xl border border-sky-100 bg-gradient-to-br from-[#F5FAFD] to-[#EEF7FB] p-3.5 text-center">
                        <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-2xl border border-sky-100 bg-white text-[#3E88A6] shadow-[0_2px_8px_rgba(64,125,151,0.08)]">
                            <x-lucide name="lock-keyhole" class="h-5 w-5" />
                        </span>
                        <p class="type-card-title mt-2.5 text-[#245B7A]">Đăng nhập để xem hành trình</p>
                        <p class="type-body mt-1 text-slate-500">Tiến độ, lịch học và báo cáo sẽ được cá nhân hóa theo vai trò của bạn.</p>
                        <a href="{{ route('login') }}"
                           class="mt-3 inline-flex items-center justify-center gap-1.5 rounded-xl border border-[#B9DCE8] bg-white px-3.5 py-2 text-xs font-bold text-[#216F8E] shadow-[0_2px_7px_rgba(64,125,151,0.08)] transition-colors hover:border-[#8FC6D8] hover:bg-[#F7FCFE]">
                            Đăng nhập ngay <x-lucide name="chevron-right" class="h-3.5 w-3.5" />
                        </a>
                    </div>
                @else
                    @if (! empty($learningSpace['multiRole']))
                        @php
                            $wsTabCols = match (count($learningSpace['panels'])) {
                                3 => 'grid-cols-3',
                                default => 'grid-cols-2',
                            };
                        @endphp
                        <div role="tablist" aria-label="Vai trò xem hành trình học"
                             class="mb-3 grid {{ $wsTabCols }} gap-1 rounded-2xl bg-[#F3F7F9] p-1">
                            @foreach ($learningSpace['panels'] as $roleKey => $panel)
                                <button type="button" role="tab" :aria-selected="activeRole === '{{ $roleKey }}'"
                                        @click="activeRole = '{{ $roleKey }}'"
                                        class="flex min-w-0 items-center justify-center gap-1 rounded-xl px-1.5 py-1.5 text-[10px] font-bold transition-all"
                                        :class="activeRole === '{{ $roleKey }}' ? 'bg-white text-[#245B7A] shadow-[0_2px_7px_rgba(64,105,125,0.12)]' : 'text-[#78909E] hover:bg-white/70 hover:text-[#39728B]'">
                                    <x-lucide :name="$panel['roleIcon']" class="h-3.5 w-3.5 shrink-0"
                                              ::class="activeRole === '{{ $roleKey }}' ? '{{ $panel['roleIconClass'] }}' : 'text-[#9AB0BA]'" />
                                    <span class="truncate">{{ $panel['roleLabel'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif

                    @foreach ($learningSpace['panels'] as $roleKey => $panel)
                        <div x-show="activeRole === '{{ $roleKey }}'" @if (! $loop->first) x-cloak @endif>
                            @if (($panel['showProgress'] ?? true) === false)
                                @php $summaryOk = ($panel['summaryTone'] ?? 'ok') === 'ok'; @endphp
                                <div class="mb-2.5 flex items-center justify-between gap-2 rounded-2xl border px-3 py-2
                                            {{ $summaryOk ? 'border-[#CDE9DC] bg-[#F1FAF6]' : 'border-[#F3DCC5] bg-[#FFF6EC]' }}">
                                    <span class="flex items-center gap-1.5 text-[11px] font-bold {{ $summaryOk ? 'text-[#2C7D5F]' : 'text-[#A9591F]' }}">
                                        <x-lucide :name="$summaryOk ? 'check-circle' : 'alert-triangle'" class="h-3.5 w-3.5 shrink-0" />
                                        {{ $panel['summaryLabel'] }}
                                    </span>
                                    <span class="shrink-0 text-[13px] font-black {{ $summaryOk ? 'text-[#2C7D5F]' : 'text-[#A9591F]' }}">{{ $panel['summaryValue'] }}</span>
                                </div>
                            @else
                            <div class="mb-2.5">
                                <div class="flex justify-between text-xs font-bold mb-1">
                                    <span class="text-[#2E718F]">{{ $panel['progressLabel'] }}</span>
                                    <span class="text-[#2E718F]">{{ $panel['progress'] }}%</span>
                                </div>
                                <div class="w-full bg-[#E8F0F3] rounded-full h-1.5 overflow-hidden">
                                    <div class="bg-gradient-to-r from-[#6CC7C4] to-[#3EA7B2] h-1.5 rounded-full transition-[width] duration-500" style="width: {{ $panel['progress'] }}%"></div>
                                </div>
                            </div>
                            @endif

                            {{-- [HOME-06B] Thẻ hành động --}}
                            <a href="{{ $panel['nextHref'] }}"
                               class="bg-[#F5FAFB] border border-[#DCECEF] rounded-2xl p-2 xl:p-2.5 mb-2.5 flex items-center justify-between cursor-pointer hover:border-[#C5E1E7] transition-colors">
                                <span class="overflow-hidden block">
                                    <span class="type-meta font-bold text-[#2E7E94] uppercase tracking-wide block">{{ $panel['nextLabel'] }}</span>
                                    <span class="type-card-title truncate mt-0.5 block">{{ $panel['nextTitle'] }}</span>
                                    <span class="type-meta mt-0.5 text-slate-500 truncate block">{{ $panel['nextMeta'] }}</span>
                                </span>
                                <x-lucide name="chevron-right" class="w-4 h-4 text-[#6F9CAC] shrink-0 ml-1.5" />
                            </a>

                            {{-- [HOME-06C] Chỉ số tóm tắt --}}
                            <div class="grid grid-cols-3 gap-1.5 text-center">
                                @foreach ($panel['stats'] as $stat)
                                    <div class="bg-[#F8FAFB] rounded-xl p-1.5 xl:p-2 border border-[#E7EDF0]">
                                        <p class="text-base xl:text-lg font-extrabold leading-tight {{ $stat['valueClass'] }}">{{ $stat['value'] }}</p>
                                        <p class="type-meta mt-0.5 text-slate-500 truncate">{{ $stat['label'] }}</p>
                                    </div>
                                @endforeach
                            </div>

                            {{-- [HOME-06E] SỬA 24/9 (khách: "thêm cho tôi cái button") — lối vào thẳng khu
                                 làm việc của ĐÚNG vai trò đang xem. Thẻ "Tiếp tục học" ở trên chỉ trỏ tới
                                 một việc cụ thể; nút này là lối về nhà. --}}
                            @if (! empty($panel['workspaceHref']))
                                {{-- SỬA 7/10 (khách: "nút này không giống source") — nút xanh lá của source
                                     (HomePage.jsx, nút "Bảng điều khiển cá nhân"): cao tối thiểu 44px, bo xl,
                                     icon 16px, vòng focus. Chữ vẫn theo vai trò đang xem. Style ở class
                                     .oi-dash-btn (CSS thường, vì máy chủ không build lại Tailwind). --}}
                                <a href="{{ $panel['workspaceHref'] }}" class="oi-dash-btn">
                                    <x-lucide name="layout-dashboard" class="h-4 w-4 shrink-0" />
                                    <span>{{ $panel['workspaceLabel'] }}</span>
                                    <x-lucide name="chevron-right" class="h-4 w-4 shrink-0" />
                                </a>
                            @endif
                        </div>
                    @endforeach
                @endif
            </div>

            {{-- ══════ [HOME-07] XẾP HẠNG & THÔNG BÁO ══════ --}}
            <div class="bg-white rounded-3xl p-3.5 xl:p-4 border border-[#DDEAF0] shadow-[0_4px_16px_rgba(52,91,120,0.045)]">
                <div class="flex items-center justify-between mb-3 border-b border-slate-100 pb-2">
                    <div class="flex items-center gap-1 bg-[#F2F6F8] p-0.5 rounded-xl w-full">
                        <button type="button" @click="sidebarTab = 'leaderboard'" :aria-selected="sidebarTab === 'leaderboard'"
                                class="flex-1 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center justify-center gap-1"
                                :class="sidebarTab === 'leaderboard' ? 'border border-[#CDE4EA] bg-white text-[#216F8E] shadow-[0_1px_4px_rgba(44,102,124,0.07)]' : 'border border-transparent text-[#6D8293] hover:bg-white/60 hover:text-[#2D718D]'">
                            <x-lucide name="trophy" class="h-3.5 w-3.5 text-[#B77A22]" />
                            <span>Top xuất sắc</span>
                        </button>
                        <button type="button" @click="sidebarTab = 'notifications'" :aria-selected="sidebarTab === 'notifications'"
                                class="flex-1 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center justify-center gap-1"
                                :class="sidebarTab === 'notifications' ? 'border border-[#CDE4EA] bg-white text-[#216F8E] shadow-[0_1px_4px_rgba(44,102,124,0.07)]' : 'border border-transparent text-[#6D8293] hover:bg-white/60 hover:text-[#2D718D]'">
                            <x-lucide name="bell" class="h-3.5 w-3.5 text-[#5E8098]" />
                            <span>Thông báo</span>
                        </button>
                    </div>
                </div>

                {{-- SỬA 4/11 (khách: "bấm qua tab Thông báo thì UI bị nhảy") — hai tab chồng lên nhau trong cùng một khung: khung LUÔN cao
                     bằng tab Top xuất sắc (tab này chỉ ẩn đi chứ không rút chiều cao), tab Thông báo nằm đè lên trên và tự cuộn nếu dài hơn. --}}
                <div style="position:relative;min-height:180px">
                <div :style="sidebarTab === 'leaderboard' ? '' : 'visibility:hidden'" :aria-hidden="sidebarTab !== 'leaderboard'">
                    @if (count($topStudents['rows']) > 0)
                        <p class="type-meta mb-1.5 truncate text-slate-400">{{ $topStudents['title'] }}</p>
                        <div class="flex flex-col gap-1.5 mb-2.5">
                            @foreach ($topStudents['rows'] as $st)
                                @php
                                    $rankClass = match ((int) $st['rank']) {
                                        1 => 'border-[#E8CD77] bg-[#FFF4D7] text-[#A76D0B]',
                                        2 => 'border-[#C9D6DF] bg-[#F0F5F7] text-[#5D7485]',
                                        3 => 'border-[#E4C4A7] bg-[#FFF0E4] text-[#A66A42]',
                                        default => 'border-[#DDE8EE] bg-[#F7FAFB] text-[#6D8495]',
                                    };
                                @endphp
                                <a href="{{ route('leaderboard.index') }}"
                                   class="flex items-center justify-between py-1 px-1.5 rounded-xl hover:bg-sky-50 transition-colors text-xs cursor-pointer">
                                    <span class="flex items-center gap-2 min-w-0">
                                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border text-[10px] font-extrabold {{ $rankClass }}">{{ $st['rank'] }}</span>
                                        <img src="{{ $st['avatar'] }}" alt="" decoding="async"
                                             class="w-7 h-7 rounded-full border border-sky-200 object-cover shadow-2xs">
                                        <span class="font-semibold text-slate-800 truncate max-w-[100px]">{{ $st['name'] }}</span>
                                    </span>
                                    <span class="flex items-center gap-2 shrink-0">
                                        <span class="text-[10px] text-slate-400">điểm</span>
                                        <span class="text-xs font-bold text-[#2E6FA7]">{{ rtrim(rtrim(number_format($st['score'], 2, '.', ''), '0'), '.') }}</span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="type-body py-4 text-center text-slate-400">Chưa có bảng xếp hạng nào được công bố.</p>
                    @endif

                    <a href="{{ route('leaderboard.index') }}" class="block overflow-hidden rounded-2xl border border-sky-100 cursor-pointer hover:shadow-md transition-shadow">
                        <img src="{{ asset('assets/achieve-banner.jpg') }}" alt="Cùng chinh phục thành tích cao hơn!" class="w-full h-auto object-cover">
                    </a>
                </div>

                {{-- SỬA 4/11 — chỉ thông báo CHƯA ĐỌC; đọc ở chuông trên cùng thì dòng đó biến mất ở đây luôn (khách: không cần nút ✓ / đánh dấu đã đọc ở tab này). --}}
                @auth
                    @include('partials.bell-actions')
                @endauth
                <div x-show="sidebarTab === 'notifications'" x-cloak class="flex flex-col gap-1.5 py-1" style="position:absolute;inset:0;overflow-y:auto;overscroll-behavior:contain">
                  <div class="flex flex-col gap-1.5" x-data="window.oiBell ? oiBell({{ (int) ($bellUnreadCount ?? 0) }}) : { bellCount: 0, bellLeft: 0 }">
                    @foreach ($bellItems as $n)
                      <div data-bell-id="{{ $n['id'] }}">
                        <a href="{{ route('notifications.read', $n['id']) }}" class="flex items-start gap-2 text-xs group cursor-pointer hover:bg-sky-50/70 p-2 rounded-xl transition-colors">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-[#EAF5F8] text-[#2D7FA3]">{{ $n['icon'] ?? '🔔' }}</span>
                            <span class="flex-1 overflow-hidden">
                                <span class="block text-xs font-semibold text-slate-800 group-hover:text-blue-600 transition-colors leading-snug">{{ $n['title'] }}</span>
                                <span class="type-meta mt-0.5 block text-slate-400">{{ $n['time'] ?? '' }}</span>
                            </span>
                        </a>
                      </div>
                    @endforeach
                    <p class="type-body py-4 text-center text-slate-400" x-show="bellLeft === 0" @if (! empty($bellItems)) style="display:none" @endif>
                        <span x-show="bellCount === 0">{{ auth()->check() ? 'Bạn đã xem hết thông báo.' : 'Chưa có thông báo nào.' }}</span>
                        <span x-show="bellCount > 0" style="display:none">Còn <b x-text="bellCount"></b> thông báo chưa đọc.</span>
                    </p>
                  </div>
                </div>
                </div>
            </div>

            {{-- ══════ [HOME-08] TÀI LIỆU NỔI BẬT ══════ --}}
            <section id="materials" data-section="HOME-08-FEATURED-MATERIALS" class="bg-white rounded-3xl p-3.5 xl:p-4 border border-[#DDEAF0] shadow-[0_4px_16px_rgba(52,91,120,0.045)]">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div class="flex items-center gap-2 min-w-0">
                        <div class="w-8 h-8 rounded-xl border border-[#D5E6EF] bg-[#EAF3F8] flex items-center justify-center text-[#3A77A2] shrink-0">
                            <x-lucide name="file-text" class="w-4 h-4" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="type-card-title">Tài liệu nổi bật</h3>
                            <p class="type-meta mt-0.5 truncate text-slate-500">Chọn lọc cho mục tiêu của bạn</p>
                        </div>
                    </div>
                    <a href="{{ route('materials.index') }}" class="type-action text-[#3A7598] hover:text-[#285F7D] whitespace-nowrap cursor-pointer">Tất cả →</a>
                </div>

                <div class="flex flex-col gap-2">
                    @forelse (array_slice($featuredMaterials, 0, 2) as $book)
                        <a href="{{ route('materials.show', $book['id']) }}"
                           class="group w-full flex items-center gap-2.5 rounded-2xl border border-[#E1EBF0] bg-[#F8FAFB] p-2 text-left transition-all hover:border-[#C9DFE8] hover:bg-[#F3F8FA] hover:shadow-sm cursor-pointer">
                            <img src="{{ $book['image'] ?: asset('assets/book-img-1.jpg') }}" alt="{{ $book['title'] }}"
                                 class="w-12 h-14 rounded-xl object-cover border border-sky-100 shrink-0">
                            <span class="min-w-0 flex-1 block">
                                <span class="type-card-title line-clamp-2 group-hover:text-blue-600 block">{{ $book['title'] }}</span>
                                <span class="type-meta mt-1 truncate text-slate-500 block">{{ $book['meta'] }}</span>
                            </span>
                            <x-lucide name="chevron-right" class="w-3.5 h-3.5 text-slate-400 group-hover:text-blue-600 shrink-0" />
                        </a>
                    @empty
                        <p class="type-body py-3 text-center text-slate-400">Chưa có tài liệu nào được phát hành.</p>
                    @endforelse
                </div>

                <a href="{{ route('materials.index') }}"
                   class="mt-2.5 block w-full text-center rounded-xl border border-[#DCEAF0] bg-[#F1F7FA] py-2 text-xs font-bold text-[#2F718F] transition-colors hover:bg-[#E8F3F6] cursor-pointer">
                    Khám phá kho tài liệu
                </a>
            </section>

            {{-- ══════ [HOME-09] CUỘC THI & KHẢO SÁT ══════ --}}
            <section id="contests" class="bg-white rounded-3xl p-3.5 xl:p-4 border border-[#DDEAF0] shadow-[0_4px_16px_rgba(52,91,120,0.045)]">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div class="flex items-center gap-2 min-w-0">
                        <div class="w-8 h-8 rounded-xl border border-[#F0DEB2] bg-[#FFF6DF] flex items-center justify-center text-[#B47A22] shrink-0">
                            <x-lucide name="trophy" class="w-4 h-4" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="type-card-title">Cuộc thi & khảo sát</h3>
                            <p class="type-meta mt-0.5 truncate text-slate-500">Sự kiện mới nhất</p>
                        </div>
                    </div>
                    <a href="{{ route('competitions.index') }}" class="type-action text-[#3A7598] hover:text-[#285F7D] whitespace-nowrap cursor-pointer">Tất cả →</a>
                </div>

                <div class="flex flex-col gap-2">
                    @forelse (array_slice($upcomingCompetitions, 0, 2) as $i => $c)
                        <a href="{{ route('competitions.show', $c['id']) }}"
                           class="group w-full overflow-hidden rounded-2xl border border-[#E7E5DE] bg-[#FAFBFB] text-left transition-all hover:border-[#E6D6AD] hover:bg-[#FFFCF4] hover:shadow-sm cursor-pointer block">
                            <span class="flex items-stretch">
                                <img src="{{ asset('assets/contest-img-'.(($i % 3) + 1).'.jpg') }}" alt="{{ $c['title'] }}" class="w-16 min-h-18 object-cover shrink-0">
                                <span class="min-w-0 flex-1 p-2.5 block">
                                    <span class="type-card-title line-clamp-2 group-hover:text-blue-600 block">{{ $c['title'] }}</span>
                                    <span class="type-meta mt-1 flex items-center gap-1 truncate text-slate-500">
                                        <x-lucide name="calendar" class="w-3 h-3 shrink-0" />
                                        <span class="truncate">{{ $c['startsAt'] ? 'Bắt đầu: '.$c['startsAt']->format('d/m/Y') : $c['typeLabel'] }}</span>
                                    </span>
                                    {{-- SỬA 24/10 (khách: "ngoài trang chủ bỏ trạng thái đi") — bỏ dòng Sắp diễn ra / Đang diễn ra. --}}
                                </span>
                            </span>
                        </a>
                    @empty
                        <p class="type-body py-3 text-center text-slate-400">Chưa có cuộc thi hay khảo sát nào.</p>
                    @endforelse
                </div>

                <a href="{{ route('competitions.index') }}"
                   class="mt-2.5 block w-full text-center rounded-xl border border-[#F0E2BD] bg-[#FFF8E8] py-2 text-xs font-bold text-[#976921] transition-colors hover:bg-[#FFF3D4] cursor-pointer">
                    Xem lịch cuộc thi
                </a>
            </section>

            {{-- SỬA 12/10 — [HOME-09A] Thống kê hệ thống (source mới: HomeSystemStats.jsx), số liệu thật từ CSDL. --}}
            @include('partials.home-system-stats')
        </aside>

        <div class="parent-lower-stack">

        {{-- SỬA 4/11 — tải Chocon Desktop ngay trên onthi360 (trang hướng dẫn + nút tải bộ cài). --}}
        @php $parentSoftwareUrl = route('chocon.download'); @endphp
        <section data-section="HOME-06D-PARENT-SOFTWARE" class="parent-software-wide">
            <div class="parent-software-wide__intro">
                <p class="type-meta">Dành cho phụ huynh</p>
                <h3 class="type-section-title">Quản lý máy tính khi con học online</h3>
                <p class="type-body">Giữ đúng giờ học và không gian học an toàn cho con.</p>
            </div>
            <div class="parent-software-wide__action">
                <p class="type-meta">Cài đặt nhanh cho máy của con</p>
                <a href="{{ $parentSoftwareUrl }}"
                   class="parent-software-wide__link">Tải Chocon Desktop</a>
                <p class="parent-software-wide__meta">Windows 10 / 11 · Miễn phí cho phụ huynh</p>
            </div>
        </section>

        @if (count($testimonials) > 0)
        @include('partials.seo-testimonials', ['testimonials' => $testimonials])

        <section id="testimonials" data-section="HOME-10-TESTIMONIALS" class="lg:col-span-2 bg-white rounded-3xl p-4 sm:p-5 border border-sky-100 shadow-[0_2px_10px_rgba(0,100,220,0.04)] flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8.5 h-8.5 rounded-xl bg-blue-600 flex items-center justify-center text-white text-sm shadow-2xs">
                            <x-lucide name="heart" class="w-4.5 h-4.5 text-white fill-white" />
                        </div>
                        <div>
                            <h3 class="type-section-title">Câu chuyện đồng hành</h3>
                            <p class="type-body mt-0.5 text-slate-500">Những câu chuyện thật, truyền cảm hứng thật</p>
                        </div>
                    </div>
                    <a href="{{ route('teachers.index') }}" class="text-xs font-bold text-blue-600 hover:text-blue-700 cursor-pointer">Xem thêm câu chuyện →</a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    @foreach ($testimonials as $t)
                        <div class="bg-[#F8FBFE] rounded-2xl border border-sky-100/80 overflow-hidden flex flex-col justify-between hover:shadow-md transition-all">
                            <div class="w-full h-22 sm:h-24 overflow-hidden">
                                <img src="{{ $t['banner'] }}" alt="Câu chuyện của {{ $t['author'] }} — {{ $t['role'] }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                            </div>
                            <div class="p-2.5 flex-1 flex flex-col justify-between bg-white m-1.5 rounded-xl border border-sky-50 shadow-2xs">
                                <p class="type-body mb-2 line-clamp-3 italic text-slate-600">{{ $t['quote'] }}</p>
                                @if (! empty($t['rating']))
                                    <div class="mb-1.5 flex items-center gap-0.5" aria-label="{{ $t['rating'] }} trên 5 sao">
                                        @for ($star = 1; $star <= 5; $star++)
                                            <x-lucide name="star" class="h-3 w-3 {{ $star <= $t['rating'] ? 'fill-amber-400 text-amber-500' : 'text-slate-200' }}" />
                                        @endfor
                                    </div>
                                @endif
                                <div class="flex items-center gap-2 pt-2 border-t border-slate-100">
                                    <img src="{{ $t['avatar'] }}" alt="Ảnh {{ $t['author'] }} — {{ $t['role'] }}" loading="lazy" decoding="async" class="w-6.5 h-6.5 rounded-full object-cover border border-sky-200 shadow-2xs">
                                    <div class="overflow-hidden text-left">
                                        <p class="type-card-title truncate">{{ $t['author'] }}</p>
                                        <p class="type-meta mt-0.5 truncate text-slate-400">{{ $t['role'] }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- [HOME-10A] Chân khối đồng hành --}}
                <div class="relative mt-4 overflow-hidden rounded-2xl border border-[#DDEEF4] bg-gradient-to-r from-[#F3FAFC] via-white to-[#F8F5FF] px-3.5 py-2.5">
                    <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-8 w-full text-[#DCEFF4]" viewBox="0 0 720 56" fill="none" aria-hidden="true">
                        <path d="M0 42C96 10 158 10 244 36C326 60 401 57 482 26C568 -7 639 8 720 35" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        <path d="M0 51C96 19 158 19 244 45C326 69 401 66 482 35C568 2 639 17 720 44" stroke="currentColor" stroke-width="1" stroke-linecap="round" opacity=".7" />
                    </svg>
                    <div class="relative flex items-center gap-2.5">
                        <div class="flex shrink-0 -space-x-2">
                            @foreach ($testimonials as $t)
                                <img src="{{ $t['avatar'] }}" alt="" class="h-7 w-7 rounded-full border-2 border-white object-cover shadow-[0_2px_6px_rgba(55,104,123,0.12)]">
                            @endforeach
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="type-card-title truncate text-[#245B7A]">Đồng hành để tiến bộ mỗi ngày</p>
                            <p class="type-meta mt-0.5 truncate text-slate-500">Học sinh, gia đình và thầy cô cùng chung một mục tiêu.</p>
                        </div>
                        <x-lucide name="heart" class="h-4 w-4 shrink-0 text-[#74B6C5]" />
                    </div>
                </div>
            </div>
        </section>
        @endif

        {{-- [HOME-10B] LUYỆN THI SAT — SỬA 7/10 theo source mới (HomePage.jsx): dải liên kết sang
             sat.onthi360.vn, cùng dạng với dải phần mềm phụ huynh [HOME-06D] ở trên. --}}
        {{-- SỬA 29/11 (khách: "đổi thành luyện thi toán, click sang https://toan.onthi360.vn/ target blank") --}}
        @php $satPrepUrl = 'https://toan.onthi360.vn/'; @endphp
        <section data-section="HOME-10B-SAT" aria-labelledby="sat-prep-title" class="parent-software-wide">
            <div class="parent-software-wide__intro">
                <p class="type-meta">Chinh phục môn Toán</p>
                <h3 id="sat-prep-title" class="type-section-title">Luyện thi Toán</h3>
                <p class="type-body">Ôn tập kiến thức, rèn tư duy và luyện đề để tự tin chinh phục các kỳ thi môn Toán.</p>
            </div>
            <div class="parent-software-wide__action">
                <p class="type-meta">Khám phá không gian luyện thi Toán</p>
                <a href="{{ $satPrepUrl }}" target="_blank" rel="noopener noreferrer"
                   class="parent-software-wide__link">Luyện thi Toán <x-lucide name="chevron-right" class="ml-1 h-3.5 w-3.5" /></a>
                <p class="parent-software-wide__meta">toan.onthi360.vn</p>
            </div>
        </section>

        </div>

        {{-- SỬA 3/11 (SEO — khách: "search Google không thấy web") — đoạn giới thiệu bằng chữ cho Google hiểu web nói về gì: luyện thi
             Tin học, HSG Tin học, Chuyên Tin, tốt nghiệp THPT môn Tin học, lập trình C++ / Python. CSS riêng tiền tố oi-about
             (Tailwind không build lại trên máy chủ). --}}
        <style>
            .oi-about { grid-column: 1 / -1; background: #fff; border: 1px solid #E0F2FE; border-radius: 24px; padding: 18px 20px; box-shadow: 0 2px 10px rgba(0, 100, 220, .04); }
            .oi-about h2 { margin: 0; font-size: 18px; font-weight: 800; line-height: 1.35; color: #0F3A7A; }
            .oi-about > p { margin: 8px 0 0; font-size: 13.5px; line-height: 1.7; color: #475569; }
            .oi-about-grid { display: grid; grid-template-columns: 1fr; gap: 10px; margin-top: 14px; }
            @media (min-width: 640px) { .oi-about-grid { grid-template-columns: 1fr 1fr; } }
            @media (min-width: 1100px) { .oi-about-grid { grid-template-columns: repeat(4, 1fr); } }
            .oi-about-item { padding: 12px 14px; border: 1px solid #E3EEF5; border-radius: 16px; background: #F8FBFE; }
            .oi-about-item h3 { margin: 0; font-size: 14px; font-weight: 800; color: #123B68; }
            .oi-about-item p { margin: 5px 0 0; font-size: 12.5px; line-height: 1.6; color: #5B7189; }
            html.theme-dark .oi-about { background: #12283A; border-color: #25445C; }
            html.theme-dark .oi-about-item { background: #15304A; border-color: #25445C; }
            html.theme-dark .oi-about h2, html.theme-dark .oi-about-item h3 { color: #E2ECF5; }
            html.theme-dark .oi-about > p, html.theme-dark .oi-about-item p { color: #A9C0D2; }
        </style>
        <section id="gioi-thieu" data-section="HOME-10C-ABOUT" class="oi-about" aria-labelledby="oi-about-title">
            <h2 id="oi-about-title">Tin học Onthi360 – nền tảng luyện thi Tin học trực tuyến</h2>
            <p>Tin học Onthi360 là nơi học sinh THCS, THPT học và luyện thi môn Tin học, cùng giáo viên và phụ huynh theo dõi tiến bộ.
                Hệ thống tập trung vào các mục tiêu: thi học sinh giỏi (HSG) Tin học lớp 9 và lớp 12, thi vào lớp 10 Chuyên Tin, thi tốt nghiệp
                THPT môn Tin học và lập trình thi đấu.</p>
            <div class="oi-about-grid">
                <div class="oi-about-item">
                    <h3>Luyện thi HSG Tin học</h3>
                    <p>Bài tập thuật toán theo chuyên đề, từ cơ bản đến nâng cao, lọc đề theo tỉnh và năm; bài code chấm tự động bằng bộ test như kỳ thi thật.</p>
                </div>
                <div class="oi-about-item">
                    <h3>Ôn thi vào lớp 10 Chuyên Tin</h3>
                    <p>Lộ trình theo trường mục tiêu, kho đề tuyển sinh Chuyên Tin, luyện kỹ năng làm bài có giới hạn thời gian.</p>
                </div>
                <div class="oi-about-item">
                    <h3>Ôn thi tốt nghiệp THPT môn Tin học</h3>
                    <p>Câu hỏi trắc nghiệm và đề luyện tập theo cấu trúc đề thi tốt nghiệp, biết đúng sai và điểm ngay sau khi làm.</p>
                </div>
                <div class="oi-about-item">
                    {{-- SỬA 4/11 (SEO) — có chữ "chấm code online" hiển thị thật trên trang, không chỉ trong thẻ meta. --}}
                    <h3>Lập trình C++, Python &amp; chấm code online</h3>
                    <p>Viết code ngay trên web, hệ thống chấm code online (Online Judge) chấm tự động, báo kết quả từng test, lưu lịch sử nộp bài để ôn lại.</p>
                </div>
            </div>
            <p>Bên cạnh kho bài tập, Onthi360 có thư viện tài liệu, sách và bộ đề Tin học; các cuộc thi, kỳ khảo sát năng lực có bảng xếp hạng;
                lớp học trực tuyến để giáo viên giao bài, theo dõi điểm và nhật ký làm bài của học sinh, phụ huynh nắm được kết quả học tập của con.</p>
        </section>

        <div id="support" data-section="HOME-11-SUPPORT-ROW" class="col-span-full grid grid-cols-1 lg:grid-cols-2 gap-4 items-stretch">
            <section data-section="HOME-11A-FAQ" class="h-full bg-white rounded-3xl p-4 sm:p-5 border border-sky-100 shadow-[0_2px_10px_rgba(0,100,220,0.04)] flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-2.5 mb-3">
                        <div class="w-8.5 h-8.5 rounded-xl bg-blue-600 flex items-center justify-center text-white text-sm shadow-2xs">
                            <x-lucide name="help-circle" class="w-4.5 h-4.5 text-white" />
                        </div>
                        <div>
                            <h3 class="type-section-title">Câu hỏi thường gặp</h3>
                            <p class="type-body mt-0.5 text-slate-500">Giải đáp nhanh những thắc mắc phổ biến</p>
                        </div>
                    </div>

                    <div class="border border-sky-100 rounded-2xl divide-y divide-sky-100 overflow-hidden bg-white">
                        @foreach ($faqs as $i => $faq)
                            <div class="transition-colors">
                                <button type="button" @click="toggleFaq({{ $i }})"
                                        class="type-card-title w-full text-left px-4 py-2.5 flex items-center justify-between text-slate-800 hover:text-blue-600 transition-colors cursor-pointer">
                                    <span class="pr-2">{{ $i + 1 }}. {{ $faq['q'] }}</span>
                                    <x-lucide name="chevron-down" class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200"
                                              ::class="openFaq === {{ $i }} ? 'rotate-180 text-blue-600' : ''" />
                                </button>
                                <div x-show="openFaq === {{ $i }}" x-cloak data-faq-answer
                                     class="type-body px-4 pb-3 text-slate-600 bg-sky-50/40 border-t border-sky-50">{{ $faq['a'] }}</div>
                            </div>
                        @endforeach
                    </div>
                    {{-- SỬA 3/11 (SEO) — khai báo FAQPage cho Google: đúng các câu hỏi đang hiện ở khối này. --}}
                    @if ($faqs !== [])
                        @php
                            $faqJsonLd = [
                                '@context' => 'https://schema.org',
                                '@type' => 'FAQPage',
                                'mainEntity' => array_map(fn ($f) => [
                                    '@type' => 'Question',
                                    'name' => $f['q'],
                                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                                ], array_values($faqs)),
                            ];
                        @endphp
                        <script type="application/ld+json">{!! json_encode($faqJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
                    @endif
                </div>
            </section>

            <section data-section="HOME-11B-CONTACT-SUPPORT" class="h-full relative overflow-hidden rounded-3xl p-4 sm:p-5 border border-sky-100 shadow-[0_2px_10px_rgba(0,100,220,0.04)] flex flex-col justify-between min-h-[300px] sm:min-h-[320px]">
                <img src="{{ asset('assets/support-banner-bg.jpg') }}" alt="Cần hỗ trợ?"
                     class="oi-sup-img absolute inset-0 w-full h-full object-cover object-[80%_center] sm:object-right pointer-events-none select-none z-0">
                <div class="oi-sup-shade absolute inset-0 bg-gradient-to-r from-white/95 via-white/85 to-white/40 sm:from-white/80 sm:via-white/50 sm:to-transparent z-0 pointer-events-none"></div>

                <div class="absolute top-4 right-4 sm:right-6 bg-white/95 backdrop-blur-xs px-3 py-1.5 rounded-2xl border border-sky-200 shadow-xs text-[11px] font-semibold text-sky-800 leading-tight text-center pointer-events-none z-10 hidden sm:block">
                    Chúng tôi<br>luôn ở đây<br>cùng bạn!
                </div>

                {{-- SỬA 3/11 (khách: "chữ đè lên mặt cô gái xấu, cho xuống ngực") — điện thoại: khung cao hơn, ảnh neo phía trên,
                     cả khối chữ + nút dồn xuống nửa dưới (CSS .oi-sup-* trong @push('scripts') bên dưới). Màn rộng giữ nguyên. --}}
                <div class="oi-sup-copy relative z-10 w-full sm:max-w-[58%] flex flex-col justify-between h-full">
                    <div>
                        <div class="flex items-center gap-2.5 mb-2">
                            <div class="w-8.5 h-8.5 rounded-xl bg-blue-600 flex items-center justify-center text-white text-sm shadow-2xs shrink-0">
                                <x-lucide name="headphones" class="w-4.5 h-4.5 text-white" />
                            </div>
                            <div>
                                <h3 class="type-section-title">Cần hỗ trợ?</h3>
                                <p class="type-body mt-0.5 text-slate-600">Đội ngũ tư vấn luôn sẵn sàng đồng hành cùng bạn trên hành trình chinh phục tri thức.</p>
                            </div>
                        </div>

                        <div class="flex flex-col gap-1.5 my-2.5 text-xs font-semibold text-slate-800">
                            @foreach (['Tư vấn lộ trình học phù hợp', 'Hỗ trợ kỹ thuật, giải đáp thắc mắc', 'Đồng hành cùng học sinh và phụ huynh'] as $line)
                                <div class="flex items-center gap-2 bg-white/50 sm:bg-transparent px-2 sm:px-0 py-0.5 sm:py-0 rounded-xl">
                                    <x-lucide name="check-circle-2" class="w-3.5 h-3.5 text-emerald-500 fill-emerald-100 shrink-0" />
                                    <span>{{ $line }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="pt-1.5">
                        <a href="{{ route('info.index') }}#lien-he"
                           class="bg-[#0091FF] hover:bg-blue-600 text-white font-bold text-xs py-2 px-5 rounded-full shadow-md inline-flex items-center gap-1.5 transition-all cursor-pointer">
                            <span>Liên hệ tư vấn</span>
                            <span class="text-xs font-bold">→</span>
                        </a>
                    </div>
                </div>
            </section>
        </div>
        {{-- SỬA 3/11 — bỏ đoạn script khoá chiều cao khối "Cần hỗ trợ?" theo khối Câu hỏi: khối hỗ trợ giờ có tỉ lệ cố định
             (CSS .oi-sup-* ở @push('scripts')), mở câu hỏi bên trái không làm ảnh bên phải thay đổi. --}}
    </div>
</div>
</div>
@endsection

@push('scripts')
    <style>
        /* SỬA 3/11 (khách: "chữ đè lên mặt cô gái xấu" — bản mẫu: chữ bên trái, cô gái bên phải) — khối "Cần hỗ trợ?":
           · màn ≥ 640px: khung có tỉ lệ cố định ~2.1:1 (không kéo cao theo khối Câu hỏi thường gặp nữa) + ảnh neo phải
             → cô gái luôn nằm nửa phải, chữ ở nửa trái không che mặt; mở câu hỏi bên trái cũng không làm ảnh phóng to;
           · điện thoại (< 640px, khung quá hẹp để chữ và người nằm cạnh nhau): ảnh neo trên, chữ + nút dồn xuống dưới. */
        @media (min-width: 640px) {
            .home-typography [data-section='HOME-11B-CONTACT-SUPPORT'] { height: auto !important; min-height: 300px !important; aspect-ratio: 2.1 / 1; }
            .oi-sup-img { object-position: right center !important; }
            .oi-sup-copy { max-width: 52% !important; }
        }
        /* SỬA 3/11 (khách: "phải bằng nhau") — màn rộng: khối cao BẰNG khối Câu hỏi thường gặp. Ảnh không phủ cả khung nữa mà là
           một dải tỉ lệ 2.1:1 bám đáy khung (cô gái vẫn ở nửa phải, không bị phóng to), phần trên nối bằng màu trời cùng tông ảnh.
           Mở câu hỏi bên trái → khung cao thêm, chỉ phần trời dài ra, ảnh giữ nguyên. */
        @media (min-width: 1024px) {
            .home-typography [data-section='HOME-11B-CONTACT-SUPPORT'] { aspect-ratio: auto; height: 100% !important; background-color: #DEF1FE; }
            .oi-sup-img { inset: auto 0 0 auto !important; width: 100% !important; height: auto !important; aspect-ratio: 2.1 / 1;
                object-position: right bottom !important; -webkit-mask-image: linear-gradient(to bottom, transparent 0, #000 14%); mask-image: linear-gradient(to bottom, transparent 0, #000 14%); }
        }
        @media (max-width: 639px) {
            .home-typography [data-section='HOME-11B-CONTACT-SUPPORT'] { min-height: 470px; }
            .oi-sup-copy { max-width: none !important; justify-content: flex-end !important; }
            .oi-sup-img { object-position: 70% 0 !important; }
            .oi-sup-copy > div:first-child { margin-top: auto; }
            .oi-sup-shade { background: linear-gradient(to top, rgba(255, 255, 255, .97) 0%, rgba(255, 255, 255, .9) 42%, rgba(255, 255, 255, .35) 62%, rgba(255, 255, 255, 0) 75%) !important; }
        }
    </style>
    {{-- SỬA 30/9 (2) — CSS của hai bảng chọn thả xuống ở [HOME-04].
         Viết CSS thường chứ không dùng class Tailwind mới: máy chủ KHÔNG chạy được vite nên
         class nào chưa có sẵn trong public/build/assets/app-*.css sẽ không có tác dụng. --}}
    <style>
        /* SỬA 7/10 — BỐ CỤC TRANG CHỦ THEO SOURCE MỚI (education-main/src/index.css).
           Trước đây cột phải bị ghim tuyệt đối (position:absolute) nên khối hỗ trợ ở cuối phải né
           bằng khoảng trống. Bản mới: lưới có 3 hàng — nội dung / khối dưới (phụ huynh, câu chuyện,
           SAT) / hỗ trợ — và cột phải trải dọc 2 hàng đầu, khối hỗ trợ nằm dưới cùng toàn chiều
           ngang. Viết ở đây (không chỉ trong resources/css/app.css) vì máy chủ không chạy vite:
           CSS biên dịch sẵn trong public/build chưa có các luật này. Có thêm tiền tố
           .home-typography để thắng luật ghim tuyệt đối cũ trong bản build. */
        @media (min-width: 1024px) {
            .home-typography [data-section='HOME-MAIN-GRID'] {
                position: static;
                grid-template-columns: minmax(0, 1fr) 280px;
                grid-template-areas:
                    'content sidebar'
                    'lower sidebar'
                    'support support';
                align-items: start;
            }
            .home-typography [data-section='HOME-MAIN-GRID'] > .parent-lower-stack { grid-area: lower; grid-column: auto; }
            .home-typography [data-section='HOME-RIGHT-SIDEBAR'] {
                position: static;
                top: auto;
                right: auto;
                width: auto;
                grid-area: sidebar;
                min-width: 0;
            }
            .home-typography [data-section='HOME-11-SUPPORT-ROW'] { grid-area: support; }

            /* SỬA 22/10 (khách: "cột trái và cột phải không bằng nhau ở đáy, cho đẹp") — 2 cột kết thúc ngang nhau:
               · hàng 'lower' là 1fr: phần cao dư của cột phải (trải 2 hàng) dồn hết vào hàng dưới, không đẩy hở hàng trên;
               · cột phải + khối dưới cùng kéo giãn hết ô lưới; thẻ CUỐI mỗi cột (Thống kê hệ thống / Luyện thi SAT) giãn
                 ra lấp phần còn thiếu, nên đáy 2 cột luôn thẳng hàng dù cột nào cao hơn. */
            .home-typography [data-section='HOME-MAIN-GRID'] { grid-template-rows: auto 1fr auto; }
            .home-typography [data-section='HOME-MAIN-GRID'] > .parent-lower-stack,
            .home-typography [data-section='HOME-MAIN-GRID'] > [data-section='HOME-RIGHT-SIDEBAR'] { align-self: stretch; }
            .home-typography .parent-lower-stack > section:last-of-type { flex-grow: 1; height: auto; align-content: center; }
            .home-typography [data-section='HOME-RIGHT-SIDEBAR'] > .oi-sysstats { flex-grow: 1; display: flex; flex-direction: column; }
            .home-typography [data-section='HOME-RIGHT-SIDEBAR'] > .oi-sysstats > .oi-ss-today { margin-top: auto; }
        }
        @media (min-width: 1280px) {
            .home-typography [data-section='HOME-MAIN-GRID'] { grid-template-columns: minmax(0, 1fr) 310px; }
            .home-typography [data-section='HOME-RIGHT-SIDEBAR'] { width: auto; }
        }
        @media (min-width: 1536px) {
            .home-typography [data-section='HOME-MAIN-GRID'] { grid-template-columns: minmax(0, 1fr) 360px; }
            .home-typography [data-section='HOME-RIGHT-SIDEBAR'] { width: auto; }
        }
        /* [HOME-06E] Nút vào khu làm việc — đúng kiểu nút "Bảng điều khiển cá nhân" của source. */
        .oi-dash-btn {
            display: inline-flex;
            width: 100%;
            min-height: 2.75rem;
            margin-top: 0.75rem;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            border-radius: 0.75rem;
            background: #28795E;
            padding: 0.625rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 700;
            line-height: 1rem;
            color: #fff;
            text-decoration: none;
            box-shadow: 0 3px 9px rgba(40, 121, 94, 0.16);
            transition: background-color .15s ease;
        }
        .oi-dash-btn:hover { background: #21664F; color: #fff; }
        .oi-dash-btn:focus-visible { outline: 2px solid #28795E; outline-offset: 2px; }

        /* Chữ phụ lên 11px như source mới (trước 10px). */
        .home-typography .type-meta { font-size: 0.6875rem; }
        .home-typography .parent-software-wide__meta { font-size: 0.6875rem; }
        html.theme-dark .parent-software-wide {
            border-color: #3b6b70;
            background: linear-gradient(110deg, #1c3b3c 0%, #1b2d38 58%, #203b48 100%);
        }

        /* Thẻ chứa hai ô chọn phải nổi lên trên khối "Nội dung học" vẽ ngay sau nó. */
        .oi-pick-card { position: relative; z-index: 30; }

        .oi-pick-caret { transition: transform .18s ease; }
        .oi-flip { transform: rotate(180deg); }

        .oi-pick-menu {
            position: absolute;
            top: calc(100% + 6px);
            z-index: 40;
            padding: 4px;
            max-height: 264px;
            overflow-y: auto;
            overscroll-behavior: contain;
            border: 1px solid #D7E6EC;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 14px 34px rgba(38, 80, 100, .16);
        }
        /* Bảng khối lớp bám mép phải của nút cho khỏi tràn ra ngoài thẻ. */
        .oi-pick-menu--grade { right: 0; min-width: 152px; }
        /* Bảng lộ trình rộng đúng bằng ô chọn. */
        .oi-pick-menu--goal { left: 0; right: 0; }

        .oi-pick-head {
            padding: 6px 8px 5px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #8BA0B5;
        }
        .oi-pick-head__grade { color: #126F91; }

        .oi-pick-item {
            display: flex;
            width: 100%;
            align-items: center;
            gap: 8px;
            padding: 7px 8px;
            border: 0;
            border-radius: 11px;
            background: transparent;
            text-align: left;
            cursor: pointer;
            transition: background-color .15s ease;
        }
        .oi-pick-item:hover { background: #F2F8FA; }
        .oi-pick-item.is-on { background: #E9F5F8; }
        .oi-pick-item__body { min-width: 0; flex: 1 1 auto; }
        .oi-pick-item__text {
            display: block;
            font-size: 12.5px;
            font-weight: 700;
            line-height: 1.35;
            color: #123B68;
        }
        .oi-pick-item--goal .oi-pick-item__text { white-space: normal; overflow-wrap: anywhere; }
        .oi-pick-item__sub {
            display: block;
            margin-top: 2px;
            font-size: 10.5px;
            font-weight: 500;
            line-height: 1.4;
            color: #7A92A3;
        }
        .oi-pick-item__tick { flex: 0 0 auto; color: #126F91; }
        .oi-pick-empty {
            padding: 12px 8px;
            font-size: 11px;
            line-height: 1.5;
            text-align: center;
            color: #7A92A3;
        }

        .oi-pick-menu::-webkit-scrollbar { width: 6px; }
        .oi-pick-menu::-webkit-scrollbar-thumb { background: #CFE0E8; border-radius: 99px; }
    </style>

    @include('partials.home-script')
@endpush
