<?php

namespace App\Services\Teacher;

use App\Enums\ContentStatus;
use App\Enums\OwnerType;
use App\Enums\QuestionType;
use App\Enums\Visibility;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\User;
use App\Repositories\Contracts\QuestionBankRepositoryInterface;
use App\Repositories\Contracts\QuestionRepositoryInterface;
use App\Repositories\Contracts\TagRepositoryInterface;
use App\Services\PdfTextExtractor;
use App\Services\QuestionPublishGuard;
use App\Support\ProvinceCatalog;
use App\Support\QuestionDifficulty;
use App\Support\QuestionZipPackage;
use App\Support\SubjectCatalog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Tổng hợp dữ liệu cho teacher.questions.index/create/edit — kho riêng của
 * giáo viên (6.5): chỉ giáo viên tạo/chỉnh/sử dụng trong lớp của mình; không
 * mặc định thấy/sửa kho chung hoặc kho giáo viên khác.
 */
class QuestionService
{
    /** Giới hạn hiển thị/trang — đủ lớn để "Tất cả" thực sự hiện hết trong đa số trường hợp thực tế. */
    private const LIST_LIMIT = 500; // SỬA 8/10: 200 -> 500 để giao diện chia trang 10 dòng/trang có đủ dữ liệu (logic lọc không đổi).

    /**
     * SỬA 18/9 — nhãn trạng thái cho dropdown BỘ LỌC (giống Admin\ContentService::
     * CONTENT_STATUS_OPTIONS). Khác draftLabel() bên dưới: hàm đó sinh nhãn CHI TIẾT cho từng
     * dòng ("Nháp — thiếu cấu hình chấm"), không dùng làm giá trị lọc được.
     */
    private const STATUS_FILTER_OPTIONS = [
        'draft' => 'Nháp',
        'published' => 'Phát hành',
        'archived' => 'Lưu trữ',
    ];

    public function __construct(
        private readonly QuestionRepositoryInterface $questions,
        private readonly QuestionBankRepositoryInterface $questionBanks,
        private readonly QuestionPublishGuard $publishGuard,
        private readonly TagRepositoryInterface $tags,
        // SỬA 3/9 (nối trích PDF thành text cho đề bài nhập ZIP) — xem
        // placeholderBodyForZipImport() bên dưới.
        private readonly PdfTextExtractor $pdfTextExtractor,
    ) {}

    /** teacher.questions.create/.edit — danh sách tag để tick chọn (xem App\Models\Tag). */
    public function allTags(): Collection
    {
        return $this->tags->allOrderedByName();
    }

    /**
     * teacher.questions.index — "Kho bài tập / câu hỏi và đề" của giáo viên.
     *
     * SỬA 7/10 (khách: "Kho câu hỏi của tôi đổi thành Kho bài tập / câu hỏi và đề và xây như
     * admin, chỉ khác là giáo viên không xem được Tag/Chuyên đề") — dựng lại đúng khung màn
     * admin/content/index: các TAB là
     *   - used       : câu hỏi của tôi ĐÃ nằm trong đề (tab mặc định, giống admin);
     *   - unused     : câu hỏi của tôi CHƯA nằm trong đề nào;
     *   - assessments: Đề/bộ bài PDF của tôi (thay cho mục "Đề PDF của tôi" ở menu cũ);
     *   - shared     : Kho chung — chỉ XEM (6.5: giáo viên không sửa/phát hành/lưu trữ được).
     * Không có tab Tag/Chuyên đề — việc đó của Admin.
     *
     * Bộ lọc còn Khối/Tỉnh thành/Năm/Tìm kiếm (+ chip Môn, tab Dạng câu) như admin vừa gọn lại.
     * Cả 2 màn vẫn đi qua CÙNG QuestionRepository::allWithOwnerFiltered() nên không lệch luật lọc.
     *
     * @param  int  $paperCount  số đề PDF của giáo viên (do controller đếm) để in lên tab "Đề/bộ bài".
     */
    /** SỬA 6/11 — số câu mỗi trang của Kho giáo viên (bằng admin: ContentService::QUESTIONS_PER_PAGE). */
    public const PER_PAGE = 10;

