<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\User;
use App\Support\Access;
use App\Support\Reports;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    private const PER = 25;

    public function index(Request $r)
    {
        $u = $this->user();
        $f = $r->only(['student', 'teacher', 'course', 'status', 'from', 'to']);
        [$from, $to] = Reports::range($f);
        $values = array_merge($f, ['from' => $from, 'to' => $to]);
        $rows = Reports::attendanceQuery($u, $values)->get();
        $ids = Access::visibleStudentIds($u);
        $pages = max(1, (int) ceil($rows->count() / self::PER));
        $page = min($pages, max(1, (int) $r->query('page', 1)));
        return view('attendance.index', [
            'u' => $u, 'values' => $values, 'from' => $from, 'to' => $to, 'total' => $rows->count(),
            'summary' => Reports::summarise($rows), 'rows' => $rows->slice(($page - 1) * self::PER, self::PER), 'page' => $page, 'pages' => $pages,
            'students' => $u->isStudent() ? collect() : User::where('role', 'STUDENT')->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))->orderBy('name')->get(['id', 'name']),
            'teachers' => $u->isAdmin() ? User::where('role', 'TEACHER')->orderBy('name')->get(['id', 'name']) : collect(),
            'courses' => Course::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
