<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ReportApproval;
use App\Models\Upload;
use App\Support\Access;
use App\Support\Activity;
use App\Support\Fmt;
use App\Support\Progress;
use App\Support\Reports;
use App\Support\Settings;
use App\Support\ShareLink;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/** Invoices, receipts, progress and attendance as branded PDFs, plus stored files. */
class PdfController extends Controller
{
    /** Logo for PDFs: the uploaded academy logo, else the gold logo. Embedded as data so no web request is needed. */
    public static function logo(): string
    {
        $id = Settings::get('academy.logoUploadId');
        if ($id && ($u = Upload::find($id))) return 'data:' . $u->mime_type . ';base64,' . base64_encode($u->data);
        return 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('brand/logo-gold-pdf.png')));
    }

    private function pdf(string $view, array $data, string $filename, bool $inline = true)
    {
        $pdf = Pdf::loadView("pdf.$view", $data + ['a' => Settings::get('academy'), 'b' => Settings::get('billing'), 'logo' => self::logo()])->setPaper('a4')->setOption(['isFontSubsettingEnabled' => true, 'isRemoteEnabled' => false, 'dpi' => 96]);
        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment') . '; filename="' . $filename . '"',
            'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex',
        ]);
    }

    public function invoice(Request $r, string $id)
    {
        $u = $this->user();
        $inv = Invoice::with(['items', 'payments' => fn ($q) => $q->where('status', 'SUCCEEDED'), 'student.studentProfile.parent'])->find($id);
        if (!$inv || !Access::canViewInvoice($u, $inv)) abort(403);
        if ($inv->status === 'DRAFT' && !$u->isAdmin()) abort(404);
        return $this->pdf('invoice', ['inv' => $inv, 'tz' => Settings::get('academy.defaultTimezone')], "{$inv->number}.pdf", !$r->boolean('download'));
    }

    public function receipt(string $id)
    {
        $u = $this->user();
        $p = Payment::with('invoice.student')->find($id);
        if (!$p || $p->status !== 'SUCCEEDED') abort(404, 'Receipt not found');
        if (!Access::canViewInvoice($u, $p->invoice)) abort(403);
        return $this->pdf('receipt', ['p' => $p, 'tz' => Settings::get('academy.defaultTimezone')], "{$p->receipt_number}.pdf");
    }

    /** Receipt for an advance fee: admins, the student and their parent. */
    public function advance(string $id)
    {
        $u = $this->user();
        $a = \App\Models\AdvancePayment::with('student', 'uses.invoice')->find($id);
        if (!$a) abort(404);
        if (!Access::canViewStudent($u, $a->student_id) || $u->isTeacher()) abort(403);
        return $this->pdf('advance', ['a' => $a, 'tz' => Settings::get('academy.defaultTimezone')], "{$a->receipt_number}.pdf");
    }

    public function progress(Request $r)
    {
        $u = $this->user();
        $studentId = (string) $r->query('studentId');
        if (!Access::canViewStudent($u, $studentId)) abort(403);
        $period = Fmt::validPeriod($r->text('period'));
        // Families see a month only after an admin approves it; staff can always preview.
        if (!$u->isStaff() && !ReportApproval::isApproved($studentId, $period)) return $this->notReleased($period);
        $p = Progress::load($studentId, $period);
        if (!$p) abort(404);
        return $this->progressPdf($p);
    }

    private function progressPdf(array $p)
    {
        $name = preg_replace('/\s+/', '-', $p['student']->name ?? 'student');
        return $this->pdf('progress', ['p' => $p], "progress-$name-{$p['period']}.pdf");
    }

    /** Public, signed link to one student's monthly report (sent to parents on WhatsApp). Expires after 30 days. */
    public function shared(string $token)
    {
        $t = ShareLink::verify($token);
        if (!$t) return response('This report link is invalid or has expired. Please ask the academy for a new one.', 404, ['Content-Type' => 'text/plain; charset=utf-8']);
        if (!ReportApproval::isApproved($t['studentId'], $t['period'])) return $this->notReleased($t['period']);
        $p = Progress::load($t['studentId'], $t['period']);
        if (!$p) return response('Report not found.', 404);
        Activity::log(null, 'report.shared-link.opened', 'User', $t['studentId'], ['period' => $t['period']]);
        return $this->progressPdf($p);
    }

    private function notReleased(string $period)
    {
        return response()->view('errors.layout', ['heading' => 'Report not ready yet',
            'text' => 'The ' . Fmt::monthLabel($period) . " report will be available once the academy has reviewed and approved it. You'll get a notification when it's ready."], 403);
    }

    public function attendance(Request $r)
    {
        $u = $this->user();
        $f = $r->only(['student', 'teacher', 'course', 'status', 'from', 'to']);
        [$from, $to] = Reports::range($f);
        $rows = Reports::attendanceQuery($u, array_merge($f, ['from' => $from, 'to' => $to]))->limit(1000)->get();
        return $this->pdf('attendance', ['rows' => $rows, 'summary' => Reports::summarise($rows), 'from' => $from, 'to' => $to, 'tz' => $u->timezone], "attendance-$from-$to.pdf");
    }

    /** Stored uploads. Logo: public. CV and Qirat recordings: admins and owner. Receipts: admins, the uploader, and the invoice's family. */
    public function file(string $id)
    {
        $up = Upload::find($id);
        if (!$up) abort(404);
        $isLogo = $up->purpose === 'logo' && Settings::get('academy.logoUploadId') === $up->id;
        if (!$isLogo) {
            $u = auth()->user();
            if (!$u) return redirect('/login');
            $ok = $u->isAdmin() || $up->owner_id === $u->id;
            if (!$ok && $up->purpose === 'receipt' && !$u->isTeacher()) {
                $p = Payment::with('invoice')->where('receipt_upload_id', $id)->first();
                $ok = $p && in_array($p->invoice->student_id, Access::visibleStudentIds($u) ?? [], true);
            }
            if (!$ok) abort(403);
        }
        $inline = str_starts_with($up->mime_type, 'image/') || $up->mime_type === 'application/pdf' || $up->purpose === 'audio';
        return response($up->data, 200, [
            'Content-Type' => $up->mime_type,
            'Content-Disposition' => ($inline ? 'inline' : 'attachment') . '; filename="' . str_replace('"', '', $up->filename) . '"',
            'Cache-Control' => $isLogo ? 'public, max-age=3600' : 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'",
        ]);
    }
}