    public function listForTeacher(User $user, string $tab, array $filters = [], int $paperCount = 0, int $page = 1): array
    {
        // Link cũ (?tab=all|published|draft) rơi về tab mặc định.
        // SỬA 6/11 (khách: "giáo viên bỏ tab Kho chung, chả cần") — bỏ tab 'shared'; link cũ ?tab=shared rơi về Bài chung.
        $activeTab = in_array($tab, ['used', 'unused', 'assessments'], true) ? $tab : 'unused';
        $isShared = $activeTab === 'shared';
        $isQuestionTab = $activeTab !== 'assessments';

        // SỬA 6/11 (khách: "giáo viên được chuyển từ admin qua thì xem được hết") — quản trị đang ở vai Giáo viên: tab Bài chung /
        // Bài của đề lấy câu của MỌI người (không lọc chủ sở hữu). Giáo viên thường: như cũ, chỉ câu của mình.
        $seeAll = $user->actingRole() === \App\Models\Role::TEACHER;
        // SỬA 6/11 (khách: "giáo viên nào chỉ được xem của giáo viên đó") — khoá chặt cả owner_type = teacher (không chỉ owner_id).
        $ownerScope = $seeAll ? [] : ['owner_id' => $user->id, 'owner_type' => OwnerType::Teacher->value];
        $counts = [
            'used' => $this->questions->countAllFiltered($ownerScope + ['in_exam' => 'used']),
            'unused' => $this->questions->countAllFiltered($ownerScope + ['in_exam' => 'unused']),
        ];
        // SỬA 3/11 — "Bài phổ thông" của giáo viên (mỗi bài = 1) tính vào tab Bài chung, chip môn và chip dạng.
        $generalSetSubjects = \App\Services\GeneralSetBankService::countsBySubject($seeAll ? null : (int) $user->id);
        $generalSetTotal = array_sum($generalSetSubjects);
        $counts['unused'] += $generalSetTotal;

        $tabs = [
            ['label' => 'Bài chung', 'href' => route('teacher.questions.index', ['tab' => 'unused']), 'active' => $activeTab === 'unused', 'count' => $counts['unused']],
            ['label' => 'Bài của đề', 'href' => route('teacher.questions.index', ['tab' => 'used']), 'active' => $activeTab === 'used', 'count' => $counts['used']],
            ['label' => 'Đề thi', 'href' => route('teacher.questions.index', ['tab' => 'assessments']), 'active' => $activeTab === 'assessments', 'count' => $paperCount],
        ];

        $scope = $isShared
            ? ['owner_type' => OwnerType::Shared->value]
            : $ownerScope + ['in_exam' => $activeTab === 'unused' ? 'unused' : 'used'];

        $query = $scope + [
            'subject' => $filters['subject'] ?? null,
            'grade' => $filters['grade'] ?? null,
            'type' => $filters['type'] ?? null,
            'province' => $filters['province'] ?? null,
            'exam_year' => $filters['exam_year'] ?? null,
            'io' => $filters['io'] ?? null,
            // SỬA 11/11 — lọc theo chuyên đề (tag), xem QuestionRepository::applyQuestionBankFilters().
            'tag' => $filters['tag'] ?? null,
            'q' => $filters['q'] ?? null,
        ];

        $questions = [];
        $total = 0;
        $pagination = null;
        $lead = ['leadPrevId' => null, 'leadPrevType' => null, 'leadNextId' => null, 'leadNextType' => null];
        if ($isQuestionTab) {
            // SỬA 6/11 (khách: "bên giáo viên UI như admin, tối ưu luôn") — PHÂN TRANG MÁY CHỦ 10 câu/trang y như admin. Trước đây
            // nạp tới 500 câu (kèm cả bộ test trong grading_config) rồi mới chia trang trên trình duyệt → rất chậm. Giờ chỉ nạp cột
            // nhẹ của 10 câu; riêng câu Nháp của trang này nạp đủ để ghi đúng lý do "Nháp — thiếu …".
            // Tổng ĐÃ LỌC (số trên tab vẫn là tổng toàn kho) — giống tab Câu hỏi bên Admin.
            $total = $this->questions->countAllFiltered($query);
            $perPage = self::PER_PAGE;
            $lastPage = max(1, (int) ceil($total / $perPage));
            $page = min(max(1, $page), $lastPage);
            $pagination = ['page' => $page, 'perPage' => $perPage, 'lastPage' => $lastPage, 'total' => $total];

            $pageRows = $this->questions->allWithOwnerFiltered($query, $perPage, ($page - 1) * $perPage, true);
            $draftIds = $pageRows->filter(fn (Question $q) => $q->status === ContentStatus::Draft)->pluck('id')->all();
            $fullDrafts = $draftIds === [] ? collect() : Question::query()->whereIn('id', $draftIds)->get()->keyBy('id');
            $questions = $pageRows
                ->map(fn (Question $q) => $this->mapQuestionRow($q, readOnly: $isShared, full: $fullDrafts->get($q->id)))
                ->all();

            // Câu liền trước đầu trang / liền sau cuối trang — để nút "Đưa lên trước / Đưa xuống dưới" ở mép trang vẫn đổi chỗ được.
            if (! $isShared) {
                $prev = $page > 1 ? $this->questions->allWithOwnerFiltered($query, 1, ($page - 1) * $perPage - 1, true)->first() : null;
                $next = $page < $lastPage ? $this->questions->allWithOwnerFiltered($query, 1, $page * $perPage, true)->first() : null;
                $lead = [
                    'leadPrevId' => $prev?->id, 'leadPrevType' => $prev?->type->value,
                    'leadNextId' => $next?->id, 'leadNextType' => $next?->type->value,
                ];
            }
        }

        return [
            'tab' => $activeTab,
            'tabs' => $tabs,
            'questions' => $questions,
            'total' => $total,
            'pagination' => $pagination,
        ] + $lead + [
            'filters' => [
                'subject' => $filters['subject'] ?? null,
                'grade' => $filters['grade'] ?? null,
                'type' => $filters['type'] ?? null,
                'province' => $filters['province'] ?? null,
                'exam_year' => $filters['exam_year'] ?? null,
                'io' => $filters['io'] ?? null,
                'tag' => $filters['tag'] ?? null, // SỬA 11/11
                'q' => $filters['q'] ?? null,
            ],
            'isShared' => $isShared,
            'subjectOptions' => SubjectCatalog::SUBJECTS,
            'gradeOptions' => SubjectCatalog::GRADES,
            'questionTypeOptions' => collect(QuestionType::cases())->mapWithKeys(fn (QuestionType $t) => [$t->value => $t->label()])->all(),
            // SỬA 11/11 — danh sách chuyên đề cho ô lọc mới; giống Admin\ContentService::indexData().
            'tagOptions' => $isQuestionTab ? $this->tags->allOrderedByName()->pluck('name', 'id')->all() : [],
            // Chia <optgroup> (hiện hành / tên cũ trước sáp nhập 2025) cho danh sách khỏi rối mắt.
            'provinceGroups' => ProvinceCatalog::groups(),
            'examYearOptions' => ProvinceCatalog::years(),
            'subjectCounts' => $isQuestionTab
                ? \App\Services\GeneralSetBankService::addSubjectCounts($this->questions->countsBySubject($scope), $activeTab === 'unused' ? $generalSetSubjects : [])
                : [],
            'generalSetCount' => $activeTab === 'unused' ? $generalSetTotal : 0,
            // Dải TAB theo dạng câu kèm số lượng, như admin.
            'typeCounts' => $isQuestionTab ? $this->questions->countsByType($scope) : [],
        ];
    }

