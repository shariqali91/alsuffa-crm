<?php

namespace App\Support;

use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Who may see what. Admins see everything; teachers their own classes and students; families their own children. */
class Access
{
    private static array $visible = [];

    /** IDs of students the user may see. null = all (admin). */
    public static function visibleStudentIds(User $u): ?array
    {
        if ($u->isAdmin()) return null;
        if (array_key_exists($u->id, self::$visible)) return self::$visible[$u->id];
        $ids = match ($u->role) {
            'STUDENT' => [$u->id],
            'PARENT' => StudentProfile::where('parent_id', $u->id)->pluck('user_id')->all(),
            'TEACHER' => array_values(array_unique(array_merge(
                Enrollment::where('teacher_id', $u->id)->pluck('student_id')->all(),
                \DB::table('session_students')->join('class_sessions', 'class_sessions.id', '=', 'session_students.session_id')
                    ->where('class_sessions.teacher_id', $u->id)->pluck('session_students.student_id')->all(),
            ))),
            default => [],
        };
        return self::$visible[$u->id] = $ids;
    }

    public static function canViewStudent(User $u, string $studentId): bool
    {
        $ids = self::visibleStudentIds($u);
        return $ids === null || in_array($studentId, $ids, true);
    }

    public static function canViewSession(User $u, ClassSession $s): bool
    {
        if ($u->isAdmin()) return true;
        if ($u->isTeacher()) return $s->teacher_id === $u->id;
        $ids = self::visibleStudentIds($u) ?? [];
        return $s->students()->whereIn('users.id', $ids)->exists();
    }

    /** Limit a ClassSession query to what the user may see. */
    public static function scopeSessions(Builder $q, User $u): Builder
    {
        if ($u->isAdmin()) return $q;
        if ($u->isTeacher()) return $q->where('teacher_id', $u->id);
        $ids = self::visibleStudentIds($u) ?? [];
        return $q->whereHas('students', fn ($s) => $s->whereIn('users.id', $ids));
    }

    /** Admin, the invoiced student, or their parent. Never teachers. */
    public static function canViewInvoice(User $u, Invoice $inv): bool
    {
        if ($u->isAdmin()) return true;
        if ($u->isTeacher()) return false;
        return in_array($inv->student_id, self::visibleStudentIds($u) ?? [], true);
    }

    /** Audit content: admins, plus the class's own teacher when allowed in Settings. Aborts 404 otherwise. */
    public static function scopeAudits(Builder $q, User $u): Builder
    {
        if ($u->isAdmin()) return $q;
        if ($u->isTeacher() && Settings::get('audit.teacherCanView')) return $q->where('teacher_id', $u->id);
        abort(404);
    }

    /** Who this user may message: teachers ↔ their students and parents; families ↔ their teachers; everyone ↔ admins. */
    public static function contacts(User $u)
    {
        $admins = User::whereIn('role', User::ADMIN_ROLES)->where('status', 'ACTIVE')->where('id', '!=', $u->id)->orderBy('name')->get();
        if ($u->isAdmin()) return User::where('status', 'ACTIVE')->where('id', '!=', $u->id)->orderBy('name')->get();
        if ($u->isTeacher()) {
            $students = self::visibleStudentIds($u) ?? [];
            $parents = StudentProfile::whereIn('user_id', $students)->whereNotNull('parent_id')->pluck('parent_id')->all();
            $ids = array_merge($students, $parents);
        } else {
            $kids = self::visibleStudentIds($u) ?? [];
            $ids = Enrollment::whereIn('student_id', $kids)->where('status', 'ACTIVE')->pluck('teacher_id')->all();
        }
        $others = User::whereIn('id', array_unique($ids))->where('status', 'ACTIVE')->orderBy('name')->get();
        return $others->concat($admins)->unique('id')->values();
    }

    public static function reset(): void { self::$visible = []; }
}
