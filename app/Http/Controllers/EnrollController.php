<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\RecordingConsent;
use App\Models\TeacherProfile;
use App\Models\TrialRequest;
use App\Models\User;
use App\Support\Activity;
use App\Support\Notify;
use App\Support\RateLimit;
use App\Support\Settings;
use App\Support\Uploads;
use App\Support\UserError;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class EnrollController extends Controller
{
    public function studentForm(Request $r)
    {
        $courses = Course::where('active', true)->oldest('created_at')->get();
        return view('public.enroll-student', ['user' => Auth::user(), 'courses' => $courses, 'consent' => Settings::get('consent.text'),
            'chosen' => $courses->firstWhere('slug', $r->query('course'))?->id]);
    }

    public function teacherForm()
    {
        return view('public.enroll-teacher', ['user' => Auth::user(), 'courses' => Course::where('active', true)->oldest('created_at')->get()]);
    }

    /**
     * Creates a pending account, or attaches the application to a signed-in Google user who has none yet.
     * Everything is validated first; the rate limit only counts real sign-up attempts, so typos don't lock families out.
     */
    private function applicant(Request $r, string $role): User
    {
        $current = Auth::user();
        $rules = ['name' => 'required|string|min:2|max:100', 'country' => 'required|string|min:2|max:60', 'region' => 'nullable|string|max:80', 'timezone' => 'required|string|min:2|max:60', 'phone' => 'nullable|string|max:30'];
        if (!$current) $rules += ['email' => 'required|email|max:200', 'password' => 'required|string|min:8|max:200'];
        $d = $r->validate($rules, ['name.*' => 'Enter your full name.', 'password.min' => 'Password must be at least 8 characters.']);
        if (!in_array($d['timezone'], timezone_identifiers_list(), true)) throw new UserError('Choose your time zone.');
        if ($current?->status === 'ACTIVE') throw new UserError('Your account is already active.');
        $email = strtolower($current->email ?? $d['email']);
        if (!$current && User::where('email', $email)->exists()) throw new UserError('An account with this email already exists. Please sign in.');
        if (!RateLimit::attempt('enroll:' . ($r->ip() ?? 'unknown'), 5, 3600)) throw new UserError('Too many applications from this network. Please try again in an hour.');
        $data = ['name' => $d['name'], 'country' => $d['country'], 'region' => ($d['region'] ?? '') ?: null, 'timezone' => $d['timezone'], 'phone' => $d['phone'] ?? null, 'role' => $role, 'status' => 'PENDING'];
        if ($current) { $current->forceFill($data)->save(); return $current; }
        return User::forceCreate($data + ['email' => $email, 'password' => Hash::make($d['password'])]);
    }

    private function after(User $u, string $kind): void
    {
        Activity::log($u->id, "enrollment.$kind", 'User', $u->id);
        Notify::inApp(Notify::adminIds(), 'enrollment', "New $kind application", "{$u->name} applied and is waiting for review.", '/applications');
        Notify::academy("New $kind application: {$u->name}", "{$u->name} applied as a $kind and is waiting for review.", '/applications');
        Notify::send($u->id, 'enrollmentReceived', [], '/pending');
    }

    private function done()
    {
        return redirect(Auth::check() ? '/pending' : '/login?applied=1');
    }

    public function student(Request $r)
    {
        return $this->act(function () use ($r) {
            $p = $r->validate([
                'age' => 'required|integer|min:3|max:100', 'gender' => 'required|in:MALE,FEMALE', 'courseId' => 'required|string', 'currentLevel' => 'nullable|string|max:200',
                'preferredDays' => 'required|array|min:1', 'preferredDays.*' => 'in:Mon,Tue,Wed,Thu,Fri,Sat,Sun', 'preferredTimes' => 'nullable|string|max:200',
                'guardianName' => 'nullable|string|max:100', 'guardianEmail' => 'nullable|email|max:200', 'guardianPhone' => 'nullable|string|max:30', 'guardianRelation' => 'nullable|string|max:40',
                'consent' => 'accepted',
            ], ['courseId.required' => 'Choose a course.', 'preferredDays.required' => 'Pick at least one day.', 'preferredDays.min' => 'Pick at least one day.',
                'consent.accepted' => 'Please accept the recording and privacy notice.', 'age.min' => 'The student must be at least 3 years old.', 'age.*' => 'Enter the student\'s age.']);
            if ($p['age'] < 18 && (empty($p['guardianName']) || empty($p['guardianEmail']))) throw new UserError('Students under 18 need a parent or guardian name and email.');
            if (!Course::where('id', $p['courseId'])->where('active', true)->exists()) throw new UserError('Choose a valid course.');
            $u = $this->applicant($r, 'STUDENT');
            $u->studentProfile()->updateOrCreate(['user_id' => $u->id], [
                'age' => $p['age'], 'gender' => $p['gender'], 'current_level' => $p['currentLevel'] ?? null, 'requested_course_id' => $p['courseId'],
                'preferred_days' => array_values($p['preferredDays']), 'preferred_times' => $p['preferredTimes'] ?? null, 'guardian_name' => $p['guardianName'] ?? null,
                'guardian_email' => $p['guardianEmail'] ?? null, 'guardian_phone' => $p['guardianPhone'] ?? null, 'guardian_relation' => $p['guardianRelation'] ?? null,
                'guardian_consent_at' => $p['age'] < 18 ? now('UTC') : null,
            ]);
            RecordingConsent::create(['user_id' => $u->id, 'version' => 'enrollment', 'ip' => $r->ip()]);
            if ($r->boolean('trial')) {
                // Free trial: goes to the Free trials queue instead of plain approval.
                if (!TrialRequest::where('student_id', $u->id)->whereIn('status', ['REQUESTED', 'SCHEDULED'])->exists()) {
                    TrialRequest::create(['student_id' => $u->id, 'course_id' => $p['courseId'], 'prefer_female_teacher' => $r->boolean('preferFemaleTeacher')]);
                }
                Activity::log($u->id, 'trial.request', 'User', $u->id);
                Notify::inApp(Notify::adminIds(), 'trial', 'New free trial request', "{$u->name} wants a free trial class.", '/trials');
                Notify::academy("Free trial request: {$u->name}", "{$u->name} ({$u->country}) asked for a free trial class.", '/trials');
                Notify::send($u->id, 'enrollmentReceived', [], '/pending');
            } else {
                $this->after($u, 'student');
            }
            return $this->done();
        });
    }

    public function teacher(Request $r)
    {
        return $this->act(function () use ($r) {
            $p = $r->validate([
                'gender' => 'required|in:MALE,FEMALE', 'phone' => 'required|string|min:7|max:30',
                'educationLevel' => 'required|in:' . implode(',', array_keys(TeacherProfile::EDUCATION)), 'education' => 'required|string|min:10|max:1000',
                'experienceYears' => 'required|in:' . implode(',', array_keys(TeacherProfile::EXPERIENCE)), 'experience' => 'required|string|min:10|max:1000',
                'englishLevel' => 'required|in:' . implode(',', array_keys(TeacherProfile::ENGLISH)),
                'qualifications' => 'nullable|string|max:1000', 'ijazah' => 'nullable|string|max:500',
                'courseIds' => 'required|array|min:1', 'availability' => 'required|string|min:3|max:500', 'bio' => 'nullable|string|max:1000',
                'declaration' => 'accepted',
            ], [
                'phone.*' => 'Enter a WhatsApp number so we can arrange your interview.',
                'educationLevel.*' => 'Choose your highest education.', 'education.*' => 'Tell us where and what you studied (at least a sentence).',
                'experienceYears.*' => 'Choose how long you have taught.', 'experience.*' => 'Describe your teaching experience (at least a sentence).',
                'englishLevel.*' => 'Choose your English level.', 'courseIds.*' => 'Choose at least one course.', 'availability.*' => 'Describe your availability.',
                'declaration.accepted' => 'Please confirm the information is true.',
            ]);
            // Reject bad files before creating the account.
            Uploads::validate($r->file('qirat'), 'audio');
            Uploads::validate($r->file('cv'), 'cv');
            $u = $this->applicant($r, 'TEACHER');
            $cv = Uploads::save($r->file('cv'), 'cv', $u->id);
            $qirat = Uploads::save($r->file('qirat'), 'audio', $u->id);
            $u->teacherProfile()->updateOrCreate(['user_id' => $u->id], [
                'gender' => $p['gender'], 'qualifications' => $p['qualifications'] ?? null, 'ijazah' => $p['ijazah'] ?? null,
                'education_level' => $p['educationLevel'], 'education' => $p['education'],
                'experience_years' => (int) $p['experienceYears'], 'experience' => $p['experience'], 'english_level' => $p['englishLevel'],
                'course_ids' => array_values($p['courseIds']), 'availability' => $p['availability'], 'bio' => $p['bio'] ?? null, 'qirat_upload_id' => $qirat,
            ] + ($cv ? ['cv_upload_id' => $cv] : []));
            $this->after($u, 'teacher');
            return $this->done();
        });
    }
}
