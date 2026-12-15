<?php

namespace App\Http\Controllers\Hrd;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\UserAccessibilityPreference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class HrdSettingsController extends Controller
{
    /**
     * Display the company settings page.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $company = $user->companyProfile ?? $user->getOrCreateCompanyProfile();
        $currentDevice = $this->getCurrentDevice($request->userAgent());

        $activeTab = $request->query('tab', 'profil');

        $availableFacilities = [
            'kursi_roda' => [
                'name' => 'Akses Kursi Roda (Ramp, Lift, Pintu Lebar)',
                'icon' => 'wheelchair',
            ],
            'toilet_disabilitas' => [
                'name' => 'Toilet Aksesibel (Pegangan rambat & ruang luas)',
                'icon' => 'toilet',
            ],
            'meja_adjustable' => [
                'name' => 'Meja Kerja Adjustable (Sit-to-Stand)',
                'icon' => 'table',
            ],
            'parkir_disabilitas' => [
                'name' => 'Parkir Khusus Disabilitas',
                'icon' => 'parking',
            ],
            'bisindo' => [
                'name' => 'Penerjemah Bahasa Isyarat (Tersedia saat Onboarding/Meeting)',
                'icon' => 'hands',
            ],
            'screen_reader' => [
                'name' => 'Software Pembaca Layar / Screen Reader Friendly Workstation',
                'icon' => 'monitor',
            ],
            'text_to_speech' => [
                'name' => 'Dukungan Text-to-Speech',
                'icon' => 'volume',
            ],
            'closed_captioning' => [
                'name' => 'Closed Captioning / Live Captions',
                'icon' => 'captions',
            ],
            'braille' => [
                'name' => 'Materi atau Navigasi Braille',
                'icon' => 'braille',
            ],
            'high_contrast' => [
                'name' => 'Mode Kontras Tinggi',
                'icon' => 'contrast',
            ],
            'screen_magnification' => [
                'name' => 'Pembesaran Layar',
                'icon' => 'zoom',
            ],
            'ruang_tenang' => [
                'name' => 'Ruang Tenang (Quiet Room untuk kebutuhan Neurodiverse)',
                'icon' => 'quiet',
            ],
            'jam_fleksibel' => [
                'name' => 'Jam Kerja Fleksibel',
                'icon' => 'clock',
            ],
            'remote_work' => [
                'name' => 'Kerja Jarak Jauh / WFH',
                'icon' => 'home',
            ],
        ];

        $availableRecruitmentAccommodations = UserAccessibilityPreference::recruitmentAccommodationOptions();

        return view('hrd.settings.index', compact(
            'user',
            'company',
            'activeTab',
            'availableFacilities',
            'availableRecruitmentAccommodations',
            'currentDevice'
        ));
    }

    /**
     * Update Company Profile Information.
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        $company = $user->companyProfile ?? $user->getOrCreateCompanyProfile();

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'string', 'max:255'],
            'hr_name' => ['nullable', 'string', 'max:150'],
            'avatar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'company_logo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'avatar.image' => 'Berkas foto profil harus berupa gambar.',
            'avatar.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
            'company_logo.image' => 'Logo perusahaan harus berupa gambar.',
            'company_logo.mimes' => 'Format logo perusahaan harus JPG, JPEG, PNG, atau WEBP.',
            'company_logo.max' => 'Ukuran logo perusahaan maksimal 2 MB.',
        ]);

        $companyUpdates = [
            'company_name' => $validated['company_name'],
            'location' => $validated['location'],
            'phone' => $validated['phone'] ?? null,
            'website' => $validated['website'] ?? null,
        ];

        $storedCompanyLogoPath = null;
        if ($request->hasFile('company_logo')) {
            $storedCompanyLogoPath = $request->file('company_logo')->store('company-logos', 'public');

            if (! $storedCompanyLogoPath) {
                return back()
                    ->withErrors(['company_logo' => 'Logo perusahaan gagal disimpan.'])
                    ->withInput($request->except('company_logo'));
            }

            $companyUpdates['logo_path'] = 'storage/'.$storedCompanyLogoPath;
        }

        $previousCompanyLogoPath = $company->logo_path;
        $company->update($companyUpdates);

        if ($storedCompanyLogoPath && str_starts_with((string) $previousCompanyLogoPath, 'storage/company-logos/')) {
            Storage::disk('public')->delete(substr($previousCompanyLogoPath, strlen('storage/')));
        }

        $userUpdated = false;
        if (! empty($validated['hr_name']) && $validated['hr_name'] !== $user->name) {
            $user->name = trim($validated['hr_name']);
            $user->full_name = trim($validated['hr_name']);
            $userUpdated = true;
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar && ! str_starts_with($user->avatar, 'http') && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            $user->avatar = $request->file('avatar')->store('avatars', 'public');
            $userUpdated = true;
        }

        if ($userUpdated) {
            $user->save();
        }

        return redirect()->route('hrd.pengaturan.index', ['tab' => 'profil'])
            ->with('success', 'Profil perusahaan berhasil diperbarui.');
    }

    /**
     * Update Company Accessibility Facilities.
     */
    public function updateFacilities(Request $request)
    {
        $user = Auth::user();
        $company = $user->companyProfile ?? $user->getOrCreateCompanyProfile();

        $validated = $request->validate([
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['string'],
            'recruitment_accommodations' => ['nullable', 'array'],
            'recruitment_accommodations.*' => [
                'string',
                Rule::in(array_keys(UserAccessibilityPreference::recruitmentAccommodationOptions())),
            ],
        ]);

        $company->update([
            'accessibility_features' => $validated['facilities'] ?? [],
            'recruitment_accommodations' => $validated['recruitment_accommodations'] ?? [],
        ]);

        return redirect()->route('hrd.pengaturan.index', ['tab' => 'fasilitas'])
            ->with('success', 'Fasilitas kerja dan dukungan proses rekrutmen berhasil diperbarui.');
    }