    private function mapQuestionRow(Question $q, bool $readOnly, ?Question $full = null): array
    {
        return [
            'id' => $q->id,
            'title' => $q->title,
            // SỬA 18/9 — 5 trường dưới đây là phần "đầy đủ như admin" của bảng: mã câu hỏi dưới
            // tên, Môn/Khối (để thấy ngay câu nào chưa phân loại), Chủ sở hữu (phân biệt câu của
            // mình với câu Kho chung ở tab chỉ xem) và Độ khó.
            'code' => $q->code,
            'subject' => $q->subjectLabel(),
            'grade' => $q->gradeLabel(),
            // SỬA 1/10 — hiện luôn Tỉnh thành/Năm để nhìn bảng là kiểm chứng được 2 ô lọc mới.
            'province' => $q->provinceLabel(),
            'examYear' => $q->examYearLabel(),
            'owner' => $q->owner_type === OwnerType::Shared ? 'Kho chung' : ('GV '.($q->owner->name ?? '')),
            'difficulty' => QuestionDifficulty::label(QuestionDifficulty::resolve($q->metadata, (int) $q->points)),
            // false = chưa ai đặt, đang SUY theo điểm câu hỏi (view hiện mờ đi cho khỏi nhầm).
            'difficultySet' => QuestionDifficulty::stored($q->metadata) !== null,
            // SỬA 28/10 — cột Input/Output (null = không phải câu Lập trình).
            'io' => $q->ioInfo(),
            // SỬA 8/9 (4) — 'type' giờ là NHÃN tiếng Việt để hiện thẳng ra bảng; 'typeValue' giữ
            // mã gốc cho phần chọn icon ở view (icon map theo mã, không theo nhãn — đổi chữ nhãn
            // sau này không làm mất icon). Xem App\Enums\QuestionType::label().
            'type' => $q->type->label(),
            'typeValue' => $q->type->value,
            'status' => $q->status === ContentStatus::Published ? 'Phát hành' : ($q->status === ContentStatus::Archived ? 'Lưu trữ' : $this->draftLabel($full ?? $q)),
            'tone' => $q->status === ContentStatus::Published ? 'success' : ($q->status === ContentStatus::Archived ? 'neutral' : 'warning'),
            'canPublish' => ! $readOnly && $q->status === ContentStatus::Draft,
            'canArchive' => ! $readOnly && $q->status !== ContentStatus::Archived,
            'readOnly' => $readOnly,
        ];
    }

    /**
     * Nhãn nháp chi tiết dựa trên App\Services\QuestionPublishGuard::canPublish() —
     * cùng một cổng kiểm tra dùng khi thật sự phát hành (6.2/6.4), tránh 2 nơi lệch luật.
     */
    private function draftLabel(Question $q): string
    {
        $decision = $this->publishGuard->canPublish($q);

        if ($decision->allowed) {
            return 'Nháp';
        }

        return match ($decision->primaryReasonCode) {
            'missing_content' => 'Nháp — thiếu nội dung',
            'requires_new_version' => 'Nháp — cần tạo phiên bản mới',
            default => 'Nháp — thiếu cấu hình chấm',
        };
    }

    /** Chỉ giáo viên sở hữu mới được xem/sửa (6.5: không mặc định thấy/sửa kho giáo viên khác). */
    /**
     * SỬA 10/10 — đổi chỗ 2 câu LIỀN KỀ trong danh sách của giáo viên (xem App\Support\QuestionReorder).
     * "up"  : $question lên trước $neighbor; "down" : $question xuống sau $neighbor (= $neighbor lên trước $question).
     *
     * @return array{ok:bool, message?:string}
     */
    public function moveNeighbor(User $teacher, Question $question, Question $neighbor, string $dir): array
    {
        return $dir === 'down'
            ? \App\Support\QuestionReorder::moveBefore($neighbor, $question, $teacher->id)
            : \App\Support\QuestionReorder::moveBefore($question, $neighbor, $teacher->id);
    }

    public function findOwned(User $teacher, int $id): Question
    {
        $question = $this->questions->findOrFail($id);

        // SỬA 6/11 — quản trị đang ở vai Giáo viên được mở / sửa mọi câu (như ở khu quản trị).
        abort_unless(($question->owner_type === OwnerType::Teacher && (int) $question->owner_id === $teacher->id)
            || $teacher->actingRole() === \App\Models\Role::TEACHER, 403);

        return $question;
    }

    public function findOrCreatePersonalBank(User $teacher): QuestionBank
    {
        $bank = $this->questionBanks->findPersonalBank($teacher->id);

        if ($bank !== null) {
            return $bank;
        }

        return $this->questionBanks->create([
            'name' => 'Kho câu hỏi của '.$teacher->name,
            'owner_type' => OwnerType::Teacher,
            'owner_id' => $teacher->id,
        ]);
    }

    /** teacher.questions.store — tạo câu hỏi mới trong kho riêng (6.5), luôn bắt đầu "Nháp". */
    public function store(User $teacher, array $data): Question
    {
        $bank = $this->findOrCreatePersonalBank($teacher);

        $code = 'Q-'.$teacher->id.'-'.now()->format('ymd').'-'.random_int(1000, 9999);
        $data = $this->applyIoMode($data, $code);

        $question = $this->questions->create([
            'bank_id' => $bank->id,
            'code' => $code,
            'owner_type' => OwnerType::Teacher,
            'owner_id' => $teacher->id,
            'visibility' => Visibility::Private,
            'status' => ContentStatus::Draft,
            'version' => 1,
            'created_by' => $teacher->id,
            ...$this->buildAttributes($data),
        ]);

        $question->tags()->sync($this->resolveTagIds($data));

        // SỬA 1/10 — phải gọi SAU create() vì đường dẫn tệp lấy theo $question->id.
        $this->applyManualUploads($question, $data);

        return $question;
    }

    /**
     * teacher.questions.update — nếu câu đã có người làm (AttemptAnswer tồn tại), KHÔNG sửa
     * âm thầm mà tạo phiên bản mới (6.2: "không sửa âm thầm làm thay đổi ý nghĩa kết quả cũ"),
     * dùng lại đúng App\Services\QuestionPublishGuard::createNewVersion() — cùng luật với
     * lúc publish, tránh 2 nơi lệch nhau.
     */
    public function update(Question $question, array $data): Question
    {
        $data = $this->applyIoMode($data, (string) $question->code);
        $attributes = $this->buildAttributes($data, $question);

        // SỬA 21/9 — luật 6.2 đang TẮT (QuestionPublishGuard::VERSION_ON_EDIT) → sửa thẳng câu gốc.
        if ($this->publishGuard->requiresNewVersion($question)) {
            $newVersion = $this->publishGuard->createNewVersion($question, $attributes);
            $newVersion->tags()->sync($this->resolveTagIds($data));
            // Tệp mới tải lên ghi vào thư mục của BẢN MỚI (questions/{idMới}/…).
            $this->applyManualUploads($newVersion, $data);

            return $newVersion;
        }

        $question->update($attributes);
        $question->tags()->sync($this->resolveTagIds($data));

        // SỬA 1/10 — chạy SAU update() và tự đọc lại metadata mới nhất để 2 bước không ghi đè nhau.
        $this->applyManualUploads($question, $data);

        return $question;
    }

