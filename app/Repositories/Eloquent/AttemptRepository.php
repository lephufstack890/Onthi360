<?php

namespace App\Repositories\Eloquent;

use App\Models\Attempt;
use App\Repositories\Contracts\AttemptRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class AttemptRepository extends EloquentRepository implements AttemptRepositoryInterface
{
    protected string $modelClass = Attempt::class;

    public function recentSubmittedForUser(int $userId, int $limit = 5): Collection
    {
        return $this->query()
            ->where('user_id', $userId)
            ->whereNotNull('submitted_at')
            ->with('assessment')
            ->latest('submitted_at')
            ->limit($limit)
            ->get();
    }

    public function paginateSubmittedForUser(int $userId, int $perPage = 12): LengthAwarePaginator
    {
        return $this->query()
            ->where('user_id', $userId)
            ->whereNotNull('submitted_at')
            // SỬA 24/9 (khách: "chưa hiển thị được chuyên đề nào") — nạp sẵn tag của các câu
            // trong đề VÀ của các câu đã làm ở lượt tự luyện, để trang Lịch sử điền được cột
            // Chuyên đề mà không bắn thêm truy vấn cho từng dòng.
            // SỬA 25/11 (lỗi 500 "Allowed memory size") — câu hỏi chỉ lấy CỘT NHẸ, không kéo grading_config (test rất nặng).
            ->with([
                'assessment.items.question' => fn ($q) => $q->listColumns(),
                'assessment.items.question.tags',
                'answers.question' => fn ($q) => $q->listColumns(),
                'answers.question.tags',
            ])
            ->withCount('answers')
            ->latest('submitted_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function countSubmittedForUser(int $userId): int
    {
        return $this->query()->where('user_id', $userId)->whereNotNull('submitted_at')->count();
    }

    public function inProgressForUserAndAssessment(int $userId, int $assessmentId): ?Attempt
    {
        return $this->query()
            ->where('user_id', $userId)
            ->where('assessment_id', $assessmentId)
            ->where('status', 'in_progress')
            ->latest('started_at')
            ->first();
    }

    public function countSubmittedForUserAndAssessment(int $userId, int $assessmentId): int
    {
        return $this->query()
            ->where('user_id', $userId)
            ->where('assessment_id', $assessmentId)
            ->whereNotNull('submitted_at')
            ->count();
    }

    public function countSubmittedForUserAndCompetition(int $userId, int $competitionId): int
    {
        return $this->query()
            ->where('user_id', $userId)
            ->where('competition_id', $competitionId)
            ->whereNotNull('submitted_at')
            ->count();
    }

    public function countSubmittedForUserAndCompetitionExam(int $userId, int $competitionExamId): int
    {
        return $this->query()
            ->where('user_id', $userId)
            ->where('competition_exam_id', $competitionExamId)
            ->whereNotNull('submitted_at')
            ->count();
    }

    public function latestForAssignmentAndUser(int $assignmentId, int $userId): ?Attempt
    {
        return $this->query()
            ->where('assignment_id', $assignmentId)
            ->where('user_id', $userId)
            ->latest('submitted_at')
            ->first();
    }

    public function withAnswersAndAssessment(int $id): ?Attempt
    {
        // SỬA 23/9 — 'assessment.items.question' để màn kết quả biết ĐIỂM TỐI ĐA từng câu theo
        // đề (points_override), khớp với cách AttemptService chấm. Eager-load để không bắn
        // thêm 1 truy vấn cho mỗi câu.
        return $this->query()->with(['answers.question', 'assessment.items.question'])->find($id);
    }

    public function forAssignmentAndUserIds(int $assignmentId, array $userIds): Collection
    {
        return $this->query()
            ->where('assignment_id', $assignmentId)
            ->whereIn('user_id', $userIds)
            ->get()
            ->keyBy('user_id');
    }

    public function submittedAssignmentPairsForClassRoomIds(array $classRoomIds): Collection
    {
        return $this->query()
            ->whereIn('class_room_id', $classRoomIds)
            ->whereNotNull('assignment_id')
            ->whereNotNull('submitted_at')
            ->get(['class_room_id', 'assignment_id', 'user_id']);
    }

    /** Xem AttemptRepositoryInterface::submittedCompetitionIdsForUser(). */
    public function submittedCompetitionIdsForUser(int $userId, array $competitionIds): array
    {
        if ($competitionIds === []) {
            return [];
        }

        return $this->query()
            ->where('user_id', $userId)
            ->whereIn('competition_id', $competitionIds)
            ->whereNotNull('submitted_at')
            ->distinct()
            ->pluck('competition_id')
            ->all();
    }

    /** Xem AttemptRepositoryInterface::submittedCompetitionExamIdsForUser(). */
    public function submittedCompetitionExamIdsForUser(int $userId, array $competitionExamIds): array
    {
        if ($competitionExamIds === []) {
            return [];
        }

        return $this->query()
            ->where('user_id', $userId)
            ->whereIn('competition_exam_id', $competitionExamIds)
            ->whereNotNull('submitted_at')
            ->distinct()
            ->pluck('competition_exam_id')
            ->all();
    }

    /** Xem AttemptRepositoryInterface::progressForUserAndAssessments(). */
    public function progressForUserAndAssessments(int $userId, array $assessmentIds): Collection
    {
        if ($assessmentIds === []) {
            return new Collection();
        }

        return $this->query()
            ->where('user_id', $userId)
            ->whereIn('assessment_id', $assessmentIds)
            ->selectRaw('assessment_id, MAX(total_score) as best_score, SUM(submitted_at IS NOT NULL) as submitted_count, SUM(submitted_at IS NULL) as in_progress_count')
            ->groupBy('assessment_id')
            ->get();
    }
}
