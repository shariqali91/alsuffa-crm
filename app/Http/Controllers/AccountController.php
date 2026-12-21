<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\Activity;
use App\Support\Currency;
use App\Support\Settings;
use App\Support\UserError;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * The academy office issues sign-ins: the admin creates a teacher or student account, gets a temporary
 * password to hand over (copy or WhatsApp), and the person chooses their own password at first sign-in.
 */
class AccountController extends Controller
{
    /** Accounts whose password the super admin can change. */
    public const RESETTABLE = ['STUDENT', 'PARENT', 'TEACHER'];

    public const ROLES = ['STUDENT' => 'Student', 'TEACHER' => 'Teacher'];

    public function create(Request $r)
    {
        $u = $this->admin();
        $role = array_key_exists($r->query('role'), self::ROLES) ? $r->query('role') : 'STUDENT';
        return view('people.create', [
            'u' => $u, 'role' => $role,
            'courses' => Course::where('active', true)->orderBy('name')->get(['id', 'name']),
            'teachers' => User::where('role', 'TEACHER')->where('status', 'ACTIVE')->orderBy('name')->get(['id', 'name']),
            'payrollCurrency' => Settings::get('academy.payrollCurrency'),
        ]);
    }

    public function store(Request $r)
    {
        $me = $this->admin();
        return $this->act(function () use ($r, $me) {
            $d = $r->validate([
                'role' => 'required|in:' . implode(',', array_keys(self::ROLES)),
                'name' => 'required|string|min:2|max:100', 'email' => 'required|email|max:200', 'phone' => 'nullable|string|max:30',
                'country' => 'required|string|min:2|max:60', 'region' => 'nullable|string|max:80', 'timezone' => 'required|string',
                'password' => 'nullable|string|min:8|max:200',
                'age' => 'nullable|integer|min:3|max:100', 'gender' => 'nullable|in:MALE,FEMALE',
                'guardianName' => 'nullable|string|max:100', 'guardianPhone' => 'nullable|string|max:30',
                'courseId' => 'nullable|string', 'teacherId' => 'nullable|string', 'schedule' => 'nullable|string|max:200',
                'courseIds' => 'nullable|array',
            ], ['name.*' => 'Enter the full name.', 'email.*' => 'Enter a valid email address.', 'country.*' => 'Enter the country.', 'password.min' => 'The password needs at least 8 characters.']);
            if (!in_array($d['timezone'], timezone_identifiers_list(), true)) throw new UserError('Choose a time zone.');
            $email = strtolower(trim($d['email']));
            if (User::where('email', $email)->exists()) throw new UserError('An account with this email already exists. Open it and use "Reset password" instead.');
            $isStudent = $d['role'] === 'STUDENT';
            // A student can be placed with a teacher straight away; both or neither.
            $assign = $isStudent && (!empty($d['courseId']) || !empty($d['teacherId']));
            if ($assign && (empty($d['courseId']) || empty($d['teacherId']))) throw new UserError('To assign a class, choose both a course and a teacher (or leave both empty).');
            if ($assign && !User::where('id', $d['teacherId'])->where('role', 'TEACHER')->where('status', 'ACTIVE')->exists()) throw new UserError('Choose an active teacher.');
            if ($assign && !Course::where('id', $d['courseId'])->exists()) throw new UserError('Choose a valid course.');
            $pay = $isStudent ? null : TeacherController::parsePay($r);
            $password = ($d['password'] ?? '') !== '' ? $d['password'] : self::generatePassword();

            $user = DB::transaction(function () use ($d, $email, $password, $isStudent, $assign, $pay, $me) {
                $user = User::forceCreate([
                    'name' => $d['name'], 'email' => $email, 'password' => Hash::make($password), 'must_change_password' => true,
                    'role' => $d['role'], 'status' => 'ACTIVE', 'approved_at' => now('UTC'),
                    'phone' => $d['phone'] ?? null, 'country' => $d['country'], 'region' => ($d['region'] ?? '') ?: null, 'timezone' => $d['timezone'],
                ]);
                if ($isStudent) {
                    $user->studentProfile()->create(['age' => $d['age'] ?? null, 'gender' => $d['gender'] ?? null,
                        'guardian_name' => $d['guardianName'] ?? null, 'guardian_phone' => $d['guardianPhone'] ?? null, 'requested_course_id' => $d['courseId'] ?? null]);
                    if ($assign) {
                        Enrollment::create(['student_id' => $user->id, 'teacher_id' => $d['teacherId'], 'course_id' => $d['courseId'],
                            'fee_plan_id' => Currency::defaultPlanId($user->id, $d['courseId']), 'schedule' => ($d['schedule'] ?? '') ?: null]);
                        Activity::log($me->id, 'enrollment.create', 'User', $user->id, ['teacherId' => $d['teacherId'], 'courseId' => $d['courseId']]);
                    }
                } else {
                    $user->teacherProfile()->create($pay + ['course_ids' => array_values(array_filter((array) ($d['courseIds'] ?? [])))]);
                }
                Activity::log($me->id, 'user.create', 'User', $user->id, ['role' => $d['role']]);
                return $user;
            });

            return $this->issued($user, $password, 'created');
        });
    }