    /**
     * teacher.questions.publish — cùng cổng App\Services\QuestionPublishGuard dùng cho mọi
     * nguồn nhập liệu (6.2, 6.4), không tách riêng luật cho câu tạo tay và câu từ OCR.
     *
     * @throws \Illuminate\Validation\ValidationException nếu chưa đủ điều kiện phát hành.
     */
    public function publish(Question $question): Question
    {
        $decision = $this->publishGuard->canPublish($question);

        if (! $decision->allowed) {
            throw \Illuminate\Validation\ValidationException::withMessages(['publish' => $decision->message]);
        }

        $question->update(['status' => ContentStatus::Published]);

        return $question;
    }

    /** teacher.questions.archive — gỡ khỏi lưu hành, không xóa (Table 27: chỉ 4 trạng thái nội dung). */
    public function archive(Question $question): Question
    {
        $question->update(['status' => ContentStatus::Archived]);

        return $question;
    }

    /**
     * @param  Question|null  $current  câu đang sửa (null = đang tạo mới) — cần để GỘP metadata,
     *                                  xem mergeDifficultyIntoMetadata().
     */
    private function buildAttributes(array $data, ?Question $current = null): array
    {
        $attributes = [
            'type' => $data['type'],
            'title' => $data['title'],
            // SỬA 8/9 (3) ("phân loại kho câu hỏi theo môn") — câu giáo viên tự tạo cũng hiện ở
            // tab "Câu hỏi" của admin, nên cũng cần Môn/Khối, nếu không sẽ đọng lại nhóm "Chưa
            // phân loại". Chuẩn hoá qua SubjectCatalog, giá trị lạ -> null (giống Admin\ContentService).
            'subject' => SubjectCatalog::normalize($data['subject'] ?? null),
            'grade' => SubjectCatalog::normalizeGrades($data['grades'] ?? null, $data['grade'] ?? null),
            // SỬA 1/10 — chuẩn hoá qua ProvinceCatalog thay vì tin thẳng input: mã lạ (form bị
            // sửa tay/link cũ) thành null = "Chưa gán", không lưu rác vào cột lọc.
            'province' => ProvinceCatalog::normalizeForQuestion($data['province'] ?? null),
            'exam_year' => ProvinceCatalog::normalizeYear($data['exam_year'] ?? null),
            ...\App\Support\QuestionSource::attributes($data), // SỬA 10/10 — ô Nguồn
            // SỬA 1/10 (khách: "bên giáo viên cũng update giúp tôi luôn") — ô "Nội dung đề bài"
            // đang ẩn ở form, nên PHẢI phân biệt "form không gửi ô body" (GIỮ NGUYÊN đề bài cũ)
            // với "form gửi ô body rỗng" (CỐ Ý xoá). Trước đây dòng này là `$data['body']` nên
            // ẩn ô đi là mỗi lần Lưu xoá sạch đề bài. Giống Admin\ContentService::questionUpdate().
            'body' => array_key_exists('body', $data) ? $data['body'] : $current?->body,
            // SỬA 1/10 (khách: "chọn cơ bản là 2 điểm… khi chọn thì nó tự active vô field điểm
            // luôn không cho nhập điểm") — ĐIỂM tính lại Ở ĐÂY từ độ khó, KHÔNG tin ô input (ô
            // readonly vẫn sửa được bằng DevTools mà điểm thì ảnh hưởng kết quả chấm). Bảng quy
            // đổi ở QuestionDifficulty::POINTS. Rơi về ô input chỉ khi KHÔNG chọn độ khó.
            'points' => QuestionDifficulty::pointsFor($data['difficulty'] ?? null) ?? (int) ($data['points'] ?? 0),
            // SỬA 30/9 — độ ưu tiên hiển thị (số lớn hiện trước), giống bên Admin.
            'display_order' => (int) ($data['display_order'] ?? 0),
            // SỬA 18/9 (khách: "tạo câu hỏi chỗ giáo viên cũng không thấy Độ khó") — độ khó do
            // giáo viên chọn, lưu vào metadata.difficulty giống Admin\ContentService.
            'metadata' => $this->mergeDifficultyIntoMetadata($current?->metadata, $data),
        ];

        // SỬA 18/9 — câu Composite (nhiều phần/nhiều dạng con, CHỈ tạo qua nhập ZIP) KHÔNG có
        // form nhập tay tương ứng, buildGradingConfig() sẽ rơi vào nhánh `default => []` và XOÁ
        // SẠCH cấu hình các phần con nếu gọi cho nó. Giữ NGUYÊN grading_config đã nhập từ ZIP —
        // đúng y cách App\Services\Admin\ContentService::questionUpdate() đã xử lý từ 31/8.
        if (($data['type'] ?? null) !== 'composite') {
            $data['_existing_checker'] = $current?->grading_config['checker'] ?? null; // SỬA 21/10
            $attributes['grading_config'] = $this->buildGradingConfig($data['type'], $data);
        }

        return $attributes;
    }

    /**
     * SỬA 18/9 — bản sao của App\Services\Admin\ContentService::mergeDifficultyIntoMetadata()
     * (2 service tách riêng theo vai trò, không dùng chung trait). Phải GỘP chứ không ghi đè cả
     * cột metadata vì câu nhập từ gói ZIP còn giữ 'attachments'/'source_package'/'taxonomy' ở đó
     * (xem storeFromZipPackage() + attachmentInfo()) — ghi đè sẽ làm mất tệp đính kèm.
     * Bỏ trống ô Độ khó => XOÁ key => trang Luyện tập public tự suy lại theo điểm như trước.
     *
     * @return array<string, mixed>
     */
    private function mergeDifficultyIntoMetadata(?array $current, array $data): array
    {
        $metadata = $current ?? [];
        $value = $data['difficulty'] ?? null;

        if (QuestionDifficulty::isValidKey($value)) {
            $metadata['difficulty'] = $value;
        } else {
            unset($metadata['difficulty']);
        }

        return $metadata;
    }

