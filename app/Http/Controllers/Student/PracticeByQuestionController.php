<?php

namespace App\Http\Controllers\Student;

use App\Enums\ContentStatus;
use App\Enums\VerdictStatus;
use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Services\AccessGateService;
use App\Services\Student\PracticeByQuestionService;
use App\Support\PracticeFilters;
use App\Support\PracticeQuestionPool;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Route: student.practiceByQuestion.* | Giai đoạn 6 — "Luyện tập theo câu" (xem docblock đầy
 * đủ ở App\Services\Student\PracticeByQuestionService: luyện từng câu ngoài đề, tiến trình
 * lưu tạm ở session, KHÔNG tạo Attempt/AttemptAnswer).
 */
class PracticeByQuestionController extends Controller
{
    public function __construct(
        private readonly PracticeByQuestionService $service,
        // SỬA 31/8 ("Làm bài" 1 bài tập của sản phẩm) — kiểm tra quyền sở hữu sản phẩm trước
        // khi mở phiên luyện, xem startExercise() bên dưới.
        private readonly AccessGateService $accessGate,
    ) {}

    /**
     * SỬA 24/8 — trang công khai (public.practice.index) cho khách CHỌN bộ lọc trước khi đăng
     * nhập, rồi submit GET thẳng vào route này (route này đứng sau middleware auth+role:student).
     * Khách chưa đăng nhập bị Laravel bounce sang /login và tự lưu NGUYÊN url + query string vào
     * session('url.intended') (Illuminate\Routing\Redirector::guest(), AuthController::login() ở
     * cuối dùng redirect()->intended()) — đăng nhập xong quay lại ĐÚNG url này, tức là quay lại
     * đây kèm 'type'/'tag_ids' như cũ. Thấy 2 param đó trên query string nghĩa là request đến từ
     * đúng luồng đó (hoặc học sinh tự sửa URL) — tự động start() luôn thay vì bắt chọn lại lần 2.
     * Không có query nào thì vẫn là màn "chọn tag" bình thường (CTA nội bộ cũ link route này
     * không kèm query, không đổi hành vi).
     */
    public function setup(Request $request): View|RedirectResponse
    {
        // ── SỬA 18/9 (khách: "click Làm bài ở trang luyện tập public mà không ra trang đó") ──
        // LỖI CŨ: nút "Làm bài" trên TỪNG DÒNG bài tập ở trang công khai đều trỏ về route này
        // KHÔNG kèm tham số nào, nên bấm bài nào cũng chỉ ra màn "chọn chuyên đề" — bài vừa
        // bấm bị bỏ qua hoàn toàn.
        //
        // Nhận thêm ?question=<id> để mở ĐÚNG bài đó. Dùng lại y nguyên cơ chế đã có sẵn ở
        // nhánh ?type=/?tag_ids= bên dưới: khách chưa đăng nhập bị middleware đẩy sang /login,
        // Laravel tự nhớ NGUYÊN url kèm query (session('url.intended')), đăng nhập xong quay
        // lại đây và vào thẳng bài — không phải tìm lại bài lần hai.
        //
        // Quyền: chỉ cho luyện câu ĐÃ PHÁT HÀNH. Câu thuộc một sản phẩm (product_id khác null)
        // bắt buộc kiểm tra quyền sở hữu như startExercise() — không tin danh sách hiển thị đã
        // lọc đúng, đúng nguyên tắc "2 request độc lập" dùng khắp hệ thống.
        if ($request->query->has('question')) {
            $data = $request->validate(['question' => ['required', 'integer']]);

            $question = Question::find($data['question']);
            abort_if($question === null || $question->status !== ContentStatus::Published, 404);

            if ($question->product_id !== null) {
                abort_unless(\App\Support\ProductExerciseLinks::canAccess(Auth::user(), $question, $this->accessGate), 403); // SỬA 27/10 lần 2 — tính cả tài liệu dùng ké
            }

            // Quay về ĐÚNG trang vừa bấm. route(..., absolute: false) cho ra đường dẫn tương
            // đối ('/luyen-tap') — cùng dạng mà stop() chấp nhận (chỉ nhận path nội bộ bắt đầu
            // bằng một dấu '/'), nên hai lối quay lại không lệch nhau.
            // SỬA 11/10 — trang Luyện tập gửi kèm ?return_url (số trang + bộ lọc đang xem) để "Thoát bài tập"
            // về ĐÚNG chỗ đó; không có/không hợp lệ thì về /luyen-tap như cũ. Xem App\Support\PracticeReturnUrl.
            $this->service->startForQuestion(
                $question->id,
                \App\Support\PracticeReturnUrl::clean($request->query('return_url')) ?? route('practice.index', absolute: false),
                'Quay lại Luyện tập',
                $this->publicSiblings($question, $request->query('sib')),
            );

            return redirect()->route('student.practiceByQuestion.play');
        }

        if ($request->query->has('type') || $request->query->has('tag_ids')) {
            $data = $request->validate([
                'tag_ids' => ['nullable', 'array'],
                'tag_ids.*' => ['integer'],
                // SỬA 31/8 (2, "mở rộng ZIP bài tập" nhiều dạng câu) — thêm 'composite' vào bộ
                // lọc dạng câu, khớp QuestionRepository::idsForPractice() bản mới.
                'type' => ['nullable', 'in:mcq,fill_blank,coding,composite'],
            ]);

            $started = $this->service->start($data['tag_ids'] ?? [], $data['type'] ?? null);

            if ($started) {
                return redirect()->route('student.practiceByQuestion.play');
            }

            return redirect()->route('student.practiceByQuestion.setup')
                ->withErrors(['tag_ids' => 'Không tìm thấy câu hỏi phù hợp bộ lọc — thử bỏ bớt điều kiện lọc.']);
        }

        return view('student.practice.by-question-setup', $this->service->setupData());
    }