    /** New temporary password for a teacher, student or parent who lost theirs. */
    /**
     * Super admin only: change the password of a student, parent or teacher, e.g. when they forget it.
     * mode=generate makes an easy-to-read temporary password; mode=set uses one the super admin types.
     * Either way the person is signed out everywhere, the change is logged, and the details are shown once.
     */
    public function resetPassword(Request $r, string $id)
    {
        $me = $this->need('SUPER_ADMIN');
        return $this->act(function () use ($r, $me, $id) {
            $user = User::findOrFail($id);
            if (!in_array($user->role, self::RESETTABLE, true)) throw new UserError('Only student, parent and teacher passwords can be changed here. Admins change theirs from their own profile.');
            if ($r->input('mode') === 'set') {
                $d = $r->validate(['password' => 'required|string|min:8|max:200|confirmed'], [
                    'password.required' => 'Type the new password.', 'password.min' => 'The password must be at least 8 characters.',
                    'password.confirmed' => 'The two passwords don\'t match.',
                ]);
                $password = $d['password'];
                $mustChange = $r->boolean('mustChange');
            } else {
                $password = self::generatePassword();
                $mustChange = true;
            }
            $user->forceFill(['password' => Hash::make($password), 'must_change_password' => $mustChange, 'remember_token' => Str::random(60)])->save();
            // Sign them out on every device, so an old or shared session can't keep using the account.
            if (config('session.driver') === 'database') DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            Activity::log($me->id, 'user.password.' . ($r->input('mode') === 'set' ? 'set' : 'reset'), 'User', $user->id);
            return $this->issued($user, $password, 'reset', $mustChange);
        });
    }

    /** Shows the sign-in details once. They live only in the session flash, never in the database or a URL. */
    public function show()
    {
        $this->admin();
        $c = session('issued');
        if (!$c) return redirect('/students');
        $user = User::find($c['id']);
        if (!$user) return redirect('/students');
        return response()->view('people.issued', ['c' => $c, 'person' => $user, 'loginUrl' => url('/'), 'academy' => Settings::get('academy.name')])
            ->header('Cache-Control', 'no-store, private'); // the password must not be kept by the browser's back/forward cache
    }

    private function issued(User $user, string $password, string $kind, bool $mustChange = true)
    {
        return redirect('/people/issued')->with('issued', ['id' => $user->id, 'email' => $user->email, 'password' => $password, 'kind' => $kind, 'mustChange' => $mustChange]);
    }

    /** Easy to read out or type from a phone: no 0/O or 1/l/I. */
    public static function generatePassword(): string
    {
        $pick = fn (string $set, int $n) => implode('', array_map(fn () => $set[random_int(0, strlen($set) - 1)], range(1, $n)));
        return 'Suffa-' . $pick('ABCDEFGHJKMNPQRSTUVWXYZ', 2) . $pick('abcdefghjkmnpqrstuvwxyz', 2) . '-' . $pick('23456789', 4);
    }
}