    /**
     * Cấu trúc grading_config theo loại câu (6.1/6.2) — đọc lại bởi
     * Question::hasMinimumGradingConfig() để xác định đủ điều kiện phát hành.
     *
     * SỬA 19/8 — LỖI CHẤM ĐIỂM THẬT (phát hiện khi làm Giai đoạn 6): 'correct_options' PHẢI
     * lưu CHỈ SỐ (int 0-3, khớp thứ tự mảng 'options') vì App\Services\AttemptService::
     * gradeMcq() so khớp bằng array_map('intval', ...) — trước đây hàm này lưu THẲNG giá trị
     * $data['correct_option'] gửi từ form (khi đó là chữ cái "A"/"B"/"C"/"D", xem sửa cùng lúc
     * ở resources/views/teacher/questions/create.blade.php), intval("B")/("C")/("D") đều ra 0
     * → mọi câu Trắc nghiệm giáo viên tự tạo tay có đáp án đúng KHÁC phương án A đều bị chấm
     * SAI cho học sinh chọn đúng. Ép (int) ở đây, đúng y hệt Admin\ContentService::
     * buildGradingConfig() đã làm từ đầu (nơi \DUY NHẤT trước đó làm đúng logic này).
     */
    private function buildGradingConfig(string $type, array $data): array
    {
        return match ($type) {
            'mcq' => [
                'options' => array_values(array_filter($data['options'] ?? [], fn ($o) => filled($o))),
                'correct_options' => isset($data['correct_option']) && $data['correct_option'] !== ''
                    ? [(int) $data['correct_option']]
                    : [],
            ],
            'fill_blank' => [
                'accepted_answers' => array_values(array_filter(array_map('trim', explode(',', (string) ($data['accepted_answers'] ?? ''))), fn ($v) => $v !== '')),
                'case_sensitive' => (bool) ($data['case_sensitive'] ?? false),
            ],
            'coding' => array_filter([
                'test_cases' => $data['test_cases_parsed'] ?? [],
                'time_limit_ms' => filled($data['time_limit_ms'] ?? null) ? (int) $data['time_limit_ms'] : null,
                'memory_limit_mb' => filled($data['memory_limit_mb'] ?? null) ? (int) $data['memory_limit_mb'] : null,
                // SỬA 21/10 — Cách chấm (App\Support\OutputChecker), giống Admin\ContentService::buildGradingConfig().
                'checker' => \App\Support\OutputChecker::fromInput($data),
                // SỬA 24/8 — xem App\Services\Admin\ContentService::buildGradingConfig() cùng
                // ngày: 3 khoá dưới đây chỉ được "Nhập từ gói ZIP" điền (form nhập tay không có
                // trường tương ứng) — giữ lại trong grading_config để dành cho khi có judge
                // chấm code thật sau này. Vô hại với luồng tạo/sửa câu hỏi thủ công hiện tại.
                'languages' => $data['languages'] ?? null,
                // SỬA 1/10 — file_io KHÔNG còn là "chỉ gói ZIP điền được": form có 2 ô Tên tệp
                // vào / Tên tệp ra. Xem resolveFileIo() bên dưới.
                'file_io' => $this->resolveFileIo($data),
                'subtasks' => $data['subtasks'] ?? null,
            ], fn ($v) => $v !== null),
            default => [],
        };
    }

    /**
     * SỬA 1/10 — ánh xạ 3 tệp đính kèm cố định sang tên ô <input type="file"> trên form câu hỏi
     * của giáo viên. Cố ý TRÙNG tên ô với Admin\Services\ContentService::MANUAL_ATTACHMENT_FIELDS
     * (2 tầng Teacher/Admin trong mã này vốn độc lập, không gọi chéo service của nhau) để 1 blade
     * mẫu/1 cách gọi dùng được ở cả 2 bên.
     *
     * @var array<string, string>
     */
    private const MANUAL_ATTACHMENT_FIELDS = [
        'statement' => 'statement_file',
        'solution' => 'solution_file',
        'reference' => 'reference_file',
    ];

    /**
     * SỬA 1/10 (khách: "bên giáo viên cũng update giúp tôi luôn") — tệp đính kèm nhập TAY. Trước
     * đây chỉ storeFromZipPackage() tạo được metadata.attachments/assets, nên câu giáo viên gõ
     * tay không bao giờ có tab "Đề bài PDF" cho học sinh. Dùng LẠI đúng quy ước đường dẫn của
     * storeZipAttachments()/storeZipAssets() để nơi đọc (Question::attachmentInfo()/findAsset())
     * không phải sửa gì.
     *
     * GỘP chứ không ghi đè: lần Lưu không chọn tệp mới thì tệp cũ giữ nguyên.
     */
    private function applyManualUploads(Question $question, array $data): void
    {
        $metadata = $question->metadata ?? [];
        $currentAttachments = $metadata['attachments'] ?? [];
        $currentAssets = $metadata['assets'] ?? [];

        $statementFile = $data[self::MANUAL_ATTACHMENT_FIELDS['statement']] ?? null;
        $statementBytes = $statementFile instanceof UploadedFile ? $statementFile->get() : null;

        $attachments = $this->mergeManualAttachments($question, $data, $currentAttachments);
        $assets = $this->mergeManualAssets($question, $data, $currentAssets);

        $attributes = [];

        if ($attachments !== $currentAttachments || $assets !== $currentAssets) {
            if ($attachments === []) {
                unset($metadata['attachments']);
            } else {
                $metadata['attachments'] = $attachments;
            }

            if ($assets === []) {
                unset($metadata['assets']);
            } else {
                $metadata['assets'] = $assets;
            }

            $attributes['metadata'] = $metadata;
        }

        /*
         * SỬA 1/10 — BẮT BUỘC phải có: ô "Nội dung đề bài" đang ẩn nên body về null, mà
         * QuestionPublishGuard::canPublish() chặn phát hành khi body rỗng ("Thiếu toàn văn đề
         * bài") -> câu gõ tay sẽ KHÔNG BAO GIỜ phát hành được. Xử lý y như luồng nhập ZIP: trích
         * chữ thật từ tệp PDF đề bài vừa tải lên làm body (placeholderBodyForZipImport() tái dùng
         * nguyên), PDF scan không có lớp chữ thì rơi về dòng ghi chú — vẫn đủ điều kiện phát hành.
         * Chỉ chạy khi body đang RỖNG, để tệp PDF tải lên sau không ghi đè đề bài đã có.
         */
        if ($statementBytes !== null && blank($question->body)) {
            $attributes['body'] = $this->placeholderBodyForZipImport(
                ['title' => $question->title],
                ['statement' => ['content' => $statementBytes]],
            );
        }

        if ($attributes === []) {
            return;
        }

        $question->update($attributes);
    }

