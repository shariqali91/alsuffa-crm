<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\LessonReport;
use App\Models\Message;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\RecordingConsent;
use App\Models\ScheduleChange;
use App\Models\SessionAudit;
use App\Models\TrialRequest;
use App\Models\User;
use App\Support\Currency;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/** Demo data so every screen can be tested. Wipes all data first. Run: php artisan db:seed --class=DemoSeeder */
class DemoSeeder extends Seeder
{
    private int $seed = 42;
    /** Realistic teacher records for finished demo classes: mostly on time and full length, some late, short or missed. */
    public static function teacherRecord(string $studentStatus, Carbon $startAt, int $dur, float $r1, float $r2): array
    {
        $src = $r2 < 0.6 ? 'AUTO' : 'MANUAL';
        if ($studentStatus === 'TEACHER_ABSENT') return ['teacher_status' => 'ABSENT', 'actual_minutes' => 0, 'record_source' => 'MANUAL', 'outcome_note' => 'Teacher unwell; make-up to be arranged'];
        $late = $r1 < 0.12 ? 7 + (int) round($r2 * 6) : (int) round($r2 * 5) - 2;
        $joined = $startAt->copy()->addMinutes($late);
        if (in_array($studentStatus, ['ABSENT', 'EXCUSED'], true)) {
            return ['teacher_status' => $late > 5 ? 'LATE' : 'PRESENT', 'teacher_joined_at' => $joined, 'teacher_minutes' => 15, 'actual_minutes' => 0, 'record_source' => $src,
                'outcome_note' => $studentStatus === 'EXCUSED' ? 'Guardian informed the academy in advance' : 'Teacher waited 15 min; student did not join'];
        }
        $short = $r1 > 0.93;
        $mins = $short ? (int) round($dur * 0.6) : max(0, $dur - max(0, $late) - ($r2 < 0.3 ? 2 : 0));
        return ['teacher_status' => $late > 5 ? 'LATE' : 'PRESENT', 'teacher_joined_at' => $joined, 'teacher_minutes' => $mins, 'actual_minutes' => $mins, 'record_source' => $src,
            'outcome_note' => $short ? 'Internet dropped; class ended early' : null];
    }

    private function rand(): float { $this->seed = ($this->seed * 16807) % 2147483647; return ($this->seed - 1) / 2147483646; }
    private function pick(array $a) { return $a[(int) floor($this->rand() * count($a))]; }

    private const SURAHS = [["An-Naba", 40], ["An-Nazi'at", 46], ["Abasa", 42], ["At-Takwir", 29], ["Al-Infitar", 19], ["Al-Mutaffifin", 36],
        ["Al-Inshiqaq", 25], ["Al-Buruj", 22], ["At-Tariq", 17], ["Al-A'la", 19], ["Al-Ghashiyah", 26], ["Al-Fajr", 30],
        ["Al-Balad", 20], ["Ash-Shams", 15], ["Al-Layl", 21], ["Ad-Duha", 11]];
    private const ARABIC = ["Nouns and gender", "Definite article", "Pronouns", "Nominal sentence", "Verbal sentence", "Past tense verbs", "Present tense", "Prepositions", "Possessive (Idafa)", "Adjectives", "Numbers 1–10", "Question words"];
    private const STUDIES = ["Pillars of Islam", "Pillars of Iman", "Wudu step by step", "Salah: conditions", "Seerah: early life", "Seerah: first revelation", "Manners with parents", "Honesty in Islam", "Stories of the Prophets: Nuh", "Ibrahim (AS)", "Musa (AS)", "Ramadan and fasting"];
    private const TAJWEED = ["Makharij of throat letters", "Noon sakinah: Izhar", "Idgham", "Iqlab", "Ikhfa", "Meem sakinah rules", "Qalqalah", "Madd tabee'i", "Madd muttasil", "Madd munfasil", "Heavy and light letters", "Rules of Raa"];

