<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\SessionAudit;
use App\Models\User;
use App\Support\Activity;
use App\Support\Cfo;
use App\Support\Fmt;
use App\Support\Reports;
use Illuminate\Http\Request;

class ExportController extends Controller
{
    /** CSV cell: guarded against spreadsheet formula injection. */
    private static function cell($v): string
    {
        $s = $v instanceof \DateTimeInterface ? $v->format('Y-m-d H:i') : (string) ($v ?? '');
        if (preg_match('/^[=+\-@\t\r]/', $s)) $s = "'" . $s;
        return '"' . str_replace('"', '""', $s) . '"';
    }

    private function write(string $name, array $header, iterable $rows)
    {
        $lines = [implode(',', array_map([self::class, 'cell'], $header))];
        foreach ($rows as $r) $lines[] = implode(',', array_map([self::class, 'cell'], $r));
        return response("\u{FEFF}" . implode("\r\n", $lines), 200, [
            'Content-Type' => 'text/csv; charset=utf-8', 'Cache-Control' => 'no-store',
            'Content-Disposition' => 'attachment; filename="' . $name . '-' . now('UTC')->format('Y-m-d') . '.csv"',
        ]);
    }

    private static function m($c): string { return number_format(($c ?? 0) / 100, 2, '.', ''); }