    /**
     * 3 tệp đính kèm CỐ ĐỊNH — cùng đường dẫn "questions/{id}/{kind}.{ext}" như
     * storeZipAttachments(). Bỏ chọn chỉ XOÁ KHOÁ trong metadata, KHÔNG xoá tệp trên disk: bản
     * version cũ của câu hỏi có thể đang trỏ vào đúng tệp đó.
     *
     * @param  array<string, array{path:string, filename:string}>  $current
     * @return array<string, array{path:string, filename:string}>
     */
    private function mergeManualAttachments(Question $question, array $data, array $current): array
    {
        $remove = array_map('strval', (array) ($data['remove_attachments'] ?? []));

        foreach (self::MANUAL_ATTACHMENT_FIELDS as $kind => $field) {
            if (in_array($kind, $remove, true)) {
                unset($current[$kind]);
            }

            $file = $data[$field] ?? null;

            if (! $file instanceof UploadedFile) {
                continue;
            }

            $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
            $path = "questions/{$question->id}/{$kind}.{$extension}";
            Storage::disk('local')->put($path, $file->get());

            $current[$kind] = ['path' => $path, 'filename' => $file->getClientOriginalName()];
        }

        return $current;
    }

    /**
     * Ảnh/âm thanh đính kèm — cùng cấu trúc storeZipAssets() để Question::findAsset() đọc được.
     * KHÁC gói ZIP: 'kind' suy từ loại tệp, và 'transcript'/'alt_text' để null vì form không có
     * chỗ gõ cho từng tệp (cần lời thoại/chú thích ảnh thì nhập bằng gói ZIP).
     *
     * @param  array<int, array<string, mixed>>  $current
     * @return array<int, array<string, mixed>>
     */
    private function mergeManualAssets(Question $question, array $data, array $current): array
    {
        $remove = array_map('strval', (array) ($data['remove_assets'] ?? []));

        if ($remove !== []) {
            $current = array_values(array_filter(
                $current,
                fn ($asset) => ! in_array((string) ($asset['id'] ?? ''), $remove, true)
            ));
        }

        foreach ((array) ($data['asset_files'] ?? []) as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $id = (string) Str::uuid();
            $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
            $path = "questions/{$question->id}/assets/{$id}.{$extension}";
            Storage::disk('local')->put($path, $file->get());

            $current[] = [
                'id' => $id,
                'kind' => $this->assetKindFor($file),
                'path' => $path,
                'filename' => $file->getClientOriginalName(),
                'transcript' => null,
                'alt_text' => null,
            ];
        }

        return array_values($current);
    }

    /**
     * 'kind' quyết định học sinh thấy ảnh hay nghe audio, nên KHÔNG tin một mình getMimeType():
     * nó đoán theo nội dung tệp và trả về 'application/octet-stream'/'text/plain' với không ít
     * tệp thật. Đoán theo mime trước, không ra thì xét đuôi tên tệp.
     */
    private function assetKindFor(UploadedFile $file): string
    {
        $mime = (string) $file->getMimeType();

        foreach (['image', 'audio', 'video'] as $kind) {
            if (str_starts_with($mime, $kind.'/')) {
                return $kind;
            }
        }

        return match (strtolower($file->getClientOriginalExtension())) {
            'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg' => 'image',
            'mp3', 'm4a', 'aac', 'wav', 'ogg', 'oga', 'opus', 'weba' => 'audio',
            'mp4', 'webm', 'mov', 'm4v' => 'video',
            default => 'file',
        };
    }

    /**
     * SỬA 9/10 — ô "Đọc / ghi dữ liệu" của form (io_mode):
     *   - 'std'  (Bàn phím / màn hình): xoá trắng 2 tên tệp -> đề đọc/ghi stdin/stdout như bình thường;
     *   - 'file' (Tệp có tên) mà để trống 2 ô: lấy theo MÃ câu hỏi (<MÃ>.INP / <MÃ>.OUT) — câu mới chưa
     *     có mã lúc người dùng bấm Lưu nên phải điền ở đây, sau khi mã đã được cấp.
     * Không có io_mode (nguồn khác như gói ZIP) thì không đụng gì.
     */
    private function applyIoMode(array $data, string $code): array
    {
        $mode = $data['io_mode'] ?? null;

        if ($mode === 'std') {
            $data['file_io_input'] = '';
            $data['file_io_output'] = '';
        } elseif ($mode === 'file'
            && trim((string) ($data['file_io_input'] ?? '')) === ''
            && trim((string) ($data['file_io_output'] ?? '')) === '') {
            $base = mb_substr((string) preg_replace('/[^A-Za-z0-9._-]+/', '_', trim($code)), 0, 59);
            if ($base !== '') {
                $data['file_io_input'] = $base.'.INP';
                $data['file_io_output'] = $base.'.OUT';
            }
        }

        return $data;
    }

    /**
     * grading_config.file_io — quy ước tên tệp vào/ra cho câu Lập trình. ĐƯỢC DÙNG THẬT:
     * CodeJudgingService::withFileIo() chèn đoạn mở/đóng tệp vào mã của học sinh.
     * Form gửi 2 ô rời 'file_io_input'/'file_io_output'; nhánh `$data['file_io']` giữ cho nguồn
     * gửi sẵn cả mảng (QuestionZipPackage::gradingConfig()). Chỉ điền 1 trong 2 ô vẫn hợp lệ.
     *
     * Form Sửa PHẢI điền sẵn 2 ô này từ grading_config.file_io — để trống rồi Lưu nghĩa là CỐ Ý
     * bỏ quy ước tên tệp của câu đó.
     *
     * @return array{input?:string, output?:string}|null
     */
    private function resolveFileIo(array $data): ?array
    {
        if (! array_key_exists('file_io_input', $data) && ! array_key_exists('file_io_output', $data)) {
            return $data['file_io'] ?? null;
        }

        $io = array_filter([
            'input' => trim((string) ($data['file_io_input'] ?? '')),
            'output' => trim((string) ($data['file_io_output'] ?? '')),
        ], fn ($v) => $v !== '');

        return $io === [] ? null : $io;
    }