    public function run(): void
    {
        $this->wipe();
        $courses = CourseSeeder::seedCourses();
        $pw = fn ($p) => Hash::make($p, ['rounds' => 10]);
        [$adminPw, $teacherPw, $studentPw, $parentPw] = [$pw('Admin@123'), $pw('Teacher@123'), $pw('Student@123'), $pw('Parent@123')];
        $now = Carbon::now('UTC');
        $mk = fn (array $a) => User::forceCreate($a + ['approved_at' => $now, 'status' => 'ACTIVE']);

        $admin = $mk(['name' => 'Admin', 'email' => 'admin@alsuffa.academy', 'password' => $adminPw, 'role' => 'SUPER_ADMIN', 'timezone' => 'Asia/Karachi', 'country' => 'Pakistan']);

        $teacherDefs = [
            ['Qari Abdullah Rahman', 'qari.abdullah@alsuffa.academy', 'MALE', ['online-quran', 'nazra', 'hifz'], 'Shahadat-ul-Alamiyyah, Jamia Ashrafia', "Ijazah in Hafs 'an 'Asim with sanad", 120000],
            ['Ustadha Maryam Siddiqui', 'maryam@alsuffa.academy', 'FEMALE', ['tajweed', 'nazra', 'namaz'], 'BS Islamic Studies, Tajweed certification', 'Ijazah in Tajweed (Al-Jazariyyah)', 110000],
            ['Shaykh Yusuf Ali', 'yusuf@alsuffa.academy', 'MALE', ['arabic', 'islamic-studies', 'tafseer', 'namaz'], 'MA Arabic, Al-Azhar University', 'Ijazah in Arabic grammar', 130000],
        ];
        $teachers = [];
        foreach ($teacherDefs as [$name, $email, $g, $cs, $q, $ij, $rate]) {
            $t = $mk(['name' => $name, 'email' => $email, 'password' => $teacherPw, 'role' => 'TEACHER', 'timezone' => 'Asia/Karachi', 'country' => 'Pakistan', 'phone' => '+92 300 1234567']);
            $monthly = $email === 'maryam@alsuffa.academy'; // fixed monthly salary; the others are paid per hour taught
            $t->teacherProfile()->create(['gender' => $g, 'qualifications' => $q, 'ijazah' => $ij, 'course_ids' => array_map(fn ($s) => $courses[$s]['id'], $cs),
                'availability' => 'Mon–Sat, 3pm–11pm PKT', 'rate_cents_per_hour' => $rate, 'bio' => "$name has taught online for over 8 years.",
                'pay_type' => $monthly ? 'MONTHLY' : 'HOURLY', 'monthly_salary_cents' => $monthly ? 6000000 : 0]);
            $teachers[] = $t;
        }
        $teacherFor = ['nazra' => $teachers[0], 'hifz' => $teachers[0], 'tajweed' => $teachers[1], 'arabic' => $teachers[2], 'islamic-studies' => $teachers[2]];

        $parent = $mk(['name' => 'Ahmed Khan', 'email' => 'parent@alsuffa.academy', 'password' => $parentPw, 'role' => 'PARENT', 'timezone' => 'Europe/London', 'country' => 'United Kingdom', 'phone' => '+44 7700 900123']);

        $studentDefs = [
            ['Aisha Khan', 'student@alsuffa.academy', 11, 'FEMALE', 'United Kingdom', 'Europe/London', ['hifz', 'islamic-studies'], 'Completed Nazra', 'KHAN-UK', true, 0],
            ['Ibrahim Khan', 'ibrahim.khan@example.com', 8, 'MALE', 'United Kingdom', 'Europe/London', ['nazra'], 'Qaida page 30', 'KHAN-UK', true, 0],
            ['Fatima Noor', 'fatima.noor@example.com', 14, 'FEMALE', 'United States', 'America/New_York', ['tajweed'], 'Reads fluently', null, false, 0],
            ['Omar Farooq', 'omar.farooq@example.com', 32, 'MALE', 'Canada', 'America/Toronto', ['arabic'], 'Beginner', null, false, 0],
            ['Zainab Hussain', 'zainab.h@example.com', 10, 'FEMALE', 'Australia', 'Australia/Sydney', ['nazra', 'islamic-studies'], 'Qaida complete', null, false, 0],
            ['Yusuf Rahman', 'yusuf.r@example.com', 12, 'MALE', 'United Arab Emirates', 'Asia/Dubai', ['hifz'], 'Juz 30 started', null, false, 50],
            ['Maryam Ali', 'maryam.ali@example.com', 26, 'FEMALE', 'Germany', 'Europe/Berlin', ['tajweed'], 'Basic Tajweed', null, false, 0],
            ['Hamza Siddiqui', 'hamza.s@example.com', 9, 'MALE', 'United States', 'America/Chicago', ['nazra'], 'Qaida page 12', null, false, 0],
            ['Khadija Begum', 'khadija.b@example.com', 45, 'FEMALE', 'Pakistan', 'Asia/Karachi', ['arabic'], 'Beginner', null, false, 0],
            ['Bilal Ahmed', 'bilal.ahmed@example.com', 15, 'MALE', 'Saudi Arabia', 'Asia/Riyadh', ['hifz'], '5 Juz memorised', null, false, 0],
        ];
        $students = [];
        foreach ($studentDefs as [$name, $email, $age, $g, $country, $tz, $cs, $level, $family, $hasParent, $schol]) {
            $regions = ['Europe/London' => 'England', 'America/New_York' => 'New York', 'America/Chicago' => 'Illinois', 'America/Toronto' => 'Ontario',
                'Australia/Sydney' => 'New South Wales', 'Asia/Dubai' => 'Dubai', 'Europe/Berlin' => 'Berlin', 'Asia/Karachi' => 'Punjab', 'Asia/Riyadh' => 'Riyadh'];
            $u = $mk(['name' => $name, 'email' => $email, 'password' => $studentPw, 'role' => 'STUDENT', 'timezone' => $tz, 'country' => $country, 'region' => $regions[$tz] ?? null]);
            $minor = $age < 18;
            $u->studentProfile()->create([
                'age' => $age, 'gender' => $g, 'current_level' => $level, 'preferred_days' => ['Mon', 'Wed', 'Fri'], 'preferred_times' => 'After 5pm',
                'guardian_name' => $minor ? ($hasParent ? 'Ahmed Khan' : 'Guardian of ' . explode(' ', $name)[0]) : null,
                'guardian_email' => $minor ? ($hasParent ? $parent->email : "guardian.$email") : null,
                'guardian_phone' => $minor ? '+1 555 0100' : null, 'guardian_relation' => $minor ? 'Father' : null,
                'parent_id' => $hasParent ? $parent->id : null, 'family_code' => $family, 'scholarship_percent' => $schol,
                'guardian_consent_at' => $minor ? $now->copy()->subDays(60) : null,
            ]);
            RecordingConsent::create(['user_id' => $u->id, 'version' => '2026-01', 'ip' => 'seed']);
            $students[] = compact('name', 'email', 'age', 'country', 'tz', 'cs', 'level', 'family', 'schol') + ['user' => $u];
        }

        // Pending applications
        $sara = User::forceCreate(['name' => 'Sara Malik', 'email' => 'sara.malik@example.com', 'password' => $studentPw, 'role' => 'STUDENT', 'status' => 'PENDING', 'timezone' => 'Europe/London', 'country' => 'United Kingdom']);
        $sara->studentProfile()->create(['age' => 7, 'gender' => 'FEMALE', 'current_level' => 'Complete beginner', 'requested_course_id' => $courses['nazra']['id'], 'preferred_days' => ['Sat', 'Sun'], 'preferred_times' => 'Weekend mornings', 'guardian_name' => 'Imran Malik', 'guardian_email' => 'imran.malik@example.com', 'guardian_phone' => '+44 7700 900456', 'guardian_relation' => 'Father']);
        $usman = User::forceCreate(['name' => 'Hafiz Usman Tariq', 'email' => 'usman.tariq@example.com', 'password' => $teacherPw, 'role' => 'TEACHER', 'status' => 'PENDING', 'timezone' => 'Asia/Karachi', 'country' => 'Pakistan', 'phone' => '+92 321 7654321']);
        $usman->teacherProfile()->create(['gender' => 'MALE', 'qualifications' => 'Hafiz, Dars-e-Nizami (Wifaq ul Madaris)', 'ijazah' => 'Ijazah in Hifz', 'course_ids' => [$courses['hifz']['id'], $courses['nazra']['id']], 'availability' => 'Evenings PKT, 6 days a week',
            'education_level' => 'DARS_E_NIZAMI', 'education' => 'Dars-e-Nizami, Wifaq ul Madaris, 2018 · BA, University of the Punjab, 2020',
            'experience_years' => 5, 'experience' => 'Hifz and Nazra at a local madrasa for 4 years; one-to-one online classes for children in the UK since 2023.', 'english_level' => 'CONVERSATIONAL']);

        // Enrolments and classes: 6 weeks back, 2 weeks ahead
        $sessionCount = 0;
        $pos = [];
        $dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        foreach ($students as $s) {
            foreach ($s['cs'] as $slug) {
                $c = $courses[$slug];
                $teacher = $teacherFor[$slug];
                $days = $c['kind'] === 'HIFZ' ? [1, 2, 3, 4, 5] : ($c['kind'] === 'ARABIC' ? [2, 4] : ($slug === 'islamic-studies' ? [6] : [1, 3, 5]));
                $hour = $slug === 'islamic-studies' ? 10 : 17;
                $enr = Enrollment::create(['student_id' => $s['user']->id, 'teacher_id' => $teacher->id, 'course_id' => $c['id'],
                    'fee_plan_id' => $c['plans'][Currency::forCountry($s['country']) ?? 'USD'],
                    'schedule' => implode('/', array_map(fn ($d) => $dayNames[$d], $days)) . " $hour:00 ({$s['tz']})", 'start_date' => $now->copy()->subDays(120)]);
                for ($offset = -42; $offset <= 14; $offset++) {
                    $local = $now->copy()->addDays($offset)->setTimezone($s['tz']);
                    if (!in_array($local->dayOfWeek, $days, true)) continue;
                    $startAt = Carbon::create($local->year, $local->month, $local->day, $hour, 0, 0, $s['tz'])->utc();
                    $past = $startAt->copy()->addMinutes(45)->lt($now);
                    $cancelled = $past && $this->rand() < 0.04;
                    $dur = $c['kind'] === 'HIFZ' ? 45 : 30;
                    $session = ClassSession::create(['title' => "{$c['name']} — {$s['name']}", 'course_id' => $c['id'], 'teacher_id' => $teacher->id,
                        'enrollment_id' => $enr->id, 'series_id' => $enr->id, 'start_at' => $startAt, 'duration_min' => $dur,
                        'status' => $cancelled ? 'CANCELLED' : ($past ? 'COMPLETED' : 'SCHEDULED'),
                        'cancel_reason' => $cancelled ? 'Student unwell (guardian informed)' : null]);
                    $session->students()->attach($s['user']->id);
                    $sessionCount++;
                    if ($cancelled) {
                        ScheduleChange::create(['session_id' => $session->id, 'type' => 'CANCEL', 'reason' => 'Student unwell (guardian informed)', 'from_start' => $startAt, 'by_id' => $admin->id]);
                        Attendance::create(['session_id' => $session->id, 'user_id' => $s['user']->id, 'status' => 'CANCELLED', 'source' => 'MANUAL', 'marked_by_id' => $admin->id]);
                        continue;
                    }
                    if (!$past) continue;
                    $r = $this->rand();
                    $status = $r < 0.8 ? 'PRESENT' : ($r < 0.88 ? 'LATE' : ($r < 0.94 ? 'ABSENT' : ($r < 0.98 ? 'EXCUSED' : 'TEACHER_ABSENT')));
                    $attended = in_array($status, ['PRESENT', 'LATE'], true);
                    Attendance::create(['session_id' => $session->id, 'user_id' => $s['user']->id, 'status' => $status, 'source' => $this->rand() < 0.6 ? 'AUTO' : 'MANUAL',
                        'marked_by_id' => $teacher->id, 'joined_at' => $attended ? $startAt->copy()->addMinutes($status === 'LATE' ? 12 : 1) : null,
                        'minutes' => $status === 'PRESENT' ? $dur : ($status === 'LATE' ? $dur - 12 : null)]);
                    // The teacher's side: when they joined and how long the class really ran.
                    $session->forceFill(self::teacherRecord($status, $startAt, $dur, $this->rand(), $this->rand()))->save();
                    if (!$attended) continue;

                    $rating = 3 + (int) floor($this->rand() * 3);
                    $base = ['session_id' => $session->id, 'student_id' => $s['user']->id, 'teacher_id' => $teacher->id, 'course_id' => $c['id'], 'date' => $startAt, 'rating' => $rating];
                    if (in_array($c['kind'], ['HIFZ', 'QURAN'], true)) {
                        $key = $s['user']->id . $slug;
                        $p = $pos[$key] ?? ['s' => $c['kind'] === 'HIFZ' ? 0 : 3, 'ayah' => 1, 'pages' => str_contains($s['level'], '5 Juz') ? 100 : 0];
                        [$surah, $total] = self::SURAHS[$p['s'] % count(self::SURAHS)];
                        $hifz = $c['kind'] === 'HIFZ';
                        $step = $hifz ? 3 + (int) floor($this->rand() * 4) : 8;
                        $to = min($p['ayah'] + $step, $total);
                        LessonReport::create($base + ['covered' => "$surah ayat {$p['ayah']}–$to",
                            'homework' => $hifz ? "Revise $surah {$p['ayah']}–$to five times" : "Read today's lesson 3 times",
                            'surah' => $surah, 'ayah_from' => $p['ayah'], 'ayah_to' => $to, 'juz' => 30,
                            'pages_memorized' => $hifz ? round($p['pages'] + 0.4, 1) : null, 'sabaq' => $hifz ? "$surah {$p['ayah']}–$to" : null,
                            'sabqi' => $hifz ? 'Previous 5 lessons' : null, 'manzil' => $hifz ? $this->pick(['Juz 30 first half', 'Juz 30 second half', 'Juz 29 quarter']) : null]);
                        $p['pages'] += $hifz ? 0.4 : 0;
                        if ($to >= $total) { $p['s']++; $p['ayah'] = 1; } else { $p['ayah'] = $to + 1; }
                        $pos[$key] = $p;
                    } else {
                        $lesson = $this->pick($c['kind'] === 'ARABIC' ? self::ARABIC : ($c['kind'] === 'TAJWEED' ? self::TAJWEED : self::STUDIES));
                        LessonReport::create($base + ['covered' => $lesson, 'lesson_title' => $lesson, 'homework' => 'Complete the worksheet', 'grade' => $this->pick(['A', 'A-', 'B+', 'B', 'A'])]);
                    }
                }
            }
        }

        // A class joinable right now, and a small group class
        $demo = $students[0];
        $soon = ClassSession::create(['title' => 'Hifz-ul-Quran — Aisha Khan (demo: joinable now)', 'course_id' => $courses['hifz']['id'], 'teacher_id' => $teachers[0]->id,
            'start_at' => $now->copy()->addMinutes(5), 'duration_min' => 45, 'status' => 'SCHEDULED',
            'enrollment_id' => Enrollment::where('student_id', $demo['user']->id)->where('course_id', $courses['hifz']['id'])->value('id')]);
        $soon->students()->attach($demo['user']->id);
        $group = ClassSession::create(['title' => 'Weekend Seerah circle (group)', 'course_id' => $courses['islamic-studies']['id'], 'teacher_id' => $teachers[2]->id,
            'start_at' => $now->copy()->addDays(2), 'duration_min' => 60]);
        $group->students()->attach([$students[0]['user']->id, $students[1]['user']->id, $students[4]['user']->id]);

        // Recordings / transcripts / notes for recent classes, plus audits
        $recent = ClassSession::with(['students', 'teacher', 'course'])->where('status', 'COMPLETED')->where('start_at', '>=', $now->copy()->subDays(10))
            ->orderByDesc('start_at')->limit(14)->get();
        foreach ($recent as $i => $s) {
            $st = $s->students->first()?->name ?? 'Student';
            $tn = $s->teacher->name;
            $s->update(['recording_url' => 'https://drive.google.com/file/d/DEMO_RECORDING/view', 'transcript_url' => 'https://docs.google.com/document/d/DEMO_TRANSCRIPT/edit',
                'notes_url' => 'https://docs.google.com/document/d/DEMO_NOTES/edit', 'artifacts_synced_at' => $now,
                'transcript_text' => "$tn: Assalamu alaikum $st, how are you today?\n$st: Wa alaikum assalam, I'm good alhamdulillah.\n$tn: Let's begin with revision of yesterday's lesson in {$s->course->name}.\n$st: (recites)\n$tn: MashaAllah, good. Watch the madd here, hold it for two counts. " . ($i % 4 === 0 ? 'Please keep your camera on during class.' : '') . "\n$tn: For homework, revise this five times and we will test it next class. JazakAllah khair.",
                'ai_summary' => "Summary (Gemini): $tn taught {$s->course->name} to $st. The class opened with revision, then a new lesson. The teacher corrected elongation (madd) and gave homework to revise five times. " . ($i % 4 === 0 ? 'The teacher asked the student to keep their camera on. ' : '') . 'Action items: revise lesson, practise madd.']);
            if ($i < 8) {
                SessionAudit::create(['session_id' => $s->id, 'reviewer_id' => $admin->id, 'reviewed_at' => $now, 'punctuality' => 4 + ($i % 2),
                    'teaching_quality' => $i === 3 ? 2 : 4 + ($i % 2), 'conduct' => 5, 'engagement' => 3 + ($i % 3), 'flagged' => $i === 3,
                    'flag_reason' => $i === 3 ? 'Teacher was 8 minutes late and lesson felt rushed' : null,
                    'notes' => $i === 3 ? 'Discussed with teacher. Follow up next week.' : 'Good class, clear corrections.']);
            }
        }

        // Invoices: two months ago (paid), last month (mixed), this month
        $months = array_map(fn ($m) => $now->copy()->startOfMonth()->addMonths($m)->format('Y-m'), [-2, -1, 0]);
        $invNo = 1; $rctNo = 1;
        foreach ($students as $s) {
            $enrs = Enrollment::with('feePlan', 'course')->where('student_id', $s['user']->id)->get();
            foreach ($months as $mi => $period) {
                $items = $enrs->map(function ($e) use ($period) {
                    $qty = $e->feePlan->billing_type === 'PER_CLASS' ? 4 : 1;
                    return ['description' => "{$e->course->name} — {$e->feePlan->name} ($period)", 'quantity' => $qty, 'unit_cents' => $e->feePlan->amount_cents, 'amount_cents' => $qty * $e->feePlan->amount_cents, 'enrollment_id' => $e->id];
                })->all();
                $subtotal = array_sum(array_column($items, 'amount_cents'));
                $pct = $s['schol'] + ($s['family'] ? 10 : 0);
                $discount = (int) round($subtotal * $pct / 100);
                $total = $subtotal - $discount;
                $issued = Carbon::createFromFormat('Y-m-d H:i', "$period-01 09:00", 'UTC');
                $due = Carbon::createFromFormat('Y-m-d H:i', "$period-08 09:00", 'UTC');
                $paid = 0; $status = 'UNPAID';
                if ($mi === 0) { $paid = $total; $status = 'PAID'; }
                if ($mi === 1) { $r = $this->rand(); if ($r < 0.6) { $paid = $total; $status = 'PAID'; } elseif ($r < 0.8) { $paid = (int) round($total / 2); $status = 'PARTIALLY_PAID'; } else $status = 'OVERDUE'; }
                if ($mi === 2 && $due->lt($now)) $status = $this->rand() < 0.5 ? 'OVERDUE' : 'UNPAID';
                if ($mi === 2 && $this->rand() < 0.3) { $paid = $total; $status = 'PAID'; }
                $currency = $enrs->first()?->feePlan?->currency ?? 'USD';
                $inv = Invoice::create(['number' => sprintf('INV-%s-%04d', str_replace('-', '', $period), $invNo++), 'student_id' => $s['user']->id, 'period' => $period,
                    'status' => $status, 'currency' => $currency, 'subtotal_cents' => $subtotal, 'discount_cents' => $discount, 'total_cents' => $total, 'paid_cents' => $paid,
                    'issued_at' => $issued, 'due_date' => $due, 'notes' => $pct ? "Includes {$pct}% discount (sibling / scholarship)." : null]);
                $inv->items()->createMany($items);
                if ($paid > 0) {
                    Payment::create(['invoice_id' => $inv->id, 'amount_cents' => $paid, 'currency' => $currency, 'method' => $this->pick(['BANK_TRANSFER', 'BANK_TRANSFER', 'JAZZCASH', 'EASYPAISA', 'CASH']),
                        'status' => 'SUCCEEDED', 'reference' => 'TXN' . (100000 + $invNo), 'receipt_number' => sprintf('RCT-%s-%04d', str_replace('-', '', $period), $rctNo++),
                        'recorded_by_id' => $admin->id, 'paid_at' => $issued->copy()->addDays(3)]);
                }
            }
        }
        if ($unpaid = Invoice::whereIn('status', ['UNPAID', 'OVERDUE'])->first()) {
            Payment::create(['invoice_id' => $unpaid->id, 'amount_cents' => $unpaid->total_cents, 'currency' => $unpaid->currency, 'method' => 'BANK_TRANSFER', 'status' => 'PENDING', 'reference' => 'Meezan IBFT 0045821', 'receipt_number' => 'RCT-PENDING-0001']);
        }

        // Payouts for the last two months
        foreach ($teachers as $t) {
            foreach (array_slice($months, 0, 2) as $i => $period) {
                $start = Carbon::createFromFormat('Y-m-d H:i:s', "$period-01 00:00:00", 'UTC');
                $sessions = ClassSession::where('teacher_id', $t->id)->where('status', 'COMPLETED')->where('start_at', '>=', $start)->where('start_at', '<', $start->copy()->addMonth())->get(['duration_min']);
                $minutes = (int) $sessions->sum('duration_min');
                if (!$minutes) continue;
                $tp = $t->teacherProfile()->first();
                Payout::create(['teacher_id' => $t->id, 'period' => $period, 'classes_count' => $sessions->count(), 'minutes' => $minutes,
                    'amount_cents' => $tp->pay_type === 'MONTHLY' ? $tp->monthly_salary_cents : (int) round($minutes / 60 * $tp->rate_cents_per_hour),
                    'currency' => 'PKR', 'status' => $i === 0 ? 'PAID' : 'PENDING', 'paid_at' => $i === 0 ? $now : null, 'reference' => $i === 0 ? 'Bank transfer' : null]);
            }
        }

        // Communication
        foreach ([
            ['Ramadan timetable', 'During Ramadan, evening classes move one hour earlier. Teachers will confirm new times with each family.', 'ALL'],
            ['Monthly teacher meeting', "Our monthly teacher meeting is on the first Saturday at 8pm PKT. Please review your students' progress reports before the meeting.", 'TEACHERS'],
            ['New: Weekend Seerah circle', 'A free group Seerah class for children starts this weekend. Ask your teacher to add your child.', 'PARENTS'],
        ] as [$title, $body, $aud]) Announcement::create(['title' => $title, 'body' => $body, 'audience' => $aud, 'author_id' => $admin->id]);
        Message::create(['sender_id' => $parent->id, 'recipient_id' => $teachers[0]->id, 'body' => 'Assalamu alaikum Qari sahib, Aisha will be 10 minutes late on Friday because of school. JazakAllah khair.']);
        Message::create(['sender_id' => $teachers[0]->id, 'recipient_id' => $parent->id, 'body' => 'Wa alaikum assalam, no problem. She is doing very well with her Sabaq, mashaAllah.']);
        Message::create(['sender_id' => $students[2]['user']->id, 'recipient_id' => $teachers[1]->id, 'body' => 'Ustadha, could we review Ikhfa again next class?']);
        foreach ([
            [$demo['user']->id, 'classReminder', 'Class starts in 5 minutes', 'Your Hifz class is about to start. Join from your dashboard.', "/classes/{$soon->id}"],
            [$parent->id, 'invoiceDue', 'Invoice due', "This month's invoice for Aisha and Ibrahim is ready.", '/invoices'],
            [$admin->id, 'enrollment', 'New applications', '2 new applications are waiting for review.', '/applications'],
            [$teachers[0]->id, 'classReminder', 'Class starts in 5 minutes', 'Hifz with Aisha Khan is about to start.', "/classes/{$soon->id}"],
        ] as [$uid, $type, $title, $body, $link]) AppNotification::create(compact('type', 'title', 'body', 'link') + ['user_id' => $uid]);
        ActivityLog::create(['actor_id' => $admin->id, 'action' => 'seed.demo-data', 'entity_type' => 'System', 'details' => ['sessions' => $sessionCount]]);
        ActivityLog::create(['actor_id' => $admin->id, 'action' => 'user.approve', 'entity_type' => 'User', 'entity_id' => $students[9]['user']->id]);
        ActivityLog::create(['actor_id' => $admin->id, 'action' => 'invoice.generate', 'entity_type' => 'Invoice', 'details' => ['period' => $months[2]]]);

        // Free trials at every stage
        $trialStudent = function ($name, $email, $country, $tz, $age, $g, $level, $status) use ($studentPw, $now) {
            $u = User::forceCreate(['name' => $name, 'email' => $email, 'password' => $studentPw, 'role' => 'STUDENT', 'status' => $status, 'timezone' => $tz, 'country' => $country, 'approved_at' => $status === 'ACTIVE' ? $now : null]);
            $u->studentProfile()->create(['age' => $age, 'gender' => $g, 'current_level' => $level, 'preferred_days' => ['Mon', 'Wed'], 'preferred_times' => 'After school']
                + ($age < 18 ? ['guardian_name' => 'Parent of ' . explode(' ', $name)[0], 'guardian_email' => "parent.$email", 'guardian_phone' => '+1 555 0199', 'guardian_relation' => 'Mother', 'guardian_consent_at' => $now] : []));
            RecordingConsent::create(['user_id' => $u->id, 'version' => 'enrollment', 'ip' => 'seed']);
            return $u;
        };
        TrialRequest::create(['student_id' => $sara->id, 'course_id' => $courses['nazra']['id'], 'prefer_female_teacher' => true]);
        $hassan = $trialStudent('Hassan Raza', 'hassan.raza@example.com', 'United Kingdom', 'Europe/London', 13, 'MALE', 'Reads with mistakes', 'PENDING');
        TrialRequest::create(['student_id' => $hassan->id, 'course_id' => $courses['hifz']['id']]);
        $abdullah = $trialStudent('Abdullah Khan', 'abdullah.k@example.com', 'United States', 'America/New_York', 9, 'MALE', 'Beginner', 'ACTIVE');
        $tSched = ClassSession::create(['title' => 'Free trial — Online Quran Classes — Abdullah Khan', 'course_id' => $courses['online-quran']['id'], 'teacher_id' => $teachers[0]->id, 'start_at' => $now->copy()->addHours(26), 'duration_min' => 30, 'is_trial' => true]);
        $tSched->students()->attach($abdullah->id);
        TrialRequest::create(['student_id' => $abdullah->id, 'course_id' => $courses['online-quran']['id'], 'status' => 'SCHEDULED', 'teacher_id' => $teachers[0]->id, 'session_id' => $tSched->id, 'scheduled_at' => $now]);
        $noor = $trialStudent('Noor Fatima', 'noor.f@example.com', 'Canada', 'America/Toronto', 16, 'FEMALE', 'Reads fluently', 'ACTIVE');
        $tDone = ClassSession::create(['title' => 'Free trial — Quran with Tajweed — Noor Fatima', 'course_id' => $courses['tajweed']['id'], 'teacher_id' => $teachers[1]->id, 'start_at' => $now->copy()->subDays(2), 'duration_min' => 30, 'is_trial' => true, 'status' => 'COMPLETED']);
        $tDone->students()->attach($noor->id);
        Attendance::create(['session_id' => $tDone->id, 'user_id' => $noor->id, 'status' => 'PRESENT', 'source' => 'MANUAL']);
        TrialRequest::create(['student_id' => $noor->id, 'course_id' => $courses['tajweed']['id'], 'prefer_female_teacher' => true, 'status' => 'COMPLETED', 'teacher_id' => $teachers[1]->id,
            'session_id' => $tDone->id, 'scheduled_at' => $now->copy()->subDays(4), 'completed_at' => $now->copy()->subDays(2), 'level_found' => 'Fluent reading; needs rules of noon sakinah and madd',
            'recommendation' => 'Quran with Tajweed, 3 classes/week', 'interest' => 'HIGH', 'teacher_notes' => 'Lovely student, mother joined at the end and asked about weekend times.']);
        foreach ([[$students[7]['user'], 'nazra', $teachers[0], 'CONVERTED', 'Started 3 classes/week'], [$students[8]['user'], 'arabic', $teachers[2], 'CONVERTED', 'Joined after trial'],
                  [$noor, 'nazra', $teachers[1], 'NOT_CONVERTED', 'Family chose another time-zone-friendly academy']] as [$stu, $slug, $t, $status, $note]) {
            TrialRequest::create(['student_id' => $stu->id, 'course_id' => $courses[$slug]['id'], 'status' => $status, 'teacher_id' => $t->id, 'scheduled_at' => $now->copy()->subDays(45),
                'completed_at' => $now->copy()->subDays(44), 'decided_at' => $now->copy()->subDays(42), 'created_at' => $now->copy()->subDays(46), 'outcome_note' => $note,
                'level_found' => 'Assessed in trial', 'recommendation' => $courses[$slug]['name'], 'interest' => $status === 'CONVERTED' ? 'HIGH' : 'LOW']);
        }

        $this->command?->info('Seeded: ' . count($students) . ' students, ' . count($teachers) . ' teachers, ' . ($sessionCount + 2) . ' sessions.');
    }

    private function wipe(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (['activity_logs', 'trial_requests', 'notifications', 'messages', 'announcements', 'payments', 'invoice_items', 'invoices', 'payouts',
            'lesson_reports', 'session_audits', 'recording_consents', 'attendance', 'schedule_changes', 'session_students', 'class_sessions', 'enrollments',
            'fee_plans', 'courses', 'student_profiles', 'teacher_profiles', 'uploads', 'sessions', 'users', 'settings', 'rate_limits', 'cache'] as $t) {
            DB::table($t)->truncate();
        }
        Schema::enableForeignKeyConstraints();
    }
}