    /**
     * Handle Company Legal Documents Upload / Update.
     */
    public function updateDocument(Request $request)
    {
        $user = Auth::user();
        $company = $user->companyProfile ?? $user->getOrCreateCompanyProfile();

        $request->validate([
            'document_type' => ['required', 'string', 'in:nib,npwp'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,png', 'max:5120'],
        ]);

        $docType = $request->input('document_type');
        $fileName = $docType === 'nib'
            ? 'NIB_'.str_replace(' ', '_', $company->company_name).'.pdf'
            : 'NPWP_'.str_replace(' ', '_', $company->company_name).'.pdf';

        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('company_documents', 'public');
            $fileName = basename($path);
        }

        if ($docType === 'nib') {
            $company->update(['nib_file' => $fileName]);
        } else {
            $company->update(['npwp_file' => $fileName]);
        }

        // If company was rejected or needed revision, reset to pending for Admin review
        if ($company->needsRevision() || $company->isRejected()) {
            $company->update([
                'verification_status' => 'pending',
                'verification_notes' => 'Dokumen diperbarui oleh HRD pada '.now()->translatedFormat('d M Y H:i'),
            ]);
        }

        ActivityLog::log(
            'update',
            "Perusahaan {$company->company_name} ({$company->identifier}) memperbarui dokumen ".($docType === 'nib' ? 'NIB' : 'NPWP')." ({$fileName}).",
            [
                'level' => 'info',
                'result' => 'Berhasil',
                'target_type' => 'company',
                'target_id' => $company->id,
                'user' => $user,
            ]
        );

        return redirect()->route('hrd.pengaturan.index', ['tab' => 'dokumen'])
            ->with('success', 'Dokumen legalitas berhasil diperbarui dan diajukan untuk verifikasi.');
    }

    /**
     * Update HR Account Password.
     */
    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('hrd.pengaturan.index', ['tab' => 'keamanan'])
            ->with('success', 'Kata sandi akun HR berhasil diperbarui.');
    }

    private function getCurrentDevice(?string $userAgent): string
    {
        $userAgent = strtolower($userAgent ?? '');

        $browser = match (true) {
            str_contains($userAgent, 'edg/') => 'Microsoft Edge',
            str_contains($userAgent, 'opr/'), str_contains($userAgent, 'opera') => 'Opera',
            str_contains($userAgent, 'samsungbrowser/') => 'Samsung Internet',
            str_contains($userAgent, 'firefox/') => 'Firefox',
            str_contains($userAgent, 'chromium/') => 'Chromium',
            str_contains($userAgent, 'chrome/') => 'Chrome',
            str_contains($userAgent, 'safari/') => 'Safari',
            str_contains($userAgent, 'msie '), str_contains($userAgent, 'trident/') => 'Internet Explorer',
            default => 'Peramban tidak dikenali',
        };

        $operatingSystem = match (true) {
            str_contains($userAgent, 'iphone'),
            str_contains($userAgent, 'ipad'),
            str_contains($userAgent, 'ipod') => 'iOS',
            str_contains($userAgent, 'android') => 'Android',
            str_contains($userAgent, 'windows') => 'Windows',
            str_contains($userAgent, 'macintosh'),
            str_contains($userAgent, 'mac os x') => 'macOS',
            str_contains($userAgent, 'linux'),
            str_contains($userAgent, 'x11') => 'Linux',
            default => 'Perangkat tidak dikenali',
        };

        return "{$operatingSystem} · {$browser}";
    }
}
