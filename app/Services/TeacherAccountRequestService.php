<?php

namespace App\Services;

use App\Models\TeacherAccountRequest;
use App\Models\User;
use App\Notifications\WorkflowActivity;
use App\Support\SensitiveLookup;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;

class TeacherAccountRequestService
{
    private const REGISTRATION_DRAFT_SESSION_KEY = 'pending_teacher_account_request';

    private const REGISTRATION_DRAFT_TTL_MINUTES = 30;

    /**
     * @param  array<string, mixed>  $validated
     */
    public function beginRegistrationDraft(Request $request, array $validated): void
    {
        $this->forgetRegistrationDraft($request);

        $token = Str::random(64);
        $cacheKey = $this->registrationDraftCacheKey($token);
        $encryptedRegistration = Crypt::encryptString(json_encode($validated, JSON_THROW_ON_ERROR));

        if (! Cache::put($cacheKey, $encryptedRegistration, now()->addMinutes(self::REGISTRATION_DRAFT_TTL_MINUTES))) {
            throw new \RuntimeException('The account request could not be saved temporarily.');
        }

        $request->session()->put(self::REGISTRATION_DRAFT_SESSION_KEY, $token);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function registrationDraft(Request $request): ?array
    {
        $token = $request->session()->get(self::REGISTRATION_DRAFT_SESSION_KEY);

        if (! is_string($token)) {
            return null;
        }

        $encryptedRegistration = Cache::get($this->registrationDraftCacheKey($token));

        if (! is_string($encryptedRegistration)) {
            $this->forgetRegistrationDraft($request);

            return null;
        }

        try {
            $registration = json_decode(Crypt::decryptString($encryptedRegistration), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            $this->forgetRegistrationDraft($request);

            return null;
        }

        if (! is_array($registration)) {
            $this->forgetRegistrationDraft($request);

            return null;
        }

        return $registration;
    }

    public function forgetRegistrationDraft(Request $request): void
    {
        $token = $request->session()->pull(self::REGISTRATION_DRAFT_SESSION_KEY);

        if (is_string($token)) {
            Cache::forget($this->registrationDraftCacheKey($token));
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function createFromRegistration(array $validated, UploadedFile $photo): TeacherAccountRequest
    {
        $name = implode(' ', array_filter([
            trim((string) $validated['first_name']),
            filled($validated['middle_initial'] ?? null) ? trim((string) $validated['middle_initial']).'.' : null,
            trim((string) $validated['last_name']),
            filled($validated['name_extension'] ?? null) ? trim((string) $validated['name_extension']) : null,
        ]));
        $idNumber = (string) $validated['id_number'];
        $photoContents = file_get_contents($photo->getRealPath());
        $photoMimeType = $photo->getMimeType();

        if (! is_string($photoContents) || ! is_string($photoMimeType)) {
            throw ValidationException::withMessages(['verification_photo' => 'The verification image could not be read.']);
        }

        if (! in_array($photoMimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw ValidationException::withMessages(['verification_photo' => 'Upload a JPG, PNG, or WebP image.']);
        }

        $encryptedPhotoContents = Crypt::encryptString($photoContents);

        $teacherRequest = DB::transaction(function () use ($validated, $name, $idNumber, $encryptedPhotoContents, $photoMimeType): TeacherAccountRequest {
            $emailLookupHash = SensitiveLookup::hash('email', (string) $validated['email']);
            $idNumberLookupHash = SensitiveLookup::hash('id_number', $idNumber);

            $existingRequest = TeacherAccountRequest::query()
                ->where('email_lookup_hash', $emailLookupHash)
                ->first();

            if ($existingRequest && $existingRequest->status !== TeacherAccountRequest::DECLINED) {
                throw ValidationException::withMessages(['email' => 'An account request already exists for these credentials.']);
            }

            if (TeacherAccountRequest::query()
                ->where('id_number_lookup_hash', $idNumberLookupHash)
                ->where('status', '!=', TeacherAccountRequest::DECLINED)
                ->when($existingRequest, fn ($query) => $query->where('id', '!=', $existingRequest->getKey()))
                ->exists()) {
                throw ValidationException::withMessages(['id_number' => 'An account request already exists for this ID number.']);
            }

            $attributes = [
                'name' => $name,
                'email' => $validated['email'],
                'id_number' => $idNumber,
                'gender' => $validated['gender'] ?? null,
                'password' => $validated['password'],
                'id_photo_path' => null,
                'id_photo_contents' => $encryptedPhotoContents,
                'id_photo_mime_type' => $photoMimeType,
                'status' => TeacherAccountRequest::PENDING,
                'email_verified_at' => null,
                'decision_message' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'user_id' => null,
            ];

            if ($existingRequest) {
                $existingRequest->forceFill($attributes)->save();

                return $existingRequest->refresh();
            }

            return TeacherAccountRequest::query()->create($attributes);
        });

        foreach (User::query()->where('role', 'guidance_counselor')->get() as $counselor) {
            $counselor->notify(new WorkflowActivity(
                'Account request',
                $teacherRequest->name.' is requesting an account. Review the ID photo and approve as a student or teacher.',
                route('admin.users.index').'#teacher-account-request-'.$teacherRequest->id,
                'account-request',
                $teacherRequest->id,
            ));
        }

        return $teacherRequest;
    }

    private function registrationDraftCacheKey(string $token): string
    {
        return 'teacher-account-request-draft:'.hash('sha256', $token);
    }
}
