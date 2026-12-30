<?php

namespace App\Modules\Core\Services;

use App\Models\User;
use App\Modules\Core\Models\EmployeeWarning;
use App\Support\AuditLogger;
use App\Support\IndonesianFormatter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class WarningLetterService
{
    public function __construct(private readonly PrivateFileService $files) {}

    public function generateWarningNumber(int $level, ?Carbon $issuedDate = null): string
    {
        $date = $issuedDate ?? now();
        $year = $date->year;
        $romanMonth = IndonesianFormatter::romanMonth($date->month);
        $seq = EmployeeWarning::whereYear('issued_date', $year)->count() + 1;

        do {
            $candidate = sprintf('%03d/SP%d-NAV/%s/%d', $seq, $level, $romanMonth, $year);
            $seq++;
        } while (EmployeeWarning::where('warning_number', $candidate)->exists());

        return $candidate;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function issue(User $targetUser, array $data, User $issuer, ?UploadedFile $evidence = null): EmployeeWarning
    {
        return DB::transaction(function () use ($targetUser, $data, $issuer, $evidence) {
            $level = (int) $data['level'];
            $issuedDate = Carbon::parse($data['issued_date']);
            $validUntil = ! empty($data['valid_until'])
                ? Carbon::parse($data['valid_until'])
                : $issuedDate->copy()->addMonths(6);

            $warning = EmployeeWarning::create([
                'warning_number' => $this->generateWarningNumber($level, $issuedDate),
                'user_id' => $targetUser->id,
                'level' => $level,
                'category' => $data['category'],
                'subject' => $data['subject'],
                'description' => $data['description'],
                'incident_date' => ! empty($data['incident_date']) ? Carbon::parse($data['incident_date']) : null,
                'issued_date' => $issuedDate,
                'valid_until' => $validUntil,
                'status' => 'active',
                'issued_by' => $issuer->id,
            ]);

            if ($evidence) {
                $stored = $this->files->storeUploadedFile($evidence, 'warnings/'.$warning->id, true);
                $warning->update([
                    'evidence_path' => $stored['path'],
                    'evidence_mime' => $stored['mime_type'],
                    'evidence_original_name' => $stored['original_name'],
                    'evidence_is_encrypted' => $stored['is_encrypted'],
                ]);
            }

            AuditLogger::log('core', 'warning.issued', $warning, null, [
                'warning_number' => $warning->warning_number,
                'user_id' => $targetUser->id,
                'user_name' => $targetUser->name,
                'level' => $warning->level,
                'category' => $warning->category,
                'subject' => $warning->subject,
                'valid_until' => $warning->valid_until->toDateString(),
            ]);

            return $warning;
        });
    }

    public function uploadSignedDocument(EmployeeWarning $warning, UploadedFile $file, User $actor): EmployeeWarning
    {
        $stored = $this->files->storeUploadedFile($file, 'warnings/'.$warning->id.'/signed', true);

        $warning->update([
            'signed_document_path' => $stored['path'],
            'signed_document_mime' => $stored['mime_type'],
            'signed_document_original_name' => $stored['original_name'],
            'signed_document_is_encrypted' => $stored['is_encrypted'],
        ]);

        AuditLogger::log('core', 'warning.signed_uploaded', $warning, null, [
            'warning_number' => $warning->warning_number,
            'uploaded_by' => $actor->id,
            'original_name' => $stored['original_name'],
        ]);

        return $warning;
    }

    public function revoke(EmployeeWarning $warning, string $reason, User $actor): EmployeeWarning
    {
        $oldStatus = $warning->status;

        $warning->update([
            'status' => 'revoked',
            'revoked_by' => $actor->id,
            'revoked_at' => now(),
            'revoke_reason' => $reason,
        ]);

        AuditLogger::log('core', 'warning.revoked', $warning, ['status' => $oldStatus], [
            'warning_number' => $warning->warning_number,
            'status' => 'revoked',
            'reason' => $reason,
        ]);

        return $warning;
    }
}