    public function csv(Request $r, string $type)
    {
        $u = $this->user();
        $sp = $r->query();
        if ($type === 'attendance') {
            [$from, $to] = Reports::range($sp);
            $rows = Reports::attendanceQuery($u, array_merge($sp, ['from' => $from, 'to' => $to]))->get();
            Activity::log($u->id, 'export.attendance', 'Attendance', null, ['rows' => $rows->count()]);
            return $this->write('attendance', ['Class start (UTC)', 'Student', 'Course', 'Teacher', 'Status', 'Source', 'Joined (UTC)', 'Minutes', 'Note'],
                $rows->map(fn ($x) => [$x->session->start_at, $x->user->name, $x->session->course->name, $x->session->teacher->name, $x->status, $x->source, $x->joined_at, $x->minutes, $x->note]));
        }
        if ($type === 'finance') {
            if ($u->role !== 'SUPER_ADMIN') abort(403, 'Super admin only');
            $period = Fmt::validPeriod($sp['period'] ?? null);
            $rep = Cfo::report($period);
            Activity::log($u->id, 'export.finance', 'Finance', null, ['period' => $period]);
            return $this->write("finance-$period", ['Teacher', 'Pay basis', 'Students', 'Classes', 'Hours', 'Teacher absent', "Revenue ({$rep['currency']})", "Collected ({$rep['currency']})", "Teacher cost ({$rep['currency']})", "Margin ({$rep['currency']})", 'Margin %', "Pay ({$rep['payrollCurrency']})", 'Payroll status'],
                array_map(fn ($t) => [$t['name'], $t['payType'], $t['students'], $t['classes'], $t['hours'], $t['teacherAbsent'], self::m($t['billed']), self::m($t['collected']), self::m($t['cost']), self::m($t['margin']), $t['marginPct'], self::m($t['costNative']), $t['payoutStatus']], $rep['perTeacher']));
        }
        if (!$u->isAdmin()) abort(403, 'Admins only');
        Activity::log($u->id, "export.$type", $type);
        switch ($type) {
            case 'students':
                $rows = User::where('role', 'STUDENT')->with('studentProfile.parent', 'studentEnrollments.course', 'studentEnrollments.teacher')
                    ->when($sp['q'] ?? null, fn ($q, $v) => $q->where('name', 'like', "%$v%"))
                    ->when($sp['course'] ?? null, fn ($q, $v) => $q->whereHas('studentEnrollments', fn ($e) => $e->where('course_id', $v)))->orderBy('name')->get();
                return $this->write('students', ['Name', 'Email', 'Status', 'Age', 'Gender', 'Country', 'Time zone', 'Courses', 'Guardian', 'Guardian email', 'Guardian phone', 'Family code', 'Scholarship %', 'Joined'],
                    $rows->map(fn ($s) => [$s->name, $s->email, $s->status, $s->studentProfile?->age, $s->studentProfile?->gender, $s->country, $s->timezone,
                        $s->studentEnrollments->map(fn ($e) => "{$e->course->name} ({$e->teacher->name})")->join('; '), $s->studentProfile?->parent?->name ?? $s->studentProfile?->guardian_name,
                        $s->studentProfile?->parent?->email ?? $s->studentProfile?->guardian_email, $s->studentProfile?->guardian_phone, $s->studentProfile?->family_code, $s->studentProfile?->scholarship_percent, $s->created_at]));
            case 'teachers':
                $rows = User::where('role', 'TEACHER')->with('teacherProfile')->withCount('teacherEnrollments')->orderBy('name')->get();
                return $this->write('teachers', ['Name', 'Email', 'Phone', 'Status', 'Qualifications', 'Ijazah', 'Availability', 'Pay basis', 'Rate per hour', 'Monthly salary', 'Students'],
                    $rows->map(fn ($t) => [$t->name, $t->email, $t->phone, $t->status, $t->teacherProfile?->qualifications, $t->teacherProfile?->ijazah, $t->teacherProfile?->availability,
                        $t->teacherProfile?->pay_type, self::m($t->teacherProfile?->rate_cents_per_hour), self::m($t->teacherProfile?->monthly_salary_cents), $t->teacher_enrollments_count]));
            case 'classes':
                $rows = ClassSession::with('course', 'teacher', 'students')->when($sp['teacher'] ?? null, fn ($q, $v) => $q->where('teacher_id', $v))
                    ->when($sp['course'] ?? null, fn ($q, $v) => $q->where('course_id', $v))->when($sp['status'] ?? null, fn ($q, $v) => $q->where('status', $v))->orderBy('start_at')->limit(10000)->get();
                return $this->write('classes', ['Start (UTC)', 'Duration', 'Course', 'Title', 'Teacher', 'Students', 'Status', 'Make-up', 'Cancel reason', 'Meet link', 'Recording'],
                    $rows->map(fn ($s) => [$s->start_at, $s->duration_min, $s->course->name, $s->title, $s->teacher->name, $s->students->pluck('name')->join('; '), $s->status, $s->is_makeup ? 'yes' : '', $s->cancel_reason, $s->meet_link, $s->recording_url]));
            case 'invoices':
                $rows = Invoice::with('student')->when($sp['status'] ?? null, fn ($q, $v) => $q->where('status', $v))->when($sp['period'] ?? null, fn ($q, $v) => $q->where('period', $v))->latest('issued_at')->get();
                return $this->write('invoices', ['Number', 'Student', 'Period', 'Status', 'Currency', 'Subtotal', 'Discount', 'Total', 'Paid', 'Balance', 'Issued', 'Due'],
                    $rows->map(fn ($i) => [$i->number, $i->student->name, $i->period, $i->status, $i->currency, self::m($i->subtotal_cents), self::m($i->discount_cents), self::m($i->total_cents), self::m($i->paid_cents), self::m($i->total_cents - $i->paid_cents), $i->issued_at, $i->due_date]));
            case 'payments':
                $rows = Payment::with('invoice.student')->when($sp['status'] ?? null, fn ($q, $v) => $q->where('status', $v))->when($sp['method'] ?? null, fn ($q, $v) => $q->where('method', $v))->latest('created_at')->get();
                $adv = \App\Models\AdvancePayment::with('student')->latest('paid_at')->get();
                return $this->write('payments', ['Type', 'Receipt', 'Date', 'Student', 'Invoice', 'Method', 'Reference', 'Currency', 'Amount', 'Status', 'Credit left'],
                    $rows->map(fn ($p) => [$p->method === 'ADVANCE' ? 'Paid from advance credit' : 'Regular', $p->receipt_number, $p->paid_at ?? $p->created_at, $p->invoice->student->name, $p->invoice->number, $p->method, $p->reference, $p->currency, self::m($p->amount_cents), $p->status, ''])
                        ->concat($adv->map(fn ($a) => ['Advance', $a->receipt_number, $a->paid_at, $a->student->name, '', $a->method, $a->reference, $a->currency, self::m($a->amount_cents), $a->status, self::m($a->remaining_cents)])));
            case 'audits':
                $rows = SessionAudit::with('session.teacher', 'session.course', 'reviewer')->latest('updated_at')->get();
                return $this->write('audits', ['Class (UTC)', 'Course', 'Teacher', 'Punctuality', 'Teaching', 'Conduct', 'Engagement', 'Flagged', 'Flag reason', 'Reviewer', 'Notes'],
                    $rows->map(fn ($a) => [$a->session->start_at, $a->session->course->name, $a->session->teacher->name, $a->punctuality, $a->teaching_quality, $a->conduct, $a->engagement, $a->flagged ? 'yes' : '', $a->flag_reason, $a->reviewer?->name, $a->notes]));
            case 'payroll':
                $rows = Payout::with('teacher')->orderByDesc('period')->get();
                return $this->write('payouts', ['Period', 'Teacher', 'Classes', 'Hours', 'Currency', 'Amount', 'Status', 'Paid at', 'Reference'],
                    $rows->map(fn ($p) => [$p->period, $p->teacher->name, $p->classes_count, number_format($p->minutes / 60, 1), $p->currency, self::m($p->amount_cents), $p->status, $p->paid_at, $p->reference]));
        }
        abort(404);
    }
}