    public function start(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer'],
            // SỬA 9/9 (6) — LỖI CŨ: danh sách này thiếu 'composite' trong khi setup() ở trên đã
            // có và idsForPractice() cũng luyện được dạng đó — học sinh chọn "Câu nhiều phần" rồi
            // bấm Bắt đầu là bị chặn ở validation, không bao giờ luyện được dạng này.
            'type' => ['nullable', 'in:mcq,fill_blank,coding,composite'],
        ]);

        $started = $this->service->start($data['tag_ids'] ?? [], $data['type'] ?? null);

        if (! $started) {
            return redirect()->route('student.practiceByQuestion.setup')
                ->withErrors(['tag_ids' => 'Không tìm thấy câu hỏi phù hợp bộ lọc — thử bỏ bớt điều kiện lọc.']);
        }

        return redirect()->route('student.practiceByQuestion.play');
    }

    /**
     * student.practiceByQuestion.startExercise (31/8, "ZIP bài tập" gắn vào sản phẩm) — "Làm
     * bài" 1 bài tập cụ thể từ trang "Tài liệu của tôi". Kiểm tra lại quyền sở hữu sản phẩm Ở
     * ĐÂY (không tin trang "Tài liệu của tôi" đã lọc đúng — cùng nguyên tắc "2 request độc lập"
     * dùng khắp nơi trong hệ thống, ví dụ AccessService::downloadResource()) — chặn cả việc học
     * sinh tự gõ URL vào thẳng 1 bài tập của sản phẩm mình chưa mua.
     */
    /**
     * SỬA 24/9 (khách: "nút Làm bài ngay ở trang Luyện tập công khai — bấm vào là vào 1 câu
     * bất ngờ random cho người ta làm") — MỞ THẲNG MỘT CÂU NGẪU NHIÊN.
     *
     * Trước đây nút đó dẫn sang màn setup (chọn dạng câu + chuyên đề rồi mới bắt đầu). Đúng cho
     * người biết mình muốn luyện gì, nhưng người mới vào thì khựng lại ngay ở bước chọn — mà
     * nút tên là "Làm bài NGAY".
     *
     * Bốc từ ĐÚNG kho câu mà trang công khai đang bày ra (Public\PracticeService::problemRows():
     * đã phát hành, không thuộc sản phẩm nào, thuộc các dạng có trong danh mục luyện tập) nên
     * không bao giờ bốc trúng câu học sinh chưa có quyền xem.
     *
     * ƯU TIÊN CÂU CHƯA TỪNG LÀM ĐÚNG: bốc ngẫu nhiên thuần thì người làm nhiều sẽ liên tục gặp
     * lại bài mình đã giải xong — hết "bất ngờ". Làm hết kho rồi mới quay vòng lại toàn bộ.
     */
    public function random(Request $request): RedirectResponse
    {
        $user = Auth::user();

        // SỬA 3/10 — bốc từ ĐÚNG kho mà danh sách "Bài tập chuyên đề" đang bày ra: câu đã nằm
        // trong đề luyện tập thì không bốc trúng nữa, nếu không bấm "Làm bài ngay" lại rơi vào
        // một câu không hề có trong danh sách. Xem App\Support\PracticeQuestionPool.
        $pool = fn () => PracticeQuestionPool::excludeExamQuestions(
            Question::query()
                ->where('status', ContentStatus::Published->value)
                ->whereNull('product_id')
                ->whereIn('type', array_keys(PracticeFilters::TYPE_META))
        );

        // Một truy vấn gọn thay cho whereHas lồng nhau: các câu người này đã từng làm ĐÚNG.
        $solvedIds = DB::table('attempt_answers')
            ->join('attempts', 'attempts.id', '=', 'attempt_answers.attempt_id')
            ->where('attempts.user_id', $user->id)
            ->where('attempt_answers.verdict', VerdictStatus::Accepted->value)
            ->distinct()
            ->pluck('attempt_answers.question_id')
            ->all();

        $question = $pool()->whereNotIn('id', $solvedIds)->inRandomOrder()->first()
            ?? $pool()->inRandomOrder()->first();

        if ($question === null) {
            return redirect()->route('practice.index')
                ->withErrors(['practice' => 'Kho luyện tập chưa có câu nào đang phát hành.']);
        }

        // SỬA 11/10 — như setup(): nhớ trang/bộ lọc đang xem để "Thoát bài tập" quay lại đúng chỗ.
        $this->service->startForQuestion(
            $question->id,
            \App\Support\PracticeReturnUrl::clean($request->input('return_url')) ?? route('practice.index'),
            'Về Luyện tập',
        );

        return redirect()->route('student.practiceByQuestion.play');
    }

    /**
     * SỬA 30/9 (6) (khách: "thiếu nút bài tiếp theo và bài trước... click bài tiếp theo thì nó
     * hiển thị theo thứ tự hiển thị theo dạng bài") — chuyển sang bài liền trước/liền sau.
     *
     * Ba cửa kiểm, đi theo đúng nguyên tắc "2 request độc lập" dùng khắp hệ thống — KHÔNG tin
     * rằng hai nút hiện ra ở thanh dưới đã được lọc đúng:
     *   1. bài phải ĐANG PHÁT HÀNH;
     *   2. bài thuộc một sản phẩm thì phải có quyền với sản phẩm đó;
     *   3. bài phải NẰM TRONG danh sách của phiên đang mở (switchToSibling trả false thì 404) —
     *      chặn việc sửa id trên form để nhảy sang một bài mình không được mở.
     */
    public function sibling(Question $exercise): RedirectResponse
    {
        abort_if($exercise->status !== ContentStatus::Published, 404);

        if ($exercise->product_id !== null) {
            abort_unless(\App\Support\ProductExerciseLinks::canAccess(Auth::user(), $exercise, $this->accessGate), 403); // SỬA 27/10 lần 2 — tính cả tài liệu dùng ké
        }

        abort_unless($this->service->switchToSibling($exercise->id), 404);

        return redirect()->route('student.practiceByQuestion.play');
    }

    public function startExercise(Request $request, Question $exercise): RedirectResponse
    {
        abort_if($exercise->product_id === null, 404);

        // SỬA 27/10 lần 2 (bài DÙNG KÉ) — được mở nếu có quyền tài liệu gốc HOẶC một tài liệu đang dùng ké bài này. Tài liệu
        // "đang đứng" ưu tiên ?san_pham= (màn đọc gửi kèm) để Bài trước / Bài tiếp đi đúng danh sách của tài liệu đó.
        $product = \App\Support\ProductExerciseLinks::contextProduct(Auth::user(), $exercise, $this->accessGate, ctype_digit((string) $request->input('san_pham')) ? (int) $request->input('san_pham') : null);
        abort_unless($product !== null, 403);
        $siblings = \App\Support\ProductExerciseLinks::supported()
            && ((int) $product->id !== (int) $exercise->product_id || \App\Support\ProductExerciseLinks::linkedQuestionIds((int) $product->id) !== [])
            ? \App\Support\ProductExerciseLinks::siblingIds((int) $product->id)
            : null;

        $data = $request->validate([
            'return_url' => ['nullable', 'string', 'max:2000'],
            // SỬA 16/10 — chữ nút Quay lại ở màn làm bài (vd mở từ màn đọc tài liệu: "Quay lại đọc tài liệu").
            'back_label' => ['nullable', 'string', 'max:60'],
        ]);

        // Chặn open-redirect: chỉ nhận đường dẫn NỘI BỘ bắt đầu bằng đúng 1 dấu '/' (không phải
        // '//host/...' — dạng protocol-relative có thể trỏ ra domain khác) — 'return_url' tuy
        // do server tự đặt vào form ẩn ở mine.blade.php, nhưng vẫn là input POST nên không tin
        // nguyên văn giá trị người dùng gửi lên (16 mục 3).
        $returnUrl = $data['return_url'] ?? null;
        if ($returnUrl !== null && (! str_starts_with($returnUrl, '/') || str_starts_with($returnUrl, '//'))) {
            $returnUrl = null;
        }

        $this->service->startForQuestion($exercise->id, $returnUrl, $returnUrl !== null ? ($data['back_label'] ?? null) : null, $siblings, (int) $product->id);

        return redirect()->route('student.practiceByQuestion.play');
    }

    /**
     * SỬA 31/8 (3, khách yêu cầu): "Làm bài" 1 bài tập sản phẩm (mode='single_question', mở
     * qua startExercise() ở trên — TỪ trang "Tài liệu của tôi") giờ dùng 1 UI RIÊNG
     * (student.practice.exercise-play), KHÔNG dùng chung view với "Luyện tập theo câu"
     * (student.practice.by-question-play) nữa — 2 luồng khác hẳn về ngữ cảnh (làm 1 bài tập cụ
     * thể của sản phẩm đã mua, có đề bài PDF cần hiện ra, KHÔNG có khái niệm "câu tiếp theo/
     * điểm luyện tập") dù dùng chung state/logic chấm ở PracticeByQuestionService. Vẫn CÙNG 1
     * route/action — chỉ chọn template theo 'mode' đã có sẵn trong $data (playData()).
     */
    public function play(Request $request): View|RedirectResponse
    {
        $data = $this->service->playData();

        if ($data === null) {
            return redirect()->route('student.practiceByQuestion.setup');
        }

        $view = ($data['mode'] ?? null) === 'single_question'
            ? 'student.practice.exercise-play'
            : 'student.practice.by-question-play';

        return view($view, $data);
    }

    /**
     * SỬA 24/8 (v4) — thêm 'code_source'/'language' cho câu Lập trình (xem
     * PracticeByQuestionService::answer() — chỉ GHI NHẬN bài làm, không tự chấm đúng/sai vì
     * chưa có sandbox chấm code thật).
     */
    public function answer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'selected_option' => ['nullable', 'integer'],
            'text' => ['nullable', 'string', 'max:500'],
            'code_source' => ['nullable', 'string', 'max:20000'],
            'language' => ['nullable', 'string', 'max:30'],
            // SỬA 7/10 — nhật ký làm bài (JSON do trình duyệt gửi kèm lúc nộp); PracticeByQuestionService
            // tự lọc/cắt lại từng dòng nên ở đây chỉ chặn kích thước.
            'activity_log' => ['nullable', 'string', 'max:60000'],
            // SỬA 31/8 (2) — câu Composite gửi lên 1 mảng ['<code phần>' => '<trả lời thô>']
            // (xem PracticeByQuestionService::gradeCompositeParts()) — mỗi giá trị có thể là
            // chữ cái (single_choice), "true"/"false", văn bản ngắn, hoặc cả đoạn tự luận, nên
            // để string chung, giới hạn đủ rộng cho phần tự luận dài nhất.
            'parts' => ['nullable', 'array'],
            'parts.*' => ['nullable', 'string', 'max:5000'],
        ]);

        if (! $this->service->answer($data)) {
            return redirect()->route('student.practiceByQuestion.setup');
        }

        return redirect()->route('student.practiceByQuestion.play');
    }

    /**
     * student.practiceByQuestion.run (SỬA 18/9, khách: "chỗ chạy test không được") — chạy thử
     * mã với dữ liệu vào tự gõ, trả JSON cho ô Output. KHÔNG chấm điểm, không đụng tiến trình
     * phiên luyện — xem PracticeByQuestionService::runOnce().
     *
     * Trả 200 kể cả khi chạy hỏng, kèm ok=false + message: phía trình duyệt chỉ cần đọc 1 chỗ
     * là biết hiện gì, không phải phân biệt lỗi HTTP với lỗi nghiệp vụ.
     */
    public function run(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code_source' => ['nullable', 'string', 'max:20000'],
            'language' => ['nullable', 'string', 'max:30'],
            // Dữ liệu vào tự gõ — giới hạn rộng rãi nhưng có chặn để không ai dán cả tệp lớn.
            'stdin' => ['nullable', 'string', 'max:20000'],
        ]);

        return response()->json($this->service->runOnce($data));
    }

    public function next(Request $request): RedirectResponse
    {
        $this->service->advance();

        return redirect()->route('student.practiceByQuestion.play');
    }

    /**
     * student.practiceByQuestion.asset (31/8 (2), "mở rộng ZIP bài tập" — audio/ảnh...) — phát/
     * hiện 1 asset đính kèm câu hỏi NGAY trong màn "Làm bài" (khác PDF đề bài, chỉ xem qua link
     * riêng — asset ở đây là nội dung CẦN để trả lời, vd nghe audio nghe-hiểu). Kiểm tra quyền
     * lại Ở ĐÂY (không tin riêng việc câu hỏi này có mặt trong phiên luyện của học sinh — cùng
     * nguyên tắc "2 request độc lập" dùng khắp hệ thống): (1) câu hỏi phải Đã phát hành — chặn
     * asset của câu Nháp/Lưu trữ lộ ra dù có ai đoán đúng URL; (2) nếu là bài tập RIÊNG của 1
     * sản phẩm (product_id khác null) thì phải qua canAccessProduct() như startExercise() —
     * câu hỏi thuộc Kho chung (product_id null) đã công khai cho vòng luyện tập, không cần
     * kiểm tra thêm.
     */
    public function asset(Question $question, string $asset)
    {
        abort_unless($question->status === ContentStatus::Published, 404);

        if ($question->product_id !== null) {
            abort_unless(\App\Support\ProductExerciseLinks::canAccess(Auth::user(), $question, $this->accessGate), 403); // SỬA 27/10 lần 2 — tính cả tài liệu dùng ké
        }

        $info = $question->findAsset($asset);
        abort_if($info === null, 404);

        return Storage::disk('local')->response($info['path'], $info['filename']);
    }

    /**
     * SỬA (nối "Xem đề bài" PDF cho học sinh) — câu hỏi nhập từ gói ZIP chỉ có 1 dòng ghi chú
     * làm Question::body ("Đề bài đầy đủ nằm trong tệp PDF đính kèm..."), đề bài THẬT nằm
     * trong statement.pdf (xem Question::attachmentInfo()) — trước đây by-question-play.blade
     * .php có ghi chú sẽ hiện link "Xem đề bài" riêng nhưng CHƯA có route/hàm nào phục vụ,
     * khiến học sinh chỉ thấy đúng dòng ghi chú, không có cách nào xem đề bài thật (báo cáo lỗi
     * hiển thị của giáo viên). Kiểm tra quyền giống HỆT asset() ở trên (2 route độc lập, không
     * tin lẫn nhau): (1) câu hỏi phải Đã phát hành; (2) nếu là bài tập riêng 1 sản phẩm thì phải
     * qua canAccessProduct(). CHỈ nhận kind cố định 'statement' (không nhận tham số kind từ
     * client) — 'solution'/'reference' (lời giải/code mẫu) KHÔNG BAO GIỜ được lộ cho học sinh
     * qua route này.
     */
    public function statement(Question $question)
    {
        abort_unless($question->status === ContentStatus::Published, 404);

        if ($question->product_id !== null) {
            abort_unless(\App\Support\ProductExerciseLinks::canAccess(Auth::user(), $question, $this->accessGate), 403); // SỬA 27/10 lần 2 — tính cả tài liệu dùng ké
        }

        $info = $question->attachmentInfo('statement');
        abort_if($info === null, 404);

        return Storage::disk('local')->response($info['path'], $info['filename']);
    }

    /**
     * SỬA 1/10 (khách: "trang luyện tập public tab Hướng dẫn thì lấy đổ dữ liệu field lời giải
     * ra có sẵn trong database rồi, tab bài mẫu thì lấy ở field code mẫu ra") — 2 route phục vụ
     * tệp LỜI GIẢI và CODE MẪU cho học sinh ở màn làm bài.
     *
     * ĐÂY LÀ THAY ĐỔI CÓ CHỦ Ý VỀ CHÍNH SÁCH: trước hôm nay 2 tệp này bị chặn tuyệt đối với học
     * sinh (xem ghi chú ở statement() ngay trên và ở Question::attachmentInfo()) vì chúng là đáp
     * án. Khách chốt mở ra ở màn LUYỆN TẬP. Hai chỗ KHÁC vẫn chặn như cũ, cố ý:
     *   · Student\AssessmentService (phòng thi / chấm đề) — chỉ 'statement';
     *   · màn thi đấu (competitions) — không có 2 tab này.
     * Muốn chỉ cho xem SAU KHI nộp thì xem ghi chú ở exercise-play.blade.php (có sẵn chỗ chặn).
     *
     * Kiểm tra quyền giữ y HỆT statement(): (1) câu phải Đã phát hành; (2) bài tập riêng của 1
     * sản phẩm thì phải qua canAccessProduct(). Mỗi hàm GẮN CỨNG 1 kind, KHÔNG nhận kind từ
     * client — để không bao giờ có đường nào đọc được kind khác qua tham số.
     */
    public function solution(Question $question)
    {
        return $this->guideAttachmentResponse($question, 'solution');
    }

    /** SỬA 1/10 — tệp "Code mẫu" (metadata.attachments.reference), xem solution() ngay trên. */
    public function sampleCode(Question $question)
    {
        return $this->guideAttachmentResponse($question, 'reference');
    }

    /** Phần kiểm tra quyền + trả tệp dùng chung cho solution()/sampleCode() ở trên. */
    private function guideAttachmentResponse(Question $question, string $kind)
    {
        abort_unless($question->status === ContentStatus::Published, 404);

        if ($question->product_id !== null) {
            abort_unless(\App\Support\ProductExerciseLinks::canAccess(Auth::user(), $question, $this->accessGate), 403); // SỬA 27/10 lần 2 — tính cả tài liệu dùng ké
        }

        // LUẬT DUY NHẤT dùng chung với chỗ hiện 2 tab ở màn làm bài — view và route không được
        // lệch nhau (tab hiện ra mà bấm vào 403 thì còn tệ hơn là không hiện).
        abort_unless($this->service->canSeeGuideDocs($question, Auth::user()), 403);

        $info = $question->attachmentInfo($kind);
        abort_if($info === null, 404);

        return Storage::disk('local')->response($info['path'], $info['filename']);
    }

    /** SỬA 31/8 — nếu phiên vừa dừng là "Làm bài" 1 bài tập sản phẩm (có returnUrl lưu sẵn,
     *  xem startForQuestion()), quay lại ĐÚNG trang sản phẩm thay vì trang "Luyện tập" chung. */
    /**
     * SỬA 19/9 (8) — "Thoát bài tập": đã làm bài thì về MÀN TỔNG KẾT (tỉ lệ AC, điểm, kết quả
     * từng câu) chứ không rời đi trắng tay; chưa làm gì thì thoát thẳng như cũ.
     * Xem PracticeByQuestionService::stop().
     */
    public function stop(Request $request): RedirectResponse
    {
        $result = $this->service->stop();

        if ($result['finish']) {
            return redirect()->route('student.practiceByQuestion.play');
        }

        return $result['returnUrl'] !== null
            ? redirect()->to($result['returnUrl'])
            : redirect()->route('student.practice.index');
    }

    /**
     * SỬA 28/10 — trang "đã thoát làm bài" nạp TRONG khung nổi của trang đọc tài liệu: báo trang cha đóng khung (trang đọc
     * giữ nguyên chương / chỗ đang cuộn, không tải lại). Lỡ mở thẳng (không nằm trong khung) thì quay về trang đọc ?ve=.
     */
    public function closed(Request $request): \Illuminate\Http\Response
    {
        $back = (string) $request->query('ve', '');
        if ($back === '' || ! str_starts_with($back, '/') || str_starts_with($back, '//') || preg_match('/[\x00-\x1F\x7F\\\\]/', $back) === 1) {
            $back = route('student.library.index', absolute: false);
        }
        $js = json_encode($back, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);

        return response('<!doctype html><meta charset="utf-8"><title>Đã thoát làm bài</title>'
            .'<script>(function(){var back='.$js.';'
            .'if(window.parent&&window.parent!==window){window.parent.postMessage({type:"oi-exercise-closed"},window.location.origin);}'
            .'else{window.location.replace(back);}})();</script>')
            ->header('Cache-Control', 'no-store');
    }

    /**
     * SỬA 28/10 — trạng thái làm bài (done / progress / open) của CHÍNH người đang đăng nhập cho các bài $ids, tính cho tài
     * liệu ?san_pham= nếu có (bài dùng chung: "bên nào ra bên đó", cùng luật với cột Bài tập). Chỉ đọc bài làm của bản thân.
     */
    public function statuses(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:2000'],
            'ids.*' => ['integer'],
            'san_pham' => ['nullable', 'integer'],
        ]);
        $user = Auth::user();
        $ids = array_values(array_unique(array_map('intval', $data['ids'])));
        $productId = isset($data['san_pham']) ? (int) $data['san_pham'] : null;

        $query = \App\Models\AttemptAnswer::query()
            ->selectRaw('question_id, COUNT(*) as mine, SUM(CASE WHEN verdict = ? OR score > 0 THEN 1 ELSE 0 END) as mine_accepted', ['accepted'])
            ->whereIn('question_id', $ids);
        if ($productId !== null) {
            $linked = array_values(array_intersect($ids, \App\Support\ProductExerciseLinks::linkedQuestionIds($productId)));
            \App\Support\ProductExerciseLinks::answersInProduct($query, (int) $user->id, $productId, $linked);
        } else {
            $query->whereHas('attempt', fn ($q) => $q->where('user_id', $user->id));
        }
        $rows = $query->groupBy('question_id')->get()->keyBy('question_id');

        $out = [];
        foreach ($ids as $id) {
            $row = $rows->get($id);
            $out[$id] = match (true) {
                (int) ($row->mine_accepted ?? 0) > 0 => 'done',
                (int) ($row->mine ?? 0) > 0 => 'progress',
                default => 'open',
            };
        }

        return response()->json(['statuses' => $out]);
    }

    /**
     * SỬA 28/11 (khách: "lọc theo chuyên đề xong thì không có nút Bài trước / Bài tiếp theo; bấm thì phải theo thứ tự
     * bài như đã lọc") — trang Luyện tập gửi kèm ?sib=<id,id,...> = danh sách bài ĐANG HIỆN theo đúng thứ tự (đã lọc
     * chuyên đề, xếp theo sao…). Không tin danh sách: chỉ giữ câu thuộc kho luyện tập chung (đã phát hành, không
     * thuộc sản phẩm, không nằm trong đề) — đúng phạm vi trang Luyện tập — và giữ nguyên thứ tự gửi lên.
     * Không có / không hợp lệ → null (dùng danh sách mặc định như cũ).
     *
     * @return list<int>|null
     */
    private function publicSiblings(Question $question, mixed $raw): ?array
    {
        if ($question->product_id !== null || ! is_string($raw) || $raw === '' || strlen($raw) > 20000) {
            return null;
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $raw)), fn ($v) => $v > 0)));
        if (count($ids) < 2 || count($ids) > 3000 || ! in_array((int) $question->id, $ids, true)) {
            return null;
        }

        $query = Question::query()
            ->whereIn('id', $ids)
            ->where('status', ContentStatus::Published->value)
            ->whereNull('product_id');
        \App\Support\PracticeQuestionPool::excludeExamQuestions($query);
        $allowed = array_flip($query->pluck('id')->map(fn ($v) => (int) $v)->all());

        $ordered = array_values(array_filter($ids, fn ($id) => isset($allowed[$id])));

        return in_array((int) $question->id, $ordered, true) && count($ordered) > 1 ? $ordered : null;
    }
}
