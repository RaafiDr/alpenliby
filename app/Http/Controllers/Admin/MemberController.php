<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MemberRequest;
use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\MemberType;
use App\Models\User;
use App\Services\CodeGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function __construct(
        private readonly CodeGenerator $codeGenerator,
    ) {}

    /**
     * Display a listing of library members, optionally scoped to Siswa, Guru, or Karyawan.
     */
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->value();
        $status = $request->string('status')->trim()->value();
        $group = $request->string('group')->trim()->lower()->value();
        if (! in_array($group, ['siswa', 'guru', 'karyawan'], true)) {
            $group = '';
        }

        $memberTypes = MemberType::query()->orderBy('name')->get();
        $groupTypeIds = $group !== '' ? $this->resolveGroupMemberTypeIds($memberTypes, $group) : [];
        $memberTypeId = $request->integer('member_type_id');
        $defaultMemberTypeId = $memberTypeId > 0 ? $memberTypeId : ($groupTypeIds[0] ?? 0);

        $members = Member::query()
            ->with('memberType')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('member_code', 'like', "%{$search}%")
                        ->orWhere('id_number', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->when($group !== '', function ($query) use ($groupTypeIds): void {
                if ($groupTypeIds !== []) {
                    $query->whereIn('member_type_id', $groupTypeIds);
                } else {
                    $query->whereRaw('1 = 0');
                }
            })
            ->when($group === '' && $memberTypeId > 0, function ($query) use ($memberTypeId): void {
                $query->where('member_type_id', $memberTypeId);
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $groupLabels = [
            'siswa' => 'Siswa',
            'guru' => 'Guru',
            'karyawan' => 'Karyawan',
        ];

        return view('admin.members.index', [
            'members' => $members,
            'memberTypes' => $memberTypes,
            'statuses' => MemberStatus::cases(),
            'search' => $search,
            'selectedStatus' => $status,
            'selectedMemberTypeId' => $memberTypeId,
            'activeGroup' => $group,
            'activeGroupLabel' => $groupLabels[$group] ?? null,
            'defaultMemberTypeId' => $defaultMemberTypeId,
        ]);
    }

    /**
     * Show the form for creating a new member.
     */
    public function create(Request $request): View
    {
        $memberTypes = MemberType::query()->orderBy('name')->get();
        $group = $request->string('group')->trim()->lower()->value();
        $selectedMemberTypeId = $request->integer('member_type_id');

        if ($selectedMemberTypeId === 0 && in_array($group, ['siswa', 'guru', 'karyawan'], true)) {
            $groupTypeIds = $this->resolveGroupMemberTypeIds($memberTypes, $group);
            $selectedMemberTypeId = $groupTypeIds[0] ?? 0;
        }

        return view('admin.members.create', [
            'memberTypes' => $memberTypes,
            'statuses' => MemberStatus::cases(),
            'selectedMemberTypeId' => $selectedMemberTypeId,
            'activeGroup' => in_array($group, ['siswa', 'guru', 'karyawan'], true) ? $group : '',
            'portalUsers' => User::query()
                ->where('role', Role::Anggota->value)
                ->whereNotIn('id', Member::withTrashed()->whereNotNull('user_id')->select('user_id'))
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Store a newly created member with auto-generated member_code and qr_token.
     */
    public function store(MemberRequest $request): RedirectResponse
    {
        $attributes = Arr::except($request->validated(), ['photo', 'remove_photo']);
        $photoPath = $this->handlePhotoUpdate($request);

        if ($photoPath !== null) {
            $attributes['photo_url'] = $photoPath;
        }

        $memberType = MemberType::query()->find((int) $attributes['member_type_id']);

        $member = Member::query()->create([
            ...$attributes,
            'member_code' => $this->codeGenerator->generateMemberCode(null, $memberType),
            'qr_token' => $this->codeGenerator->generateQrToken(),
            'is_group' => $request->boolean('is_group'),
        ]);

        ActivityLog::record('member.created', "Mendaftarkan anggota {$member->name} ({$member->member_code}).");

        return redirect()
            ->route('admin.members.show', $member)
            ->with('status', "Anggota berhasil didaftarkan dengan kode {$member->member_code}.");
    }

    /**
     * Resolve member type IDs belonging to a logical group (siswa, guru, karyawan).
     *
     * @param  Collection<int, MemberType>  $memberTypes
     * @return array<int, int>
     */
    private function resolveGroupMemberTypeIds(Collection $memberTypes, string $group): array
    {
        return $memberTypes
            ->filter(function (MemberType $type) use ($group): bool {
                $lower = mb_strtolower($type->name);
                $prefix = $type->resolvedCodePrefix();

                return match ($group) {
                    'siswa' => $prefix === 'SW' || str_contains($lower, 'siswa') || str_contains($lower, 'pelajar'),
                    'guru' => $prefix === 'GR' || str_contains($lower, 'guru') || str_contains($lower, 'pendidik'),
                    'karyawan' => $prefix === 'KR' || str_contains($lower, 'karyawan') || str_contains($lower, 'pegawai') || str_contains($lower, 'staf'),
                    default => false,
                };
            })
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Display the member detail, barcode/QR preview, and card print link.
     */
    public function show(Member $member): View
    {
        $member->load(['memberType', 'user']);
        $qrUrl = route('public.member.show', $member->qr_token);

        return view('admin.members.show', [
            'member' => $member,
            'qrUrl' => $qrUrl,
            'barcodeUri' => $this->codeGenerator->barcodeDataUri($member->member_code),
            'qrUri' => $this->codeGenerator->qrDataUri($qrUrl, 130),
            'sanctions' => $member->sanctions()->orderByDesc('start_date')->orderByDesc('id')->limit(10)->get(),
            'activeReservations' => $member->reservations()->with('book')->active()->orderBy('reserved_at')->get(),
        ]);
    }

    /**
     * Show the form for editing the specified member.
     */
    public function edit(Member $member): View
    {
        return view('admin.members.edit', [
            'member' => $member,
            'memberTypes' => MemberType::query()->orderBy('name')->get(),
            'statuses' => MemberStatus::cases(),
            'portalUsers' => User::query()
                ->where('role', Role::Anggota->value)
                ->where(function ($query) use ($member): void {
                    $query->whereNotIn('id', Member::withTrashed()->whereNotNull('user_id')->select('user_id'))
                        ->orWhere('id', $member->user_id);
                })
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Update the specified member.
     */
    public function update(MemberRequest $request, Member $member): RedirectResponse
    {
        $attributes = Arr::except($request->validated(), ['photo', 'remove_photo']);

        if ($request->boolean('remove_photo')) {
            $this->deleteStoredPhoto($member->photo_url);
            $attributes['photo_url'] = null;
        } elseif ($request->hasFile('photo')) {
            $this->deleteStoredPhoto($member->photo_url);
            $attributes['photo_url'] = $this->handlePhotoUpdate($request);
        }

        $member->update([
            ...$attributes,
            'is_group' => $request->boolean('is_group'),
        ]);

        ActivityLog::record('member.updated', "Memperbarui anggota {$member->name} ({$member->member_code}).");

        return redirect()
            ->route('admin.members.show', $member)
            ->with('status', 'Data anggota berhasil diperbarui.');
    }

    /**
     * Store an uploaded member photo on the public disk.
     */
    private function handlePhotoUpdate(MemberRequest $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        return $request->file('photo')->store('members', 'public');
    }

    /**
     * Remove an existing local member photo from the public disk.
     */
    private function deleteStoredPhoto(?string $photoPath): void
    {
        $path = trim((string) $photoPath);
        if ($path === '' || str_starts_with($path, 'http')) {
            return;
        }

        $disk = Storage::disk('public');
        if ($disk->exists($path)) {
            $disk->delete($path);
        }
    }

    /**
     * Soft-delete the specified member.
     */
    public function destroy(Member $member): RedirectResponse
    {
        $summary = "{$member->name} ({$member->member_code})";
        $member->delete();

        ActivityLog::record('member.deleted', "Menonaktifkan/menghapus anggota {$summary}.");

        return redirect()
            ->route('admin.members.index')
            ->with('status', 'Anggota berhasil dihapus (soft delete).');
    }

    /**
     * Rotate the member's QR token without changing member_code.
     */
    public function rotateQr(Member $member): RedirectResponse
    {
        $member->update([
            'qr_token' => $this->codeGenerator->generateQrToken(),
        ]);

        ActivityLog::record('member.qr_rotated', "Mengganti QR token anggota {$member->member_code}.");

        return back()->with('status', 'QR token kartu anggota berhasil diperbarui.');
    }

    /**
     * Generate a CR80 PDF member card (front and back).
     */
    public function cardPdf(Member $member): Response
    {
        $member->load('memberType');
        $qrUrl = route('public.member.show', $member->qr_token);

        $fallbackLogoUri = null;
        $fallbackLogoPath = public_path('images/logo-alazhar.png');
        if (is_file($fallbackLogoPath)) {
            $fallbackLogoUri = 'data:image/png;base64,'.base64_encode((string) file_get_contents($fallbackLogoPath));
        }

        $pdf = Pdf::loadView('pdf.member-card', [
            'member' => $member,
            'qrUri' => $this->codeGenerator->qrDataUri($qrUrl, 200),
            'photoUri' => $member->photoDataUri(),
            'fallbackLogoUri' => $fallbackLogoUri,
        ])->setPaper([0, 0, 242.65, 153.07]);

        return $pdf->stream("kartu-{$member->member_code}.pdf");
    }

    /**
     * Generate a multi-card F4 (215x330mm, 5 front+back pairs/sheet) PDF for selected members or a member group.
     */
    public function cardsF4Pdf(Request $request): Response|RedirectResponse
    {
        $validated = $request->validate([
            'scope' => ['nullable', 'in:selected,group'],
            'group' => ['nullable', 'in:siswa,guru,karyawan'],
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['integer', 'exists:members,id'],
            'download' => ['nullable', 'boolean'],
        ]);

        $scope = $validated['scope'] ?? 'selected';
        $group = $validated['group'] ?? '';
        $memberIds = array_values(array_unique(array_map('intval', $validated['member_ids'] ?? [])));

        if ($scope === 'selected' && $memberIds === []) {
            return back()->withErrors(['cards' => 'Pilih minimal satu anggota terlebih dahulu untuk mencetak kartu F4.']);
        }

        $groupTypeIds = [];
        if ($scope === 'group' && $group !== '') {
            $groupTypeIds = $this->resolveGroupMemberTypeIds(MemberType::query()->get(), $group);
        }

        $members = Member::query()
            ->with('memberType')
            ->when($scope === 'selected', fn ($query) => $query->whereIn('id', $memberIds))
            ->when($scope === 'group', function ($query) use ($groupTypeIds): void {
                if ($groupTypeIds !== []) {
                    $query->whereIn('member_type_id', $groupTypeIds);
                } else {
                    $query->whereRaw('1 = 0');
                }
            })
            ->orderBy('name')
            ->limit(100)
            ->get();

        if ($members->isEmpty()) {
            return back()->withErrors(['cards' => 'Tidak ada anggota yang siap dicetak kartunya.']);
        }

        $fallbackLogoUri = null;
        $fallbackLogoPath = public_path('images/logo-alazhar.png');
        if (is_file($fallbackLogoPath)) {
            $fallbackLogoUri = 'data:image/png;base64,'.base64_encode((string) file_get_contents($fallbackLogoPath));
        }

        $items = $members->map(function (Member $member): array {
            $qrUrl = route('public.member.show', $member->qr_token);

            return [
                'member' => $member,
                'qrUri' => $this->codeGenerator->qrDataUri($qrUrl, 160),
                'photoUri' => $member->photoDataUri(),
            ];
        });

        ActivityLog::record(
            'member.cards_f4_printed',
            "Mencetak {$members->count()} kartu anggota pada kertas F4 (PDF).",
        );

        $pdf = Pdf::loadView('pdf.member-cards-f4', [
            'items' => $items,
            'fallbackLogoUri' => $fallbackLogoUri,
        ])->setPaper([0, 0, 609.45, 935.43]);

        $filename = 'kartu-anggota-f4-'.now()->format('Ymd-His').'.pdf';

        return $request->boolean('download')
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }
}
