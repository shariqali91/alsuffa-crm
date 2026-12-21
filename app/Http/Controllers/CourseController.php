<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\FeePlan;
use App\Support\Activity;
use App\Support\Settings;
use App\Support\UserError;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CourseController extends Controller
{
    public const KINDS = ['QURAN', 'HIFZ', 'TAJWEED', 'ARABIC', 'ISLAMIC_STUDIES'];

    public function index()
    {
        $this->admin();
        return view('courses.index', [
            'courses' => Course::with(['feePlans' => fn ($q) => $q->orderBy('currency')])->withCount(['enrollments' => fn ($q) => $q->where('status', 'ACTIVE')])->oldest('created_at')->get(),
            'currencies' => Settings::get('academy.currencies'), 'cur' => Settings::get('academy.currency'),
        ]);
    }

    public function save(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $d = $r->validate(['name' => 'required|string|min:2|max:100', 'nameUr' => 'nullable|string|max:100', 'kind' => 'required|in:' . implode(',', self::KINDS), 'description' => 'nullable|string|max:500']);
            $data = ['name' => $d['name'], 'name_ur' => $d['nameUr'] ?? null, 'kind' => $d['kind'], 'description' => $d['description'] ?? null, 'active' => $r->boolean('active')];
            $id = $r->input('id');
            if ($id) Course::findOrFail($id)->update($data);
            else $id = Course::create($data + ['slug' => Str::slug($d['name']) . '-' . base_convert((string) time(), 10, 36)])->id;
            Activity::log($me->id, $r->input('id') ? 'course.update' : 'course.create', 'Course', $id, $data);
            return 'Course saved.';
        });
    }

    public function savePlan(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $d = $r->validate(['courseId' => 'required|string', 'name' => 'required|string|min:2|max:100', 'billingType' => 'required|in:MONTHLY,PER_CLASS',
                'amount' => 'required|numeric|min:0', 'currency' => 'required|string|size:3', 'classesPerMonth' => 'nullable|integer|min:0|max:60']);
            if (!Course::where('id', $d['courseId'])->exists()) throw new UserError('Course not found.');
            $data = ['course_id' => $d['courseId'], 'name' => $d['name'], 'billing_type' => $d['billingType'], 'amount_cents' => (int) round($d['amount'] * 100),
                'currency' => strtoupper($d['currency']), 'classes_per_month' => $d['classesPerMonth'] ?? 0, 'active' => $r->boolean('active')];
            $id = $r->input('id');
            if ($id) FeePlan::findOrFail($id)->update($data);
            else $id = FeePlan::create($data)->id;
            Activity::log($me->id, $r->input('id') ? 'feeplan.update' : 'feeplan.create', 'FeePlan', $id, $data);
            return 'Fee plan saved.';
        });
    }
}
