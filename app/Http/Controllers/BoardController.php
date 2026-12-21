<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\ClassRecord;
use App\Support\Geo;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Class board (admin): every teacher with their classes in the chosen period, each class's Meet link,
 * and the students in it with where they live. A second view groups the same students by country and state.
 */
class BoardController extends Controller
{
    public const RANGES = ['today' => 'Today', 'yesterday' => 'Yesterday', 'week' => 'This week', 'last' => 'Last week', 'next' => 'Next week'];
    public const OUTCOME_FILTERS = ['held' => 'Held', 'missed' => 'Missed', 'not_recorded' => 'Not recorded', 'cancelled' => 'Cancelled', 'upcoming' => 'Upcoming'];

    public function index(Request $r)
    {
        $u = $this->admin();
        $tz = $u->timezone ?: 'Asia/Karachi';
        $range = array_key_exists($r->query('range'), self::RANGES) ? $r->query('range') : 'week';
        $view = $r->query('view') === 'location' ? 'location' : 'teacher';
        $now = CarbonImmutable::now($tz);
        [$from, $to] = match ($range) {
            'today' => [$now->startOfDay(), $now->startOfDay()->addDay()],
            'yesterday' => [$now->startOfDay()->subDay(), $now->startOfDay()],
            'last' => [$now->startOfWeek()->subWeek(), $now->startOfWeek()],
            'next' => [$now->startOfWeek()->addWeek(), $now->startOfWeek()->addWeeks(2)],
            default => [$now->startOfWeek(), $now->startOfWeek()->addWeek()],
        };
        $country = (string) $r->query('country', '');
        $term = trim((string) $r->query('q', ''));

        $outcomeFilter = array_key_exists($r->query('outcome'), self::OUTCOME_FILTERS) ? $r->query('outcome') : '';
        // Cancelled classes stay on the board, so the reason a class didn't happen is never lost.
        $q = ClassSession::with(['course:id,name', 'teacher:id,name', 'students:id,name,country,region,timezone', 'attendance:id,session_id,user_id,status,joined_at,minutes,note'])
            ->whereBetween('start_at', [$from->utc(), $to->utc()->subSecond()])
            ->orderBy('start_at');
        if ($r->filled('teacher')) $q->where('teacher_id', $r->query('teacher'));
        if ($r->filled('course')) $q->where('course_id', $r->query('course'));
        $sessions = $q->get();
        // Country and name filters work on the students in a class: a class stays if any of its students match.
        if ($country !== '' || $term !== '') {
            $match = fn ($s) => ($country === '' || Geo::name($s->country) === $country) && ($term === '' || mb_stripos($s->name, $term) !== false);
            $sessions = $sessions->filter(fn ($c) => $c->students->contains($match))->values();
        }
        $nowUtc = now('UTC');
        $outcomes = $sessions->mapWithKeys(fn ($c) => [$c->id => ClassRecord::outcome($c, $nowUtc)]);
        // KPIs for the whole period are counted before the outcome filter, so the strip stays a full picture.
        $kpiAll = ClassRecord::kpis($sessions, $nowUtc);
        $outcomeCounts = collect(self::OUTCOME_FILTERS)->map(fn ($l, $g) => $sessions->filter(fn ($c) => ClassRecord::group($outcomes[$c->id]['key']) === $g)->count());
        if ($outcomeFilter !== '') $sessions = $sessions->filter(fn ($c) => ClassRecord::group($outcomes[$c->id]['key']) === $outcomeFilter)->values();

        $teachers = User::where('role', 'TEACHER')->where('status', 'ACTIVE')->with('teacherProfile:id,user_id,course_ids')->orderBy('name')->get(['id', 'name', 'country', 'region']);
        $courseNames = Course::pluck('name', 'id');
        $byTeacher = $sessions->groupBy('teacher_id');
        $filtered = $r->filled('teacher') || $r->filled('course') || $country !== '' || $term !== '' || $outcomeFilter !== '';
        $lanes = $teachers
            ->filter(fn ($t) => !$r->filled('teacher') || $t->id === $r->query('teacher'))
            ->map(fn ($t) => [
                't' => $t,
                'classes' => $byTeacher->get($t->id, collect()),
                'minutes' => $byTeacher->get($t->id, collect())->where('status', '!=', 'CANCELLED')->sum('duration_min'),
                'kpi' => ClassRecord::kpis($byTeacher->get($t->id, collect()), $nowUtc),
                'students' => $byTeacher->get($t->id, collect())->flatMap->students->unique('id')->count(),
                'courses' => collect($t->teacherProfile?->course_ids ?? [])->map(fn ($id) => $courseNames[$id] ?? null)->filter()->values(),
            ])
            // With a filter on, only teachers who have matching classes; otherwise everyone, so free teachers are visible too.
            ->filter(fn ($l) => !$filtered || $l['classes']->isNotEmpty() || $r->filled('teacher'))
            ->sortByDesc(fn ($l) => $l['minutes'])->values();

        // Students seen in the period, with where they live and every class they have in it.
        $people = [];
        foreach ($sessions->where('status', '!=', 'CANCELLED') as $c) {
            foreach ($c->students as $s) {
                $people[$s->id] ??= ['s' => $s, 'classes' => collect()];
                $people[$s->id]['classes']->push($c);
            }
        }
        $people = collect($people)
            ->filter(fn ($p) => ($country === '' || Geo::name($p['s']->country) === $country) && ($term === '' || mb_stripos($p['s']->name, $term) !== false));
        $byCountry = $people->groupBy(fn ($p) => Geo::name($p['s']->country))
            ->map(fn ($g) => $g->groupBy(fn ($p) => trim((string) $p['s']->region) ?: 'State not set')->sortKeys())
            ->sortByDesc(fn ($g) => $g->flatten(1)->count());

        // Active students with no class in the period: they need scheduling.
        $unscheduled = Enrollment::with('student:id,name,country,region', 'teacher:id,name', 'course:id,name')
            ->where('status', 'ACTIVE')
            ->when($r->filled('teacher'), fn ($e) => $e->where('teacher_id', $r->query('teacher')))
            ->when($r->filled('course'), fn ($e) => $e->where('course_id', $r->query('course')))
            ->get()
            ->filter(fn ($e) => $e->student && !$sessions->where('status', '!=', 'CANCELLED')->contains(fn ($c) => $c->enrollment_id === $e->id || ($c->teacher_id === $e->teacher_id && $c->students->contains('id', $e->student_id))))
            ->filter(fn ($e) => ($country === '' || Geo::name($e->student->country) === $country) && ($term === '' || mb_stripos($e->student->name, $term) !== false))
            ->sortBy('student.name')->values();

        $allCountries = User::where('role', 'STUDENT')->where('status', 'ACTIVE')->pluck('country')->map(fn ($c) => Geo::name($c))->unique()->sort()->values();
        $countryCounts = $people->countBy(fn ($p) => Geo::name($p['s']->country))->sortDesc();

        return view('board.index', [
            'u' => $u, 'tz' => $tz, 'range' => $range, 'view' => $view, 'from' => $from, 'to' => $to,
            'sessions' => $sessions, 'lanes' => $lanes, 'byCountry' => $byCountry, 'unscheduled' => $unscheduled,
            'noLink' => $sessions->filter(fn ($c) => !$c->meet_link && $c->status === 'SCHEDULED' && $c->endAt()->isFuture())->count(),
            'outcomes' => $outcomes, 'outcomeFilter' => $outcomeFilter, 'outcomeCounts' => $outcomeCounts, 'd' => $kpiAll,
            'kpi' => [
                'teachers' => $lanes->filter(fn ($l) => $l['classes']->isNotEmpty())->count(), 'teachersAll' => $lanes->count(),
                'classes' => $sessions->count(), 'hours' => round($sessions->where('status', '!=', 'CANCELLED')->sum('duration_min') / 60, 1),
                'students' => $people->count(), 'countries' => $countryCounts->count(),
            ],
            'chartTeachers' => $lanes->filter(fn ($l) => $l['classes']->isNotEmpty())->take(12)->values(),
            'countryCounts' => $countryCounts->take(10),
            'teachers' => $teachers, 'courses' => Course::orderBy('name')->get(['id', 'name']), 'countries' => $allCountries,
            'sp' => $r->query(),
        ]);
    }
}