    /**
     * SỬA 19/8 (Giai đoạn 6 — "Gắn tag/chủ đề cho câu hỏi"): gộp tag có sẵn (tick,
     * "tag_ids[]") + tag gõ mới (cách nhau bằng dấu phẩy, "new_tags") thành 1 danh sách ID
     * để sync vào Question::tags(). Cố ý TRÙNG LOGIC với App\Services\Admin\ContentService::
     * resolveTagIds() thay vì gọi chéo sang service của Admin — 2 tầng Teacher/Admin trong
     * codebase này vốn độc lập nhau (không service nào gọi service của tầng còn lại), tách
     * riêng 1 helper dùng chung cho cả 2 tầng sẽ phải tạo 1 lớp mới chỉ để tránh 10 dòng
     * trùng — chưa đáng, nếu sau này logic phức tạp hơn thì tách ra App\Services\TagResolver
     * dùng chung.
     */
    private function resolveTagIds(array $data): array
    {
        $tagIds = array_map('intval', $data['tag_ids'] ?? []);
        $newNames = array_filter(array_map('trim', explode(',', (string) ($data['new_tags'] ?? ''))), fn ($n) => $n !== '');

        foreach ($newNames as $name) {
            // SỬA 28/11 (khách) — chỉ gắn tag ĐÃ CÓ, tên chưa có trong danh sách thì bỏ qua, không tạo chuyên đề mới.
            $existing = $this->tags->findExistingByName($name);
            if ($existing !== null) {
                $tagIds[] = $existing->id;
            }
        }

        return array_values(array_unique($tagIds));
    }

    // ================= "Nhập từ gói ZIP" (24/8, mở rộng mọi loại câu 18/9) =================
    // Bản mirror phía giáo viên của App\Services\Admin\ContentService::questionStoreFromZipPackage().
    // SỬA 18/9 (khách: "tạo câu hỏi chỗ giáo viên cũng cho nhập file zip như admin luôn nha") —
    // phần ĐỌC gói ZIP + dựng grading_config trước đây là bản CHÉP TAY chỉ hiểu content.type =
    // 'programming', nên giáo viên không nhập được gói trắc nghiệm/điền khuyết dù admin nhập
    // được. Giờ cả 2 service gọi CHUNG App\Support\QuestionZipPackage (1 nguồn sự thật, không
    // còn 2 bản lệch nhau); phần LƯU vẫn tách riêng vì giáo viên lưu vào kho riêng của mình
    // (owner_type=teacher, mã câu tự sinh) còn admin lưu vào Kho chung.

    private const MAX_ZIP_PACKAGE_KB = 20480; // 20MB — gói ZIP gồm cả PDF đề+lời giải+nhiều test case

    public static function maxZipPackageKb(): int
    {
        // SỬA 22/10 — trần gói ZIP chung (config/uploads.php, mặc định 200MB), giống Admin\ContentService::maxQuestionZipKb().
        return \App\Support\UploadLimit::zipKilobytes();
    }

    /**
     * teacher.questions.zipImport — nhập 1 câu hỏi từ gói ZIP OT360-QPACK vào kho riêng của
     * giáo viên. LƯU Ý ĐÃ BÁO CHO KHÁCH (giống bản Admin): test case nhiều dòng nhập từ ZIP an
     * toàn vì lưu thẳng mảng, nhưng nếu sau đó sửa lại qua ô "Test cases" thủ công (dạng text
     * "input => output" mỗi dòng) thì nội dung nhiều dòng có thể bị hiểu sai — hạn chế có sẵn
     * từ trước, không phải lỗi mới.
     *
     * @throws ValidationException nếu gói ZIP không mở được, thiếu/sai question.json, loại nội
     *                              dung chưa hỗ trợ, hoặc gói lập trình không có test case hợp lệ.
     */
    public function storeFromZipPackage(User $teacher, UploadedFile $zip): Question
    {
        $package = QuestionZipPackage::parse($zip);
        $json = $package['json'];
        $content = $json['content'] ?? [];
        $contentType = (string) ($content['type'] ?? '');

        $points = isset($content['points']) ? (int) round((float) $content['points']) : 0;

        $tagNames = array_values(array_filter(array_map('trim', array_merge(
            $json['taxonomy']['tags'] ?? [],
            $json['taxonomy']['keywords'] ?? [],
        )), fn ($t) => $t !== ''));

        // SỬA 8/9 (3) — lấy Môn/Khối từ taxonomy của gói ZIP, cùng cách Admin\ContentService
        // ::questionStoreFromZipPackage() đang làm.
        $classification = SubjectCatalog::fromTaxonomy($json['taxonomy'] ?? []);

        // SỬA 18/9 (khách: "cho nhập file zip như admin luôn") — KHÔNG còn gán cứng 'coding':
        // loại câu + grading_config giờ suy từ content.type của gói (QuestionZipPackage), nên
        // giáo viên nhập được cả gói trắc nghiệm/đúng-sai/điền khuyết/nhiều phần y như admin.
        // Vì grading_config dựng THẲNG theo cấu trúc JSON (khác hẳn cấu trúc form nhập tay),
        // hàm này tạo Question trực tiếp thay vì gọi lại store() — giống hệt cách bản Admin làm.
        $type = QuestionZipPackage::questionType($contentType);
        $bank = $this->findOrCreatePersonalBank($teacher);

        $question = $this->questions->create([
            'bank_id' => $bank->id,
            // Mã câu hỏi vẫn tự sinh 'Q-{teacher}-{ymd}-{random}' như mọi câu giáo viên tạo tay,
            // KHÔNG lấy từ tên tệp ZIP — khác Admin vì Admin cần mã gõ tay nên mới lấy từ tên tệp.
            'code' => 'Q-'.$teacher->id.'-'.now()->format('ymd').'-'.random_int(1000, 9999),
            'type' => $type,
            'title' => $content['title'] ?? 'Câu hỏi (nhập từ ZIP)',
            'subject' => $classification['subject'],
            'grade' => $classification['grade'],
            // SỬA 16/10 (khách: "nhập file ZIP thì Tỉnh thành mặc định Toàn quốc, Năm mặc định năm nay — thích thì chọn khác")
            // — gói có ghi taxonomy.province / taxonomy.exam_year hợp lệ thì theo gói, không thì mặc định.
            'province' => ProvinceCatalog::normalizeForQuestion(isset($json['taxonomy']['province']) ? (string) $json['taxonomy']['province'] : null)
                ?? ProvinceCatalog::DEFAULT_QUESTION_SCOPE,
            'exam_year' => ProvinceCatalog::normalizeYear($json['taxonomy']['exam_year'] ?? null) ?? (int) date('Y'),
            'body' => $this->placeholderBodyForZipImport($content, $package['attachments']),
            'points' => max(0, $points),
            'grading_config' => QuestionZipPackage::gradingConfig($contentType, $json, $package['testCases']),
            'owner_type' => OwnerType::Teacher,
            'owner_id' => $teacher->id,
            'visibility' => Visibility::Private,
            'status' => ContentStatus::Draft,
            'version' => 1,
            'created_by' => $teacher->id,
        ]);

        $question->update([
            'metadata' => [
                'source_package' => [
                    'schema' => $json['schema'] ?? null,
                    'content_type' => $contentType,
                    'original_filename' => $zip->getClientOriginalName(),
                    'imported_at' => now()->toIso8601String(),
                ],
                'taxonomy' => $json['taxonomy'] ?? null,
                'pedagogy' => $json['pedagogy'] ?? null,
                'attribution' => $json['attribution'] ?? null,
                'attachments' => $this->storeZipAttachments($question, $package['attachments']),
                // SỬA 18/9 — audio/ảnh... đính kèm khai trong question.json['assets'] (trước đây
                // bản giáo viên bỏ qua hẳn, nên gói có audio nhập vào là mất tiếng) — xem
                // storeZipAssets() + Question::findAsset().
                'assets' => $this->storeZipAssets($question, $package['assets']),
                // SỬA 18/9 — độ khó gói ZIP khai sẵn ở pedagogy.difficulty, đổ vào
                // metadata.difficulty để trang Luyện tập public hiện/lọc đúng. Gói không khai
                // thì BỎ HẲN khoá chứ không ghi null — xem lý do ở bản Admin cùng ngày.
            ] + array_filter(['difficulty' => QuestionZipPackage::difficultyFrom($json)]),
        ]);

        if ($tagNames !== []) {
            $question->tags()->sync($this->tags->idsFromPackageNames($tagNames)); // SỬA 16/10 — tag có dấu (TagName)
        }

        return $question;
    }

