<?php

namespace App\Support;

/** English and Urdu (right-to-left) interface wording. */
class I18n
{
    public const LOCALES = ['en', 'ur'];

    private const EN = [
        'dashboard' => 'Dashboard', 'board' => 'Class board', 'classes' => 'Classes', 'schedule' => 'Schedule class', 'students' => 'Students', 'teachers' => 'Teachers',
        'applications' => 'Applications', 'trials' => 'Free trials', 'courses' => 'Courses & fees', 'attendance' => 'Attendance',
        'progress' => 'Progress', 'monthlyReports' => 'Monthly reports', 'invoices' => 'Invoices', 'payments' => 'Payments', 'payroll' => 'Payroll', 'finance' => 'Finance',
        'audits' => 'Class audits', 'announcements' => 'Announcements', 'messages' => 'Messages', 'notifications' => 'Notifications',
        'activity' => 'Activity log', 'settings' => 'Settings', 'profile' => 'My profile', 'signOut' => 'Sign out',
        'upcomingClasses' => 'Upcoming classes', 'joinClass' => 'Join class', 'opensAt' => 'Opens 10 min before start',
        'welcome' => 'Assalamu alaikum', 'myChildren' => 'My children', 'payouts' => 'My payouts', 'noData' => 'Nothing here yet.',
    ];

    private const UR = [
        'dashboard' => 'ڈیش بورڈ', 'board' => 'کلاس بورڈ', 'classes' => 'کلاسیں', 'schedule' => 'کلاس شیڈول کریں', 'students' => 'طلبہ', 'teachers' => 'اساتذہ',
        'applications' => 'درخواستیں', 'trials' => 'مفت ٹرائل', 'courses' => 'کورسز اور فیس', 'attendance' => 'حاضری',
        'progress' => 'پیش رفت', 'monthlyReports' => 'ماہانہ رپورٹس', 'invoices' => 'انوائسز', 'payments' => 'ادائیگیاں', 'payroll' => 'تنخواہیں', 'finance' => 'مالیات',
        'audits' => 'کلاس آڈٹ', 'announcements' => 'اعلانات', 'messages' => 'پیغامات', 'notifications' => 'اطلاعات',
        'activity' => 'سرگرمی لاگ', 'settings' => 'ترتیبات', 'profile' => 'میری پروفائل', 'signOut' => 'سائن آؤٹ',
        'upcomingClasses' => 'آنے والی کلاسیں', 'joinClass' => 'کلاس میں شامل ہوں', 'opensAt' => 'شروع ہونے سے 10 منٹ پہلے کھلے گی',
        'welcome' => 'السلام علیکم', 'myChildren' => 'میرے بچے', 'payouts' => 'میری ادائیگیاں', 'noData' => 'ابھی یہاں کچھ نہیں ہے۔',
    ];

    public static function locale(): string
    {
        $c = request()->cookie('locale') ?? auth()->user()?->locale ?? 'en';
        return in_array($c, self::LOCALES, true) ? $c : 'en';
    }

    public static function t(string $key): string
    {
        return (self::locale() === 'ur' ? self::UR : self::EN)[$key] ?? self::EN[$key] ?? $key;
    }

    public static function dir(): string { return self::locale() === 'ur' ? 'rtl' : 'ltr'; }
}
