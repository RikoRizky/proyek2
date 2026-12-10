<?php

namespace App\Http\Controllers\Perti;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\Prodi;
use App\Support\UploadProgress;
use Illuminate\View\View;

class ProdiProgressController extends Controller
{
    /**
     * Menampilkan overview progress per modul dari sebuah prodi milik perti yang sedang login.
     */
    public function index(string $prodi): View
    {
        $pertiProfile = auth()->user()->pertiProfile;
        abort_if(is_null($pertiProfile), 403);

        // Pastikan prodi ini benar milik perti yang sedang login
        $prodiRecord = Prodi::query()
            ->where('id', $prodi)
            ->where('perti_id', $pertiProfile->id)
            ->with('user')
            ->firstOrFail();

        $prodiUser = $prodiRecord->user;

        $progress = UploadProgress::forUnit($prodiUser);

        return view('perti.progress.index', [
            'prodi'    => $prodiRecord,
            'progress' => $progress,
        ]);
    }

    /**
     * Menampilkan detail syarat-syarat dalam satu modul untuk sebuah prodi milik perti.
     */
    public function module(string $prodi, Module $module): View
    {
        $pertiProfile = auth()->user()->pertiProfile;
        abort_if(is_null($pertiProfile), 403);

        // Pastikan prodi ini benar milik perti yang sedang login
        $prodiRecord = Prodi::query()
            ->where('id', $prodi)
            ->where('perti_id', $pertiProfile->id)
            ->with('user')
            ->firstOrFail();

        $prodiUser = $prodiRecord->user;

        // Ambil semua requirements dari modul ini beserta submission terbaru dari prodi ini
        $requirements = $module->requirements()
            ->with(['submissions' => function ($q) use ($prodiUser) {
                $q->where('user_id', $prodiUser->id)
                  ->where('is_latest', true)
                  ->orderBy('version', 'desc');
            }, 'lkpsSubmissions' => function ($ls) use ($prodiUser) {
                $ls->where('user_id', $prodiUser->id);
            }])
            ->get();

        $allModules = Module::query()->orderBy('sort_order')->get();

        $relatedArchives = app(\App\Services\SupportingDocumentService::class)->getRelatedArchivesForRequirements(
            auth()->user(),
            $requirements,
            $prodiRecord,
            'perti'
        );

        return view('perti.progress.module', [
            'prodi'           => $prodiRecord,
            'module'          => $module,
            'requirements'    => $requirements,
            'allModules'      => $allModules,
            'relatedArchives' => $relatedArchives,
        ]);
    }

    /**
     * Memvalidasi semua dokumen terunggah pada sebuah modul kriteria menjadi 'Sesuai' sekaligus.
     */
    public function batchValidate(\Illuminate\Http\Request $request, string $prodi, Module $module): \Illuminate\Http\RedirectResponse
    {
        $pertiProfile = auth()->user()->pertiProfile;
        abort_if(is_null($pertiProfile), 403);

        $prodiRecord = Prodi::query()
            ->where('id', $prodi)
            ->where('perti_id', $pertiProfile->id)
            ->with('user')
            ->firstOrFail();

        $prodiUser = $prodiRecord->user;

        $requirementIds = $module->requirements()->pluck('id');

        $submissions = \App\Models\Submission::query()
            ->whereIn('requirement_id', $requirementIds)
            ->where('user_id', $prodiUser->id)
            ->where('is_latest', true)
            ->where('status', \App\Enums\SubmissionStatus::Uploaded->value)
            ->get();

        $count = 0;
        foreach ($submissions as $sub) {
            $sub->update([
                'status'       => \App\Enums\SubmissionStatus::Approved,
                'validated_at' => now(),
                'validated_by' => auth()->id(),
            ]);
            $count++;
        }

        if ($count > 0) {
            $dispatcher = app(\App\Services\NotificationDispatcher::class);
            $dispatcher->send(
                recipient: $prodiUser,
                eventType: 'batch_approved',
                title: "Batch Validasi Disetujui ({$count} Dokumen)",
                message: auth()->user()->name . " menyetujui {$count} dokumen sekaligus pada modul {$module->name}.",
                url: route('unit.submissions.module', ['module' => $module->id, 'tab' => 'led']),
                actorName: auth()->user()->name,
                statusBadge: 'approved',
                moduleName: $module->name
            );
            $dispatcher->refreshPertiProdiValidationState($prodiRecord);
        }

        return redirect()->back()->with('status', "Berhasil menyetujui {$count} dokumen pada modul «{$module->name}».");
    }
}