    /**
     * teacher.questions.attachment — chỉ trả tệp của câu hỏi CHÍNH giáo viên này sở hữu
     * (findOwned() chặn 403 nếu không), giống mọi hành động khác trên câu hỏi riêng ở service này.
     */
    public function attachmentInfo(User $teacher, int $questionId, string $kind): array
    {
        $question = $this->findOwned($teacher, $questionId);
        $attachments = $question->metadata['attachments'] ?? [];
        if (! isset($attachments[$kind]['path'])) {
            abort(404);
        }

        return [
            'path' => $attachments[$kind]['path'],
            'filename' => $attachments[$kind]['filename'] ?? basename($attachments[$kind]['path']),
        ];
    }

    /**
     * SỬA 3/9 (khách chốt: "hiển thị thẳng đề bài dạng text, khỏi hiển thị file") — thử trích
     * chữ thật từ statement.pdf đính kèm (nếu gói ZIP có) qua PdfTextExtractor, dùng THẲNG làm
     * body — chỉ rơi về dòng ghi chú cũ khi không có statement.pdf hoặc trích lỗi/rỗng (PDF là
     * ảnh scan) — cùng lý do/cách làm với Admin\ContentService::placeholderBodyForZipImport(),
     * xem docblock đầy đủ ở đó.
     *
     * @param  array<string, array{content:string, filename:string}>  $rawAttachments  $package['attachments'] TRƯỚC khi lưu disk.
     */
    private function placeholderBodyForZipImport(array $content, array $rawAttachments = []): string
    {
        $statementPdf = $rawAttachments['statement']['content'] ?? null;
        if ($statementPdf !== null) {
            $extracted = $this->pdfTextExtractor->extractText($statementPdf);
            if ($extracted !== null) {
                return $this->pdfTextExtractor->toBodyHtml($extracted);
            }
        }

        $note = 'Đề bài đầy đủ nằm trong tệp PDF đính kèm (nhập từ gói ZIP) — xem mục "Tệp đính kèm" ở trang Sửa câu hỏi.';
        $title = $content['title'] ?? null;

        return $title ? "{$title}\n\n{$note}" : $note;
    }

    /**
     * Lưu tệp đính kèm (đề/lời giải/code mẫu) vào đúng disk 'local' theo đường dẫn khoá bởi
     * $question->id — chỉ gọi SAU KHI câu hỏi đã tạo (cần id để đặt đường dẫn).
     *
     * @param  array<string, array{content:string, filename:string}>  $attachments
     * @return array<string, array{path:string, filename:string}>
     */
    private function storeZipAttachments(Question $question, array $attachments): array
    {
        $stored = [];
        foreach ($attachments as $kind => $attachment) {
            $extension = pathinfo($attachment['filename'], PATHINFO_EXTENSION) ?: 'bin';
            $path = "questions/{$question->id}/{$kind}.{$extension}";
            Storage::disk('local')->put($path, $attachment['content']);
            $stored[$kind] = ['path' => $path, 'filename' => $attachment['filename']];
        }

        return $stored;
    }

    /**
     * SỬA 18/9 — lưu asset (audio/ảnh...) khai trong question.json['assets'], SONG SONG với
     * storeZipAttachments() ở trên nhưng khác ở chỗ SỐ LƯỢNG/loại không cố định trước (3 tên
     * statement/solution/reference) — lưu theo asset id thay vì theo 'kind' cố định. Bản sao
     * đúng y App\Services\Admin\ContentService::storeZipAssets() (đường dẫn giống hệt nên
     * Question::findAsset() dùng lại được nguyên vẹn cho câu của giáo viên).
     *
     * @param  array<int, array{id:string, kind:string, filename:string, content:string, transcript:?string, alt_text:?string}>  $assets
     * @return array<int, array{id:string, kind:string, path:string, filename:string, transcript:?string, alt_text:?string}>
     */
    private function storeZipAssets(Question $question, array $assets): array
    {
        $stored = [];
        foreach ($assets as $asset) {
            $extension = pathinfo($asset['filename'], PATHINFO_EXTENSION) ?: 'bin';
            $path = "questions/{$question->id}/assets/{$asset['id']}.{$extension}";
            Storage::disk('local')->put($path, $asset['content']);

            $stored[] = [
                'id' => $asset['id'],
                'kind' => $asset['kind'],
                'path' => $path,
                'filename' => $asset['filename'],
                'transcript' => $asset['transcript'],
                'alt_text' => $asset['alt_text'],
            ];
        }

        return $stored;
    }
}
